-- ============================================================
-- Seed FAQ per Aplikasi (Batch 10)
-- Sumber: dokumen FAQ_Aplikasi_LJU.md — 104 pertanyaan pada 12 bagian,
--         ditambah 3 artikel kontak & dukungan (bagian 13).
--
-- Urutan pemasangan:
--   mysql -u lju_helpdesk -p lju_helpdesk < database/migration_batch10.sql
--   mysql -u lju_helpdesk -p lju_helpdesk < database/seed/faq/faq_apps.sql
--
-- Seluruh artikel memiliki `source_key` unik (faq-app/<slug>/<nomor>)
-- sehingga aman dijalankan berulang: artikel yang sudah ada diperbarui,
-- bukan diduplikasi.
--
-- Kategori per aplikasi dibuat oleh migration_batch10.sql sebagai
-- sub-kategori dari "Aplikasi Perusahaan" (kecuali Troubleshooting Umum
-- yang berdiri sebagai kategori induk).
-- ============================================================

USE lju_helpdesk;

-- Total: 107 artikel dalam 12 kategori

-- ------------------------------------------------------------
-- [1/12] Portal LJU — 8 artikel
-- ------------------------------------------------------------
SET @faq_cat = (SELECT id FROM faq_categories WHERE source_key = 'app-portal' LIMIT 1);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana cara login ke Portal LJU?', 'faq-app/portal-lju/01', 1, 'Bagaimana cara login ke Portal LJU?', 'Buka https://lju.co.id/dashboard, masukkan username dan password akun korporat, lalu klik **Masuk**. Setelah berhasil Anda akan diarahkan ke halaman **App Selector**.', 'login portal', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa itu halaman App Selector?', 'faq-app/portal-lju/02', 2, 'Apa itu halaman App Selector?', 'Halaman utama setelah login yang menampilkan kartu seluruh aplikasi. Klik salah satu kartu untuk masuk ke aplikasi tanpa perlu login ulang (single sign-on).', 'halaman selector portal', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Mengapa ada aplikasi yang tidak bisa diklik / bertanda "Khusus Direksi"?', 'faq-app/portal-lju/03', 3, 'Mengapa ada aplikasi yang tidak bisa diklik / bertanda "Khusus Direksi"?', 'Hak akses ditentukan oleh peran akun. Menu **Whistleblower** hanya aktif untuk akun Direksi. Aplikasi lain yang tidak muncul berarti belum diberikan ke akun Anda.', 'aplikasi diklik bertanda khusus direksi portal', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana melihat riwayat aktivitas akun saya?', 'faq-app/portal-lju/04', 4, 'Bagaimana melihat riwayat aktivitas akun saya?', 'Klik **Log Aktivitas** (atau **Lihat Semua** pada tabel aktivitas). Riwayat menampilkan aktivitas, sistem, perangkat, waktu, dan status (Berhasil/Tercatat).', 'melihat riwayat aktivitas akun portal', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana cara keluar dari portal?', 'faq-app/portal-lju/05', 5, 'Bagaimana cara keluar dari portal?', 'Klik tombol **Keluar** di kanan atas. Selalu logout, terutama saat memakai perangkat bersama.', 'keluar portal', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Saya lupa password atau akun terkunci, apa yang harus dilakukan?', 'faq-app/portal-lju/06', 6, 'Saya lupa password atau akun terkunci, apa yang harus dilakukan?', 'Ajukan tiket melalui **Helpdesk → Buat Tiket** dengan kategori **Akun dan Akses Pengguna**. Tim IT akan memverifikasi dan melakukan reset.', 'lupa password akun terkunci harus dilakukan portal', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Mengapa saya tiba-tiba keluar sendiri (logout)?', 'faq-app/portal-lju/07', 7, 'Mengapa saya tiba-tiba keluar sendiri (logout)?', 'Umumnya karena sesi berakhir (timeout), koneksi terputus, atau akun dipakai login di tempat lain. Silakan login ulang. Jika sering terjadi, laporkan ke Helpdesk.', 'tiba keluar sendiri logout portal', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apakah portal bisa diakses dari HP?', 'faq-app/portal-lju/08', 8, 'Apakah portal bisa diakses dari HP?', 'Bisa. Semua aplikasi berbasis web dan dapat dibuka lewat browser HP. Presensi Online juga mendukung mode PWA di perangkat mobile.', 'portal diakses', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);


