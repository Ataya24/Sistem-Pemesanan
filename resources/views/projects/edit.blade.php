@extends('layouts.app')

@section('title', 'Ubah Proyek')
@section('eyebrow', $projectModel->project_number)

@section('content')
@php
    $headActions = btn('Lihat Detail', route('projects.show', $projectModel), 'secondary', ['icon' => 'eye']);
    $headActions .= '<form method="POST" action="' . route('projects.destroy', $projectModel) . '" style="margin:0;" '
        . 'data-confirm="Hapus permanen proyek ' . e($projectModel->project_number) . '? Item, pembayaran, dan riwayat akan ikut terhapus.">'
        . '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">'
        . '<input type="hidden" name="_method" value="DELETE">'
        . '<button type="submit" class="btn btn--danger-ghost ml-8">' . icon('trash', 'btn__icon') . '<span>Hapus</span></button>'
        . '</form>';
@endphp

{!! page_head($projectModel->project_name, 'Perubahan nilai akan menghitung ulang DPP, PPN, dan pembagian DP.', $headActions) !!}

@include('projects._form')
@endsection

@push('scripts')
<script src="{{ asset('assets/js/project-form.js') }}?v={{ @filemtime(public_path('assets/js/project-form.js')) ?: 1 }}"></script>
@endpush
