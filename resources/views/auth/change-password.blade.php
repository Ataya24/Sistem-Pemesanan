@extends('layouts.guest')

@section('title', 'Ubah Password')

@section('content')
<div class="auth__card">
    <h1 class="auth__title">Ubah Password</h1>
    <p class="auth__subtitle">Masukkan username atau email Anda, lalu buat password baru.</p>

    @if ($errors->any())
        <div class="alert alert--danger" role="alert" style="margin-bottom:18px;">
            {!! icon('alert', 'alert__icon') !!}
            <div class="alert__body">
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
                @if ($remaining > 0 && $remaining < $maxAttempts)
                    <div style="margin-top:6px;font-size:12.5px;">Sisa percobaan: {{ $remaining }}.</div>
                @endif
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('password.reset.submit') }}" novalidate>
        @csrf

        <div class="field">
            <label class="field__label" for="username">Username atau Email</label>
            <input class="input" type="text" id="username" name="username" autocomplete="username"
                   value="{{ old('username') }}"
                   placeholder="nama@perusahaan.co.id" required autofocus>
        </div>

        <div class="field">
            <label class="field__label" for="password">Password Baru</label>
            <div class="input-group">
                <input class="input" type="password" id="password" name="password"
                       autocomplete="new-password" placeholder="Minimal 8 karakter" required
                       data-pw-meter="pwMeter">
                <button type="button" class="input-group__btn" data-toggle-password="password"
                        aria-label="Tampilkan password">{!! icon('eye', '') !!}</button>
            </div>
            <div class="pw-meter" id="pwMeter">
                <span class="pw-meter__bar"></span>
                <span class="pw-meter__bar"></span>
                <span class="pw-meter__bar"></span>
                <span class="pw-meter__bar"></span>
            </div>
            <p class="pw-meter__label">Minimal 8 karakter, sebaiknya gabungan huruf dan angka.</p>
        </div>

        <div class="field">
            <label class="field__label" for="confirm_password">Konfirmasi Password Baru</label>
            <input class="input" type="password" id="confirm_password" name="confirm_password"
                   autocomplete="new-password" placeholder="Ulangi password baru" required>
        </div>

        <button type="submit" class="btn btn--primary btn--block" style="margin-top:6px;">
            {!! icon('shield', 'btn__icon') !!}
            <span>Simpan Password Baru</span>
        </button>
    </form>

    <div class="auth__foot">
        <a href="{{ route('login') }}">Kembali ke halaman masuk</a>
        <div style="margin-top:10px;">
            Tidak yakin dengan username Anda? Hubungi admin Teknopro.
        </div>
    </div>
</div>
@endsection
