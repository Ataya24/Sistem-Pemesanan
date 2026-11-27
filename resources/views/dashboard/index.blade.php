@extends('layouts.app')

@section('title', 'Dashboard')
@section('eyebrow', auth()->user()->isAdmin() ? 'Panel Admin' : 'Panel Customer')

@section('content')
@php $isAdmin = auth()->user()->isAdmin(); @endphp

{!! page_head(
    $greeting . ', ' . (auth()->user()->full_name ?? 'Pengguna'),
    $isAdmin ? 'Ringkasan seluruh proyek, pembayaran, dan pengiriman.' : 'Ringkasan proyek dan tagihan Anda.',
    $isAdmin
        ? btn('Tambah Proyek', route('projects.create'), 'primary', ['icon' => 'plus'])
          . btn('Export CSV', route('dashboard.export'), 'secondary', ['icon' => 'download'])
        : btn('Lihat Proyek', route('projects.index'), 'primary', ['icon' => 'folder'])
) !!}

@if ($isAdmin && $pendingProofs->isNotEmpty())
<div class="alert alert--warning mb-16" role="status">
    {!! icon('upload', 'alert__icon') !!}
    <div class="alert__body">
        <strong>{{ $pendingProofs->count() }} bukti bayar menunggu verifikasi.</strong>
        <div class="row-gap-8 mt-8">
            @foreach ($pendingProofs as $proof)
                <a class="btn btn--secondary btn--sm" href="{{ route('projects.show', $proof->project_id) }}#payments">
                    {{ $proof->project?->project_number }}
                    · {{ payment_type_labels()[$proof->type] ?? $proof->type }}
                </a>
            @endforeach
        </div>
    </div>
</div>
@endif

@if (!$isAdmin && $settlementReminders->isNotEmpty())
<div class="alert alert--info mb-16" role="status">
    {!! icon('clock', 'alert__icon') !!}
    <div class="alert__body">
        <strong>Pengingat pelunasan 10%.</strong>
        @foreach ($settlementReminders as $rem)
            <div style="margin-top:4px;">
                {{ $rem->project_name }} ({{ $rem->project_number }})
                : {!! due_badge($rem->due_date_settlement) !!}
                <a href="{{ route('pelunasan.index', ['project' => $rem->id]) }}">Bayar sekarang</a>
            </div>
        @endforeach
    </div>
</div>
@endif

<div class="stat-grid">
    {!! stat_card('Total Proyek', (string) $counts['total'], 'folder', [
        'tone' => 'accent',
        'hint' => $counts['cancelled'] ? $counts['cancelled'] . ' dibatalkan' : 'Semua proyek aktif',
        'href' => route('projects.index'),
    ]) !!}
    {!! stat_card('Total Pembayaran', rupiah($totalValue), 'coins', [
        'tone' => 'info',
        'hint' => 'DPP + PPN seluruh proyek',
    ]) !!}
    {!! stat_card('Pending', (string) $counts['pending'], 'clock', [
        'tone' => 'warning',
        'hint' => 'Menunggu pembayaran DP',
        'href' => route('projects.index', ['status' => 'pending']),
    ]) !!}
    {!! stat_card('Dalam Pengerjaan', (string) $counts['in_progress'], 'factory', [
        'tone' => 'warning',
        'hint' => 'Produksi, QC, siap kirim',
        'href' => route('projects.index', ['status' => 'in_progress']),
    ]) !!}
    {!! stat_card('Selesai', (string) $counts['completed'], 'check-badge', [
        'tone' => 'success',
        'hint' => 'Pesanan tuntas',
        'href' => route('projects.index', ['status' => 'completed']),
    ]) !!}
</div>