-- ------------------------------------------------------------
-- [2/12] Presensi Online — 8 artikel
-- ------------------------------------------------------------
SET @faq_cat = (SELECT id FROM faq_categories WHERE source_key = 'app-presensi' LIMIT 1);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana cara check-in?', 'faq-app/presensi-online/01', 1, 'Bagaimana cara check-in?', 'Buka **SDM / HRD → Presensi Online** (atau menu **Presensi Online** di portal). Izinkan akses lokasi, isi catatan bila perlu (mis. macet/tugas luar), lalu klik **Check In**.', 'check presensi online', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Tombol Check In tidak aktif atau muncul peringatan lokasi, mengapa?', 'faq-app/presensi-online/02', 2, 'Tombol Check In tidak aktif atau muncul peringatan lokasi, mengapa?', 'Bisa karena Anda sudah check-in hari ini, berada di luar radius kantor, atau GPS belum terkunci. Aktifkan GPS presisi tinggi, klik **Refresh** pada panel lokasi, dan pastikan berada di area kantor.', 'tombol check aktif muncul peringatan lokasi presensi online', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana cara check-out?', 'faq-app/presensi-online/03', 3, 'Bagaimana cara check-out?', 'Pada halaman yang sama, klik **Mulai Check Out**. Pastikan lokasi sudah terbaca agar presensi tervalidasi.', 'check presensi online', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Saya lupa absen masuk/pulang, bagaimana?', 'faq-app/presensi-online/04', 4, 'Saya lupa absen masuk/pulang, bagaimana?', 'Buka **Kehadiran → Koreksi Presensi → Ajukan Koreksi**. Pilih tanggal, tipe (Check In/Check Out), jam koreksi, dan tulis alasan. Pengajuan akan menunggu persetujuan.', 'lupa absen masuk pulang presensi online', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Di mana melihat rekap presensi bulanan?', 'faq-app/presensi-online/05', 5, 'Di mana melihat rekap presensi bulanan?', '**Kehadiran → Rekap Presensi**, pilih bulan lalu klik **Tampilkan**. Gunakan **Cetak Laporan** untuk mengunduh/mencetak.', 'mana melihat rekap presensi bulanan online', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa arti status "Validated" pada log presensi?', 'faq-app/presensi-online/06', 6, 'Apa arti status "Validated" pada log presensi?', 'Presensi sudah tervalidasi oleh sistem (lokasi, waktu, dan aturan presensi terpenuhi).', 'arti status validated presensi online', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bisakah presensi dilakukan dari laptop dan HP?', 'faq-app/presensi-online/07', 7, 'Bisakah presensi dilakukan dari laptop dan HP?', 'Bisa. Sumber perangkat akan tercatat pada log (mis. PWA atau Web).', 'bisakah presensi dilakukan laptop online', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'GPS error terus, apa solusinya?', 'faq-app/presensi-online/08', 8, 'GPS error terus, apa solusinya?', 'Pastikan izin lokasi diberikan ke browser, GPS aktif, dan Anda tidak memakai mode hemat daya. Jika tetap gagal, lakukan koreksi presensi dan buat tiket ke Helpdesk.', 'error terus solusinya presensi online', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);


-- ------------------------------------------------------------
-- [3/12] Naskah Dinas (DMS) — 9 artikel
-- ------------------------------------------------------------
SET @faq_cat = (SELECT id FROM faq_categories WHERE source_key = 'app-dms' LIMIT 1);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa fungsi aplikasi Naskah Dinas?', 'faq-app/naskah-dinas/01', 1, 'Apa fungsi aplikasi Naskah Dinas?', 'Mengelola surat masuk/keluar, surat tugas, nota dinas, disposisi, dan verifikasi keaslian dokumen secara digital.', 'fungsi aplikasi naskah dinas', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana cara mengunggah surat/dokumen?', 'faq-app/naskah-dinas/02', 2, 'Bagaimana cara mengunggah surat/dokumen?', 'Buka **Upload Dokumen**. Isi judul, pilih file, tentukan user tujuan, lalu pilih **Jenis Dokumen** (Surat Masuk, Surat Internal, Surat Keluar), **Prioritas** (Biasa, Segera, Sangat Segera), dan **Sifat** (Biasa, Rahasia, Sangat Rahasia). Lengkapi nama pengirim, nomor surat asli, tanggal surat, kategori, tag, dan deskripsi, lalu klik **Upload**.', 'mengunggah surat dokumen naskah dinas', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana mencari dokumen yang sudah diunggah?', 'faq-app/naskah-dinas/03', 3, 'Bagaimana mencari dokumen yang sudah diunggah?', 'Buka **Data Surat Masuk**, gunakan kolom pencarian serta filter **Pengupload**, **Tujuan**, dan **Jenis**.', 'mencari dokumen diunggah naskah dinas', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana membuat Surat Tugas?', 'faq-app/naskah-dinas/04', 4, 'Bagaimana membuat Surat Tugas?', 'Buka **Surat Tugas → Buat Surat Tugas**. Isi detail surat, pilih user yang ditugaskan dan penandatangan, lalu simpan. Surat dapat ditandatangani secara digital dan statusnya terpantau.', 'membuat surat tugas naskah dinas', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa itu disposisi dan di mana melihatnya?', 'faq-app/naskah-dinas/05', 5, 'Apa itu disposisi dan di mana melihatnya?', 'Disposisi adalah penerusan dokumen kepada pejabat/pegawai lain beserta instruksi. Lihat di **Inbox Disposisi** (masuk) dan **Riwayat Disposisi** (terkirim).', 'disposisi mana melihatnya naskah dinas', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana membuat Nota Dinas?', 'faq-app/naskah-dinas/06', 6, 'Bagaimana membuat Nota Dinas?', 'Buka **Buat Nota Dinas**, isi nomor dan tanggal, pilih user tujuan, tulis isi nota (mendukung format teks, tabel, dan gambar). Centang **Tembuskan ke Arsip** bila salinan perlu dikirim ke Kesekretariatan/Arsip, lalu klik **Kirim Nota Dinas**.', 'membuat nota dinas naskah', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana memverifikasi keaslian dokumen?', 'faq-app/naskah-dinas/07', 7, 'Bagaimana memverifikasi keaslian dokumen?', 'Buka **Verifikasi Dokumen**, masukkan token verifikasi yang tertera pada dokumen, lalu proses verifikasi.', 'memverifikasi keaslian dokumen naskah dinas', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Mengapa dokumen tidak muncul di dashboard?', 'faq-app/naskah-dinas/08', 8, 'Mengapa dokumen tidak muncul di dashboard?', 'Pastikan Anda adalah pengunggah, penerima, atau pihak yang ditugaskan. Cek juga filter pada **Data Surat Masuk**.', 'dokumen muncul dashboard naskah dinas', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apakah dokumen bisa dihapus?', 'faq-app/naskah-dinas/09', 9, 'Apakah dokumen bisa dihapus?', 'Hapus hanya dapat dilakukan pada dokumen yang masih draft dan sesuai hak akses. Setiap aksi tercatat pada **Activity Timeline**.', 'dokumen dihapus naskah dinas', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);


