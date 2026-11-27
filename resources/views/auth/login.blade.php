@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="auth__card">
    <div class="auth__brand-panel">
        <div>
            <div class="auth__logo-box">
                <img src="{{ asset('assets/images/logo_teknopro_removeb_trim.png') }}" alt="TEKNOPRO">
            </div>
            <h1 class="auth__brand-title">Sistem Pemesanan</h1>
            <p class="auth__brand-desc">
                Sistem terpadu pengelolaan quotation, Purchase Order, invoice, pelunasan, dan pemantauan status pesanan pelanggan.
            </p>
        </div>
        <p class="auth__brand-foot">
            Lupa password atau belum punya akun? Hubungi admin Teknopro untuk bantuan akses.
        </p>
    </div>

    <div class="auth__form-panel">
        <h2 class="auth__title">Masuk ke akun Anda</h2>
        <p class="auth__subtitle">Masukkan username atau email serta password yang diberikan administrator.</p>

        @if (session('success'))
            <div class="alert alert--success" role="alert" style="margin-bottom:18px;">
                {!! icon('check', 'alert__icon') !!}
                <div class="alert__body">{{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert--danger" role="alert" style="margin-bottom:18px;">
                {!! icon('alert', 'alert__icon') !!}
                <div class="alert__body">{{ session('error') }}</div>
            </div>
        @endif

        @if (session('auth_error'))
            <div class="alert alert--danger" role="alert" style="margin-bottom:18px;">
                {!! icon('alert', 'alert__icon') !!}
                <div class="alert__body">{{ session('auth_error') }}</div>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf

            <div class="field">
                <label class="field__label" for="username">Username atau Email</label>
                <input class="input" type="text" id="username" name="username" autocomplete="username"
                       value="{{ old('username') }}"
                       placeholder="nama@perusahaan.co.id" required autofocus>
            </div>

            <div class="field">
                <label class="field__label" for="password">Password</label>
                <div class="input-group">
                    <input class="input" type="password" id="password" name="password"
                           autocomplete="current-password" placeholder="Masukkan password" required>
                    <button type="button" class="input-group__btn" data-toggle-password="password" aria-label="Tampilkan password">
                        {!! icon('eye', '') !!}
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn--primary btn--block" style="margin-top:8px;">
                <span>Masuk</span>
            </button>
        </form>
    </div>
</div>
@endsection
