@extends('layouts.app')

@section('title', auth()->user()->isAdmin() ? 'Daftar Proyek' : 'Proyek Saya')
@section('eyebrow', 'Manajemen')

@section('content')
@php
    $isAdmin = auth()->user()->isAdmin();
    $baseQuery = request()->except('page');
    $filterUrl = function (array $overrides = []) use ($baseQuery) {
        $merged = array_filter(array_merge($baseQuery, $overrides), static fn ($v) => $v !== '' && $v !== null);
        return route('projects.index', $merged);
    };

    $headActions = '';
    if ($isAdmin) {
        $exportParams = array_filter([
            'q' => $search, 'stage' => $stage, 'customer' => $customer ?: '', 'from' => $from, 'to' => $to,
        ]);
        $headActions .= btn('Export CSV', route('projects.export', $exportParams), 'secondary', ['icon' => 'download']);
        $headActions .= btn('Tambah Proyek', route('projects.create'), 'primary', ['icon' => 'plus', 'class' => 'ml-8']);
    }
@endphp

{!! page_head(
    $isAdmin ? 'Daftar Proyek' : 'Proyek Saya',
    $projects->total() . ' proyek ditemukan' . ($projects->total() ? ' dari ' . $projects->lastPage() . ' halaman' : ''),
    $headActions
) !!}

<form class="filter-panel" method="GET" action="{{ route('projects.index') }}" id="filterForm">
    <div class="filter-panel__search">
        <span class="filter-panel__search-icon">{!! icon('search', 'icon') !!}</span>
        <input type="search" name="q" value="{{ $search }}"
               placeholder="Cari nomor proyek, nama, PO, invoice, atau customer..."
               aria-label="Cari proyek" autocomplete="off">
        @if ($search !== '')
            <a class="filter-panel__clear" href="{{ $filterUrl(['q' => '']) }}"
               title="Bersihkan pencarian" aria-label="Bersihkan pencarian">{!! icon('close', 'icon') !!}</a>
        @endif
    </div>

    <div class="filter-panel__actions">
        <button type="button" class="btn btn--secondary" data-filter-toggle
                aria-expanded="{{ $activeFilters ? 'true' : 'false' }}" aria-controls="filterAdvanced">
            {!! icon('filter', 'btn__icon') !!}
            <span>Filter{{ $activeFilters ? ' (' . $activeFilters . ')' : '' }}</span>
        </button>
        <button type="submit" class="btn btn--primary">{!! icon('search', 'btn__icon') !!}<span>Cari</span></button>
    </div>

    <div class="filter-panel__advanced" id="filterAdvanced" {{ $activeFilters ? '' : 'hidden' }}>
        <div class="field">
            <label class="field__label" for="f-customer">Customer</label>
            @if ($isAdmin)
                <select id="f-customer" name="customer">
                    <option value="">Semua customer</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}" {{ $customer === (int) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            @else
                <input type="text" value="{{ auth()->user()->full_name }}" disabled>
            @endif
        </div>

        <div class="field">
            <label class="field__label" for="f-from">Tanggal PO dari</label>
            <input type="date" id="f-from" name="from" value="{{ $from }}">
        </div>

        <div class="field">
            <label class="field__label" for="f-to">Sampai</label>
            <input type="date" id="f-to" name="to" value="{{ $to }}">
        </div>

        <div class="field">
            <label class="field__label" for="f-sort">Urutkan</label>
            <select id="f-sort" name="sort">
                <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Terbaru</option>
                <option value="oldest" {{ $sort === 'oldest' ? 'selected' : '' }}>Terlama</option>
                <option value="amount" {{ $sort === 'amount' ? 'selected' : '' }}>Nilai terbesar</option>
                <option value="due" {{ $sort === 'due' ? 'selected' : '' }}>Jatuh tempo terdekat</option>
                <option value="number" {{ $sort === 'number' ? 'selected' : '' }}>Nomor proyek</option>
            </select>
        </div>

        <div class="field">
            <label class="field__label" for="f-per">Baris per halaman</label>
            <select id="f-per" name="per" data-autosubmit>
                @foreach ([10, 25, 50, 100] as $n)
                    <option value="{{ $n }}" {{ $perPage === $n ? 'selected' : '' }}>{{ $n }}</option>
                @endforeach
            </select>
        </div>

        @if ($stage !== '')
            <input type="hidden" name="stage" value="{{ $stage }}">
        @endif

        <div class="filter-panel__reset">
            <a class="btn btn--ghost" href="{{ route('projects.index') }}">{!! icon('refresh', 'btn__icon') !!}<span>Reset filter</span></a>
        </div>
    </div>
