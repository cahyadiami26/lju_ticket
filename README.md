# LJU IT Helpdesk & Ticketing System

Pusat layanan pengaduan dan permintaan bantuan teknologi informasi bagi seluruh karyawan **PT Lampung Jasa Utama (LJU)**.

- **URL produksi:** https://helpdesk.lju.co.id
- **Stack:** PHP Native (tanpa framework) + MySQL (PDO) + domPDF (install manual, tanpa Composer)
- **Modul utama:** Pengaduan/Tiket, Modul Jaringan, **Dokumentasi Aplikasi & SOP (panduan online + PDF)**
- **Login:** SSO LJU (`LJU_APPS` session, domain `.lju.co.id`)
- **Logo:** https://dms.lju.co.id/assets/img/logo.png
- **Avatar user:** `https://dms.lju.co.id/uploads/avatars/{avatar}` (kolom `avatar` di tabel `users`), fallback inisial jika kosong

> **Catatan nomenclature:** kolom `division` pada tabel `users` ditampilkan sebagai **Nama Bidang**,
> kolom `department` ditampilkan sebagai **Nama Divisi** di dalam aplikasi ini.

---

## Cara Kerja Login (SSO)

Aplikasi ini **tidak memiliki login sendiri**. Session di-handle oleh Portal SSO LJU:

```php
ini_set('session.cookie_domain', '.lju.co.id');
session_name('LJU_APPS');
session_set_cookie_params([
    'lifetime' => 86400,
    'path'     => '/',
    'domain'   => '.lju.co.id',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly'  => true,
    'samesite' => 'Lax'
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['user_id'])) {
    header('Location: https://lju.co.id/dashboard/?target_system='
        . urlencode('https://helpdesk.lju.co.id')
        . '&redirect_after_login=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}
```

Setelah login di SSO, session diisi ulang dari tabel `users` (database terpisah, satu mesin yang sama):

```php
$_SESSION['user_id']    = $userRow['id'];
$_SESSION['user_nik']   = $userRow['nik'];
$_SESSION['username']   = $userRow['username'];
$_SESSION['user_name']  = $userRow['name'];
$_SESSION['user_email'] = $userRow['email'];
$_SESSION['role']       = $userRow['role'];
$_SESSION['position']   = $userRow['position'];
$_SESSION['division']   = $userRow['division'];   // → Nama Bidang
$_SESSION['department'] = $userRow['department']; // → Nama Divisi
$_SESSION['avatar']     = $userRow['avatar'];
$_SESSION['photo']      = $userRow['photo'];
$_SESSION['signature']  = $userRow['signature'];
$_SESSION['rfid']       = $userRow['rfid'];
$_SESSION['webmail_user'] = $userRow['webmail_user'];
$_SESSION['webmail_pass'] = $userRow['webmail_pass'];
```

Implementasi ada di `includes/session.php` + `includes/auth.php`.
Setiap request, session di-refresh dari database `users` agar data selalu mutakhir.

**Mode pengembangan (DEV_MODE):** jika `DEV_MODE = true` di `config/config.php` dan belum ada session SSO,
aplikasi menampilkan halaman `demo-login.php` untuk memilih user dari database `users` (tanpa password).
**Wajib `DEV_MODE = false` di production.**

---

## Pratinjau Tampilan

Buka `preview/tampilan-v2.html` di browser untuk melihat Design System v2 (memakai `assets/css/app.css`
yang sebenarnya) tanpa perlu memasang PHP/MySQL. Ini file statis untuk keperluan review desain saja —
bukan bagian aplikasi produksi.

## Struktur Folder

```
lju_ticket/
├── config/
│   ├── config.example.php   # Template konfigurasi (copy ke config.php)
│   └── config.php           # Konfigurasi nyata (di-.gitignore, jangan commit)
├── install-check.php       # Diagnostik tanpa login/DB (hapus setelah normal)
├── includes/
│   ├── constants.php        # Kompatibilitas konstanta config (defensif)
│   ├── session.php          # SSO session + proteksi halaman (memuat auth.php)
│   ├── db.php               # Koneksi PDO (helpdesk + users)
│   ├── url.php              # Base URL, url(), asset() untuk subfolder
│   ├── auth.php             # Helper user, role, avatar, refresh session
│   ├── functions.php        # Helper umum (escape, CSRF, tanggal, badge, SLA)
│   ├── ticket.php           # Nomor tiket, history, notifikasi, upload
│   ├── ticket_actions.php   # Aksi manajemen tiket (assign/status/eskalasi/…)
│   ├── network.php          # Modul jaringan (ruangan, jenis, checklist)
│   ├── settings.php         # Pengaturan system_settings
│   ├── notifier.php         # Notification Center (in-app/email/WhatsApp)
│   ├── sla.php              # Mesin SLA + eskalasi otomatis
│   ├── reports.php          # Query agregasi laporan
│   ├── pdf.php              # Integrasi domPDF (manual)
│   ├── docs.php             # Dokumentasi & SOP: query, TOC, sanitasi HTML, statistik, tanda baca
│   ├── docs_import.php      # Impor XML/ZIP + gambar + PDF (validasi & transaksi)
│   ├── header.php           # Layout header + topbar (design v2)
│   ├── sidebar.php          # Layout sidebar
│   └── footer.php           # Layout footer
├── assets/
│   ├── css/app.css          # Stylesheet (clean, elegan, responsif)
│   └── js/app.js            # JavaScript vanilla
├── database/
│   ├── schema.sql           # Skema lengkap + seed (instalasi baru)
│   ├── migration_batch4.sql # Migrasi modul jaringan (DB lama)
│   ├── migration_batch5.sql # Migrasi SLA & notifikasi (DB lama)
│   ├── migration_batch8.sql # Migrasi Dokumentasi & SOP (DB lama)
│   ├── migration_batch9.sql # Migrasi modul SOP: kolom SOP + tanda baca (DB lama)
│   ├── migration_batch10.sql# Migrasi FAQ per aplikasi (kategori hierarkis)
│   └── seed/
│       ├── docs/            # Seed contoh dokumentasi (SQL + gambar + PDF)
│       └── faq/faq_apps.sql # Seed 107 artikel FAQ per aplikasi
├── cron/
│   └── sla.php              # Cron SLA & eskalasi (tiap 10 menit, token)
├── uploads/
│   ├── tickets/             # Folder lampiran tiket
│   └── docs/                # Gambar & PDF dokumentasi (per slug dokumen)
├── library/
│   └── dompdf/              # domPDF install manual (tanpa Composer)
├── tickets/
│   ├── create.php           # Form buat tiket
│   └── view.php             # Detail tiket + komunikasi + aksi IT
├── docs/
│   ├── index.php            # Portal panduan aplikasi (kartu + TOC + PDF) + modul SOP
│   ├── sop.php              # Halaman SOP pengguna (cari, saring status, tanda baca)
│   ├── download.php         # Unduh PDF/gambar dokumen
│   └── contoh-xml.php       # Contoh XML panduan (?type=sop untuk contoh SOP)
├── admin/
│   ├── tickets.php          # Manajemen tiket (meja kerja IT)
│   ├── faq.php              # Kelola FAQ / Knowledge Base
│   └── docs.php             # Impor XML/ZIP, penerbitan, hapus, riwayat impor
├── network/
│   └── index.php            # Dashboard gangguan jaringan per ruangan
├── reports/
│   ├── index.php            # Laporan & analitik manajerial
│   ├── sla.php              # Laporan SLA bulanan
│   └── export.php           # Export PDF (domPDF) & CSV
├── settings/
│   └── index.php            # Pengaturan SLA, email, WhatsApp, cron
├── docs/
│   ├── index.php            # Portal dokumentasi + halaman baca (TOC drawer)
│   ├── download.php         # Unduh PDF / tampilkan gambar (aman, terproteksi)
│   └── contoh-xml.php       # Unduh template XML untuk admin
├── index.php                # Entry point → dashboard / SSO redirect
├── dashboard.php            # Beranda panduan (hero, kartu dokumentasi, alur, SOP)
├── tickets.php              # Tracking & riwayat tiket
├── faq.php                  # FAQ / Knowledge Base (karyawan)
├── notifications.php        # Notification Center in-app
├── demo-login.php           # Login demo (DEV_MODE saja)
├── logout.php               # Keluar (hapus session lokal)
└── profile.php              # Profil user (dari session + tabel users)
```

