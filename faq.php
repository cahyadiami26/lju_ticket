<?php
/**
 * FAQ / Knowledge Base (Batch 10) — kategori hierarkis per aplikasi.
 *
 *   faq.php                    → beranda FAQ (hero, kategori, artikel populer)
 *   faq.php?kategori=<slug>    → artikel satu aplikasi / satu kategori induk
 *   faq.php?q=<kata>           → hasil pencarian
 *   faq.php?id=<id>            → detail artikel
 *
 * Kategori per aplikasi merupakan sub-kategori dari "Aplikasi Perusahaan".
 */
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/url.php';
require_once __DIR__ . '/includes/faq.php';

$pageTitle = 'FAQ / Knowledge Base';

$articleId  = (int)($_GET['id'] ?? 0);
$search     = trim($_GET['q'] ?? '');
$catSlug    = trim($_GET['kategori'] ?? '');
$cats       = faq_categories_all($pdo);
$counts     = faq_counts_by_category($pdo);
$stats      = faq_portal_stats($pdo);
$activeCat  = $catSlug !== '' ? faq_category_by_slug($pdo, $catSlug) : null;

/** URL daftar artikel untuk sebuah kategori. */
function faq_cat_url($slug, $q = '') {
    $u = url('faq.php') . '?kategori=' . rawurlencode($slug);
    if ($q !== '') {
        $u .= '&q=' . rawurlencode($q);
    }
    return $u;
}

