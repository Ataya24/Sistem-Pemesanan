@php
    $val = static function (string $key, $default = '') use ($project) {
        $oldVal = old($key);
        if ($oldVal !== null) {
            return $oldVal;
        }
        $v = $project[$key] ?? $default;
        return $v === null ? $default : $v;
    };

    $oldItems = old('items');
    if (is_array($oldItems) && count($oldItems) > 0) {
        $parts = array_values($oldItems);
    } elseif (old('items_payload')) {
        $decodedOld = json_decode((string) old('items_payload'), true);
        if (is_array($decodedOld) && count($decodedOld) > 0) {
            $parts = array_values($decodedOld);
        }
    }
@endphp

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

<form method="POST" action="{{ $actionUrl }}" id="projectForm">
    @csrf
    @if ($isEdit)
        @method('PUT')
        <input type="hidden" name="original_stage" value="{{ $originalStage ?? '' }}">
    @endif

    <div class="split">
        <div class="stack">
            <div class="card">
                {!! section_head('Identitas Proyek', 'Nomor dokumen dibuat otomatis saat disimpan.') !!}
                <div class="card__body">
                    <div class="field">
                        <label class="field__label" for="project_name">Nama Proyek <span class="field__req">*</span></label>
                        <input class="input" type="text" id="project_name" name="project_name" required
                               value="{{ $val('project_name') }}"
                               placeholder="Contoh: Grinding Machine Fabrication">
                    </div>

                    <div class="field" data-customer-picker>
                        <label class="field__label" for="customer_search">Customer <span class="field__req">*</span></label>
                        <div class="ac">
                            <input class="input" type="text" id="customer_search" name="customer_search" autocomplete="off" required
                                   placeholder="Ketik nama customer..."
                                   value="{{ old('customer_search', $currentCustomerName ?? '') }}">
                            <input type="hidden" name="customer_id" id="customer_id"
                                   value="{{ (int) $val('customer_id', 0) }}">
                            <div class="ac__list" hidden></div>
                        </div>
                        <p class="field__hint">Pilih dari daftar agar proyek terhubung ke akun customer yang tepat.</p>
                        <p class="ac__note" data-customer-note hidden></p>
                        <script type="application/json" data-customer-source>{!! json_encode(array_values($customers), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
                    </div>

                    <div class="grid-2">
                        <div class="field">
                            <label class="field__label" for="po_number">Nomor PO</label>
                            <input class="input" type="text" id="po_number" name="po_number"
                                   value="{{ $val('po_number') }}"
                                   placeholder="{{ $isEdit ? 'Nomor tetap dipakai bila dikosongkan' : 'Otomatis bila dikosongkan' }}">
                        </div>
                        <div class="field">
                            <label class="field__label" for="po_date">Tanggal PO <span class="field__req">*</span></label>
                            <input class="input" type="date" id="po_date" name="po_date" required
                                   value="{{ $val('po_date', date('Y-m-d')) }}">
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="field">
                            <label class="field__label" for="quotation_number">Nomor Quotation</label>
                            <input class="input" type="text" id="quotation_number" name="quotation_number"
                                   value="{{ $val('quotation_number') }}"
                                   placeholder="{{ $isEdit ? 'Nomor tetap dipakai bila dikosongkan' : 'Otomatis bila dikosongkan' }}">
                        </div>
                        <div class="field">
                            <label class="field__label" for="invoice_number">Nomor Invoice</label>
                            <input class="input" type="text" id="invoice_number" name="invoice_number"
                                   value="{{ $val('invoice_number') }}"
                                   placeholder="{{ $isEdit ? 'Nomor tetap dipakai bila dikosongkan' : 'Otomatis bila dikosongkan' }}">
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="field mb-0">
                            <label class="field__label" for="delivery_date">Target Pengiriman <span class="field__req">*</span></label>
                            <input class="input" type="date" id="delivery_date" name="delivery_date" required
                                   value="{{ $val('delivery_date', date('Y-m-d', strtotime('+14 days'))) }}">
                        </div>
                        <div class="field mb-0">
                            <label class="field__label" for="current_stage">Tahap Pesanan</label>
                            <select class="select" id="current_stage" name="current_stage">
                                @php $stage = (string) $val('current_stage', 'received'); @endphp
                                @foreach (order_stages() as $key => $info)
                                    <option value="{{ $key }}" {{ $stage === $key ? 'selected' : '' }}>{{ $info['label'] }}</option>
                                @endforeach
                            </select>
                            <p class="field__hint">Tahap dapat diubah kapan saja dari halaman detail proyek.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                {!! section_head(
                    'Item Pekerjaan',
                    'Nilai proyek dihitung otomatis dari daftar ini.',
                    '<button type="button" class="btn btn--secondary btn--sm" data-item-add>' . icon('plus', 'btn__icon') . '<span>Tambah Item</span></button>'
                ) !!}
                <div class="card__body card__body--flush">
                    <div class="table-wrap">
                        <table class="items-table">
                            <thead>
                                <tr>
                                    <th scope="col" class="items-table__no">#</th>
                                    <th scope="col">Nama Item</th>
                                    <th scope="col" class="items-table__qty">Qty</th>
                                    <th scope="col" class="items-table__unit">Unit</th>
                                    <th scope="col" class="items-table__price">Harga Satuan</th>
                                    <th scope="col" class="items-table__amount">Jumlah</th>
                                    <th scope="col" class="items-table__remove"><span class="sr-only">Hapus</span></th>
                                </tr>
                            </thead>
                            <tbody id="itemsBody">
                                @foreach ($parts as $idx => $part)
                                    <tr>
                                        <td class="items-table__no" data-row-no>{{ $idx + 1 }}</td>
                                        <td>
                                            <input class="input" type="text" data-item-name
                                                   name="items[{{ $idx }}][part_name]"
                                                   value="{{ $part['part_name'] ?? '' }}"
                                                   placeholder="Nama item atau jasa" aria-label="Nama item">
                                        </td>
                                        <td class="items-table__qty">
                                            <input class="input tabular" type="number" min="1" step="1" data-item-qty
                                                   name="items[{{ $idx }}][quantity]"
                                                   value="{{ (int) ($part['quantity'] ?? 1) }}" aria-label="Jumlah">
                                        </td>
                                        <td class="items-table__unit">
                                            <input class="input" type="text" data-item-unit
                                                   name="items[{{ $idx }}][unit]"
                                                   value="{{ $part['unit'] ?? 'PCS' }}" aria-label="Satuan">
                                        </td>
                                        <td class="items-table__price">
                                            <input class="input tabular" type="text" data-currency data-item-price
                                                   name="items[{{ $idx }}][unit_price]"
                                                   value="{{ number_format((float) ($part['unit_price'] ?? 0), 0, ',', '.') }}"
                                                   inputmode="numeric" aria-label="Harga satuan">
                                        </td>
                                        <td class="items-table__amount" data-item-amount>0</td>
                                        <td class="items-table__remove">
                                            <button type="button" class="icon-btn is-danger" data-item-remove
                                                    title="Hapus item" aria-label="Hapus item">
                                                {!! icon('trash', 'icon-btn__icon') !!}
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                {!! section_head('Catatan Tambahan') !!}
                <div class="card__body">
                    <div class="field mb-0">
                        <label class="field__label" for="customer_address">Alamat Pengiriman / Customer</label>
                        <textarea class="textarea" id="customer_address" name="customer_address" rows="3"
                                  placeholder="Alamat lengkap tujuan pengiriman.">{{ $val('customer_address') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="stack">
            <div class="card sticky-side">
                <div class="summary">
                    <div class="summary__title">{!! icon('receipt', 'icon') !!} Ringkasan Nilai</div>

                    <div class="field">
                        <label class="field__label" for="ppn_rate">Tarif PPN (%)</label>
                        <input class="input tabular" type="number" id="ppn_rate" name="ppn_rate"
                               min="0" max="100" step="0.01"
                               value="{{ $val('ppn_rate', ppn_rate()) }}">
                        <p class="field__hint">Default mengikuti pengaturan aplikasi ({{ ppn_rate() }}%).</p>
                    </div>

                    <dl class="money">
                        <div class="money__row">
                            <dt>DPP (jumlah item sebelum pajak)</dt>
                            <dd class="tabular" data-sum-subtotal>Rp 0</dd>
                        </div>
                        <div class="money__row">
                            <dt>PPN <span data-sum-rate>{{ ppn_rate() }}</span>%</dt>
                            <dd class="tabular" data-sum-ppn>Rp 0</dd>
                        </div>
                        <div class="money__row money__row--total">
                            <dt>Total Tagihan</dt>
                            <dd class="tabular" data-sum-total>Rp 0</dd>
                        </div>
                    </dl>

                    <dl class="money mt-16">
                        <div class="money__row">
                            <dt>DP 90%</dt>
                            <dd class="tabular" data-sum-dp>Rp 0</dd>
                        </div>
                        <div class="money__row">
                            <dt>Pelunasan 10%</dt>
                            <dd class="tabular" data-sum-settlement>Rp 0</dd>
                        </div>
                    </dl>

                    <div class="summary__note">
                        Angka total tidak diisi manual, dihitung dari item dikalikan tarif PPN di atas.
                    </div>

                    <div class="form-actions mt-16" style="border-top:0;padding-top:0;">
                        <button type="submit" class="btn btn--primary btn--block">
                            {!! icon('check', 'btn__icon') !!}
                            <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Proyek' }}</span>
                        </button>
                    </div>
                    <a class="btn btn--ghost btn--block mt-8" href="{{ $isEdit ? route('projects.show', $projectModel) : route('projects.index') }}">
                        Batal
                    </a>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" name="items_payload" id="itemsPayload">
</form>

<template id="itemRowTemplate">
    <tr>
        <td class="items-table__no" data-row-no></td>
        <td>
            <input class="input" type="text" data-item-name name="items[__IDX__][part_name]"
                   placeholder="Nama item atau jasa" aria-label="Nama item">
        </td>
        <td class="items-table__qty">
            <input class="input tabular" type="number" min="1" step="1" data-item-qty
                   name="items[__IDX__][quantity]" value="1" aria-label="Jumlah">
        </td>
        <td class="items-table__unit">
            <input class="input" type="text" data-item-unit name="items[__IDX__][unit]" value="PCS" aria-label="Satuan">
        </td>
        <td class="items-table__price">
            <input class="input tabular" type="text" data-currency data-item-price
                   name="items[__IDX__][unit_price]" value="0" inputmode="numeric" aria-label="Harga satuan">
        </td>
        <td class="items-table__amount" data-item-amount>0</td>
        <td class="items-table__remove">
            <button type="button" class="icon-btn is-danger" data-item-remove title="Hapus item" aria-label="Hapus item">
                {!! icon('trash', 'icon-btn__icon') !!}
            </button>
        </td>
    </tr>
</template>
