-- ============================================================
-- ASTO FABRIKASI - Migration v4: Pencatatan Waktu CRUD & Status Otomatis
-- Menambahkan kolom timestamp lengkap (hingga detik) untuk setiap perubahan laporan
-- ============================================================

ALTER TABLE `fabrication_request`
    ADD COLUMN IF NOT EXISTS `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`,
    ADD COLUMN IF NOT EXISTS `started_at` DATETIME NULL AFTER `assigned_at`,
    ADD COLUMN IF NOT EXISTS `status_updated_at` DATETIME NULL AFTER `close_date`;

-- Sinkronisasi nilai awal untuk data lama berdasarkan riwayat timestamp yang sudah ada
UPDATE `fabrication_request`
SET `updated_at` = COALESCE(`close_date`, `completed_at`, `started_at`, `assigned_at`, `verified_at`, `created_at`),
    `status_updated_at` = COALESCE(`close_date`, `completed_at`, `started_at`, `assigned_at`, `verified_at`, `created_at`);
