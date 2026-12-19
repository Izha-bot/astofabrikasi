-- ASTO FABRIKASI - Complete Database Dump for Production
-- Generated on: 2026-11-02 14:45:29
-- Database: `astofabr_fabrikasi_db`

SET FOREIGN_KEY_CHECKS=0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Struktur tabel untuk `assessments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `assessments`;
CREATE TABLE `assessments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `request_id` int NOT NULL,
  `welder_id` int NOT NULL,
  `evaluator_knrp` varchar(50) NOT NULL,
  `interest` int NOT NULL COMMENT '1-4',
  `responsibility` int NOT NULL COMMENT '1-4',
  `attitude` int NOT NULL COMMENT '1-4',
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------
-- Struktur tabel untuk `audit_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `user_knrp` varchar(50) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `entity` varchar(100) DEFAULT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` int NOT NULL,
  `old_value` json DEFAULT NULL,
  `new_value` json DEFAULT NULL,
  `description` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data untuk tabel `audit_logs`
INSERT INTO `audit_logs` (`id`, `user_id`, `user_knrp`, `action`, `entity`, `entity_type`, `entity_id`, `old_value`, `new_value`, `description`, `ip_address`, `old_values`, `new_values`, `created_at`) VALUES ('1', NULL, NULL, 'TEST_RUN', 'system', 'system', '1', NULL, NULL, 'Test execution', '0.0.0.0', NULL, NULL, '2026-11-02 21:45:13');