-- ------------------------------------------------------------
-- [4/12] Pengarsipan (Arsip) — 8 artikel
-- ------------------------------------------------------------
SET @faq_cat = (SELECT id FROM faq_categories WHERE source_key = 'app-arsip' LIMIT 1);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa fungsi aplikasi Pengarsipan?', 'faq-app/pengarsipan/01', 1, 'Apa fungsi aplikasi Pengarsipan?', 'Mengelola arsip digital dan fisik secara terintegrasi: dokumen, kategori, divisi, tag, versi, masa berlaku, dan audit aktivitas.', 'fungsi aplikasi pengarsipan arsip', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana mencari arsip tertentu?', 'faq-app/pengarsipan/02', 2, 'Bagaimana mencari arsip tertentu?', 'Buka **Dokumen** atau **Pencarian**. Masukkan kata kunci judul/deskripsi/nomor arsip, lalu filter berdasarkan kategori, departemen, divisi, dan status.', 'mencari arsip tertentu pengarsipan', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa bedanya Dokumen dan Pencarian?', 'faq-app/pengarsipan/03', 3, 'Apa bedanya Dokumen dan Pencarian?', '**Dokumen** menampilkan daftar dengan filter cepat. **Pencarian** menyediakan pencarian lanjutan: metadata, rentang tanggal, rentang kedaluwarsa, serta penanda (Permanen, Penting, Perlu Tindak Lanjut, Rahasia, Umum, Urgent).', 'bedanya dokumen pencarian pengarsipan arsip', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa arti status Active dan Expired?', 'faq-app/pengarsipan/04', 4, 'Apa arti status Active dan Expired?', '**Active** berarti arsip masih berlaku. **Expired** berarti telah melewati masa berlaku. Dokumen yang mendekati kedaluwarsa muncul di menu **Pengingat**.', 'arti status active expired pengarsipan arsip', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Siapa yang boleh menambah dokumen arsip?', 'faq-app/pengarsipan/05', 5, 'Siapa yang boleh menambah dokumen arsip?', 'Penambahan mengikuti hak akses peran. Jika tombol tambah tidak tersedia pada akun Anda, ajukan penambahan melalui pengelola arsip atau admin aplikasi.', 'siapa boleh menambah dokumen arsip pengarsipan', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Di mana melihat riwayat aktivitas sistem arsip?', 'faq-app/pengarsipan/06', 6, 'Di mana melihat riwayat aktivitas sistem arsip?', 'Menu **System Activity** menampilkan jejak audit penggunaan aplikasi.', 'mana melihat riwayat aktivitas sistem arsip pengarsipan', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana melihat isi dokumen?', 'faq-app/pengarsipan/07', 7, 'Bagaimana melihat isi dokumen?', 'Klik judul dokumen pada daftar untuk membuka halaman detail. Akses file mengikuti izin akun.', 'melihat dokumen pengarsipan arsip', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Mengapa daftar dokumen kosong padahal ada data?', 'faq-app/pengarsipan/08', 8, 'Mengapa daftar dokumen kosong padahal ada data?', 'Filter yang aktif mungkin terlalu sempit. Klik **Reset** lalu ulangi pencarian.', 'daftar dokumen kosong padahal data pengarsipan arsip', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);


-- ------------------------------------------------------------
-- [5/12] Webmail Korporat — 9 artikel
-- ------------------------------------------------------------
SET @faq_cat = (SELECT id FROM faq_categories WHERE source_key = 'app-webmail' LIMIT 1);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana cara mengakses webmail?', 'faq-app/webmail/01', 1, 'Bagaimana cara mengakses webmail?', 'Dari portal klik **Webmail Korporat**; Anda akan masuk otomatis (SSO) ke mail.lju.co.id. Anda juga dapat membuka alamat webmail secara langsung.', 'mengakses webmail korporat', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana cara mengirim email?', 'faq-app/webmail/02', 2, 'Bagaimana cara mengirim email?', 'Klik **Compose**, isi penerima (To/Cc/Bcc), subjek, dan isi pesan. Lampirkan file bila perlu, lalu klik **Send**.', 'mengirim email webmail korporat', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Folder apa saja yang tersedia?', 'faq-app/webmail/03', 3, 'Folder apa saja yang tersedia?', 'Inbox, Drafts, Sent, Junk, Trash, dan Archive.', 'folder saja tersedia webmail korporat', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana mencari email?', 'faq-app/webmail/04', 4, 'Bagaimana mencari email?', 'Gunakan kotak **Search** di atas daftar email, atau tombol **Show unread messages** untuk menyaring email belum dibaca.', 'mencari email webmail korporat', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana membalas atau meneruskan email?', 'faq-app/webmail/05', 5, 'Bagaimana membalas atau meneruskan email?', 'Pilih email, lalu gunakan **Reply**, **Reply all**, atau **Forward**.', 'membalas meneruskan email webmail korporat', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana mengatur tanda tangan (signature) dan balasan otomatis?', 'faq-app/webmail/06', 6, 'Bagaimana mengatur tanda tangan (signature) dan balasan otomatis?', 'Buka **Settings** pada webmail, lalu atur identitas, signature, dan auto-reply sesuai kebutuhan.', 'mengatur tanda tangan signature balasan otomatis webmail korporat', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apakah ada kontak dan kalender?', 'faq-app/webmail/07', 7, 'Apakah ada kontak dan kalender?', 'Ya. Gunakan menu **Contacts** untuk buku alamat dan **Calendar** untuk jadwal.', 'kontak kalender webmail korporat', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Email tidak masuk ke Inbox, mengapa?', 'faq-app/webmail/08', 8, 'Email tidak masuk ke Inbox, mengapa?', 'Periksa folder **Junk** dan kuota mailbox. Jika masih bermasalah, buat tiket Helpdesk kategori **Email Perusahaan**.', 'email masuk inbox webmail korporat', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa yang harus dilakukan jika kuota email penuh?', 'faq-app/webmail/09', 9, 'Apa yang harus dilakukan jika kuota email penuh?', 'Hapus email besar dan kosongkan **Trash**, lalu hubungi IT bila kapasitas perlu ditambah.', 'harus dilakukan kuota email penuh webmail korporat', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);


