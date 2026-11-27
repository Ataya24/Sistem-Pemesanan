@extends('layouts.app')

@section('title', 'Kelola Users')
@section('eyebrow', 'Administrasi')

@section('content')
@php
    $baseQuery = request()->except('page');
    $usersUrl = function (array $overrides = []) use ($baseQuery) {
        $merged = array_filter(array_merge($baseQuery, $overrides), static fn ($v) => $v !== '' && $v !== null);
        return route('users.index', $merged);
    };
@endphp

{!! page_head(
    'Kelola Users',
    $users->total() . ' akun terdaftar',
    btn('Tambah User', route('users.create'), 'primary', ['icon' => 'plus'])
) !!}

<form class="filter-panel" method="GET" action="{{ route('users.index') }}">
    <div class="filter-panel__search">
        <span class="filter-panel__search-icon">{!! icon('search', 'icon') !!}</span>
        <input type="search" name="q" value="{{ $search }}"
               placeholder="Cari username, email, nama, atau customer..." aria-label="Cari user" autocomplete="off">
        @if ($search !== '')
            <a class="filter-panel__clear" href="{{ $usersUrl(['q' => '']) }}"
               title="Bersihkan" aria-label="Bersihkan pencarian">{!! icon('close', 'icon') !!}</a>
        @endif
    </div>
    <div class="filter-panel__actions">
        <button type="submit" class="btn btn--primary">{!! icon('search', 'btn__icon') !!}<span>Cari</span></button>
        <a class="btn btn--secondary" href="{{ route('users.export', array_filter(['q' => $search, 'role' => $role])) }}">
            {!! icon('download', 'btn__icon') !!}<span>Export CSV</span>
        </a>
    </div>
</form>

<nav class="chips" aria-label="Filter role">
    <a class="chip{{ $role === '' ? ' is-active' : '' }}" href="{{ $usersUrl(['role' => '']) }}">
        Semua <span class="chip__count">{{ array_sum($counts) }}</span>
    </a>
    <a class="chip{{ $role === 'admin' ? ' is-active' : '' }}" href="{{ $usersUrl(['role' => 'admin']) }}">
        Admin <span class="chip__count">{{ $counts['admin'] ?? 0 }}</span>
    </a>
    <a class="chip{{ $role === 'user' ? ' is-active' : '' }}" href="{{ $usersUrl(['role' => 'user']) }}">
        User <span class="chip__count">{{ $counts['user'] ?? 0 }}</span>
    </a>
</nav>

@if ($users->isEmpty())
    <div class="card">
        {!! empty_state('Tidak ada user', 'Coba ubah kata kunci pencarian atau tambah user baru.', btn('Tambah User', route('users.create'), 'primary', ['icon' => 'plus']), 'users') !!}
    </div>
@else
    <div class="card card--flush">
        <div class="table-wrap">
            <table class="table table--cards">
                <thead>
                    <tr>
                        <th scope="col">User</th>
                        <th scope="col">Kontak</th>
                        <th scope="col">Role</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Dibuat</th>
                        <th scope="col" class="col-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td data-label="User">
                            <div class="cell-id">
                                <span class="avatar avatar--sm">{{ initials($u->full_name) }}</span>
                                <div class="cell-id__body">
                                    <div class="cell-value">{{ $u->full_name }}</div>
                                    <div class="cell-meta">{{ '@' . $u->username }}</div>
                                </div>
                            </div>
                        </td>
                        <td data-label="Kontak"><span class="cell-value">{{ $u->email }}</span></td>
                        <td data-label="Role">{!! role_badge($u->role) !!}</td>
                        <td data-label="Customer">
                            @if ($u->customer_name)
                                <span class="cell-value">{{ $u->customer_name }}</span>
                                <div class="cell-meta">{{ $u->customer?->projects_count ?? 0 }} proyek terlihat</div>
                            @elseif ($u->isAdmin())
                                <span class="text-muted caption">Akses penuh (admin)</span>
                            @else
                                {!! badge('Belum tertaut', 'warning') !!}
                            @endif
                        </td>
                        <td data-label="Dibuat"><span class="cell-value tabular">{{ format_tanggal_short($u->created_at) }}</span></td>
                        <td data-label="Aksi" class="col-actions">
                            @php
                                $menu = [
                                    ['label' => 'Ubah user', 'href' => route('users.edit', $u), 'icon' => 'pencil'],
                                ];
                                if ((int) $u->id !== (int) auth()->id()) {
                                    $menu[] = [
                                        'label'   => 'Hapus user',
                                        'post'    => route('users.destroy', $u),
                                        'method'  => 'DELETE',
                                        'icon'    => 'trash',
                                        'danger'  => true,
                                        'confirm' => 'Hapus akun "' . $u->full_name . '"? Tindakan ini permanen.',
                                    ];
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

    @if ($users->lastPage() > 1)
        <nav class="pager" aria-label="Navigasi halaman">
            <span class="pager__info">Menampilkan {{ $users->firstItem() }}-{{ $users->lastItem() }} dari {{ $users->total() }} user</span>
            <div class="pager__links">
                @if ($users->onFirstPage())
                    <span class="pager__link is-disabled">{!! icon('chevron-left', 'icon') !!}<span>Sebelumnya</span></span>
                @else
                    <a class="pager__link" href="{{ $users->previousPageUrl() }}">{!! icon('chevron-left', 'icon') !!}<span>Sebelumnya</span></a>
                @endif
                @php
                    $start = max(1, $users->currentPage() - 2);
                    $end = min($users->lastPage(), $start + 4);
                    $start = max(1, $end - 4);
                @endphp
                @for ($i = $start; $i <= $end; $i++)
                    <a class="pager__link{{ $i === $users->currentPage() ? ' is-active' : '' }}" href="{{ $users->url($i) }}">{{ $i }}</a>
                @endfor
                @if ($users->hasMorePages())
                    <a class="pager__link" href="{{ $users->nextPageUrl() }}"><span>Berikutnya</span>{!! icon('chevron-right', 'icon') !!}</a>
                @else
                    <span class="pager__link is-disabled"><span>Berikutnya</span>{!! icon('chevron-right', 'icon') !!}</span>
                @endif
            </div>
        </nav>
    @endif
@endif
@endsection