// ------------------------------------------------------------
// A) Detail artikel
// ------------------------------------------------------------
if ($articleId > 0) {
    $article = faq_get($pdo, $articleId);
    if ($article) {
        faq_record_view($pdo, $articleId);
    }

    require_once __DIR__ . '/includes/header.php';

    if (!$article) {
        ?>
        <div class="card">
            <div class="empty-state">
                <div class="empty-icon">❓</div>
                <p>Artikel tidak ditemukan atau belum diterbitkan.</p>
                <a href="<?= e(url('faq.php')) ?>" class="btn btn-primary">Kembali ke FAQ</a>
            </div>
        </div>
        <?php
        require_once __DIR__ . '/includes/footer.php';
        exit;
    }

    $parent = faq_category_parent($cats, $article['faq_category_id']);
    $related = [];
    if (!empty($article['faq_category_id'])) {
        $siblings = faq_list($pdo, ['category' => (int)$article['faq_category_id'], 'limit' => 7]);
        foreach ($siblings as $s) {
            if ((int)$s['id'] !== (int)$article['id']) {
                $related[] = $s;
            }
            if (count($related) >= 4) {
                break;
            }
        }
    }
    ?>
    <div class="faq-layout">
        <article class="card faq-article">
            <nav class="crumbs no-print" aria-label="Breadcrumb">
                <a href="<?= e(url('dashboard.php')) ?>">Dashboard</a>
                <span>›</span>
                <a href="<?= e(url('faq.php')) ?>">FAQ</a>
                <?php if ($parent): ?>
                    <span>›</span>
                    <a href="<?= e(faq_cat_url($parent['slug'])) ?>"><?= e($parent['name']) ?></a>
                <?php endif; ?>
                <?php if (!empty($article['faq_category_slug'])): ?>
                    <span>›</span>
                    <a href="<?= e(faq_cat_url($article['faq_category_slug'])) ?>"><?= e($article['faq_category_name']) ?></a>
                <?php endif; ?>
            </nav>

            <div class="doc-meta-row" style="margin-top:14px">
                <?php if (!empty($article['faq_category_name'])): ?>
                    <a class="pill pill-primary" href="<?= e(faq_cat_url($article['faq_category_slug'])) ?>">
                        <?= e($article['faq_category_icon'] ?: faq_default_icon()) ?>
                        <?= e($article['faq_category_name']) ?>
                    </a>
                <?php endif; ?>
                <span class="pill"><?= (int)$article['views'] ?> dilihat</span>
                <span class="pill">Diperbarui <?= e(format_date($article['updated_at'], 'd M Y')) ?></span>
            </div>

            <h1 class="faq-question"><?= e($article['question'] ?: $article['title']) ?></h1>
            <div class="faq-answer"><?= faq_render_content($article['content']) ?></div>

            <div class="faq-feedback">
                <span class="faq-feedback-label">Apakah jawaban ini membantu?</span>
                <a href="<?= e(url('tickets/create.php')) ?>" class="btn btn-ghost btn-sm">Belum — buat tiket</a>
                <a href="<?= e(url('faq.php')) ?>" class="btn btn-ghost btn-sm">← Semua FAQ</a>
            </div>

            <?php if (!empty($article['keywords'])): ?>
                <div class="faq-keywords">
                    <?php foreach (preg_split('/[,;]+/', $article['keywords']) as $kw): ?>
                        <?php $kw = trim($kw); if ($kw === '') continue; ?>
                        <a class="tag" href="<?= e(url('faq.php')) ?>?q=<?= rawurlencode($kw) ?>"><?= e($kw) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>

        <aside class="faq-side">
            <?php if ($related): ?>
                <div class="card faq-side-card">
                    <h3 class="card-title">Pertanyaan Terkait</h3>
                    <ul class="faq-related">
                        <?php foreach ($related as $r): ?>
                            <li>
                                <a href="<?= e(url('faq.php')) ?>?id=<?= (int)$r['id'] ?>">
                                    <?= e($r['question'] ?: $r['title']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <div class="card faq-side-card faq-help">
                <div class="faq-help-icon">🛟</div>
                <h3 class="card-title" style="margin-bottom:4px">Masih butuh bantuan?</h3>
                <p class="text-muted text-sm">Sampaikan kendala Anda kepada Tim TI melalui tiket.</p>
                <a href="<?= e(url('tickets/create.php')) ?>" class="btn btn-primary btn-sm" style="width:100%">Buat Tiket Bantuan</a>
                <a href="<?= e(url('docs/index.php')) ?>" class="btn btn-ghost btn-sm" style="width:100%;margin-top:8px">Baca Dokumentasi &amp; SOP</a>
            </div>
        </aside>
    </div>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// ------------------------------------------------------------
// B) Hasil pencarian / daftar artikel satu kategori
// ------------------------------------------------------------
$listMode = ($search !== '' || $activeCat);
$articles = [];
$categoryNav = $cats;

if ($listMode) {
    $articles = faq_list($pdo, [
        'q'        => $search,
        'category' => $activeCat ? (int)$activeCat['id'] : 0,
        'limit'    => 200,
    ]);
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if (!$listMode): ?>
<!-- ============================================================
     Beranda FAQ
     ============================================================ -->
<section class="docs-hero faq-hero">
    <div class="docs-hero-inner">
        <div class="doc-meta-row">
            <span class="pill pill-primary">💡 Knowledge Base</span>
            <span class="pill">Dikelola Tim TI LJU</span>
        </div>
        <h1 class="docs-hero-title">Pusat Bantuan &amp; FAQ Aplikasi</h1>
        <p class="docs-hero-sub">
            Temukan jawaban atas pertanyaan yang paling sering muncul seputar aplikasi internal
            PT Lampung Jasa Utama — mulai dari Portal LJU, presensi, naskah dinas, hingga pengadaan.
        </p>

        <form class="docs-search" method="get" action="<?= e(url('faq.php')) ?>" role="search">
            <span class="docs-search-icon">🔎</span>
            <input type="search" name="q" class="docs-search-input"
                   placeholder="Cari pertanyaan… (mis. login, cuti, surat, printer)"
                   aria-label="Cari FAQ">
            <button type="submit" class="btn btn-primary">Cari</button>
        </form>

        <div class="docs-hero-links">
            <a href="<?= e(url('docs/index.php')) ?>" class="docs-hero-link">📘 Dokumentasi &amp; SOP</a>
            <a href="<?= e(url('tickets/create.php')) ?>" class="docs-hero-link">🎫 Buat Tiket Bantuan</a>
            <a href="#kategori" class="docs-hero-link">📂 Jelajahi Kategori</a>
        </div>
    </div>

    <div class="docs-stats">
        <div class="docs-stat">
            <div class="docs-stat-value"><?= (int)$stats['articles'] ?></div>
            <div class="docs-stat-label">Artikel FAQ</div>
        </div>
        <div class="docs-stat">
            <div class="docs-stat-value"><?= (int)$stats['apps'] ?></div>
            <div class="docs-stat-label">Aplikasi Terdokumentasi</div>
        </div>
        <div class="docs-stat">
            <div class="docs-stat-value"><?= (int)$stats['categories'] ?></div>
            <div class="docs-stat-label">Kategori</div>
        </div>
        <div class="docs-stat">
            <div class="docs-stat-value"><?= (int)$stats['views'] ?></div>
            <div class="docs-stat-label">Total Dibaca</div>
        </div>
    </div>
</section>

<div id="kategori">
<?php foreach ($cats['roots'] as $rootId): ?>
    <?php
    $root = $cats['byId'][$rootId];
    $children = $root['children'];
    $rootDirect = (int)($counts['direct'][$rootId] ?? 0);
    $rootTotal = $rootDirect;
    foreach ($children as $cid) {
        $rootTotal += (int)($counts['direct'][$cid] ?? 0);
    }
    if ($rootTotal === 0 && !$children) {
        continue;
    }
    ?>
    <section class="faq-group">
        <div class="docs-section-head">
            <h2 class="docs-section-title">
                <span class="faq-group-icon"><?= e($root['icon'] ?: faq_default_icon()) ?></span>
                <?= e($root['name']) ?>
            </h2>
            <span class="docs-section-count"><?= (int)$rootTotal ?> artikel<?= $children ? ' · ' . count($children) . ' aplikasi' : '' ?></span>
        </div>
        <?php if (!empty($root['description'])): ?>
            <p class="faq-group-sub"><?= e($root['description']) ?></p>
        <?php endif; ?>

        <?php if ($children): ?>
            <div class="faq-app-grid">
                <?php foreach ($children as $cid): ?>
                    <?php
                    $child = $cats['byId'][$cid];
                    $n = (int)($counts['direct'][$cid] ?? 0);
                    ?>
                    <a class="faq-app-card" href="<?= e(faq_cat_url($child['slug'])) ?>">
                        <span class="faq-app-icon"><?= e($child['icon'] ?: faq_default_icon()) ?></span>
                        <span class="faq-app-name"><?= e($child['name']) ?></span>
                        <?php if (!empty($child['description'])): ?>
                            <span class="faq-app-desc"><?= e($child['description']) ?></span>
                        <?php endif; ?>
                        <span class="faq-app-foot">
                            <span><?= (int)$n ?> pertanyaan</span>
                            <?php if (!empty($child['app_url'])): ?>
                                <span class="faq-app-url"><?= e($child['app_url']) ?></span>
                            <?php endif; ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($rootDirect > 0 && !$children): ?>
            <div class="faq-list">
                <?php foreach (faq_list($pdo, ['category' => $rootId, 'limit' => 50]) as $a): ?>
                    <a class="faq-row" href="<?= e(url('faq.php')) ?>?id=<?= (int)$a['id'] ?>">
                        <span class="faq-row-q"><?= e($a['question'] ?: $a['title']) ?></span>
                        <span class="faq-row-meta"><?= (int)$a['views'] ?> dilihat</span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php elseif ($rootDirect > 0): ?>
            <a class="faq-more" href="<?= e(faq_cat_url($root['slug'])) ?>">
                Lihat <?= (int)$rootDirect ?> pertanyaan lain di <?= e($root['name']) ?> →
            </a>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
</div>

<?php
$popular = faq_popular($pdo, 6);
if ($popular):
?>
<section class="card docs-popular" style="margin-top:26px">
    <h3 class="card-title">🔥 Paling Banyak Dibaca</h3>
    <ul class="popular-list">
        <?php foreach ($popular as $i => $p): ?>
            <li>
                <span class="popular-rank"><?= $i + 1 ?></span>
                <a class="popular-title" href="<?= e(url('faq.php')) ?>?id=<?= (int)$p['id'] ?>">
                    <?= e($p['question'] ?: $p['title']) ?>
                </a>
                <span class="popular-meta"><?= e($p['faq_category_name'] ?? 'Umum') ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<div class="card faq-cta">
    <div>
        <h3 class="card-title" style="margin-bottom:2px">Pertanyaan Anda belum terjawab?</h3>
        <p class="text-muted text-sm" style="margin:0">
            Buat tiket bantuan agar Tim TI dapat menindaklanjuti kendala Anda secara langsung.
        </p>
    </div>
    <a href="<?= e(url('tickets/create.php')) ?>" class="btn btn-primary">Buat Tiket Bantuan</a>
</div>

<?php else: ?>
<!-- ============================================================
     Hasil pencarian / daftar per kategori
     ============================================================ -->
<nav class="crumbs no-print" aria-label="Breadcrumb">
    <a href="<?= e(url('dashboard.php')) ?>">Dashboard</a>
    <span>›</span>
    <a href="<?= e(url('faq.php')) ?>">FAQ</a>
    <?php if ($activeCat): ?>
        <?php $pc = faq_category_parent($cats, $activeCat['id']); ?>
        <?php if ($pc): ?>
            <span>›</span>
            <a href="<?= e(faq_cat_url($pc['slug'])) ?>"><?= e($pc['name']) ?></a>
        <?php endif; ?>
        <span>›</span>
        <strong><?= e($activeCat['name']) ?></strong>
    <?php elseif ($search !== ''): ?>
        <span>›</span>
        <strong>Pencarian</strong>
    <?php endif; ?>
</nav>

<div class="faq-list-head">
    <div>
        <h1 class="faq-list-title">
            <?php if ($activeCat): ?>
                <span class="faq-group-icon"><?= e($activeCat['icon'] ?: faq_default_icon()) ?></span>
                <?= e($activeCat['name']) ?>
            <?php else: ?>
                Hasil Pencarian
            <?php endif; ?>
        </h1>
        <p class="text-muted text-sm" style="margin:4px 0 0">
            <?php if ($search !== ''): ?>
                <?= count($articles) ?> artikel cocok dengan “<?= e($search) ?>”
            <?php elseif (!empty($activeCat['description'])): ?>
                <?= e($activeCat['description']) ?>
            <?php elseif ($search !== ''): ?>
                <?= count($articles) ?> artikel ditemukan
            <?php else: ?>
                <?= count($articles) ?> artikel
            <?php endif; ?>
        </p>
    </div>
    <?php if (!empty($activeCat['app_url'])): ?>
        <span class="pill"><?= e($activeCat['app_url']) ?></span>
    <?php endif; ?>
</div>

<form class="docs-search" method="get" action="<?= e(url('faq.php')) ?>" role="search" style="margin-bottom:18px">
    <?php if ($activeCat): ?>
        <input type="hidden" name="kategori" value="<?= e($activeCat['slug']) ?>">
    <?php endif; ?>
    <span class="docs-search-icon">🔎</span>
    <input type="search" name="q" class="docs-search-input" value="<?= e($search) ?>"
           placeholder="Cari dalam <?= e($activeCat['name'] ?? 'semua kategori') ?>…" aria-label="Cari FAQ">
    <button type="submit" class="btn btn-primary">Cari</button>
</form>

<?php if (!$articles): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-icon">🔍</div>
            <p>Tidak ada panduan yang cocok. Jika masalah Anda belum teratasi, silakan buat tiket baru.</p>
            <a href="<?= e(url('tickets/create.php')) ?>" class="btn btn-primary">Buat Tiket</a>
            <?php if ($search !== '' || $activeCat): ?>
                <a href="<?= e(url('faq.php')) ?>" class="btn btn-ghost">Kembali ke FAQ</a>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="faq-list">
        <?php foreach ($articles as $a): ?>
            <a class="faq-row" href="<?= e(url('faq.php')) ?>?id=<?= (int)$a['id'] ?>">
                <span class="faq-row-main">
                    <span class="faq-row-q"><?= e($a['question'] ?: $a['title']) ?></span>
                    <span class="faq-row-excerpt"><?= e(faq_excerpt($a['content'], 150)) ?></span>
                </span>
                <span class="faq-row-aside">
                    <?php if (!empty($a['faq_category_name'])): ?>
                        <span class="tag"><?= e($a['faq_category_name']) ?></span>
                    <?php endif; ?>
                    <span class="faq-row-meta"><?= (int)$a['views'] ?> dilihat</span>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card faq-cta" style="margin-top:20px">
    <div>
        <h3 class="card-title" style="margin-bottom:2px">Belum menemukan jawaban?</h3>
        <p class="text-muted text-sm" style="margin:0">Tim TI siap membantu melalui tiket bantuan.</p>
    </div>
    <a href="<?= e(url('tickets/create.php')) ?>" class="btn btn-primary">Buat Tiket Bantuan</a>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
