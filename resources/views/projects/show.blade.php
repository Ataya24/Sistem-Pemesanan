@extends('layouts.app')

@section('title', 'Detail Proyek')
@section('eyebrow', $project->project_number)

@section('content')
@php
    $isAdmin = auth()->user()->isAdmin();
    $headActions = $isAdmin
        ? btn('Edit Proyek', route('projects.edit', $project), 'secondary', ['icon' => 'pencil'])
          . btn('Invoice PDF', route('documents.generate', [$project, 'invoice']), 'primary', ['icon' => 'file-pdf', 'class' => 'ml-8', 'attrs' => ['target' => '_blank']])
        : btn('Status Pesanan', route('order-status.index', ['project' => $project->id]), 'primary', ['icon' => 'truck']);
@endphp

{!! page_head($project->project_name, 'Dibuat ' . format_datetime($project->created_at), $headActions) !!}

<div class="stage-bar" data-reveal>
    <div class="stage-bar__info">
        <div class="stage-bar__label">Tahap saat ini</div>
        <div class="stage-bar__value">{{ stage_label($project->current_stage) }}</div>
        <div class="cell-meta">
            {{ $currentIndex + 1 }} dari {{ count(order_stages()) }} tahap
            @if ($settle['settled']) · <span class="text-success">Pembayaran lunas</span>@endif
        </div>
    </div>
    <div class="stage-bar__actions">
        @if ($isAdmin)
            @if ($prevStage !== null)
                <form method="POST" action="{{ route('projects.stage', $project) }}" style="margin:0;"
                      data-confirm='Kembalikan pesanan ke tahap "{{ stage_label($prevStage) }}"?'>
                    @csrf
                    <input type="hidden" name="action" value="stage_rewind">
                    <button type="submit" class="btn btn--secondary">
                        {!! icon('chevron-left', 'btn__icon') !!}<span>Kembali ke {{ stage_label($prevStage) }}</span>
                    </button>
                </form>
            @endif
            @if ($nextStage !== null)
                <form method="POST" action="{{ route('projects.stage', $project) }}" style="margin:0;">
                    @csrf
                    <input type="hidden" name="action" value="stage_advance">
                    <button type="submit" class="btn btn--primary">
                        <span>Lanjut ke {{ stage_label($nextStage) }}</span>
                        {!! icon('chevron-right', 'btn__icon') !!}
                    </button>
                </form>
            @else
                <span class="badge badge--success"><span class="badge__dot"></span>Pesanan Selesai</span>
            @endif
        @else
            {!! stage_badge($project->current_stage, $project->status) !!}
        @endif
    </div>
</div>

<nav class="tabs" data-tabs>
    @php
        $tabs = [
            'info'      => ['label' => 'Informasi',  'icon' => 'info',    'count' => null],
            'items'     => ['label' => 'Item',       'icon' => 'list',    'count' => $project->parts->count()],
            'payments'  => ['label' => 'Pembayaran', 'icon' => 'wallet',  'count' => $project->payments->count()],
            'documents' => ['label' => 'Dokumen',    'icon' => 'file',    'count' => 2],
            'history'   => ['label' => 'Riwayat',    'icon' => 'history', 'count' => $logs->count() + $project->stages->count()],
        ];
    @endphp
    @foreach ($tabs as $key => $tab)
        <button type="button" class="tab" data-tab="{{ $key }}" role="tab"
                aria-selected="false" aria-controls="panel-{{ $key }}">
            {!! icon($tab['icon'], 'tab__icon') !!}
            <span>{{ $tab['label'] }}</span>
            @if ($tab['count'] !== null)
                <span class="tab__count">{{ $tab['count'] }}</span>
            @endif
        </button>
    @endforeach
</nav>

