-- ============================================================
-- Migrasi Batch 9 — Modul SOP (Kelola SOP + SOP untuk pengguna)
-- Jalankan pada instalasi yang sudah memakai Batch 8:
--   mysql -u lju_helpdesk -p lju_helpdesk < database/migration_batch9.sql
--
-- Catatan:
--  * Menambah kolom SOP pada tabel documents (doc_type, sop_number, sop_status,
--    effective_date, review_date, is_mandatory).
--  * Membuat tabel document_acknowledgements (tanda "sudah dibaca & dipahami").
--  * MySQL 5.7/8.0 tidak mendukung "ADD COLUMN IF NOT EXISTS", jadi tiap
--    penambahan kolom dibungkus stored procedure sementara yang hanya
--    menjalankan ALTER bila kolomnya belum ada. Aman dijalankan berulang.
--  * Instalasi baru cukup import database/schema.sql (sudah memuat semua).
-- ============================================================

USE lju_helpdesk;

DROP PROCEDURE IF EXISTS lju_add_column;

DELIMITER $$
CREATE PROCEDURE lju_add_column(
    IN p_table VARCHAR(64),
    IN p_column VARCHAR(64),
    IN p_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
          AND COLUMN_NAME = p_column
    ) THEN
        SET @lju_sql = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_definition);
        PREPARE lju_stmt FROM @lju_sql;
        EXECUTE lju_stmt;
        DEALLOCATE PREPARE lju_stmt;
    END IF;
END$$
DELIMITER ;

-- ------------------------------------------------------------
-- 1) Kolom SOP pada tabel documents
-- ------------------------------------------------------------
CALL lju_add_column('documents', 'doc_type',
    "VARCHAR(20) NOT NULL DEFAULT 'panduan' COMMENT 'panduan|sop' AFTER cover_image");
CALL lju_add_column('documents', 'sop_number',
    "VARCHAR(80) DEFAULT NULL COMMENT 'Nomor SOP resmi' AFTER doc_type");
CALL lju_add_column('documents', 'sop_status',
    "VARCHAR(20) NOT NULL DEFAULT 'berlaku' COMMENT 'draf|berlaku|direvisi|dicabut' AFTER sop_number");
CALL lju_add_column('documents', 'effective_date',
    "DATE DEFAULT NULL COMMENT 'Tanggal mulai berlaku' AFTER sop_status");
CALL lju_add_column('documents', 'review_date',
    "DATE DEFAULT NULL COMMENT 'Jadwal tinjau ulang' AFTER effective_date");
CALL lju_add_column('documents', 'is_mandatory',
    "TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Wajib dibaca seluruh pengguna' AFTER review_date");

DROP PROCEDURE IF EXISTS lju_add_column;

-- Indeks untuk filter SOP (diabaikan bila sudah ada)
SET @lju_idx = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'documents'
      AND INDEX_NAME = 'idx_documents_type'
);
SET @lju_sql = IF(@lju_idx = 0,
    'ALTER TABLE documents ADD KEY idx_documents_type (doc_type, is_published, sort_order)',
    'SELECT 1');
PREPARE lju_stmt FROM @lju_sql;
EXECUTE lju_stmt;
DEALLOCATE PREPARE lju_stmt;

-- ------------------------------------------------------------
-- 2) Tanda "sudah dibaca & dipahami" (acknowledgement)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS document_acknowledgements (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id INT UNSIGNED NOT NULL,
  user_id     INT          NOT NULL,
  user_name   VARCHAR(120) DEFAULT NULL,
  acked_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ack_doc_user (document_id, user_id),
  KEY idx_ack_user (user_id),
  CONSTRAINT fk_ack_doc FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- 3) Pengaturan tambahan portal SOP
-- ------------------------------------------------------------
INSERT INTO system_settings (setting_key, setting_value) VALUES
('docs_sop_enabled', '1'),
('docs_sop_ack_required', '1')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- ------------------------------------------------------------
-- 4) Tandai dokumen yang memang SOP (slug contoh dari Batch 8)
-- ------------------------------------------------------------
UPDATE documents
SET doc_type = 'sop',
    sop_number = COALESCE(sop_number, 'SOP/IT/001'),
    is_mandatory = 1,
    effective_date = COALESCE(effective_date, '2025-01-02'),
    review_date = COALESCE(review_date, '2026-01-02')
WHERE slug = 'sop-keamanan-digital';
