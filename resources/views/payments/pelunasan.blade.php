@extends('layouts.app')

@section('title', 'Pelunasan 10%')
@section('eyebrow', 'Pembayaran')

@section('content')
{!! page_head(
    'Pelunasan 10%',
    $open
        ? count($open) . ' tagihan terbuka · total ' . rupiah($totalOutstanding)
        : 'Tidak ada tagihan terbuka',
    btn('Proyek Saya', route('projects.index'), 'secondary', ['icon' => 'folder'])
) !!}

<div class="stat-grid mb-20">
    {!! stat_card('Tagihan terbuka', (string) count($open), 'wallet', ['tone' => 'warning', 'hint' => 'Perlu diselesaikan']) !!}
    {!! stat_card('Total sisa', rupiah($totalOutstanding), 'coins', ['tone' => 'accent', 'hint' => 'Seluruh proyek']) !!}
    {!! stat_card('Sudah lunas', (string) count($done), 'check-badge', ['tone' => 'success', 'hint' => 'Tidak ada sisa']) !!}
</div>

@if ($open)
    <div class="card">
        {!! section_head('Tagihan Terbuka', 'Transfer sesuai nominal, lalu unggah bukti pembayaran.') !!}
        <div class="card__body">
            @foreach ($open as $entry)
                @php
                    $p = $entry['project'];
                    $s = $entry['summary'];
                    $split = money_split($s['total']);
                    $due = $p->due_date_settlement;
                    $state = due_state($due);
                @endphp
                <div class="pay-card">
                    <div class="pay-card__main">
                        <div class="pay-card__title">{{ $p->project_name }}</div>
                        <div class="pay-card__meta">
                            <span class="tabular">{{ $p->project_number }}</span>
                            {!! stage_badge($p->current_stage, $p->status) !!}
                            {!! due_badge($due, false) !!}
                        </div>
                        @if ($state === 'late')
                            <div class="notice notice--danger mt-8">
                                {!! icon('alert', 'icon') !!}
                                <div>Pelunasan sudah melewati jatuh tempo. Segera selesaikan agar pesanan dapat diserahkan.</div>
                            </div>
                        @elseif ($entry['waiting'])
                            <div class="notice notice--info mt-8">
                                {!! icon('clock', 'icon') !!}
                                <div>Bukti pembayaran sudah diunggah dan sedang menunggu verifikasi admin.</div>
                            </div>
                        @endif
                    </div>
                    <div class="pay-card__amount">
                        <div class="pay-card__label">{{ $s['paid'] > 0 ? 'Sisa Pelunasan' : 'Sisa Tagihan (DP + Pelunasan)' }}</div>
                        <div class="pay-card__value tabular">{{ rupiah($s['outstanding']) }}</div>
                        <div class="pay-card__label mt-8">dari total {{ rupiah($s['total']) }}</div>
                        <div class="pay-card__actions">
                            <a class="btn btn--secondary btn--sm" href="{{ route('projects.show', $p) }}#payments">
                                {!! icon('eye', 'btn__icon') !!}<span>Detail</span>
                            </a>
                            @if (!$entry['waiting'])
                                <a class="btn btn--primary btn--sm" href="{{ route('payments.upload.form', $p) }}">
                                    {!! icon('upload', 'btn__icon') !!}<span>Bayar &amp; Upload Bukti</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@else
    <div class="card">
        {!! empty_state(
            'Tidak ada tagihan terbuka',
            $done ? 'Semua pelunasan Anda sudah terverifikasi. Terima kasih.' : 'Tagihan pelunasan muncul setelah DP diverifikasi oleh admin.',
            btn('Lihat Proyek', route('projects.index'), 'secondary', ['icon' => 'folder']),
            'check-badge'
        ) !!}
    </div>
@endif

@if ($done)
    <div class="card mt-20">
        {!! section_head('Sudah Lunas', count($done) . ' proyek') !!}
        <div class="table-wrap">
            <table class="table table--cards">
                <thead>
                    <tr>
                        <th scope="col">Proyek</th>
                        <th scope="col" class="num">Total</th>
                        <th scope="col">Tahap</th>
                        <th scope="col" class="col-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($done as $entry)
                    @php $p = $entry['project']; $s = $entry['summary']; @endphp
                    <tr>
                        <td data-label="Proyek">
                            <a class="link-strong" href="{{ route('projects.show', $p) }}">{{ $p->project_name }}</a>
                            <div class="cell-meta">{{ $p->project_number }}</div>
                        </td>
                        <td data-label="Total" class="num tabular">{{ rupiah($s['total']) }}</td>
                        <td data-label="Tahap">{!! stage_badge($p->current_stage, $p->status) !!}</td>
                        <td data-label="Aksi" class="col-actions">
                            {!! icon_btn('eye', route('projects.show', $p) . '#payments', 'Lihat pembayaran') !!}
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
