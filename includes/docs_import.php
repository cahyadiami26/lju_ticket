<?php
/**
 * Impor dokumentasi dari XML (Batch 8).
 *
 * Mendukung dua bentuk unggahan:
 *  1. Satu file .xml  (+ gambar & PDF yang dipilih pada form)
 *  2. Satu file .zip  yang berisi document.xml + folder gambar/ + folder pdf/
 *
 * Struktur XML (lihat docs/sample-document.xml):
 *
 * <document>
 *   <meta>
 *     <slug>manual-project-management</slug>
 *     <title>Manual Project Management System</title>
 *     <subtitle>Panduan Proyek & Tugas</subtitle>
 *     <summary>Ringkasan singkat</summary>
 *     <version>v2.4 (2025 Teknis)</version>
 *     <category>operasional</category>
 *     <badge>Aktif Digunakan</badge>
 *     <audience>Seluruh Pegawai</audience>
 *     <owner>Tim Transformasi Digital</owner>
 *     <cover>cover.png</cover>
 *   </meta>
 *   <sections>
 *     <section number="1" level="1" title="Pengenalan">
 *       <body><![CDATA[ <p>Isi…</p><img src="gambar-1.png" alt="…"> ]]></body>
 *     </section>
 *   </sections>
 *   <files>
 *     <pdf file="manual-lengkap.pdf" caption="Unduh manual lengkap" />
 *   </files>
 * </document>
 */

require_once __DIR__ . '/docs.php';

/** Inisialisasi/validasi folder kerja impor (di luar web root bila memungkinkan). */
function docs_import_temp_dir() {
    $dir = sys_get_temp_dir() . '/lju_docs_import';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir;
}

/** Hapus folder rekursif. */
function docs_rmdir($dir) {
    if (!is_dir($dir)) {
        return;
    }
    $items = @scandir($dir);
    if ($items === false) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $path = $dir . '/' . $item;
        if (is_dir($path)) {
            docs_rmdir($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($dir);
}

/**
 * Ubah kode error unggah PHP menjadi pesan yang bisa ditindaklanjuti admin.
 * Kode 1 (UPLOAD_ERR_INI_SIZE) sebelumnya dilewati diam-diam sehingga lampiran
 * besar hilang tanpa penjelasan.
 */
function docs_upload_error_message($code, $filename = '') {
    $label = $filename !== '' ? '"' . $filename . '"' : 'File';
    switch ((int)$code) {
        case UPLOAD_ERR_INI_SIZE:
            $ini = ini_get('upload_max_filesize');
            return $label . ' melebihi batas upload_max_filesize server (' . ($ini !== false && $ini !== '' ? $ini : '?')
                . '). Perkecil file atau naikkan batasnya di PHP/Apache.';
        case UPLOAD_ERR_FORM_SIZE:
            return $label . ' melebihi batas MAX_FILE_SIZE pada formulir.';
        case UPLOAD_ERR_PARTIAL:
            return $label . ' hanya terunggah sebagian. Ulangi unggahan (jaringan terputus).';
        case UPLOAD_ERR_NO_FILE:
            return '';
        case UPLOAD_ERR_NO_TMP_DIR:
            return $label . ' gagal diproses: folder sementara PHP (upload_tmp_dir) tidak ada. Hubungi penyedia hosting.';
        case UPLOAD_ERR_CANT_WRITE:
            return $label . ' gagal disimpan ke disk server (izin tulis folder sementara). Hubungi penyedia hosting.';
        case UPLOAD_ERR_EXTENSION:
            return $label . ' dihentikan oleh ekstensi PHP di server. Hubungi penyedia hosting.';
        default:
            return $label . ' gagal diunggah (kode error ' . (int)$code . ').';
    }
}

/** Ubah "25M" / "512K" / "-1" dari php.ini menjadi jumlah byte. */
function docs_ini_bytes($value) {
    $value = trim((string)$value);
    if ($value === '' || $value === '-1') {
        return -1; // tanpa batas
    }
    $unit = strtolower(substr($value, -1));
    $num = (float)$value;
    switch ($unit) {
        case 'g': $num *= 1024 * 1024 * 1024; break;
        case 'm': $num *= 1024 * 1024; break;
        case 'k': $num *= 1024; break;
    }
    return (int)$num;
}

/**
 * Batas efektif satu berkas: nilai terkecil antara konstanta aplikasi dan php.ini.
 * Dipakai untuk menampilkan angka jujur di formulir impor.
 */
function docs_effective_limit($appConstant, $iniKey) {
    $app = defined($appConstant) ? (int)constant($appConstant) : 0;
    $ini = docs_ini_bytes(ini_get($iniKey));
    if ($ini < 0) {
        return $app;
    }
    if ($app <= 0) {
        return $ini;
    }
    return min($app, $ini);
}

/**
 * Deteksi formulir yang isinya melebihi post_max_size.
 *
 * Bila total POST melampaui post_max_size, PHP mengosongkan $_POST DAN $_FILES,
 * sehingga pemeriksaan CSRF gagal dan pesan yang muncul menyesatkan
 * ("Token keamanan tidak valid") padahal masalahnya ukuran unggahan.
 */
function docs_post_overflow() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return false;
    }
    $max = docs_ini_bytes(ini_get('post_max_size'));
    if ($max <= 0) {
        return false; // tanpa batas
    }
    $len = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    return $len > 0 && $len > $max && empty($_POST) && empty($_FILES);
}