-- --------------------------------------------------------
-- Struktur tabel untuk `fabrication_request`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `fabrication_request`;
CREATE TABLE `fabrication_request` (
  `id` int NOT NULL AUTO_INCREMENT,
  `request_by_knrp` varchar(50) NOT NULL,
  `month` varchar(20) NOT NULL,
  `description` text NOT NULL,
  `qty` int NOT NULL,
  `keperluan` varchar(255) NOT NULL,
  `lokasi` varchar(255) NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `result_photo` varchar(255) DEFAULT NULL,
  `welder_id` int DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('Draft','Diajukan','Diverifikasi','Ditugaskan','Dalam Proses','Selesai','Ditutup') DEFAULT 'Draft',
  `remark` text,
  `approve_by` varchar(50) DEFAULT NULL,
  `verified_by` varchar(50) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `assigned_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `close_date` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `request_by_knrp` (`request_by_knrp`),
  KEY `welder_id` (`welder_id`),
  CONSTRAINT `fabrication_request_ibfk_1` FOREIGN KEY (`request_by_knrp`) REFERENCES `users` (`knrp`),
  CONSTRAINT `fabrication_request_ibfk_2` FOREIGN KEY (`welder_id`) REFERENCES `welders` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data untuk tabel `fabrication_request`
INSERT INTO `fabrication_request` (`id`, `request_by_knrp`, `month`, `description`, `qty`, `keperluan`, `lokasi`, `photo`, `result_photo`, `welder_id`, `created_at`, `status`, `remark`, `approve_by`, `verified_by`, `verified_at`, `assigned_at`, `completed_at`, `close_date`) VALUES ('1', 'izha', 'Januari 2026', 'Perbaikan keretakan rangka chassis dump truck unit 04', '1', 'Operasional Tambang', 'Pit Barat Workshop A', NULL, NULL, '15', '2026-11-02 20:57:50', 'Diajukan', NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `fabrication_request` (`id`, `request_by_knrp`, `month`, `description`, `qty`, `keperluan`, `lokasi`, `photo`, `result_photo`, `welder_id`, `created_at`, `status`, `remark`, `approve_by`, `verified_by`, `verified_at`, `assigned_at`, `completed_at`, `close_date`) VALUES ('2', 'admin', 'Januari 2026', 'Pengelasan ulang bracket bucket excavator EX-200', '2', 'Preventive Maintenance', 'Area Fabrikasi Utama', NULL, NULL, '15', '2026-11-02 20:57:50', 'Ditugaskan', NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `fabrication_request` (`id`, `request_by_knrp`, `month`, `description`, `qty`, `keperluan`, `lokasi`, `photo`, `result_photo`, `welder_id`, `created_at`, `status`, `remark`, `approve_by`, `verified_by`, `verified_at`, `assigned_at`, `completed_at`, `close_date`) VALUES ('3', 'izha', 'Februari 2026', 'Pemasangan liner plat baja pada hopper crusher', '4', 'Penggantian Part Aus', 'Crushing Plant 1', NULL, NULL, '15', '2026-11-02 20:57:50', 'Dalam Proses', NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `fabrication_request` (`id`, `request_by_knrp`, `month`, `description`, `qty`, `keperluan`, `lokasi`, `photo`, `result_photo`, `welder_id`, `created_at`, `status`, `remark`, `approve_by`, `verified_by`, `verified_at`, `assigned_at`, `completed_at`, `close_date`) VALUES ('4', 'admin', 'Februari 2026', 'Fabrikasi pipa manifold transfer air limbah 6 inch', '6', 'Instalasi Water Treatment', 'Sediment Pond 3', NULL, NULL, '15', '2026-11-02 20:57:50', 'Selesai', NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `fabrication_request` (`id`, `request_by_knrp`, `month`, `description`, `qty`, `keperluan`, `lokasi`, `photo`, `result_photo`, `welder_id`, `created_at`, `status`, `remark`, `approve_by`, `verified_by`, `verified_at`, `assigned_at`, `completed_at`, `close_date`) VALUES ('5', 'izha', 'Maret 2026', 'Pengelasan sambungan girder jembatan timbang', '1', 'Kalibrasi & Penguatan Struktur', 'Pos Timbang Timur', NULL, NULL, NULL, '2026-11-02 20:57:50', 'Diverifikasi', NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `fabrication_request` (`id`, `request_by_knrp`, `month`, `description`, `qty`, `keperluan`, `lokasi`, `photo`, `result_photo`, `welder_id`, `created_at`, `status`, `remark`, `approve_by`, `verified_by`, `verified_at`, `assigned_at`, `completed_at`, `close_date`) VALUES ('6', 'admin', 'Maret 2026', 'Modifikasi tangga safety dan handrail tangki solar', '3', 'K3 & Safety Compliance', 'Fuel Station Sentral', NULL, NULL, NULL, '2026-11-02 20:57:50', 'Draft', NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `fabrication_request` (`id`, `request_by_knrp`, `month`, `description`, `qty`, `keperluan`, `lokasi`, `photo`, `result_photo`, `welder_id`, `created_at`, `status`, `remark`, `approve_by`, `verified_by`, `verified_at`, `assigned_at`, `completed_at`, `close_date`) VALUES ('7', 'izha', 'April 2026', 'Perbaikan canopy cabin dozer D85ESS yang penyok tertimpa material', '1', 'Perbaikan Unit Rusak', 'Heavy Equipment Bay 2', NULL, NULL, '15', '2026-11-02 20:57:50', 'Ditugaskan', NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `fabrication_request` (`id`, `request_by_knrp`, `month`, `description`, `qty`, `keperluan`, `lokasi`, `photo`, `result_photo`, `welder_id`, `created_at`, `status`, `remark`, `approve_by`, `verified_by`, `verified_at`, `assigned_at`, `completed_at`, `close_date`) VALUES ('8', 'admin', 'April 2026', 'Penguatan plat sudut blade grader GD-705', '2', 'Maintenance Jalan Tambang', 'Workshop Jalan', NULL, NULL, '15', '2026-11-02 20:57:50', 'Dalam Proses', NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `fabrication_request` (`id`, `request_by_knrp`, `month`, `description`, `qty`, `keperluan`, `lokasi`, `photo`, `result_photo`, `welder_id`, `created_at`, `status`, `remark`, `approve_by`, `verified_by`, `verified_at`, `assigned_at`, `completed_at`, `close_date`) VALUES ('9', 'izha', 'Mei 2026', 'Fabrikasi rak penyimpanan silinder gas oksigen & asetilin', '2', 'Penataan Gudang Material B3', 'Gudang Pusat', NULL, NULL, '15', '2026-11-02 20:57:50', 'Selesai', NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `fabrication_request` (`id`, `request_by_knrp`, `month`, `description`, `qty`, `keperluan`, `lokasi`, `photo`, `result_photo`, `welder_id`, `created_at`, `status`, `remark`, `approve_by`, `verified_by`, `verified_at`, `assigned_at`, `completed_at`, `close_date`) VALUES ('10', 'admin', 'Mei 2026', 'Pembuatan dudukan motor pompa submersible 15 kW', '1', 'Dewatering Sump 2', 'Pump Station Sump', NULL, NULL, '15', '2026-11-02 20:57:50', 'Ditutup', NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `fabrication_request` (`id`, `request_by_knrp`, `month`, `description`, `qty`, `keperluan`, `lokasi`, `photo`, `result_photo`, `welder_id`, `created_at`, `status`, `remark`, `approve_by`, `verified_by`, `verified_at`, `assigned_at`, `completed_at`, `close_date`) VALUES ('11', 'izha', 'Juni 2026', 'Pengelasan ulang kupingan silinder hidrolik boom crane', '1', 'Emergency Repair', 'Workshop Crane', NULL, NULL, NULL, '2026-11-02 20:57:50', 'Diajukan', NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO `fabrication_request` (`id`, `request_by_knrp`, `month`, `description`, `qty`, `keperluan`, `lokasi`, `photo`, `result_photo`, `welder_id`, `created_at`, `status`, `remark`, `approve_by`, `verified_by`, `verified_at`, `assigned_at`, `completed_at`, `close_date`) VALUES ('12', 'admin', 'Juni 2026', 'Fabrikasi guard pelindung conveyor belt line 4', '4', 'Safety Guarding Audit', 'Coal Processing Plant', NULL, NULL, NULL, '2026-11-02 20:57:50', 'Diverifikasi', NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------
-- Struktur tabel untuk `news`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `news`;
CREATE TABLE `news` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `summary` text,
  `content` text NOT NULL,
  `status` enum('Draft','Published') DEFAULT 'Draft',
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------
-- Struktur tabel untuk `notifications`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `user_knrp` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL DEFAULT 'Pemberitahuan',
  `type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data untuk tabel `notifications`
INSERT INTO `notifications` (`id`, `user_id`, `user_knrp`, `title`, `type`, `message`, `link`, `is_read`, `created_at`) VALUES ('1', NULL, 'izha', 'Test Notification', 'info', 'Test notification message', NULL, '0', '2026-11-02 21:45:13');

-- --------------------------------------------------------
-- Struktur tabel untuk `users`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `knrp` varchar(50) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','admin','welder') DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('aktif','non-aktif') DEFAULT 'aktif',
  PRIMARY KEY (`id`),
  UNIQUE KEY `knrp` (`knrp`)
) ENGINE=InnoDB AUTO_INCREMENT=225 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data untuk tabel `users`
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('3', 'izha', 'Muhammad Izha Mahendra', NULL, NULL, '$2y$12$xxKPGoyVqMts.D8cMXqsl.s1wSroStj2Jo5L2S.WbTafBo3xQ.CBa', 'admin', '2025-08-19 14:53:49', 'non-aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('4', 'admin', 'Mbak DInda', NULL, NULL, '$2y$12$GDUM2b2IKbprHCV4awRqEu8hudi5V4ONPPFWegIAFMkcRq0FzsXTe', 'user', '2025-08-19 14:55:22', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('5', 'KE13007', 'ADNAN LUQMAN SOLIKHIN', NULL, NULL, '$2y$10$p/f4eTM3g/vYjnYNubZAe.zeeS4ZyQODHdU0FJjVqsfx1XFW1U66e', 'user', '2025-08-22 22:24:33', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('6', 'KL25010', 'ADVEN PAKPAHAN', NULL, NULL, '$2y$10$tu4T1dQt/vxtjt6mA4PNX.lqL1wOSL6oclNpcD7FZnASuR.H9YEX2', 'user', '2025-08-22 22:24:33', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('7', 'KT16036', 'AGUS SUWITO', NULL, NULL, '$2y$10$Pmu3cpFH1F6psXfj2a7dCOMc5bZ7E5888ZbsUD2RQkAwsJx4LvHpe', 'user', '2025-08-22 22:24:33', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('8', 'KT25013', 'AGUSTHIO SAPUTRA', NULL, NULL, '$2y$10$4YfAKOAZuQW4yQWJDCoXTOTFTNad9pvW2y5LeoeenCBjHoAK4WODW', 'user', '2025-08-22 22:24:33', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('9', 'KT22002', 'AHMAD APRIYADI', NULL, NULL, '$2y$10$cPcFiiYirVxWQKegD/anIONkQoQDj4i3aM9aQXuA7E/ZvLjdw8Gwi', 'user', '2025-08-22 22:24:33', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('10', 'KT18044', 'AHMAD PUJI RIYANTO', NULL, NULL, '$2y$10$sN3iiL5dhDjyUyudvth7UuVFNdOl3nya1HPt67LHuMTsJFRPWu.u2', 'user', '2025-08-22 22:24:33', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('11', 'KT14006', 'AKFIAN DIMAS ARYUDA', NULL, NULL, '$2y$10$Hc98Ddad0oDeBePxtsJSveYWPXnIssaUZ4W1YufSabM4LFxD9tcwu', 'user', '2025-08-22 22:24:34', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('12', 'KL25014', 'AKHMAD ADRIANSYAH', NULL, NULL, '$2y$10$XM1BlFnuca4etoy1CFhs4ul.wI7L3UMF.mdDCxc9g0Zv/KaHhh5lu', 'user', '2025-08-22 22:24:34', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('13', 'KT24011', 'ALDI SAPUTRA', NULL, NULL, '$2y$10$Ob2RQokdwHd2uz0Cy7ffI.5KeQaRFFOquPkkB2nMnoBfqCdul7CoW', 'user', '2025-08-22 22:24:34', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('14', 'KR21013', 'ALDIANTO', NULL, NULL, '$2y$10$O0SrP7LIpFEC1Q0ILiN/ROIW/j7hFujVJj7/eDlF2tW6St6.UB6.W', 'user', '2025-08-22 22:24:34', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('15', 'KT17164', 'ANDI RISTIAWAN', NULL, NULL, '$2y$10$2JSuOyUdjyU/oAp4ALxKGO4hbpy1HVAgbtnBX4uBSwC5rcnvB9psW', 'user', '2025-08-22 22:24:34', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('16', 'KT25002', 'ANDIKA SETYO YULIANTO', NULL, NULL, '$2y$10$.svLFu/AoAX4BJjQIqaT.OA7/CSlZYh4u7fM3/xaja9pap5VZ.FDS', 'user', '2025-08-22 22:24:34', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('17', 'KL25015', 'ANDRE ANDESTIAN', NULL, NULL, '$2y$10$2Rr.5Fnr1LLGHIqAUoZdyuSklt4MGL45GH1jSWu9Tpdy.yGBTmmVW', 'user', '2025-08-22 22:24:34', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('18', 'KT17158', 'ANDRI KURNIAWAN', NULL, NULL, '$2y$10$IuOC0JILEXLkPIhh8gGaHuPhlVMtLIrTot8Kw40ROHSMhl2VMWlSi', 'user', '2025-08-22 22:24:34', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('19', 'KC11092', 'ANGGA FITRI APRIANTO', NULL, NULL, '$2y$10$3mXJv3DPYE/jNFuBDFxgJeVH/P4u9RR2ep7ZxU34PeH8gAH3NAYnG', 'user', '2025-08-22 22:24:34', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('20', 'KT25014', 'ANGGA IZHAR RIFHALDI', NULL, NULL, '$2y$10$Tr3B0w1OHJodLmQJcZXxQefk8E.jzJSldg9DqWLulsFfzjrmIAcvu', 'user', '2025-08-22 22:24:34', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('22', 'KT25003', 'ARIEL SEPTIAN ERSANDI', NULL, NULL, '$2y$10$PgArKs.Pyr4Jqr2KWrJRSeUFpl7g4A4VzqrQwI4LEy8VDoUN4zP0G', 'user', '2025-08-22 22:24:35', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('23', 'KT18042', 'ARIS PRADANA KUSUMA', NULL, NULL, '$2y$10$8KLYdgZB9N3NnY471gc0NO/5re3oj.T/HM2QL7e/vvwrzsSGatrZG', 'user', '2025-08-22 22:24:35', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('24', 'KT17001', 'ASEP RIZKI', NULL, NULL, '$2y$10$GOnPezJWGTmSdP.Zvpi1dOHSnu75VN/yR58qXz.fAaYF2Gv7jtXu.', 'user', '2025-08-22 22:24:35', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('25', 'KT25015', 'AYUB DWI PRATAMA', NULL, NULL, '$2y$10$wruDbRkhs/g6OO9xWRcrQ.sKHaB5n4wJRnNq0ydXD7ejakG8BOB0e', 'user', '2025-08-22 22:24:35', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('26', 'KT17127', 'AZIZ NURROSOBAH', NULL, NULL, '$2y$10$gH8HZ3I.51Rwmq3FWVg/vuO.mEqtq9mMurW5YT86VJA3OjZ60Xf8W', 'user', '2025-08-22 22:24:35', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('27', 'KT24010', 'BAYU SETIYAWAN', NULL, NULL, '$2y$10$BLCdhiyHC/9PyBNpIVT/A.g91Isr23in8IrrZ5xWfz48EvuAvB.EG', 'user', '2025-08-22 22:24:35', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('28', 'KT17121', 'BOGI CAHYANTO', NULL, NULL, '$2y$10$7kz2ntwvsm9Hiub6YnOdHe9azTeuyJz1aJNzSXajOeMq1Uz5hxprm', 'user', '2025-08-22 22:24:35', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('29', 'KT23047', 'DEO RIVALDI BAYU ARISONA', NULL, NULL, '$2y$10$sIR9RvBb74jHVqmloiIsOu89uAKi5O4PfB4Q.TgNL0/M9bULCYTs6', 'user', '2025-08-22 22:24:35', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('30', 'KT23078', 'DHONNY ADHYTYA PRADANA', NULL, NULL, '$2y$10$QFhNvZ75hUiCLmjSKx0ocOhUUn5fRIoEzfqXwo9QkR4j8zLl1eRhC', 'user', '2025-08-22 22:24:35', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('31', 'KT18041', 'DICKY FRIDAYANTO', NULL, NULL, '$2y$10$hIc1SOi0MQyUtg0Efu5bTO.drA0vq9T8XTpagecMMw.1u8BLFoBnu', 'user', '2025-08-22 22:24:35', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('32', 'KE23036', 'DILI ARDI YANTO', NULL, NULL, '$2y$10$X.K633rVLoPHMSerW1sKEO21qShiLihaCkioIKl88gcSapduWxZhu', 'user', '2025-08-22 22:24:36', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('33', 'KT21037', 'DJALU YUDHA PARASDYA', NULL, NULL, '$2y$10$BmYb0tbmRm.e6rdhpB.X4e/sghmFa67cbHazk6ytRIJ0m17lmOSgW', 'user', '2025-08-22 22:24:36', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('35', 'KT17137', 'DONY KURNIAWAN', NULL, NULL, '$2y$10$4cmlKugkeaVfZ.Nu/6G.aO.OyHpIusFfKDt23gVEh7e9B6z5tSlYS', 'user', '2025-08-22 22:24:36', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('36', 'KT16005', 'DUWI FEKY ISTANTO', NULL, NULL, '$2y$10$DEIBIteRGWdEuXvUhMvcKu6OeLx37l/soV1EOMcKUAn2zAy5pd3fK', 'user', '2025-08-22 22:24:36', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('37', 'KT17005', 'DWI AGUNG MAULANA', NULL, NULL, '$2y$10$vf9fGFa7GGOfhrEZJuNi9uxWe.dxiwDvo7v5sTAICbifdJ5x8ozYW', 'user', '2025-08-22 22:24:36', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('38', 'KT17011', 'DWI FATTUDIN', NULL, NULL, '$2y$10$RaRLEm28B9tcsmacGvF5P.v8j38/VIc8jTioxTrVdZZPgXpRzN.Sa', 'user', '2025-08-22 22:24:36', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('39', 'KL23100', 'DWI SURYANTO', NULL, NULL, '$2y$10$uQBLqPJNaj1l2ztURcTYFOZcNpk53iPYh79iV5zGlJFJ98L1MFD1y', 'user', '2025-08-22 22:24:36', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('40', 'KT17157', 'ECHSAN USWANTO', NULL, NULL, '$2y$10$/NiS2IMo9pSjXZzxqlG8guxyXVXNMeB753sSVIyErMNHDkb3DtTHG', 'user', '2025-08-22 22:24:36', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('41', 'KT16050', 'EDY SUTRIYO', NULL, NULL, '$2y$10$eXJHf6CtbKHhvbfvLU4buu9hbfnHoIoN09jxwbxXslqa94iUcjHxe', 'user', '2025-08-22 22:24:36', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('42', 'KT17144', 'FAIK FAUZI', NULL, NULL, '$2y$10$Rlpx8yWyvrakNFR4F4B1qu2BH.uVQjXchK.CxJLVJotmppsPjqoru', 'user', '2025-08-22 22:24:36', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('43', 'KE19044', 'FAJAR ELVAN RENALDY', NULL, NULL, '$2y$10$hW1Wl5/sUKjPvvL7tgSg6Ogqs6.miZuQ773ArYrmE4iVzS4RhH0TG', 'user', '2025-08-22 22:24:37', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('44', 'KT23046', 'FAJAR FERDIANSYAH', NULL, NULL, '$2y$10$0nJ1SI1GuoEeAcFqdklBie72ydRDJMRgwjjG4BhCXln7O4ua3gnXK', 'user', '2025-08-22 22:24:37', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('45', 'KL23142', 'FAJAR JULIANTO', NULL, NULL, '$2y$10$utp683IDJ3UNxKEHw/PFjO4PLQy.S0t8anCiul8JEOJ9GlIVIpxDi', 'user', '2025-08-22 22:24:37', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('46', 'KT23002', 'FERI ANDI SETIAWAN', NULL, NULL, '$2y$10$j6WHa8ydJXLRw.7OhILq8.o4OlCjSKrNS9qKk1MdhzTyCyUoMVVfS', 'user', '2025-08-22 22:24:37', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('48', 'KE19045', 'FRIZKY TEGAR JEFRI P', NULL, NULL, '$2y$10$p9G6kRUUWML2iSHtceiLxetpYOpeOPGwd3ZmEemjurwij114uLoDe', 'user', '2025-08-22 22:24:37', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('49', 'KT23006', 'GERALDY NAGUSKA WAFA', NULL, NULL, '$2y$10$v0SHqrLPntjDE1g71r/37eZpejC37aNBIVbOlX/pF9hR13FNmYpxm', 'user', '2025-08-22 22:24:37', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('50', 'KT23003', 'GUNTUR AJI', NULL, NULL, '$2y$10$RdeqUnUAFw1dm7ZhJhGjluPgftU.oY6NvaIFWrek46sGcSYgpqOo.', 'user', '2025-08-22 22:24:37', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('51', 'KL25044', 'HAFIZ FAHRUDDIN', NULL, NULL, '$2y$10$8/o6aH7IBgRL/NMhR07kpeY96zW9UStF6zJlm8hcD6uZZg9HPNFQa', 'user', '2025-08-22 22:24:37', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('52', 'KT23048', 'HANGGISA ALFA RISKI', NULL, NULL, '$2y$10$val9x.XM9ltoWU5Q.PE5GOQVy17alVg.wy7d0q4ArAjhFtcNk8BRK', 'user', '2025-08-22 22:24:37', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('53', 'KT21001', 'HARIS SETIAWAN', NULL, NULL, '$2y$10$dp3x5yLRwLDqtFh.VUdZuOAN1SnMKHt8Db4fXEZiUjKh1XVH3xYri', 'user', '2025-08-22 22:24:38', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('54', 'KT23007', 'HERRY ISWANTO', NULL, NULL, '$2y$10$uMBfdkOSWb3p0OYJ4tH4K.TSVhEspOBHshgqLdLmnpnq8oeWZlHnW', 'user', '2025-08-22 22:24:38', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('55', 'KT17002', 'HERU SETIAWAN', NULL, NULL, '$2y$10$7uCNy0sm9GoIOj.33pSIT.LZTWcObEzb3qtcCJstd0Om.3/7eAv/.', 'user', '2025-08-22 22:24:38', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('56', 'KT17156', 'IKBAR SEPTIAWAN', NULL, NULL, '$2y$10$alqpB6dTOw2Kyj.uIXxmY.X3sAesYtMvefyfHsRIHP4dTi1l/dvwi', 'user', '2025-08-22 22:24:38', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('57', 'KT16042', 'IKHSANUDIN APRIYANTO', NULL, NULL, '$2y$10$/HjWGgdHWoa8Vci.vi6iH.CG4FiuYIw34bpvqIya2pgK1CQkXWg0O', 'user', '2025-08-22 22:24:38', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('58', 'KT25008', 'ILHAM BAYU VERYANTO', NULL, NULL, '$2y$10$4c977HtbcBJ471/Al0z/8u7.kF.35S09LDgA9mgXgxpdqPlo.j7Ve', 'user', '2025-08-22 22:24:38', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('59', 'KT17122', 'INDRAT TRI SETYAWAN', NULL, NULL, '$2y$10$AkN.2PgnyJQxP0y2hawyK.XgRP9SibxsSGrz1Mnx5Z4dWB90Lzx7C', 'user', '2025-08-22 22:24:38', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('60', 'KT17150', 'IRFAN KHOIRI', NULL, NULL, '$2y$10$wtZ4Wra2BHgFKg/D9OBlGeTATeTXwyB.mcaGntlCZrbeUCYwFmvze', 'user', '2025-08-22 22:24:38', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('61', 'KT17159', 'IWAN HARYANTO', NULL, NULL, '$2y$10$7XzYWDtXpKu1kIAg6McKIeST0g.kgrrwSHEPObfoT6xXkNZmVML1u', 'user', '2025-08-22 22:24:38', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('62', 'KR21016', 'JAKA ROMANSYAH', NULL, NULL, '$2y$10$RFywqbo0vN7U/pNnA6r37uXD6HamM4VKRArikzrWUGXLOKl0lik16', 'user', '2025-08-22 22:24:38', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('63', 'KE13019', 'JEFRY MARJUKY', NULL, NULL, '$2y$10$X87efOuY9pTyXm0Ivj6reOFYR9aMI3EYbs8zsV11N5XRwdzEhD.Fy', 'user', '2025-08-22 22:24:38', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('64', 'KT23023', 'JEREMY SAGALA', NULL, NULL, '$2y$10$c.WqiHijfUIX8RCLv7/U1OEAzKUPcDk2s4XIuGRJJFXxCV4i/FfNS', 'user', '2025-08-22 22:24:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('65', 'KT17168', 'JOKO PRASETYO', NULL, NULL, '$2y$10$MXgbtBc78bLF3iszdwv.c.UKLLjfqk0V8XOuxOtejiQl.54WoHFc6', 'user', '2025-08-22 22:24:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('66', 'KT18040', 'JOKO PRIHATIN', NULL, NULL, '$2y$10$jpBUKH1Quttkshc/wrDVrOF3W9kXI7F1dCYL/f00yLFN9ZpWN7vTO', 'user', '2025-08-22 22:24:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('67', 'KT25011', 'KELVIN SATRIA RANTELEMBANG', NULL, NULL, '$2y$10$7/iubUz8kznpqX9k1DrPe.4jgY2jMLxc0QuWySPOw6rahbspPYICm', 'user', '2025-08-22 22:24:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('68', 'KT23004', 'M FAIZUL AMIN ARRAISI', NULL, NULL, '$2y$10$9hk6s1kR0pKJAqQF9F3Se.KVM.vHK3nqfVsVaF/eFzXGJgk/Ti5zm', 'user', '2025-08-22 22:24:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('69', 'KR22003', 'M WAIT ALQANIRA', NULL, NULL, '$2y$10$YGd4GmZb9JVlYsnpmSMiKeqkBohSi4WytwKBpSfvZ.GgR/xvNY8uu', 'user', '2025-08-22 22:24:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('70', 'KL25059', 'M. ARHAM ARIFIN', NULL, NULL, '$2y$10$9WTDBzw6zVs5iKEdfWWvTuCUuKC.1QNraknQdkEuK23FJYGpJpbPW', 'user', '2025-08-22 22:24:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('71', 'KT17017', 'M.WAHYUDI', NULL, NULL, '$2y$10$r4TgO5YjQ83lXWj26d8qSO921P1bGf.WpdaECCpQXvBcvQKSUP.S6', 'user', '2025-08-22 22:24:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('72', 'KT18049', 'MARETDY KASRUCHIK', NULL, NULL, '$2y$10$ZuzNdLPx3uktv2dsFbvDi.3YyBQZ4mZefZQyxqShYs3rlPh86gG2O', 'user', '2025-08-22 22:24:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('73', 'KT17155', 'MARTA ANDINAWAN', NULL, NULL, '$2y$10$DKKTULWRY.qsZA4UvMyJq.KrSLqHNt4IQ4cuyDm9kfG/YYnWtDbCa', 'user', '2025-08-22 22:24:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('74', 'KT17139', 'MA\'RUF ANAS SODIKIN', NULL, NULL, '$2y$10$kMYkzuvHYyNcULsp1Bxu6eadBw/aQ2NWacuNlGl3CCh.p4c6bK2jm', 'user', '2025-08-22 22:24:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('75', 'KT17160', 'MARZUKI', NULL, NULL, '$2y$10$Y4.aBg/AsPVqV0xyRLeEPuxO5c/8c3ePQkl8InbUkLtAXTUmeBAka', 'user', '2025-08-22 22:24:40', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('76', 'KL25007', 'MOHAMAD ASRORI ALI', NULL, NULL, '$2y$10$WFz1ionzaEcOB0lQR.PJ..FqIP6KHZSKzHWUUWs/LJ9ziboP6Vv2a', 'user', '2025-08-22 22:24:40', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('77', 'KT16046', 'MOHAMAD DAVID FARID ZAURI', NULL, NULL, '$2y$10$quqNilR7IuabaMgZRNGW5uPMXxAqoRz0Dp.17NLIFoZDAnNNsC1R.', 'user', '2025-08-22 22:24:40', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('78', 'KT17119', 'MOHAMAD SAEFUL HIDAYAT', NULL, NULL, '$2y$10$ffRcu/QhSbMf3Nj5ryiujOpF3dLEKcYrDSNjb6ZesZodupv/tQwoe', 'user', '2025-08-22 22:24:40', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('79', 'KT14007', 'MOHAMMAD AKBAR RUDIN', NULL, NULL, '$2y$10$GHlnzLgs8j99Ztdp1qwS3OHY8zCQmvUGwFdZJKiNYKDnavw9EkyLi', 'user', '2025-08-22 22:24:40', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('80', 'KT18039', 'MUHAMMAD AHZAN FAUZI', NULL, NULL, '$2y$10$VHcLKPlelPswbm1Y4bMg/uDj434f7hKIzM.4uv26offMoWy0p0LVq', 'user', '2025-08-22 22:24:40', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('81', 'KT25017', 'MUHAMMAD AKBAR', NULL, NULL, '$2y$10$81Wwv6500puJGtVkNvLy1OqGCEyW549A88qPyvJaliHApYVhOccEy', 'user', '2025-08-22 22:24:40', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('83', 'KT17123', 'MUHAMMAD MAKSUM ALIF', NULL, NULL, '$2y$10$RaORb07jzdB2mLAKy32d6OMASiJlzw259BY.G8VzuyCrFcPInu0wW', 'user', '2025-08-22 22:24:40', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('84', 'KT17154', 'MUHAMMAD NUR SAFAWI', NULL, NULL, '$2y$10$5BMF4LtY1.8swLVPwZVJ0OeSYCFxtDGaiIJzOb.ea/vcu3N4He.oO', 'user', '2025-08-22 22:24:40', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('85', 'KT17143', 'MUHAMMAD RAFLI AL AWWAB', NULL, NULL, '$2y$10$.P9S2W1Cp6PT0aPkOFEVDe.lo/wBzbDCRPc52kLaVgAVEcti/1nyq', 'user', '2025-08-22 22:24:40', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('86', 'KT17118', 'MUHAMMAD RAGIL SAPUTRA', NULL, NULL, '$2y$10$uLF3V91i7Fw//0vo7v6L4urC9x0exnnNE6YWgnLo976KN6cX4S8ke', 'user', '2025-08-22 22:24:41', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('87', 'KT25004', 'MUHAMMAD RIDWAN ABDUL HAKIM', NULL, NULL, '$2y$10$xqI58JdH5rQZ0pArALbMeesk1DCR2OEsGFy.i5XKKnnL/B8EXtOtu', 'user', '2025-08-22 22:24:41', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('88', 'KL17192', 'MUHAMMAD SYAIFUL ANWAR HUBEIS', NULL, NULL, '$2y$10$vxJqUlnxmt77Bcu1nB4rK.7/qQeYhyZKxbdgZnNyeabu7GbpIFUkO', 'user', '2025-08-22 22:24:41', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('89', 'KT21014', 'MUHAMMAD WAHYUDI', NULL, NULL, '$2y$10$X8.iOnA8JZOBheXbyZMXeuT9/IzFgnlSoEO8ZQ3krfVXXsAHUAkt.', 'user', '2025-08-22 22:24:41', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('90', 'KT23080', 'MUS MULYADI', NULL, NULL, '$2y$10$9ayXRuU.G2sRtP2hChjhLeYLL.VlSalqLzJRe9tlbUQnIZBDS.R46', 'user', '2025-08-22 22:24:41', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('91', 'KT17161', 'NIRMALA FIRMANSYAH', NULL, NULL, '$2y$10$hmtQTsMws9WdWQhYgRAIfurz7fkC0pPYHITqJwaRKc5kPUG7S2LQS', 'user', '2025-08-22 22:24:41', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('92', 'KT23086', 'OLAN', NULL, NULL, '$2y$10$MHdE.HWP7XT91lDDRZusmOZzdJozGdgA0VnxZ2vMd6i62mpOTPgTS', 'user', '2025-08-22 22:24:41', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('93', 'KT17162', 'PANGGIH ENDOTYA ARINGGALAKSANO', NULL, NULL, '$2y$10$ip9Ychdq94ia00fauxnxQOQ77NCOlUIZe6B1hHB5.nDs9zYZNmrpy', 'user', '2025-08-22 22:24:41', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('94', 'KT25006', 'PANJI SUSANTO', NULL, NULL, '$2y$10$WF3vnS8X12dNMceuWnDJEuR6.Wg8poLrmW9xP27ckheJ5P2nxZ0nu', 'user', '2025-08-22 22:24:41', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('95', 'KT18037', 'PUJI RIYANTO', NULL, NULL, '$2y$10$pyvOvBqok/rKk1jsJnM.Qebab.zCzMAzNbyn5hIeTkwwIt.xt6qCi', 'user', '2025-08-22 22:24:41', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('96', 'KT18043', 'RAHMAD ZULFIKAR', NULL, NULL, '$2y$10$ByXh2wYE5Kw/KznFdGj1lurECijDuTmI7TqJ2BVluOHkFogZRzvs2', 'user', '2025-08-22 22:24:42', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('97', 'KT16007', 'RANDHITA DWI MARDHYANTORO', NULL, NULL, '$2y$10$49w9WZmcHrML0jlVrNm0..JzKqB6aLLuIs.fhXqEeqaGmL6NP9eey', 'user', '2025-08-22 22:24:42', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('98', 'KT18036', 'RENO NOPIYANSAH', NULL, NULL, '$2y$10$f6IWfNWi99aJmD/gwkcyGef5clTl.Us7mUIMexnqTLOTN5OqptUcC', 'user', '2025-08-22 22:24:42', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('99', 'KT17166', 'RIDO RIYANTO', NULL, NULL, '$2y$10$pftyI46InEO./Rp8rvaGLeYgjyZ1.FgpiLps8co719.eP062BOYhe', 'user', '2025-08-22 22:24:42', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('100', 'KL22331', 'RIFALDIANSYAH', NULL, NULL, '$2y$10$NcHXgzzwRVhZPWvh1wSNh.QTYCannusyh/YagjejMeOFQ8kiRiDae', 'user', '2025-08-22 22:24:42', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('101', 'KT25005', 'RINGGA RIANDHA PRATAMA', NULL, NULL, '$2y$10$Psxp3cELBInto0UwiDhS9.f2dTw3gN2pLgj4OkyGS0s89fG9jfy9C', 'user', '2025-08-22 22:24:42', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('102', 'KT18035', 'RIZKI WISNU NUGROHO', NULL, NULL, '$2y$10$siH2Naf9SoX6mx5blLr8hea/HpbeQ93yzHvtmQqxVKiGIdU4pi82m', 'user', '2025-08-22 22:24:42', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('103', 'KE13017', 'RUIS PREMONO', NULL, NULL, '$2y$10$senr1bOpEzwgGqtzM18PFu8QxiXFR5n6Sf3iB9ghroqnANem7PIRG', 'user', '2025-08-22 22:24:42', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('104', 'KT22021', 'SABAR PRIYANTO', NULL, NULL, '$2y$10$aNHCJ/skN4jv/4ffGcp6vua.EbJY.Rw.4Q0I/PuxCiZ0lZwxN3XQu', 'user', '2025-08-22 22:24:42', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('105', 'KT23087', 'SABRANG AJI PANGESTU', NULL, NULL, '$2y$10$xbgrhzhXl9JEN4v8S18Ix.2QfTn1vNw/vC1Ll1JH7M/6PdcSy2/kK', 'user', '2025-08-22 22:24:42', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('106', 'KT16028', 'SAEFUL QIROM', NULL, NULL, '$2y$10$x7tyMD7D//zRAjLcQczqguGDkAK7oImYHf75dBbRMyeZrZQnft8ru', 'user', '2025-08-22 22:24:42', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('107', 'KT17135', 'SAMSUL IQRO', NULL, NULL, '$2y$10$vvQ9K6CCj0MLhm94qzfTaOpnpoTGyByn7WobYRmID/n3QSxz6SGMq', 'user', '2025-08-22 22:24:43', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('108', 'KC13047', 'SANTOSO', NULL, NULL, '$2y$10$zRIpJ2FudzhKy26mW3msR.o2LXANfzMZ74ZuwkyV/ECueguLPVC5m', 'user', '2025-08-22 22:24:43', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('109', 'KT16048', 'SUSILO ANDI', NULL, NULL, '$2y$10$wfcms70og3BoIrjYJSWBR..YYIeqN3N82CE4UjPpKJp8fF3wJM6OS', 'user', '2025-08-22 22:24:43', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('110', 'KT17131', 'SUWONO', NULL, NULL, '$2y$10$hPwfMFVioiE69KDEBsCSYuYxY3i9Prg8YndWuxY9cypwJe0YsSMUW', 'user', '2025-08-22 22:24:43', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('111', 'KT25010', 'TANRAJUNG HERMAN SIARA', NULL, NULL, '$2y$10$fxc5aC5U9cDWipmiZKjS1..Izx/I2ySIcGL3Suky/xeXGrqf9E/f2', 'user', '2025-08-22 22:24:43', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('112', 'KT16043', 'TEGUH TRIYONO', NULL, NULL, '$2y$10$82B4F.2HI1fHPcXmytPTSOqFyz0WWqfJgL3eI2YHC5C8nlhsuMhya', 'user', '2025-08-22 22:24:43', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('113', 'KT23005', 'TINO ARIF MUNANDAR', NULL, NULL, '$2y$10$QYEfx.e4PKRo8/33882pEujxp6J0P6bfAFfyXCxZrybNl7PRbvzZu', 'user', '2025-08-22 22:24:43', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('114', 'KT21002', 'TUTUS BANGUN ARDIANTO', NULL, NULL, '$2y$10$Uom42gEWEEYkj40UJ9z55OKFInDXneRXZ5CszEGorYkMIPcBXz8je', 'user', '2025-08-22 22:24:43', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('115', 'KT25007', 'VERLI DESTRIAWAN', NULL, NULL, '$2y$10$4EyDWO7iz2lZmBlTnAe4ieuQRXgt4eIzTAsNf0JfdG5LyCi74WjOm', 'user', '2025-08-22 22:24:43', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('116', 'KT25009', 'WAHYU NUGRAHA', NULL, NULL, '$2y$10$p7e8Oed1C/znuvWsxdhlrOrhFEIOjQnzmw9HwTkbAItGS60R74bPa', 'user', '2025-08-22 22:24:43', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('117', 'KE17130', 'WAHYU PRIHATIN', NULL, NULL, '$2y$10$0vZmltY/aJhqSP.s0IJ3.u8LSCpu5Q5sWUXtp4Xr/KumJbh2FVQAK', 'user', '2025-08-22 22:24:43', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('118', 'KT22001', 'WAKHID NURYAHYA', NULL, NULL, '$2y$10$CakgMilMD0sE4QrGaoimFe6vx9MACB4NwaGpvGKH39DDzNmIMH/RO', 'user', '2025-08-22 22:24:44', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('119', 'KT17130', 'YULI HENDARTO', NULL, NULL, '$2y$10$5hBtUgVroUuKuZ3LRgV36Ou6/.knPwXjdGGbO/alP00pYJu4HBOCK', 'user', '2025-08-22 22:24:44', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('120', 'KT17084', 'YULIANTO', NULL, NULL, '$2y$10$EvuyW4l8ZsVXc8PdN27loe/DJNbS/LSfCdcH1jihwdTRIs/SuDj5K', 'user', '2025-08-22 22:24:44', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('121', 'KT17129', 'YULIANTO', NULL, NULL, '$2y$10$RzZCTVtVP6qb6zheIMHkL.fxnzoIL0u402oJ265Zqfn68/AZHgmaG', 'user', '2025-08-22 22:24:44', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('122', 'KL25052', 'ZHULFIAN SYAHBRIAN', NULL, NULL, '$2y$10$7Ik.AQHBH7jRALBJOOm1juvDq6dDnrvtSgUFHaHtxnDWSBy1RRncG', 'user', '2025-08-22 22:24:44', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('123', 'admin fabrikasi', 'admin fabrikasi', NULL, NULL, '$2y$10$tKPu1pOo1LzdCVdNlqvviuG3oOCzHFe.8alJ0ydvlE9zJQn1J3auW', 'admin', '2025-08-23 09:30:03', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('124', 'KB24012', 'Dinda', NULL, NULL, '$2y$10$7frPTB5.nVzWVvT1K8XeeeQAS0/Tp7Xs2d05wdzsCedrtPVf.s1Ba', 'user', '2025-08-23 09:31:14', 'non-aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('125', 'KB12113', 'Hanip', NULL, NULL, '$2y$10$ZjT1Tw/T0Xq2mwJlSY5uK.uLYdJuIs03tSZtMyJUmL3g7kwrr1pu2', 'user', '2025-08-23 09:34:08', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('126', 'KB24073', 'Fansa Lingga', NULL, NULL, '$2y$10$.rigRri1StRmjuodAUh2Be96l.osbkt22pgHsfrJQw4oegh42xbBy', 'user', '2025-08-24 15:05:45', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('128', 'KB19016', 'RIKHONO', NULL, NULL, '$2y$10$c9KacMA3VOpX9pZ2.MmMmubG6WqpUhRltgfBA5Vb0pCWtw9EDI11i', 'admin', '2025-08-25 13:02:07', 'non-aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('129', 'user ', 'user', NULL, NULL, '$2y$10$gn4R98oYscBvotWdwAf96uclKvkEq4YOcFuZ9r1Sv8VVi97uAYUUG', 'user', '2025-08-25 13:55:25', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('130', 'kKT14021', 'Doni Prasetyo', NULL, NULL, '$2y$10$.D2vi3cECRaL7iw.xgjtz.ycGfAWjkrarYJZDZSQKX.gMO8ovemIu', 'user', '2025-08-25 13:59:42', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('131', 'Kkb23055', 'Yulan Sadewo p', NULL, NULL, '$2y$10$K0XQzv2ihlE6KMQDufhw9eDzCQJgxiVapgTqsVG/XFKek1MkUkkpW', 'admin', '2025-08-25 18:05:38', 'non-aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('132', 'KKA07048', 'MUHAMMAD ASFIANNOOR', NULL, NULL, '$2y$10$yXiW9sbF3PxlYqUFL1QtTe0TEIz8kEg/nAqheUWCOWdMAS3ftoGd2', 'admin', '2025-08-25 19:28:36', 'non-aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('136', 'KKT16018', 'ARIF SETIYAWAN', NULL, NULL, '$2y$10$3BltZMdfJ1GxA1o5wotbtuExDfJLPCDltPFgjbOStGdm2jnz80XQ.', 'user', '2025-08-26 09:09:50', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('137', 'KT25026', 'Andika Setyo Yulianto', NULL, NULL, '$2y$10$r99vNc.AJwSPjPcGlgCexe/isGPgJDM9tpIFJ6NGeYkjgwLm/ZGdu', 'user', '2025-08-26 13:27:49', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('138', '221226004', 'Mika', NULL, NULL, '$2y$10$pApRX2buS5Pygx/Zh.nZsOQ.M55yJ4ZeUhVxmDy72vJPzJk2vpci2', 'user', '2025-08-26 14:00:46', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('140', 'KKT23080', 'Mus Mulyadi', NULL, NULL, '$2y$10$WyAHwNzu4b2GG6dpGDVClugVdcevzV7KM4YbjGMs13pZPFAcLNAsK', 'user', '2025-08-27 08:24:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('141', 'kKT25001', 'ARIA YOGA PRATAMA', NULL, NULL, '$2y$10$WPcZy6/vnCiQEzc1bAUBtOYegXxgGZAfhzkOzPMa2jep572XYI3qG', 'user', '2025-08-27 09:37:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('142', 'KKT17121', 'BOGI CAHYANTO', NULL, NULL, '$2y$10$re22oKs0503SU.9y6LQ.L.mx1Ax9RPv5YDWq6U.siP3nga5ebhiL6', 'user', '2025-08-27 12:40:43', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('143', 'RM25007', 'RAFI ADE PRATAMA', NULL, NULL, '$2y$10$asowo8g6Ywawo1e3VmHbr.u9/HnSlz6H5nLup8RjAew7qwjBMy7nm', 'user', '2025-08-28 01:12:08', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('144', 'Kkt23079', 'fiqri malakiano', NULL, NULL, '$2y$10$e5isDbn.5E6M.2Pc5sP.GOoq3EF1xY1IJ6ZWKsnB5sayOOOYzgmn.', 'user', '2025-08-28 08:44:37', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('147', 'KT23085', 'THOLE ILHAM', NULL, NULL, '$2y$10$f1Zl6wknSqwZKmmpsTIC.O6shXlAtL7NoU0HIDMq9bjLB6RAGj.e6', 'user', '2025-08-29 09:02:07', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('148', 'KKT17143', 'MUHAMAD RAFLI AL AWWAB', NULL, NULL, '$2y$10$qRJSmFEwLI.pRuz15hSAyub8WElpJNjScU7wx70irWL1ECM8CdJ0a', 'user', '2025-08-30 09:01:46', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('149', 'KKT17168', 'Joko prasetiyo', NULL, NULL, '$2y$10$wvFxngDsJsPilUkerQI/3.iV/WdPld/Ap/hCn6douu6X5cUKcwDHq', 'user', '2025-09-01 11:00:07', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('150', 'KB24224', 'RIO TOTY', NULL, NULL, '$2y$10$G4BYIXfHu0/bxIoapuQSl.YFOtLK2WEXGB2bn5AKqS435.1gOTtbi', 'user', '2025-09-02 09:55:52', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('151', 'KT14021', 'Doni Prasetyo', NULL, NULL, '$2y$10$l01MiNUZaPdYpSzQ4sn9..oFM1T3zJYY3EzdCXJ7qeh9wEkv5cgx6', 'user', '2025-09-03 13:02:09', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('152', 'KKB18027', 'PURNOMO', NULL, NULL, '$2y$10$A7ZVRaoab0wqmC1/d/MF8OfSzwaXSUpWs3SxGVSQrs.8JpxO9fRFK', 'user', '2025-09-03 13:06:07', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('153', 'KB25024', 'Mahmud Chaidar Ali', NULL, NULL, '$2y$10$TqkWq60JoSEI6N9nZm4K0uxaHeEJsBkZIC/buO2sEFaq6OprDkdHO', 'user', '2025-09-04 13:18:49', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('154', 'KB18029', 'AAN WAHYU P', NULL, NULL, '$2y$10$p4ZWV/hHUGtJr.C6ijX14eJGeZcA3GJvgrr32/ujvSQQX/5sbkCA6', 'user', '2025-09-08 12:44:11', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('155', 'KKB18029', 'AAN WAHYU P', NULL, NULL, '$2y$10$812nFOAZCMt2PZYEqWspT.aQRvG21P3.V6kf9ghIyr.DTjjOXVcHK', 'admin', '2025-09-08 12:46:30', 'non-aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('156', 'KKB18028', 'ABU SUFYAN ROMADHON', NULL, NULL, '$2y$10$0tVR2Ks9.iFyCTj2JN9c6.HRToY44ah5SiHID8dWqIA59aY.RUL6O', 'user', '2025-09-09 08:28:03', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('158', 'KKT16048', 'SUSILO ANDI', NULL, NULL, '$2y$10$mx6uokkIZftxmw.SsWMvwub5BQQSw2Wqz8IrnnRpvLy5.p2plm8sa', 'user', '2025-09-11 23:22:15', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('159', 'so23009', 'FAIZAL ANAS', NULL, NULL, '$2y$10$5D4OHa1NM36ZCNNmvFbdDu9D8bK9M1bxURNkG5J3zM8e/qzOP/tCy', 'user', '2025-09-12 19:40:31', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('160', 'kkb18084', 'Fawzi Adi', NULL, NULL, '$2y$10$8i1Rgg3/uLSGD7b6tcsXTeL/AfPADfsuvLNA7m3DUen4dVrsFcZRm', 'admin', '2025-09-14 19:08:58', 'non-aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('161', 'KKT6028', 'KT16028', NULL, NULL, '$2y$10$8PNIWS3dnYAUcRTSDNnQDeA09O3TUagcAVVisqIIcvfFoERzoPHyC', 'user', '2025-09-15 13:45:13', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('162', 'KKK16063', 'M. ZULKARNAIN', NULL, NULL, '$2y$10$rnYTT09m0LQfD6sQW62UUutBX4eejqwCTYcpBd84KILLYoUvOJW4i', 'user', '2025-09-15 16:35:42', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('163', 'KT23079', 'Milko', NULL, NULL, '$2y$10$YV/syuwo4BhsaYz/.icP5O29XC3okfv.PDc2lNoT3zeuS63FJJ/am', 'user', '2025-09-21 14:43:44', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('164', 'kb11206', 'PRIYANTO', NULL, NULL, '$2y$10$u2SnY2tgvS.AwvAVxxHfw.od9xMfjsYPAVBW8qUA07ykISSlvVI0e', 'user', '2025-09-23 10:02:32', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('165', 'KKT16026', 'JOKO SAPTONO', NULL, NULL, '$2y$10$kid35MOG0hYDprbC.js70uslZGeweibxEXZ/fleUCKBS3eHVpSBYC', 'user', '2025-09-27 10:51:02', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('166', 'KT16026', 'JOKO SAPTONO', NULL, NULL, '$2y$10$JyMdfmCTj5Aj32PFcgrE.O7rHjvcX871thyZ/PLNdFRZkF3jtv6Nu', 'user', '2025-09-27 11:00:03', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('167', 'KKT16051', 'NUR HAMID', NULL, NULL, '$2y$10$Z99Q415aR8mDfCX5taHyGOq3e4fOhR3ufuwt.bhJw9gBdPWtmH90e', 'user', '2025-09-27 11:31:12', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('168', 'KT25001', 'Aria yoga pratama', NULL, NULL, '$2y$10$ZccrBF.UquMb/u4uIkIGq.nQBKN.AURZj.5zqgmaeNoH8/boSL3/6', 'user', '2025-10-10 09:37:33', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('169', 'KKT17155', 'MARTA', NULL, NULL, '$2y$10$SYA1WAeu/CO1opKZZWCthuJU27mnkpuDZG8by9z1HiZ35JQwCUHt2', 'user', '2025-10-11 23:47:10', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('170', 'KKT25003', 'Ariel septian ersandi', NULL, NULL, '$2y$10$oUHEqKZkwWPpcS6pyu4hcOKwvPDe1SbRbDVI.xHW.51m90xUPE6Dq', 'user', '2025-10-19 08:25:12', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('171', 'KKC10045', 'Gulang Eko cahyono', NULL, NULL, '$2y$10$U.24ZbFfaXwFPQHIzflLbOVcn3b0l3hM9eCWk8Ftf3ihNucoCvQly', 'user', '2025-10-22 15:05:32', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('172', 'RM25002', 'Alfan Alfawaid', NULL, NULL, '$2y$10$UJ3woE.Yd8HC0Y3yYPXoUOZNfchjJ3dzLkLbfXu6qvqgWNfAhuWoK', 'user', '2025-11-05 11:46:14', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('174', 'Kso18001', 'susanto', NULL, NULL, '$2y$10$4yU.hK2gxaI6BGu/iv7NZumn46Njjqtiq4cPFIX6fUCIBLGAsBvd.', 'admin', '2025-11-07 15:43:52', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('175', 'KKB25058', 'Bayu Rizky Batista', NULL, NULL, '$2y$10$1sm4tsYckPokrnXsDubvheHoGR5Rp6aVYWqUUmBGgDdsGF33GkKCS', 'user', '2025-11-09 07:59:16', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('176', 'kKB19016', 'RIKHONO', NULL, NULL, '$2y$10$xZEW9L1FbHxyOrmesYlAjOZjfwbLT16oWoa5NoQJkeCSlktx58q/G', 'user', '2025-11-14 13:07:14', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('177', 'KKT17131', 'Suwono', NULL, NULL, '$2y$10$/gn.zeYhFnj5FhkL9hFvS.zEpn/aNI3SYkp7PA30dEK0973BQrLMy', 'user', '2025-11-15 09:57:08', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('178', 'KKT23004', 'M faizul amin arraisi', NULL, NULL, '$2y$10$lD/xIxbOMloNeXjyEim61uMF0F.kFUCrktSCjQFJukqj1CXPkxZbO', 'user', '2025-11-19 19:25:26', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('179', 'KKT23078', 'DHONNY ADHYTYA PRADANA', NULL, NULL, '$2y$10$ddtII1Ub.4XMrHd6aWb1xeNrVw0lwrFU01TxWgn41tQju4IG0ys56', 'user', '2025-11-19 20:48:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('180', 'KKT22002', 'AHMAD APRIYADI', NULL, NULL, '$2y$10$Ye3cvD0RDni9ixpOTnMTOOxlfekv4kn0EXXxBeH68JCvI/X71ShAu', 'user', '2025-11-22 13:03:59', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('181', 'KD10011', 'Hadisuwito', NULL, NULL, '$2y$10$F74tVWvPAFInbTqkgzjBdOx0OO.5NbN/g4FmgMTK7brn.tI/SpPb6', 'user', '2025-11-27 14:16:45', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('182', 'KKB17161', 'ANDI WIRATMOKO', NULL, NULL, '$2y$10$waHRVhaThNqeSmnFdPz.7OjZvdYDGFyyvD9PGHMGakpTWktMeZ.ya', 'user', '2025-12-05 08:45:26', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('184', 'KKT25005', 'RINGGA RIANDHA PRATAMA', NULL, NULL, '$2y$10$7FZ.cQs.WJcoTdLtvKeZqOTceNwhE3/gktfdpMMmncL9O6Zj0gcy6', 'user', '2025-12-20 23:37:51', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('185', 'KT25021', 'Faizal Ramadhan', NULL, NULL, '$2y$10$vZObU702LwXX9v2f4ZWw9.3bfyx2zX1Xi6GkrixiZdva6NsRa3EAe', 'user', '2026-01-18 13:09:53', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('186', 'KB25079', 'Sutrisno', NULL, NULL, '$2y$10$0pYYDPHJYU0NGePHjFUKnehiiDZveXTHYPdMXoxdrcVWsTf4P3Cyy', 'user', '2026-01-25 11:17:34', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('187', 'KB24002', 'Sultan Najmi Akbar', NULL, NULL, '$2y$10$QtE6Sf3V7G5hi5E6K2JgMOGiggtatAp3.vm.sG9JF2e0vdo1oPiOe', 'user', '2026-01-26 09:31:47', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('188', 'KKL25044', 'HAFIZ FAHRUDDIN', NULL, NULL, '$2y$10$2xJ80mAkh2s98hzw2qPfWeaaVZlu933munh1ccu5yJP0yUvljC.FG', 'user', '2026-01-31 11:18:07', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('189', 'KPPS-5024', 'MUHAMAD FAWWAZ', NULL, NULL, '$2y$10$9mUiswqC8CGqk58QpGofzO7ff2uc5cdhzF8dkjEsUY0v2Yb97cVxG', 'user', '2026-02-06 18:13:31', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('190', 'KB18075', 'NASRUL ARIFIANTO', NULL, NULL, '$2y$10$6Nro9gJmCBGFwNLjuwcKFufBdtIW1Sx8Bm1p2g4AvGzdKEiT.4G0y', 'user', '2026-02-09 14:35:07', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('191', 'KKB26010', 'Naufal Khalis', NULL, NULL, '$2y$10$lb96MXNypEs//DCdXNE0puoQoWiI4YCD33.Bay.dAkHjV4KwmhsvS', 'user', '2026-02-14 14:56:01', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('192', 'KB26011', 'Zahra Nur Zalia', NULL, NULL, '$2y$10$eOl4pXR4aVbUD.Kp9GoLIOdLt1rGcPa3/OVqcFzzRcSUCHZpzOZNO', 'user', '2026-02-14 14:59:48', 'non-aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('193', 'KT17163', 'ABDUR ROHMAN YAHYA', NULL, NULL, '$2y$10$azcxK4aCaTMWHHBPBWXEoOEr/9ljqbmDFMPhlYFtM8apwRhOGNGm2', 'user', '2026-02-19 13:48:19', 'non-aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('198', 'KB18084', 'Fawzi Adi', NULL, NULL, '$2y$10$tiB.VM4wfR1BagAvfp9KHuxRQz8dPTrvGht3Lf5mNt1kZrI4na3ay', 'user', '2026-02-21 08:54:51', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('199', 'Kb24301', 'Nasiron', NULL, NULL, '$2y$10$skgCA0z..Xqup.9BRPLZu.SzherpsEYTsiJPU017ECusU77e04x/S', 'user', '2026-03-01 13:02:41', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('200', 'KKE19043', 'FAJAR ELVAN RENALDY', NULL, NULL, '$2y$10$nZKpKHWh4A8wYkXbdVubTegE.VAj7baTpD78drbdr1KSaTKAFruCS', 'user', '2026-03-12 06:27:00', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('201', 'KKE19044', 'FAJAR ELVAN RENALDY', NULL, NULL, '$2y$10$WImQH2sJSxl4eND9jFW0zeDMKL5kKEdeSOY25tHxRGFHxAlC23yAm', 'user', '2026-03-14 07:42:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('202', 'KT25019', 'Anggara', NULL, NULL, '$2y$10$U8qpGdOb0JBYuT7bQLVJQ.4vjwz/UzqB5JuMLG5qVGlJU1pqW1P0y', 'user', '2026-03-27 20:41:21', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('203', 'kkb24012', 'DINDA AYU A', NULL, NULL, '$2y$10$D1UxrbHVfzXqhGHyvIsXaOE8Mn8dnoqP3A0EsBHZ/BNv7LpI5fncm', 'user', '2026-04-03 06:52:43', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('204', 'Nasiron', 'Nasiron', NULL, NULL, '$2y$10$XWs4zfdrkkXByQTWCFxiteKDpFTJ9iZYBvdw6m.fHNjP5kmsJf7dW', 'user', '2026-04-22 02:08:43', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('205', 'Kkb24314', 'Mohammad Ibnu Jafarudin', NULL, NULL, '$2y$10$e.4qbF3pMdnDyu/yZBdkwOhIAgcyeR/BM7T.I1tEt2Fh6HVgOxNvy', 'user', '2026-05-06 02:19:56', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('206', 'KKT21001', 'HARIS SETIAWAN', NULL, NULL, '$2y$10$7/EbBT7uqEdz3HXdMyVn2.meNn5f.NJaoebgCsCG7dx6DFMFWJj9G', 'user', '2026-05-07 13:44:01', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('207', 'KKT25015', 'Ayub dwi pratama', NULL, NULL, '$2y$10$wcIr3FzMc/YgCE2NA7a3Retopmlkivw6wig8HFkjYJiR0PJacHNmm', 'user', '2026-05-07 13:48:12', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('208', 'IM-5023', 'Gusti Muhammad Fikriyannoor', NULL, NULL, '$2y$10$oLiu/fmuzhDofYSe4wPwKuggDBAGM12hrP4wVCGQzVuwuTpPRXhCq', 'user', '2026-05-12 13:29:19', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('209', 'KKB18075', 'Nasrul Arifianto', NULL, NULL, '$2y$10$yrE/6iMzQdotpM5FOgjUVuI9a.IBgxFXiVxFExe9IxURdEm6vncIy', 'user', '2026-05-14 09:12:51', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('210', 'KL25162', 'Andi Muh aiman', NULL, NULL, '$2y$10$80M9pgNrmeZ4zmQLy.tHxeUGjJBibPN7uVUblRKEviw8OZYsnSZWm', 'user', '2026-05-15 09:41:29', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('211', 'IM-5030', 'MUHAMMAD SUPRIHATIN', NULL, NULL, '$2y$10$g9.aVvRRTcEAfLoGaGAkVO8lPR5FW420H.C1R20QWSnbQNbXyz/zO', 'user', '2026-05-16 08:38:56', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('212', '8130320', 'SEPTO', NULL, NULL, '$2y$10$nyzNqOBF4WDWzI4OcXA/WOiXV2FTW7SAGQBF1EjY7Y.Dxagh/gvre', 'user', '2026-05-16 09:27:19', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('213', 'KKT17163', 'ABDUR ROHMAN YAHYA', NULL, NULL, '$2y$10$vJIlKRMxncpFcB3iBphGf.ND7zguQMI3Osi1WUG5Ggz22qgnjuGxO', 'user', '2026-06-10 08:09:37', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('214', 'KKD10011', 'HADI SUWITO', NULL, NULL, '$2y$10$nkujPYzTk0K6oSnI9FD/EOKsK19qRbox5KX/shlEEKSUvznHTXup.', 'admin', '2026-06-11 09:09:10', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('215', 'kkb08051', 'EKO LISTIANTO', NULL, NULL, '$2y$10$8YmTmAR7e8w6rI2djv6JK.hrS8I.NBwp.m2Fdwyc8bOfsxl8gFpVO', 'user', '2026-06-25 14:29:12', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('216', 'kKB04001', 'Naruto', NULL, NULL, '$2y$10$eSc6Z.thdIM0PlljGGlV7OevPTmrWU7GIzFLInfx/9jzWlUh7Rle.', 'user', '2026-06-25 14:49:42', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('217', 'tes', 'tes', NULL, NULL, '$2y$10$9.fiut364x8BDPHhSWZUweEB01SkVzdmEsJiwVOejWGR0UVXs9mRq', 'user', '2026-07-07 09:44:18', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('218', 'RA22034', 'MAYANG RIZKY RIAN WINNEY', NULL, NULL, '$2y$10$3.AemTkXQwnHauiB8W2vduSY70yPP/eXFE1Ds55/sW5Eo36lyQkWS', 'user', '2026-07-14 11:47:47', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('219', 'KB26010', 'Naufal Khalis', NULL, NULL, '$2y$10$5eVWZw40OqPSGvOo7iNfU.jstBOYqIz5CiXL9s45.g2Iqr05WKWcy', 'user', '2026-07-17 08:19:39', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('220', 'KB23151', 'Muhammad Ryan Reinaldi', NULL, NULL, '$2y$10$6tyZUkKUfZ1sHTNiZRyQZ.TNnXh8bvcRveMAmDEFI7Q8XuvVGNBj2', 'user', '2026-07-17 14:43:54', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('221', 'KKB18062', 'ADITYA ARGANATA .P', NULL, NULL, '$2y$10$AvgqS2vzK7pEck5j0y3eJONW4I54WuUCkNfeWPCTkJoLOuAwGvsYq', 'user', '2026-08-01 09:21:42', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('222', 'KB24302', 'Nasiron', NULL, NULL, '$2y$10$Q/7oMIvw9TWA/iHFkcPFbOXKO3MFk/hmJhPGT0HeenYHE7XWUQF3u', 'user', '2026-08-03 10:18:47', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('223', 'KKL25162', 'Andi Muh aiman', NULL, NULL, '$2y$10$fY7SXclytVPczUfXbMip4uf7cusm9ATPEdSp/CdFoUtN5dYCvT1Sy', 'user', '2026-08-05 10:40:28', 'aktif');
INSERT INTO `users` (`id`, `knrp`, `nama`, `email`, `phone`, `password_hash`, `role`, `created_at`, `status`) VALUES ('224', 'KKT17166', 'Rido riyanto', NULL, NULL, '$2y$10$JE.LKsR9t.XAejC//x07N.PRr46BFwS6LxBB.Ivxena324dsRwXeO', 'user', '2026-08-14 14:03:14', 'aktif');

-- --------------------------------------------------------
-- Struktur tabel untuk `welders`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `welders`;
CREATE TABLE `welders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `nama` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `foto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data untuk tabel `welders`
INSERT INTO `welders` (`id`, `user_id`, `nama`, `is_active`, `foto`, `created_at`, `updated_at`) VALUES ('15', NULL, 'SURAHMAN_RM25003_ERM', '1', 'assets/img/welders/1789689054_20230712_060134.jpg', '2025-08-23 09:47:49', '2026-09-18 06:50:54');

SET FOREIGN_KEY_CHECKS=1;
COMMIT;
