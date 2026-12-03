<?php
/**
 * install-check.php — Diagnostik mandiri (TANPA login, TANPA database).
 *
 * Gunakan saat muncul "HTTP ERROR 500" atau halaman putih:
 *   1. Buka https://helpdesk.lju.co.id/install-check.php
 *   2. Kirim tangkapan layar hasilnya ke tim IT / lampirkan di tiket.
 *
 * HAPUS file ini setelah aplikasi berjalan normal.
 * CATATAN: file ini tidak menampilkan password/kunci rahasia.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = __DIR__;
$configFile = $root . '/config/config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Install Check — LJU Helpdesk</title>
<style>
    :root { --brand:#1d3fb5; --border:#e4e9f2; --muted:#6b7a90; }
    * { box-sizing: border-box; }
    body { font-family: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background:#f4f6fb; color:#152238; margin:0; padding:0 0 40px; font-size:14px; }
    .install-wrap { max-width: 900px; margin: 0 auto; padding: 26px 18px; }
    .install-head { background: linear-gradient(150deg,#fff,#f2f6ff); border:1px solid var(--border); border-radius:16px; padding:22px 24px; margin-bottom:16px; }
    h1 { font-size: 20px; margin: 0 0 4px; letter-spacing:-.01em; }
    p.sub { color:var(--muted); font-size:13px; margin:0; }
    .install-card { background:#fff; border:1px solid var(--border); border-radius:14px; padding:18px 20px; margin-bottom:14px; box-shadow:0 1px 3px rgba(20,34,56,.05); }
    .install-card h2 { font-size:11px; text-transform:uppercase; letter-spacing:.08em; color:var(--muted); margin:0 0 10px; font-weight:800; }
    .install-card ul { list-style:none; margin:0; padding:0; }
    .install-row { display:grid; grid-template-columns:24px 240px 1fr; gap:10px; padding:9px 0; border-bottom:1px solid #f1f4fa; font-size:13px; align-items:start; }
    .install-row:last-child { border-bottom:none; }
    .ok  { color:#0f9d6b; font-weight:800; }
    .warn{ color:#b97708; font-weight:800; }
    .bad { color:#cf2f34; font-weight:800; }
    .install-sub { color:var(--muted); word-break:break-word; }
    .status-bad .install-sub { color:#cf2f34; }
    .install-alert { padding:13px 15px; border-radius:12px; font-size:13px; margin-bottom:14px; border:1px solid; line-height:1.55; }
    .install-alert.alert-bad { background:#fdecec; border-color:#f6c9c9; color:#8f1d1d; }
    .install-alert.alert-ok { background:#e6f8f0; border-color:#bcebd6; color:#0a6a49; }
    .install-alert.alert-warn { background:#fef6e4; border-color:#f4dfb0; color:#8a5a06; }
    code { background:#f1f4fa; padding:1px 6px; border-radius:6px; font-size:12.5px; color:#2b3a55; }
</style>
</head>
<body>
<div class="install-wrap">
    <div class="install-head">
        <h1>Install Check — LJU IT Helpdesk</h1>
        <p class="sub">Diagnostik tanpa login &amp; tanpa database · hapus file ini setelah aplikasi berjalan normal.</p>
    </div>
<?php
$ok = 0; $warn = 0; $bad = 0;

function row($label, $status, $detail) {
    global $ok, $warn, $bad;
    $cls = $status === 'ok' ? 'ok' : ($status === 'warn' ? 'warn' : 'bad');
    $icon = $status === 'ok' ? '&#10003;' : ($status === 'warn' ? '!' : '&#10005;');
    if ($status === 'ok') $ok++; elseif ($status === 'warn') $warn++; else $bad++;
    echo '<li class="install-row status-' . $status . '"><span class="' . $cls . '">' . $icon . '</span>'
        . '<span>' . htmlspecialchars($label) . '</span>'
        . '<span class="install-sub">' . $detail . '</span></li>';
}

/** Ubah nilai php.ini ("25M") menjadi byte; -1 = tanpa batas. */
function upload_limit_bytes($value) {
    $value = trim((string)$value);
    if ($value === '' || $value === '-1') return -1;
    $unit = strtolower(substr($value, -1));
    $num = (float)$value;
    if ($unit === 'g') $num *= 1024 * 1024 * 1024;
    elseif ($unit === 'm') $num *= 1024 * 1024;
    elseif ($unit === 'k') $num *= 1024;
    return (int)$num;
}

