@extends('layouts.app')

@section('title', 'Customer')
@section('eyebrow', 'Administrasi')

@section('content')
{!! page_head(
    'Customer',
    $customers->count() . ' customer terdaftar',
    btn('Tambah Proyek', route('projects.create'), 'secondary', ['icon' => 'plus'])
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

@if ($unlinked > 0)
    <div class="notice notice--warning mb-16">
        {!! icon('alert', 'icon') !!}
        <div>
            {{ $unlinked }} akun user belum terhubung ke customer mana pun. Tanpa tautan ini
            mereka tidak akan melihat proyek apa pun di halaman <em>Proyek Saya</em>.
            <a href="{{ route('users.index') }}">Kelola Users</a>
        </div>
    </div>
@endif

<div class="split">
    <div class="card card--flush">
        {!! section_head('Daftar Customer') !!}
        @if ($customers->isEmpty())
            {!! empty_state('Belum ada customer', 'Tambahkan customer pertama melalui formulir di samping.', '', 'building') !!}
        @else
            <div class="table-wrap">
                <table class="table table--cards">
                    <thead>
                        <tr>
                            <th scope="col">Customer</th>
                            <th scope="col">Kontak</th>
                            <th scope="col" class="num">Proyek</th>
                            <th scope="col">Akun Terhubung</th>
                            <th scope="col" class="col-actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($customers as $c)
                        <tr>
                            <td data-label="Customer">
                                <div class="cell-id">
                                    <span class="avatar avatar--sm avatar--building">{{ initials($c->name) }}</span>
                                    <div class="cell-id__body">
                                        <div class="cell-value">{{ $c->name }}</div>
                                        <div class="cell-meta">ID {{ $c->id }}</div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Kontak">
                                @if ($c->phone)
                                    <div class="cell-value tabular">{{ $c->phone }}</div>
                                @endif
                                @if ($c->email)
                                    <div class="cell-meta">{{ $c->email }}</div>
                                @endif
                                @if ($c->address)
                                    <div class="cell-meta">{{ \Illuminate\Support\Str::limit($c->address, 60) }}</div>
                                @endif
                                @if (!$c->phone && !$c->email && !$c->address)
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td data-label="Proyek" class="num tabular">{{ $c->projects_count }}</td>
                            <td data-label="Akun">
                                @if ($c->users->isNotEmpty())
                                    @foreach ($c->users as $u)
                                        <div class="cell-value">{{ $u->full_name }}</div>
                                    @endforeach
                                @else
                                    {!! badge('Belum ada akun', 'warning') !!}
                                @endif
                            </td>
                            <td data-label="Aksi" class="col-actions">
                                {!! action_menu([
                                    ['label' => 'Ubah customer', 'href' => route('customers.index', ['edit' => $c->id]), 'icon' => 'pencil'],
                                    ['label' => 'Lihat proyeknya', 'href' => route('projects.index', ['customer' => $c->id]), 'icon' => 'folder'],
                                    [
                                        'label'   => 'Hapus customer',
                                        'post'    => route('customers.destroy', $c),
                                        'method'  => 'DELETE',
                                        'icon'    => 'trash',
                                        'danger'  => true,
                                        'confirm' => 'Hapus customer "' . $c->name . '"?',
                                    ],
                                ]) !!}
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card sticky-side">
        {!! section_head($editing ? 'Ubah Customer' : 'Tambah Customer') !!}
        <form method="POST" action="{{ route('customers.save') }}" class="card__body">
            @csrf
            <input type="hidden" name="id" value="{{ $editing?->id ?? 0 }}">

            <div class="field">
                <label class="field__label" for="name">Nama Customer <span class="field__req">*</span></label>
                <input class="input" type="text" id="name" name="name" required
                       value="{{ old('name', $editing?->name ?? '') }}"
                       placeholder="Contoh: PT Indo Steel Engineer">
            </div>

            <div class="field">
                <label class="field__label" for="address">Alamat</label>
                <textarea class="textarea" id="address" name="address" rows="3"
                          placeholder="Alamat lengkap">{{ old('address', $editing?->address ?? '') }}</textarea>
            </div>

            <div class="field">
                <label class="field__label" for="phone">Telepon</label>
                <input class="input" type="text" id="phone" name="phone"
                       value="{{ old('phone', $editing?->phone ?? '') }}">
            </div>

            <div class="field mb-0">
                <label class="field__label" for="email">Email</label>
                <input class="input" type="email" id="email" name="email"
                       value="{{ old('email', $editing?->email ?? '') }}">
            </div>

            <div class="form-actions">
                @if ($editing)
                    <a class="btn btn--secondary" href="{{ route('customers.index') }}">Batal</a>
                @endif
                <button type="submit" class="btn btn--primary">
                    {!! icon('check', 'btn__icon') !!}
                    <span>{{ $editing ? 'Simpan Perubahan' : 'Tambah Customer' }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