</form>

<nav class="chips" aria-label="Filter tahap pesanan">
    <a class="chip{{ $stage === '' ? ' is-active' : '' }}" href="{{ $filterUrl(['stage' => '']) }}">
        Semua <span class="chip__count">{{ array_sum($stageCounts) }}</span>
    </a>
    @foreach (order_stages() as $key => $info)
        @php $n = $stageCounts[$key] ?? 0; @endphp
        <a class="chip{{ $stage === $key ? ' is-active' : '' }}{{ $n === 0 ? ' is-empty' : '' }}"
           href="{{ $filterUrl(['stage' => $key]) }}">
            {!! icon($info['icon'], 'chip__icon') !!}
            {{ $info['label'] }}
            <span class="chip__count">{{ $n }}</span>
        </a>
    @endforeach
</nav>

@if ($projects->isEmpty())
    <div class="card">
        {!! empty_state(
            $search !== '' || $activeFilters ? 'Tidak ada proyek yang cocok' : 'Belum ada proyek',
            $search !== '' || $activeFilters
                ? 'Coba ubah kata kunci atau reset filter untuk melihat seluruh daftar.'
                : ($isAdmin ? 'Tambahkan proyek pertama untuk mulai mengelola pesanan.' : 'Proyek Anda akan muncul di sini setelah dibuat admin.'),
            $activeFilters
                ? '<a class="btn btn--secondary" href="' . route('projects.index') . '">' . icon('refresh', 'btn__icon') . '<span>Reset filter</span></a>'
                : ($isAdmin ? btn('Tambah Proyek', route('projects.create'), 'primary', ['icon' => 'plus']) : ''),
            'folder'
        ) !!}
    </div>
