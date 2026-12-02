<?php
/**
 * Unduh contoh berkas XML dokumentasi (Batch 8).
 * Berguna sebagai templat bagi admin saat menyusun panduan baru.
 */
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/auth.php';
require_it($pdo);

// Contoh SOP: metadata tambahan + isi yang menyerupai SOP sungguhan
$isSop = (($_GET['type'] ?? '') === 'sop');
$sopMeta = $isSop
    ? '    <type>sop</type>' . "\n"
        . '    <sop_number>SOP/IT/012</sop_number>' . "\n"
        . '    <sop_status>berlaku</sop_status>' . "\n"
        . '    <effective_date>' . date('Y-m-d') . '</effective_date>' . "\n"
        . '    <review_date>' . date('Y-m-d', strtotime('+1 year')) . '</review_date>' . "\n"
        . '    <mandatory>1</mandatory>' . "\n"
    : '';

$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
    . '<document>' . "\n"
    . '  <meta>' . "\n"
    . '    <slug>' . ($isSop ? 'sop-penggunaan-email-dinas' : 'manual-project-management') . '</slug>' . "\n"
    . '    <title>' . ($isSop ? 'SOP Penggunaan Email Dinas' : 'Manual Project Management System') . '</title>' . "\n"
    . '    <subtitle>' . ($isSop ? 'Standar Operasional Penggunaan Email Kedinasan LJU' : 'Panduan Pengelolaan Proyek &amp; Tugas') . '</subtitle>' . "\n"
    . '    <summary>Panduan lengkap penggunaan modul Project Management System: membuat proyek, mengelola tugas, memantau progres, dan membuat laporan.</summary>' . "\n"
    . '    <version>v2.4 (2025 Teknis)</version>' . "\n"
    . '    <category>operasional</category>' . "\n"
    . '    <badge>Aktif Digunakan</badge>' . "\n"
    . '    <audience>Seluruh Pegawai</audience>' . "\n"
    . '    <owner>Tim Transformasi Digital LJU</owner>' . "\n"
    . '    <cover>cover.png</cover>' . "\n"
    . $sopMeta
    . '  </meta>' . "\n"
    . "\n"
    . '  <sections>' . "\n"
    . '    <section number="1" level="1" title="Pengenalan">' . "\n"
    . '      <body><![CDATA[' . "\n"
    . '        <p><strong>Project Management System (PMS)</strong> adalah modul pengelolaan proyek' . "\n"
    . '        internal PT Lampung Jasa Utama. Modul ini membantu pegawai memantau progres,' . "\n"
    . '        mengelola tugas, serta melihat laporan kinerja dalam satu tempat.</p>' . "\n"
    . '        <ul>' . "\n"
    . '          <li>Manajemen tugas harian dan mingguan</li>' . "\n"
    . '          <li>Sprint &amp; milestone proyek</li>' . "\n"
    . '          <li>Laporan kinerja tim</li>' . "\n"
    . '        </ul>' . "\n"
    . '        <p><img src="gambar-1.png" alt="Tampilan dasbor Project Management System" /></p>' . "\n"
    . '      ]]></body>' . "\n"
    . '    </section>' . "\n"
    . "\n"
    . '    <section number="1.1" level="2" title="Hak Akses Pengguna">' . "\n"
    . '      <body><![CDATA[' . "\n"
    . '        <p>Terdapat tiga peran utama:</p>' . "\n"
    . '        <table>' . "\n"
    . '          <thead><tr><th>Peran</th><th>Kewenangan</th></tr></thead>' . "\n"
    . '          <tbody>' . "\n"
    . '            <tr><td>Anggota</td><td>Melihat proyek yang diikuti dan memperbarui tugas sendiri</td></tr>' . "\n"
    . '            <tr><td>Project Lead</td><td>Membuat proyek, menugaskan anggota, mengubah milestone</td></tr>' . "\n"
    . '            <tr><td>Administrator</td><td>Akses penuh termasuk pengaturan dan laporan</td></tr>' . "\n"
    . '          </tbody>' . "\n"
    . '        </table>' . "\n"
    . '      ]]></body>' . "\n"
    . '    </section>' . "\n"
    . "\n"
    . '    <section number="2" level="1" title="Langkah Penggunaan">' . "\n"
    . '      <body><![CDATA[' . "\n"
    . '        <ol>' . "\n"
    . '          <li>Login melalui SSO <code>lju.co.id</code>.</li>' . "\n"
    . '          <li>Buka menu <strong>Project Management System</strong>.</li>' . "\n"
    . '          <li>Pilih proyek pada dasbor, lalu klik <em>Proyek Baru</em> bila ingin membuat proyek.</li>' . "\n"
    . '          <li>Isi nama proyek, tanggal mulai, tenggat, dan anggota tim.</li>' . "\n"
    . '        </ol>' . "\n"
    . '        <blockquote>Pastikan milestone diisi realistis agar peringatan keterlambatan berfungsi.</blockquote>' . "\n"
    . '      ]]></body>' . "\n"
    . '    </section>' . "\n"
    . "\n"
    . '    <section number="2.1" level="2" title="Membuat Tugas Baru">' . "\n"
    . '      <body><![CDATA[' . "\n"
    . '        <ol>' . "\n"
    . '          <li>Masuk ke proyek yang diinginkan.</li>' . "\n"
    . '          <li>Klik tombol <strong>Tugas Baru</strong>.</li>' . "\n"
    . '          <li>Tentukan penanggung jawab, prioritas, dan estimasi waktu.</li>' . "\n"
    . '          <li>Simpan — tugas langsung muncul di papan Kanban.</li>' . "\n"
    . '        </ol>' . "\n"
    . '        <p><img src="gambar-2.png" alt="Formulir tugas baru" /></p>' . "\n"
    . '      ]]></body>' . "\n"
    . '    </section>' . "\n"
    . "\n"
    . '    <section number="3" level="1" title="Pertanyaan yang Sering Diajukan">' . "\n"
    . '      <body><![CDATA[' . "\n"
    . '        <p><strong>Tugas saya tidak muncul di papan Kanban.</strong><br>' . "\n"
    . '        Pastikan Anda sudah menjadi anggota proyek dan filter papan tidak membatasi status.</p>' . "\n"
    . '        <p><strong>Bagaimana cara mengunduh laporan progres?</strong><br>' . "\n"
    . '        Buka tab Laporan, pilih periode, lalu klik <em>Ekspor PDF</em>.</p>' . "\n"
    . '      ]]></body>' . "\n"
    . '    </section>' . "\n"
    . '  </sections>' . "\n"
    . "\n"
    . '  <files>' . "\n"
    . '    <pdf file="manual-lengkap-pms.pdf" caption="Manual Lengkap Semua Modul" />' . "\n"
    . '  </files>' . "\n"
    . '</document>' . "\n";

$filename = $isSop ? 'contoh-sop.xml' : 'contoh-dokumentasi.xml';
while (ob_get_level() > 0) { ob_end_clean(); }
header('Content-Type: application/xml; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');
echo $xml;
exit;