/** Nilai terkecil antara batas aplikasi dan batas server (abaikan yang tak terbatas). */
function min_limit($appBytes, $serverBytes) {
    if ($serverBytes < 0) return $appBytes;
    if ($appBytes <= 0) return $serverBytes;
    return min($appBytes, $serverBytes);
}

/** Format byte menjadi "25 MB". */
function format_bytes($bytes) {
    if ($bytes < 0) return 'tanpa batas';
    if ($bytes >= 1024 * 1024) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}

function section($title, $callable) {
    ob_start();
    echo '<ul>';
    $callable();
    echo '</ul>';
    $content = ob_get_clean();
    echo '<div class="install-card"><h2>' . htmlspecialchars($title) . '</h2>' . $content . '</div>';
}

// ---------------- 1. Requirement PHP ----------------
section('PHP & Ekstensi', function () {
    $phpOk = version_compare(PHP_VERSION, '7.4.0', '>=');
    row('Versi PHP', $phpOk ? 'ok' : 'bad', PHP_VERSION . ($phpOk ? '' : ' — minimal 7.4'));
    foreach (['pdo_mysql' => 'Database', 'mbstring' => 'Teks', 'openssl' => 'Enkripsi',
              'json' => 'JSON', 'simplexml' => 'Impor XML dokumentasi', 'dom' => 'Parser XML', 'zip' => 'Impor paket ZIP'] as $ext => $need) {
        $has = extension_loaded($ext);
        row('Ekstensi ' . $ext, $has ? 'ok' : 'bad',
            $has ? 'tersedia (' . $need . ')' : 'TIDAK ADA — dibutuhkan untuk ' . $need);
    }
    row('output_buffering', 'ok', ini_get('output_buffering') ?: '0');
    // ---- Batas unggah: bandingkan php.ini dengan batas aplikasi ----
    $upIni  = ini_get('upload_max_filesize');
    $postIni = ini_get('post_max_size');
    $upBytes   = upload_limit_bytes($upIni);
    $postBytes = upload_limit_bytes($postIni);
    $needPdf   = defined('DOCS_MAX_PDF_SIZE') ? DOCS_MAX_PDF_SIZE : 25 * 1024 * 1024;
    $needImage = defined('DOCS_MAX_IMAGE_SIZE') ? DOCS_MAX_IMAGE_SIZE : 5 * 1024 * 1024;

    // upload_max_filesize menentukan berkas TERBESAR yang bisa masuk
    if ($upBytes < 0 || $upBytes >= $needPdf) {
        row('upload_max_filesize', 'ok', $upIni . ' — cukup untuk PDF ' . format_bytes($needPdf));
    } else {
        row('upload_max_filesize', 'warn',
            $upIni . ' — KURANG dari batas aplikasi ' . format_bytes($needPdf)
            . '. Naikkan di php.ini/.user.ini atau turunkan DOCS_MAX_PDF_SIZE.');
    }

    // post_max_size harus > upload_max_filesize karena ZIP + lampiran dikirim satu POST
    if ($postBytes < 0) {
        row('post_max_size', 'ok', $postIni . ' — tanpa batas');
    } elseif ($upBytes > 0 && $postBytes <= $upBytes) {
        row('post_max_size', 'warn',
            $postIni . ' — sebaiknya > upload_max_filesize (' . $upIni . ').'
            . ' Bila mengunggah ZIP + PDF sekaligus, naikkan minimal 2× (mis. 40M).');
    } else {
        row('post_max_size', 'ok', $postIni);
    }

    $pdfOk = ($upBytes < 0) || ($upBytes >= $needPdf);
    row('Batas PDF dokumentasi', $pdfOk ? 'ok' : 'warn',
        'Efektif ' . format_bytes(min_limit($needPdf, $upBytes))
        . ' (aplikasi ' . format_bytes($needPdf) . ', server ' . ($upBytes < 0 ? 'tanpa batas' : format_bytes($upBytes)) . ')');

    $imgOk = ($upBytes < 0) || ($upBytes >= $needImage);
    row('Batas gambar dokumentasi', $imgOk ? 'ok' : 'warn',
        'Efektif ' . format_bytes(min_limit($needImage, $upBytes)));

    // max_file_uploads membatasi jumlah lampiran per kiriman (default PHP hanya 20)
    $maxFiles = (int)ini_get('max_file_uploads');
    row('max_file_uploads', ($maxFiles > 0 && $maxFiles < 20) ? 'warn' : 'ok',
        $maxFiles > 0 ? $maxFiles . ' berkas per kiriman' : 'tanpa batas');

    row('Tempat sementara unggahan', (($tmpDir = ini_get('upload_tmp_dir')) || is_dir(sys_get_temp_dir())) ? 'ok' : 'warn',
        $tmpDir ?: sys_get_temp_dir());
    row('Timezone server', 'ok', date_default_timezone_get() . ' — ' . date('d M Y H:i'));
});

