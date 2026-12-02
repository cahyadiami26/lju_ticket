<?php
/**
 * Modul Dokumentasi Aplikasi & SOP (Batch 8).
 *
 * Berkas ini berisi:
 *  - pembacaan dokumen + daftar isi (TOC)
 *  - statistik pembacaan
 *  - sanitasi HTML isi dokumen (whitelist tag)
 *  - helper tampilan (kartu, ikon file, ukuran file)
 *
 * Tanpa library eksternal. Gambar & PDF disimpan pada uploads/docs/<slug>/.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/url.php';
require_once __DIR__ . '/../includes/constants.php';

/** Folder akar penyimpanan file dokumentasi. */
function docs_base_dir() {
    return __DIR__ . '/../uploads/docs';
}

/** Path absolut folder satu dokumen. */
function docs_document_dir($slug) {
    return docs_base_dir() . '/' . preg_replace('/[^a-z0-9\-_]/', '', strtolower((string)$slug));
}

/** URL folder satu dokumen (untuk <img src>). */
function docs_document_url($slug) {
    return 'uploads/docs/' . rawurlencode(preg_replace('/[^a-z0-9\-_]/', '', strtolower((string)$slug)));
}

/** Buat folder (rekursif) dengan pengaman .htaccess. */
function docs_ensure_dir($dir) {
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return false;
    }
    if (!file_exists($dir . '/.htaccess')) {
        @file_put_contents(
            $dir . '/.htaccess',
            "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|cgi|pl)$\">\n"
            . "    <IfModule mod_authz_core.c>\n        Require all denied\n    </IfModule>\n"
            . "    <IfModule !mod_authz_core.c>\n        Order allow,deny\n        Deny from all\n    </IfModule>\n"
            . "</FilesMatch>\n"
        );
    }
    return true;
}

/** Daftar kategori kartu (label tampilan). */
function docs_categories() {
    return [
        'operasional'  => 'Operasional & Proyek',
        'administrasi' => 'Administrasi & Tata Usaha',
        'teknis'       => 'Teknis & Keamanan',
    ];
}

/** Label kategori (fallback: rapi otomatis). */
function docs_category_label($key) {
    $map = docs_categories();
    return $map[$key] ?? ucfirst(str_replace('_', ' ', (string)$key));
}

/** Bersihkan slug: huruf kecil, angka, tanda hubung. */
function docs_slugify($text) {
    $text = strtolower(trim((string)$text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text === '' ? 'dokumen' : substr($text, 0, 150);
}

/** Ambil satu dokumen berdasarkan slug (default: hanya yang terbit). */
function docs_get_by_slug($pdo, $slug, $includeUnpublished = false) {
    try {
        $sql = 'SELECT * FROM documents WHERE slug = ?';
        if (!$includeUnpublished) {
            $sql .= ' AND is_published = 1';
        }
        $sql .= ' LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        error_log('[DOCS GET] ' . $e->getMessage());
        return null;
    }
}

/** Ambil dokumen berdasarkan id. */
function docs_get_by_id($pdo, $id) {
    try {
        $stmt = $pdo->prepare('SELECT * FROM documents WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$id]);
        return $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        error_log('[DOCS GET ID] ' . $e->getMessage());
        return null;
    }
}

/**
 * Daftar dokumen.
 * @param array $opts q (pencarian), category, only_published, limit, order
 */
function docs_list($pdo, array $opts = []) {
    $q        = trim((string)($opts['q'] ?? ''));
    $category = trim((string)($opts['category'] ?? ''));
    $published = array_key_exists('only_published', $opts) ? (bool)$opts['only_published'] : true;
    $limit    = max(0, (int)($opts['limit'] ?? 0));

    $where = [];
    $params = [];
    if ($published) {
        $where[] = 'd.is_published = 1';
    }
    if ($category !== '') {
        $where[] = 'd.category = ?';
        $params[] = $category;
    }
    if ($q !== '') {
        $where[] = '(d.title LIKE ? OR d.subtitle LIKE ? OR d.summary LIKE ? OR d.owner LIKE ?'
            . ' OR EXISTS (SELECT 1 FROM document_sections s WHERE s.document_id = d.id AND (s.title LIKE ? OR s.body_html LIKE ?)))';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like, $like, $like);
    }

    $sql = 'SELECT d.*,'
        . ' (SELECT COUNT(*) FROM document_sections s WHERE s.document_id = d.id) AS sections_count,'
        . " (SELECT COUNT(*) FROM document_files f WHERE f.document_id = d.id AND f.kind = 'pdf') AS pdf_count"
        . ' FROM documents d';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY d.sort_order ASC, d.title ASC';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . $limit;
    }

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[DOCS LIST] ' . $e->getMessage());
        return [];
    }
}

