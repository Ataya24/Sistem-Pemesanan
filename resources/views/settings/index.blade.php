@extends('layouts.app')

@section('title', 'Pengaturan')
@section('eyebrow', 'Administrasi')

@section('content')
{!! page_head('Pengaturan', 'Nilai di sini dipakai oleh seluruh halaman dan dokumen PDF.') !!}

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

<form method="POST" action="{{ route('settings.update') }}">
    @csrf

    <div class="split">
        <div class="stack">
            <div class="card">
                {!! section_head('Pajak & Pembayaran', 'Dipakai saat menghitung DPP, PPN, dan jatuh tempo.') !!}
                <div class="card__body">
                    <div class="grid-2">
                        <div class="field">
                            <label class="field__label" for="ppn_rate">Tarif PPN (%) <span class="field__req">*</span></label>
                            <input class="input tabular" type="number" id="ppn_rate" name="ppn_rate"
                                   min="0" max="100" step="0.01" required
                                   value="{{ old('ppn_rate', $values['ppn_rate']) }}">
                            <p class="field__hint">{{ $fields['ppn_rate']['hint'] }}</p>
                        </div>
                        <div class="field">
                            <label class="field__label" for="settlement_days">Jatuh Tempo Pelunasan (hari) <span class="field__req">*</span></label>
                            <input class="input tabular" type="number" id="settlement_days" name="settlement_days"
                                   min="0" max="365" step="1" required
                                   value="{{ old('settlement_days', $values['settlement_days']) }}">
                            <p class="field__hint">{{ $fields['settlement_days']['hint'] }}</p>
                        </div>
                    </div>

                    <div class="notice notice--info">
                        {!! icon('info', 'icon') !!}
                        <div>
                            Perubahan tarif PPN hanya memengaruhi proyek yang dibuat setelah disimpan.
                            Proyek lama tetap memakai tarif yang tersimpan di masing-masing proyek.
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                {!! section_head('Identitas Perusahaan', 'Tampil pada kop dokumen quotation, PO, dan invoice.') !!}
                <div class="card__body">
                    <div class="grid-2">
                        <div class="field">
                            <label class="field__label" for="company_name">Nama Perusahaan</label>
                            <input class="input" type="text" id="company_name" name="company_name" value="{{ old('company_name', $values['company_name']) }}">
                        </div>
                        <div class="field">
                            <label class="field__label" for="company_tagline">Tagline</label>
                            <input class="input" type="text" id="company_tagline" name="company_tagline" value="{{ old('company_tagline', $values['company_tagline']) }}">
                        </div>
                    </div>
                    <div class="field">
                        <label class="field__label" for="company_description">Bidang Usaha</label>
                        <input class="input" type="text" id="company_description" name="company_description" value="{{ old('company_description', $values['company_description']) }}">
                    </div>
                    <div class="field">
                        <label class="field__label" for="company_address">Alamat</label>
                        <textarea class="textarea" id="company_address" name="company_address" rows="2">{{ old('company_address', $values['company_address']) }}</textarea>
                    </div>
                    <div class="grid-3">
                        <div class="field">
                            <label class="field__label" for="company_phone">Telepon</label>
                            <input class="input" type="text" id="company_phone" name="company_phone" value="{{ old('company_phone', $values['company_phone']) }}">
                        </div>
                        <div class="field">
                            <label class="field__label" for="company_email">Email</label>
                            <input class="input" type="text" id="company_email" name="company_email" value="{{ old('company_email', $values['company_email']) }}">
                        </div>
                        <div class="field">
                            <label class="field__label" for="company_npwp">NPWP</label>
                            <input class="input" type="text" id="company_npwp" name="company_npwp" value="{{ old('company_npwp', $values['company_npwp']) }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                {!! section_head('Rekening Pembayaran', 'Ditampilkan di halaman upload bukti dan pada invoice.') !!}
                <div class="card__body">
                    <div class="grid-2">
                        <div class="field">
                            <label class="field__label" for="bank_name">Nama Bank</label>
                            <input class="input" type="text" id="bank_name" name="bank_name" value="{{ old('bank_name', $values['bank_name']) }}">
                        </div>
                        <div class="field">
                            <label class="field__label" for="bank_branch">Cabang</label>
                            <input class="input" type="text" id="bank_branch" name="bank_branch" value="{{ old('bank_branch', $values['bank_branch']) }}">
                        </div>
                    </div>
                    <div class="grid-2">
                        <div class="field mb-0">
                            <label class="field__label" for="bank_account_number">Nomor Rekening</label>
                            <input class="input tabular" type="text" id="bank_account_number" name="bank_account_number" value="{{ old('bank_account_number', $values['bank_account_number']) }}">
                        </div>
                        <div class="field mb-0">
                            <label class="field__label" for="bank_account_name">Atas Nama</label>
                            <input class="input" type="text" id="bank_account_name" name="bank_account_name" value="{{ old('bank_account_name', $values['bank_account_name']) }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                {!! section_head('Dokumen PDF', 'Blok penutup yang dicetak pada setiap dokumen.') !!}
                <div class="card__body">
                    <div class="field">
                        <label class="field__label" for="document_terms">Syarat &amp; Ketentuan</label>
                        <textarea class="textarea" id="document_terms" name="document_terms" rows="5">{{ old('document_terms', $values['document_terms']) }}</textarea>
                        <p class="field__hint">Ditulis sebagai paragraf di bagian bawah dokumen.</p>
                    </div>
                    <div class="grid-2">
                        <div class="field mb-0">
                            <label class="field__label" for="signer_name">Nama Penandatangan</label>
                            <input class="input" type="text" id="signer_name" name="signer_name" value="{{ old('signer_name', $values['signer_name']) }}">
                        </div>
                        <div class="field mb-0">
                            <label class="field__label" for="document_signer_role">Jabatan</label>
                            <input class="input" type="text" id="document_signer_role" name="document_signer_role" value="{{ old('document_signer_role', $values['document_signer_role']) }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card sticky-side">
            <div class="summary">
                <div class="summary__title">{!! icon('settings', 'icon') !!} Ringkasan</div>
                <dl class="kv">
                    <div class="kv__row"><dt>Tarif PPN</dt><dd class="tabular">{{ rtrim(rtrim(number_format((float) $values['ppn_rate'], 2, ',', '.'), '0'), ',') ?: '0' }}%</dd></div>
                    <div class="kv__row"><dt>Jatuh tempo</dt><dd class="tabular">{{ (int) $values['settlement_days'] }} hari</dd></div>
                    <div class="kv__row"><dt>Perusahaan</dt><dd>{{ $values['company_name'] ?: '-' }}</dd></div>
                </dl>
                <div class="summary__note">
                    Contoh perhitungan dengan tarif saat ini:<br>
                    DPP <span class="tabular">Rp 10.000.000</span> ->
                    PPN <span class="tabular">{{ rupiah(10000000 * (float) $values['ppn_rate'] / 100) }}</span><br>
                    Total <span class="tabular">{{ rupiah(10000000 * (1 + (float) $values['ppn_rate'] / 100)) }}</span>
                </div>
                <div class="form-actions mt-16" style="border-top:0;padding-top:0;">
                    <button type="submit" class="btn btn--primary btn--block">
                        {!! icon('check', 'btn__icon') !!}<span>Simpan Pengaturan</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