-- ------------------------------------------------------------
-- [6/12] Task Management (PM) — 10 artikel
-- ------------------------------------------------------------
SET @faq_cat = (SELECT id FROM faq_categories WHERE source_key = 'app-pm' LIMIT 1);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa fungsi Task Management?', 'faq-app/task-management/01', 1, 'Apa fungsi Task Management?', 'Mengelola proyek dan tugas tim dengan papan kanban: To Do, In Progress, Testing, dan Done.', 'fungsi task management', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana membuat proyek baru?', 'faq-app/task-management/02', 2, 'Bagaimana membuat proyek baru?', 'Klik **New Project**. Isi nama, deskripsi, tanggal mulai/target selesai, pilih kolom papan, tentukan project leader dan anggota tim, prioritas, serta visibilitas. Klik **Create Project**.', 'membuat proyek baru task management', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa saja pilihan visibilitas proyek?', 'faq-app/task-management/03', 3, 'Apa saja pilihan visibilitas proyek?', '**Personal** (hanya Anda), **Anggota Tim**, **Anggota Bidang**, **Anggota Divisi**, dan **Semua User**.', 'saja pilihan visibilitas proyek task management', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana menambah tugas?', 'faq-app/task-management/04', 4, 'Bagaimana menambah tugas?', 'Buka proyek, klik **New Task** (atau **Add task** pada kolom). Isi judul, deskripsi, status/kolom, assignee, tanggal mulai dan target selesai, prioritas, warna kartu, catatan, serta lampiran.', 'menambah tugas task management', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana memindahkan tugas antar status?', 'faq-app/task-management/05', 5, 'Bagaimana memindahkan tugas antar status?', 'Geser kartu ke kolom tujuan (To Do/In Progress/Testing/Done), atau edit tugas dan ubah statusnya.', 'memindahkan tugas antar status task management', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Jenis file apa yang boleh dilampirkan?', 'faq-app/task-management/06', 6, 'Jenis file apa yang boleh dilampirkan?', 'jpg, jpeg, png, gif, pdf, doc, docx, xls, xlsx, ppt, pptx, txt, zip, dan rar. Maksimal 10 MB per file.', 'jenis file boleh dilampirkan task management', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana melihat tugas yang ditugaskan kepada saya?', 'faq-app/task-management/07', 7, 'Bagaimana melihat tugas yang ditugaskan kepada saya?', 'Gunakan menu **My Tasks** pada navigasi proyek.', 'melihat tugas ditugaskan kepada task management', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apakah proyek bisa diekspor?', 'faq-app/task-management/08', 8, 'Apakah proyek bisa diekspor?', 'Ya. Buka proyek lalu klik **Export PDF** untuk mengunduh ringkasan proyek.', 'proyek diekspor task management', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Mengapa proyek tidak terlihat oleh saya?', 'faq-app/task-management/09', 9, 'Mengapa proyek tidak terlihat oleh saya?', 'Proyek mungkin bersifat Personal atau Anda belum menjadi anggota tim. Minta project leader menambahkan Anda.', 'proyek terlihat oleh task management', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apakah proyek/tugas bisa dihapus?', 'faq-app/task-management/10', 10, 'Apakah proyek/tugas bisa dihapus?', 'Bisa, melalui tombol **Delete** sesuai hak akses. Tindakan ini permanen, pastikan sudah dikonfirmasi.', 'proyek tugas dihapus task management', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);


