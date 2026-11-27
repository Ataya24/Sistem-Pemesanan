@extends('layouts.app')

@section('title', 'Notifikasi')
@section('eyebrow', 'Akun')

@section('content')
@php
    $headActions = '';
    if ($unread > 0) {
        $headActions .= '<form method="POST" action="' . route('notifications.action') . '" style="margin:0;">'
            . '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">'
            . '<input type="hidden" name="action" value="read_all">'
            . '<button type="submit" class="btn btn--secondary">' . icon('check', 'btn__icon') . '<span>Tandai semua dibaca</span></button></form>';
    }
    if ($notifications->isNotEmpty()) {
        $headActions .= '<form method="POST" action="' . route('notifications.action') . '" style="margin:0;margin-left:8px;" '
            . 'data-confirm="Hapus semua notifikasi? Tindakan ini tidak dapat dibatalkan.">'
            . '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">'
            . '<input type="hidden" name="action" value="clear">'
            . '<button type="submit" class="btn btn--danger-ghost">' . icon('trash', 'btn__icon') . '<span>Bersihkan</span></button></form>';
    }
@endphp

{!! page_head('Notifikasi', $unread > 0 ? $unread . ' belum dibaca' : 'Semua sudah dibaca', $headActions) !!}

<nav class="chips" aria-label="Filter notifikasi">
    <a class="chip{{ $filter === 'all' ? ' is-active' : '' }}" href="{{ route('notifications.index') }}">Semua</a>
    <a class="chip{{ $filter === 'unread' ? ' is-active' : '' }}" href="{{ route('notifications.index', ['filter' => 'unread']) }}">
        Belum dibaca <span class="chip__count">{{ $unread }}</span>
    </a>
</nav>

@if ($notifications->isEmpty())
    <div class="card">
        {!! empty_state('Belum ada notifikasi', 'Pemberitahuan tentang status pesanan dan pembayaran akan muncul di sini.', '', 'bell') !!}
    </div>
@else
    <div class="card card--flush">
        @foreach ($notifications as $n)
            <div class="proof" style="grid-template-columns: 40px minmax(0,1fr) auto; padding:14px 20px;">
                <div class="proof__thumb" style="width:40px;height:40px;border-radius:10px;">
                    {!! icon(notification_icon($n->type), 'icon') !!}
                </div>
                <div class="proof__body">
                    <div class="proof__title">
                        {{ $n->title ?: ucwords(str_replace('_', ' ', $n->type)) }}
                        @if (!$n->read_at)
                            <span class="badge badge--accent"><span class="badge__dot"></span>Baru</span>
                        @endif
                    </div>
                    <div class="proof__meta">{{ $n->message }}</div>
                    <div class="proof__meta">{{ format_datetime($n->created_at) }}</div>
                </div>
                <div class="proof__actions">
                    @if ($n->link || $n->project_id)
                        <a class="btn btn--secondary btn--sm" href="{{ route('notifications.goto', $n) }}">
                            {!! icon('arrow-right', 'btn__icon') !!}<span>Buka</span>
                        </a>
                    @endif
                    @if (!$n->read_at)
                        <form method="POST" action="{{ route('notifications.action') }}" style="margin:0;">
                            @csrf
                            <input type="hidden" name="action" value="read">
                            <input type="hidden" name="id" value="{{ $n->id }}">
                            <button type="submit" class="btn btn--ghost btn--sm" title="Tandai sudah dibaca">
                                {!! icon('check', 'btn__icon') !!}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
