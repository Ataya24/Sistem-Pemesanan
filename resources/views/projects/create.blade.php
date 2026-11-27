@extends('layouts.app')

@section('title', 'Tambah Proyek')
@section('eyebrow', 'Manajemen')

@section('content')
{!! page_head(
    'Tambah Proyek',
    'Lengkapi data proyek dan daftar item. Total tagihan dihitung otomatis.',
    btn('Kembali', route('projects.index'), 'secondary', ['icon' => 'arrow-left'])
) !!}

@include('projects._form')
@endsection

@push('scripts')
<script src="{{ asset('assets/js/project-form.js') }}?v={{ @filemtime(public_path('assets/js/project-form.js')) ?: 1 }}"></script>
@endpush