-- ------------------------------------------------------------
-- [7/12] Pengadaan — 10 artikel
-- ------------------------------------------------------------
SET @faq_cat = (SELECT id FROM faq_categories WHERE source_key = 'app-pengadaan' LIMIT 1);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa fungsi aplikasi Pengadaan?', 'faq-app/pengadaan/01', 1, 'Apa fungsi aplikasi Pengadaan?', 'Mengelola aset dan fasilitas kantor: laporan kerusakan, fasilitas, stok ATK, kendaraan, peminjaman ruang, stock opname, dan pengajuan kebutuhan.', 'fungsi aplikasi pengadaan', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana mengajukan permintaan ATK?', 'faq-app/pengadaan/02', 2, 'Bagaimana mengajukan permintaan ATK?', 'Buka **Perlengkapan / ATK → Permintaan & Distribusi → Buat Permintaan ATK**. Isi keperluan dan jumlah tiap barang, lalu klik **Kirim Permintaan**.', 'mengajukan permintaan pengadaan', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana alur permintaan ATK?', 'faq-app/pengadaan/03', 3, 'Bagaimana alur permintaan ATK?', 'Unit kerja mengajukan → Bagian Umum memverifikasi stok → bila stok tidak tersedia, sistem membuat rencana pengadaan otomatis → persetujuan → pengambilan → serah terima → stok berkurang otomatis.', 'alur permintaan pengadaan', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana mengecek stok barang?', 'faq-app/pengadaan/04', 4, 'Bagaimana mengecek stok barang?', 'Buka **Perlengkapan / ATK → Stok Barang**. Filter kategori atau centang **Hanya stok di bawah minimum**. Gunakan **Export PDF Stok** untuk laporan.', 'mengecek stok barang pengadaan', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana mengajukan peminjaman kendaraan?', 'faq-app/pengadaan/05', 5, 'Bagaimana mengajukan peminjaman kendaraan?', 'Buka **Kendaraan → Peminjaman Kendaraan → Ajukan Peminjaman**. Pilih kendaraan, waktu mulai/selesai, keperluan, pengemudi, dan penumpang, lalu kirim.', 'mengajukan peminjaman kendaraan pengadaan', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana memesan ruang rapat?', 'faq-app/pengadaan/06', 6, 'Bagaimana memesan ruang rapat?', 'Buka **Ruang → Peminjaman Ruang → Ajukan Pemesanan Ruang**. Pilih ruangan, waktu, keperluan, dan jumlah orang. Cek **Kalender Pemakaian Ruang** agar tidak bentrok.', 'memesan ruang rapat pengadaan', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana melaporkan aset rusak?', 'faq-app/pengadaan/07', 7, 'Bagaimana melaporkan aset rusak?', 'Buka **Aset → Laporan Kerusakan → Buat Laporan**. Pilih aset, lokasi, dan jelaskan kerusakan, lalu kirim. Pantau status pada daftar laporan.', 'melaporkan aset rusak pengadaan', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana membuat tiket keluhan fasilitas?', 'faq-app/pengadaan/08', 8, 'Bagaimana membuat tiket keluhan fasilitas?', 'Buka **Aset → Fasilitas Kantor → Buat Tiket**. Pilih fasilitas/lokasi, jelaskan masalah, dan tentukan prioritas.', 'membuat tiket keluhan fasilitas pengadaan', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Mengapa Stock Opname menampilkan "Akses ditolak"?', 'faq-app/pengadaan/09', 9, 'Mengapa Stock Opname menampilkan "Akses ditolak"?', 'Stock opname hanya untuk peran tertentu (Bagian Umum/Admin). Hubungi Bagian Umum bila Anda perlu melakukan opname.', 'stock opname menampilkan akses ditolak pengadaan', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Di mana melihat pengajuan kebutuhan?', 'faq-app/pengadaan/10', 10, 'Di mana melihat pengajuan kebutuhan?', 'Menu **Pengajuan Kebutuhan**. Centang **Hanya pengajuan saya** untuk menyaring milik Anda dan pantau statusnya.', 'mana melihat pengajuan kebutuhan pengadaan', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);


-- ------------------------------------------------------------
-- [8/12] SDM / HRD (HRIS) — 11 artikel
-- ------------------------------------------------------------
SET @faq_cat = (SELECT id FROM faq_categories WHERE source_key = 'app-hris' LIMIT 1);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa fungsi aplikasi SDM/HRD?', 'faq-app/sdm-hris/01', 1, 'Apa fungsi aplikasi SDM/HRD?', 'Mengelola data karyawan, presensi, cuti, lembur, klaim biaya, dokumen karyawan, dan penilaian kinerja (KPI).', 'fungsi aplikasi hris', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana mengajukan cuti?', 'faq-app/sdm-hris/02', 2, 'Bagaimana mengajukan cuti?', 'Buka **Cuti → Pengajuan Cuti → Ajukan Cuti**. Pilih jenis cuti, tanggal mulai/selesai, alasan, lokasi, nomor HP, backup pekerjaan, dan unggah dokumen pendukung bila ada. Klik **Ajukan Cuti**.', 'mengajukan cuti hris', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana mengecek saldo cuti?', 'faq-app/sdm-hris/03', 3, 'Bagaimana mengecek saldo cuti?', 'Buka **Cuti → Saldo Cuti**, pilih tahun, lalu klik **Tampilkan**.', 'mengecek saldo cuti hris', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Di mana melihat riwayat dan kalender cuti tim?', 'faq-app/sdm-hris/04', 4, 'Di mana melihat riwayat dan kalender cuti tim?', 'Gunakan **Riwayat Cuti** untuk pengajuan Anda dan **Kalender Tim** untuk melihat jadwal cuti rekan kerja.', 'mana melihat riwayat kalender cuti hris', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana mengajukan lembur?', 'faq-app/sdm-hris/05', 5, 'Bagaimana mengajukan lembur?', 'Buka **Lembur → Pengajuan Lembur → Ajukan Lembur**. Isi tanggal, waktu, dan alasan lembur. Estimasi pembayaran akan dihitung sistem.', 'mengajukan lembur hris', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana mengajukan klaim biaya (reimbursement)?', 'faq-app/sdm-hris/06', 6, 'Bagaimana mengajukan klaim biaya (reimbursement)?', 'Buka **Klaim Biaya → Ajukan Klaim**, pilih kategori, isi tanggal, deskripsi, nominal, dan unggah bukti. Klik kirim.', 'mengajukan klaim biaya reimbursement hris', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Berapa batas nominal tiap kategori klaim?', 'faq-app/sdm-hris/07', 7, 'Berapa batas nominal tiap kategori klaim?', 'Transportasi Rp 500.000; Uang Makan Rp 100.000; BBM & Parkir Rp 300.000; Akomodasi/Hotel Rp 2.000.000; Pengobatan Rp 1.000.000; Alat Tulis Kantor Rp 500.000; Pulsa & Internet Rp 200.000; Pelatihan & Seminar Rp 5.000.000; Entertainment Client Rp 2.000.000; Lainnya Rp 1.000.000.', 'berapa batas nominal tiap kategori klaim hris', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana mengunggah dokumen karyawan?', 'faq-app/sdm-hris/08', 8, 'Bagaimana mengunggah dokumen karyawan?', 'Buka **Karyawan → Dokumen Karyawan → Upload Dokumen**. Pilih jenis dokumen, unggah file, dan isi masa berlaku bila ada. Status dokumen dapat dipantau pada daftar.', 'mengunggah dokumen karyawan hris', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Di mana melihat KPI dan target?', 'faq-app/sdm-hris/09', 9, 'Di mana melihat KPI dan target?', 'Buka **Penilaian Kinerja → KPI & Target**. Jika muncul "Belum ada siklus aktif", berarti HR belum membuka siklus penilaian.', 'mana melihat target hris', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana memperbarui profil dan mengunduh CV?', 'faq-app/sdm-hris/10', 10, 'Bagaimana memperbarui profil dan mengunduh CV?', 'Buka **Profil Saya** untuk melihat data akun, **Lihat Data Karyawan** untuk detail kepegawaian, dan **Download CV** untuk mengunduh CV.', 'memperbarui profil mengunduh hris', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Data kepegawaian saya salah, bagaimana memperbaikinya?', 'faq-app/sdm-hris/11', 11, 'Data kepegawaian saya salah, bagaimana memperbaikinya?', 'Ajukan permintaan perbaikan ke HRD melalui Helpdesk (kategori **Akun dan Akses Pengguna** atau **Layanan IT Lainnya**) dengan menyertakan data yang benar.', 'data kepegawaian salah memperbaikinya hris', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);


