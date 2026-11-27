@php
    $cssVer = @filemtime(public_path('assets/css/app.css')) ?: 1;
    $jsVer = @filemtime(public_path('assets/js/app.js')) ?: 1;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>@yield('title', 'Masuk') · Sistem Pemesanan</title>

<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/images/favicon-32.png') }}">
<link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/images/favicon-16.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/images/apple-touch-icon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@300;400;500;600&display=swap">
<link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v={{ $cssVer }}">

<style>
    .auth {
        min-height: 100vh;
        display: grid;
        place-items: center;
        padding: 24px 16px;
        background: var(--gray-10);
    }
    .auth__wrap {
        width: 100%;
        max-width: 896px;
    }
    .auth__card {
        display: grid;
        grid-template-columns: 5fr 7fr;
        background: var(--white);
        border: 1px solid var(--gray-20);
        border-top: 4px solid var(--ibm-blue-60);
        border-radius: 0;
        overflow: hidden;
    }
    .auth__card.is-entering {
        animation: ibm-page-enter 180ms var(--ease-enter) both;
    }
    .auth__brand-panel {
        background: var(--gray-100);
        color: var(--white);
        padding: 40px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        border-right: 1px solid var(--gray-80);
    }
    .auth__logo-box {
        display: inline-flex;
        align-items: center;
        background: var(--white);
        padding: 12px 16px;
        margin-bottom: 32px;
    }
    .auth__logo-box img {
        height: 44px;
        width: auto;
        object-fit: contain;
    }
    .auth__brand-title {
        font-family: var(--font-heading);
        font-weight: 300;
        font-size: 30px;
        line-height: 1.2;
        letter-spacing: -0.015em;
        color: var(--white);
        margin: 0;
    }
    .auth__brand-desc {
        margin-top: 16px;
        font-size: 14px;
        line-height: 1.6;
        color: var(--gray-30);
    }
    .auth__brand-foot {
        margin-top: 32px;
        padding-top: 16px;
        border-top: 1px solid var(--gray-80);
        font-size: 12px;
        line-height: 1.5;
        color: #a8a8a8;
    }
    .auth__form-panel {
        background: var(--white);
        padding: 40px;
    }
    .auth__title {
        font-family: var(--font-heading);
        font-weight: 400;
        font-size: 24px;
        line-height: 1.25;
        letter-spacing: -0.01em;
        color: var(--gray-100);
        margin: 0 0 8px;
    }
    .auth__subtitle {
        font-size: 14px;
        color: var(--gray-60);
        margin-bottom: 24px;
    }
    @media (max-width: 768px) {
        .auth__card {
            grid-template-columns: 1fr;
        }
        .auth__brand-panel {
            padding: 32px;
            border-right: 0;
            border-bottom: 1px solid var(--gray-80);
        }
        .auth__form-panel {
            padding: 32px;
        }
    }
</style>
</head>
<body>
<div class="auth">
    <main class="auth__wrap">
        @yield('content')
    </main>
</div>

<script src="{{ asset('assets/js/app.js') }}?v={{ $jsVer }}"></script>
</body>
</html>
