-- ============================================================
-- Seed contoh: Dokumentasi Aplikasi & SOP (Batch 8)
-- Opsional — hanya untuk data awal agar portal tidak kosong.
-- Jalankan SETELAH migration_batch8.sql:
--   mysql -u lju_helpdesk -p lju_helpdesk < database/seed/docs/seed.sql
-- Lalu salin berkas contoh ke folder uploads/docs (lihat README).
-- ============================================================

INSERT INTO documents (slug, title, subtitle, summary, version, category, badge, audience, owner, cover_image, is_published, sort_order, created_by_name)
VALUES
('manual-project-management', 'Manual Project Management System', 'Panduan Pengelolaan Proyek & Tugas',
 'Panduan lengkap penggunaan modul Project Management System: membuat proyek, mengelola tugas, memantau progres, dan membuat laporan.',
 'v2.4 (2025 Teknis)', 'operasional', 'Aktif Digunakan', 'Seluruh Pegawai', 'Tim Transformasi Digital LJU', 'cover.png', 1, 1, 'Tim IT')
ON DUPLICATE KEY UPDATE title = VALUES(title);

INSERT INTO documents (slug, title, subtitle, summary, version, category, doc_type, sop_number, sop_status,
    effective_date, review_date, is_mandatory, badge, audience, owner, is_published, sort_order, created_by_name)
VALUES
('sop-keamanan-digital', 'SOP Keamanan & Tata Kelola Digital', 'Standar Operasional Penggunaan Sistem LJU',
 'Kebijakan dasar penggunaan sistem: autentikasi SSO, perlindungan kredensial, klasifikasi insiden, dan pelaporan ke helpdesk.',
 'v1.3 (2025)', 'teknis', 'sop', 'SOP/IT/001', 'berlaku', '2025-01-02', '2026-12-31', 1,
 'Wajib Dibaca', 'Seluruh Pegawai', 'Biro Transformasi Digital', 1, 2, 'Tim IT')
ON DUPLICATE KEY UPDATE title = VALUES(title), doc_type = VALUES(doc_type);

INSERT INTO documents (slug, title, subtitle, summary, version, category, doc_type, sop_number, sop_status,
    effective_date, review_date, is_mandatory, badge, audience, owner, is_published, sort_order, created_by_name)
VALUES
('sop-pelaporan-insiden-ti', 'SOP Pelaporan Insiden TI', 'Alur Pelaporan & Eskalasi Gangguan Sistem',
 'Langkah baku pelaporan gangguan TI: kanal pelaporan, klasifikasi prioritas, batas waktu respons, dan eskalasi.',
 'v1.0 (2025)', 'teknis', 'sop', 'SOP/IT/002', 'berlaku', '2025-03-01', '2026-12-01', 1,
 'Wajib Dibaca', 'Seluruh Pegawai', 'Tim IT LJU', 1, 3, 'Tim IT')
ON DUPLICATE KEY UPDATE title = VALUES(title), doc_type = VALUES(doc_type);

INSERT INTO document_sections (document_id, anchor, number_label, title, level, body_html, sort_order) VALUES
(1, '1-pengenalan', '1', 'Pengenalan', 1, '<p><strong>Project Management System (PMS)</strong> adalah modul pengelolaan proyek internal PT Lampung Jasa Utama. Modul ini membantu pegawai memantau progres, mengelola tugas, serta melihat laporan kinerja dalam satu tempat.</p>\n<ul><li>Manajemen tugas harian dan mingguan</li><li>Sprint &amp; milestone proyek</li><li>Laporan kinerja tim</li></ul>\n<figure><img src="uploads/docs/manual-project-management/gambar-1.png" alt="Tampilan dasbor Project Management System"><figcaption>Dasbor utama Project Management System</figcaption></figure>', 0)
ON DUPLICATE KEY UPDATE title = VALUES(title), body_html = VALUES(body_html);