-- ------------------------------------------------------------
-- [9/12] Assessment — 9 artikel
-- ------------------------------------------------------------
SET @faq_cat = (SELECT id FROM faq_categories WHERE source_key = 'app-assessment' LIMIT 1);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa fungsi aplikasi Assessment?', 'faq-app/assessment/01', 1, 'Apa fungsi aplikasi Assessment?', 'Menyelenggarakan ujian/asesmen online bagi karyawan maupun calon karyawan.', 'fungsi aplikasi assessment', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana cara masuk ke ruang ujian?', 'faq-app/assessment/02', 2, 'Bagaimana cara masuk ke ruang ujian?', 'Buka **Assessment → Buka Ruang Ujian** (lobby). Karyawan memakai tab **Karyawan LJU SSO** yang otomatis mengenali akun. Calon karyawan memakai tab **Calon Karyawan Token**.', 'masuk ruang ujian assessment', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana memeriksa kesiapan perangkat?', 'faq-app/assessment/03', 3, 'Bagaimana memeriksa kesiapan perangkat?', 'Klik **Periksa Perangkat / Cek perangkat** untuk memeriksa browser, koneksi, webcam, dan mikrofon.', 'memeriksa kesiapan perangkat assessment', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana memulai ujian?', 'faq-app/assessment/04', 4, 'Bagaimana memulai ujian?', 'Pilih paket ujian yang tersedia, buka **Baca instruksi pelaksanaan**, lalu klik **Mulai Ujian**. Tombol aktif sesuai jadwal.', 'memulai ujian assessment', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Mengapa tombol "Mulai Ujian" tidak aktif?', 'faq-app/assessment/05', 5, 'Mengapa tombol "Mulai Ujian" tidak aktif?', 'Bisa karena jadwal belum dimulai atau sudah berakhir, perangkat belum diperiksa, atau persyaratan lain belum terpenuhi. Baca keterangan pada kartu ujian.', 'tombol mulai ujian aktif assessment', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa aturan pengerjaan ujian?', 'faq-app/assessment/06', 6, 'Apa aturan pengerjaan ujian?', 'Waktu dihitung sejak sesi dimulai, jawaban tersimpan berkala, jangan menutup tab, dan jangan membagikan token kepada orang lain.', 'aturan pengerjaan ujian assessment', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Kapan hasil ujian dapat dilihat?', 'faq-app/assessment/07', 7, 'Kapan hasil ujian dapat dilihat?', 'Mengikuti pengaturan HR. Jawaban objektif dapat ditampilkan setelah sesi berakhir.', 'kapan hasil ujian dapat dilihat assessment', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Koneksi terputus saat ujian, apa yang harus dilakukan?', 'faq-app/assessment/08', 8, 'Koneksi terputus saat ujian, apa yang harus dilakukan?', 'Login kembali; jawaban tersimpan berkala selama koneksi stabil. Laporkan ke pengawas atau Helpdesk bila sesi tidak dapat dilanjutkan.', 'koneksi terputus saat ujian harus dilakukan assessment', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Dari mana mendapatkan token ujian?', 'faq-app/assessment/09', 9, 'Dari mana mendapatkan token ujian?', 'Token diberikan oleh HR/panitia asesmen kepada calon karyawan. Karyawan LJU tidak memerlukan token karena memakai SSO.', 'mana mendapatkan token ujian assessment', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);


