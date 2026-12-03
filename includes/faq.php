<?php
/**
 * Modul FAQ / Knowledge Base (Batch 10) — kategori hierarkis per aplikasi.
 *
 * Struktur kategori:
 *   faq_categories (parent_id NULL)          → kategori induk, mis. "Aplikasi Perusahaan"
 *     └── faq_categories (parent_id = induk) → sub-kategori per aplikasi, mis. "Naskah Dinas"
 *           └── faq_articles.faq_category_id
 *
 * Isi artikel disimpan sebagai teks sederhana dengan penanda **tebal** dan URL,
 * lalu dirender oleh faq_render_content(). Tidak ada HTML mentah dari database
 * yang dicetak langsung, sehingga aman dari XSS.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

/** Ikon bawaan bila kategori tidak punya ikon. */
function faq_default_icon() {
    return '❓';
}

/**
 * Semua kategori FAQ aktif, terurut induk lalu sub.
 * @return array [id => row] dengan tambahan 'children' => [id, ...]
 */
function faq_categories_all($pdo, $activeOnly = true) {
    try {
        $sql = 'SELECT * FROM faq_categories';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY sort_order ASC, name ASC';
        $rows = $pdo->query($sql)->fetchAll();
    } catch (Throwable $e) {
        error_log('[FAQ CATS] ' . $e->getMessage());
        return ['byId' => [], 'roots' => [], 'children' => []];
    }

    $byId = [];
    foreach ($rows as $r) {
        $r['children'] = [];
        $byId[(int)$r['id']] = $r;
    }
    $roots = [];
    foreach ($byId as $id => $r) {
        $parent = (int)($r['parent_id'] ?? 0);
        if ($parent > 0 && isset($byId[$parent])) {
            $byId[$parent]['children'][] = $id;
        } else {
            $roots[] = $id;
        }
    }
    return ['byId' => $byId, 'roots' => $roots];
}

/** Ambil satu kategori FAQ berdasarkan slug. */
function faq_category_by_slug($pdo, $slug) {
    try {
        $stmt = $pdo->prepare('SELECT * FROM faq_categories WHERE slug = ? LIMIT 1');
        $stmt->execute([(string)$slug]);
        return $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        error_log('[FAQ CAT SLUG] ' . $e->getMessage());
        return null;
    }
}

/** Kategori induk dari sebuah kategori (null bila sudah induk). */
function faq_category_parent($cats, $categoryId) {
    $id = (int)$categoryId;
    if (!isset($cats['byId'][$id])) {
        return null;
    }
    $parent = (int)($cats['byId'][$id]['parent_id'] ?? 0);
    return $parent > 0 && isset($cats['byId'][$parent]) ? $cats['byId'][$parent] : null;
}

/** Jumlah artikel terbit per kategori FAQ: [catId => jumlah] (termasuk anak). */
function faq_counts_by_category($pdo) {
    $out = ['direct' => [], 'total' => []];
    try {
        $rows = $pdo->query(
            'SELECT faq_category_id, COUNT(*) c FROM faq_articles
             WHERE is_published = 1 AND faq_category_id IS NOT NULL
             GROUP BY faq_category_id'
        )->fetchAll();
    } catch (Throwable $e) {
        error_log('[FAQ COUNTS] ' . $e->getMessage());
        return $out;
    }
    foreach ($rows as $r) {
        $out['direct'][(int)$r['faq_category_id']] = (int)$r['c'];
    }
    return $out;
}

/**
 * Daftar artikel FAQ.
 * @param array $opts
 *   q          — kata kunci (judul, pertanyaan, isi, kata kunci)
 *   category   — id kategori (termasuk sub-kategorinya bila induk)
 *   limit      — 0 = semua
 *   sort       — 'manual' (default), 'populer', 'baru'
 */
function faq_list($pdo, array $opts = []) {
    $q        = trim((string)($opts['q'] ?? ''));
    $category = (int)($opts['category'] ?? 0);
    $limit    = max(0, (int)($opts['limit'] ?? 0));
    $sort     = (string)($opts['sort'] ?? 'manual');

    $where  = ['f.is_published = 1'];
    $params = [];

    if ($category > 0) {
        // sertakan sub-kategori jika yang dipilih adalah induk
        $where[] = '(f.faq_category_id = ? OR f.faq_category_id IN (SELECT id FROM faq_categories WHERE parent_id = ?))';
        $params[] = $category;
        $params[] = $category;
    }
    if ($q !== '') {
        $where[] = '(f.title LIKE ? OR f.question LIKE ? OR f.content LIKE ? OR f.keywords LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like);
    }

    $order = 'fc.sort_order ASC, f.sort_order ASC, f.id ASC';
    if ($sort === 'populer') {
        $order = 'f.views DESC, f.sort_order ASC';
    } elseif ($sort === 'baru') {
        $order = 'f.updated_at DESC, f.id DESC';
    }

    $sql = 'SELECT f.*, fc.name AS faq_category_name, fc.slug AS faq_category_slug,
                   fc.icon AS faq_category_icon, fc.parent_id AS faq_category_parent
            FROM faq_articles f
            LEFT JOIN faq_categories fc ON fc.id = f.faq_category_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY ' . $order;
    if ($limit > 0) {
        $sql .= ' LIMIT ' . $limit;
    }

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[FAQ LIST] ' . $e->getMessage());
        return [];
    }
}

