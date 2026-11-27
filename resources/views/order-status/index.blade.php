@extends('layouts.app')

@section('title', 'Status Pesanan')
@section('eyebrow', auth()->user()->isAdmin() ? 'Monitoring' : 'Pesanan Saya')

@section('content')
@php
    $isAdmin = auth()->user()->isAdmin();
    $headActions = $projectId > 0
        ? btn('Semua Pesanan', route('order-status.index'), 'secondary', ['icon' => 'list'])
        : btn('Proyek Saya', route('projects.index'), 'secondary', ['icon' => 'folder']);
@endphp

{!! page_head(
    $projectId > 0 ? 'Status Pesanan' : 'Status Seluruh Pesanan',
    $projectId > 0 ? 'Pelacakan tahapan satu proyek.' : $projects->count() . ' pesanan aktif dilacak.',
    $headActions
) !!}

@if ($projects->isEmpty())
    <div class="card">
        {!! empty_state('Belum ada pesanan', 'Pesanan akan muncul di sini setelah admin membuat proyek.', '', 'truck') !!}
    </div>
@else
    @if ($projectId === 0)
        <nav class="chips" aria-label="Filter tahap">
            <a class="chip{{ $stageFilter === '' ? ' is-active' : '' }}" href="{{ route('order-status.index') }}">
                Semua <span class="chip__count">{{ $allCount }}</span>
            </a>
            @foreach (order_stages() as $key => $info)
                @php $n = $stageCounts[$key] ?? 0; @endphp
                <a class="chip{{ $stageFilter === $key ? ' is-active' : '' }}{{ $n === 0 ? ' is-empty' : '' }}"
                   href="{{ route('order-status.index', ['stage' => $key]) }}">
                    {!! icon($info['icon'], 'chip__icon') !!}
                    {{ $info['label'] }}
                    <span class="chip__count">{{ $n }}</span>
                </a>
            @endforeach
        </nav>
    @endif

    <div class="stack">
        @foreach ($projects as $p)
            @php
                $settle = settlement_summary($p, $p->payments);
                $index = stage_index($p->current_stage);
            @endphp
            <div class="card" data-reveal>
                <header class="card__head">
                    <div>
                        <h2 class="card__title">
                            <a class="link-strong" href="{{ route('projects.show', $p) }}">{{ $p->project_name }}</a>
                        </h2>
                        <p class="card__subtitle">
                            {{ $p->project_number }}
                            · {{ $p->customer?->name ?: ($p->customer_name ?: '-') }}
                            · PO {{ format_tanggal_short($p->po_date) }}
                        </p>
                    </div>
                    <div class="card__actions">
                        {!! stage_badge($p->current_stage, $p->status) !!}
                        @if (!$settle['settled'])
                            {!! due_badge($p->due_date_settlement, false) !!}
                        @endif
                    </div>
                </header>

                <div class="card__body">
                    {!! order_timeline($p->current_stage, $p->stages) !!}

                    @if ((int) $p->id === (int) $projectId || $projects->count() === 1)
                        @if ($p->stages->isNotEmpty())
                            <hr class="divider">
                            <div class="vtimeline">
                                @foreach ($p->stages->reverse() as $row)
                                    <div class="vtimeline__item">
                                        <span class="vtimeline__marker">{!! icon(order_stages()[$row->stage]['icon'] ?? 'info', 'icon') !!}</span>
                                        <div class="vtimeline__content">
                                            <div class="vtimeline__title">{{ stage_label($row->stage) }}</div>
                                            <div class="vtimeline__meta">
                                                {{ format_datetime($row->created_at) }}
                                                @if ($row->changer) · {{ $row->changer->full_name }}@endif
                                            </div>
                                            @if ($row->note)
                                                <div class="vtimeline__note">{{ $row->note }}</div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </div>

                <footer class="card__foot">
                    <div class="row-gap-8">
                        <span class="caption">
                            Tahap {{ $index + 1 }}/{{ count(order_stages()) }}
                            · Total {{ rupiah($settle['total']) }}
                        </span>
                        @if (!$settle['settled'])
                            {!! badge('Sisa ' . rupiah($settle['outstanding']), 'warning') !!}
                        @else
                            {!! badge('Lunas', 'success') !!}
                        @endif
                    </div>

                    <div class="row-gap-8">
                        @if ($isAdmin)
                            <a class="btn btn--secondary btn--sm" href="{{ route('projects.show', $p) }}#info">
                                {!! icon('settings', 'btn__icon') !!}<span>Kelola Tahap</span>
                            </a>
                        @else
                            <a class="btn btn--secondary btn--sm" href="{{ route('projects.show', $p) }}">
                                {!! icon('eye', 'btn__icon') !!}<span>Detail</span>
                            </a>
                            @if ($p->current_stage === 'shipped')
                                <form method="POST" action="{{ route('order-status.confirm') }}" style="margin:0;"
                                      data-confirm="Konfirmasi bahwa pesanan sudah Anda terima?">
                                    @csrf
                                    <input type="hidden" name="project_id" value="{{ $p->id }}">
                                    <button type="submit" class="btn btn--success btn--sm">
                                        {!! icon('check-badge', 'btn__icon') !!}<span>Pesanan Diterima</span>
                                    </button>
                                </form>
                            @endif
                            @if (!$settle['settled'] && $settle['waiting'] <= 0)
                                <a class="btn btn--primary btn--sm" href="{{ route('payments.upload.form', $p) }}">
                                    {!! icon('upload', 'btn__icon') !!}<span>Upload Bukti</span>
                                </a>
                            @endif
                        @endif
                    </div>
                </footer>
            </div>
        @endforeach
    </div>
@endif
@endsection