INSERT INTO document_sections (document_id, anchor, number_label, title, level, body_html, sort_order) VALUES
(1, '1-1-hak-akses-pengguna', '1.1', 'Hak Akses Pengguna', 2, '<p>Terdapat tiga peran utama pada modul ini:</p>\n<table><thead><tr><th>Peran</th><th>Kewenangan</th></tr></thead><tbody>\n<tr><td>Anggota</td><td>Melihat proyek yang diikuti dan memperbarui tugas sendiri</td></tr>\n<tr><td>Project Lead</td><td>Membuat proyek, menugaskan anggota, mengubah milestone</td></tr>\n<tr><td>Administrator</td><td>Akses penuh termasuk pengaturan dan laporan</td></tr>\n</tbody></table>', 1)
ON DUPLICATE KEY UPDATE title = VALUES(title), body_html = VALUES(body_html);

INSERT INTO document_sections (document_id, anchor, number_label, title, level, body_html, sort_order) VALUES
(1, '2-langkah-penggunaan', '2', 'Langkah Penggunaan', 1, '<ol><li>Login melalui SSO <code>lju.co.id</code>.</li>\n<li>Buka menu <strong>Project Management System</strong>.</li>\n<li>Pilih proyek pada dasbor, lalu klik <em>Proyek Baru</em> bila ingin membuat proyek.</li>\n<li>Isi nama proyek, tanggal mulai, tenggat, dan anggota tim.</li></ol>\n<blockquote>Pastikan milestone diisi realistis agar peringatan keterlambatan berfungsi.</blockquote>', 2)
ON DUPLICATE KEY UPDATE title = VALUES(title), body_html = VALUES(body_html);

INSERT INTO document_sections (document_id, anchor, number_label, title, level, body_html, sort_order) VALUES
(1, '2-1-membuat-tugas-baru', '2.1', 'Membuat Tugas Baru', 2, '<ol><li>Masuk ke proyek yang diinginkan.</li><li>Klik tombol <strong>Tugas Baru</strong>.</li>\n<li>Tentukan penanggung jawab, prioritas, dan estimasi waktu.</li><li>Simpan — tugas langsung muncul di papan Kanban.</li></ol>\n<figure><img src="uploads/docs/manual-project-management/gambar-2.png" alt="Formulir tugas baru"><figcaption>Formulir pembuatan tugas</figcaption></figure>', 3)
ON DUPLICATE KEY UPDATE title = VALUES(title), body_html = VALUES(body_html);

INSERT INTO document_sections (document_id, anchor, number_label, title, level, body_html, sort_order) VALUES
(1, '3-pertanyaan-yang-sering-diajukan', '3', 'Pertanyaan yang Sering Diajukan', 1, '<p><strong>Tugas saya tidak muncul di papan Kanban.</strong><br>Pastikan Anda sudah menjadi anggota proyek dan filter papan tidak membatasi status.</p>\n<p><strong>Bagaimana mengunduh laporan progres?</strong><br>Buka tab Laporan, pilih periode, lalu klik <em>Ekspor PDF</em>.</p>', 4)
ON DUPLICATE KEY UPDATE title = VALUES(title), body_html = VALUES(body_html);

INSERT INTO document_sections (document_id, anchor, number_label, title, level, body_html, sort_order) VALUES
(2, '1-tujuan-sop', '1', 'Tujuan SOP', 1, '<p>Standar Operasional Prosedur ini mengatur tata cara penggunaan seluruh sistem digital LJU agar data tetap aman, konsisten, dan dapat diaudit.</p>', 0)
ON DUPLICATE KEY UPDATE title = VALUES(title), body_html = VALUES(body_html);

INSERT INTO document_sections (document_id, anchor, number_label, title, level, body_html, sort_order) VALUES
(2, '1-1-ruang-lingkup', '1.1', 'Ruang Lingkup', 2, '<ul><li>Autentikasi SSO <code>lju.co.id</code> dan pengelolaan kata sandi.</li>\n<li>Penggunaan aplikasi operasional (PMS, Arsip, Naskah Dinas).</li>\n<li>Pelaporan insiden melalui portal helpdesk.</li></ul>', 1)
ON DUPLICATE KEY UPDATE title = VALUES(title), body_html = VALUES(body_html);

