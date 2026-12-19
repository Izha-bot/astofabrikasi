-- ============================================================
-- ASTO FABRIKASI - Migration v3: Pemisahan Gambar Request & Hasil Pengerjaan
-- Jalankan script ini pada database astofabr_fabrikasi_db yang sudah berjalan
-- ============================================================

ALTER TABLE `fabrication_request`
    ADD COLUMN IF NOT EXISTS `result_photo` VARCHAR(255) NULL AFTER `photo`;
