# Sistem Pemesanan - PT Teknopro Sukses Persada

Aplikasi web manajemen pemesanan dan proyek untuk PT. TEKNOPRO SUKSES PERSADA yang dibangun dengan Laravel 10. Aplikasi ini menangani data proyek dan PO, pelacakan tahap produksi sampai pengiriman, pembayaran bertahap (DP 90% dan pelunasan 10%), verifikasi bukti transfer, pembuatan PDF Quotation dan Invoice, serta ekspor CSV.

## Teknologi dan prasyarat

- Framework: Laravel 10 (`laravel/framework ^10.0`)
- PHP 8.1 atau lebih baru dengan ekstensi `pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `openssl`, `tokenizer`, `xml`, `ctype`, dan `json`
- Database: MySQL 5.7+, MySQL 8.0+, atau MariaDB 10.4+
- PDF: `tecnickcom/tcpdf` (`^6.6`) untuk Quotation dan Invoice
- Spreadsheet: `phpoffice/phpspreadsheet` (`^1.29`)
- Tampilan: palet netral `#f4f4f4`, `#ffffff`, dan `#161616` dengan aksen biru `#0f62fe`, tipografi IBM Plex Sans dan IBM Plex Mono

## Instalasi dan setup database

1. Letakkan proyek di direktori web lokal, misalnya `C:\laragon\www\sistem_pemesanan`.

2. Pasang dependensi Composer:
   ```bash
   composer install
   ```

3. Salin `.env.example` menjadi `.env`, buat application key, lalu sesuaikan konfigurasi database:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sistem_pemesanan
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. Siapkan database `sistem_pemesanan` dengan salah satu opsi berikut:
   - Migrasi dan seeder Laravel (dengan data contoh customer, 1 proyek, dan 2 akun demo): buat database kosong `sistem_pemesanan`, lalu jalankan:
     ```bash
     php artisan migrate --seed
     ```
   - Import SQL kosongan (hanya pengaturan default dan 1 akun admin, tanpa data contoh): impor file [sistem_pemesanan.sql](sistem_pemesanan.sql) lewat phpMyAdmin, HeidiSQL, atau CLI:
     ```bash
     mysql -u root -p < sistem_pemesanan.sql
     ```
     File SQL ini membuat ulang database `sistem_pemesanan`, seluruh tabel aplikasi, tabel standar Laravel beserta riwayat 5 migrasi, pengaturan awal `settings`, dan akun `admin` (`admin` / `admin123`).

5. Jalankan aplikasi:
   - Melalui server bawaan Laravel dengan `php artisan serve`, lalu buka `http://127.0.0.1:8000`.
   - Melalui Laragon, lalu buka `http://sistem_pemesanan.test` atau `http://localhost/sistem_pemesanan/public`.

## Integrasi dengan Sistem Pengadaan

Sistem Pemesanan (`C:\laragon\www\sistem_pemesanan`) terhubung dua arah melalui tombol "Ke Pengadaan" di header kanan dengan Sistem Pengadaan (`C:\laragon\www\sistem_pengadaan`). Kedua aplikasi berjalan terpisah dengan database MySQL masing-masing (`sistem_pemesanan` dan `sistem_pengadaan`) serta sesi login tersendiri.

URL tujuan dideteksi otomatis berdasarkan alamat yang sedang dibuka:
- Virtual host Laragon (`http://sistem_pemesanan.test`) mengarah ke `http://sistem_pengadaan.test`.
- Path `localhost` (`http://localhost/sistem_pemesanan/public`) mengarah ke `http://localhost/sistem_pengadaan/public`.
- Server dev `php artisan serve` (`http://127.0.0.1:8000`) mengarah ke Apache Laragon port 80 (`http://127.0.0.1/sistem_pengadaan/public`).

Jika alamat berbeda, atur secara manual di `.env`:

```env
PURCHASE_ORDER_APP_URL=http://localhost/sistem_pengadaan/public
```

## Fitur