INSERT INTO document_sections (document_id, anchor, number_label, title, level, body_html, sort_order) VALUES
(2, '2-kebijakan-keamanan', '2', 'Kebijakan Keamanan', 1, '<blockquote>Kredensial login bersifat pribadi. Dilarang membagikan kata sandi atau memakai akun orang lain.</blockquote>\n<ol><li>Aktifkan kunci layar perangkat kerja.</li><li>Jangan menyimpan dokumen rahasia di perangkat pribadi.</li>\n<li>Laporkan segera bila mencurigai akses tidak sah.</li></ol>', 2)
ON DUPLICATE KEY UPDATE title = VALUES(title), body_html = VALUES(body_html);

INSERT INTO document_sections (document_id, anchor, number_label, title, level, body_html, sort_order) VALUES
(2, '2-1-penanganan-insiden', '2.1', 'Penanganan Insiden', 2, '<p>Klasifikasi insiden: <strong>rendah</strong>, <strong>sedang</strong>, <strong>tinggi</strong>, dan <strong>kritis</strong>. Insiden kritis wajib dilaporkan maksimal 15 menit sejak diketahui.</p>', 3)
ON DUPLICATE KEY UPDATE title = VALUES(title), body_html = VALUES(body_html);

INSERT INTO document_sections (document_id, anchor, number_label, title, level, body_html, sort_order) VALUES
(3, '1-tujuan', '1', 'Tujuan', 1, '<p>SOP ini mengatur cara pegawai melaporkan gangguan layanan TI agar penanganan cepat, tercatat, dan dapat diaudit.</p>', 0)
ON DUPLICATE KEY UPDATE title = VALUES(title), body_html = VALUES(body_html);

INSERT INTO document_sections (document_id, anchor, number_label, title, level, body_html, sort_order) VALUES
(3, '2-kanal-pelaporan', '2', 'Kanal Pelaporan', 1, '<ol><li>Portal helpdesk → menu <strong>Buat Tiket</strong>.</li><li>Bila sistem tidak dapat diakses, hubungi helpdesk Ext. 104.</li><li>Insiden kritis: telepon helpdesk sekaligus buat tiket.</li></ol>', 1)
ON DUPLICATE KEY UPDATE title = VALUES(title), body_html = VALUES(body_html);

INSERT INTO document_sections (document_id, anchor, number_label, title, level, body_html, sort_order) VALUES
(3, '2-1-batas-waktu', '2.1', 'Batas Waktu Respons', 2, '<table><thead><tr><th>Prioritas</th><th>Respons</th><th>Penyelesaian</th></tr></thead><tbody><tr><td>Kritis</td><td>15 menit</td><td>4 jam</td></tr><tr><td>Tinggi</td><td>30 menit</td><td>8 jam</td></tr><tr><td>Sedang</td><td>2 jam</td><td>2 hari kerja</td></tr><tr><td>Rendah</td><td>1 hari kerja</td><td>5 hari kerja</td></tr></tbody></table>', 2)
ON DUPLICATE KEY UPDATE title = VALUES(title), body_html = VALUES(body_html);

INSERT INTO document_files (document_id, kind, file_name, file_path, mime_type, file_size, caption, sort_order) VALUES
(1, 'image', 'cover.png', 'manual-project-management/cover.png', 'image/png', 157414, 'Sampul manual', 0),
(1, 'image', 'gambar-1.png', 'manual-project-management/gambar-1.png', 'image/png', 46400, 'Dasbor PMS', 1),
(1, 'image', 'gambar-2.png', 'manual-project-management/gambar-2.png', 'image/png', 43543, 'Formulir tugas', 2),
(1, 'pdf', 'manual-lengkap-pms.pdf', 'manual-project-management/manual-lengkap-pms.pdf', 'application/pdf', 2544, 'Manual Lengkap Semua Modul', 3)
ON DUPLICATE KEY UPDATE caption = VALUES(caption);