<div class="split">
    <div class="stack">
        <section class="card">
            {!! section_head('Pendapatan 12 Bulan Terakhir', 'Berdasarkan DPP (nilai sebelum PPN) per tanggal PO.') !!}
            <div class="card__body">
                <div class="chart" role="img" aria-label="Grafik pendapatan 12 bulan terakhir">
                    @foreach ($chart as $point)
                        @php $height = $chartMax > 0 ? max(3, round($point['value'] / $chartMax * 100)) : 3; @endphp
                        <div class="chart__col" title="{{ $point['label'] }}: {{ rupiah($point['value']) }}">
                            <span class="chart__value">{{ $point['value'] > 0 ? rupiah($point['value']) : '-' }}</span>
                            <div class="chart__bar" style="height: {{ $point['value'] > 0 ? $height : 3 }}%;"></div>
                            <span class="chart__label">{{ $point['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="card">
            {!! section_head(
                'Proyek Terbaru',
                'Enam proyek terakhir yang dibuat.',
                btn('Lihat Semua', route('projects.index'), 'ghost', ['icon' => 'arrow-right'])
            ) !!}

            @if ($recentProjects->isEmpty())
                {!! empty_state(
                    'Belum ada proyek',
                    $isAdmin ? 'Buat proyek pertama Anda untuk mulai mencatat pesanan.' : 'Pesanan Anda akan tampil di sini setelah admin membuatkannya.',
                    $isAdmin ? btn('Tambah Proyek', route('projects.create'), 'primary', ['icon' => 'plus']) : '',
                    'folder'
                ) !!}
            @else
                <div class="table-wrap">
                    <table class="table table--cards">
                        <thead>
                            <tr>
                                <th>No. Proyek</th>
                                <th>Nama Proyek</th>
                                <th>Tanggal PO</th>
                                <th class="cell-right">Total</th>
                                <th>Status</th>
                                <th class="cell-actions">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($recentProjects as $project)
                            @php $summary = settlement_summary($project, $project->payments); @endphp
                            <tr>
                                <td class="cell-strong cell-mono" data-label="No. Proyek">
                                    <a href="{{ route('projects.show', $project) }}">{{ $project->project_number }}</a>
                                </td>
                                <td data-label="Nama Proyek">
                                    <div class="truncate" style="max-width:280px;" title="{{ $project->project_name }}">
                                        {{ $project->project_name }}
                                    </div>
                                    <div class="text-xs text-muted">{{ $project->customer_name ?? '-' }}</div>
                                </td>
                                <td data-label="Tanggal PO">{{ format_tanggal_short($project->po_date) }}</td>
                                <td class="cell-right cell-mono" data-label="Total">{{ rupiah($summary['total']) }}</td>
                                <td data-label="Status">{!! stage_badge($project->current_stage, $project->status) !!}</td>
                                <td class="cell-actions" data-label="Aksi">
                                    {!! icon_btn('eye', route('projects.show', $project), 'Lihat detail') !!}
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <div class="stack">
        <section class="card">
            {!! section_head('Total Piutang', 'Sisa tagihan yang belum terverifikasi.') !!}
            <div class="card__body">
                <div class="font-heading tabular" style="font-size:32px;letter-spacing:-.02em;color:var(--text);">
                    {{ rupiah($receivable) }}
                </div>
                <p class="caption mt-8">
                    @if ($receivable <= 0.01)
                        Semua tagihan sudah terverifikasi.
                    @else
                        Dari total kontrak {{ rupiah($totalValue) }}.
                    @endif
                </p>
                <div class="progress mt-16">
                    @php $paidRatio = $totalValue > 0 ? min(100, round(($totalValue - $receivable) / $totalValue * 100)) : 100; @endphp
                    <div class="progress__fill progress__fill--success" style="width:{{ $paidRatio }}%"></div>
                </div>
                <div class="between mt-8 text-xs text-muted">
                    <span>Terbayar {{ $paidRatio }}%</span>
                    <span>{{ rupiah($totalValue - $receivable) }}</span>
                </div>
            </div>
        </section>

        <section class="card">
            {!! section_head('Pengiriman Terdekat', 'Berdasarkan tanggal pengiriman.') !!}
            @if ($upcomingDeliveries->isEmpty())
                <div class="card__body">
                    <p class="caption">Tidak ada pengiriman terjadwal.</p>
                </div>
            @else
                <div class="card__body" style="padding-top:8px;padding-bottom:8px;">
                    @foreach ($upcomingDeliveries as $delivery)
                        @php $isLate = (int) $delivery->days_left < 0; @endphp
                        <div class="between" style="padding:10px 0;border-bottom:1px solid var(--border);">
                            <div style="min-width:0;">
                                <a class="truncate" href="{{ route('projects.show', $delivery) }}"
                                   style="display:block;font-weight:500;font-size:13.5px;">
                                    {{ $delivery->project_name }}
                                </a>
                                <span class="text-xs text-muted">{{ format_tanggal_short($delivery->delivery_date) }}</span>
                            </div>
                            @if ($isLate)
                                {!! badge('Telat ' . abs((int) $delivery->days_left) . ' hari', 'danger') !!}
                            @elseif ((int) $delivery->days_left === 0)
                                {!! badge('Hari ini', 'warning') !!}
                            @else
                                {!! badge($delivery->days_left . ' hari lagi', 'neutral') !!}
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($lateDeliveries->isNotEmpty())
        <section class="card" style="border-color:var(--danger-border);">
            {!! section_head('Terlambat', 'Perlu tindak lanjut.') !!}
            <div class="card__body" style="padding-top:8px;padding-bottom:8px;">
                @foreach ($lateDeliveries as $late)
                    <div class="between" style="padding:10px 0;border-bottom:1px solid var(--border);">
                        <div style="min-width:0;">
                            <a class="truncate" href="{{ route('projects.show', $late) }}"
                               style="display:block;font-weight:500;font-size:13.5px;">
                                {{ $late->project_name }}
                            </a>
                            <span class="text-xs text-muted">{{ format_tanggal_short($late->delivery_date) }}</span>
                        </div>
                        {!! badge(abs((int) $late->days_left) . ' hari', 'danger') !!}
                    </div>
                @endforeach
            </div>
        </section>
        @endif
    </div>
</div>
@endsection