@else
    <div class="card card--flush">
        <div class="table-wrap">
            <table class="table table--cards">
                <thead>
                    <tr>
                        <th scope="col">Proyek</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Tanggal PO</th>
                        <th scope="col" class="num">Nilai</th>
                        <th scope="col">Tahap</th>
                        <th scope="col">Pembayaran</th>
                        <th scope="col" class="col-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($projects as $p)
                    @php
                        $settle = settlement_summary($p, $p->payments);
                        $customerLabel = $p->customer_display ?: ($p->customer_name ?: '-');
                    @endphp
                    <tr>
                        <td data-label="Proyek">
                            <a class="link-strong" href="{{ route('projects.show', $p) }}">{{ $p->project_name }}</a>
                            <div class="cell-meta">{{ $p->project_number }}</div>
                        </td>
                        <td data-label="Customer">
                            <span class="cell-value">{{ $customerLabel }}</span>
                            <div class="cell-meta">PO {{ $p->po_number ?: '-' }}</div>
                        </td>
                        <td data-label="Tanggal PO">
                            <span class="cell-value tabular">{{ format_tanggal_short($p->po_date) }}</span>
                            <div class="cell-meta">Kirim {{ format_tanggal_short($p->delivery_date) }}</div>
                        </td>
                        <td data-label="Nilai" class="num">
                            <span class="cell-value tabular font-heading">{{ rupiah($settle['total']) }}</span>
                            @if (!$settle['settled'])
                                <div class="cell-meta">Sisa {{ rupiah($settle['outstanding']) }}</div>
                            @else
                                <div class="cell-meta cell-meta--success">Lunas</div>
                            @endif
                        </td>
                        <td data-label="Tahap">{!! stage_badge($p->current_stage, $p->status) !!}</td>
                        <td data-label="Pembayaran">
                            @if ($settle['settled'])
                                {!! badge('Lunas', 'success') !!}
                            @elseif ($settle['waiting'] > 0)
                                {!! badge('Menunggu Verifikasi', 'warning') !!}
                            @elseif ($settle['paid'] > 0)
                                {!! badge('DP Terbayar', 'info') !!}
                            @else
                                {!! badge('Belum Dibayar', 'neutral') !!}
                            @endif
                            @if (!$settle['settled'] && $p->due_date_settlement)
                                <div class="cell-meta">{!! due_badge($p->due_date_settlement, false) !!}</div>
                            @endif
                        </td>
                        <td data-label="Aksi" class="col-actions">
                            @php
                                $menu = [
                                    ['label' => 'Lihat detail', 'href' => route('projects.show', $p), 'icon' => 'eye'],
                                ];
                                if ($isAdmin) {
                                    $menu[] = ['label' => 'Ubah proyek', 'href' => route('projects.edit', $p), 'icon' => 'pencil'];
                                    $menu[] = ['label' => 'Quotation (PDF)', 'href' => route('documents.generate', [$p, 'quotation']), 'icon' => 'file-pdf', 'target' => '_blank'];
                                    $menu[] = ['label' => 'Invoice (PDF)', 'href' => route('documents.generate', [$p, 'invoice']), 'icon' => 'file-pdf', 'target' => '_blank'];
                                    $menu[] = [
                                        'label'   => 'Hapus proyek',
                                        'post'    => route('projects.destroy', $p),
                                        'method'  => 'DELETE',
                                        'icon'    => 'trash',
                                        'danger'  => true,
                                        'confirm' => 'Hapus proyek "' . $p->project_name . '"? Item, pembayaran, dan riwayat akan ikut terhapus.',
                                    ];
                                } else {
                                    $menu[] = ['label' => 'Lihat status', 'href' => route('order-status.index', ['project' => $p->id]), 'icon' => 'truck'];
                                }
                            @endphp
                            {!! action_menu($menu) !!}
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if ($projects->lastPage() > 1)
        <nav class="pager" aria-label="Navigasi halaman">
            <span class="pager__info">
                Menampilkan {{ $projects->firstItem() }}-{{ $projects->lastItem() }} dari {{ $projects->total() }} proyek
            </span>
            <div class="pager__links">
                @if ($projects->onFirstPage())
                    <span class="pager__link is-disabled">{!! icon('chevron-left', 'icon') !!}<span>Sebelumnya</span></span>
                @else
                    <a class="pager__link" href="{{ $projects->previousPageUrl() }}" rel="prev">
                        {!! icon('chevron-left', 'icon') !!}<span>Sebelumnya</span>
                    </a>
                @endif

                @php
                    $start = max(1, $projects->currentPage() - 2);
                    $end = min($projects->lastPage(), $start + 4);
                    $start = max(1, $end - 4);
                @endphp
                @for ($i = $start; $i <= $end; $i++)
                    <a class="pager__page{{ $i === $projects->currentPage() ? ' is-active' : '' }}"
                       href="{{ $projects->url($i) }}"
                       {!! $i === $projects->currentPage() ? 'aria-current="page"' : '' !!}>{{ $i }}</a>
                @endfor

                @if ($projects->hasMorePages())
                    <a class="pager__link" href="{{ $projects->nextPageUrl() }}" rel="next">
                        <span>Berikutnya</span>{!! icon('chevron-right', 'icon') !!}
                    </a>
                @else
                    <span class="pager__link is-disabled"><span>Berikutnya</span>{!! icon('chevron-right', 'icon') !!}</span>
                @endif
            </div>
        </nav>
    @endif
@endif
@endsection

@push('scripts')
<script>
(function () {
    var toggle = document.querySelector("[data-filter-toggle]");
    var panel = document.getElementById("filterAdvanced");
    if (toggle && panel) {
        toggle.addEventListener("click", function () {
            panel.hidden = !panel.hidden;
            toggle.setAttribute("aria-expanded", panel.hidden ? "false" : "true");
        });
        panel.querySelectorAll("select, input").forEach(function (el) {
            if (el.hasAttribute("data-autosubmit")) { return; }
            el.addEventListener("change", function () { document.getElementById("filterForm").submit(); });
        });
    }
})();
</script>
@endpush