---

## Instalasi

1. Copy konfigurasi:
   ```bash
   cp config/config.example.php config/config.php
   ```
   Isi `DB_HOST`, `DB_NAME` (database helpdesk), `DB_USER`, `DB_PASS`,
   serta `USERS_DB_NAME` (database tempat tabel `users` berada — satu mesin, database berbeda).
2. Import database:
   ```bash
   mysql -u root -p lju_helpdesk < database/schema.sql
   ```
3. Pastikan folder `uploads/tickets/` dan `library/dompdf/lib/fonts` writable oleh web server
   (`chmod 755` / `chown www-data`).
4. Install **domPDF manual** (untuk export PDF): lihat `library/dompdf/README.md`.
   Tanpa domPDF, menu export otomatis menampilkan preview siap cetak.
5. Set `DEV_MODE = false` untuk production, `true` hanya untuk development lokal.
6. Arahkan domain `helpdesk.lju.co.id` ke folder ini (document root).
7. Atur cron SLA tiap 10 menit (token ada di menu **Pengaturan**):
   ```bash
   */10 * * * * curl -s "https://helpdesk.lju.co.id/cron/sla.php?token=TOKEN" > /dev/null
   ```
8. Buka **Pengaturan** → isi SMTP email & WhatsApp API (opsional) → klik **Kirim Uji**.
9. **Dokumentasi & SOP** — pastikan folder `uploads/docs/` ada dan writable:
   ```bash
   mkdir -p uploads/docs && chmod 755 uploads/docs
   ```
   Bila melakukan upgrade (bukan instalasi baru), jalankan migrasi:
   ```bash
   mysql -u lju_helpdesk -p lju_helpdesk < database/migration_batch8.sql
   mysql -u lju_helpdesk -p lju_helpdesk < database/migration_batch9.sql   # modul SOP
   mysql -u lju_helpdesk -p lju_helpdesk < database/migration_batch10.sql  # FAQ per aplikasi
   ```
   Lalu (opsional) isi data contoh agar portal tidak kosong:
   ```bash
   cp -r database/seed/docs/files/manual-project-management uploads/docs/
   mysql -u lju_helpdesk -p lju_helpdesk < database/seed/docs/seed.sql
   mysql -u lju_helpdesk -p lju_helpdesk < database/seed/faq/faq_apps.sql   # 107 FAQ per aplikasi
   ```
10. Verifikasi hasil instalasi melalui **`https://helpdesk.lju.co.id/install-check.php`**
    (tanpa login/DB) — lalu hapus file tersebut setelah aplikasi normal.

---

## Roadmap Batch (dikerjakan bertahap, berhenti per batch untuk konfirmasi)

| Batch | Modul | Status |
|-------|-------|--------|
| **1** | **Fondasi** — Config, SSO session, layout, schema DB, dashboard skeleton, profil, README | ✅ Selesai |
| **2** | **Employee Portal** — Buat tiket, tracking, riwayat, komunikasi, upload lampiran, rating, FAQ | ✅ Selesai |
| **3** | **Ticket Management** — Assignment, prioritas, status, eskalasi, internal notes, transfer, reopen, history, SLA | ✅ Selesai |
| **4** | **Network & Internet Complaint** — Modul khusus jaringan, lokasi/ruangan, hasil pemeriksaan, perangkat, riwayat per ruangan | ✅ Selesai |
| **5** | **SLA & Escalation + Notification Center** — SLA otomatis, peringatan, notifikasi in-app/email/WA | ✅ Selesai |
| **6** | **Reporting & Analytics + domPDF** — Dashboard manajerial, laporan SLA, export PDF (domPDF manual) | ✅ Selesai |
| **8** | **Dokumentasi Aplikasi & SOP** — panduan online + TOC drawer, unduh PDF, impor XML/ZIP, tampilan baru | ✅ Selesai |
| **9** | **Modul SOP** — kelola SOP (nomor, status, masa berlaku, tinjau ulang), halaman SOP pengguna, tanda baca, pengingat wajib baca | ✅ Selesai |
| **10** | **FAQ per Aplikasi** — kategori hierarkis (Aplikasi Perusahaan → 11 sub-aplikasi), 107 artikel FAQ, pencarian & halaman detail | ✅ Selesai |
| ~~7~~ | ~~Network Monitoring MikroTik~~ — dihapus atas permintaan (diganti Batch 8) | ❌ Dihapus |

**Status: Batch 1–6 + Batch 8 + Batch 9 + Batch 10 selesai** (A–H terpenuhi; modul MikroTik dihapus). Langkah selanjutnya:
konfigurasi server, isi `config/config.php`, import database + `migration_batch8.sql` + `migration_batch9.sql` + `migration_batch10.sql`, install domPDF manual,
aktifkan cron SLA, impor dokumentasi pertama, lalu uji di https://helpdesk.lju.co.id.

---

## Daftar Fitur Lengkap & Status

### A. Employee Portal (Portal Karyawan)
| Fitur | Keterangan | Status |
|-------|------------|--------|
| Dashboard karyawan | Ringkasan tiket yang dibuat | ✅ Batch 1 (skeleton, data real) |
| Buat tiket baru | Formulir pengaduan / permintaan bantuan | ✅ Batch 2 (`tickets/create.php`) |
| Tracking tiket | Memantau status penanganan | ✅ Batch 2 (`tickets.php` + `tickets/view.php`) |
| Riwayat pengaduan | Daftar seluruh tiket sebelumnya | ✅ Batch 2 (filter status/kategori/cari + pagination) |
| Komunikasi tiket | Percakapan pelapor ↔ petugas IT | ✅ Batch 2 (komentar + catatan internal IT) |
| Upload lampiran | Foto, screenshot, video, dokumen | ✅ Batch 2 (maks 10 MB/file, validasi ekstensi) |
| Rating layanan | Penilaian setelah tiket selesai | ✅ Batch 2 (1–5 bintang + komentar) |
| FAQ / Knowledge Base | Panduan masalah umum | ✅ Batch 2 (`faq.php`) |
| Kelola FAQ | Tambah/ubah/publikasi/hapus artikel oleh tim IT | ✅ Batch 2 (`admin/faq.php`) |

Kategori pengaduan: Internet & jaringan, Aplikasi perusahaan, Komputer & laptop, Printer & scanner,
Email perusahaan, Akun & akses pengguna, Perangkat keras, Permintaan instalasi aplikasi, Layanan IT lainnya.