{{-- TAB: Informasi --}}
<section class="tab-panel" data-tab-panel="info" id="panel-info" role="tabpanel">
    <div class="split">
        <div class="stack">
            <div class="card">
                {!! section_head('Informasi Proyek') !!}
                <div class="card__body">
                    <div class="info-grid">
                        <div class="info-row">
                            <div class="info-row__label">Nomor Proyek</div>
                            <div class="info-row__value tabular">{{ $project->project_number }}</div>
                        </div>
                        <div class="info-row">
                            <div class="info-row__label">Customer</div>
                            <div class="info-row__value">{{ $project->customer?->name ?? ($project->customer_name ?: '-') }}</div>
                        </div>
                        <div class="info-row">
                            <div class="info-row__label">Nomor Quotation</div>
                            <div class="info-row__value tabular">{{ $project->quotation_number ?: '-' }}</div>
                        </div>
                        <div class="info-row">
                            <div class="info-row__label">Nomor PO</div>
                            <div class="info-row__value tabular">{{ $project->po_number ?: '-' }}</div>
                        </div>
                        <div class="info-row">
                            <div class="info-row__label">Tanggal PO</div>
                            <div class="info-row__value tabular">{{ format_tanggal_short($project->po_date) }}</div>
                        </div>
                        <div class="info-row">
                            <div class="info-row__label">Target Pengiriman</div>
                            <div class="info-row__value tabular">{{ format_tanggal_short($project->delivery_date) }}</div>
                        </div>
                        <div class="info-row">
                            <div class="info-row__label">Nomor Invoice</div>
                            <div class="info-row__value tabular">{{ $project->invoice_number ?: '-' }}</div>
                        </div>
                        <div class="info-row">
                            <div class="info-row__label">Jatuh Tempo Pelunasan</div>
                            <div class="info-row__value">
                                {{ format_tanggal_short($project->due_date_settlement) }}
                                @if ($project->due_date_settlement && !$settle['settled'])
                                    {!! due_badge($project->due_date_settlement, false) !!}
                                @endif
                            </div>
                        </div>
                        @php $addr = $project->customer_address ?: $project->customer?->address; @endphp
                        @if ($addr)
                            <div class="info-row info-row--wide">
                                <div class="info-row__label">Alamat Customer</div>
                                <div class="info-row__value">{!! nl2br(e($addr)) !!}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card">
                {!! section_head('Progres Pesanan', 'Tahapan berjalan dari pesanan diterima sampai selesai.') !!}
                <div class="card__body">
                    {!! order_timeline($project->current_stage, $project->stages) !!}
                </div>
            </div>
        </div>

        <div class="stack">
            <div class="card">
                <div class="summary">
                    <div class="summary__title">{!! icon('receipt', 'icon') !!} Ringkasan Nilai</div>
                    {!! money_summary((float) $project->total_payment_exclude_ppn, (float) $project->ppn_rate, [
                        ['label' => 'Terbayar (terverifikasi)', 'value' => rupiah($settle['paid'])],
                        ['label' => 'Sisa tagihan', 'value' => rupiah($settle['outstanding']), 'muted' => true],
                    ]) !!}
                    <div class="summary__note">
                        DP 90% = <strong class="tabular">{{ rupiah(money_split($settle['total'])['dp']) }}</strong><br>
                        Pelunasan 10% = <strong class="tabular">{{ rupiah(money_split($settle['total'])['settlement']) }}</strong>
                    </div>
                </div>
            </div>

            <div class="card">
                {!! section_head('Status Pembayaran') !!}
                <div class="card__body">
                    @if ($settle['settled'])
                        <div class="notice notice--success">
                            {!! icon('check-badge', 'icon') !!}
                            <div>Seluruh tagihan proyek ini sudah terverifikasi lunas.</div>
                        </div>
                    @elseif ($settle['waiting'] > 0)
                        <div class="notice notice--warning">
                            {!! icon('clock', 'icon') !!}
                            <div>Ada bukti pembayaran senilai <strong>{{ rupiah($settle['waiting']) }}</strong> menunggu verifikasi admin.</div>
                        </div>
                    @else
                        <div class="notice notice--info">
                            {!! icon('info', 'icon') !!}
                            <div>Sisa tagihan <strong>{{ rupiah($settle['outstanding']) }}</strong> belum dibayar.</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

