-- ============================================================
-- Migrasi Batch 8 — Dokumentasi Aplikasi & SOP
-- Database: lju_helpdesk
--
-- Jalankan pada instalasi yang SUDAH ADA:
--   mysql -u lju_helpdesk -p lju_helpdesk < database/migration_batch8.sql
--
-- Catatan:
--  * Modul Monitoring MikroTik (Batch 7) dihapus. Tabel mikrotik_* boleh
--    dibiarkan (tidak dipakai) atau dihapus manual dengan blok di bagian akhir.
--  * Aman dijalankan berulang (IF NOT EXISTS / ON DUPLICATE KEY).
-- ============================================================

-- ------------------------------------------------------------
-- Dokumen (buku panduan)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS documents (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug           VARCHAR(160) NOT NULL,
  title          VARCHAR(200) NOT NULL,
  subtitle       VARCHAR(255) DEFAULT NULL,
  summary        TEXT         DEFAULT NULL,
  version        VARCHAR(40)  DEFAULT NULL,
  category       VARCHAR(80)  DEFAULT 'aplikasi',
  badge          VARCHAR(60)  DEFAULT NULL,
  audience       VARCHAR(120) DEFAULT NULL,
  owner          VARCHAR(120) DEFAULT NULL,
  cover_image    VARCHAR(255) DEFAULT NULL,
  meta_json      TEXT         DEFAULT NULL,
  is_published   TINYINT(1)   NOT NULL DEFAULT 1,
  sort_order     INT          NOT NULL DEFAULT 0,
  views          INT UNSIGNED NOT NULL DEFAULT 0,
  created_by     INT          DEFAULT NULL,
  created_by_name VARCHAR(120) DEFAULT NULL,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_documents_slug (slug),
  KEY idx_documents_published (is_published, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Bab / bagian dokumen
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS document_sections (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id  INT UNSIGNED NOT NULL,
  anchor       VARCHAR(160) NOT NULL,
  number_label VARCHAR(20)  DEFAULT NULL,
  title        VARCHAR(255) NOT NULL,
  level        TINYINT      NOT NULL DEFAULT 2,
  body_html    MEDIUMTEXT   DEFAULT NULL,
  sort_order   INT          NOT NULL DEFAULT 0,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sections_doc (document_id, sort_order),
  UNIQUE KEY uq_sections_anchor (document_id, anchor),
  CONSTRAINT fk_sections_doc FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Gambar pendukung & file PDF
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS document_files (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id  INT UNSIGNED NOT NULL,
  kind         ENUM('image','pdf') NOT NULL DEFAULT 'image',
  file_name    VARCHAR(255) NOT NULL,
  file_path    VARCHAR(255) NOT NULL,
  mime_type    VARCHAR(100) DEFAULT NULL,
  file_size    INT UNSIGNED DEFAULT NULL,
  caption      VARCHAR(255) DEFAULT NULL,
  download_count INT UNSIGNED NOT NULL DEFAULT 0,
  sort_order   INT          NOT NULL DEFAULT 0,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_files_doc (document_id, kind),
  UNIQUE KEY uq_files_path (document_id, file_path),
  CONSTRAINT fk_files_doc FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Riwayat impor XML
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS document_imports (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id   INT UNSIGNED DEFAULT NULL,
  source_name   VARCHAR(255) NOT NULL,
  mode          ENUM('new','replace') NOT NULL DEFAULT 'new',
  sections_count INT NOT NULL DEFAULT 0,
  images_count  INT NOT NULL DEFAULT 0,
  pdf_count     INT NOT NULL DEFAULT 0,
  status        ENUM('success','failed') NOT NULL DEFAULT 'success',
  message       TEXT DEFAULT NULL,
  imported_by   INT DEFAULT NULL,
  imported_by_name VARCHAR(120) DEFAULT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_imports_doc (document_id),
  CONSTRAINT fk_imports_doc FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Statistik pembacaan
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS document_views (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id INT UNSIGNED NOT NULL,
  user_id     INT DEFAULT NULL,
  view_date   DATE NOT NULL,
  views       INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_views_doc_date (document_id, view_date),
  CONSTRAINT fk_views_doc FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Pengaturan portal dokumentasi
-- ------------------------------------------------------------
INSERT INTO system_settings (setting_key, setting_value) VALUES
('docs_portal_title', 'Manual Aplikasi & SOP Digital'),
('docs_portal_subtitle', 'Kumpulan panduan resmi penggunaan sistem dan aplikasi operasional PT Lampung Jasa Utama.'),
('docs_download_allowed', '1')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- Bersihkan sisa pengaturan modul MikroTik yang tidak dipakai lagi
DELETE FROM system_settings WHERE setting_key IN ('mikrotik_poll_seconds', 'mikrotik_history_days');

-- ------------------------------------------------------------
-- OPSIONAL: hapus tabel MikroTik lama (tidak dipakai aplikasi).
-- Hapus tanda komentar bila Anda yakin tidak membutuhkannya.
-- ------------------------------------------------------------
-- DROP TABLE IF EXISTS mikrotik_traffic_history;
-- DROP TABLE IF EXISTS mikrotik_interfaces;
-- DROP TABLE IF EXISTS mikrotik_settings;