### B. Ticket Management (Manajemen Tiket)
| Fitur | Keterangan | Status |
|-------|------------|--------|
| Ticket Number | Nomor tiket otomatis (`LJU-YYYYMMDD-XXXX`) | ✅ Batch 2 |
| Ticket Assignment | Penugasan ke petugas | ✅ Batch 3 (panel IT + bulk assign) |
| Ticket Priority | Low, Medium, High, Critical | ✅ Batch 2 dipilih pelapor · Batch 3 diubah IT (SLA dihitung ulang) |
| Ticket Status | Open, Assigned, In Progress, Waiting User, Resolved, Closed | ✅ Batch 3 (transisi + timestamp + notifikasi) |
| Ticket Escalation | Eskalasi ke penanggung jawab berikutnya | ✅ Batch 3 manual · Batch 5 eskalasi otomatis saat SLA terlewati |
| Internal Notes | Catatan internal petugas | ✅ Batch 2 komentar internal · Batch 3 tercatat di riwayat |
| Ticket Transfer | Pindah antar petugas | ✅ Batch 3 (wajib alasan) |
| Ticket Reopen | Buka kembali tiket belum tuntas | ✅ Batch 3 (oleh IT maupun pelapor) |
| Ticket History | Riwayat aktivitas tiket | ✅ Batch 3 (timeline semua perubahan) |
| SLA Monitoring | Target waktu penyelesaian | ✅ Batch 5 (peringatan H-60mnt, eskalasi otomatis, laporan bulanan) |

> **Resolved vs Closed:** *Resolved* = petugas menyatakan masalah selesai.
> *Closed* = penyelesaian dikonfirmasi pelapor / ditutup sesuai kebijakan.

### C. Network & Internet Complaint
| Fitur | Status |
|-------|--------|
| Pelaporan internet lambat / terputus / WiFi / LAN / tidak stabil | ✅ Batch 4 (7 jenis gangguan) |
| Gangguan akses aplikasi internal | ✅ Batch 4 |
| Identifikasi lokasi gangguan (ruangan) | ✅ Batch 4 (master `rooms` 10 ruangan + lokasi bebas) |
| Hasil pemeriksaan teknisi | ✅ Batch 4 (hasil + tindakan + checklist uji) |
| Perangkat jaringan bermasalah | ✅ Batch 4 (8 jenis perangkat) |
| Riwayat gangguan per ruangan | ✅ Batch 4 (`network/index.php` + filter ruangan) |

### D. SLA & Escalation Management
| Prioritas | Contoh gangguan | Respons awal | Target penyelesaian |
|-----------|-----------------|--------------|---------------------|
| Critical | Internet seluruh kantor mati | 15 menit | 2 jam |
| High | Aplikasi utama tidak dapat diakses | 30 menit | 4 jam |
| Medium | Internet satu ruangan bermasalah | 2 jam | 1 hari kerja |
| Low | Permintaan instalasi aplikasi | 4 jam | 3 hari kerja |

Fitur: penghitungan SLA otomatis ✅, peringatan mendekati batas ✅, notifikasi melewati SLA ✅,
eskalasi otomatis ✅, laporan pencapaian SLA/bulan ✅ (`reports/sla.php`), rata-rata respons & penyelesaian ✅.

### E. Notification Center
Notifikasi in-app ✅, email perusahaan ✅ (SMTP native / `mail()`), WhatsApp ✅ (API gateway Fonnte-compatible)
untuk: tiket baru, ditugaskan, status berubah, prioritas berubah, komentar, tiket selesai, melewati SLA, eskalasi.
Pengaturan kanal + uji kirim ada di menu **Pengaturan**; log pengiriman tersimpan di `notification_logs`.

### F. Reporting & Analytics
Total tiket ✅, tiket terbuka ✅, tiket selesai ✅, melewati SLA ✅, per kategori ✅, per ruangan ✅,
kinerja petugas ✅, rata-rata penyelesaian ✅, kepuasan pengguna ✅, tren harian ✅,
export PDF domPDF ✅ (`reports/export.php`) + export CSV untuk Excel ✅.

### G. Dokumentasi Aplikasi & SOP (Panduan Online + PDF) — Batch 8
| Fitur | Keterangan | Status |
|-------|------------|--------|
| Portal dokumentasi | Kartu panduan per kategori + pencarian isi (judul, ringkasan, dan isi bab) | ✅ `docs/index.php` |
| Baca online | Halaman baca bersih, sampul, metadata versi/pemilik, estimasi waktu baca | ✅ |
| TOC drawer | Daftar isi melayang: kolom tetap di desktop, **drawer** di layar kecil, penanda bab aktif + progress bar | ✅ `assets/js/app.js` |
| Unduh PDF | Paket PDF per dokumen, penghitung unduhan, tautan cepat "Dokumentasi Offline" | ✅ `docs/download.php` |
| Impor XML | Admin mengunggah `document.xml` (+ gambar & PDF terpisah) **atau** satu paket `.zip` | ✅ `admin/docs.php` |
| Gambar pendukung | Disimpan di `uploads/docs/<slug>/`, dirujuk otomatis dari isi XML | ✅ |
| Sanitasi HTML | Whitelist tag/atribut saat impor; script/iframe/style dibuang | ✅ `docs_sanitize_html()` |
| Riwayat impor | Audit setiap impor (berhasil/gagal, jumlah bab/gambar/PDF) | ✅ tabel `document_imports` |
| Penerbitan | Terbitkan/sembunyikan dokumen, hapus beserta berkasnya (admin) | ✅ |
| Statistik | Jumlah dokumen, bab, unduhan, dan pembacaan harian | ✅ tabel `document_views` |
| Contoh XML | Tombol **Unduh contoh XML** (panduan) dan **Contoh XML SOP** di halaman impor | ✅ `docs/contoh-xml.php` |

#### G2. Modul SOP (Batch 9)
| Fitur | Keterangan | Status |
|-------|------------|--------|
| Halaman SOP pengguna | Daftar SOP: cari, saring status (Berlaku/Revisi/Dicabut), kartu bernomor SOP | ✅ `docs/sop.php` |
| SOP di Panduan & SOP | Modul **SOP Digital LJU** di portal panduan + tautan hero, statistik, dan 3 SOP teratas | ✅ `docs/index.php` |
| Halaman baca SOP | TOC drawer, panel keberlakuan (nomor, status, mulai berlaku, tinjau ulang, pemilik), unduh PDF, cetak | ✅ `docs/sop.php?doc=slug` |
| Tanda baca | Tombol "Saya sudah membaca & memahami" per pegawai, bisa dibatalkan, tampil di daftar & dashboard | ✅ tabel `document_acknowledgements` |
| Pengingat wajib baca | Banner dashboard + badge sidebar berisi jumlah SOP wajib yang belum ditandai | ✅ `dashboard.php`, `includes/sidebar.php` |
| Kelola SOP (IT) | Ubah tipe dokumen, nomor SOP, status, tanggal berlaku, jadwal tinjau, wajib-baca; ubah status cepat dari tabel | ✅ `admin/sop.php` |
| Jadwal tinjau | Penanda "Tinjau ≤ 60 hari" dan "Tinjau ulang terlambat" otomatis | ✅ `docs_sop_review_state()` |
| Kepatuhan | Daftar pegawai yang sudah menandai tiap SOP + total tanda baca | ✅ `admin/sop.php?edit=ID` |
| Impor XML SOP | Elemen `<type>sop</type>`, `<sop_number>`, `<sop_status>`, `<effective_date>`, `<review_date>`, `<mandatory>` | ✅ `includes/docs_import.php` |
| Panduan → SOP | Panduan lama bisa dijadikan SOP tanpa unggah ulang XML | ✅ `admin/sop.php#jadikan-sop` |

