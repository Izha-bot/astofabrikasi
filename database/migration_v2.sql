-- ============================================================
-- ASTO FABRIKASI - Database Migration Script
-- Jalankan script ini pada database astofabrikasi yang sudah ada
-- ============================================================

-- 1. ALTER TABLE users: tambah kolom email, phone, update enum role
ALTER TABLE `users` 
    ADD COLUMN IF NOT EXISTS `email` VARCHAR(100) NULL AFTER `nama`,
    ADD COLUMN IF NOT EXISTS `phone` VARCHAR(20) NULL AFTER `email`;

-- Ubah enum role (Pastikan data lama sudah di-mapping)
ALTER TABLE `users` MODIFY COLUMN `role` ENUM('user', 'admin', 'welder') NOT NULL DEFAULT 'user';

-- 2. ALTER TABLE fabrication_request: update status enum + tracking columns
ALTER TABLE `fabrication_request` 
    MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'Draft';

ALTER TABLE `fabrication_request`
    ADD COLUMN IF NOT EXISTS `result_photo` VARCHAR(255) NULL AFTER `photo`,
    ADD COLUMN IF NOT EXISTS `verified_by` VARCHAR(50) NULL AFTER `approve_by`,
    ADD COLUMN IF NOT EXISTS `verified_at` TIMESTAMP NULL AFTER `verified_by`,
    ADD COLUMN IF NOT EXISTS `assigned_at` TIMESTAMP NULL AFTER `verified_at`,
    ADD COLUMN IF NOT EXISTS `completed_at` TIMESTAMP NULL AFTER `assigned_at`,
    ADD COLUMN IF NOT EXISTS `close_date` TIMESTAMP NULL AFTER `completed_at`;

-- 3. ALTER TABLE welders: tambah relasi user_id
ALTER TABLE `welders`
    ADD COLUMN IF NOT EXISTS `user_id` INT UNSIGNED NULL AFTER `id`;

-- 4. CREATE TABLE news
CREATE TABLE IF NOT EXISTS `news` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `thumbnail` VARCHAR(255) NULL,
    `category` VARCHAR(100) NULL,
    `summary` VARCHAR(500) NULL,
    `content` TEXT NOT NULL,
    `status` ENUM('Draft', 'Published') NOT NULL DEFAULT 'Draft',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_news_status` (`status`),
    INDEX `idx_news_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. CREATE TABLE audit_logs
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_knrp` VARCHAR(50) NULL,
    `action` VARCHAR(50) NOT NULL COMMENT 'CREATE, UPDATE, DELETE, STATUS_CHANGE, LOGIN, LOGOUT',
    `entity` VARCHAR(100) NOT NULL COMMENT 'Nama tabel / entitas',
    `entity_id` INT UNSIGNED NULL,
    `old_value` JSON NULL,
    `new_value` JSON NULL,
    `description` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_audit_user` (`user_knrp`),
    INDEX `idx_audit_entity` (`entity`, `entity_id`),
    INDEX `idx_audit_action` (`action`),
    INDEX `idx_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. CREATE TABLE notifications
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_knrp` VARCHAR(50) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `type` ENUM('info', 'success', 'warning', 'danger') NOT NULL DEFAULT 'info',
    `link` VARCHAR(500) NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_notif_user` (`user_knrp`, `is_read`),
    INDEX `idx_notif_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. CREATE TABLE assessments
CREATE TABLE IF NOT EXISTS `assessments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `request_id` INT UNSIGNED NOT NULL,
    `welder_id` INT UNSIGNED NOT NULL,
    `evaluator_knrp` VARCHAR(50) NOT NULL,
    `interest` TINYINT NOT NULL DEFAULT 0 COMMENT 'Ketertarikan (1-4)',
    `responsibility` TINYINT NOT NULL DEFAULT 0 COMMENT 'Tanggung Jawab (1-4)',
    `attitude` TINYINT NOT NULL DEFAULT 0 COMMENT 'Sikap (1-4)',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_assess_request` (`request_id`),
    INDEX `idx_assess_welder` (`welder_id`),
    UNIQUE KEY `uk_assess_request` (`request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Data migration: konversi status lama ke status baru
UPDATE `fabrication_request` SET `status` = 'Draft' WHERE `status` = 'Open';
UPDATE `fabrication_request` SET `status` = 'Diajukan' WHERE `status` = 'Pending';
UPDATE `fabrication_request` SET `status` = 'Dalam Proses' WHERE `status` = 'Progress';
UPDATE `fabrication_request` SET `status` = 'Selesai' WHERE `status` = 'Approved';

-- ============================================================
-- SELESAI - Pastikan untuk backup database sebelum eksekusi
-- ============================================================