{{-- TAB: Item --}}
<section class="tab-panel" data-tab-panel="items" id="panel-items" role="tabpanel" hidden>
    <div class="split">
        <div class="card card--flush">
            {!! section_head('Item Pekerjaan', $project->parts->count() . ' baris item') !!}
            @if ($project->parts->isEmpty())
                {!! empty_state('Belum ada item', 'Item ditambahkan saat proyek dibuat atau diubah.', '', 'list') !!}
            @else
                <div class="table-wrap">
                    <table class="table table--cards">
                        <thead>
                            <tr>
                                <th scope="col" style="width:40px">#</th>
                                <th scope="col">Nama Item</th>
                                <th scope="col" class="num">Qty</th>
                                <th scope="col">Unit</th>
                                <th scope="col" class="num">Harga Satuan</th>
                                <th scope="col" class="num">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                        @php $subtotal = 0.0; @endphp
                        @foreach ($project->parts as $idx => $part)
                            @php $subtotal += (float) $part->amount; @endphp
                            <tr>
                                <td data-label="#" class="tabular text-muted">{{ $idx + 1 }}</td>
                                <td data-label="Item"><span class="cell-value">{{ $part->part_name }}</span></td>
                                <td data-label="Qty" class="num tabular">{{ $part->quantity }}</td>
                                <td data-label="Unit">{{ $part->unit ?? 'PCS' }}</td>
                                <td data-label="Harga" class="num tabular">{{ rupiah($part->unit_price) }}</td>
                                <td data-label="Jumlah" class="num tabular font-heading">{{ rupiah($part->amount) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card sticky-side">
            <div class="summary">
                <div class="summary__title">{!! icon('coins', 'icon') !!} Perhitungan</div>
                {!! money_summary((float) $project->total_payment_exclude_ppn, (float) $project->ppn_rate, [
                    ['label' => 'Jumlah item', 'value' => rupiah($project->parts->sum('amount')), 'muted' => true],
                ], 'Total Tagihan') !!}
                <div class="summary__note">
                    Nilai total dihitung otomatis dari item (DPP + PPN), bukan diisi manual.
                </div>
            </div>
        </div>
    </div>
</section>

{{-- TAB: Pembayaran --}}
<section class="tab-panel" data-tab-panel="payments" id="panel-payments" role="tabpanel" hidden>
    <div class="split">
        <div class="card">
            {!! section_head(
                'Riwayat Pembayaran',
                'DP 90% dan pelunasan 10% dari nilai proyek.',
                btn('Bayar & Upload Bukti', route('payments.upload.form', $project), 'primary', ['icon' => 'upload'])
            ) !!}
            <div class="card__body">
                @if ($project->payments->isEmpty())
                    {!! empty_state(
                        'Belum ada pembayaran tercatat',
                        $isAdmin ? 'Pembayaran muncul setelah customer mengunggah bukti transfer.' : 'Unggah bukti transfer DP atau pelunasan untuk memulai proses verifikasi.',
                        btn('Upload Bukti Bayar', route('payments.upload.form', $project), 'primary', ['icon' => 'upload']),
                        'wallet'
                    ) !!}
                @else
                    @foreach ($project->payments as $pay)
                        @php $isImage = $pay->proof_path && preg_match('/\.(jpe?g|png)$/i', (string) $pay->proof_path); @endphp
                        <div class="proof">
                            <div class="proof__thumb">
                                @if ($pay->proof_path && $isImage)
                                    <img src="{{ route('payments.proof', $pay) }}" alt="Bukti pembayaran">
                                @else
                                    {!! icon($pay->proof_path ? 'file-pdf' : 'wallet', 'icon') !!}
                                @endif
                            </div>
                            <div class="proof__body">
                                <div class="proof__title">
                                    {{ payment_type_labels()[$pay->type] ?? ucfirst($pay->type) }}
                                    · {{ rupiah($pay->amount) }}
                                    {!! payment_badge($pay->status) !!}
                                </div>
                                <div class="proof__meta">
                                    @if ($pay->paid_at)Dibayar {{ format_tanggal_short($pay->paid_at) }} · @endif
                                    {{ ucfirst((string) ($pay->method ?: 'transfer')) }}
                                    @if ($pay->uploader) · diunggah oleh {{ $pay->uploader->full_name }}@endif
                                    @if ($pay->verified_at) · diverifikasi {{ format_datetime($pay->verified_at) }}@endif
                                </div>
                                @if ($pay->proof_original_name)
                                    <div class="proof__meta">Bukti: {{ $pay->proof_original_name }}</div>
                                @endif
                                @if ($pay->status === 'rejected' && $pay->reject_reason)
                                    <div class="proof__reason">
                                        <strong>Alasan penolakan:</strong> {{ $pay->reject_reason }}
                                    </div>
                                @endif
                            </div>
                            <div class="proof__actions">
                                @if ($pay->proof_path)
                                    <a class="btn btn--secondary btn--sm" target="_blank" href="{{ route('payments.proof', $pay) }}">
                                        {!! icon('eye', 'btn__icon') !!}<span>Lihat Bukti</span>
                                    </a>
                                @endif
                                @if ($isAdmin && $pay->status === 'waiting')
                                    <form method="POST" action="{{ route('payments.verify', $pay) }}" style="margin:0;">
                                        @csrf
                                        <input type="hidden" name="decision" value="verify">
                                        <button type="submit" class="btn btn--success btn--sm">
                                            {!! icon('check', 'btn__icon') !!}<span>Verifikasi</span>
                                        </button>
                                    </form>
                                    <a class="btn btn--danger-ghost btn--sm" href="{{ route('payments.verify.form', $pay) }}">
                                        {!! icon('x', 'btn__icon') !!}<span>Tolak</span>
                                    </a>
                                @elseif ($isAdmin && $pay->status === 'verified')
                                    <form method="POST" action="{{ route('payments.verify', $pay) }}" style="margin:0;"
                                          data-confirm="Batalkan verifikasi pembayaran ini? Proyek akan kembali menunjukkan tagihan ini sebagai belum lunas.">
                                        @csrf
                                        <input type="hidden" name="decision" value="unverify">
                                        <button type="submit" class="btn btn--secondary btn--sm">
                                            {!! icon('x', 'btn__icon') !!}<span>Batalkan Verifikasi</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>

        <div class="stack">
            <div class="card">
                <div class="summary">
                    <div class="summary__title">{!! icon('wallet', 'icon') !!} Rekap Pembayaran</div>
                    <dl class="kv">
                        <div class="kv__row"><dt>Total tagihan</dt><dd class="tabular">{{ rupiah($settle['total']) }}</dd></div>
                        <div class="kv__row"><dt>Terverifikasi</dt><dd class="tabular text-success">{{ rupiah($settle['paid']) }}</dd></div>
                        <div class="kv__row"><dt>Menunggu verifikasi</dt><dd class="tabular">{{ rupiah($settle['waiting']) }}</dd></div>
                        <div class="kv__row"><dt>Sisa tagihan</dt><dd class="tabular">{{ rupiah($settle['outstanding']) }}</dd></div>
                        <div class="kv__row"><dt>Jatuh tempo 10%</dt><dd>{{ format_tanggal_short($project->due_date_settlement) }}</dd></div>
                    </dl>
                    @if ($settle['total'] > 0)
                        @php $pct = min(100, (int) round($settle['paid'] / $settle['total'] * 100)); @endphp
                        <div class="progress mt-16" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress__fill{{ $pct >= 100 ? ' progress__fill--success' : '' }}" style="width: {{ $pct }}%"></div>
                        </div>
                        <p class="caption mt-8">{{ $pct }}% terbayar</p>
                    @endif
                </div>
            </div>

            <div class="card">
                {!! section_head('Rekening Tujuan', 'Transfer sesuai nominal, lalu unggah bukti.') !!}
                <div class="card__body">
                    <dl class="kv">
                        <div class="kv__row"><dt>Bank</dt><dd>{{ setting('bank_name', '-') }}</dd></div>
                        <div class="kv__row"><dt>Nomor Rekening</dt><dd class="tabular">
                            {{ setting('bank_account_number', '-') }}
                            @php $acct = (string) setting('bank_account_number', ''); @endphp
                            @if ($acct !== '')
                                <button type="button" class="icon-btn" data-copy="{{ $acct }}"
                                        title="Salin nomor rekening">{!! icon('file', 'icon-btn__icon') !!}</button>
                            @endif
                        </dd></div>
                        <div class="kv__row"><dt>Atas Nama</dt><dd>{{ setting('bank_account_name', '-') }}</dd></div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- TAB: Dokumen --}}