#### G3. FAQ per Aplikasi (Batch 10)
| Fitur | Keterangan | Status |
|-------|------------|--------|
| Kategori hierarkis | Kategori induk + sub-kategori per aplikasi (2 tingkat) pada tabel terpisah `faq_categories` | ✅ `database/migration_batch10.sql` |
| Sub-kategori aplikasi | Portal LJU, Presensi Online, Naskah Dinas, Pengarsipan, Webmail, Task Management, Pengadaan, SDM/HRD, Assessment, Helpdesk, Whistleblower — semuanya di bawah **Aplikasi Perusahaan** | ✅ 11 sub-kategori |
| Halaman FAQ publik | Hero + pencarian, kartu kategori per aplikasi (jumlah pertanyaan + alamat aplikasi), daftar pertanyaan per kategori, detail artikel dengan breadcrumb & pertanyaan terkait | ✅ `faq.php` |
| Isi artikel | Pertanyaan & jawaban dari `FAQ_Aplikasi_LJU.md` (104 pertanyaan) + 3 artikel kontak/dukungan = **107 artikel** | ✅ `database/seed/faq/faq_apps.sql` |
| Pencarian | Mencari pada judul, pertanyaan, isi, dan kata kunci; bisa dibatasi per kategori | ✅ `faq_list()` |
| Format jawaban | Penanda `**tebal**` dan URL otomatis menjadi tautan; seluruh teks di-escape (aman dari HTML/JS) | ✅ `faq_render_content()` |
| Impor idempoten | Setiap artikel punya `source_key` (`faq-app/<aplikasi>/<nomor>`) sehingga seed aman diulang tanpa duplikasi | ✅ `uq_faq_source` |
| Kelola FAQ (IT) | Pilih kategori induk/aplikasi (optgroup), field **Pertanyaan** terpisah dari judul internal, urutan, panel struktur kategori | ✅ `admin/faq.php` |
| Pemeriksaan instalasi | `install-check.php` memeriksa tabel `faq_categories`, kolom baru, dan jumlah artikel yang sudah berkategori | ✅ |

**Cara memasang:**
```bash
mysql -u lju_helpdesk -p lju_helpdesk < database/migration_batch10.sql   # tabel + kategori
mysql -u lju_helpdesk -p lju_helpdesk < database/seed/faq/faq_apps.sql   # 107 artikel FAQ
```

> Catatan: kategori aplikasi FAQ **tidak** dimasukkan ke tabel `categories` (kategori tiket) agar
> dropdown pembuatan tiket tetap bersih. Pratinjau desain tersedia di `preview/faq-v1.html`.

> **Modul Monitoring MikroTik (Batch 7) dihapus** beserta halaman, cron, konstanta, dan tabelnya.
> Tabel `mikrotik_*` di database lama boleh dibiarkan atau dihapus manual (lihat catatan di `migration_batch8.sql`).

### H. Tampilan (Design System v2)
Tema korporat biru navy mengikuti referensi: sidebar putih bergrup, topbar dengan breadcrumb + pencarian global
(Ctrl + K) + indikator status sistem, kartu bersudut lembut, tipografi Inter, dan hero gradient pada Beranda
Panduan. Seluruh komponen lama (tiket, jaringan, laporan, FAQ, pengaturan) otomatis mengikuti tema baru.

---

### Migrasi database (bila sudah pernah import schema lama)
- Batch 4 menambah tabel `rooms` + `network_checks` dan kolom `room_id`, `technician_action`, `checked_at`.
- Jalankan berurutan: `mysql -u user -p lju_helpdesk < database/migration_batch4.sql`, lalu `< database/migration_batch5.sql`, `< database/migration_batch8.sql`, `< database/migration_batch9.sql`, dan `< database/migration_batch10.sql` (Batch 6 hanya halaman laporan; Batch 7/MikroTik dihapus).
- Batch 8 menambah tabel `documents`, `document_sections`, `document_files`, `document_imports`, `document_views` + pengaturan portal dokumentasi.
- Batch 9 menambah kolom SOP pada `documents` (`doc_type`, `sop_number`, `sop_status`, `effective_date`, `review_date`, `is_mandatory`) dan tabel `document_acknowledgements` (tanda "sudah dibaca"). Migrasinya idempoten (kolom hanya ditambah bila belum ada).
- Batch 10 menambah tabel `faq_categories` (kategori FAQ hierarkis) dan kolom `faq_articles`: `faq_category_id`, `question`, `source_key` (unik, untuk impor idempoten), `sort_order`. Migrasi sekaligus mengisi 5 kategori induk + 11 sub-kategori aplikasi di bawah **Aplikasi Perusahaan** dan menautkan artikel lama. Data 107 artikel dimuat terpisah: `database/seed/faq/faq_apps.sql` (aman dijalankan berulang).
- Instalasi baru cukup import `database/schema.sql` (sudah lengkap).

---
## Changelog

### Batch 10 — FAQ per Aplikasi (2026-11-26)
- `database/schema.sql`: tabel baru `faq_categories` (hierarkis: `parent_id`, `slug` unik, `icon`, `description`, `app_url`, `sort_order`, `is_active`); `faq_articles` mendapat kolom `faq_category_id` (FK, ON DELETE SET NULL), `question`, `source_key` (unik `uq_faq_source`), dan `sort_order`.
- `database/migration_batch10.sql` (**baru**): migrasi idempoten untuk database lama — tabel `faq_categories`, kolom/indeks/FK baru (dijaga stored procedure sementara `lju_add_faq_column` + pengecekan `information_schema`), seed 5 kategori induk + 11 sub-kategori aplikasi di bawah **Aplikasi Perusahaan**, serta penautan artikel FAQ lama ke kategori baru.
- `database/seed/faq/faq_apps.sql` (**baru**): 107 artikel FAQ (104 pertanyaan dari `FAQ_Aplikasi_LJU.md` + 3 artikel kontak & dukungan) dengan `source_key` unik sehingga aman dijalankan berulang (`ON DUPLICATE KEY UPDATE`). Jawaban dipertahankan apa adanya; satu jawaban dilengkapi catatan batas unggah 25 MB untuk modul Dokumentasi & SOP.
- `includes/faq.php` (**baru**): helper `faq_categories_all()`, `faq_category_by_slug()`, `faq_category_parent()`, `faq_counts_by_category()`, `faq_list()`, `faq_get()`, `faq_record_view()`, `faq_portal_stats()`, `faq_popular()`, `faq_render_content()`, `faq_excerpt()`, `faq_keywords()`. Semua query dibungkus `try/catch` + `error_log`.
- `faq.php`: ditulis ulang — beranda FAQ dengan hero, pencarian, statistik, kartu sub-kategori per aplikasi di bawah **Aplikasi Perusahaan**, daftar pertanyaan untuk kategori induk tanpa sub-kategori, panel artikel populer, halaman `?kategori=slug`, hasil `?q=`, serta detail `?id=` dengan breadcrumb, pertanyaan terkait, dan kata kunci.
- `admin/faq.php`: dropdown **Kategori FAQ** berkelompok (optgroup induk → aplikasi), field **Pertanyaan** terpisah dari judul internal, field urutan, kategori wajib dipilih, panel **Struktur Kategori FAQ**, dan kolom tabel menampilkan jalur kategori (induk › aplikasi).
- `assets/css/app.css`: komponen baru `.faq-group`, `.faq-app-grid`/`.faq-app-card`, `.faq-row`, layout detail `.faq-layout`, panel samping, CTA, serta `.admin-cat-tree` (responsif ≤980px dan ≤720px).
- `install-check.php`: tabel `faq_categories` masuk daftar wajib, kolom baru `faq_articles` masuk daftar kritis, plus dua baris ringkasan (jumlah kategori & artikel yang sudah berkategori).
- `preview/faq-v1.html` (**baru**): pratinjau statis halaman FAQ, detail artikel, dan admin memakai CSS asli.
- `README.md`: bagian G3 (fitur FAQ per aplikasi), langkah migrasi/seed Batch 10, dan changelog ini.

