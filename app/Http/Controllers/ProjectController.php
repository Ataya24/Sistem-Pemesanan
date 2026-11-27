<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Part;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectStage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $search = trim((string) $request->query('q', ''));
        $stage = trim((string) $request->query('stage', ''));
        $status = trim((string) $request->query('status', ''));
        $customer = (int) $request->query('customer', 0);
        $from = trim((string) $request->query('from', ''));
        $to = trim((string) $request->query('to', ''));
        $sort = (string) $request->query('sort', 'newest');
        $perPage = in_array((int) $request->query('per', 10), [10, 25, 50, 100], true)
            ? (int) $request->query('per', 10)
            : 10;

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

        if ($status !== '' && in_array($status, ['pending', 'in_progress', 'shipping', 'completed', 'cancelled'], true)) {
            $query->where('projects.status', $status);
        }

        if ($customer > 0 && $user->isAdmin()) {
            $query->where('projects.customer_id', $customer);
        }

        if ($from !== '') {
            $query->where('projects.po_date', '>=', $from);
        }

        if ($to !== '') {
            $query->where('projects.po_date', '<=', $to);
        }

        match ($sort) {
            'oldest' => $query->orderBy('projects.po_date')->orderBy('projects.id'),
            'amount' => $query->orderByDesc('projects.total_payment_exclude_ppn')->orderByDesc('projects.id'),
            'due'    => $query->orderByRaw('projects.due_date_settlement IS NULL')->orderBy('projects.due_date_settlement'),
            'number' => $query->orderByDesc('projects.project_number'),
            default  => $query->orderByDesc('projects.po_date')->orderByDesc('projects.id'),
        };

        $projects = $query->paginate($perPage)->withQueryString();

        $stageCounts = Project::query()
            ->visibleTo($user)
            ->select('current_stage', DB::raw('COUNT(*) as n'))
            ->groupBy('current_stage')
            ->pluck('n', 'current_stage')
            ->map(fn ($v) => (int) $v)
            ->all();

        $customers = $user->isAdmin()
            ? Customer::query()->orderBy('name')->get(['id', 'name'])
            : collect();

        $activeFilters = ($search !== '' ? 1 : 0)
            + ($customer > 0 ? 1 : 0)
            + ($from !== '' ? 1 : 0)
            + ($to !== '' ? 1 : 0)
            + ($sort !== 'newest' ? 1 : 0);

        return view('projects.index', compact(
            'projects',
            'stageCounts',
            'customers',
            'search',
            'stage',
            'status',
            'customer',
            'from',
            'to',
            'sort',
            'perPage',
            'activeFilters'
        ));
    }

    public function create(): View
    {
        $project = [
            'project_name'     => '',
            'customer_id'      => 0,
            'po_number'        => '',
            'po_date'          => date('Y-m-d'),
            'quotation_number' => '',
            'invoice_number'   => '',
            'delivery_date'    => date('Y-m-d', strtotime('+14 days')),
            'current_stage'    => 'received',
            'customer_address' => '',
            'ppn_rate'         => ppn_rate(),
        ];

        $parts = [
            ['part_name' => '', 'quantity' => 1, 'unit' => 'PCS', 'unit_price' => 0],
            ['part_name' => '', 'quantity' => 1, 'unit' => 'PCS', 'unit_price' => 0],
            ['part_name' => '', 'quantity' => 1, 'unit' => 'PCS', 'unit_price' => 0],
        ];

        return view('projects.create', [
            'project'             => $project,
            'parts'               => $parts,
            'customers'           => $this->customerAutocompleteList(),
            'currentCustomerName' => '',
            'isEdit'              => false,
            'actionUrl'           => route('projects.store'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = [
            'project_name'     => trim((string) $request->input('project_name', '')),
            'customer_id'      => (int) $request->input('customer_id', 0),
            'po_number'        => trim((string) $request->input('po_number', '')),
            'po_date'          => trim((string) $request->input('po_date', date('Y-m-d'))),
            'quotation_number' => trim((string) $request->input('quotation_number', '')),
            'invoice_number'   => trim((string) $request->input('invoice_number', '')),
            'delivery_date'    => trim((string) $request->input('delivery_date', '')),
            'current_stage'    => trim((string) $request->input('current_stage', 'received')),
            'customer_address' => trim((string) $request->input('customer_address', '')),
            'ppn_rate'         => parse_decimal_rate($request->input('ppn_rate'), ppn_rate()),
        ];

        $parts = $this->readItems($request);
        $errors = [];

        if ($data['project_name'] === '') {
            $errors[] = 'Nama proyek wajib diisi.';
        }

        $customerModel = null;
        if ($data['customer_id'] <= 0) {
            $errors[] = 'Pilih customer dari daftar.';
        } else {
            $customerModel = Customer::query()->find($data['customer_id']);
            if (!$customerModel) {
                $errors[] = 'Customer yang dipilih tidak ditemukan.';
            }
        }

        if (!$parts) {
            $errors[] = 'Tambahkan minimal satu item pekerjaan.';
        }
        if (!$this->isValidDate($data['po_date'])) {
            $errors[] = 'Tanggal PO tidak valid (format YYYY-MM-DD).';
        }
        if (!$this->isValidDate($data['delivery_date'])) {
            $errors[] = 'Target pengiriman tidak valid (format YYYY-MM-DD).';
        }
        if (!in_array($data['current_stage'], order_stage_keys(), true)) {
            $data['current_stage'] = 'received';
        }
        if ($data['ppn_rate'] < 0 || $data['ppn_rate'] > 100) {
            $errors[] = 'Tarif PPN harus di antara 0 dan 100.';
        }

        $subtotal = 0.0;
        foreach ($parts as $item) {
            $subtotal += $item['quantity'] * $item['unit_price'];
        }
        $subtotal = round($subtotal, 2);
        if ($subtotal > 9999999999999.99) {
            $errors[] = 'Total nilai proyek melebihi batas maksimum sistem.';
        }

        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        $grandSplit = money_split(money_breakdown($subtotal, (float) $data['ppn_rate'])['total']);

        $project = DB::transaction(function () use (
            $data, $customerModel, $parts, $subtotal, $grandSplit, $request
        ) {
            $poNumber = $data['po_number'] !== '' ? $data['po_number'] : $this->nextDocumentNumber('po_number', 'PO');
            $quotationNumber = $data['quotation_number'] !== '' ? $data['quotation_number'] : $this->nextDocumentNumber('quotation_number', 'QUO');
            $invoiceNumber = $data['invoice_number'] !== '' ? $data['invoice_number'] : $this->nextDocumentNumber('invoice_number', 'INV');
            $projectNumber = $this->nextDocumentNumber('project_number', 'PRJ');

            $project = Project::create([
                'project_number'            => $projectNumber,
                'project_name'              => $data['project_name'],
                'customer_name'             => $customerModel->name,
                'customer_id'               => $customerModel->id,
                'customer_address'          => $data['customer_address'] ?: null,
                'quotation_number'          => $quotationNumber,
                'po_number'                 => $poNumber,
                'po_date'                   => $data['po_date'],
                'invoice_number'            => $invoiceNumber,
                'delivery_date'             => $data['delivery_date'],
                'total_payment_exclude_ppn' => $subtotal,
                'ppn_rate'                  => $data['ppn_rate'],
                'dp_90_percent'             => $grandSplit['dp'],
                'pelunasan_10_percent'      => $grandSplit['settlement'],
                'status'                    => stage_to_legacy_status($data['current_stage']),
                'current_stage'             => $data['current_stage'],
                'created_by'                => $request->user()->id,
            ]);

            foreach ($parts as $item) {
                Part::create([
                    'project_id' => $project->id,
                    'part_name'  => $item['part_name'],
                    'quantity'   => $item['quantity'],
                    'unit'       => $item['unit'],
                    'unit_price' => $item['unit_price'],
                    'amount'     => round($item['quantity'] * $item['unit_price'], 2),
                ]);
            }

            ProjectStage::create([
                'project_id' => $project->id,
                'stage'      => $data['current_stage'],
                'note'       => 'Proyek dibuat.',
                'changed_by' => $request->user()->id,
            ]);

            return $project;
        });

        log_activity('project_created', 'project', $project->id, [
            'project_number' => $project->project_number,
            'items'          => count($parts),
            'dpp'            => $subtotal,
        ]);

        notify_project_owner(
            $project,
            'project_created',
            'Proyek baru "' . $project->project_name . '" (' . $project->project_number . ') telah dibuat.',
            'Proyek Baru',
            route('projects.show', $project, false)
        );

        return redirect()->route('projects.show', $project)
            ->with('success', 'Proyek ' . $project->project_number . ' berhasil dibuat.');
    }

    public function show(Request $request, Project $project): View|RedirectResponse
    {
        if (!$request->user()->canAccessProject($project)) {
            return redirect()->route('projects.index')
                ->with('error', 'Proyek tidak ditemukan atau Anda tidak memiliki akses.');
        }

        $project->load(['customer', 'parts', 'stages.changer', 'payments.verifier', 'payments.uploader']);

        $logs = ActivityLog::query()
            ->where('entity', 'project')
            ->where('entity_id', $project->id)
            ->with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(40)
            ->get();

        $settle = settlement_summary($project, $project->payments);
        $currentIndex = stage_index($project->current_stage);
        $nextStage = stage_key_at($currentIndex + 1);
        $prevStage = stage_key_at($currentIndex - 1);

        return view('projects.show', compact(
            'project',
            'logs',
            'settle',
            'currentIndex',
            'nextStage',
            'prevStage'
        ));
    }

    public function edit(Project $project): View
    {
        $project->load(['customer', 'parts']);

        $parts = $project->parts->map(fn (Part $p) => [
            'part_name'  => $p->part_name,
            'quantity'   => $p->quantity,
            'unit'       => $p->unit,
            'unit_price' => $p->unit_price,
        ])->all();

        if (!$parts) {
            $parts = [['part_name' => '', 'quantity' => 1, 'unit' => 'PCS', 'unit_price' => 0]];
        }

        return view('projects.edit', [
            'projectModel'        => $project,
            'project'             => $project->toArray(),
            'parts'               => $parts,
            'customers'           => $this->customerAutocompleteList(),
            'currentCustomerName' => $project->customer?->name ?? ($project->customer_name ?? ''),
            'originalStage'       => $project->current_stage ?? 'received',
            'isEdit'              => true,
            'actionUrl'           => route('projects.update', $project),
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $data = [
            'project_name'     => trim((string) $request->input('project_name', '')),
            'customer_id'      => (int) $request->input('customer_id', 0),
            'po_number'        => trim((string) $request->input('po_number', '')),
            'po_date'          => trim((string) $request->input('po_date', date('Y-m-d'))),
            'quotation_number' => trim((string) $request->input('quotation_number', '')),
            'invoice_number'   => trim((string) $request->input('invoice_number', '')),
            'delivery_date'    => trim((string) $request->input('delivery_date', '')),
            'current_stage'    => trim((string) $request->input('current_stage', 'received')),
            'customer_address' => trim((string) $request->input('customer_address', '')),
            'ppn_rate'         => parse_decimal_rate($request->input('ppn_rate'), ppn_rate()),
        ];

        $parts = $this->readItems($request);
        $errors = [];

        if ($data['project_name'] === '') {
            $errors[] = 'Nama proyek wajib diisi.';
        }
        $customerModel = $data['customer_id'] > 0 ? Customer::query()->find($data['customer_id']) : null;
        if (!$customerModel) {
            $errors[] = 'Pilih customer dari daftar.';
        }
        if (!$parts) {
            $errors[] = 'Tambahkan minimal satu item pekerjaan.';
        }
        if (!$this->isValidDate($data['po_date'])) {
            $errors[] = 'Tanggal PO tidak valid (format YYYY-MM-DD).';
        }
        if (!$this->isValidDate($data['delivery_date'])) {
            $errors[] = 'Target pengiriman tidak valid (format YYYY-MM-DD).';
        }
        if (!in_array($data['current_stage'], order_stage_keys(), true)) {
            $data['current_stage'] = 'received';
        }
        if ($data['ppn_rate'] < 0 || $data['ppn_rate'] > 100) {
            $errors[] = 'Tarif PPN harus di antara 0 dan 100.';
        }

        $subtotal = 0.0;
        foreach ($parts as $item) {
            $subtotal += $item['quantity'] * $item['unit_price'];
        }
        $subtotal = round($subtotal, 2);
        if ($subtotal > 9999999999999.99) {
            $errors[] = 'Total nilai proyek melebihi batas maksimum sistem.';
        }

        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        $grandSplit = money_split(money_breakdown($subtotal, (float) $data['ppn_rate'])['total']);
        $previousStage = (string) $project->current_stage;

        DB::transaction(function () use (
            $project, $data, $customerModel, $parts, $subtotal, $grandSplit,
            $previousStage, $request
        ) {
            $poNumber = $data['po_number'] !== '' ? $data['po_number'] : (string) ($project->po_number ?? '');
            if ($poNumber === '') {
                $poNumber = $this->nextDocumentNumber('po_number', 'PO', $project->id);
            }

            $quotationNumber = $data['quotation_number'] !== '' ? $data['quotation_number'] : (string) ($project->quotation_number ?? '');
            if ($quotationNumber === '') {
                $quotationNumber = $this->nextDocumentNumber('quotation_number', 'QUO', $project->id);
            }

            $invoiceNumber = $data['invoice_number'] !== '' ? $data['invoice_number'] : (string) ($project->invoice_number ?? '');
            if ($invoiceNumber === '') {
                $invoiceNumber = $this->nextDocumentNumber('invoice_number', 'INV', $project->id);
            }

            $project->update([
                'project_name'              => $data['project_name'],
                'customer_name'             => $customerModel->name,
                'customer_id'               => $customerModel->id,
                'customer_address'          => $data['customer_address'] ?: null,
                'po_number'                 => $poNumber,
                'po_date'                   => $data['po_date'],
                'quotation_number'          => $quotationNumber,
                'invoice_number'            => $invoiceNumber,
                'delivery_date'             => $data['delivery_date'],
                'total_payment_exclude_ppn' => $subtotal,
                'ppn_rate'                  => $data['ppn_rate'],
                'dp_90_percent'             => $grandSplit['dp'],
                'pelunasan_10_percent'      => $grandSplit['settlement'],
                'status'                    => stage_to_legacy_status($data['current_stage']),
                'current_stage'             => $data['current_stage'],
            ]);

            $project->parts()->delete();
            foreach ($parts as $item) {
                Part::create([
                    'project_id' => $project->id,
                    'part_name'  => $item['part_name'],
                    'quantity'   => $item['quantity'],
                    'unit'       => $item['unit'],
                    'unit_price' => $item['unit_price'],
                    'amount'     => round($item['quantity'] * $item['unit_price'], 2),
                ]);
            }

            if ($previousStage !== $data['current_stage']) {
                ProjectStage::create([
                    'project_id' => $project->id,
                    'stage'      => $data['current_stage'],
                    'note'       => 'Diubah dari form edit.',
                    'changed_by' => $request->user()->id,
                ]);
            }

            Payment::query()
                ->where('project_id', $project->id)
                ->whereIn('status', ['unpaid', 'rejected'])
                ->where('type', 'dp')
                ->update(['amount' => $grandSplit['dp']]);

            Payment::query()
                ->where('project_id', $project->id)
                ->whereIn('status', ['unpaid', 'rejected'])
                ->where('type', 'pelunasan')
                ->update(['amount' => $grandSplit['settlement']]);
        });

        log_activity('project_updated', 'project', $project->id, [
            'items' => count($parts),
            'dpp'   => $subtotal,
        ]);

        return redirect()->route('projects.show', $project)
            ->with('success', 'Perubahan proyek berhasil disimpan.');
    }

    public function updateStage(Request $request, Project $project): RedirectResponse
    {
        $action = (string) $request->input('action', '');
        if (!in_array($action, ['stage_advance', 'stage_rewind'], true)) {
            return redirect()->route('projects.show', $project);
        }

        $currentIndex = stage_index($project->current_stage);
        $targetIndex = $action === 'stage_advance' ? $currentIndex + 1 : $currentIndex - 1;
        $targetStage = stage_key_at($targetIndex);

        if ($targetStage === null) {
            return redirect()->route('projects.show', $project)
                ->with('error', $action === 'stage_advance'
                    ? 'Pesanan sudah berada di tahap terakhir.'
                    : 'Pesanan sudah berada di tahap awal.');
        }

        $previousStage = $project->current_stage;
        $note = trim((string) $request->input('note', ''));

        set_project_stage($project, $targetStage, $note ?: null, $request->user()->id);

        log_activity('stage_changed', 'project', $project->id, [
            'from' => $previousStage,
            'to'   => $targetStage,
        ]);

        $label = stage_label($targetStage);
        notify_project_owner(
            $project,
            'stage_changed',
            'Status pesanan ' . $project->project_name . ' (' . $project->project_number . ') kini: ' . $label . '.',
            'Status Pesanan Diperbarui',
            route('order-status.index', ['project' => $project->id], false)
        );

        return redirect()->route('projects.show', $project)
            ->with('success', 'Tahap pesanan diperbarui menjadi "' . $label . '".');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $number = $project->project_number;
        $name = $project->project_name;
        $id = $project->id;
        $proofPaths = $project->payments()->pluck('proof_path')->filter()->all();

        $project->delete();

        foreach ($proofPaths as $path) {
            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        }

        log_activity('project_deleted', 'project', $id, [
            'project_number' => $number,
            'project_name'   => $name,
        ]);

        return redirect()->route('projects.index')
            ->with('success', 'Proyek ' . $number . ' berhasil dihapus.');
    }

    private function nextDocumentNumber(string $column, string $prefix, ?int $excludeId = null): string
    {
        $pattern = $prefix . '/' . date('Ymd') . '/';
        $query = Project::query()->where($column, 'like', $pattern . '%')->lockForUpdate();
        if ($excludeId !== null) {
            $query->where('id', '<>', $excludeId);
        }

        $maxSeq = 0;
        foreach ($query->pluck($column) as $existing) {
            $val = (string) $existing;
            if (str_starts_with($val, $pattern)) {
                $suffix = substr($val, strlen($pattern));
                if (ctype_digit($suffix)) {
                    $maxSeq = max($maxSeq, (int) $suffix);
                }
            }
        }

        return $pattern . str_pad((string) ($maxSeq + 1), 3, '0', STR_PAD_LEFT);
    }

    private function isValidDate(string $value): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $dt !== false && $dt->format('Y-m-d') === $value;
    }

    private function readItems(Request $request): array
    {
        $items = [];
        $payload = (string) $request->input('items_payload', '');

        if ($payload !== '') {
            $decoded = json_decode($payload, true);
            if (is_array($decoded)) {
                foreach ($decoded as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $name = trim((string) ($row['part_name'] ?? ''));
                    if ($name === '') {
                        continue;
                    }
                    $items[] = [
                        'part_name'  => mb_substr($name, 0, 255),
                        'quantity'   => min(1000000, max(1, (int) ($row['quantity'] ?? 1))),
                        'unit'       => mb_substr(trim((string) ($row['unit'] ?? 'PCS')) ?: 'PCS', 0, 20),
                        'unit_price' => min(999999999999.99, max(0, (float) ($row['unit_price'] ?? 0))),
                    ];
                }

                return $items;
            }
        }

        foreach ((array) $request->input('items', []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['part_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $items[] = [
                'part_name'  => mb_substr($name, 0, 255),
                'quantity'   => min(1000000, max(1, (int) ($row['quantity'] ?? 1))),
                'unit'       => mb_substr(trim((string) ($row['unit'] ?? 'PCS')) ?: 'PCS', 0, 20),
                'unit_price' => min(999999999999.99, max(0, parse_indonesian_float($row['unit_price'] ?? 0))),
            ];
        }

        return $items;
    }

    private function customerAutocompleteList(): array
    {
        return Customer::query()
            ->orderBy('name')
            ->get(['id', 'name', 'address', 'phone'])
            ->map(function (Customer $c) {
                $meta = array_filter([$c->address ?: null, $c->phone ?: null]);

                return [
                    'id'   => (int) $c->id,
                    'name' => (string) $c->name,
                    'code' => '',
                    'meta' => implode(' · ', array_slice($meta, 0, 2)),
                ];
            })
            ->values()
            ->all();
    }
}
