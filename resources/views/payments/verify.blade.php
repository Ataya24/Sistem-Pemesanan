@extends('layouts.app')

@section('title', 'Tolak Pembayaran')
@section('eyebrow', $project->project_number)

@section('content')
{!! page_head(
    'Tolak Pembayaran',
    'Beri alasan yang jelas agar customer dapat memperbaiki bukti transfernya.',
    btn('Kembali', $backUrl, 'secondary', ['icon' => 'arrow-left'])
) !!}

<div class="split">
    <div class="card">
        {!! section_head('Alasan Penolakan') !!}
        <div class="card__body">
            <form method="POST" action="{{ route('payments.verify', $payment) }}">
                @csrf
                <input type="hidden" name="decision" value="reject">

                <div class="field">
                    <label class="field__label" for="reject_reason">Alasan <span class="field__req">*</span></label>
                    <textarea class="textarea" id="reject_reason" name="reject_reason" required
                              placeholder="Contoh: nominal transfer tidak sesuai, bukti tidak terbaca, atau rekening tujuan berbeda.">{{ old('reject_reason') }}</textarea>
                    <p class="field__hint">Alasan ini akan tampil di notifikasi customer dan pada riwayat pembayaran.</p>
                </div>

                <div class="form-actions">
                    <a class="btn btn--secondary" href="{{ $backUrl }}">Batal</a>
                    <button type="submit" class="btn btn--danger">
                        {!! icon('x', 'btn__icon') !!}<span>Tolak Pembayaran</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card sticky-side">
        {!! section_head('Detail Pembayaran') !!}
        <div class="card__body">
            <div class="proof proof--bare">
                <div class="proof__thumb">
                    @if ($payment->proof_path && preg_match('/\.(jpe?g|png)$/i', (string) $payment->proof_path))
                        <img src="{{ route('payments.proof', $payment) }}" alt="Bukti pembayaran">
                    @else
                        {!! icon('file-pdf', 'icon') !!}
                    @endif
                </div>
                <div class="proof__body">
                    <div class="proof__title">{{ payment_type_labels()[$payment->type] ?? $payment->type }}</div>
                    <div class="proof__meta">{{ $payment->proof_original_name ?: 'Tanpa lampiran' }}</div>
                </div>
            </div>

            <dl class="kv mt-12">
                <div class="kv__row"><dt>Nominal</dt><dd class="tabular">{{ rupiah($payment->amount) }}</dd></div>
                <div class="kv__row"><dt>Proyek</dt><dd>{{ $project->project_name }}</dd></div>
                <div class="kv__row"><dt>Tanggal bayar</dt><dd>{{ format_tanggal_short($payment->paid_at) }}</dd></div>
                <div class="kv__row"><dt>Metode</dt><dd>{{ ucfirst((string) ($payment->method ?: 'transfer')) }}</dd></div>
                <div class="kv__row"><dt>Status</dt><dd>{!! payment_badge($payment->status) !!}</dd></div>
            </dl>

            @if ($payment->proof_path)
                <a class="btn btn--secondary btn--block mt-16" target="_blank" href="{{ route('payments.proof', $payment) }}">
                    {!! icon('eye', 'btn__icon') !!}<span>Buka bukti di tab baru</span>
                </a>
            @endif
        </div>
    </div>
</div>
@endsection
