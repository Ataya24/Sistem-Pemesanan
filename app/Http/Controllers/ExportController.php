<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function dashboardProjects(Request $request): StreamedResponse
    {
        $projects = Project::query()
            ->visibleTo($request->user())
            ->with(['customer', 'payments'])
            ->orderByDesc('po_date')
            ->orderByDesc('id')
            ->get();

        log_activity('dashboard_exported', 'project', null, ['rows' => $projects->count()]);

        $filename = 'dashboard_projects_' . date('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($projects) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($out, [
                'No. Proyek', 'Nama Proyek', 'Customer', 'No. PO', 'Tanggal PO',
                'DPP', 'PPN', 'Total', 'Sudah Dibayar', 'Sisa Tagihan',
                'Jatuh Tempo Pelunasan', 'Tahap', 'Status Pembayaran', 'Tanggal Dibuat',
            ]);

            foreach ($projects as $p) {
                $summary = settlement_summary($p, $p->payments);
                $amounts = money_breakdown((float) $p->total_payment_exclude_ppn, (float) $p->ppn_rate);
                $paymentState = $summary['settled']
                    ? 'Lunas'
                    : ($summary['waiting'] > 0
                        ? 'Menunggu Verifikasi'
                        : ($summary['paid'] > 0 ? 'DP Terbayar' : 'Belum Dibayar'));

                fputcsv($out, $this->sanitizeRow([
                    $p->project_number,
                    $p->project_name,
                    $p->customer?->name ?: ($p->customer_name ?: ''),
                    $p->po_number,
                    $p->po_date,
                    number_format($amounts['dpp'], 2, ',', ''),
                    number_format($amounts['ppn'], 2, ',', ''),
                    number_format($amounts['total'], 2, ',', ''),
                    number_format($summary['paid'], 2, ',', ''),
                    number_format($summary['outstanding'], 2, ',', ''),
                    $p->due_date_settlement ?? '',
                    stage_label($p->current_stage),
                    $paymentState,
                    $p->created_at?->format('Y-m-d H:i:s') ?? '',
                ]));
            }

            fclose($out);
        }, $filename, [
            'Content-Type'  => 'text/csv; charset=utf-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function projects(Request $request): StreamedResponse
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $stage = trim((string) $request->query('stage', ''));
        $customer = (int) $request->query('customer', 0);
        $from = trim((string) $request->query('from', ''));
        $to = trim((string) $request->query('to', ''));

        $query = Project::query()
            ->visibleTo($user)
            ->leftJoin('customers as c', 'c.id', '=', 'projects.customer_id')
            ->select('projects.*', 'c.name as customer_display')
            ->with('payments');

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('projects.project_number', 'like', $like)
                    ->orWhere('projects.project_name', 'like', $like)
                    ->orWhere('projects.po_number', 'like', $like)
                    ->orWhere('projects.invoice_number', 'like', $like)
                    ->orWhere('projects.quotation_number', 'like', $like)
                    ->orWhere('c.name', 'like', $like);
            });
        }
        if ($stage !== '' && in_array($stage, order_stage_keys(), true)) {
            $query->where('projects.current_stage', $stage);
        }
        if ($customer > 0 && $user->isAdmin()) {
            $query->where('projects.customer_id', $customer);
        }
        if ($from !== '' && strtotime($from)) {
            $query->where('projects.po_date', '>=', $from);
        }
        if ($to !== '' && strtotime($to)) {
            $query->where('projects.po_date', '<=', $to);
        }

        $projects = $query->orderByDesc('projects.po_date')->orderByDesc('projects.id')->get();

        log_activity('projects_exported', 'project', null, [
            'rows'    => $projects->count(),
            'filters' => array_filter([
                'q' => $search, 'stage' => $stage, 'customer' => $customer ?: null,
                'from' => $from, 'to' => $to,
            ]),
        ]);

        $filename = 'proyek_' . date('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($projects) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($out, [
                'No. Proyek', 'Nama Proyek', 'Customer', 'No. Quotation', 'No. PO',
                'Tanggal PO', 'No. Invoice', 'Target Kirim', 'DPP', 'Tarif PPN (%)',
                'PPN', 'Total', 'DP 90%', 'Pelunasan 10%', 'Sudah Dibayar',
                'Sisa Tagihan', 'Jatuh Tempo Pelunasan', 'Tahap', 'Status Pembayaran',
                'Tanggal Dibuat',
            ]);

            foreach ($projects as $p) {
                $summary = settlement_summary($p, $p->payments);
                $amounts = money_breakdown((float) $p->total_payment_exclude_ppn, (float) $p->ppn_rate);
                $split = money_split($amounts['total']);
                $paymentState = $summary['settled']
                    ? 'Lunas'
                    : ($summary['waiting'] > 0
                        ? 'Menunggu Verifikasi'
                        : ($summary['paid'] > 0 ? 'DP Terbayar' : 'Belum Dibayar'));

                fputcsv($out, $this->sanitizeRow([
                    $p->project_number,
                    $p->project_name,
                    $p->customer_display ?: ($p->customer_name ?: ''),
                    $p->quotation_number,
                    $p->po_number,
                    $p->po_date,
                    $p->invoice_number,
                    $p->delivery_date,
                    number_format($amounts['dpp'], 2, ',', ''),
                    number_format($amounts['rate'], 2, ',', ''),
                    number_format($amounts['ppn'], 2, ',', ''),
                    number_format($amounts['total'], 2, ',', ''),
                    number_format($split['dp'], 2, ',', ''),
                    number_format($split['settlement'], 2, ',', ''),
                    number_format($summary['paid'], 2, ',', ''),
                    number_format($summary['outstanding'], 2, ',', ''),
                    $p->due_date_settlement ?? '',
                    stage_label($p->current_stage),
                    $paymentState,
                    $p->created_at?->format('Y-m-d H:i:s') ?? '',
                ]));
            }

            fclose($out);
        }, $filename, [
            'Content-Type'  => 'text/csv; charset=utf-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function users(Request $request): StreamedResponse
    {
        $search = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');

        $query = User::query()
            ->leftJoin('customers as c', 'c.id', '=', 'users.customer_id')
            ->select('users.*', 'c.name as customer_name')
            ->with(['customer' => fn ($q) => $q->withCount('projects')]);

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('users.username', 'like', $like)
                    ->orWhere('users.email', 'like', $like)
                    ->orWhere('users.full_name', 'like', $like)
                    ->orWhere('c.name', 'like', $like);
            });
        }
        if (in_array($role, ['admin', 'user'], true)) {
            $query->where('users.role', $role);
        }

        $users = $query->orderBy('users.role')->orderBy('users.full_name')->get();

        log_activity('users_exported', 'user', null, [
            'rows'    => $users->count(),
            'filters' => array_filter(['q' => $search, 'role' => $role]),
        ]);

        $filename = 'users_' . date('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($users) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($out, [
                'No.', 'Username', 'Email', 'Nama Lengkap', 'Role',
                'Customer', 'Proyek Terlihat', 'Tanggal Daftar',
            ]);

            foreach ($users as $i => $u) {
                fputcsv($out, $this->sanitizeRow([
                    $i + 1,
                    $u->username,
                    $u->email,
                    $u->full_name,
                    $u->role,
                    $u->customer_name ?: '',
                    $u->customer_name ? (int) ($u->customer?->projects_count ?? 0) : '',
                    $u->created_at?->format('Y-m-d H:i:s') ?? '',
                ]));
            }

            fclose($out);
        }, $filename, [
            'Content-Type'  => 'text/csv; charset=utf-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function sanitizeRow(array $row): array
    {
        return array_map(static function ($value) {
            if (!is_string($value) || $value === '') {
                return $value;
            }
            if (preg_match('/^[\s]*[=+\-@\t\r]/', $value)) {
                return "'" . $value;
            }

            return $value;
        }, $row);
    }
}