### Perbaikan — Unggah PDF dokumentasi ditolak (2026-11-26)
- **Akar masalah 1:** `.htaccess` memaksa `php_value upload_max_filesize 10M` / `post_max_size 12M`, menimpa php.ini 25 MB di hosting. Blok pemaksa dihapus dan diganti komentar + contoh `.user.ini.example`.
- **Akar masalah 2:** `docs_import()` melewati lampiran dengan `continue` saat `$_FILES['error']` bukan `OK` (mis. `UPLOAD_ERR_INI_SIZE`), sehingga PDF 5 MB “hilang” tanpa pesan apa pun. Kini setiap berkas yang ditolak dicatat dan dilaporkan.
- **Akar masalah 3:** pesan “Token keamanan tidak valid” muncul saat total POST melampaui `post_max_size` (PHP mengosongkan `$_POST`/`$_FILES`). Ditambahkan `docs_post_overflow()`.
- `includes/docs_import.php`: helper baru `docs_upload_error_message()`, `docs_ini_bytes()`, `docs_effective_limit()`, `docs_post_overflow()`; batas per berkas kini `min(konstanta aplikasi, upload_max_filesize)`; PDF di dalam ZIP juga dicek ukuran & tanda tangannya (sebelumnya di-skip diam-diam).
- `admin/docs.php`: panel **Batas unggah server** (upload/post/zip) + peringatan bila `post_max_size` lebih kecil dari batas PDF; daftar berkas yang gagal diunggah beserta alasannya; angka di formulir memakai batas efektif, bukan angka konstanta.
- `install-check.php`: baris diagnostik `upload_max_filesize`, `post_max_size`, `Batas PDF dokumentasi`, `Batas gambar dokumentasi`, `max_file_uploads`, folder sementara + helper `upload_limit_bytes()`, `min_limit()`, `format_bytes()`.
- `README.md`: bagian **Gagal mengunggah PDF besar** dan penjelasan batas efektif.

### Batch 9 — Modul SOP (2026-11-26)
- `database/migration_batch9.sql`: migrasi idempoten (stored procedure sementara) untuk kolom SOP pada `documents` — `doc_type`, `sop_number`, `sop_status`, `effective_date`, `review_date`, `is_mandatory` — plus indeks `idx_documents_type` dan tabel `document_acknowledgements`.
- `database/schema.sql`: kolom SOP + tabel `document_acknowledgements` (total 19 tabel), aman untuk instalasi baru.
- `includes/docs.php`: helper SOP — `docs_types()`, `docs_is_sop()`, `docs_sop_statuses()`, `docs_sop_status()`, `docs_sop_review_state()` (penanda tinjau ≤ 60 hari / terlambat), `docs_sop_list()`, `docs_sop_stats()`, `docs_ack_record()`/`docs_ack_remove()`/`docs_ack_has()`/`docs_ack_map()`/`docs_ack_users()`, `docs_sop_save_meta()`, `docs_sop_pending_count()`. `docs_list()` kini menerima filter `type`.
- `docs/sop.php` (**baru**): halaman SOP pengguna — hero + statistik, saring status, kartu SOP dengan nomor/status/penanda wajib-baca, halaman baca memakai TOC drawer, panel keberlakuan, unduh PDF, tombol **Saya sudah membaca & memahami SOP**.
- `admin/sop.php` (**baru**): Kelola SOP untuk IT — statistik, tabel SOP (ubah status cepat, terbitkan/sembunyikan), form metadata (tipe, nomor, status, tanggal berlaku, jadwal tinjau, wajib-baca), daftar pegawai yang sudah menandai, dan konversi panduan lama menjadi SOP.
- `docs/index.php`: portal panduan kini hanya menampilkan `doc_type = panduan`; ditambah modul **SOP Digital LJU** (statistik, 3 SOP berlaku teratas, status tanda baca) menggantikan banner SOP statis.
- `dashboard.php`: banner SOP dinamis — bila ada SOP wajib yang belum dibaca, tampil daftar cepat beserta tautan baca.
- `includes/sidebar.php`: menu baru **SOP Digital** (badge = jumlah SOP wajib belum dibaca) dan **Kelola SOP** untuk tim IT; badge panduan kini menghitung panduan saja.
- `admin/docs.php`: form impor menerima tipe dokumen + metadata SOP, dua tombol contoh XML (panduan & SOP), tabel menampilkan badge tipe, dan contoh XML di dokumentasi diperluas.
- `includes/docs_import.php`: membaca `<type>`, `<sop_number>`, `<sop_status>`, `<effective_date>`, `<review_date>`, `<mandatory>`; metadata SOP lama dipertahankan bila elemen dikosongkan (`COALESCE`).
- `docs/contoh-xml.php`: `?type=sop` menghasilkan template XML SOP lengkap dengan tanggal otomatis.
- `assets/css/app.css`: komponen SOP — modul SOP di portal, daftar `.sop-row`, kartu SOP, panel keberlakuan, blok tanda baca, tag wajib/tinjau, responsif.
- `database/seed/docs/seed.sql`: SOP contoh ditandai `doc_type = sop` + nomor/status/masa berlaku, dan tambahan SOP kedua berisi tabel batas waktu respons.
- `install-check.php`: pemeriksaan tabel `document_acknowledgements` serta kolom SOP pada `documents`.
- `README.md`: bagian G2 (fitur SOP), format XML SOP, migrasi Batch 9, dan changelog ini.

### Batch 1 — Fondasi (2026-11-26)
- `config/config.example.php` + `config/config.php`: konfigurasi DB helpdesk & DB users, DEV_MODE, URL logo/avatar.
- `includes/session.php`: SSO session `LJU_APPS` (domain `.lju.co.id`), redirect ke Portal SSO.
- `includes/db.php`: koneksi PDO ke database helpdesk dan database `users` (satu mesin).
- `includes/auth.php`: refresh session dari tabel `users`, helper role IT (`admin` / `division = IT`), `avatar_url()` + fallback inisial, mapping Nama Bidang / Nama Divisi.
- `includes/functions.php`: escaping, CSRF, format tanggal, badge status/prioritas.
- `includes/header.php`, `sidebar.php`, `footer.php`: layout clean & elegan, responsif.
- `assets/css/app.css`, `assets/js/app.js`: stylesheet + JS vanilla (tanpa framework/CDN wajib).
- `database/schema.sql`: tabel `categories`, `tickets`, `ticket_comments`, `ticket_attachments`, `ticket_history`, `notifications`, `faq_articles`, `sla_policies`, `it_staff`, `system_settings`, `rooms`, `network_checks`, `notification_logs`, `documents`, `document_sections`, `document_files`, `document_imports`, `document_views` + seed kategori, SLA, FAQ contoh.
- `index.php`, `dashboard.php`, `profile.php`, `demo-login.php`, `logout.php`: halaman Batch 1.
- `.htaccess`, `.gitignore`, `uploads/tickets/.gitkeep`, `library/dompdf/.gitkeep` (placeholder domPDF manual).