// ---------------- 2. File & folder ----------------
section('File & Folder', function () use ($root, $configFile) {
    row('config/config.php', file_exists($configFile) ? 'ok' : 'bad',
        file_exists($configFile) ? 'ada' : 'TIDAK ADA — salin config/config.example.php lalu isi kredensial');

    $required = [
        'includes/session.php', 'includes/auth.php', 'includes/db.php', 'includes/url.php',
        'includes/functions.php', 'includes/header.php', 'includes/footer.php', 'includes/sidebar.php',
        'includes/ticket.php', 'includes/ticket_actions.php', 'includes/network.php',
        'includes/settings.php', 'includes/notifier.php', 'includes/sla.php',
        'includes/reports.php', 'includes/pdf.php', 'includes/docs.php', 'includes/docs_import.php',
    ];
    foreach ($required as $f) {
        row($f, file_exists($root . '/' . $f) ? 'ok' : 'bad', file_exists($root . '/' . $f) ? 'ada' : 'HILANG — upload ulang file ini');
    }

    // Cek khusus: session.php harus memuat auth.php (penyebab fatal is_it())
    $sess = @file_get_contents($root . '/includes/session.php');
    $sessOk = $sess !== false && strpos($sess, "'auth.php'") !== false;
    row('session.php memuat auth.php', $sessOk ? 'ok' : 'bad',
        $sessOk ? 'benar — is_it()/current_user() tersedia'
                : 'SALAH — inilah penyebab "Call to undefined function is_it()". Upload includes/session.php versi terbaru');

    $upload = $root . '/uploads/tickets';
    $uploadOk = is_dir($upload) && is_writable($upload);
    row('uploads/tickets (writable)', $uploadOk ? 'ok' : 'bad',
        is_dir($upload) ? (is_writable($upload) ? 'bisa ditulis' : 'ada tapi TIDAK bisa ditulis — chmod 755') : 'TIDAK ADA — buat folder + chmod 755');

    $docsDir = $root . '/uploads/docs';
    $docsOk = is_dir($docsDir) && is_writable($docsDir);
    row('uploads/docs (writable)', $docsOk ? 'ok' : 'bad',
        is_dir($docsDir)
            ? (is_writable($docsDir) ? 'bisa ditulis — siap menerima gambar & PDF dokumentasi' : 'ada tapi TIDAK bisa ditulis — chmod 755')
            : 'TIDAK ADA — buat folder uploads/docs + chmod 755');

    $dompdf = file_exists($root . '/library/dompdf/autoload.inc.php') || file_exists($root . '/library/dompdf/vendor/autoload.php');
    row('domPDF', $dompdf ? 'ok' : 'warn', $dompdf ? 'terpasang' : 'belum terpasang — export PDF jatuh ke mode preview/cetak');
});

