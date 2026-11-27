-- ============================================================================
--  SISTEM PEMESANAN TEKNOPRO - Skema Database Kosongan (1 Akun Admin Saja)
--  Database : sistem_pemesanan
--  Engine   : MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.4+
--  Charset  : utf8mb4
--
--  Berisi:
--    - Seluruh skema tabel aplikasi dalam kondisi kosong
--    - Pengaturan aplikasi default (`settings`)
--    - 1 akun Admin:
--        username : admin
--        email    : admin@teknopro.co.id
--        password : admin123
--
--  Cara import:
--    mysql -u root -p < sistem_pemesanan.sql
--  atau melalui phpMyAdmin / HeidiSQL (Import -> sistem_pemesanan.sql).
-- ============================================================================

DROP DATABASE IF EXISTS `sistem_pemesanan`;
CREATE DATABASE `sistem_pemesanan`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sistem_pemesanan`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. Master Customer
-- ----------------------------------------------------------------------------
CREATE TABLE `customers` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `address` TEXT NULL,
  `phone` VARCHAR(50) NULL DEFAULT NULL,
  `email` VARCHAR(100) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_customers_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Users (Admin & User Biasa / Customer)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  `customer_id` INT NULL DEFAULT NULL,
  `must_change_password` TINYINT(1) NOT NULL DEFAULT 0,
  `password_changed_at` DATETIME NULL DEFAULT NULL,
  `remember_token` VARCHAR(100) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_customer` (`customer_id`),
  CONSTRAINT `users_customer_fk` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Settings Aplikasi