/** Cari file di dalam folder (rekursif) berdasarkan nama dasar. */
function docs_find_file($dir, $name) {
    $name = basename((string)$name);
    if ($name === '') return null;
    $direct = $dir . '/' . $name;
    if (is_file($direct)) return $direct;

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if ($file->isFile() && strcasecmp($file->getFilename(), $name) === 0) {
            return $file->getPathname();
        }
    }
    return null;
}

/**
 * Periksa tanda tangan berkas PDF.
 *
 * Spesifikasi PDF mengizinkan header %PDF- berada di suatu tempat pada
 * 1024 byte pertama (beberapa generator menambahkan BOM atau spasi di depan).
 * Versi lama hanya membaca 5 byte pertama sehingga PDF VALID bisa ditolak
 * dengan pesan "bukan PDF yang valid".
 */
function docs_pdf_signature($path) {
    $fh = @fopen($path, 'rb');
    if (!$fh) return false;
    $head = fread($fh, 1024);
    fclose($fh);
    if ($head === false || $head === '') return false;
    // buang BOM UTF-8 bila ada
    $head = preg_replace('/^\xEF\xBB\xBF/', '', $head);
    return strpos($head, '%PDF-') !== false;
}

/** Simpan satu file ke folder dokumen; kembalikan nama file final. */
function docs_store_file($sourcePath, $targetDir, $originalName, array $allowedExt, &$error) {
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        $error = 'Jenis file tidak diizinkan: ' . $originalName;
        return null;
    }
    if (!docs_ensure_dir($targetDir)) {
        $error = 'Folder dokumentasi tidak dapat dibuat/ditulis. Periksa izin folder uploads/docs.';
        return null;
    }
    $safeBase = docs_slugify(pathinfo($originalName, PATHINFO_FILENAME));
    $finalName = $safeBase . '.' . $ext;
    $target = $targetDir . '/' . $finalName;
    $i = 2;
    while (file_exists($target)) {
        // file lama boleh ditimpa bila isinya sama (impor ulang)
        if (@md5_file($target) === @md5_file($sourcePath)) {
            break;
        }
        $finalName = $safeBase . '-' . $i . '.' . $ext;
        $target = $targetDir . '/' . $finalName;
        $i++;
        if ($i > 200) break;
    }
    if (!@copy($sourcePath, $target)) {
        $error = 'Gagal menyalin file ' . $originalName . ' ke folder dokumentasi.';
        return null;
    }
    @chmod($target, 0644);
    return $finalName;
}

/** Ganti src gambar relatif menjadi URL folder dokumen. */
function docs_rewrite_image_src($html, $slug) {
    $base = docs_document_url($slug) . '/';
    return preg_replace_callback(
        '#(<img\b[^>]*\bsrc\s*=\s*")([^"]+)(")#i',
        function ($m) use ($base) {
            $src = trim($m[2]);
            if ($src === '' || preg_match('#^(https?:|//|data:)#i', $src)) {
                return $m[0];
            }
            // Nama berkas disamakan dengan docs_slugify() agar cocok dengan hasil penyimpanan
            $name = basename($src);
            $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $stem = docs_slugify(pathinfo($name, PATHINFO_FILENAME));
            $safeName = $stem . ($ext !== '' ? '.' . $ext : '');
            return $m[1] . $base . rawurlencode($safeName) . $m[3];
        },
        $html
    );
}