// ---------------- 3. Config & koneksi DB ----------------
$pdo = null; $usersPdo = null; $cfgErr = '';
section('Konfigurasi & Database', function () use ($configFile, $root, &$pdo, &$usersPdo, &$cfgErr) {
    if (!file_exists($configFile)) {
        row('Memuat config', 'bad', 'config/config.php belum ada — pemeriksaan database dilewati');
        $cfgErr = 'no-config';
        return;
    }
    try {
        require $configFile;
        row('Memuat config', 'ok', 'config/config.php tidak menghasilkan error');
    } catch (Throwable $e) {
        row('Memuat config', 'bad', 'ERROR: ' . htmlspecialchars($e->getMessage()));
        $cfgErr = $e->getMessage();
        return;
    }

    $consts = ['APP_NAME', 'APP_URL', 'DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'DB_CHARSET',
               'USERS_DB_HOST', 'USERS_DB_NAME', 'USERS_DB_USER', 'USERS_DB_PASS', 'USERS_DB_CHARSET',
               'UPLOAD_DIR', 'UPLOAD_MAX_SIZE', 'DEV_MODE', 'LOGO_URL', 'AVATAR_BASE_URL'];
    $missing = [];
    foreach ($consts as $c) {
        if (!defined($c)) $missing[] = $c;
    }
    row('Konstanta konfigurasi', empty($missing) ? 'ok' : 'bad',
        empty($missing) ? count($consts) . ' konstanta lengkap'
            : 'BELUM Didefinisikan: ' . implode(', ', $missing) . ' — config.php Anda lebih lama dari config.example.php');

    if (defined('DEV_MODE') && DEV_MODE === true) {
        row('DEV_MODE', 'warn', 'true — matikan (false) di production');
    } else {
        row('DEV_MODE', 'ok', 'false');
    }


    // Koneksi helpdesk
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
            DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                               PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        row('Koneksi database helpdesk', 'ok', DB_NAME . ' @ ' . DB_HOST);
    } catch (Throwable $e) {
        row('Koneksi database helpdesk', 'bad', 'GAGAL: ' . htmlspecialchars($e->getMessage()));
        return;
    }

    // Tabel wajib
    $tables = [
        'tickets' => 'Batch 1', 'categories' => 'Batch 1', 'ticket_comments' => 'Batch 1',
        'ticket_attachments' => 'Batch 1', 'ticket_history' => 'Batch 1', 'notifications' => 'Batch 1',
        'faq_articles' => 'Batch 2', 'sla_policies' => 'Batch 3', 'it_staff' => 'Batch 3',
        'system_settings' => 'Batch 5', 'rooms' => 'Batch 4', 'network_checks' => 'Batch 4',
        'notification_logs' => 'Batch 5', 'documents' => 'Batch 8',
        'document_sections' => 'Batch 8', 'document_files' => 'Batch 8',
        'document_imports' => 'Batch 8', 'document_views' => 'Batch 8',
        'document_acknowledgements' => 'Batch 9 (SOP)',
        'faq_categories' => 'Batch 10 (FAQ per aplikasi)',
    ];
    $existing = [];
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM) as $r) $existing[] = $r[0];
    $missingTables = [];
    foreach ($tables as $t => $batch) {
        if (!in_array($t, $existing, true)) $missingTables[] = $t . ' (' . $batch . ')';
    }
    row('Tabel database', empty($missingTables) ? 'ok' : 'bad',
        empty($missingTables) ? count($existing) . ' tabel tersedia'
            : 'BELUM ADA: ' . implode(', ', $missingTables) . ' — jalankan schema.sql / migrasi');

    // Kolom kritis (fitur lintas batch)
    $critical = [
        'tickets' => ['room_id' => 'Batch 4', 'is_network_complaint' => 'Batch 4', 'technician_result' => 'Batch 4',
                      'sla_response_due_at' => 'Batch 3', 'sla_breached' => 'Batch 3', 'escalate_level' => 'Batch 3',
                      'rating' => 'Batch 2'],
        'documents' => ['slug' => 'Batch 8', 'title' => 'Batch 8', 'category' => 'Batch 8',
                        'cover_image' => 'Batch 8', 'is_published' => 'Batch 8', 'views' => 'Batch 8',
                        'doc_type' => 'Batch 9 (SOP)', 'sop_number' => 'Batch 9 (SOP)',
                        'sop_status' => 'Batch 9 (SOP)', 'review_date' => 'Batch 9 (SOP)',
                        'is_mandatory' => 'Batch 9 (SOP)'],
        'document_sections' => ['document_id' => 'Batch 8', 'anchor' => 'Batch 8', 'body_html' => 'Batch 8',
                                'level' => 'Batch 8', 'sort_order' => 'Batch 8'],
        'document_files' => ['document_id' => 'Batch 8', 'kind' => 'Batch 8', 'file_path' => 'Batch 8',
                             'mime_type' => 'Batch 8', 'download_count' => 'Batch 8'],
        'faq_articles' => ['faq_category_id' => 'Batch 10', 'question' => 'Batch 10',
                           'source_key' => 'Batch 10', 'sort_order' => 'Batch 10'],
    ];
    foreach ($critical as $t => $cols) {
        if (!in_array($t, $existing, true)) continue;
        $have = [];
        foreach ($pdo->query('SHOW COLUMNS FROM `' . $t . '`')->fetchAll() as $c) $have[] = $c['Field'];
        $miss = [];
        foreach ($cols as $col => $batch) {
            if (!in_array($col, $have, true)) $miss[] = $col . ' (' . $batch . ')';
        }
        row('Kolom tabel ' . $t, empty($miss) ? 'ok' : 'bad',
            empty($miss) ? 'kolom fitur lengkap'
                : 'KURANG: ' . implode(', ', $miss) . ' — jalankan migrasi batch terkait');
    }

    // Kategori FAQ per aplikasi (Batch 10)
    if (in_array('faq_categories', $existing, true) && in_array('faq_articles', $existing, true)) {
        try {
            $rootCount = (int)$pdo->query('SELECT COUNT(*) c FROM faq_categories WHERE parent_id IS NULL')->fetch()['c'];
            $appCount  = (int)$pdo->query('SELECT COUNT(*) c FROM faq_categories WHERE parent_id IS NOT NULL')->fetch()['c'];
            $faqTotal  = (int)$pdo->query('SELECT COUNT(*) c FROM faq_articles')->fetch()['c'];
            $faqLinked = (int)$pdo->query('SELECT COUNT(*) c FROM faq_articles WHERE faq_category_id IS NOT NULL')->fetch()['c'];
            row('Kategori FAQ', $rootCount > 0 ? 'ok' : 'warn',
                $rootCount . ' kategori induk, ' . $appCount . ' sub-kategori aplikasi'
                . ($rootCount === 0 ? ' — jalankan database/migration_batch10.sql' : ''));
            row('Artikel FAQ berkategori', $faqTotal > 0 && $faqLinked === $faqTotal ? 'ok' : 'warn',
                $faqLinked . ' dari ' . $faqTotal . ' artikel tertaut kategori'
                . ($faqTotal === 0 ? ' — impor database/seed/faq/faq_apps.sql' : ''));
        } catch (Throwable $e) {
            row('Kategori FAQ', 'warn', 'Tidak dapat diperiksa: ' . htmlspecialchars($e->getMessage()));
        }
    }

    // Data minimal
    $catCount = (int)$pdo->query('SELECT COUNT(*) c FROM categories')->fetch()['c'];
    row('Kategori tiket', $catCount > 0 ? 'ok' : 'warn', $catCount . ' kategori');

    if (in_array('documents', $existing, true)) {
        $docCount = 0;
        $pdfCount = 0;
        try {
            $docCount = (int)$pdo->query('SELECT COUNT(*) c FROM documents')->fetch()['c'];
            $published = (int)$pdo->query('SELECT COUNT(*) c FROM documents WHERE is_published = 1')->fetch()['c'];
            $pdfCount = (int)$pdo->query("SELECT COUNT(*) c FROM document_files WHERE kind = 'pdf'")->fetch()['c'];
        } catch (Throwable $e) {
            $published = 0;
        }
        row('Dokumentasi & SOP', $docCount > 0 ? 'ok' : 'warn',
            $docCount > 0
                ? $docCount . ' dokumen (' . $published . ' terbit)'
                : 'belum ada dokumen — impor melalui menu Kelola Dokumentasi, atau jalankan database/seed/docs/seed.sql');
        row('Paket PDF dokumentasi', $pdfCount > 0 ? 'ok' : 'warn', $pdfCount . ' file PDF dapat diunduh');
    }

    // Koneksi users (SSO)
    try {
        $usersPdo = new PDO('mysql:host=' . USERS_DB_HOST . ';dbname=' . USERS_DB_NAME . ';charset=' . USERS_DB_CHARSET,
            USERS_DB_USER, USERS_DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                                           PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        row('Koneksi database users (SSO)', 'ok', USERS_DB_NAME . ' @ ' . USERS_DB_HOST);
        $userCols = [];
        foreach ($usersPdo->query('SHOW COLUMNS FROM users')->fetchAll() as $c) $userCols[] = $c['Field'];
        $need = ['id', 'name', 'username', 'email', 'role', 'position', 'division', 'department', 'avatar'];
        $miss = array_diff($need, $userCols);
        row('Kolom tabel users', empty($miss) ? 'ok' : 'bad',
            empty($miss) ? 'kolom SSO lengkap' : 'KURANG: ' . implode(', ', $miss));
        row('Jumlah user', 'ok', (int)$usersPdo->query('SELECT COUNT(*) c FROM users')->fetch()['c'] . ' user');
    } catch (Throwable $e) {
        row('Koneksi database users (SSO)', 'warn', 'GAGAL: ' . htmlspecialchars($e->getMessage())
            . ' — login SSO & nama bidang tidak akan tampil');
    }
});

