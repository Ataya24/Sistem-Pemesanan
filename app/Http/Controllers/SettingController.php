<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingController extends Controller
{
    private array $fields = [
        'ppn_rate'             => ['label' => 'Tarif PPN (%)',                'type' => 'number',   'default' => '11', 'hint' => 'Default 11. Berlaku untuk proyek baru.'],
        'settlement_days'      => ['label' => 'Jatuh tempo pelunasan (hari)', 'type' => 'number',   'default' => '3',  'hint' => 'Dihitung dari tanggal PO saat DP diverifikasi.'],
        'company_name'         => ['label' => 'Nama Perusahaan',              'type' => 'text',     'default' => ''],
        'company_tagline'      => ['label' => 'Tagline',                      'type' => 'text',     'default' => ''],
        'company_description'  => ['label' => 'Bidang Usaha',                 'type' => 'text',     'default' => ''],
        'company_address'      => ['label' => 'Alamat Perusahaan',            'type' => 'textarea', 'default' => ''],
        'company_phone'        => ['label' => 'Telepon',                      'type' => 'text',     'default' => ''],
        'company_email'        => ['label' => 'Email',                        'type' => 'text',     'default' => ''],
        'company_npwp'         => ['label' => 'NPWP',                         'type' => 'text',     'default' => ''],
        'bank_name'            => ['label' => 'Nama Bank',                    'type' => 'text',     'default' => ''],
        'bank_branch'          => ['label' => 'Cabang',                       'type' => 'text',     'default' => ''],
        'bank_account_number'  => ['label' => 'Nomor Rekening',               'type' => 'text',     'default' => ''],
        'bank_account_name'    => ['label' => 'Atas Nama',                    'type' => 'text',     'default' => ''],
        'signer_name'          => ['label' => 'Nama Penandatangan',           'type' => 'text',     'default' => ''],
        'document_signer_role' => ['label' => 'Jabatan Penandatangan',        'type' => 'text',     'default' => ''],
        'document_terms'       => ['label' => 'Syarat & Ketentuan Dokumen',   'type' => 'textarea', 'default' => ''],
    ];

    public function index(): View
    {
        $values = [];
        foreach ($this->fields as $key => $meta) {
            $values[$key] = (string) (setting($key, $meta['default']) ?? '');
        }

        return view('settings.index', [
            'fields' => $this->fields,
            'values' => $values,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $saved = [];
        foreach ($this->fields as $key => $meta) {
            $saved[$key] = trim((string) $request->input($key, ''));
        }

        $errors = [];
        if (!is_numeric($saved['ppn_rate']) || (float) $saved['ppn_rate'] < 0 || (float) $saved['ppn_rate'] > 100) {
            $errors[] = 'Tarif PPN harus berupa angka antara 0 dan 100.';
        }
        if (!is_numeric($saved['settlement_days']) || (int) $saved['settlement_days'] < 0 || (int) $saved['settlement_days'] > 365) {
            $errors[] = 'Jatuh tempo pelunasan harus antara 0 dan 365 hari.';
        }

        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        DB::transaction(function () use ($saved) {
            foreach ($saved as $key => $value) {
                setting_set($key, $value);
            }
        });

        log_activity('settings_updated', 'settings', null, [
            'ppn_rate'        => $saved['ppn_rate'],
            'settlement_days' => $saved['settlement_days'],
        ]);

        return redirect()->route('settings.index')->with('success', 'Pengaturan berhasil disimpan.');
    }
}
