-- ============================================================
-- Migrasi Batch 10 — FAQ per Aplikasi (kategori hierarkis)
--
--   mysql -u lju_helpdesk -p lju_helpdesk < database/migration_batch10.sql
--
-- Isi:
--  1. Tabel `faq_categories` (kategori induk + sub-kategori per aplikasi)
--  2. Kolom baru pada `faq_articles`: faq_category_id, question, source_key, sort_order
--  3. Tautan otomatis artikel lama (category_id → faq_category_id bila cocok)
--  4. Struktur kategori FAQ default:
--        Aplikasi Perusahaan
--          ├── Portal LJU
--          ├── Naskah Dinas (DMS)
--          ├── Pengarsipan (Arsip)
--          ├── Webmail Korporat
--          ├── Task Management (PM)
--          ├── Pengadaan
--          ├── SDM / HRD (HRIS)
--          ├── Assessment
--          ├── Helpdesk
--          └── Whistleblower
--        Internet & Jaringan
--        Perangkat & Printer
--        Email & Akun
--        Troubleshooting Umum
--
-- Aman dijalankan berulang (kolom hanya ditambah bila belum ada,
-- kategori memakai ON DUPLICATE KEY berdasarkan slug).
-- Instalasi baru cukup import database/schema.sql (sudah memuat semua).
-- ============================================================

USE lju_helpdesk;

-- ------------------------------------------------------------
-- 1) Tabel kategori FAQ hierarkis
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS faq_categories (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  parent_id   INT UNSIGNED DEFAULT NULL COMMENT 'NULL = kategori induk',
  name        VARCHAR(120) NOT NULL,
  slug        VARCHAR(120) NOT NULL,
  icon        VARCHAR(16)  DEFAULT NULL,
  description VARCHAR(255) DEFAULT NULL,
  app_url     VARCHAR(255) DEFAULT NULL COMMENT 'Alamat aplikasi (mis. dms.lju.co.id)',
  source_key  VARCHAR(80)  DEFAULT NULL COMMENT 'Kunci asal impor (idempoten)',
  sort_order  INT          NOT NULL DEFAULT 0,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_faqcat_slug (slug),
  KEY idx_faqcat_parent (parent_id, sort_order),
  CONSTRAINT fk_faqcat_parent FOREIGN KEY (parent_id) REFERENCES faq_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- 2) Kolom baru pada faq_articles (idempoten via stored procedure)
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS lju_add_faq_column;

DELIMITER $$
CREATE PROCEDURE lju_add_faq_column(
    IN p_column VARCHAR(64),
    IN p_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'faq_articles'
          AND COLUMN_NAME = p_column
    ) THEN
        SET @lju_sql = CONCAT('ALTER TABLE faq_articles ADD COLUMN `', p_column, '` ', p_definition);
        PREPARE lju_stmt FROM @lju_sql;
        EXECUTE lju_stmt;
        DEALLOCATE PREPARE lju_stmt;
    END IF;
END$$
DELIMITER ;

CALL lju_add_faq_column('faq_category_id',
    "INT UNSIGNED DEFAULT NULL COMMENT 'Kategori FAQ hierarkis (Batch 10)' AFTER category_id");
CALL lju_add_faq_column('question',
    "VARCHAR(500) DEFAULT NULL COMMENT 'Pertanyaan asli (T:)' AFTER faq_category_id");
CALL lju_add_faq_column('source_key',
    "VARCHAR(120) DEFAULT NULL COMMENT 'Kunci unik impor (idempoten)' AFTER question");
CALL lju_add_faq_column('sort_order',
    "INT NOT NULL DEFAULT 0 AFTER source_key");

DROP PROCEDURE IF EXISTS lju_add_faq_column;

-- Indeks & unique key untuk impor idempoten
SET @lju_idx = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'faq_articles'
      AND INDEX_NAME = 'idx_faq_faqcat'
);
SET @lju_sql = IF(@lju_idx = 0,
    'ALTER TABLE faq_articles ADD KEY idx_faq_faqcat (faq_category_id, sort_order)',
    'SELECT 1');
PREPARE lju_stmt FROM @lju_sql;
EXECUTE lju_stmt;
DEALLOCATE PREPARE lju_stmt;

SET @lju_idx = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'faq_articles'
      AND INDEX_NAME = 'uq_faq_source'
);
SET @lju_sql = IF(@lju_idx = 0,
    'ALTER TABLE faq_articles ADD UNIQUE KEY uq_faq_source (source_key)',
    'SELECT 1');
PREPARE lju_stmt FROM @lju_sql;
EXECUTE lju_stmt;
DEALLOCATE PREPARE lju_stmt;

-- Foreign key ke faq_categories (dilewati bila sudah ada)
SET @lju_fk = (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'faq_articles'
      AND CONSTRAINT_NAME = 'fk_faq_faqcat'
);
SET @lju_sql = IF(@lju_fk = 0,
    'ALTER TABLE faq_articles ADD CONSTRAINT fk_faq_faqcat FOREIGN KEY (faq_category_id) REFERENCES faq_categories(id) ON DELETE SET NULL',
    'SELECT 1');
PREPARE lju_stmt FROM @lju_sql;
EXECUTE lju_stmt;
DEALLOCATE PREPARE lju_stmt;

