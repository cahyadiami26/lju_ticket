# Seed Contoh Dokumentasi (Batch 8)

Data contoh agar portal **Panduan & SOP** tidak kosong setelah instalasi.

## Cara pakai

1. Jalankan migrasi (sekali saja):

   ```bash
   mysql -u lju_helpdesk -p lju_helpdesk < database/migration_batch8.sql
   ```

2. Salin berkas contoh ke folder uploads:

   ```bash
   mkdir -p uploads/docs
   cp -r database/seed/docs/files/manual-project-management uploads/docs/
   chmod -R 755 uploads/docs
   ```

3. Impor data contoh:

   ```bash
   mysql -u lju_helpdesk -p lju_helpdesk < database/seed/docs/seed.sql
   ```

4. Buka **Panduan & SOP** di aplikasi.

## Berkas

| Berkas | Isi |
|--------|-----|
| `seed.sql` | 2 dokumen contoh (Manual PMS + SOP Keamanan) beserta bab dan daftar file |
| `files/manual-project-management/*.png` | Gambar pendukung (sampul + 2 tangkapan layar ilustratif) |
| `files/manual-project-management/manual-lengkap-pms.pdf` | Contoh paket PDF yang bisa diunduh pengguna |

> Gambar contoh hanya ilustrasi (bidang warna). Ganti dengan tangkapan layar asli
> melalui menu **Kelola Dokumentasi → Impor** (mode *Ganti isi dokumen*).