// ---------------- 4. Session ----------------
section('Session & Login', function () {
    row('session.save_path', is_writable(session_save_path() ?: sys_get_temp_dir()) ? 'ok' : 'bad',
        (session_save_path() ?: sys_get_temp_dir()) . (is_writable(session_save_path() ?: sys_get_temp_dir()) ? ' (writable)' : ' (TIDAK writable)'));
    row('SSO terdeteksi', !empty($_SESSION['user_id']) ? 'ok' : 'warn',
        !empty($_SESSION['user_id'])
            ? 'sudah login sebagai ' . htmlspecialchars($_SESSION['user_name'] ?? '-')
            : 'belum login (normal jika membuka halaman ini langsung) — login dulu di https://lju.co.id/dashboard/');
    row('Domain cookie', 'ok', '.lju.co.id');
});

// ---------------- Ringkasan ----------------
$total = $ok + $warn + $bad;
if ($bad > 0) {
    $cls = 'alert-bad';
    $msg = '<strong>' . $bad . ' masalah kritis ditemukan.</strong> Perbaiki item bertanda &#10005; terlebih dahulu, mulai dari yang paling atas.';
} elseif ($warn > 0) {
    $cls = 'alert-warn';
    $msg = '<strong>Semua syarat wajib terpenuhi.</strong> Ada ' . $warn . ' item opsional yang belum siap.';
} else {
    $cls = 'alert-ok';
    $msg = '<strong>Semua ' . $total . ' pemeriksaan lulus.</strong> Aplikasi siap digunakan.';
}
echo '<div class="install-alert ' . $cls . '">' . $msg . '</div>';
echo '<div class="install-alert alert-warn" style="background:#eff6ff;border-color:#bfdbfe;color:#1e40af">'
   . 'Jika masih muncul <strong>HTTP ERROR 500</strong>, buka file <code>error_log</code> di folder aplikasi '
   . 'atau cek <em>Error Log</em> cPanel, lalu kirim 10 baris terakhir ke tim IT.</div>';
?>
</div>
</body>
</html>
