@php
    $authUser = auth()->user();
    $isAdmin = $authUser && $authUser->isAdmin();
    $fullName = $authUser?->full_name ?? 'Pengguna';
    $username = $authUser?->username ?? '';

    $unread = $authUser
        ? \App\Models\AppNotification::query()->where('user_id', $authUser->id)->whereNull('read_at')->count()
        : 0;
    $headerNotifications = $authUser
        ? \App\Models\AppNotification::query()->where('user_id', $authUser->id)->orderByDesc('created_at')->orderByDesc('id')->limit(12)->get()
        : collect();

    $navItems = $isAdmin
        ? [
            ['label' => 'Dashboard',      'route' => 'dashboard',          'icon' => 'home',     'match' => ['dashboard']],
            ['label' => 'Daftar Proyek',  'route' => 'projects.index',     'icon' => 'folder',   'match' => ['projects.index', 'projects.show', 'projects.edit']],
            ['label' => 'Tambah Proyek',  'route' => 'projects.create',    'icon' => 'plus',     'match' => ['projects.create']],
            ['label' => 'Pelunasan',      'route' => 'pelunasan.index',    'icon' => 'wallet',   'match' => ['pelunasan.index']],
            ['label' => 'Status Pesanan', 'route' => 'order-status.index', 'icon' => 'truck',    'match' => ['order-status.index']],
            ['divider' => true],
            ['label' => 'Customer',       'route' => 'customers.index',    'icon' => 'building', 'match' => ['customers.index']],
            ['label' => 'Kelola Users',   'route' => 'users.index',        'icon' => 'users',    'match' => ['users.index', 'users.create', 'users.edit']],
            ['label' => 'Pengaturan',     'route' => 'settings.index',     'icon' => 'settings', 'match' => ['settings.index']],
        ]
        : [
            ['label' => 'Dashboard',      'route' => 'dashboard',          'icon' => 'home',     'match' => ['dashboard']],
            ['label' => 'Proyek Saya',    'route' => 'projects.index',     'icon' => 'folder',   'match' => ['projects.index', 'projects.show']],
            ['label' => 'Pelunasan 10%',  'route' => 'pelunasan.index',    'icon' => 'wallet',   'match' => ['pelunasan.index']],
            ['label' => 'Status Pesanan', 'route' => 'order-status.index', 'icon' => 'truck',    'match' => ['order-status.index']],
        ];

    $cssVer = @filemtime(public_path('assets/css/app.css')) ?: 1;
    $jsVer = @filemtime(public_path('assets/js/app.js')) ?: 1;
    $purchaseOrderUrl = config('services.purchase_order.url') ?: (
        str_ends_with(request()->getHost(), '.test')
            ? request()->getScheme() . '://sistem_pengadaan.test'
            : (in_array(request()->getPort(), [80, 443, null], true)
                ? request()->getSchemeAndHttpHost() . '/sistem_pengadaan/public'
                : 'http://' . request()->getHost() . '/sistem_pengadaan/public')
    );
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light">
<title>@yield('title', 'Dashboard') · Sistem Pemesanan</title>

<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/images/favicon-32.png') }}">
<link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/images/favicon-16.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/images/apple-touch-icon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@300;400;500;600&display=swap">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@300;400;500;600&display=swap" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@300;400;500;600&display=swap"></noscript>

<link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v={{ $cssVer }}">
</head>
<body class="@yield('body_class')">
<a href="#main-content" class="skip-link">Lewati ke konten utama</a>

<div class="scrim" data-sidebar-close></div>