-- ------------------------------------------------------------
-- [10/12] Helpdesk — 13 artikel
-- ------------------------------------------------------------
SET @faq_cat = (SELECT id FROM faq_categories WHERE source_key = 'app-helpdesk' LIMIT 1);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa fungsi Helpdesk?', 'faq-app/app-helpdesk/01', 1, 'Apa fungsi Helpdesk?', 'Pusat panduan aplikasi, SOP digital, FAQ/knowledge base, serta layanan tiket bantuan IT.', 'fungsi helpdesk', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana membuat tiket bantuan?', 'faq-app/app-helpdesk/02', 2, 'Bagaimana membuat tiket bantuan?', 'Buka **Helpdesk → Buat Tiket**. Pilih kategori pengaduan, isi judul, kronologi/deskripsi, prioritas, dan lampiran (maks 10 MB/file), lalu klik **Kirim Tiket**.', 'membuat tiket bantuan helpdesk', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana memantau tiket saya?', 'faq-app/app-helpdesk/03', 3, 'Bagaimana memantau tiket saya?', 'Buka **Tiket Saya** untuk melihat status dan riwayat tiket.', 'memantau tiket helpdesk', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana melaporkan gangguan jaringan/internet?', 'faq-app/app-helpdesk/04', 4, 'Bagaimana melaporkan gangguan jaringan/internet?', 'Buka **Pengaduan Jaringan**, klik **Lapor Gangguan Jaringan**, pilih ruangan dan jelaskan gangguan. Riwayat gangguan per ruangan juga tersedia dan dapat diekspor ke PDF.', 'melaporkan gangguan jaringan internet helpdesk', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Di mana membaca panduan aplikasi?', 'faq-app/app-helpdesk/05', 5, 'Di mana membaca panduan aplikasi?', 'Buka **Panduan Aplikasi** atau **Dokumentasi**. Gunakan pencarian, atau unduh **Paket Manual PDF** untuk dibaca offline.', 'mana membaca panduan aplikasi helpdesk', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana menandai SOP sudah dipahami?', 'faq-app/app-helpdesk/06', 6, 'Bagaimana menandai SOP sudah dipahami?', 'Buka **SOP Digital**, baca SOP yang berlaku, lalu tandai **sudah dipahami** agar kepatuhan Anda tercatat.', 'menandai dipahami helpdesk', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa saja kategori FAQ yang tersedia?', 'faq-app/app-helpdesk/07', 7, 'Apa saja kategori FAQ yang tersedia?', 'Umum, Internet dan Jaringan, Aplikasi Perusahaan, Email Perusahaan, Akun dan Akses Pengguna, Permintaan Instalasi Aplikasi, dan Layanan IT Lainnya.', 'saja kategori tersedia helpdesk', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Kategori tiket apa saja yang tersedia?', 'faq-app/app-helpdesk/08', 8, 'Kategori tiket apa saja yang tersedia?', 'Internet dan Jaringan, Aplikasi Perusahaan, Email Perusahaan, Akun dan Akses Pengguna, Permintaan Instalasi Aplikasi, serta Layanan IT Lainnya.', 'kategori tiket saja tersedia helpdesk', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa arti prioritas tiket?', 'faq-app/app-helpdesk/09', 9, 'Apa arti prioritas tiket?', '**Low** (tidak mendesak), **Medium** (mengganggu pekerjaan), **High** (pekerjaan terhambat), dan **Critical** (operasional berhenti).', 'arti prioritas tiket helpdesk', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana melihat notifikasi tiket?', 'faq-app/app-helpdesk/10', 10, 'Bagaimana melihat notifikasi tiket?', 'Gunakan menu **Notifikasi** pada Helpdesk.', 'melihat notifikasi tiket helpdesk', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana cara menghubungi Helpdesk LJU?', 'faq-app/app-helpdesk/11', 11, 'Bagaimana cara menghubungi Helpdesk LJU?', 'Hubungi Helpdesk melalui kanal berikut:\n- Helpdesk: https://helpdesk.lju.co.id\n- Buat tiket: https://helpdesk.lju.co.id/tickets/create.php\n- Panduan & SOP: https://helpdesk.lju.co.id/docs/index.php\n- FAQ / Knowledge Base: https://helpdesk.lju.co.id/faq.php\n- Pengaduan jaringan: https://helpdesk.lju.co.id/network/index.php', 'menghubungi helpdesk', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Informasi apa saja yang perlu disertakan saat melaporkan kendala?', 'faq-app/app-helpdesk/12', 12, 'Informasi apa saja yang perlu disertakan saat melaporkan kendala?', 'Saat melaporkan kendala, sertakan:\n- Nama aplikasi\n- Menu/halaman tempat kendala terjadi\n- Waktu kejadian\n- Langkah yang sudah dilakukan\n- Pesan error yang muncul\n- Tangkapan layar (bila memungkinkan).\nSemakin lengkap informasinya, semakin cepat tiket ditangani.', 'informasi saja perlu disertakan saat melaporkan kendala helpdesk', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Di mana saya dapat membaca panduan dan SOP aplikasi?', 'faq-app/app-helpdesk/13', 13, 'Di mana saya dapat membaca panduan dan SOP aplikasi?', 'Seluruh dokumentasi aplikasi dan SOP digital tersedia pada menu **Dokumentasi & SOP**: https://helpdesk.lju.co.id/docs/index.php. Gunakan daftar isi atau pencarian untuk menemukan panduan aplikasi yang Anda butuhkan.', 'mana dapat membaca panduan aplikasi helpdesk', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);