/** Daftar isi (TOC) sebuah dokumen, terurut. */
function docs_sections($pdo, $documentId) {
    try {
        $stmt = $pdo->prepare('SELECT * FROM document_sections WHERE document_id = ? ORDER BY sort_order ASC, id ASC');
        $stmt->execute([(int)$documentId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[DOCS SECTIONS] ' . $e->getMessage());
        return [];
    }
}

/** File (gambar/pdf) milik dokumen. */
function docs_files($pdo, $documentId, $kind = null) {
    try {
        if ($kind !== null) {
            $stmt = $pdo->prepare('SELECT * FROM document_files WHERE document_id = ? AND kind = ? ORDER BY sort_order, id');
            $stmt->execute([(int)$documentId, $kind]);
        } else {
            $stmt = $pdo->prepare('SELECT * FROM document_files WHERE document_id = ? ORDER BY sort_order, id');
            $stmt->execute([(int)$documentId]);
        }
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[DOCS FILES] ' . $e->getMessage());
        return [];
    }
}

/** Ringkasan angka untuk header portal dokumentasi. */
function docs_portal_stats($pdo) {
    $out = ['documents' => 0, 'sections' => 0, 'pdf' => 0, 'views' => 0, 'categories' => 0];
    try {
        $out['documents'] = (int)$pdo->query('SELECT COUNT(*) c FROM documents WHERE is_published = 1')->fetch()['c'];
        $out['categories'] = (int)$pdo->query('SELECT COUNT(DISTINCT category) c FROM documents WHERE is_published = 1')->fetch()['c'];
        $out['sections'] = (int)$pdo->query(
            'SELECT COUNT(*) c FROM document_sections s JOIN documents d ON d.id = s.document_id WHERE d.is_published = 1'
        )->fetch()['c'];
        $out['pdf'] = (int)$pdo->query(
            "SELECT COUNT(*) c FROM document_files f JOIN documents d ON d.id = f.document_id WHERE f.kind = 'pdf' AND d.is_published = 1"
        )->fetch()['c'];
        $out['views'] = (int)$pdo->query('SELECT COALESCE(SUM(views),0) c FROM documents WHERE is_published = 1')->fetch()['c'];
    } catch (Throwable $e) {
        error_log('[DOCS STATS] ' . $e->getMessage());
    }
    return $out;
}

/** Catat satu kali pembacaan dokumen (counter + statistik harian). */
function docs_record_view($pdo, $documentId, $userId = null) {
    try {
        $pdo->prepare('UPDATE documents SET views = views + 1 WHERE id = ?')->execute([(int)$documentId]);
        $pdo->prepare(
            'INSERT INTO document_views (document_id, user_id, view_date, views) VALUES (?, ?, CURDATE(), 1)
             ON DUPLICATE KEY UPDATE views = views + 1'
        )->execute([(int)$documentId, $userId !== null ? (int)$userId : null]);
    } catch (Throwable $e) {
        error_log('[DOCS VIEW] ' . $e->getMessage());
    }
}

/** Tambah penghitung unduhan file. */
function docs_record_download($pdo, $fileId) {
    try {
        $pdo->prepare('UPDATE document_files SET download_count = download_count + 1 WHERE id = ?')->execute([(int)$fileId]);
        return true;
    } catch (Throwable $e) {
        error_log('[DOCS DL] ' . $e->getMessage());
        return false;
    }
}

/**
 * Sanitasi HTML dari XML impor.
 * Whitelist tag + atribut aman; gambar hanya boleh mengarah ke folder dokumentasi.
 */
function docs_sanitize_html($html) {
    $html = (string)$html;
    if (trim($html) === '') {
        return '';
    }
    // Buang blok berbahaya lebih dulu
    $html = preg_replace('#<\s*(script|style|iframe|object|embed|form|input|link|meta)\b[^>]*>.*?<\s*/\s*\1\s*>#is', '', $html);
    $html = preg_replace('#<\s*(script|style|iframe|object|embed|form|input|link|meta)\b[^>]*/?>#is', '', $html);

    $allowed = [
        'p', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's', 'small', 'sup', 'sub',
        'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'h2', 'h3', 'h4', 'h5', 'h6',
        'blockquote', 'pre', 'code',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col',
        'figure', 'figcaption', 'img', 'a', 'span', 'div', 'mark', 'abbr',
    ];
    $attrAllowed = [
        'a'      => ['href', 'title', 'target', 'rel'],
        'img'    => ['src', 'alt', 'title', 'width', 'height'],
        'th'     => ['colspan', 'rowspan', 'scope'],
        'td'     => ['colspan', 'rowspan'],
        'col'    => ['span'],
        'colgroup' => ['span'],
        'span'   => ['class'],
        'div'    => ['class'],
        'p'      => ['class'],
        'code'   => ['class'],
        'pre'    => ['class'],
        'abbr'   => ['title'],
    ];
    $selfClosing = ['br', 'hr', 'img', 'col'];

    // Tokenisasi tag dengan regex sederhana (aman untuk HTML hasil konversi XML)
    $out = '';
    $offset = 0;
    $len = strlen($html);
    while ($offset < $len) {
        $lt = strpos($html, '<', $offset);
        if ($lt === false) {
            $out .= substr($html, $offset);
            break;
        }
        // teks sebelum tag — dibiarkan apa adanya (entitas &amp; dsb. tetap benar).
        // Aman karena tokenizer memecah pada '<', sehingga teks tak mungkin memuat tag.
        if ($lt > $offset) {
            $out .= substr($html, $offset, $lt - $offset);
        }
        $gt = strpos($html, '>', $lt);
        if ($gt === false) {
            $out .= substr($html, $lt);
            break;
        }
        $rawTag = substr($html, $lt, $gt - $lt + 1);
        $offset = $gt + 1;

        // komentar / deklarasi dibuang
        if (preg_match('#^<\s*[!?/]#', $rawTag) && !preg_match('#^<\s*/#', $rawTag)) {
            continue;
        }

        if (!preg_match('#^<\s*(/?)\s*([a-zA-Z0-9]+)([^>]*)>$#', $rawTag, $m)) {
            $out .= htmlspecialchars($rawTag, ENT_NOQUOTES, 'UTF-8');
            continue;
        }
        $closing = $m[1] === '/';
        $tag = strtolower($m[2]);
        $attrRaw = $m[3];

        if (!in_array($tag, $allowed, true)) {
            continue; // tag tidak diizinkan → dibuang, isi teks tetap
        }
        if ($closing) {
            if (in_array($tag, $selfClosing, true)) {
                continue;
            }
            $out .= '</' . $tag . '>';
            continue;
        }

        // atribut
        $attrs = '';
        $allowedForTag = $attrAllowed[$tag] ?? [];
        if (!empty($allowedForTag) && preg_match_all('#([a-zA-Z\-]+)\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))#', $attrRaw, $am, PREG_SET_ORDER)) {
            foreach ($am as $a) {
                $name = strtolower($a[1]);
                if (!in_array($name, $allowedForTag, true)) {
                    continue;
                }
                $value = $a[3] !== '' ? $a[3] : ($a[4] !== '' ? $a[4] : $a[5]);
                $value = trim($value);

                if ($name === 'href' || $name === 'src') {
                    if ($name === 'href') {
                        // hanya http(s), mailto, atau tautan relatif/#anchor
                        if (!preg_match('#^(https?://|mailto:|/|\#|\./|\.\./)#i', $value)) {
                            continue;
                        }
                    } else {
                        // gambar: hanya berkas lokal dokumentasi (tanpa skema / protokol)
                        if (preg_match('#^(https?:|//|data:|javascript:)#i', $value)) {
                            continue;
                        }
                    }
                    $value = preg_replace('/[\x00-\x1F]/', '', $value);
                }
                if ($name === 'target' && $value !== '_blank') {
                    continue;
                }
                $attrs .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
            }
        }
        if ($tag === 'a' && strpos($attrs, 'target=') !== false && strpos($attrs, 'rel=') === false) {
            $attrs .= ' rel="noopener noreferrer"';
        }
        if (in_array($tag, $selfClosing, true)) {
            $out .= '<' . $tag . $attrs . '>';
        } else {
            $out .= '<' . $tag . $attrs . '>';
        }
    }
    return $out;
}

/**
 * Siapkan HTML dokumen untuk ditampilkan.
 *
 * Isi disimpan dengan path gambar relatif ("uploads/docs/<slug>/file.png") agar
 * portabel. Karena halaman baca berada di /docs/index.php, path harus diberi
 * prefix base URL aplikasi — kalau tidak, browser akan mencari di /docs/uploads/...
 */
function docs_render_html($html) {
    $html = (string)$html;
    if ($html === '') {
        return '';
    }
    $base = app_base_url();
    return preg_replace(
        '#(<img\b[^>]*\bsrc\s*=\s*")(?!/|https?:|data:)(uploads/)#i',
        '$1' . $base . '/$2',
        $html
    );
}

/** Ukuran file dalam bentuk manusiawi. */
function docs_format_size($bytes) {
    $bytes = (int)$bytes;
    if ($bytes <= 0) return '-';
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return ($i === 0 ? (int)$bytes : number_format($bytes, 1, ',', '.')) . ' ' . $units[$i];
}

/** Estimasi waktu baca (menit) dari jumlah kata. */
function docs_read_minutes($sections) {
    $words = 0;
    foreach ($sections as $s) {
        $text = trim(strip_tags((string)($s['body_html'] ?? '')));
        if ($text !== '') {
            $words += count(preg_split('/\s+/', $text));
        }
        $words += count(preg_split('/\s+/', (string)($s['title'] ?? '')));
    }
    return max(1, (int)ceil($words / 200));
}

/** Ikon sederhana per jenis file/ekstensi. */
function docs_file_icon($ext) {
    $ext = strtolower((string)$ext);
    if ($ext === 'pdf') return '📄';
    if (in_array($ext, ['doc', 'docx'], true)) return '📝';
    if (in_array($ext, ['xls', 'xlsx', 'csv'], true)) return '📊';
    if (in_array($ext, ['ppt', 'pptx'], true)) return '📈';
    if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], true)) return '🖼';
    if (in_array($ext, ['zip', 'rar', '7z'], true)) return '🗜';
    return '📎';
}

/** Dokumen unggulan (jumlah dilihat terbanyak). */
function docs_popular($pdo, $limit = 4) {
    try {
        $stmt = $pdo->prepare(
            'SELECT * FROM documents WHERE is_published = 1 ORDER BY views DESC, title ASC LIMIT ' . max(1, (int)$limit)
        );
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[DOCS POPULAR] ' . $e->getMessage());
        return [];
    }
}

/** Total unduhan seluruh dokumen. */
function docs_download_total($pdo) {
    try {
        return (int)$pdo->query("SELECT COALESCE(SUM(download_count),0) c FROM document_files WHERE kind = 'pdf'")->fetch()['c'];
    } catch (Throwable $e) {
        return 0;
    }
}
