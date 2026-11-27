@extends('layouts.app')

@section('title', 'Ubah User')
@section('eyebrow', '@' . $user->username)

@section('content')
{!! page_head(
    'Ubah User',
    'Kosongkan kolom password bila tidak ingin mengubahnya.',
    btn('Kembali', route('users.index'), 'secondary', ['icon' => 'arrow-left'])
) !!}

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

<form method="POST" action="{{ route('users.update', $user) }}">
    @csrf
    @method('PUT')

    <div class="split">
        <div class="card">
            {!! section_head('Data Akun') !!}
            <div class="card__body">
                <div class="field">
                    <label class="field__label" for="full_name">Nama Lengkap <span class="field__req">*</span></label>
                    <input class="input" type="text" id="full_name" name="full_name" required value="{{ old('full_name', $user->full_name) }}">
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label class="field__label" for="username">Username <span class="field__req">*</span></label>
                        <input class="input" type="text" id="username" name="username" required
                               pattern="[A-Za-z0-9._\-]{3,50}" value="{{ old('username', $user->username) }}">
                    </div>
                    <div class="field">
                        <label class="field__label" for="email">Email <span class="field__req">*</span></label>
                        <input class="input" type="email" id="email" name="email" required value="{{ old('email', $user->email) }}">
                    </div>
                </div>

                <hr class="divider">

                <div class="field">
                    <label class="field__label" for="password">Password Baru <span class="caption">(opsional)</span></label>
                    <div class="input-group">
                        <input class="input" type="password" id="password" name="password"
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
                    <p class="pw-meter__label">Biarkan kosong untuk mempertahankan password saat ini.</p>
                </div>

                <div class="field mb-0">
                    <label class="field__label" for="confirm_password">Konfirmasi Password Baru</label>
                    <input class="input" type="password" id="confirm_password" name="confirm_password" autocomplete="new-password">
                </div>
            </div>
        </div>

        <div class="stack">
            <div class="card sticky-side">
                {!! section_head('Role & Akses') !!}
                <div class="card__body">
                    @php $oldRole = old('role', $user->role ?? 'user'); @endphp
                    <div class="field">
                        <span class="field__label">Role</span>
                        <div class="choice-list">
                            <label class="choice">
                                <input type="radio" name="role" value="user" data-role-radio {{ $oldRole === 'user' ? 'checked' : '' }}>
                                <span class="choice__radio" aria-hidden="true"></span>
                                <span class="choice__body">
                                    <span class="choice__title">User (Customer)</span>
                                    <span class="choice__desc">Hanya melihat proyek milik customernya.</span>
                                </span>
                            </label>
                            <label class="choice">
                                <input type="radio" name="role" value="admin" data-role-radio {{ $oldRole === 'admin' ? 'checked' : '' }}>
                                <span class="choice__radio" aria-hidden="true"></span>
                                <span class="choice__body">
                                    <span class="choice__title">Admin</span>
                                    <span class="choice__desc">Akses penuh ke semua proyek dan pengaturan.</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="field mb-0">
                        <label class="field__label" for="customer_id">Customer</label>
                        <select class="select" id="customer_id" name="customer_id">
                            <option value="0">- Tidak ditautkan -</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c->id }}" {{ (int) old('customer_id', $user->customer_id ?? 0) === (int) $c->id ? 'selected' : '' }}>
                                    {{ $c->name }}
                                </option>
                            @endforeach
                        </select>
                        @if ($visible !== null)
                            <p class="field__hint">Saat ini akun ini dapat melihat {{ $visible }} proyek.</p>
                        @else
                            <p class="field__hint">Wajib untuk role User.</p>
                        @endif
                    </div>

                    <div class="form-actions">
                        <a class="btn btn--secondary" href="{{ route('users.index') }}">Batal</a>
                        <button type="submit" class="btn btn--primary">
                            {!! icon('check', 'btn__icon') !!}<span>Simpan Perubahan</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="card">
                {!! section_head('Info Akun') !!}
                <div class="card__body">
                    <dl class="kv">
                        <div class="kv__row"><dt>ID</dt><dd class="tabular">{{ $user->id }}</dd></div>
                        <div class="kv__row"><dt>Dibuat</dt><dd>{{ format_datetime($user->created_at) }}</dd></div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</form>

@if ((int) $user->id !== (int) auth()->id())
    <div class="card mt-16" style="max-width:420px;margin-left:auto;">
        <div class="card__body">
            <form method="POST" action="{{ route('users.destroy', $user) }}" style="margin:0;"
                  data-confirm='Hapus akun "{{ $user->full_name }}"? Tindakan ini permanen.'>
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn--danger-ghost btn--block">
                    {!! icon('trash', 'btn__icon') !!}<span>Hapus Akun</span>
                </button>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    var select = document.getElementById("customer_id");
    function sync() {
        var picked = document.querySelector("[data-role-radio]:checked");
        var isUser = !picked || picked.value === "user";
        if (select && select.closest(".field")) { select.closest(".field").style.opacity = isUser ? "1" : ".6"; }
    }
    document.querySelectorAll("[data-role-radio]").forEach(function (r) { r.addEventListener("change", sync); });
    sync();
})();
</script>
@endpush