-- ------------------------------------------------------------
-- 3) Kategori induk
-- ------------------------------------------------------------
INSERT INTO faq_categories (parent_id, name, slug, icon, description, source_key, sort_order) VALUES
(NULL, 'Aplikasi Perusahaan', 'aplikasi-perusahaan', '▦',
 'Panduan dan pertanyaan umum untuk seluruh aplikasi internal PT Lampung Jasa Utama.', 'root-aplikasi', 1),
(NULL, 'Internet & Jaringan', 'internet-jaringan', '◉',
 'Koneksi internet, WiFi, LAN, dan akses ke aplikasi.', 'root-jaringan', 2),
(NULL, 'Perangkat & Printer', 'perangkat-printer', '⎙',
 'Komputer, laptop, printer, scanner, dan perangkat kerja lainnya.', 'root-perangkat', 3),
(NULL, 'Email & Akun', 'email-akun', '✉',
 'Webmail, kata sandi, dan hak akses akun korporat.', 'root-email-akun', 4),
(NULL, 'Troubleshooting Umum', 'troubleshooting', '⚠',
 'Langkah awal mengatasi kendala yang sering terjadi.', 'root-troubleshooting', 5)
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description),
    icon = VALUES(icon), sort_order = VALUES(sort_order);

-- ------------------------------------------------------------
-- 4) Sub-kategori per aplikasi di bawah "Aplikasi Perusahaan"
-- ------------------------------------------------------------
SET @parent_app = (SELECT id FROM faq_categories WHERE slug = 'aplikasi-perusahaan' LIMIT 1);

INSERT INTO faq_categories (parent_id, name, slug, icon, description, app_url, source_key, sort_order) VALUES
(@parent_app, 'Portal LJU', 'portal-lju', '⌂',
 'Login SSO, App Selector, log aktivitas, dan logout.', 'lju.co.id/dashboard', 'app-portal', 1),
(@parent_app, 'Presensi Online', 'presensi-online', '◷',
 'Check-in/check-out, koreksi presensi, dan rekap kehadiran.', 'hris.lju.co.id', 'app-presensi', 2),
(@parent_app, 'Naskah Dinas (DMS)', 'naskah-dinas', '✉',
 'Surat masuk/keluar, surat tugas, nota dinas, disposisi, verifikasi.', 'dms.lju.co.id', 'app-dms', 3),
(@parent_app, 'Pengarsipan (Arsip)', 'pengarsipan', '▤',
 'Arsip digital & fisik, pencarian lanjutan, pengingat kedaluwarsa.', 'dms.lju.co.id/arsip', 'app-arsip', 4),
(@parent_app, 'Webmail Korporat', 'webmail', '✉',
 'Email perusahaan (Roundcube), kontak, dan kalender.', 'mail.lju.co.id', 'app-webmail', 5),
(@parent_app, 'Task Management (PM)', 'task-management', '▦',
 'Proyek, tugas, papan kanban, dan lampiran.', 'pm.lju.co.id', 'app-pm', 6),
(@parent_app, 'Pengadaan', 'pengadaan', '▣',
 'Aset, ATK, kendaraan, ruang rapat, dan laporan kerusakan.', 'pengadaan.lju.co.id', 'app-pengadaan', 7),
(@parent_app, 'SDM / HRD (HRIS)', 'sdm-hris', '◷',
 'Cuti, lembur, klaim biaya, dokumen karyawan, dan KPI.', 'hris.lju.co.id', 'app-hris', 8),
(@parent_app, 'Assessment', 'assessment', '▤',
 'Ujian/asesmen online, token, dan kesiapan perangkat.', 'assessment.lju.co.id', 'app-assessment', 9),
(@parent_app, 'Helpdesk', 'helpdesk', '❓',
 'Tiket bantuan IT, panduan, SOP, dan pengaduan jaringan.', 'helpdesk.lju.co.id', 'app-helpdesk', 10),
(@parent_app, 'Whistleblower', 'whistleblower', '⚑',
 'Kanal pelaporan dugaan pelanggaran (khusus Direksi).', NULL, 'app-whistleblower', 11)
ON DUPLICATE KEY UPDATE parent_id = VALUES(parent_id), name = VALUES(name),
    description = VALUES(description), app_url = VALUES(app_url),
    icon = VALUES(icon), sort_order = VALUES(sort_order);

-- ------------------------------------------------------------
-- 5) Tautkan artikel FAQ lama ke kategori FAQ yang sesuai
--    (berdasarkan nama kategori tiket; hanya bila belum tertaut)
-- ------------------------------------------------------------
UPDATE faq_articles f
JOIN categories c ON c.id = f.category_id
JOIN faq_categories fc ON fc.slug = CASE c.slug
    WHEN 'internet-jaringan'  THEN 'internet-jaringan'
    WHEN 'aplikasi-perusahaan' THEN 'aplikasi-perusahaan'
    WHEN 'email-perusahaan'   THEN 'email-akun'
    WHEN 'akun-akses'         THEN 'email-akun'
    WHEN 'printer-scanner'    THEN 'perangkat-printer'
    WHEN 'komputer-laptop'    THEN 'perangkat-printer'
    WHEN 'perangkat-keras'    THEN 'perangkat-printer'
    ELSE 'troubleshooting'
END
SET f.faq_category_id = fc.id,
    f.question = COALESCE(f.question, f.title)
WHERE f.faq_category_id IS NULL;

UPDATE faq_articles SET question = title WHERE question IS NULL OR question = '';