### Batch 6 — Reporting & Analytics + domPDF (2026-11-26)
- `includes/reports.php`: query agregasi laporan — `report_summary()`, `report_by_category()`, `report_by_priority()`, `report_by_officer()`, `report_by_room()`, `report_daily()`, `report_ratings()`, `report_fmt_minutes()`.
- `includes/pdf.php`: integrasi **domPDF manual** (tanpa Composer) — `dompdf_available()`, `render_pdf()`, `render_report_html()` (template A4 dengan kop logo LJU, KPI, tabel, footer).
- `reports/index.php`: dashboard analitik — 7 kartu KPI, grafik tren harian (CSS-only, tanpa library), distribusi kepuasan bintang, tabel per kategori & prioritas, gangguan jaringan per ruangan, kinerja petugas IT, filter periode (hari ini/minggu/bulan/bulan lalu/tahun/kustom).
- `reports/export.php`: export **PDF** (ringkasan, SLA, jaringan) dan **CSV** daftar tiket (UTF-8 BOM, siap Excel). Bila domPDF belum terpasang, otomatis tampil **preview siap cetak** dengan tombol Cetak browser.
- `library/dompdf/README.md`: panduan instalasi domPDF manual (unduh rilis → ekstrak → uji).
- `assets/css/app.css`: komponen grafik batang, legenda, bar preview PDF.

### Batch 5 — SLA & Escalation + Notification Center (2026-11-26)
- `includes/settings.php`: `get_settings()`, `setting()`, `setting_bool()`, `save_settings()` — pengaturan berbasis tabel `system_settings`.
- `includes/notifier.php`: Notification Center multi-kanal — `notify_user_channels()` (in-app selalu; email & WhatsApp bila diaktifkan), `notify_it_team_channels()`, `send_email_smtp()` (SMTP native STARTTLS/SSL/auth, fallback `mail()`), `send_whatsapp_api()` (Fonnte-compatible), template email HTML, `notifier_log()`.
- `includes/sla.php`: mesin SLA — `sla_targets()`, `run_sla_monitor()` (peringatan H-60 menit, penandaan pelanggaran, eskalasi otomatis naik prioritas, auto-close tiket Resolved), `sla_report_stats()`.
- `cron/sla.php`: endpoint cron (CLI atau `?token=`), dijadwalkan tiap 10 menit.
- `settings/index.php`: pengaturan SLA per prioritas (respons & penyelesaian), ambang peringatan, maksimal eskalasi otomatis, auto-close, SMTP email + tombol **uji kirim**, WhatsApp API + **uji kirim**, token cron, dan log 15 pengiriman terakhir.
- `reports/sla.php`: laporan SLA bulanan — total, selesai, melewati SLA, % kepatuhan, rata-rata respons & penyelesaian, kepatuhan per prioritas, kinerja petugas, daftar tiket terlambat.
- `tickets/view.php`: baris **Target Respons** (tepat waktu/terlambat) dan **Target Penyelesaian** + badge SLA terlewati & jumlah eskalasi otomatis.
- `database/migration_batch5.sql`: migrasi kolom SLA, kanal notifikasi, `notification_logs`, pengaturan baru, dan pengisian target respons tiket lama.
- `.htaccess` diperkuat: blokir akses langsung ke `config/`, `includes/`, `database/`, `library/`, file `.sql`, serta header keamanan dasar.

### Batch 4 — Network & Internet Complaint (2026-11-26)
- `database/schema.sql`: tabel baru `rooms` (10 ruangan contoh) + `network_checks` (checklist pemeriksaan); kolom baru pada `tickets` = `room_id`, `technician_action`, `checked_at`.
- `database/migration_batch4.sql`: migrasi untuk database yang sudah berjalan dari Batch 1–3 (termasuk pengisian `room_id` tiket lama berdasarkan nama ruangan).
- `includes/network.php`: `network_types()`, `network_check_types()`, `network_device_types()`, `get_rooms()`, `room_label()`, `network_summary_by_room()`, `network_summary_by_type()`, `network_tickets_by_room()`, `add_network_check()`, `save_technician_result()`.
- `network/index.php`: dashboard gangguan jaringan — kartu statistik, grafik bar sebaran per ruangan & per jenis gangguan, chip ruangan (klik untuk riwayat), filter periode 7/30/90/365 hari. Karyawan hanya melihat data miliknya, tim IT melihat seluruh kantor.
- `tickets/create.php`: kategori jaringan memakai **dropdown ruangan** + isian lokasi bebas + **perangkat yang diduga bermasalah**; mendukung prasetel `?network=1`.
- `tickets/view.php`: kartu **Penanganan Jaringan** — hasil pemeriksaan + tindakan perbaikan, checklist pemeriksaan (ping/speedtest/sinyal WiFi/port LAN/perangkat), form input tim IT, `checked_at` otomatis, notifikasi ke pelapor.
- `dashboard.php`: kartu ringkasan gangguan jaringan 30 hari (total, aktif, ruangan terdampak, ruangan terbanyak).

### Batch 3 — Ticket Management (2026-11-26)
- `includes/ticket_actions.php`: pusat logika manajemen tiket — `change_ticket_status()`, `change_ticket_priority()`, `assign_ticket()`, `transfer_ticket()`, `escalate_ticket()`, `reopen_ticket()`, `get_it_staff()`, `get_ticket()`. Semua aksi mencatat `ticket_history` dan mengirim notifikasi in-app.
- `admin/tickets.php`: meja kerja tim IT — kartu statistik (Open/Assigned/In Progress/Waiting User/Melewati SLA/Belum ditugaskan), filter (status, prioritas, petugas, kategori, SLA, pencarian), urutan otomatis prioritas+kritis, aksi massal (tugaskan / ubah status / ubah prioritas), pagination.
- `tickets/view.php`: panel **Aksi Tim IT** (tugaskan, ubah status, ubah prioritas, transfer + alasan, eskalasi, reopen) dan panel **Konfirmasi Penyelesaian** untuk pelapor (tutup tiket setelah Resolved / buka kembali bila masih bermasalah).
- Visual SLA: `sla_state()` + `sla_badge()` — badge "Sisa 3j 20m" / "Lewat 1j 5m" di daftar dan detail tiket.
- `notifications.php` + badge notifikasi di topbar + menu sidebar Notifikasi (tandai dibaca, hapus, buka tautan tiket).
- Timestamp otomatis: `responded_at` saat assigned/in_progress, `resolved_at`, `closed_at`, dan reset saat reopen.