/** Ambil satu artikel (hanya yang terbit, kecuali $includeUnpublished). */
function faq_get($pdo, $articleId, $includeUnpublished = false) {
    try {
        $sql = 'SELECT f.*, fc.name AS faq_category_name, fc.slug AS faq_category_slug,
                       fc.icon AS faq_category_icon, fc.parent_id AS faq_category_parent
                FROM faq_articles f
                LEFT JOIN faq_categories fc ON fc.id = f.faq_category_id
                WHERE f.id = ?';
        if (!$includeUnpublished) {
            $sql .= ' AND f.is_published = 1';
        }
        $sql .= ' LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([(int)$articleId]);
        return $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        error_log('[FAQ GET] ' . $e->getMessage());
        return null;
    }
}

/** Tambah penghitung tampilan artikel. */
function faq_record_view($pdo, $articleId) {
    try {
        $pdo->prepare('UPDATE faq_articles SET views = views + 1 WHERE id = ?')->execute([(int)$articleId]);
    } catch (Throwable $e) {
        error_log('[FAQ VIEW] ' . $e->getMessage());
    }
}

/** Statistik ringkas untuk hero FAQ. */
function faq_portal_stats($pdo) {
    $out = ['articles' => 0, 'categories' => 0, 'apps' => 0, 'views' => 0];
    try {
        $out['articles'] = (int)$pdo->query('SELECT COUNT(*) c FROM faq_articles WHERE is_published = 1')->fetch()['c'];
        $out['categories'] = (int)$pdo->query('SELECT COUNT(*) c FROM faq_categories WHERE is_active = 1')->fetch()['c'];
        $out['apps'] = (int)$pdo->query('SELECT COUNT(*) c FROM faq_categories WHERE is_active = 1 AND parent_id IS NOT NULL')->fetch()['c'];
        $out['views'] = (int)$pdo->query('SELECT COALESCE(SUM(views),0) c FROM faq_articles')->fetch()['c'];
    } catch (Throwable $e) {
        error_log('[FAQ STATS] ' . $e->getMessage());
    }
    return $out;
}

/** Artikel terpopuler untuk panel samping. */
function faq_popular($pdo, $limit = 5) {
    return faq_list($pdo, ['limit' => (int)$limit, 'sort' => 'populer']);
}

/**
 * Render isi FAQ yang disimpan sebagai teks sederhana.
 *
 * Mendukung: **tebal**, baris baru, dan URL yang otomatis menjadi tautan.
 * SELURUH teks di-escape lebih dulu sehingga aman dari HTML/JS injection —
 * termasuk artikel lama yang isinya mungkin memuat tanda < >.
 */
function faq_render_content($text) {
    $text = (string)$text;
    if (trim($text) === '') {
        return '';
    }
    // 1) escape seluruh entitas
    $s = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

    // 2) **tebal** → <strong>
    $s = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $s);

    // 3) URL otomatis → tautan (hanya http/https)
    $s = preg_replace_callback(
        '#(?<!["\'=])(https?://[^\s<>()]+)#i',
        function ($m) {
            $url = rtrim($m[1], '.,;:)');
            $tail = substr($m[1], strlen($url));
            return '<a href="' . $url . '" target="_blank" rel="noopener noreferrer">' . $url . '</a>' . $tail;
        },
        $s
    );

    // 4) baris baru → <br> (isi FAQ berupa paragraf pendek)
    $s = nl2br($s, false);

    return $s;
}

/** Potongan teks polos untuk cuplikan kartu (tanpa penanda markdown). */
function faq_excerpt($text, $length = 150) {
    $s = preg_replace('/\*\*(.+?)\*\*/s', '$1', (string)$text);
    $s = preg_replace('#https?://\S+#i', '', $s);
    $s = trim(preg_replace('/\s+/', ' ', $s));
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($s, 0, $length, '…');
    }
    return strlen($s) > $length ? substr($s, 0, $length) . '…' : $s;
}

/** Kata kunci otomatis untuk pencarian (judul + nama aplikasi). */
function faq_keywords($question, $extra = '') {
    $stop = ['yang', 'dan', 'atau', 'untuk', 'dengan', 'pada', 'dari', 'saya', 'apa',
             'apakah', 'bagaimana', 'cara', 'mengapa', 'di', 'ke', 'ini', 'itu', 'bisa',
             'tidak', 'akan', 'sudah', 'belum', 'adalah', 'jika', 'bila', 'ada'];
    $words = preg_split('/[^a-zA-Z0-9]+/', strtolower($question . ' ' . $extra));
    $words = array_filter($words, function ($w) use ($stop) {
        return strlen($w) > 3 && !in_array($w, $stop, true);
    });
    $words = array_slice(array_values(array_unique($words)), 0, 12);
    return implode(' ', $words);
}