-- ----------------------------------------------------------------------------
CREATE TABLE `settings` (
  `key` VARCHAR(64) NOT NULL,
  `value` TEXT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Projects (Pesanan / Proyek)
-- ----------------------------------------------------------------------------
CREATE TABLE `projects` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `project_number` VARCHAR(50) NOT NULL,
  `project_name` VARCHAR(255) NOT NULL,
  `customer_name` VARCHAR(255) NOT NULL,
  `customer_id` INT NULL DEFAULT NULL,
  `customer_address` TEXT NULL,
  `quotation_number` VARCHAR(50) NULL DEFAULT NULL,
  `po_number` VARCHAR(50) NULL DEFAULT NULL,
  `po_date` DATE NULL DEFAULT NULL,
  `invoice_number` VARCHAR(50) NULL DEFAULT NULL,
  `delivery_date` DATE NULL DEFAULT NULL,
  `total_payment_exclude_ppn` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `ppn_rate` DECIMAL(5,2) NOT NULL DEFAULT 11.00,
  `dp_90_percent` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `dp_90_payment_date` DATE NULL DEFAULT NULL,
  `pelunasan_10_percent` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `pelunasan_10_payment_date` DATE NULL DEFAULT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
  `current_stage` VARCHAR(32) NOT NULL DEFAULT 'received',
  `due_date_settlement` DATE NULL DEFAULT NULL,
  `dp_received_at` DATETIME NULL DEFAULT NULL,
  `created_by` INT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_projects_number` (`project_number`),
  KEY `idx_projects_customer` (`customer_id`),
  KEY `idx_projects_po_date` (`po_date`),
  KEY `idx_projects_stage` (`current_stage`),
  KEY `idx_projects_created_by` (`created_by`),
  CONSTRAINT `projects_customer_fk` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `projects_creator_fk` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Parts (Item Pekerjaan / Barang per Proyek)
-- ----------------------------------------------------------------------------
CREATE TABLE `parts` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `project_id` INT NOT NULL,
  `part_name` VARCHAR(255) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `unit` VARCHAR(20) NOT NULL DEFAULT 'PCS',
  `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_parts_project` (`project_id`),
  CONSTRAINT `parts_project_fk` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Project Stages (Riwayat Timeline Tahap Pesanan)
-- ----------------------------------------------------------------------------
CREATE TABLE `project_stages` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `project_id` INT NOT NULL,
  `stage` VARCHAR(32) NOT NULL,
  `note` TEXT NULL,
  `changed_by` INT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_stages_project` (`project_id`, `created_at`),
  KEY `idx_stages_changed_by` (`changed_by`),
  CONSTRAINT `stages_project_fk` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stages_user_fk` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Payments (Pembayaran DP 90%, Pelunasan 10%, Lunas + Verifikasi Bukti)
-- ----------------------------------------------------------------------------
CREATE TABLE `payments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `project_id` INT NOT NULL,
  `type` ENUM('dp', 'pelunasan', 'lunas') NOT NULL DEFAULT 'dp',
  `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('unpaid', 'waiting', 'verified', 'rejected') NOT NULL DEFAULT 'unpaid',
  `method` VARCHAR(64) NULL DEFAULT 'transfer',
  `proof_path` VARCHAR(255) NULL DEFAULT NULL,
  `proof_original_name` VARCHAR(255) NULL DEFAULT NULL,
  `verified_by` INT NULL DEFAULT NULL,
  `verified_at` DATETIME NULL DEFAULT NULL,
  `reject_reason` TEXT NULL,
  `paid_at` DATE NULL DEFAULT NULL,
  `uploaded_by` INT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_payments_project` (`project_id`, `type`),
  KEY `idx_payments_status` (`status`),
  KEY `idx_payments_verified_by` (`verified_by`),
  CONSTRAINT `payments_project_fk` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_verifier_fk` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Notifications (Notifikasi In-App)
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `project_id` INT NULL DEFAULT NULL,
  `type` VARCHAR(48) NOT NULL DEFAULT 'info',
  `title` VARCHAR(150) NULL DEFAULT NULL,
  `message` TEXT NOT NULL,
  `link` VARCHAR(255) NULL DEFAULT NULL,
  `read_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`, `read_at`),
  KEY `idx_notif_project` (`project_id`),
  CONSTRAINT `notifications_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notifications_project_fk` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Activity Logs (Audit Trail Aktivitas)
-- ----------------------------------------------------------------------------
CREATE TABLE `activity_logs` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NULL DEFAULT NULL,
  `action` VARCHAR(64) NOT NULL,
  `entity` VARCHAR(64) NULL DEFAULT NULL,
  `entity_id` INT NULL DEFAULT NULL,
  `meta` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_user` (`user_id`),
  KEY `idx_logs_entity` (`entity`, `entity_id`),
  KEY `idx_logs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Password Resets
-- ----------------------------------------------------------------------------
CREATE TABLE `password_resets` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `identifier` VARCHAR(150) NOT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `user_id` INT NULL DEFAULT NULL,
  `success` TINYINT(1) NOT NULL DEFAULT 0,
  `attempted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ip_time` (`ip`, `attempted_at`),
  KEY `idx_user_success` (`user_id`, `success`, `attempted_at`),
  CONSTRAINT `fk_pwreset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Tabel Standar Laravel (migrations, password_reset_tokens, failed_jobs, personal_access_tokens)
-- ----------------------------------------------------------------------------
CREATE TABLE `migrations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` VARCHAR(255) NOT NULL,
  `batch` INT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
  `email` VARCHAR(255) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` VARCHAR(255) NOT NULL,
  `connection` TEXT NOT NULL,
  `queue` TEXT NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `exception` LONGTEXT NOT NULL,
  `failed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `personal_access_tokens` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tokenable_type` VARCHAR(255) NOT NULL,
  `tokenable_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `token` VARCHAR(64) NOT NULL,
  `abilities` TEXT NULL,
  `last_used_at` TIMESTAMP NULL DEFAULT NULL,
  `expires_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`, `tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
--  RIWAYAT MIGRASI LARAVEL
-- ============================================================================

INSERT INTO `migrations` (`migration`, `batch`) VALUES
  ('2014_10_12_000000_create_users_table', 1),
  ('2014_10_12_100000_create_password_reset_tokens_table', 1),
  ('2019_08_19_000000_create_failed_jobs_table', 1),
  ('2019_12_14_000001_create_personal_access_tokens_table', 1),
  ('2026_01_01_000001_create_teknopro_tables', 1);

-- ============================================================================
--  PENGATURAN DEFAULT APLIKASI
-- ============================================================================

INSERT INTO `settings` (`key`, `value`) VALUES
  ('ppn_rate', '11'),
  ('company_name', 'PT. TEKNOPRO SUKSES PERSADA'),
  ('company_tagline', 'Industrial Specialist'),
  ('company_description', 'General Supplier | Engineering (Consultant - Repair - Maintenance - Installation - Automation - IT)'),
  ('company_address', 'Jl. Masjid Al-Mujahidin, Blok C3, RT/RW 003/001, Setiadarma, Tambun Selatan, Bekasi Regency, West Java 17510'),
  ('company_phone', ''),
  ('company_email', ''),
  ('company_npwp', ''),
  ('bank_name', 'MANDIRI'),
  ('bank_branch', 'KCP Tambun 15620'),
  ('bank_account_name', 'PT. TEKNOPRO SUKSES PERSADA'),
  ('bank_account_number', '156-00-1286881-8'),
  ('document_terms', 'Pembayaran DP 90% sebelum produksi, pelunasan 10% setelah barang diterima. Invoice ini merupakan invoice internal, bukan faktur pajak resmi.'),
  ('signer_name', 'Sandhy Suratman'),
  ('document_signer_role', ''),
  ('settlement_days', '3');

-- ============================================================================
--  1 AKUN ADMIN BAWAAN (TANPA DATA DEMO LAIN)
--  username : admin
--  email    : admin@teknopro.co.id
--  password : admin123
-- ============================================================================

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `role`, `customer_id`, `must_change_password`, `password_changed_at`) VALUES
  (1, 'admin', 'admin@teknopro.co.id', '$2y$10$MGibk7.DXlKD0i01Rpd1b.irvNaBMBAVi9eFOFduxtFNisuqK/qgS', 'Administrator Teknopro', 'admin', NULL, 0, NOW());