### Batch 2 — Employee Portal (2026-11-26)
- `includes/ticket.php`: generator nomor tiket `LJU-YYYYMMDD-XXXX`, pencatat history, notifikasi in-app (ke pelapor & tim IT), upload lampiran (validasi ekstensi/size, simpan di `uploads/tickets/`), hitung SLA due dari `sla_policies`.
- `tickets/create.php`: form buat tiket (kategori, judul, deskripsi, prioritas, field jaringan kondisional untuk kategori network, upload lampiran), CSRF + validasi, notifikasi ke tim IT.
- `tickets.php`: daftar/tracking tiket saya (tim IT: semua tiket) dengan filter status/kategori/pencarian + pagination.
- `tickets/view.php`: detail tiket, lampiran (download + upload tambahan), komunikasi komentar (internal notes hanya untuk IT), rating layanan 1–5 setelah Resolved/Closed, timeline riwayat penanganan. Proteksi akses: hanya pemilik tiket atau tim IT.
- `faq.php`: daftar + pencarian + detail artikel Knowledge Base (counter views).
- `admin/faq.php`: pengelolaan artikel FAQ oleh tim IT (tambah/ubah/publikasi/hapus).
- `includes/url.php`: `app_base_url()` + `url()`/`asset()` — path & redirect tetap benar dari subfolder (`tickets/`, `admin/`).
- `includes/db.php` diperbaiki: `pdo_connect()` mengembalikan `null` bila gagal (tidak lagi `die()`), sehingga koneksi opsional DB users benar-benar opsional.
- Filter user aktif bersifat opsional (`users_active_condition()`): aplikasi tetap berjalan bila tabel `users` tidak punya kolom `is_active`.
- `assets/css/app.css`: komponen Batch 2 (kartu tiket, percakapan, timeline riwayat, lampiran, rating bintang, FAQ list, responsif mobile).
- `uploads/tickets/.htaccess`: blokir eksekusi script di folder lampiran.

### Batch 8 — Dokumentasi & SOP + Tampilan Baru (2026-11-26)
- **Modul Monitoring MikroTik dihapus**: `monitoring/`, `includes/mikrotik.php`, `cron/mikrotik.php`,
  kartu dashboard, menu sidebar, konstanta `MIKROTIK_*`/`ENCRYPT_KEY`, serta tabel `mikrotik_*` dari `schema.sql`
  (tabel lama di DB produksi boleh dibiarkan — lihat `migration_batch8.sql`).
- `includes/docs.php`: query dokumen & daftar isi, statistik, `docs_sanitize_html()` (whitelist tag/atribut),
  helper ukuran file, estimasi waktu baca, daftar "paling banyak dibaca".
- `includes/docs_import.php`: impor `.xml` atau `.zip` (document.xml + gambar + PDF), penamaan file aman,
  validasi tanda tangan PDF, proteksi zip-slip, transaksi database + audit ke `document_imports`.
- `docs/index.php`: portal dokumentasi (hero, pencarian isi, kartu per kategori, alur cepat, banner SOP,
  bantuan & unduhan) + halaman baca dengan **TOC drawer**, penanda bab aktif, progress bar, versi cetak.
- `docs/download.php`: unduhan PDF (penghitung unduhan) & pratinjau gambar; validasi path di dalam
  `uploads/docs` dan hanya dokumen terbit (admin boleh melihat draf).
- `admin/docs.php`: impor XML/ZIP, override metadata, mode *ganti isi dokumen*, terbitkan/sembunyikan,
  hapus dokumen beserta berkas, riwayat impor, pengaturan judul portal.
- `docs/contoh-xml.php`: unduh template XML agar admin punya acuan struktur.
- `dashboard.php`: diubah menjadi **Beranda Panduan** mengikuti referensi desain (hero + pencarian,
  statistik dokumentasi, kartu aplikasi, alur 4 langkah, banner SOP, pusat bantuan, unduhan offline),
  dengan ringkasan tiket & operasional IT tetap tersedia.
- **Design System v2** (`assets/css/app.css`): sidebar putih bergrup, topbar breadcrumb + pencarian global
  (Ctrl + K) + indikator status sistem, kartu sudut lembut, tipografi Inter, tombol/pil/badge baru,
  footer navy, responsif penuh; seluruh halaman lama otomatis mengikuti tema.
- `assets/js/app.js`: drawer TOC (mobile), penanda bab aktif + progress, shortcut Ctrl/Cmd + K,
  konfirmasi aksi destruktif, auto-hide notifikasi sukses.
- `database/migration_batch8.sql` + tabel baru di `schema.sql`: `documents`, `document_sections`,
  `document_files`, `document_imports`, `document_views`.
- `database/seed/docs/`: data contoh (2 dokumen, 9 bab, gambar, dan PDF contoh) + panduan pemasangan.

---

## Format XML Dokumentasi (untuk Admin)

Admin mengimpor panduan dari menu **Kelola Dokumentasi → Impor Dokumentasi**. Dua cara:

1. **Satu paket `.zip`** berisi `document.xml` + folder gambar + file PDF (paling praktis).
2. **File `.xml`** lalu pilih gambar dan PDF pada kolom unggahan terpisah.

Contoh lengkap bisa diunduh langsung dari halaman impor (**Unduh contoh XML**) atau dilihat di
`docs/contoh-xml.php`.

```xml
<?xml version="1.0" encoding="UTF-8"?>
<document>
  <meta>
    <slug>manual-project-management</slug>
    <title>Manual Project Management System</title>
    <subtitle>Panduan Proyek &amp; Tugas</subtitle>
    <summary>Ringkasan singkat dokumen.</summary>
    <version>v2.4 (2025 Teknis)</version>
    <category>operasional</category>     <!-- operasional | administrasi | teknis -->
    <badge>Aktif Digunakan</badge>
    <audience>Seluruh Pegawai</audience>
    <owner>Tim Transformasi Digital</owner>
    <cover>cover.png</cover>
  </meta>
  <sections>
    <section number="1" level="1" title="Pengenalan">
      <body><![CDATA[
        <p>Panduan singkat modul…</p>
        <img src="gambar-1.png" alt="Dasbor" />
      ]]></body>
    </section>
    <section number="1.1" level="2" title="Membuat Proyek Baru">
      <body><![CDATA[ <ol><li>Buka menu Proyek</li><li>Klik “Proyek Baru”</li></ol> ]]></body>
    </section>
  </sections>
  <files>
    <pdf file="manual-lengkap.pdf" caption="Manual Lengkap Semua Modul" />
  </files>
</document>
```

**Bila dokumen yang diimpor adalah SOP**, tambahkan metadata berikut di dalam `<meta>`
(semua opsional kecuali `<type>`):

```xml
  <meta>
    <slug>sop-penggunaan-email-dinas</slug>
    <title>SOP Penggunaan Email Dinas</title>
    <category>teknis</category>
    <type>sop</type>                          <!-- panduan | sop -->
    <sop_number>SOP/IT/012</sop_number>
    <sop_status>berlaku</sop_status>          <!-- draf | berlaku | direvisi | dicabut -->
    <effective_date>2026-01-02</effective_date>
    <review_date>2027-01-02</review_date>
    <mandatory>1</mandatory>                  <!-- 1 = wajib dibaca seluruh pengguna -->
  </meta>
```

Template siap pakai bisa diunduh dari halaman impor: tombol **Contoh XML Panduan** dan **Contoh XML SOP**.

**Aturan penting**