<section class="tab-panel" data-tab-panel="documents" id="panel-documents" role="tabpanel" hidden>
    <div class="card">
        {!! section_head(
            'Preview Kwitansi (Invoice)',
            'Nomor ' . ($project->invoice_number ?: '-') . ' · ' . ($settle['settled'] ? 'Lunas' : 'Sisa tagihan ' . rupiah($settle['outstanding'])),
            '<div class="row-gap-8">'
                . btn('Quotation PDF', route('documents.generate', [$project, 'quotation']), 'secondary', ['icon' => 'file-pdf', 'attrs' => ['target' => '_blank']])
                . btn('Buka Tab Baru', route('documents.generate', [$project, 'invoice']), 'secondary', ['icon' => 'file-pdf', 'attrs' => ['target' => '_blank']])
                . btn('Unduh Kwitansi PDF', route('documents.generate', [$project, 'invoice', 'download' => 1]), 'primary', ['icon' => 'download'])
                . '</div>'
        ) !!}
        <div class="card__body" style="padding: 0;">
            <iframe
                src="{{ route('documents.generate', [$project, 'invoice', 'preview' => 1]) }}#toolbar=1&navpanes=0"
                title="Preview Kwitansi Invoice {{ $project->invoice_number ?: $project->project_number }}"
                loading="lazy"
                style="width: 100%; height: 680px; border: 0; display: block; border-radius: 0 0 var(--radius) var(--radius); background: #f8fafc;">
            </iframe>
        </div>
    </div>