<div class="shell">
    <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
        <a class="sidebar__brand" href="{{ route('dashboard') }}">
            <span class="sidebar__logo">
                <img src="{{ asset('assets/images/logo_teknopro_removeb.png') }}" alt="TEKNOPRO">
            </span>
        </a>

        @foreach ($navItems as $item)
            @if (!empty($item['divider']))
                <div class="sidebar__section">Administrasi</div>
                @continue
            @endif
            @php $active = request()->routeIs($item['match']); @endphp
            <a class="nav-item{{ $active ? ' is-active' : '' }}"
               href="{{ route($item['route']) }}"
               {!! $active ? 'aria-current="page"' : '' !!}>
                {!! icon($item['icon'], 'icon') !!}
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach

        <div class="sidebar__footer">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-item" style="width:100%;border:0;background:transparent;cursor:pointer;">
                    {!! icon('logout', 'icon') !!}
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="main">
        <header class="header">
            <button type="button" class="header__toggle" data-sidebar-toggle aria-label="Buka menu">
                {!! icon('menu', 'icon') !!}
            </button>

            <h1 class="header__title">
                <span class="header__eyebrow">@yield('eyebrow', 'TEKNOPRO')</span>
                @yield('title', 'Dashboard')
            </h1>

            <div class="header__actions">
                <a href="{{ $purchaseOrderUrl }}" class="btn btn--tertiary btn--sm" style="white-space:nowrap;">
                    Ke Pengadaan
                </a>

                <div class="bell" data-bell>
                    <button type="button" class="icon-btn" data-bell-trigger aria-haspopup="true" aria-expanded="false"
                            title="Notifikasi" aria-label="Notifikasi{{ $unread ? " ({$unread} belum dibaca)" : '' }}">
                        {!! icon('bell', 'icon-btn__icon') !!}
                        @if ($unread > 0)
                            <span class="bell__dot" data-bell-count>{{ $unread > 99 ? '99+' : $unread }}</span>
                        @endif
                    </button>

                    <div class="notif-panel" role="dialog" aria-label="Daftar notifikasi">
                        <div class="notif-panel__head">
                            <span class="notif-panel__title">Notifikasi</span>
                            @if ($unread > 0)
                                <form method="POST" action="{{ route('notifications.action') }}" style="margin:0;">
                                    @csrf
                                    <input type="hidden" name="action" value="read_all">
                                    <button type="submit" class="btn btn--ghost btn--sm">Tandai semua dibaca</button>
                                </form>
                            @endif
                        </div>
                        <div class="notif-list">
                            @forelse ($headerNotifications as $n)
                                <a class="notif{{ $n->read_at ? '' : ' is-unread' }}"
                                   href="{{ route('notifications.goto', $n) }}">
                                    <span class="notif__icon">{!! icon(notification_icon($n->type), 'icon') !!}</span>
                                    <span class="notif__body">
                                        @if (!empty($n->title))
                                            <span class="notif__title">{{ $n->title }}</span>
                                        @endif
                                        <span class="notif__text">{{ $n->message }}</span>
                                        <span class="notif__time">{{ format_datetime($n->created_at) }}</span>
                                    </span>
                                </a>
                            @empty
                                <p class="notif-panel__empty">Belum ada notifikasi.</p>
                            @endforelse
                        </div>
                        <div style="padding:8px 12px;border-top:1px solid var(--border);text-align:center;">
                            <a href="{{ route('notifications.index') }}" class="text-xs">Lihat semua notifikasi</a>
                        </div>
                    </div>
                </div>

                <span class="header__divider"></span>

                <div class="profile" data-profile>
                    <button type="button" class="profile__trigger" data-profile-trigger aria-haspopup="true" aria-expanded="false">
                        <span class="avatar">{{ initials($fullName) }}</span>
                        <span class="profile__name">{{ $fullName }}</span>
                        {!! icon('chevron-down', 'profile__caret') !!}
                    </button>
                    <div class="profile__panel" role="menu">
                        <div class="profile__head">
                            <div class="profile__fullname">{{ $fullName }}</div>
                            <div class="profile__meta">{{ $username }} · {{ $isAdmin ? 'Admin' : 'User' }}</div>
                        </div>
                        <a class="menu__item" role="menuitem" href="{{ route('profile.index') }}">
                            {!! icon('user', 'menu__icon') !!} Profil Saya
                        </a>
                        @if ($isAdmin)
                            <a class="menu__item" role="menuitem" href="{{ route('settings.index') }}">
                                {!! icon('settings', 'menu__icon') !!} Pengaturan
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="menu__item is-danger" role="menuitem">
                                {!! icon('logout', 'menu__icon') !!} Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main id="main-content" tabindex="-1" class="page">
            @if (session('success') || session('error') || session('warning'))
                <div class="flash-stack">
                    @foreach (['success' => ['success', 'check'], 'warning' => ['warning', 'alert'], 'error' => ['danger', 'alert']] as $key => [$tone, $icn])
                        @if (session($key))
                            <div class="alert alert--{{ $tone }}" role="status" data-flash>
                                {!! icon($icn, 'alert__icon') !!}
                                <div class="alert__body">{{ session($key) }}</div>
                                <button type="button" class="alert__close" data-dismiss aria-label="Tutup">{!! icon('close', 'alert__close-icon') !!}</button>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<div class="toast-stack" id="toastStack" aria-live="polite" aria-atomic="false"></div>

<div class="modal" id="confirmModal" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
    <div class="modal__backdrop" data-modal-cancel></div>
    <div class="modal__dialog">
        <span class="modal__icon">{!! icon('alert', 'icon') !!}</span>
        <h2 class="modal__title" id="confirmTitle">Konfirmasi</h2>
        <p class="modal__text" id="confirmText">Apakah Anda yakin?</p>
        <div class="modal__actions">
            <button type="button" class="btn btn--secondary" data-modal-cancel>Batal</button>
            <button type="button" class="btn btn--danger" data-modal-confirm>Ya, lanjutkan</button>
        </div>
    </div>
</div>

<script src="{{ asset('assets/js/app.js') }}?v={{ $jsVer }}"></script>
@stack('scripts')
</body>
</html>