| Bagian | Keterangan |
|--------|------------|
| `<slug>` | Opsional; otomatis dari judul. Jika bentrok, sistem menambah akhiran angka. |
| `level` | `1` = bab, `2` = sub-bab, `3` = sub-sub-bab (mempengaruhi indentasi TOC). |
| `number` | Nomor tampil di TOC (mis. `2.1`). Kosongkan untuk penomoran otomatis. |
| `<body>` | HTML sederhana. Tag diizinkan: p, br, ul/ol/li, h2–h6, table, img, a, strong, em, pre, code, blockquote, figure, dl. Script/iframe/style otomatis dibuang. |
| `<img src>` | Cukup nama file; sistem menulis ulang menjadi `uploads/docs/<slug>/<nama>`. |
| `<pdf file>` | Nama file PDF yang diunggah. `caption` menjadi label tombol unduh. |
| `<type>` | `panduan` (default) atau `sop`. SOP otomatis muncul di halaman **SOP Digital** dan dapat diwajibkan baca. |
| `<sop_status>` | `draf`, `berlaku`, `direvisi`, atau `dicabut`. Status asing otomatis dianggap `berlaku`. |
| `<review_date>` | Jadwal tinjau ulang; sistem menandai SOP yang mendekati (≤ 60 hari) atau melewati jadwal. |
| Mode **Ganti isi dokumen** | Slug tetap dipertahankan agar tautan lama tidak rusak. Metadata SOP lama tidak dihapus bila elemennya dikosongkan. |

**Batas ukuran** (default di `includes/constants.php`, boleh di-*override* dari `config/config.php`):
paket XML/ZIP **20 MB**, satu PDF **25 MB**, satu gambar **5 MB**.

Batas **efektif** = nilai terkecil antara konstanta aplikasi dan `upload_max_filesize` pada php.ini.
Formulir impor menampilkan angka efektif ini, dan `install-check.php` membandingkan keduanya.
Bila ingin PDF lebih besar, naikkan konstanta **dan** `upload_max_filesize`/`post_max_size`.

---

## Troubleshooting (Production)

### `Call to undefined function is_it()` / `current_user()`
Penyebab: `includes/session.php` lama tidak memuat `includes/auth.php`, sehingga helper auth belum tersedia saat `dashboard.php`, `tickets.php`, atau `profile.php` dieksekusi.

Perbaikan (sudah ada di repo, cukup upload ulang):
- `includes/session.php` memuat `auth.php` setelah autentikasi berhasil → `$pdo`, `$usersPdo`, `current_user()`, `is_it()`, `e()` selalu tersedia.
- `includes/auth.php` memuat `db.php` + `url.php` + `functions.php`.
- `tickets/create.php` memuat `notifier.php` (fungsi `notify_it_team_channels()`).

### Halaman putih / HTTP ERROR 500
1. Buka `https://helpdesk.lju.co.id/install-check.php` — diagnostik **tanpa login dan tanpa database**.
   Memeriksa: versi PHP & ekstensi, keberadaan file wajib, isi `config/config.php`, konstanta wajib,
   koneksi kedua database, kelengkapan **tabel & kolom** per batch, folder `uploads/`, domPDF, session.
2. Jika masih 500, kirim 10 baris terakhir `error_log` (folder aplikasi atau **Error Log** cPanel).
3. **Hapus `install-check.php` setelah aplikasi normal.**
   File ini tidak menampilkan password atau kunci, tetapi membuka nama database/server — cukup untuk
   proses go-live saja.

### `Unknown column ...` / tabel tidak ada
Migrasi belum dijalankan. Cek bagian *Migrasi database* dan jalankan `migration_batch4.sql`,
`migration_batch5.sql`, `migration_batch8.sql` berurutan (Batch 7/MikroTik tidak dipakai lagi). `install-check.php` menampilkan daftar tabel
dan kolom yang masih kurang beserta batch asalnya.

### Gagal mengunggah PDF besar (mis. 5 MB) padahal php.ini 25 MB
Penyebab paling sering: `php_value` di `.htaccess` **menimpa** php.ini. Versi lama repo ini memaksa
`upload_max_filesize 10M` / `post_max_size 12M`, sehingga batas 25 MB di hosting tidak pernah berlaku.

Perbaikan yang sudah diterapkan:
1. Blok pemaksa di `.htaccess` dihapus (sekarang hanya berupa komentar).
2. Tersedia `.user.ini.example` (untuk PHP-FPM/LiteSpeed) — salin menjadi `.user.ini` lalu sesuaikan.
3. `install-check.php` menampilkan **batas efektif** PDF/gambar, `upload_max_filesize`, `post_max_size`,
   `max_file_uploads`, dan folder sementara.
4. Lampiran yang ditolak server **tidak lagi dilewati diam-diam** — muncul daftar berkas + alasannya.
5. Total unggahan yang melebihi `post_max_size` kini dilaporkan sebagai masalah ukuran,
   bukan "Token keamanan tidak valid".

Langkah periksa di server:
1. Buka `/install-check.php`, lihat baris `upload_max_filesize`, `post_max_size`, dan `Batas PDF dokumentasi`.
2. Bila `upload_max_filesize` masih kecil → atur di `.user.ini` (PHP-FPM) atau panel hosting.
3. `post_max_size` sebaiknya ≥ 2× `upload_max_filesize` karena ZIP + lampiran dikirim satu POST.

### `Undefined constant` setelah update kode
`config/config.php` di server lebih lama dari `config/config.example.php`. `includes/constants.php`
sudah mengisi default untuk konstanta yang belum ada, tetapi bila konstanta **database** yang hilang
(`DB_*`, `USERS_DB_*`) aplikasi akan menampilkan pesan yang menyebut nama konstanta tersebut —
lengkapi dari `config/config.example.php`.

### Impor dokumentasi gagal
| Pesan | Penyebab & solusi |
|-------|-------------------|
| `Ekstensi PHP zip tidak tersedia` | Paket `.zip` butuh ekstensi `zip`. Unggah `document.xml` + gambar/PDF terpisah, atau aktifkan ekstensi `zip` di server. |
| `Folder dokumentasi tidak dapat dibuat/ditulis` | `mkdir -p uploads/docs && chmod 755 uploads/docs` (pemilik = user web server). |
| `XML tidak valid: …` | Pastikan root `<document>` dan file disimpan UTF-8 tanpa BOM ganda. Bandingkan dengan contoh XML. |
| `File xxx bukan PDF yang valid` | File tidak diawali `%PDF-` (mungkin `.doc` yang di-rename, atau unduhan Google Drive/OneDrive yang belum jadi PDF asli). |
| `PDF "…" (5 MB) melebihi batas …` | Ukuran berkas melampaui batas efektif. Cek `upload_max_filesize` di `install-check.php`. |
| `N berkas tidak terunggah: …` | Sebagian lampiran ditolak server. Pesan menyebut berkas & alasannya; unggah ulang berkas itu saja. |
| `Total unggahan melebihi batas post_max_size` | Paket ZIP + lampiran melebihi `post_max_size`. Unggah terpisah, atau naikkan `post_max_size` (idealnya ≥ 2× `upload_max_filesize`). |
| Muncul `Token keamanan tidak valid` saat unggah besar | Sebelumnya ini gejala `post_max_size` terlampaui (PHP mengosongkan `$_POST`). Kini dideteksi dan dilaporkan dengan pesan yang benar. |
| `Dokumen tidak memiliki <section>` | Setiap `<section>` wajib punya atribut `title` dan minimal satu `<body>`. |
| `Ukuran paket melebihi batas` | Naikkan `DOCS_MAX_XML_SIZE` / `DOCS_MAX_PDF_SIZE` di `config/config.php`, atau sesuaikan `upload_max_filesize`. |

### Halaman dokumentasi menampilkan 404 padahal file ada
Periksa `.htaccess`: folder `docs/` **tidak boleh** ikut diblokir. Aturan yang benar hanya memblokir
`config|includes|database|library`.
