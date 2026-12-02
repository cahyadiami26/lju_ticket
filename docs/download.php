<?php
/**
 * Unduh / tampilkan berkas dokumentasi (Batch 8).
 *   ?id=123           → unduh PDF (attachment) atau lihat gambar (inline)
 *   ?id=123&inline=1  → PDF dibuka di browser (bukan unduh)
 *
 * Akses: user yang sudah login (semua karyawan boleh membaca dokumentasi terbit).
 */
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/docs.php';

$fileId = (int)($_GET['id'] ?? 0);
$inline = !empty($_GET['inline']);

if ($fileId <= 0) {
    http_response_code(400);
    exit('Parameter file tidak valid.');
}

$file = null;
$doc  = null;
try {
    $stmt = $pdo->prepare(
        'SELECT f.*, d.slug, d.title, d.is_published, d.id AS doc_id
         FROM document_files f JOIN documents d ON d.id = f.document_id
         WHERE f.id = ? LIMIT 1'
    );
    $stmt->execute([$fileId]);
    $file = $stmt->fetch() ?: null;
} catch (Throwable $e) {
    error_log('[DOCS DOWNLOAD] ' . $e->getMessage());
}

if (!$file) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

$isIt = is_it($pdo);
if (!(int)$file['is_published'] && !$isIt) {
    http_response_code(404);
    exit('Berkas tidak tersedia.');
}

// Path aman: harus di dalam uploads/docs
$docsRoot = realpath(docs_base_dir());
if ($docsRoot === false) {
    http_response_code(404);
    exit('Folder dokumentasi tidak ditemukan.');
}
$relPath = ltrim(str_replace('\\', '/', (string)$file['file_path']), '/');
if (strpos($relPath, '..') !== false) {
    http_response_code(400);
    exit('Path berkas tidak valid.');
}
$absolute = realpath($docsRoot . '/' . $relPath);
if ($absolute === false || strpos(str_replace('\\', '/', $absolute), str_replace('\\', '/', $docsRoot)) !== 0 || !is_file($absolute)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan di server.');
}

$isPdf = ($file['kind'] === 'pdf');
if ($isPdf) {
    docs_record_download($pdo, (int)$file['id']);
}

$downloadName = $file['file_name'] ?: basename($absolute);
$downloadName = preg_replace('/[\r\n"]/', '', $downloadName);

$mime = $file['mime_type'] ?: ($isPdf ? 'application/pdf' : 'application/octet-stream');
$allowedMime = ['application/pdf', 'image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/svg+xml'];
if (!in_array($mime, $allowedMime, true)) {
    $mime = $isPdf ? 'application/pdf' : 'application/octet-stream';
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($absolute));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, must-revalidate');

if ($isPdf && !$inline) {
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
} elseif ($isPdf) {
    header('Content-Disposition: inline; filename="' . $downloadName . '"');
} else {
    // gambar ditampilkan inline
    header('Content-Disposition: inline; filename="' . $downloadName . '"');
}

readfile($absolute);
exit;