-- ------------------------------------------------------------
-- [11/12] Whistleblower — 5 artikel
-- ------------------------------------------------------------
SET @faq_cat = (SELECT id FROM faq_categories WHERE source_key = 'app-whistleblower' LIMIT 1);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apa itu Whistleblower?', 'faq-app/whistleblower/01', 1, 'Apa itu Whistleblower?', 'Kanal pelaporan dugaan pelanggaran/penyimpangan di lingkungan perusahaan.', 'whistleblower', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Mengapa menu Whistleblower tidak bisa dibuka?', 'faq-app/whistleblower/02', 2, 'Mengapa menu Whistleblower tidak bisa dibuka?', 'Berdasarkan konfigurasi portal, menu ini **hanya aktif untuk akun Direksi**. Akun lain akan melihat status "Khusus Direksi".', 'menu whistleblower dibuka', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Bagaimana cara menyampaikan laporan jika bukan Direksi?', 'faq-app/whistleblower/03', 3, 'Bagaimana cara menyampaikan laporan jika bukan Direksi?', 'Sampaikan melalui kanal resmi yang ditetapkan perusahaan (https://kepo.lju.co.id) atau ajukan pertanyaan melalui Helpdesk untuk diarahkan ke pengelola yang berwenang.', 'menyampaikan laporan bukan direksi whistleblower', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apakah pelapor mendapat konfirmasi?', 'faq-app/whistleblower/04', 4, 'Apakah pelapor mendapat konfirmasi?', 'Sistem pengelolaan laporan mengirim email konfirmasi penerimaan laporan beserta nomor laporan. Simpan nomor tersebut untuk tindak lanjut.', 'pelapor mendapat konfirmasi whistleblower', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Apakah laporan bisa anonim?', 'faq-app/whistleblower/05', 5, 'Apakah laporan bisa anonim?', 'Mengikuti kebijakan perusahaan. Jika ingin anonim, jangan mencantumkan data pribadi pada isi laporan.', 'laporan anonim whistleblower', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);


-- ------------------------------------------------------------
-- [12/12] Troubleshooting Umum — 7 artikel
-- ------------------------------------------------------------
SET @faq_cat = (SELECT id FROM faq_categories WHERE source_key = 'root-troubleshooting' LIMIT 1);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Aplikasi tidak terbuka / halaman kosong (blank).', 'faq-app/troubleshooting/01', 1, 'Aplikasi tidak terbuka / halaman kosong (blank).', 'Muat ulang halaman (Ctrl+F5), pastikan koneksi internet stabil, coba browser lain, dan hapus cache. Jika hanya satu aplikasi yang bermasalah, buat tiket Helpdesk.', 'aplikasi terbuka halaman kosong blank troubleshooting umum', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Muncul pesan 403 / 404 / "Akses ditolak".', 'faq-app/troubleshooting/02', 2, 'Muncul pesan 403 / 404 / "Akses ditolak".', '403 berarti akun tidak memiliki hak akses; ajukan penambahan akses. 404 berarti alamat/menu berubah; masuk kembali melalui Portal LJU.', 'muncul pesan akses ditolak troubleshooting umum', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Data yang saya input tidak muncul.', 'faq-app/troubleshooting/03', 3, 'Data yang saya input tidak muncul.', 'Periksa filter/pencarian, pastikan proses simpan berhasil (muncul notifikasi), lalu muat ulang. Jika tetap hilang, laporkan dengan menyertakan waktu dan tangkapan layar.', 'data input muncul troubleshooting umum', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Upload file gagal.', 'faq-app/troubleshooting/04', 4, 'Upload file gagal.', 'Periksa ukuran (umumnya maks 10 MB per file) dan jenis file yang diizinkan. Coba kompres atau ubah format, lalu unggah ulang. Perlu diketahui, modul **Dokumentasi & SOP** pada portal ini menerima berkas PDF hingga 25 MB; batas 10 MB berlaku pada unggahan lampiran aplikasi lain.', 'upload file gagal troubleshooting umum', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Muncul "sesi berakhir" saat mengisi form.', 'faq-app/troubleshooting/05', 5, 'Muncul "sesi berakhir" saat mengisi form.', 'Sesi login habis. Login ulang, lalu isi kembali form. Hindari membuka terlalu lama tanpa aktivitas.', 'muncul sesi berakhir saat mengisi form troubleshooting umum', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Tampilan berantakan atau tidak sesuai.', 'faq-app/troubleshooting/06', 6, 'Tampilan berantakan atau tidak sesuai.', 'Gunakan browser versi terbaru (Chrome/Edge/Firefox), perbesar jendela, dan nonaktifkan pemblokir yang mengganggu. Coba mode incognito untuk memastikan.', 'tampilan berantakan sesuai troubleshooting umum', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);

INSERT INTO faq_articles
  (faq_category_id, category_id, question, source_key, sort_order, title, content, keywords, is_published)
VALUES
  (@faq_cat, NULL, 'Saya mencurigai akun dipakai orang lain.', 'faq-app/troubleshooting/07', 7, 'Saya mencurigai akun dipakai orang lain.', 'Segera ganti password dan hubungi Helpdesk kategori **Akun dan Akses Pengguna** agar sesi lain diputus dan akun diperiksa.', 'mencurigai akun dipakai orang lain troubleshooting umum', 1)
ON DUPLICATE KEY UPDATE faq_category_id = VALUES(faq_category_id),
  question = VALUES(question), sort_order = VALUES(sort_order),
  title = VALUES(title), content = VALUES(content),
  keywords = VALUES(keywords);


-- Selesai: 107 artikel FAQ terpasang.