</section>

{{-- TAB: Riwayat --}}
<section class="tab-panel" data-tab-panel="history" id="panel-history" role="tabpanel" hidden>
    <div class="split">
        <div class="card">
            {!! section_head('Riwayat Aktivitas', 'Perubahan status, verifikasi pembayaran, dan perubahan data dicatat otomatis.') !!}
            <div class="card__body">
                @if ($logs->isEmpty())
                    {!! empty_state('Belum ada aktivitas', 'Aktivitas muncul setelah proyek diubah atau diverifikasi.', '', 'history') !!}
                @else
                    <div class="vtimeline">
                        @php
                            $actionLabels = [
                                'project_created'    => ['Proyek dibuat', 'folder'],
                                'project_updated'    => ['Proyek diubah', 'pencil'],
                                'project_deleted'    => ['Proyek dihapus', 'trash'],
                                'stage_changed'      => ['Tahap pesanan diubah', 'truck'],
                                'payment_uploaded'   => ['Bukti pembayaran diunggah', 'upload'],
                                'payment_verified'   => ['Pembayaran diverifikasi', 'check-badge'],
                                'payment_unverified' => ['Verifikasi pembayaran dibatalkan', 'alert'],
                                'payment_rejected'   => ['Pembayaran ditolak', 'alert'],
                                'documents_sent'     => ['Dokumen dicetak', 'file'],
                                'login'              => ['Login', 'user'],
                                'logout'             => ['Logout', 'logout'],
                            ];
                        @endphp
                        @foreach ($logs as $log)
                            @php [$label, $icn] = $actionLabels[$log->action] ?? [ucwords(str_replace('_', ' ', $log->action)), 'info']; @endphp
                            <div class="vtimeline__item">
                                <span class="vtimeline__marker">{!! icon($icn, 'icon') !!}</span>
                                <div class="vtimeline__content">
                                    <div class="vtimeline__title">{{ $label }}</div>
                                    <div class="vtimeline__meta">
                                        {{ format_datetime($log->created_at) }}
                                        @if ($log->user) · {{ $log->user->full_name }}@endif
                                    </div>
                                    @if (is_array($log->meta) && $log->meta)
                                        <div class="vtimeline__note">
                                            @php
                                                $bits = [];
                                                foreach ($log->meta as $k => $v) {
                                                    $bits[] = str_replace('_', ' ', $k) . ': ' . (is_scalar($v) ? (string) $v : json_encode($v));
                                                }
                                            @endphp
                                            {{ implode(' · ', $bits) }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="card sticky-side">
            {!! section_head('Riwayat Tahapan') !!}
            <div class="card__body">
                @if ($project->stages->isEmpty())
                    <p class="caption">Belum ada perubahan tahapan tercatat.</p>
                @else
                    <div class="vtimeline">
                        @foreach ($project->stages->reverse() as $row)
                            <div class="vtimeline__item">
                                <span class="vtimeline__marker">{!! icon(order_stages()[$row->stage]['icon'] ?? 'info', 'icon') !!}</span>
                                <div class="vtimeline__content">
                                    <div class="vtimeline__title">{{ stage_label($row->stage) }}</div>
                                    <div class="vtimeline__meta">
                                        {{ format_datetime($row->created_at) }}
                                        @if ($row->changer) · {{ $row->changer->full_name }}@endif
                                    </div>
                                    @if ($row->note)
                                        <div class="vtimeline__note">{{ $row->note }}</div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
