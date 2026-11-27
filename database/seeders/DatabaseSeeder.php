<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'ppn_rate'            => '11',
            'company_name'        => 'PT. TEKNOPRO SUKSES PERSADA',
            'company_tagline'     => 'Industrial Specialist',
            'company_description' => 'General Supplier | Engineering (Consultant - Repair - Maintenance - Installation - Automation - IT)',
            'company_address'     => 'Jl. Masjid Al-Mujahidin, Blok C3, RT/RW 003/001, Setiadarma, Tambun Selatan, Bekasi Regency, West Java 17510',
            'company_phone'       => '',
            'company_email'       => '',
            'company_npwp'        => '',
            'bank_name'           => 'MANDIRI',
            'bank_branch'         => 'KCP Tambun 15620',
            'bank_account_name'   => 'PT. TEKNOPRO SUKSES PERSADA',
            'bank_account_number' => '156-00-1286881-8',
            'document_terms'      => 'Pembayaran DP 90% sebelum produksi, pelunasan 10% setelah barang diterima. Invoice ini merupakan invoice internal, bukan faktur pajak resmi.',
            'signer_name'         => 'Sandhy Suratman',
            'document_signer_role'=> '',
            'settlement_days'     => '3',
        ];

        foreach ($settings as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'updated_at' => now()]);
        }

        if (DB::table('customers')->count() === 0) {
            $customerId = DB::table('customers')->insertGetId([
                'name'       => 'PT. Maju Jaya Industri',
                'address'    => 'Jl. Jababeka Raya Blok F No. 12, Cikarang Utara, Bekasi',
                'phone'      => '021-8901234',
                'email'      => 'procurement@majujaya.co.id',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $adminId = DB::table('users')->insertGetId([
                'username'             => 'admin',
                'email'                => 'admin@teknopro.co.id',
                'password'             => Hash::make('admin123'),
                'full_name'            => 'Administrator Teknopro',
                'role'                 => 'admin',
                'customer_id'          => null,
                'must_change_password' => false,
                'password_changed_at'  => now(),
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);

            $userId = DB::table('users')->insertGetId([
                'username'             => 'user',
                'email'                => 'user@majujaya.co.id',
                'password'             => Hash::make('user123'),
                'full_name'            => 'Budi Santoso',
                'role'                 => 'user',
                'customer_id'          => $customerId,
                'must_change_password' => false,
                'password_changed_at'  => now(),
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);

            $projectId = DB::table('projects')->insertGetId([
                'project_number'            => 'PRJ/20261101/001',
                'project_name'              => 'Fabrikasi & Instalasi Conveyor Line A',
                'customer_name'             => 'PT. Maju Jaya Industri',
                'customer_id'               => $customerId,
                'customer_address'          => 'Jl. Jababeka Raya Blok F No. 12, Cikarang Utara, Bekasi',
                'quotation_number'          => 'QUO/20261101/001',
                'po_number'                 => 'PO/20261101/001',
                'po_date'                   => '2026-11-01',
                'invoice_number'            => 'INV/20261101/001',
                'delivery_date'             => '2026-11-20',
                'total_payment_exclude_ppn' => 15000000.00,
                'ppn_rate'                  => 11.00,
                'dp_90_percent'             => 14985000.00,
                'dp_90_payment_date'        => '2026-11-02',
                'pelunasan_10_percent'      => 1665000.00,
                'pelunasan_10_payment_date' => null,
                'status'                    => 'in_progress',
                'current_stage'             => 'production',
                'due_date_settlement'       => '2026-11-04',
                'dp_received_at'            => '2026-11-02 10:00:00',
                'created_by'                => $adminId,
                'created_at'                => now(),
                'updated_at'                => now(),
            ]);

            DB::table('parts')->insert([
                [
                    'project_id' => $projectId,
                    'part_name'  => 'Fabrikasi Frame Conveyor Mild Steel',
                    'quantity'   => 2,
                    'unit'       => 'UNIT',
                    'unit_price' => 5000000.00,
                    'amount'     => 10000000.00,
                    'created_at' => now(),
                ],
                [
                    'project_id' => $projectId,
                    'part_name'  => 'Instalasi & Commissioning Panel Kontrol',
                    'quantity'   => 1,
                    'unit'       => 'LOT',
                    'unit_price' => 5000000.00,
                    'amount'     => 5000000.00,
                    'created_at' => now(),
                ],
            ]);

            DB::table('project_stages')->insert([
                [
                    'project_id' => $projectId,
                    'stage'      => 'received',
                    'note'       => 'PO diterima dan proyek dibuat.',
                    'changed_by' => $adminId,
                    'created_at' => now(),
                ],
                [
                    'project_id' => $projectId,
                    'stage'      => 'production',
                    'note'       => 'DP 90% terverifikasi, masuk tahap produksi.',
                    'changed_by' => $adminId,
                    'created_at' => now(),
                ],
            ]);

            DB::table('payments')->insert([
                [
                    'project_id'  => $projectId,
                    'type'        => 'dp',
                    'amount'      => 14985000.00,
                    'status'      => 'verified',
                    'method'      => 'transfer',
                    'verified_by' => $adminId,
                    'verified_at' => '2026-11-02 10:00:00',
                    'paid_at'     => '2026-11-02',
                    'uploaded_by' => $userId,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ],
                [
                    'project_id'  => $projectId,
                    'type'        => 'pelunasan',
                    'amount'      => 1665000.00,
                    'status'      => 'unpaid',
                    'method'      => 'transfer',
                    'verified_by' => null,
                    'verified_at' => null,
                    'paid_at'     => null,
                    'uploaded_by' => null,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ],
            ]);

            DB::table('notifications')->insert([
                'user_id'    => $userId,
                'project_id' => $projectId,
                'type'       => 'stage_changed',
                'title'      => 'Status Proyek Diperbarui',
                'message'    => 'Proyek "Fabrikasi & Instalasi Conveyor Line A" (PRJ/20261101/001) kini berada di tahap Produksi.',
                'link'       => '/projects/' . $projectId,
                'created_at' => now(),
            ]);
        }
    }
}
