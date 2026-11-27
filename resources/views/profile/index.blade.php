@extends('layouts.app')

@section('title', 'Profil Saya')
@section('eyebrow', 'Akun')

@section('content')
{!! page_head('Profil Saya', 'Kelola data akun dan kata sandi Anda.') !!}

@if ($errors->any())
    <div class="alert alert--danger mb-16" role="alert">
        {!! icon('alert', 'alert__icon') !!}
        <div class="alert__body">
            @foreach ($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    </div>
@endif

<div class="split">
    <div class="stack">
        <div class="card">
            {!! section_head('Data Profil') !!}
            <form method="POST" action="{{ route('profile.update') }}" class="card__body">
                @csrf

                <div class="field">
                    <label class="field__label" for="full_name">Nama Lengkap <span class="field__req">*</span></label>
                    <input class="input" type="text" id="full_name" name="full_name" required
                           value="{{ old('full_name', $user->full_name) }}">
                </div>

                <div class="field">
                    <label class="field__label" for="email">Email <span class="field__req">*</span></label>
                    <input class="input" type="email" id="email" name="email" required
                           value="{{ old('email', $user->email) }}">
                </div>

                <div class="field mb-0">
                    <label class="field__label" for="username">Username</label>
                    <input class="input" type="text" id="username" value="{{ $user->username }}" readonly>
                    <p class="field__hint">Username hanya dapat diubah oleh admin.</p>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary">
                        {!! icon('check', 'btn__icon') !!}<span>Simpan Profil</span>
                    </button>
                </div>
            </form>
        </div>

        <div class="card" id="keamanan">
            {!! section_head('Ubah Password') !!}
            <form method="POST" action="{{ route('profile.password') }}" class="card__body">
                @csrf

                <div class="field">
                    <label class="field__label" for="current_password">Password Saat Ini <span class="field__req">*</span></label>
                    <div class="input-group">
                        <input class="input" type="password" id="current_password" name="current_password" required
                               autocomplete="current-password">
                        <button type="button" class="input-group__btn" data-toggle-password="current_password"
                                aria-label="Tampilkan password">{!! icon('eye', 'icon') !!}</button>
                    </div>
                </div>

                <div class="field">
                    <label class="field__label" for="password">Password Baru <span class="field__req">*</span></label>
                    <div class="input-group">
                        <input class="input" type="password" id="password" name="password" required
                               autocomplete="new-password" data-pw-meter="pwMeter">
                        <button type="button" class="input-group__btn" data-toggle-password="password"
                                aria-label="Tampilkan password">{!! icon('eye', 'icon') !!}</button>
                    </div>
                    <div class="pw-meter" id="pwMeter">
                        <span class="pw-meter__bar"></span>
                        <span class="pw-meter__bar"></span>
                        <span class="pw-meter__bar"></span>
                        <span class="pw-meter__bar"></span>
                    </div>
                    <p class="pw-meter__label">Gunakan minimal 8 karakter, kombinasi huruf dan angka.</p>
                </div>

                <div class="field mb-0">
                    <label class="field__label" for="confirm_password">Konfirmasi Password Baru <span class="field__req">*</span></label>
                    <input class="input" type="password" id="confirm_password" name="confirm_password" required
                           autocomplete="new-password">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary">
                        {!! icon('shield', 'btn__icon') !!}<span>Ubah Password</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="stack">
        <div class="card sticky-side">
            {!! section_head('Akun') !!}
            <div class="card__body">
                <div class="between mb-16">
                    <span class="avatar" style="width:52px;height:52px;font-size:17px;">{{ initials($user->full_name) }}</span>
                    {!! role_badge($user->role) !!}
                </div>
                <dl class="kv">
                    <div class="kv__row"><dt>Username</dt><dd>{{ '@' . $user->username }}</dd></div>
                    <div class="kv__row"><dt>Role</dt><dd>{{ $user->isAdmin() ? 'Admin' : 'User' }}</dd></div>
                    <div class="kv__row"><dt>Customer</dt><dd>{{ $customer?->name ?? '-' }}</dd></div>
                    <div class="kv__row"><dt>Terdaftar</dt><dd>{{ format_tanggal_short($user->created_at) }}</dd></div>
                </dl>
            </div>
        </div>

        @if ($customer && !empty($customer->address))
            <div class="card">
                {!! section_head('Alamat Terdaftar') !!}
                <div class="card__body">
                    <p class="text-sm">{!! nl2br(e($customer->address)) !!}</p>
                    <p class="caption mt-8">Alamat ini dipakai pada dokumen proyek Anda.</p>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
