@extends('layouts.app')

@section('title', 'Upload Bukti Bayar')
@section('eyebrow', $project->project_number)

@section('content')
{!! page_head(
    'Upload Bukti Pembayaran',
    $project->project_name,
    btn('Kembali', route('projects.show', $project) . '#payments', 'secondary', ['icon' => 'arrow-left'])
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

<div class="split">
    <div class="card">
        {!! section_head('Formulir Pembayaran', 'Transfer sesuai nominal, lalu unggah bukti.') !!}
        <form method="POST" action="{{ route('payments.upload', $project) }}" enctype="multipart/form-data" class="card__body">
            @csrf

            @if (!$types)
                <div class="notice notice--success">
                    {!! icon('check-badge', 'icon') !!}
                    <div>Tidak ada tagihan yang perlu dibayar. Semua pembayaran untuk proyek ini sudah terverifikasi.</div>
                </div>
            @else
                <div class="field">
                    <span class="field__label">Jenis Pembayaran <span class="field__req">*</span></span>
                    <div class="choice-list">
                        @php $oldType = old('payment_type', ''); @endphp
                        @foreach ($types as $key => $opt)
                            <label class="choice">
                                <input type="radio" name="payment_type" value="{{ $key }}" required
                                    {{ $oldType === $key || ($oldType === '' && array_key_first($types) === $key) ? 'checked' : '' }}>
                                <span class="choice__radio" aria-hidden="true"></span>
                                <span class="choice__body">
                                    <span class="choice__title">{{ $opt['label'] }} : {{ rupiah($opt['amount']) }}</span>
                                    <span class="choice__desc">{{ $opt['desc'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label class="field__label" for="paid_at">Tanggal Bayar <span class="field__req">*</span></label>
                        <input class="input" type="date" id="paid_at" name="paid_at" required
                               max="{{ date('Y-m-d') }}"
                               value="{{ old('paid_at', date('Y-m-d')) }}">
                    </div>

                    <div class="field">
                        <label class="field__label" for="method">Metode</label>
                        <select class="select" id="method" name="method">
                            <option value="transfer" {{ old('method', 'transfer') === 'transfer' ? 'selected' : '' }}>Transfer bank</option>
                            <option value="tunai" {{ old('method') === 'tunai' ? 'selected' : '' }}>Tunai</option>
                            <option value="lainnya" {{ old('method') === 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <span class="field__label">Bukti Pembayaran <span class="field__req">*</span></span>
                    <div class="dropzone" data-dropzone>
                        {!! icon('upload', 'dropzone__icon') !!}
                        <span class="dropzone__text">Klik atau tarik file ke sini</span>
                        <span class="dropzone__hint">JPG, PNG, atau PDF · maksimal 2 MB</span>
                        <span class="dropzone__file"></span>
                        <input type="file" name="proof" accept="image/jpeg,image/png,application/pdf"
                               data-max-bytes="{{ 2 * 1024 * 1024 }}" required>
                    </div>
                </div>

                <div class="field">
                    <label class="field__label" for="note">Catatan <span class="caption">(opsional)</span></label>
                    <textarea class="textarea" id="note" name="note" rows="2"
                              placeholder="Contoh: transfer dari rekening BCA a/n PT Contoh.">{{ old('note') }}</textarea>
                </div>

                <div class="form-actions">
                    <a class="btn btn--secondary" href="{{ route('projects.show', $project) }}#payments">Batal</a>
                    <button type="submit" class="btn btn--primary">
                        {!! icon('upload', 'btn__icon') !!}<span>Kirim Bukti Pembayaran</span>
                    </button>
                </div>
            @endif
        </form>
    </div>

    <div class="stack">
        <div class="card sticky-side">
            <div class="summary">
                <div class="summary__title">{!! icon('wallet', 'icon') !!} Rekap Tagihan</div>
                {!! money_summary((float) $project->total_payment_exclude_ppn, (float) $project->ppn_rate, [
                    ['label' => 'Sudah terverifikasi', 'value' => rupiah($summary['paid'])],
                    ['label' => 'Menunggu verifikasi', 'value' => rupiah($summary['waiting']), 'muted' => true],
                    ['label' => 'Sisa tagihan', 'value' => rupiah($summary['outstanding']), 'muted' => true],
                ]) !!}
                @if ($project->due_date_settlement)
                    <div class="summary__note">
                        Pelunasan jatuh tempo
                        <strong>{{ format_tanggal_short($project->due_date_settlement) }}</strong>
                        {!! due_badge($project->due_date_settlement, $summary['settled']) !!}
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            {!! section_head('Rekening Tujuan') !!}
            <div class="card__body">
                <dl class="kv">
                    <div class="kv__row"><dt>Bank</dt><dd>{{ setting('bank_name', '-') }}</dd></div>
                    <div class="kv__row"><dt>Nomor</dt><dd class="tabular">{{ setting('bank_account_number', '-') }}</dd></div>
                    <div class="kv__row"><dt>Atas nama</dt><dd>{{ setting('bank_account_name', '-') }}</dd></div>
                </dl>
                <p class="caption mt-12">Pastikan nominal transfer sama dengan jumlah tagihan agar proses verifikasi tidak tertunda.</p>
            </div>
        </div>
    </div>
</div>
@endsection