- Dashboard (`/dashboard`) menampilkan ringkasan jumlah proyek, total pembayaran, status pending/pengerjaan/selesai, total piutang, grafik pendapatan 12 bulan, pengiriman terdekat atau terlambat, pengingat pelunasan, serta ekspor CSV (`/dashboard/export`).
- Manajemen proyek (`/projects`, `/projects/create`, `/projects/{project}`, `/projects/{project}/edit`) membuat nomor dokumen otomatis (`PRJ/YYYYMMDD/NNN`, `PO/...`, `QUO/...`, `INV/...`) menggunakan `lockForUpdate`, menghitung DPP, PPN (default 11%), grand total, DP 90%, dan pelunasan 10% dari item pekerjaan (`parts`), serta mendukung pencarian, filter, pengurutan, paginasi server-side, dan ekspor CSV (`/projects/export`).
- Status pesanan (`/order-status`) melacak enam tahap: Pesanan Diterima, Produksi, QC, Siap Kirim, Dikirim, dan Selesai. Perubahan tahap disimpan di `project_stages`, dan customer dapat mengonfirmasi penerimaan saat proyek berstatus Dikirim.
- Pembayaran (`/pelunasan`, `/projects/{project}/upload-proof`, `/payments/{payment}/verify`, `/payments/{payment}/proof`) memungkinkan customer mengunggah bukti transfer (JPG, PNG, atau PDF maks. 2 MB) ke storage privat `storage/app/payment_proofs`. File hanya dapat dibuka lewat endpoint terproteksi, dan admin dapat memverifikasi, menolak dengan alasan, atau membatalkan verifikasi.
- Dokumen PDF (`/projects/{project}/document/{type}`) menampilkan preview dan unduhan Quotation (`quotation`) serta Invoice (`invoice`) lengkap dengan teks terbilang menggunakan TCPDF.
- Menu administrasi mencakup Master Customer (`/customers`), Kelola Users termasuk tautan `customer_id`, reset password, dan ekspor CSV (`/users`, `/users/export`), serta Pengaturan Aplikasi (`/settings`) untuk tarif PPN, tenggat pelunasan, profil perusahaan, rekening bank, penandatangan, dan syarat dokumen.
- Notifikasi dalam aplikasi (`/notifications`), profil dan ganti password (`/profile`, `/change-password`), serta log aktivitas di tabel `activity_logs`.

## Struktur kode

- Routing: [routes/web.php](routes/web.php) dengan grup middleware `guest`, `auth`, `session.fresh`, `throttle`, dan `admin`.
- Controller (`app/Http/Controllers/`): `AuthController`, `DashboardController`, `ProjectController`, `OrderStatusController`, `PaymentController`, `DocumentController`, `ExportController`, `CustomerController`, `UserController`, `SettingController`, `ProfileController`, dan `NotificationController`.
- Model (`app/Models/`): `User`, `Customer`, `Project`, `Part`, `ProjectStage`, `Payment`, `AppNotification`, `ActivityLog`, `Setting`, dan `PasswordReset`.
- Middleware: `EnsureAdmin` (`admin`) membatasi route administrasi hanya untuk admin, dan `EnsureSessionFresh` (`session.fresh`) menginvalidasi sesi lama saat `password_changed_at` berubah.
- Helper: [app/Support/helpers.php](app/Support/helpers.php) untuk perhitungan pajak dan termin pembayaran, format Rupiah dan terbilang, label status, log aktivitas, serta notifikasi.
- View dan aset: template Blade di `resources/views/` dan aset statis di `public/assets/`.

## Hak akses

| Fitur / Route | Admin (`admin`) | User (`user`) |
| --- | --- | --- |
| Login, logout, profil, ganti password (`/login`, `/profile`, `/change-password`) | Ya | Ya |
| Dashboard (`/dashboard`) | Semua data | Hanya proyek milik `customer_id` terkait |
| Daftar dan detail proyek (`/projects`, `/projects/{project}`) | Semua proyek | Hanya proyek milik `customer_id` terkait |
| Tambah, edit, hapus proyek (`/projects/create`, `/projects/{project}/edit`) | Ya | Tidak |
| Status pesanan (`/order-status`) | Lihat dan ubah tahap | Lihat status dan konfirmasi terima |
| Upload bukti pembayaran (`/projects/{project}/upload-proof`, `/pelunasan`) | Ya | Hanya proyek milik `customer_id` terkait |
| Verifikasi, tolak, batalkan pembayaran (`/payments/{payment}/verify`) | Ya | Tidak |
| Lihat bukti pembayaran (`/payments/{payment}/proof`) | Semua | Hanya proyek milik `customer_id` terkait |
| Cetak PDF Quotation / Invoice (`/projects/{project}/document/{type}`) | Semua | Hanya proyek milik `customer_id` terkait |
| Ekspor CSV proyek (`/projects/export`, `/dashboard/export`) | Semua | Hanya proyek milik `customer_id` terkait |
| Notifikasi (`/notifications`) | Notifikasi pribadi | Notifikasi pribadi |
| Master customer (`/customers`) | Ya | Tidak |
| Kelola users, reset password, ekspor users (`/users`, `/users/export`) | Ya | Tidak |
| Pengaturan aplikasi (`/settings`) | Ya | Tidak |

Akun dengan role `user` wajib ditautkan ke `customer_id` pada tabel `users`. Jika `customer_id` bernilai `NULL`, pengguna tidak akan melihat proyek apa pun.

## Akun bawaan

| Role | Username | Email | Password | Sumber |
| --- | --- | --- | --- | --- |
| Admin | `admin` | `admin@teknopro.co.id` | `admin123` | SQL kosongan & seeder |
| User | `user` | `user@majujaya.co.id` | `user123` | Seeder Laravel (terhubung ke PT. Maju Jaya Industri) |

Segera ganti password akun bawaan sebelum aplikasi dipakai di lingkungan produksi.

## Pengujian

Jalankan seluruh unit dan feature test (autentikasi, RBAC/IDOR, CRUD proyek, pembayaran, PDF, dan ekspor CSV):

```bash
php artisan test
```
