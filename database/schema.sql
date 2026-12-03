-- ============================================================
-- LJU IT Helpdesk & Ticketing System — Database Schema
-- Database: lju_helpdesk (tabel `users` berada di database terpisah)
-- ============================================================

CREATE DATABASE IF NOT EXISTS lju_helpdesk DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE lju_helpdesk;

-- ------------------------------------------------------------
-- Kategori pengaduan
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  slug        VARCHAR(100) NOT NULL,
  icon        VARCHAR(50)  DEFAULT NULL,
  description TEXT         DEFAULT NULL,
  is_network  TINYINT(1)   NOT NULL DEFAULT 0,
  sort_order  INT          NOT NULL DEFAULT 0,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Ruangan / lokasi (untuk riwayat gangguan jaringan per ruangan)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rooms (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(120) NOT NULL COMMENT 'Nama ruangan',
  building    VARCHAR(80)  DEFAULT NULL COMMENT 'Gedung',
  floor       VARCHAR(40)  DEFAULT NULL COMMENT 'Lantai',
  notes       VARCHAR(255) DEFAULT NULL,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rooms_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tiket utama
-- status: open | assigned | in_progress | waiting_user | resolved | closed
-- priority: low | medium | high | critical
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tickets (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_number       VARCHAR(30)  NOT NULL,
  user_id             INT          NOT NULL COMMENT 'FK logis ke users.id (database terpisah)',
  user_name           VARCHAR(100) DEFAULT NULL COMMENT 'Snapshot nama pelapor',
  user_email          VARCHAR(100) DEFAULT NULL,
  nama_bidang         VARCHAR(100) DEFAULT NULL COMMENT 'Snapshot users.division',
  nama_divisi         VARCHAR(100) DEFAULT NULL COMMENT 'Snapshot users.department',
  category_id         INT UNSIGNED DEFAULT NULL,
  title               VARCHAR(255) NOT NULL,
  description         TEXT         NOT NULL,
  priority            ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  status              ENUM('open','assigned','in_progress','waiting_user','resolved','closed') NOT NULL DEFAULT 'open',
  assigned_to         INT          DEFAULT NULL COMMENT 'FK logis ke users.id (petugas IT)',
  assigned_name       VARCHAR(100) DEFAULT NULL,
  is_network_complaint TINYINT(1)  NOT NULL DEFAULT 0,
  network_type        VARCHAR(100) DEFAULT NULL COMMENT 'internet_lambat|internet_putus|wifi|lan|tidak_stabil|akses_aplikasi|lainnya',
  location_room       VARCHAR(150) DEFAULT NULL COMMENT 'Lokasi/ruangan gangguan',
  affected_device     VARCHAR(255) DEFAULT NULL COMMENT 'Perangkat jaringan bermasalah',
  technician_result   TEXT         DEFAULT NULL COMMENT 'Hasil pemeriksaan teknisi',
  technician_action   TEXT         DEFAULT NULL COMMENT 'Tindakan perbaikan yang dilakukan',
  room_id             INT UNSIGNED DEFAULT NULL COMMENT 'FK ke rooms.id',
  checked_at          DATETIME     DEFAULT NULL COMMENT 'Waktu pemeriksaan teknisi',
  sla_due_at          DATETIME     DEFAULT NULL COMMENT 'Target penyelesaian',
  sla_response_due_at DATETIME     DEFAULT NULL COMMENT 'Target respons awal',
  sla_breached         TINYINT(1)  NOT NULL DEFAULT 0 COMMENT 'Sudah melewati SLA',
  sla_warned_at       DATETIME     DEFAULT NULL COMMENT 'Kapan peringatan mendekati SLA dikirim',
  escalated_at        DATETIME     DEFAULT NULL COMMENT 'Kapan eskalasi otomatis terakhir',
  escalate_level      TINYINT      NOT NULL DEFAULT 0 COMMENT 'Jumlah eskalasi otomatis',
  responded_at        DATETIME     DEFAULT NULL,
  resolved_at         DATETIME     DEFAULT NULL,
  closed_at           DATETIME     DEFAULT NULL,
  rating              TINYINT      DEFAULT NULL COMMENT '1-5',
  rating_comment      TEXT         DEFAULT NULL,
  created_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tickets_number (ticket_number),
  KEY idx_tickets_user (user_id),
  KEY idx_tickets_status (status),
  KEY idx_tickets_priority (priority),
  KEY idx_tickets_assigned (assigned_to),
  KEY idx_tickets_created (created_at),
  KEY idx_tickets_room (room_id),
  CONSTRAINT fk_tickets_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_tickets_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Komentar / percakapan tiket (is_internal = catatan internal petugas)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ticket_comments (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id   INT UNSIGNED NOT NULL,
  user_id     INT          NOT NULL,
  user_name   VARCHAR(100) DEFAULT NULL,
  comment     TEXT         NOT NULL,
  is_internal TINYINT(1)   NOT NULL DEFAULT 0,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_comments_ticket (ticket_id),
  CONSTRAINT fk_comments_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Lampiran tiket
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ticket_attachments (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id   INT UNSIGNED NOT NULL,
  user_id     INT          NOT NULL,
  file_name   VARCHAR(255) NOT NULL,
  file_path   VARCHAR(255) NOT NULL COMMENT 'Path relatif di uploads/tickets/',
  file_type   VARCHAR(100) DEFAULT NULL,
  file_size   INT UNSIGNED DEFAULT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_attachments_ticket (ticket_id),
  CONSTRAINT fk_attachments_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Riwayat aktivitas tiket
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ticket_history (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id   INT UNSIGNED NOT NULL,
  user_id     INT          DEFAULT NULL,
  user_name   VARCHAR(100) DEFAULT NULL,
  action      VARCHAR(100) NOT NULL COMMENT 'created|assigned|status_changed|priority_changed|comment|attachment|escalated|transferred|reopened|resolved|closed|rated',
  old_value   VARCHAR(255) DEFAULT NULL,
  new_value   VARCHAR(255) DEFAULT NULL,
  notes       TEXT         DEFAULT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_history_ticket (ticket_id),
  CONSTRAINT fk_history_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Pemeriksaan jaringan oleh teknisi (checklist hasil pengujian)
-- check_type: ping | speedtest | wifi_signal | lan_port | traceroute | lainnya
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS network_checks (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ticket_id   INT UNSIGNED NOT NULL,
  user_id     INT          DEFAULT NULL,
  user_name   VARCHAR(100) DEFAULT NULL,
  check_type  VARCHAR(50)  NOT NULL DEFAULT 'lainnya',
  result      VARCHAR(255) DEFAULT NULL COMMENT 'Ringkasan hasil pengujian',
  notes       TEXT         DEFAULT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_checks_ticket (ticket_id),
  CONSTRAINT fk_checks_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Notifikasi in-app
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT          NOT NULL,
  title       VARCHAR(255) NOT NULL,
  message     TEXT         DEFAULT NULL,
  link        VARCHAR(255) DEFAULT NULL,
  type        VARCHAR(50)  DEFAULT 'info',
  channel     VARCHAR(20)  NOT NULL DEFAULT 'app' COMMENT 'app|email|whatsapp',
  is_read     TINYINT(1)   NOT NULL DEFAULT 0,
  sent_at     DATETIME     DEFAULT NULL COMMENT 'Terisi bila kanal eksternal berhasil dikirim',
  send_status VARCHAR(20)  DEFAULT NULL COMMENT 'pending|sent|failed|skipped',
  send_error  VARCHAR(255) DEFAULT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notif_user (user_id, is_read),
  KEY idx_notif_channel (channel, send_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Log pengiriman notifikasi eksternal (email / WhatsApp)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notification_logs (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  channel     VARCHAR(20)  NOT NULL COMMENT 'email|whatsapp',
  recipient   VARCHAR(190) NOT NULL,
  subject     VARCHAR(255) DEFAULT NULL,
  body        TEXT         DEFAULT NULL,
  ticket_id   INT UNSIGNED DEFAULT NULL,
  status      VARCHAR(20)  NOT NULL DEFAULT 'pending' COMMENT 'pending|sent|failed',
  response    TEXT         DEFAULT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_nlog_channel (channel, status),
  KEY idx_nlog_ticket (ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- FAQ / Knowledge Base
-- ------------------------------------------------------------
-- Kategori FAQ (Batch 10) — hierarki 2 tingkat: kategori induk → sub-kategori per aplikasi.
-- Dipisahkan dari tabel `categories` (kategori tiket) agar form tiket tidak terpengaruh.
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

CREATE TABLE IF NOT EXISTS faq_articles (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id  INT UNSIGNED DEFAULT NULL,
  faq_category_id INT UNSIGNED DEFAULT NULL COMMENT 'Kategori FAQ hierarkis (Batch 10)',
  question     VARCHAR(500) DEFAULT NULL COMMENT 'Pertanyaan asli (T:)',
  source_key   VARCHAR(120) DEFAULT NULL COMMENT 'Kunci unik impor (idempoten)',
  sort_order   INT NOT NULL DEFAULT 0,
  title        VARCHAR(255) NOT NULL,
  content      TEXT         NOT NULL,
  keywords     VARCHAR(255) DEFAULT NULL,
  views        INT UNSIGNED NOT NULL DEFAULT 0,
  is_published TINYINT(1)   NOT NULL DEFAULT 1,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_faq_category (category_id),
  KEY idx_faq_faqcat (faq_category_id, sort_order),
  UNIQUE KEY uq_faq_source (source_key),
  CONSTRAINT fk_faq_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_faq_faqcat FOREIGN KEY (faq_category_id) REFERENCES faq_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Kebijakan SLA per prioritas (menit)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sla_policies (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  priority            ENUM('low','medium','high','critical') NOT NULL,
  response_minutes    INT NOT NULL COMMENT 'Target respons awal',
  resolution_minutes  INT NOT NULL COMMENT 'Target penyelesaian',
  description         VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sla_priority (priority)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tim IT (daftar user_id yang bertugas sebagai petugas helpdesk)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS it_staff (
  user_id    INT NOT NULL COMMENT 'FK logis ke users.id',
  is_active  TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Pengaturan sistem (key-value)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS system_settings (
  setting_key   VARCHAR(100) NOT NULL,
  setting_value TEXT         DEFAULT NULL,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- SEED DATA
-- ============================================================

INSERT INTO rooms (name, building, floor) VALUES
('Ruang Direksi', 'Gedung Utama', 'Lantai 3'),
('Ruang Keuangan', 'Gedung Utama', 'Lantai 2'),
('Ruang Akuntansi', 'Gedung Utama', 'Lantai 2'),
('Ruang SDM', 'Gedung Utama', 'Lantai 2'),
('Ruang Umum', 'Gedung Utama', 'Lantai 1'),
('Ruang IT', 'Gedung Utama', 'Lantai 1'),
('Ruang Pelayanan Pelanggan', 'Gedung Utama', 'Lantai 1'),
('Ruang Rapat', 'Gedung Utama', 'Lantai 3'),
('Gudang', 'Gedung Belakang', 'Lantai 1'),
('Pos Keamanan', 'Area Depan', 'Lantai 1')
ON DUPLICATE KEY UPDATE building = VALUES(building), floor = VALUES(floor);

INSERT INTO categories (name, slug, icon, description, is_network, sort_order) VALUES
('Internet dan Jaringan', 'internet-jaringan', '◉', 'Gangguan koneksi internet, WiFi, LAN, dan infrastruktur jaringan.', 1, 1),
('Aplikasi Perusahaan', 'aplikasi-perusahaan', '▦', 'Permasalahan aplikasi internal perusahaan.', 0, 2),
('Komputer dan Laptop', 'komputer-laptop', '▭', 'Gangguan komputer, laptop, dan perangkat kerja.', 0, 3),
('Printer dan Scanner', 'printer-scanner', '⎙', 'Gangguan printer, scanner, dan perangkat cetak.', 0, 4),
('Email Perusahaan', 'email-perusahaan', '✉', 'Permasalahan email perusahaan dan webmail.', 0, 5),
('Akun dan Akses Pengguna', 'akun-akses', '⚿', 'Reset password, akses aplikasi, dan hak akses.', 0, 6),
('Perangkat Keras', 'perangkat-keras', '▣', 'Permintaan/perbaikan perangkat keras.', 0, 7),
('Permintaan Instalasi Aplikasi', 'instalasi-aplikasi', '＋', 'Permintaan instalasi aplikasi/software.', 0, 8),
('Layanan IT Lainnya', 'layanan-lainnya', '…', 'Permintaan layanan IT lainnya.', 0, 9)
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO sla_policies (priority, response_minutes, resolution_minutes, description) VALUES
('critical', 15, 120, 'Internet seluruh kantor mati'),
('high',     30, 240, 'Aplikasi utama tidak dapat diakses'),
('medium',  120, 1440, 'Internet satu ruangan bermasalah'),
('low',     240, 4320, 'Permintaan instalasi aplikasi')
ON DUPLICATE KEY UPDATE response_minutes = VALUES(response_minutes), resolution_minutes = VALUES(resolution_minutes);

INSERT INTO faq_articles (category_id, title, content, keywords) VALUES
(1, 'Cara mengatasi WiFi tidak terhubung', '1. Pastikan WiFi aktif di laptop. 2. Lupakan jaringan lalu hubungkan kembali. 3. Restart laptop. 4. Jika masih gagal, buat tiket kategori Internet dan Jaringan dengan lokasi ruangan Anda.', 'wifi, internet, tidak terhubung'),
(1, 'Internet lambat di ruangan saya', 'Periksa kabel LAN terpasang dengan benar, tutup aplikasi yang menyedot bandwidth, lalu uji kecepatan. Jika lambat di satu ruangan saja, laporkan via tiket dengan mencantumkan nama ruangan.', 'internet lambat, lemot, lan'),
(5, 'Cara mengakses webmail perusahaan', 'Buka webmail perusahaan dan login dengan akun yang diberikan IT. Jika lupa password, buat tiket kategori Akun dan Akses Pengguna.', 'webmail, email, password'),
(2, 'Aplikasi internal tidak bisa dibuka', 'Bersihkan cache browser (Ctrl+Shift+Delete), coba browser lain, lalu buat tiket kategori Aplikasi Perusahaan dan lampirkan screenshot error.', 'aplikasi, error, tidak bisa dibuka')
ON DUPLICATE KEY UPDATE title = VALUES(title);

INSERT INTO system_settings (setting_key, setting_value) VALUES
('app_name', 'LJU IT Helpdesk & Ticketing System'),
('ticket_prefix', 'LJU'),
('auto_close_days', '7'),
('sla_warning_minutes', '60'),
('sla_auto_escalate', '1'),
('sla_escalate_max_level', '2'),
('notify_email_enabled', '0'),
('notify_whatsapp_enabled', '0'),
('email_from', 'helpdesk@lju.co.id'),
('email_from_name', 'LJU IT Helpdesk'),
('whatsapp_api_url', 'https://api.fonnte.com/send'),
('whatsapp_token', ''),
('cron_token', 'ganti_token_cron_anda')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- ============================================================
-- Batch 8 — Dokumentasi Aplikasi & SOP (Panduan Online + PDF)
-- ============================================================

-- Satu buku/panduan (mis. "Manual Project Management System")
CREATE TABLE IF NOT EXISTS documents (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug           VARCHAR(160) NOT NULL,
  title          VARCHAR(200) NOT NULL,
  subtitle       VARCHAR(255) DEFAULT NULL,
  summary        TEXT         DEFAULT NULL COMMENT 'Ringkasan singkat',
  version        VARCHAR(40)  DEFAULT NULL COMMENT 'mis. v2.4 (2025 Teknis)',
  category       VARCHAR(80)  DEFAULT 'aplikasi' COMMENT 'kategori kartu: aplikasi|operasional|administrasi',
  badge          VARCHAR(60)  DEFAULT NULL COMMENT 'mis. Aktif Digunakan / Terintegrasi',
  audience       VARCHAR(120) DEFAULT NULL COMMENT 'mis. Seluruh Pegawai',
  owner          VARCHAR(120) DEFAULT NULL COMMENT 'Pemilik dokumen / unit',
  cover_image    VARCHAR(255) DEFAULT NULL COMMENT 'Nama file gambar cover di uploads/docs',
  doc_type       VARCHAR(20)  NOT NULL DEFAULT 'panduan' COMMENT 'panduan|sop',
  sop_number     VARCHAR(80)  DEFAULT NULL COMMENT 'Nomor SOP resmi, mis. SOP/IT/012',
  sop_status     VARCHAR(20)  NOT NULL DEFAULT 'berlaku' COMMENT 'draf|berlaku|direvisi|dicabut',
  effective_date DATE         DEFAULT NULL COMMENT 'Tanggal mulai berlaku',
  review_date    DATE         DEFAULT NULL COMMENT 'Jadwal tinjau ulang',
  is_mandatory   TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Wajib dibaca seluruh pengguna',
  meta_json      TEXT         DEFAULT NULL COMMENT 'Metadata tambahan (JSON)',
  is_published   TINYINT(1)   NOT NULL DEFAULT 1,
  sort_order     INT          NOT NULL DEFAULT 0,
  views          INT UNSIGNED NOT NULL DEFAULT 0,
  created_by     INT          DEFAULT NULL,
  created_by_name VARCHAR(120) DEFAULT NULL,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_documents_slug (slug),
  KEY idx_documents_published (is_published, sort_order),
  KEY idx_documents_type (doc_type, is_published, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Bab / bagian dokumen (urutan tampil + isi HTML bersih)
CREATE TABLE IF NOT EXISTS document_sections (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id  INT UNSIGNED NOT NULL,
  anchor       VARCHAR(160) NOT NULL COMMENT 'ID unik untuk TOC & tautan',
  number_label VARCHAR(20)  DEFAULT NULL COMMENT 'mis. 1.2',
  title        VARCHAR(255) NOT NULL,
  level        TINYINT      NOT NULL DEFAULT 2 COMMENT '1=bab, 2=sub-bab',
  body_html    MEDIUMTEXT   DEFAULT NULL COMMENT 'HTML bersih hasil impor XML',
  sort_order   INT          NOT NULL DEFAULT 0,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sections_doc (document_id, sort_order),
  UNIQUE KEY uq_sections_anchor (document_id, anchor),
  CONSTRAINT fk_sections_doc FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Gambar pendukung & file PDF yang bisa diunduh
CREATE TABLE IF NOT EXISTS document_files (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id  INT UNSIGNED NOT NULL,
  kind         ENUM('image','pdf') NOT NULL DEFAULT 'image',
  file_name    VARCHAR(255) NOT NULL COMMENT 'Nama file asli',
  file_path    VARCHAR(255) NOT NULL COMMENT 'Path relatif di uploads/docs/<slug>/',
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

-- Riwayat impor XML (audit + rollback manual)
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

-- Statistik pembacaan per dokumen per hari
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

-- Tanda "sudah dibaca & dipahami" untuk dokumen wajib (SOP)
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

INSERT INTO system_settings (setting_key, setting_value) VALUES
('docs_portal_title', 'Manual Aplikasi & SOP Digital'),
('docs_portal_subtitle', 'Kumpulan panduan resmi penggunaan sistem dan aplikasi operasional PT Lampung Jasa Utama.'),
('docs_download_allowed', '1')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
