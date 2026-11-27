<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function pelunasan(Request $request): View
    {
        $user = $request->user();

        $projects = Project::query()
            ->visibleTo($user)
            ->where('status', '<>', 'cancelled')
            ->with(['customer', 'payments'])
            ->orderByRaw('due_date_settlement IS NULL')
            ->orderBy('due_date_settlement')
            ->orderByDesc('id')
            ->get();

        $open = [];
        $done = [];
        $totalOutstanding = 0.0;

        foreach ($projects as $project) {
            $summary = settlement_summary($project, $project->payments);
            $entry = ['project' => $project, 'summary' => $summary];

            if ($summary['settled'] || $summary['outstanding'] <= 0.01) {
                $done[] = $entry;
                continue;
            }

            $entry['waiting'] = $summary['waiting'] > 0;
            $open[] = $entry;
            $totalOutstanding += $summary['outstanding'];
        }

        usort($open, static function ($a, $b) {
            $da = $a['project']->due_date_settlement;
            $db = $b['project']->due_date_settlement;
            if ($da === $db) {
                return 0;
            }
            if ($da === null) {
                return 1;
            }
            if ($db === null) {
                return -1;
            }

            return strcmp((string) $da, (string) $db);
        });

        return view('payments.pelunasan', compact('open', 'done', 'totalOutstanding'));
    }

    public function showUpload(Request $request, Project $project): View|RedirectResponse
    {
        if (!$request->user()->canAccessProject($project)) {
            return redirect()->route('projects.index')
                ->with('error', 'Proyek tidak ditemukan atau Anda tidak memiliki akses.');
        }

        $project->load('payments');
        $summary = settlement_summary($project, $project->payments);
        $types = $this->availablePaymentTypes($project, $summary);

        return view('payments.upload', compact('project', 'summary', 'types'));
    }

    public function upload(Request $request, Project $project): RedirectResponse
    {
        if (!$request->user()->canAccessProject($project)) {
            return redirect()->route('projects.index')
                ->with('error', 'Proyek tidak ditemukan atau Anda tidak memiliki akses.');
        }

        $project->load('payments');
        $summary = settlement_summary($project, $project->payments);
        $types = $this->availablePaymentTypes($project, $summary);

        $formType = trim((string) $request->input('payment_type', ''));
        $paidAt = trim((string) $request->input('paid_at', date('Y-m-d')));
        $method = trim((string) $request->input('method', 'transfer'));
        $note = trim((string) $request->input('note', ''));

        $errors = [];
        if (!isset($types[$formType])) {
            $errors[] = 'Jenis pembayaran tidak valid atau sudah diproses.';
        }

        $ts = strtotime($paidAt);
        if (!$ts || $ts > strtotime(date('Y-m-d') . ' +1 day')) {
            $errors[] = 'Tanggal pembayaran tidak valid.';
        }

        if (!in_array($method, ['transfer', 'tunai', 'lainnya'], true)) {
            $method = 'transfer';
        }

        $file = $request->file('proof');
        if (!$file || !$file->isValid()) {
            $errors[] = 'Pilih file bukti pembayaran terlebih dahulu.';
        } elseif ($file->getSize() > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran file melebihi batas 2 MB.';
        }

        $allowedMimes = [
            'image/jpeg'      => 'jpg',
            'image/pjpeg'     => 'jpg',
            'image/png'       => 'png',
            'application/pdf' => 'pdf',
        ];
        $ext = null;
        if (!$errors && $file) {
            $mime = strtolower((string) $file->getMimeType());
            if (!isset($allowedMimes[$mime])) {
                $errors[] = 'Format file harus JPG, PNG, atau PDF.';
            } else {
                $ext = $allowedMimes[$mime];
                if ($ext === 'pdf') {
                    $head = (string) @file_get_contents($file->getRealPath(), false, null, 0, 8);
                    if (strncmp($head, '%PDF-', 5) !== 0) {
                        $errors[] = 'File PDF tidak valid.';
                    }
                }
            }
        }

        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
        $storedPath = $file->storeAs('payment_proofs', $storedName, 'local');
        $originalName = mb_substr(
            preg_replace('/[^\p{L}\p{N}._ -]/u', '', (string) $file->getClientOriginalName()) ?: $storedName,
            0,
            180
        );

        $oldProofPath = '';
        $amount = (float) $types[$formType]['amount'];

        try {
            DB::transaction(function () use (
                $project, $formType, $amount, $method, $ts,
                $storedPath, $originalName, $note, $request, &$oldProofPath
            ) {
                Project::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();

                $existing = Payment::query()
                    ->where('project_id', $project->id)
                    ->where('type', $formType)
                    ->lockForUpdate()
                    ->first();

                if ($existing && !in_array($existing->status, ['unpaid', 'rejected'], true)) {
                    throw new \RuntimeException('Pembayaran ini sudah diproses sebelumnya.');
                }

                $oldProofPath = (string) ($existing?->proof_path ?? '');

                if ($existing) {
                    $existing->update([
                        'amount'              => $amount,
                        'status'              => 'waiting',
                        'method'              => $method,
                        'paid_at'             => date('Y-m-d', $ts),
                        'proof_path'          => $storedPath,
                        'proof_original_name' => $originalName,
                        'reject_reason'       => null,
                        'verified_by'         => null,
                        'verified_at'         => null,
                        'uploaded_by'         => $request->user()->id,
                    ]);
                    $paymentId = $existing->id;
                } else {
                    $payment = Payment::create([
                        'project_id'          => $project->id,
                        'type'                => $formType,
                        'amount'              => $amount,
                        'status'              => 'waiting',
                        'method'              => $method,
                        'paid_at'             => date('Y-m-d', $ts),
                        'proof_path'          => $storedPath,
                        'proof_original_name' => $originalName,
                        'uploaded_by'         => $request->user()->id,
                    ]);
                    $paymentId = $payment->id;
                }

                $meta = [
                    'payment_id' => $paymentId,
                    'type'       => $formType,
                    'amount'     => $amount,
                ];
                if ($note !== '') {
                    $meta['note'] = $note;
                }
                log_activity('payment_uploaded', 'project', $project->id, $meta);
            });

            if ($oldProofPath !== '' && $oldProofPath !== $storedPath && Storage::disk('local')->exists($oldProofPath)) {
                Storage::disk('local')->delete($oldProofPath);
            }
        } catch (\Throwable $e) {
            if (Storage::disk('local')->exists($storedPath)) {
                Storage::disk('local')->delete($storedPath);
            }

            $msg = $e instanceof \RuntimeException ? $e->getMessage() : 'Gagal menyimpan pembayaran. Coba lagi.';

            return back()->withErrors([$msg])->withInput();
        }

        notify_admins(
            'payment_uploaded',
            'Bukti ' . (payment_type_labels()[$formType] ?? $formType) . ' sebesar ' . rupiah($amount)
                . ' untuk proyek ' . $project->project_name . ' menunggu verifikasi.',
            $project->id,
            'Bukti Pembayaran Baru',
            route('projects.show', $project, false) . '#payments'
        );

        return redirect()->to(route('projects.show', $project) . '#payments')
            ->with('success', 'Bukti pembayaran berhasil diunggah. Admin akan memverifikasi dalam 1x24 jam kerja.');
    }

    public function streamProof(Request $request, Payment $payment): StreamedResponse
    {
        $project = $payment->project;
        if (!$project || !$request->user()->canAccessProject($project)) {
            abort(403, 'Anda tidak memiliki akses ke bukti pembayaran ini.');
        }

        $path = (string) ($payment->proof_path ?? '');
        if ($path === '' || !Storage::disk('local')->exists($path)) {
            abort(404, 'File bukti tidak ditemukan pada penyimpanan.');
        }

        $mime = Storage::disk('local')->mimeType($path) ?: 'application/octet-stream';
        $filename = str_replace('"', '', $payment->proof_original_name ?: basename($path));
        $disposition = $request->has('download') ? 'attachment' : 'inline';

        return Storage::disk('local')->response($path, $filename, [
            'Content-Type'           => $mime,
            'Content-Disposition'    => $disposition . '; filename="' . $filename . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, max-age=0, no-store',
        ]);
    }

    public function showVerify(Payment $payment): View
    {
        $payment->load('project');

        return view('payments.verify', [
            'payment' => $payment,
            'project' => $payment->project,
            'backUrl' => route('projects.show', $payment->project) . '#payments',
        ]);
    }

    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        $payment->load('project');
        $project = $payment->project;
        $backUrl = route('projects.show', $project) . '#payments';
        $notifUrl = route('projects.show', $project, false) . '#payments';
        $decision = (string) $request->input('decision', '');

        if (!in_array($decision, ['verify', 'reject', 'unverify'], true)) {
            return redirect()->to($backUrl)->with('error', 'Keputusan tidak valid.');
        }

        if ($decision === 'unverify') {
            if ($payment->status !== 'verified') {
                return redirect()->to($backUrl)
                    ->with('error', 'Hanya pembayaran terverifikasi yang dapat dibatalkan.');
            }

            DB::transaction(function () use ($payment, $project) {
                $payment->update([
                    'status'      => 'waiting',
                    'verified_by' => null,
                    'verified_at' => null,
                ]);

                log_activity('payment_unverified', 'project', $project->id, [
                    'payment_id' => $payment->id,
                    'type'       => $payment->type,
                    'amount'     => (float) $payment->amount,
                ]);

                if ($payment->type === 'dp') {
                    $project->update([
                        'dp_90_payment_date'        => null,
                        'dp_received_at'            => null,
                        'pelunasan_10_payment_date' => null,
                    ]);
                } else {
                    $project->update(['pelunasan_10_payment_date' => null]);
                }
            });

            notify_project_owner(
                $project,
                'payment_rejected',
                'Verifikasi pembayaran ' . (payment_type_labels()[$payment->type] ?? $payment->type)
                    . ' sebesar ' . rupiah($payment->amount) . ' untuk proyek ' . $project->project_name
                    . ' dibatalkan dan perlu ditinjau ulang.',
                'Verifikasi Dibatalkan',
                $notifUrl
            );

            return redirect()->to($backUrl)->with('success', 'Verifikasi pembayaran dibatalkan.');
        }

        if ($payment->status !== 'waiting') {
            return redirect()->to($backUrl)->with('error', 'Pembayaran ini sudah diproses sebelumnya.');
        }

        if ($decision === 'verify') {
            DB::transaction(function () use ($payment, $project, $request) {
                $payment->update([
                    'status'        => 'verified',
                    'verified_by'   => $request->user()->id,
                    'verified_at'   => now(),
                    'reject_reason' => null,
                ]);

                log_activity('payment_verified', 'project', $project->id, [
                    'payment_id' => $payment->id,
                    'type'       => $payment->type,
                    'amount'     => (float) $payment->amount,
                ]);

                if ($payment->type === 'dp') {
                    $dpPaidDate = $payment->paid_at ?: date('Y-m-d');
                    $updates = [
                        'dp_received_at'     => $project->dp_received_at ?? now(),
                        'dp_90_payment_date' => $project->dp_90_payment_date ?? $dpPaidDate,
                    ];
                    if (empty($project->due_date_settlement)) {
                        $days = (int) setting('settlement_days', '3');
                        $today = date('Y-m-d');
                        $baseDate = ($project->po_date && $project->po_date > $today) ? $project->po_date : $today;
                        $updates['due_date_settlement'] = date('Y-m-d', strtotime($baseDate . ' +' . $days . ' days'));
                    }
                    $project->update($updates);
                }

                $project->refresh()->load('payments');
                $summary = settlement_summary($project, $project->payments);
                if ($summary['settled'] && empty($project->pelunasan_10_payment_date)) {
                    $project->update(['pelunasan_10_payment_date' => date('Y-m-d')]);
                }
            });

            notify_project_owner(
                $project,
                'payment_verified',
                'Pembayaran ' . (payment_type_labels()[$payment->type] ?? $payment->type)
                    . ' sebesar ' . rupiah($payment->amount) . ' untuk proyek ' . $project->project_name
                    . ' telah diverifikasi.',
                'Pembayaran Diverifikasi',
                $notifUrl
            );

            return redirect()->to($backUrl)->with('success', 'Pembayaran berhasil diverifikasi.');
        }

        // Reject
        $reason = trim((string) $request->input('reject_reason', ''));
        if ($reason === '') {
            return redirect()->route('payments.verify.form', $payment)
                ->with('error', 'Alasan penolakan wajib diisi.');
        }

        $payment->update([
            'status'        => 'rejected',
            'reject_reason' => $reason,
            'verified_by'   => $request->user()->id,
            'verified_at'   => now(),
        ]);

        log_activity('payment_rejected', 'project', $project->id, [
            'payment_id' => $payment->id,
            'reason'     => $reason,
        ]);

        notify_project_owner(
            $project,
            'payment_rejected',
            'Pembayaran untuk proyek ' . $project->project_name . ' ditolak: ' . $reason,
            'Pembayaran Ditolak',
            route('payments.upload.form', $project, false)
        );

        return redirect()->to($backUrl)
            ->with('success', 'Pembayaran ditolak dan customer telah diberi tahu.');
    }

    private function availablePaymentTypes(Project $project, array $summary): array
    {
        $split = money_split($summary['total']);
        $byType = [];
        foreach ($project->payments as $pay) {
            $byType[$pay->type] = $pay;
        }

        $dpRow = $byType['dp'] ?? null;
        $settlementRow = $byType['pelunasan'] ?? null;

        $types = [];
        if (!$dpRow || in_array($dpRow->status, ['unpaid', 'rejected'], true)) {
            $types['dp'] = [
                'label'  => 'DP 90%',
                'amount' => $split['dp'],
                'row'    => $dpRow,
                'desc'   => 'Uang muka sebelum produksi dimulai.',
            ];
        }
        if (!$settlementRow || in_array($settlementRow->status, ['unpaid', 'rejected'], true)) {
            $types['pelunasan'] = [
                'label'  => 'Pelunasan 10%',
                'amount' => $split['settlement'],
                'row'    => $settlementRow,
                'desc'   => 'Sisa pembayaran, jatuh tempo ' . format_tanggal_short($project->due_date_settlement) . '.',
            ];
        }

        return $types;
    }
}