/**
 * Impor dokumen.
 *
 * @param PDO    $pdo
 * @param array  $xmlUpload    $_FILES['xml']  (boleh .xml atau .zip)
 * @param array  $imageUploads $_FILES['images'] (opsional, multiple)
 * @param array  $pdfUploads   $_FILES['pdfs']   (opsional, multiple)
 * @param array  $meta         Override meta dari form (title, category, dst.)
 * @param string $mode         new|replace
 * @param int    $replaceDocId id dokumen yang diganti (mode replace)
 * @param array  $actor        ['id'=>..,'name'=>..]
 * @return array [ok, message, document_id, sections, images, pdfs]
 */
function docs_import($pdo, $xmlUpload, $imageUploads, $pdfUploads, array $meta, $mode, $replaceDocId, array $actor) {
    $result = ['ok' => false, 'message' => '', 'document_id' => null, 'sections' => 0, 'images' => 0, 'pdfs' => 0];

    // ---------- 1. Validasi unggahan XML/ZIP ----------
    if (empty($xmlUpload['tmp_name']) || !is_uploaded_file($xmlUpload['tmp_name'])) {
        $result['message'] = 'File XML (atau ZIP) dokumentasi wajib dipilih.';
        return $result;
    }
    if (!empty($xmlUpload['error']) && $xmlUpload['error'] !== UPLOAD_ERR_OK) {
        $result['message'] = 'Unggahan paket gagal: '
            . docs_upload_error_message($xmlUpload['error'], (string)($xmlUpload['name'] ?? 'Paket'));
        return $result;
    }
    $sourceName = $xmlUpload['name'] ?? 'document.xml';
    $sourceExt = strtolower(pathinfo($sourceName, PATHINFO_EXTENSION));
    if (!in_array($sourceExt, ['xml', 'zip'], true)) {
        $result['message'] = 'Format paket harus .xml atau .zip (berisi document.xml + gambar/PDF).';
        return $result;
    }
    $maxXml = defined('DOCS_MAX_XML_SIZE') ? DOCS_MAX_XML_SIZE : 20 * 1024 * 1024;
    if ((int)$xmlUpload['size'] > $maxXml) {
        $result['message'] = 'Ukuran paket melebihi batas ' . docs_format_size($maxXml) . '.';
        return $result;
    }
    if (!class_exists('ZipArchive') && $sourceExt === 'zip') {
        $result['message'] = 'Ekstensi PHP zip tidak tersedia. Unggah document.xml beserta gambar/PDF secara terpisah.';
        return $result;
    }

    $workDir = docs_import_temp_dir() . '/' . bin2hex(random_bytes(6));
    if (!@mkdir($workDir, 0700, true)) {
        $result['message'] = 'Folder kerja impor tidak dapat dibuat. Periksa izin folder temp server.';
        return $result;
    }

    $xmlSourcePath = null;
    $extractDir = null;

    try {
        if ($sourceExt === 'zip') {
            $extractDir = $workDir . '/paket';
            @mkdir($extractDir, 0700, true);
            $zip = new ZipArchive();
            if ($zip->open($xmlUpload['tmp_name']) !== true) {
                throw new RuntimeException('File ZIP tidak dapat dibuka (rusak atau terenkripsi).');
            }
            // Proteksi zip-slip
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->getNameIndex($i);
                if ($entry === false) continue;
                if (strpos($entry, '..') !== false || preg_match('#^([a-zA-Z]:|/|\\\\)#', $entry)) {
                    $zip->close();
                    throw new RuntimeException('ZIP mengandung path tidak aman: ' . $entry);
                }
            }
            $zip->extractTo($extractDir);
            $zip->close();

            $xmlSourcePath = docs_find_file($extractDir, 'document.xml');
            if (!$xmlSourcePath) {
                $candidates = glob($extractDir . '/*.xml') ?: [];
                $xmlSourcePath = $candidates[0] ?? null;
            }
            if (!$xmlSourcePath) {
                throw new RuntimeException('ZIP tidak berisi document.xml.');
            }
        } else {
            $xmlSourcePath = $workDir . '/document.xml';
            if (!@move_uploaded_file($xmlUpload['tmp_name'], $xmlSourcePath)) {
                if (!@copy($xmlUpload['tmp_name'], $xmlSourcePath)) {
                    throw new RuntimeException('File XML tidak dapat dibaca.');
                }
            }
        }

        // ---------- 2. Parse XML ----------
        $rawXml = @file_get_contents($xmlSourcePath);
        if ($rawXml === false || trim($rawXml) === '') {
            throw new RuntimeException('Isi XML kosong.');
        }
        // buang BOM
        $rawXml = preg_replace('/^\xEF\xBB\xBF/', '', $rawXml);

        $prevErrors = libxml_use_internal_errors(true);
        // Keamanan: tolak DOCTYPE/ENTITY (mencegah XXE & billion laughs)
        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $rawXml)) {
            throw new RuntimeException('XML mengandung DOCTYPE/ENTITY yang tidak diizinkan. Gunakan CDATA untuk isi HTML.');
        }
        $xmlObj = simplexml_load_string($rawXml, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        $xmlErrors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);
        if ($xmlObj === false) {
            $firstErr = $xmlErrors ? trim($xmlErrors[0]->message) . ' (baris ' . $xmlErrors[0]->line . ')' : 'struktur tidak valid';
            throw new RuntimeException('XML tidak valid: ' . $firstErr);
        }
        if ($xmlObj->getName() !== 'document') {
            throw new RuntimeException('Elemen akar harus <document>.');
        }

        // ---------- 3. Meta ----------
        $xm = $xmlObj->meta;
        $pick = function ($key, $default = '') use ($xm, $meta) {
            if (isset($meta[$key]) && trim((string)$meta[$key]) !== '') {
                return trim((string)$meta[$key]);
            }
            if ($xm && isset($xm->$key)) {
                return trim((string)$xm->$key);
            }
            return $default;
        };

        $title = $pick('title');
        if ($title === '') {
            throw new RuntimeException('Judul dokumen (<title>) wajib diisi.');
        }
        $slugSource = $pick('slug', $title);
        $slug = docs_slugify($slugSource);
        $subtitle = $pick('subtitle');
        $summary = $pick('summary');
        $version = $pick('version');
        $category = $pick('category', 'operasional');
        $badge = $pick('badge');
        $audience = $pick('audience');
        $owner = $pick('owner');
        $coverName = $pick('cover');

        // ---- Metadata SOP (Batch 9) ----
        // Nilai kosong berarti "jangan ubah" saat impor ulang, supaya SOP yang sudah
        // berstatus dicabut/direvisi tidak kembali menjadi "berlaku" hanya karena
        // XML-nya tidak mencantumkan elemen <sop_status>.
        $rawType = strtolower($pick('type', ''));
        $docType = $rawType === 'sop' ? 'sop' : ($rawType === 'panduan' ? 'panduan' : '');
        $sopNumber = $pick('sop_number');
        $rawStatus = strtolower($pick('sop_status', ''));
        $sopStatus = array_key_exists($rawStatus, docs_sop_statuses()) ? $rawStatus : '';
        $effectiveDate = $pick('effective_date');
        $reviewDate = $pick('review_date');
        $effectiveDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveDate) ? $effectiveDate : null;
        $reviewDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $reviewDate) ? $reviewDate : null;
        $rawMandatory = strtolower($pick('mandatory', ''));
        $isMandatory = ($rawMandatory === '1' || $rawMandatory === 'true' || $rawMandatory === 'ya') ? 1 : 0;
        $mandatoryGiven = $rawMandatory !== '';
        // SOP yang tidak lagi berlaku otomatis tidak lagi wajib dibaca.
        if ($sopStatus !== '' && in_array($sopStatus, ['draf', 'direvisi', 'dicabut'], true) && !$mandatoryGiven) {
            $isMandatory = 0;
            $mandatoryGiven = true;
        }

        // ---------- 4. Mode & dokumen target ----------
        $existing = docs_get_by_slug($pdo, $slug, true);
        $prevType = $existing ? (string)($existing['doc_type'] ?? 'panduan') : '';

        // Default hanya untuk dokumen baru — impor ulang tidak boleh menimpa metadata
        // yang sudah diatur admin lewat halaman Kelola SOP.
        // (mode "new" selalu membuat baris dokumen baru, walau slug-nya dibuat unik)
        $isNewDocument = $mode !== 'replace';
        if ($isNewDocument) {
            if ($docType === '') $docType = 'panduan';
            if ($sopStatus === '') $sopStatus = 'berlaku';
            if ($docType === 'sop' && !$mandatoryGiven && $sopStatus === 'berlaku') $isMandatory = 1;
        } elseif ($docType === 'sop' && !$mandatoryGiven && $prevType !== 'sop' && $sopStatus !== 'dicabut') {
            // Panduan yang dipromosikan menjadi SOP otomatis wajib dibaca.
            $isMandatory = 1;
        }
        $documentId = 0;

        if ($mode === 'replace') {
            if ((int)$replaceDocId <= 0) {
                throw new RuntimeException('Mode "ganti" membutuhkan dokumen tujuan.');
            }
            $target = docs_get_by_id($pdo, (int)$replaceDocId);
            if (!$target) {
                throw new RuntimeException('Dokumen yang akan diganti tidak ditemukan.');
            }
            $documentId = (int)$target['id'];
            $slug = $target['slug']; // slug tetap agar tautan lama tidak rusak
            $existing = $target;
        } elseif ($existing) {
            // mode baru tetapi slug sudah dipakai → buat slug unik
            $base = $slug;
            $i = 2;
            while ($existing) {
                $slug = $base . '-' . $i;
                $existing = docs_get_by_slug($pdo, $slug, true);
                $i++;
                if ($i > 99) {
                    throw new RuntimeException('Slug dokumen bentrok. Ubah <slug> pada XML.');
                }
            }
        }

        $targetDir = docs_document_dir($slug);
        if (!docs_ensure_dir($targetDir)) {
            throw new RuntimeException('Folder uploads/docs/' . $slug . ' tidak dapat dibuat. Periksa izin folder.');
        }

        // ---------- 5. Simpan gambar & PDF ----------
        $savedImages = [];
        $savedPdfs = [];
        $fileError = '';

        // Lampiran yang gagal TIDAK boleh dilewati diam-diam — admin harus tahu
        // berkas mana yang tidak masuk beserta alasannya.
        $skipped = [];

        // dari ZIP
        if ($extractDir !== null) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($extractDir, FilesystemIterator::SKIP_DOTS)
            );
            $zipMaxPdf = docs_effective_limit('DOCS_MAX_PDF_SIZE', 'upload_max_filesize');
            $zipMaxImage = docs_effective_limit('DOCS_MAX_IMAGE_SIZE', 'upload_max_filesize');
            foreach ($iterator as $file) {
                if (!$file->isFile()) continue;
                $ext = strtolower($file->getExtension());
                $size = (int)$file->getSize();
                if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], true)) {
                    if ($zipMaxImage > 0 && $size > $zipMaxImage) {
                        $skipped[] = 'Gambar "' . $file->getFilename() . '" (' . docs_format_size($size)
                            . ') di dalam ZIP melebihi batas ' . docs_format_size($zipMaxImage) . '.';
                        continue;
                    }
                    $name = docs_store_file($file->getPathname(), $targetDir, $file->getFilename(),
                        ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], $fileError);
                    if ($name) $savedImages[$name] = ['orig' => $file->getFilename(), 'size' => $size];
                } elseif ($ext === 'pdf') {
                    if ($zipMaxPdf > 0 && $size > $zipMaxPdf) {
                        $skipped[] = 'PDF "' . $file->getFilename() . '" (' . docs_format_size($size)
                            . ') di dalam ZIP melebihi batas ' . docs_format_size($zipMaxPdf) . '.';
                        continue;
                    }
                    if (docs_pdf_signature($file->getPathname()) === false) {
                        $skipped[] = 'PDF "' . $file->getFilename() . '" di dalam ZIP tidak valid (bukan berkas %PDF-).';
                        continue;
                    }
                    $name = docs_store_file($file->getPathname(), $targetDir, $file->getFilename(), ['pdf'], $fileError);
                    if ($name) $savedPdfs[$name] = ['orig' => $file->getFilename(), 'size' => $size, 'caption' => ''];
                }
            }
        }
        $handleMulti = function ($uploads, $kind) use ($targetDir, &$savedImages, &$savedPdfs, &$fileError, &$skipped) {
            if (empty($uploads) || empty($uploads['name'])) {
                return;
            }
            $names = (array)$uploads['name'];
            $tmps  = (array)$uploads['tmp_name'];
            $errs  = (array)($uploads['error'] ?? []);
            $sizes = (array)($uploads['size'] ?? []);
            foreach ($names as $i => $origName) {
                $errCode = (int)($errs[$i] ?? UPLOAD_ERR_NO_FILE);
                if ($errCode === UPLOAD_ERR_NO_FILE) {
                    continue; // memang tidak memilih berkas
                }
                if ($errCode !== UPLOAD_ERR_OK) {
                    // Sebelumnya: `continue;` tanpa pesan → PDF 5 MB hilang tanpa sebab jelas.
                    $skipped[] = docs_upload_error_message($errCode, (string)$origName);
                    continue;
                }
                $tmp = $tmps[$i] ?? '';
                if ($tmp === '' || !is_uploaded_file($tmp)) {
                    $skipped[] = '"' . $origName . '" gagal dibaca dari folder sementara server.';
                    continue;
                }
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if ($kind === 'image') {
                    // Batas efektif: konstanta aplikasi DAN upload_max_filesize PHP.
                    $max = docs_effective_limit('DOCS_MAX_IMAGE_SIZE', 'upload_max_filesize');
                    if ($max > 0 && (int)($sizes[$i] ?? 0) > $max) {
                        $skipped[] = 'Gambar "' . $origName . '" (' . docs_format_size((int)($sizes[$i] ?? 0))
                            . ') melebihi batas ' . docs_format_size($max) . '.';
                        continue;
                    }
                    $name = docs_store_file($tmp, $targetDir, $origName, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], $fileError);
                    if ($name) $savedImages[$name] = ['orig' => $origName, 'size' => (int)($sizes[$i] ?? 0)];
                } else {
                    // Batas efektif: konstanta aplikasi DAN upload_max_filesize PHP.
                    $max = docs_effective_limit('DOCS_MAX_PDF_SIZE', 'upload_max_filesize');
                    if ($max > 0 && (int)($sizes[$i] ?? 0) > $max) {
                        $skipped[] = 'PDF "' . $origName . '" (' . docs_format_size((int)($sizes[$i] ?? 0))
                            . ') melebihi batas ' . docs_format_size($max) . '.';
                        continue;
                    }
                    if (docs_pdf_signature($tmp) === false) {
                        $skipped[] = 'File "' . $origName . '" bukan PDF yang valid (tanda tangan %PDF- tidak ditemukan).'
                            . ' Bila file berasal dari Google Drive/OneDrive, unduh ulang sebagai PDF asli.';
                        continue;
                    }
                    $name = docs_store_file($tmp, $targetDir, $origName, ['pdf'], $fileError);
                    if ($name) $savedPdfs[$name] = ['orig' => $origName, 'size' => (int)($sizes[$i] ?? 0), 'caption' => ''];
                }
            }
        };
        $handleMulti($imageUploads, 'image');
        $handleMulti($pdfUploads, 'pdf');

        // ---------- 6. Susun daftar bagian ----------
        $sections = [];
        $autoNumber = 1;
        if (isset($xmlObj->sections->section)) {
            foreach ($xmlObj->sections->section as $section) {
                $secTitle = trim((string)$section['title']);
                if ($secTitle === '') continue;
                $bodyHtml = isset($section->body) ? (string)$section->body : '';
                // CDATA kadang membawa tag <body> tambahan
                $bodyHtml = preg_replace('#^<body[^>]*>|</body>$#i', '', trim($bodyHtml));
                $level = (int)($section['level'] ?? 2);
                if ($level < 1) $level = 1;
                if ($level > 3) $level = 3;
                $number = trim((string)$section['number']);
                if ($number === '') {
                    $number = (string)$autoNumber;
                }
                $autoNumber++;
                $anchor = trim((string)$section['id']);
                $anchor = $anchor !== '' ? docs_slugify($anchor) : docs_slugify($number . '-' . $secTitle);

                $bodyHtml = docs_rewrite_image_src($bodyHtml, $slug);
                $bodyHtml = docs_sanitize_html($bodyHtml);

                $sections[] = [
                    'anchor'  => $anchor,
                    'number'  => $number,
                    'title'   => $secTitle,
                    'level'   => $level,
                    'body'    => $bodyHtml,
                ];
            }
        }
        if (empty($sections)) {
            throw new RuntimeException('Dokumen tidak memiliki <section> berisi judul. Periksa struktur XML.');
        }

        // PDF dari elemen <files><pdf file="…" caption="…"/></files>
        if (isset($xmlObj->files->pdf)) {
            foreach ($xmlObj->files->pdf as $pdfNode) {
                $fname = basename(trim((string)$pdfNode['file']));
                if ($fname === '') continue;
                $caption = trim((string)$pdfNode['caption']);
                $matched = null;
                foreach ($savedPdfs as $saved => $info) {
                    if (strcasecmp($saved, docs_slugify(pathinfo($fname, PATHINFO_FILENAME)) . '.pdf') === 0
                        || strcasecmp($info['orig'], $fname) === 0) {
                        $matched = $saved;
                        break;
                    }
                }
                if ($matched && $caption !== '') {
                    $savedPdfs[$matched]['caption'] = $caption;
                }
            }
        }

        // ---------- 7. Simpan ke database (transaksi) ----------
        $now = date('Y-m-d H:i:s');
        $pdo->beginTransaction();
        try {
            if ($documentId > 0) {
                // is_published TIDAK dipaksa 1: SOP yang sengaja disembunyikan tetap tersembunyi.
                $stmt = $pdo->prepare(
                    "UPDATE documents SET title = ?, subtitle = ?, summary = ?, version = ?, category = ?,
                        badge = ?, audience = ?, owner = ?, cover_image = ?,
                        doc_type = COALESCE(NULLIF(?, ''), doc_type),
                        sop_number = COALESCE(NULLIF(?, ''), sop_number),
                        sop_status = COALESCE(NULLIF(?, ''), sop_status),
                        effective_date = COALESCE(?, effective_date),
                        review_date = COALESCE(?, review_date),
                        is_mandatory = COALESCE(?, is_mandatory),
                        updated_at = ?
                     WHERE id = ?"
                );
                $coverFile = '';
                foreach ($savedImages as $saved => $info) {
                    if ($coverName !== '' && strcasecmp($info['orig'], basename($coverName)) === 0) {
                        $coverFile = $saved;
                    }
                }
                if ($coverFile === '' && $coverName !== '') {
                    foreach ($savedImages as $saved => $info) {
                        if (strcasecmp($saved, docs_slugify(pathinfo($coverName, PATHINFO_FILENAME)) . '.' . strtolower(pathinfo($coverName, PATHINFO_EXTENSION))) === 0) {
                            $coverFile = $saved;
                        }
                    }
                }
                if ($coverFile === '' && isset($existing['cover_image'])) {
                    $coverFile = (string)$existing['cover_image'];
                }
                $stmt->execute([
                    $title, $subtitle, $summary, $version, $category, $badge, $audience, $owner, $coverFile,
                    $docType, $sopNumber, $sopStatus, $effectiveDate, $reviewDate,
                    $mandatoryGiven ? $isMandatory : null, $now, $documentId,
                ]);

                // ganti isi
                $pdo->prepare('DELETE FROM document_sections WHERE document_id = ?')->execute([$documentId]);
                $pdo->prepare('DELETE FROM document_files WHERE document_id = ?')->execute([$documentId]);
            } else {
                $coverFile = '';
                foreach ($savedImages as $saved => $info) {
                    if ($coverName !== '' && strcasecmp($info['orig'], basename($coverName)) === 0) {
                        $coverFile = $saved;
                    }
                }
                $maxSort = (int)$pdo->query('SELECT COALESCE(MAX(sort_order),0) c FROM documents')->fetch()['c'];
                $stmt = $pdo->prepare(
                    'INSERT INTO documents (slug, title, subtitle, summary, version, category, doc_type,
                        sop_number, sop_status, effective_date, review_date, is_mandatory,
                        badge, audience, owner, cover_image, is_published, sort_order,
                        created_by, created_by_name, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $slug, $title, $subtitle, $summary, $version, $category, $docType !== '' ? $docType : 'panduan',
                    $sopNumber !== '' ? $sopNumber : null, $sopStatus !== '' ? $sopStatus : 'berlaku',
                    $effectiveDate, $reviewDate, $isMandatory,
                    $badge, $audience, $owner, $coverFile, $maxSort + 1,
                    (int)($actor['id'] ?? 0) ?: null, $actor['name'] ?? null, $now, $now,
                ]);
                $documentId = (int)$pdo->lastInsertId();
            }

            $sort = 0;
            $insSection = $pdo->prepare(
                'INSERT INTO document_sections (document_id, anchor, number_label, title, level, body_html, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $usedAnchors = [];
            foreach ($sections as $sec) {
                $anchor = $sec['anchor'];
                $suffix = 2;
                while (isset($usedAnchors[$anchor])) {
                    $anchor = $sec['anchor'] . '-' . $suffix;
                    $suffix++;
                }
                $usedAnchors[$anchor] = true;
                $insSection->execute([
                    $documentId, $anchor, $sec['number'], $sec['title'], $sec['level'], $sec['body'], $sort++,
                ]);
            }

            $insFile = $pdo->prepare(
                'INSERT INTO document_files (document_id, kind, file_name, file_path, mime_type, file_size, caption, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $fsort = 0;
            foreach ($savedImages as $saved => $info) {
                $ext = strtolower(pathinfo($saved, PATHINFO_EXTENSION));
                $mime = [
                    'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                    'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml',
                ][$ext] ?? 'application/octet-stream';
                $insFile->execute([
                    $documentId, 'image', $info['orig'], $slug . '/' . $saved, $mime,
                    (int)($info['size'] ?: @filesize($targetDir . '/' . $saved)), null, $fsort++,
                ]);
            }
            foreach ($savedPdfs as $saved => $info) {
                $insFile->execute([
                    $documentId, 'pdf', $info['orig'], $slug . '/' . $saved, 'application/pdf',
                    (int)($info['size'] ?: @filesize($targetDir . '/' . $saved)),
                    $info['caption'] !== '' ? $info['caption'] : null, $fsort++,
                ]);
            }

            // audit
            $pdo->prepare(
                'INSERT INTO document_imports (document_id, source_name, mode, sections_count, images_count, pdf_count,
                    status, message, imported_by, imported_by_name)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $documentId, $sourceName, $mode === 'replace' ? 'replace' : 'new',
                count($sections), count($savedImages), count($savedPdfs), 'success',
                trim(implode(' ', array_filter([$fileError, implode(' ', $skipped)]))) ?: null,
                (int)($actor['id'] ?? 0) ?: null, $actor['name'] ?? null,
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $result['ok'] = true;
        $result['document_id'] = $documentId;
        $result['sections'] = count($sections);
        $result['images'] = count($savedImages);
        $result['pdfs'] = count($savedPdfs);
        $result['skipped'] = $skipped;
        $isSopResult = $docType === 'sop' || ($docType === '' && !empty($existing['doc_type']) && $existing['doc_type'] === 'sop');
        $result['message'] = ($isSopResult ? 'SOP "' : 'Dokumen "') . $title . '" berhasil diimpor: '
            . count($sections) . ' bagian, ' . count($savedImages) . ' gambar, ' . count($savedPdfs) . ' PDF.'
            . ($fileError !== '' ? ' Catatan: ' . $fileError : '');
        if ($skipped) {
            $result['message'] .= ' ' . count($skipped) . ' berkas DILEWATI: ' . implode(' ', $skipped);
        }
        return $result;
    } catch (Throwable $e) {
        error_log('[DOCS IMPORT] ' . $e->getMessage());

        // catat kegagalan
        try {
            $pdo->prepare(
                'INSERT INTO document_imports (document_id, source_name, mode, sections_count, images_count, pdf_count,
                    status, message, imported_by, imported_by_name)
                 VALUES (?, ?, ?, 0, 0, 0, ?, ?, ?, ?)'
            )->execute([
                $replaceDocId > 0 ? (int)$replaceDocId : null, $sourceName, $mode === 'replace' ? 'replace' : 'new',
                'failed', $e->getMessage(), (int)($actor['id'] ?? 0) ?: null, $actor['name'] ?? null,
            ]);
        } catch (Throwable $e2) {
            error_log('[DOCS IMPORT LOG] ' . $e2->getMessage());
        }

        $result['message'] = $e->getMessage();
        return $result;
    } finally {
        docs_rmdir($workDir);
    }
}

/** Hapus dokumen beserta berkas fisiknya. */
function docs_delete($pdo, $documentId) {
    $doc = docs_get_by_id($pdo, $documentId);
    if (!$doc) {
        return ['ok' => false, 'message' => 'Dokumen tidak ditemukan.'];
    }
    try {
        $pdo->prepare('DELETE FROM documents WHERE id = ?')->execute([(int)$documentId]);
        $dir = docs_document_dir($doc['slug']);
        if (is_dir($dir)) {
            docs_rmdir($dir);
        }
        return ['ok' => true, 'message' => 'Dokumen "' . $doc['title'] . '" dihapus.'];
    } catch (Throwable $e) {
        error_log('[DOCS DELETE] ' . $e->getMessage());
        return ['ok' => false, 'message' => 'Gagal menghapus dokumen. ' . $e->getMessage()];
    }
}
