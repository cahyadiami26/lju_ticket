<?php
/**
 * Portal Dokumentasi Aplikasi & SOP (Batch 8).
 *
 *   docs/index.php                 → daftar panduan (kartu + pencarian)
 *   docs/index.php?doc=slug        → baca dokumen (TOC drawer + unduh PDF)
 *   docs/download.php?id=..        → unduh PDF / gambar
 */
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/docs.php';
require_once __DIR__ . '/../includes/settings.php';

require_once __DIR__ . '/../includes/header.php';

$user = current_user();
$docSlug = trim($_GET['doc'] ?? '');
$q       = trim($_GET['q'] ?? '');
$cat     = trim($_GET['kategori'] ?? '');
$portalTitle = setting($pdo, 'docs_portal_title', 'Manual Aplikasi & SOP Digital');
$portalSub   = setting($pdo, 'docs_portal_subtitle', 'Kumpulan panduan resmi penggunaan sistem dan aplikasi operasional.');

/* ============================================================
 * A) Halaman baca dokumen
 * ============================================================ */
if ($docSlug !== '') {
    $doc = docs_get_by_slug($pdo, $docSlug);
    if (!$doc) {
        echo '<div class="card"><div class="empty-state"><div class="empty-icon">📕</div>'
            . '<p>Dokumen tidak ditemukan atau belum diterbitkan.</p>'
            . '<a href="' . e(url('docs/index.php')) . '" class="btn btn-primary">Kembali ke Daftar Panduan</a></div></div>';
        require_once __DIR__ . '/../includes/footer.php';
        exit;
    }

    $sections = docs_sections($pdo, (int)$doc['id']);
    $pdfs     = docs_files($pdo, (int)$doc['id'], 'pdf');
    $images   = docs_files($pdo, (int)$doc['id'], 'image');
    $readMin  = docs_read_minutes($sections);
    $related  = docs_list($pdo, ['category' => $doc['category'], 'limit' => 4]);
    docs_record_view($pdo, (int)$doc['id'], $user['id'] ?? null);

    $coverUrl = !empty($doc['cover_image'])
        ? url(docs_document_url($doc['slug']) . '/' . rawurlencode($doc['cover_image']))
        : '';
    ?>
    <div class="doc-layout" id="docLayout">
        <!-- ===== TOC (drawer di mobile, kolom tetap di desktop) ===== -->
        <aside class="doc-toc" id="docToc" aria-label="Daftar isi">
            <div class="doc-toc-head">
                <span class="doc-toc-title">Daftar Isi</span>
                <button type="button" class="doc-toc-close" id="docTocClose" aria-label="Tutup daftar isi">✕</button>
            </div>
            <div class="doc-toc-progress"><span id="docProgress"></span></div>
            <nav class="doc-toc-list">
                <?php if (!$sections): ?>
                    <div class="text-muted text-sm" style="padding:10px 14px">Belum ada bagian.</div>
                <?php endif; ?>
                <?php foreach ($sections as $s): ?>
                    <a href="#<?= e($s['anchor']) ?>" class="doc-toc-link level-<?= (int)$s['level'] ?>"
                       data-anchor="<?= e($s['anchor']) ?>">
                        <span class="doc-toc-num"><?= e($s['number_label']) ?></span>
                        <span class="doc-toc-text"><?= e($s['title']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="doc-toc-foot">
                <a href="<?= e(url('docs/index.php')) ?>" class="btn btn-ghost btn-sm" style="width:100%">← Semua Panduan</a>
            </div>
        </aside>
        <div class="doc-toc-backdrop" id="docTocBackdrop"></div>

        <!-- ===== Isi dokumen ===== -->
        <article class="doc-article">
            <nav class="crumbs no-print">
                <a href="<?= e(url('dashboard.php')) ?>">Dashboard</a>
                <span>›</span>
                <a href="<?= e(url('docs/index.php')) ?>">Dokumentasi</a>
                <span>›</span>
                <span class="crumbs-current"><?= e($doc['title']) ?></span>
            </nav>

            <header class="doc-hero">
                <div class="doc-hero-main">
                    <div class="doc-meta-row">
                        <span class="pill pill-primary"><?= e(docs_category_label($doc['category'])) ?></span>
                        <?php if (!empty($doc['version'])): ?>
                            <span class="pill"><?= e($doc['version']) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($doc['owner'])): ?>
                            <span class="pill pill-ghost">👤 <?= e($doc['owner']) ?></span>
                        <?php endif; ?>
                    </div>
                    <h1 class="doc-title"><?= e($doc['title']) ?></h1>
                    <?php if (!empty($doc['subtitle'])): ?>
                        <div class="doc-subtitle"><?= e($doc['subtitle']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($doc['summary'])): ?>
                        <p class="doc-summary"><?= e($doc['summary']) ?></p>
                    <?php endif; ?>
                    <div class="doc-quickmeta">
                        <span>📚 <?= count($sections) ?> bagian</span>
                        <span>⏱ ±<?= (int)$readMin ?> menit baca</span>
                        <span>👁 <?= (int)$doc['views'] ?> kali dibaca</span>
                        <?php if ($pdfs): ?><span>📄 <?= count($pdfs) ?> PDF</span><?php endif; ?>
                    </div>
                    <div class="doc-actions no-print">
                        <button type="button" class="btn btn-primary" id="docTocOpen">☰ Daftar Isi</button>
                        <?php foreach ($pdfs as $pdf): ?>
                            <a href="<?= e(url('docs/download.php')) ?>?id=<?= (int)$pdf['id'] ?>" class="btn btn-outline">
                                ⬇ <?= e($pdf['caption'] ?: 'Unduh PDF') ?>
                            </a>
                        <?php endforeach; ?>
                        <button type="button" class="btn btn-ghost" onclick="window.print()">🖨 Versi cetak</button>
                    </div>
                </div>
                <?php if ($coverUrl !== ''): ?>
                    <div class="doc-hero-cover">
                        <img src="<?= e($coverUrl) ?>" alt="Sampul <?= e($doc['title']) ?>">
                    </div>
                <?php endif; ?>
            </header>

            <?php if ($pdfs): ?>
                <section class="doc-downloads no-print">
                    <div class="doc-downloads-title">📥 Unduh Paket Manual (PDF)</div>
                    <p class="text-muted text-sm" style="margin:0 0 12px">
                        Dapatkan kompilasi lengkap dalam format PDF untuk referensi offline.
                    </p>
                    <div class="download-grid">
                        <?php foreach ($pdfs as $pdf): ?>
                            <a class="download-card" href="<?= e(url('docs/download.php')) ?>?id=<?= (int)$pdf['id'] ?>">
                                <span class="download-icon"><?= docs_file_icon('pdf') ?></span>
                                <span class="download-body">
                                    <span class="download-name"><?= e($pdf['file_name']) ?></span>
                                    <span class="download-meta">PDF · <?= e(docs_format_size($pdf['file_size'])) ?>
                                        · <?= (int)$pdf['download_count'] ?> unduhan</span>
                                </span>
                                <span class="download-cta">Unduh</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <div class="doc-body" id="docBody">
                <?php if (!$sections): ?>
                    <p class="text-muted">Isi dokumen belum tersedia.</p>
                <?php endif; ?>
                <?php foreach ($sections as $idx => $s): ?>
                    <section class="doc-section level-<?= (int)$s['level'] ?>" id="<?= e($s['anchor']) ?>" data-anchor="<?= e($s['anchor']) ?>">
                        <h<?= (int)$s['level'] === 1 ? 2 : 3 ?> class="doc-section-title">
                            <?php if (!empty($s['number_label'])): ?>
                                <span class="doc-section-num"><?= e($s['number_label']) ?></span>
                            <?php endif; ?>
                            <?= e($s['title']) ?>
                        </h<?= (int)$s['level'] === 1 ? 2 : 3 ?>>
                        <div class="doc-section-content">
                            <?= docs_render_html($s['body_html']) /* sudah disanitasi saat impor */ ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>

            <footer class="doc-foot no-print">
                <div>
                    <div class="text-muted text-sm">Terakhir diperbarui <?= e(format_date($doc['updated_at'], 'd M Y')) ?>
                        <?= !empty($doc['created_by_name']) ? ' · diunggah oleh ' . e($doc['created_by_name']) : '' ?></div>
                </div>
                <div class="doc-foot-nav">
                    <?php if (count($sections)): ?>
                        <button type="button" class="btn btn-ghost btn-sm" id="docPrint">🖨 Cetak halaman ini</button>
                    <?php endif; ?>
                    <a href="<?= e(url('docs/index.php')) ?>" class="btn btn-ghost btn-sm">Semua Panduan</a>
                </div>
            </footer>

            <?php if ($related): ?>
                <section class="doc-related no-print">
                    <h3 class="doc-related-title">Panduan Terkait</h3>
                    <div class="doc-grid">
                        <?php foreach ($related as $r): ?>
                            <?php if ((int)$r['id'] === (int)$doc['id']) continue; ?>
                            <a class="doc-card" href="<?= e(url('docs/index.php')) ?>?doc=<?= e($r['slug']) ?>">
                                <div class="doc-card-badge"><?= e($r['badge'] ?: docs_category_label($r['category'])) ?></div>
                                <div class="doc-card-title"><?= e($r['title']) ?></div>
                                <div class="doc-card-sub"><?= e($r['subtitle'] ?: $r['summary']) ?></div>
                                <div class="doc-card-foot"><?= (int)$r['sections_count'] ?> bagian · <?= (int)$r['pdf_count'] ?> PDF</div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </article>
    </div>

    <a href="#docBody" class="doc-fab no-print" id="docFab" title="Daftar isi">☰</a>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

/* ============================================================
 * B) Daftar dokumen (portal)
 * ============================================================ */
$stats = docs_portal_stats($pdo);
$documents = docs_list($pdo, ['q' => $q, 'category' => $cat, 'type' => 'panduan']);
$sopStats = docs_sop_stats($pdo);
$sopPending = docs_sop_pending_count($pdo, (int)$user['id']);
$sopHighlight = docs_sop_list($pdo, ['ack_user_id' => (int)$user['id'], 'status' => 'berlaku']);
$sopHighlight = array_slice($sopHighlight, 0, 3);
$categories = docs_categories();
$popular = docs_popular($pdo, 3);
$downloadTotal = docs_download_total($pdo);

// Kelompokkan kartu per kategori (urutan tetap)
$grouped = [];
foreach ($documents as $d) {
    $grouped[$d['category']][] = $d;
}
$catOrder = array_keys($categories);
foreach (array_keys($grouped) as $c) {
    if (!in_array($c, $catOrder, true)) $catOrder[] = $c;
}
?>

<section class="docs-hero">
    <div class="docs-hero-inner">
        <div class="doc-meta-row">
            <span class="pill pill-primary">📘 Manual Sistem Terpadu</span>
            <span class="pill">Diperbarui <?= e(format_date(date('Y-m-d'), 'd M Y')) ?></span>
        </div>
        <h1 class="docs-hero-title"><?= e($portalTitle) ?></h1>
        <p class="docs-hero-sub"><?= e($portalSub) ?></p>

        <form class="docs-search" method="get" action="<?= e(url('docs/index.php')) ?>">
            <span class="docs-search-icon">🔎</span>
            <input type="search" name="q" value="<?= e($q) ?>" class="docs-search-input"
                   placeholder="Cari fitur, modul, atau kata kunci…" aria-label="Cari dokumentasi">
            <span class="docs-search-kbd">Ctrl + K</span>
            <button type="submit" class="btn btn-primary">Cari</button>
        </form>
        <div class="docs-hero-links">
            <a href="<?= e(url('docs/sop.php')) ?>" class="docs-hero-link">🎯 SOP Digital<?= $sopPending > 0 ? ' (' . (int)$sopPending . ' belum dibaca)' : '' ?></a>
            <a href="#daftar" class="docs-hero-link">📑 Daftar Isi (TOC)</a>
            <a href="#unduhan" class="docs-hero-link">📥 Unduh Paket PDF</a>
            <?php if ($q !== ''): ?>
                <span class="docs-hero-result">Menampilkan <?= count($documents) ?> hasil untuk “<?= e($q) ?>”</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="docs-stats">
        <div class="docs-stat">
            <div class="docs-stat-value"><?= (int)$stats['documents'] ?></div>
            <div class="docs-stat-label">Panduan Terbit</div>
        </div>
        <div class="docs-stat">
            <div class="docs-stat-value"><?= (int)$stats['sections'] ?></div>
            <div class="docs-stat-label">Bab &amp; Sub-bab</div>
        </div>
        <div class="docs-stat">
            <div class="docs-stat-value"><?= (int)$sopStats['total'] ?></div>
            <div class="docs-stat-label">SOP Digital</div>
        </div>
        <div class="docs-stat">
            <div class="docs-stat-value"><?= (int)$stats['views'] ?></div>
            <div class="docs-stat-label">Total Pembacaan</div>
        </div>
    </div>
</section>

<div class="docs-toolbar" id="daftar">
    <div class="docs-tabs">
        <a href="<?= e(url('docs/index.php')) ?><?= $q !== '' ? '?q=' . urlencode($q) : '' ?>"
           class="docs-tab<?= $cat === '' ? ' active' : '' ?>">Semua Panduan</a>
        <?php foreach ($categories as $key => $label): ?>
            <a href="<?= e(url('docs/index.php')) ?>?<?= $q !== '' ? 'q=' . urlencode($q) . '&' : '' ?>kategori=<?= e($key) ?>"
               class="docs-tab<?= $cat === $key ? ' active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <div class="docs-toolbar-note">Klik kartu untuk membaca dokumentasi secara online</div>
</div>

<?php if (!$documents): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-icon">📚</div>
            <p><?= $q !== '' ? 'Tidak ada panduan yang cocok dengan pencarian Anda.' : 'Belum ada dokumentasi yang diterbitkan.' ?></p>
            <?php if ($q !== '' || $cat !== ''): ?>
                <a href="<?= e(url('docs/index.php')) ?>" class="btn btn-ghost">Reset filter</a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php foreach ($catOrder as $catKey): ?>
    <?php
    $items = $grouped[$catKey] ?? [];
    if (!$items) continue;
    if ($cat !== '' && $cat !== $catKey) continue;
    ?>
    <div class="docs-section-head">
        <h2 class="docs-section-title"><?= e(docs_category_label($catKey)) ?></h2>
        <span class="docs-section-count"><?= count($items) ?> panduan</span>
    </div>
    <div class="doc-grid">
        <?php foreach ($items as $d): ?>
            <?php
            $cover = !empty($d['cover_image'])
                ? url(docs_document_url($d['slug']) . '/' . rawurlencode($d['cover_image']))
                : '';
            ?>
            <a class="doc-card<?= $cover !== '' ? ' has-cover' : '' ?>" href="<?= e(url('docs/index.php')) ?>?doc=<?= e($d['slug']) ?>">
                <div class="doc-card-top">
                    <span class="doc-card-icon">📄</span>
                    <?php if (!empty($d['badge'])): ?>
                        <span class="doc-card-badge soft"><?= e($d['badge']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="doc-card-cat"><?= e(docs_category_label($d['category'])) ?></div>
                <div class="doc-card-title"><?= e($d['title']) ?></div>
                <div class="doc-card-sub"><?= e($d['subtitle'] ?: mb_strimwidth((string)$d['summary'], 0, 140, '…')) ?></div>
                <div class="doc-card-tags">
                    <?php if (!empty($d['audience'])): ?><span class="tag"><?= e($d['audience']) ?></span><?php endif; ?>
                    <?php if (!empty($d['version'])): ?><span class="tag"><?= e($d['version']) ?></span><?php endif; ?>
                </div>
                <div class="doc-card-foot">
                    <span><?= (int)$d['sections_count'] ?> bagian</span>
                    <span><?= (int)$d['pdf_count'] ?> PDF</span>
                    <span><?= (int)$d['views'] ?> baca</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>

<?php if ($popular): ?>
<section class="card docs-popular">
    <h3 class="card-title">🔥 Paling Banyak Dibaca</h3>
    <ul class="popular-list">
        <?php foreach ($popular as $i => $p): ?>
            <li>
                <span class="popular-rank"><?= $i + 1 ?></span>
                <a href="<?= e(url('docs/index.php')) ?>?doc=<?= e($p['slug']) ?>" class="popular-title"><?= e($p['title']) ?></a>
                <span class="popular-meta"><?= (int)$p['views'] ?> baca</span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<section class="docs-flow">
    <h2 class="docs-flow-title">Alur Cepat Memulai</h2>
    <p class="docs-flow-sub">Empat langkah singkat untuk memanfaatkan dokumentasi dan layanan IT LJU.</p>
    <div class="flow-grid">
        <div class="flow-card">
            <div class="flow-num">01</div>
            <div class="flow-title">Baca Panduan</div>
            <p class="flow-desc">Pilih kartu panduan sesuai aplikasi yang Anda gunakan, lalu telusuri daftar isi.</p>
            <div class="flow-foot">📑 TOC interaktif</div>
        </div>
        <div class="flow-card">
            <div class="flow-num">02</div>
            <div class="flow-title">Cari Kata Kunci</div>
            <p class="flow-desc">Gunakan kotak pencarian (Ctrl + K) untuk menemukan fitur atau langkah tertentu.</p>
            <div class="flow-foot">🔎 Pencarian isi</div>
        </div>
        <div class="flow-card">
            <div class="flow-num">03</div>
            <div class="flow-title">Unduh PDF</div>
            <p class="flow-desc">Simpan paket manual dalam bentuk PDF agar tetap bisa dibaca tanpa jaringan.</p>
            <div class="flow-foot">📥 Referensi offline</div>
        </div>
        <div class="flow-card">
            <div class="flow-num">04</div>
            <div class="flow-title">Hubungi Helpdesk</div>
            <p class="flow-desc">Jika panduan belum menjawab, buat tiket agar tim IT membantu penyelesaiannya.</p>
            <div class="flow-foot">🎫 Respons cepat IT</div>
        </div>
    </div>
</section>

<section class="sop-module" id="sop">
    <div class="sop-module-head">
        <div>
            <div class="doc-meta-row">
                <span class="pill pill-primary">🎯 Standar Operasional Prosedur</span>
                <?php if ($sopPending > 0): ?>
                    <span class="pill pill-ghost">📌 <?= (int)$sopPending ?> wajib dibaca</span>
                <?php endif; ?>
            </div>
            <h2 class="sop-module-title">SOP Digital LJU</h2>
            <p class="sop-module-sub">Prosedur resmi yang mengikat seluruh pegawai. Baca ringkasannya di sini,
                buka SOP lengkap, unduh PDF, lalu tandai sebagai sudah dibaca.</p>
        </div>
        <a href="<?= e(url('docs/sop.php')) ?>" class="btn btn-primary">Buka Semua SOP →</a>
    </div>

    <div class="sop-module-stats">
        <div class="sop-module-stat"><span class="sop-module-stat-value"><?= (int)$sopStats['total'] ?></span><span class="sop-module-stat-label">SOP Terbit</span></div>
        <div class="sop-module-stat"><span class="sop-module-stat-value"><?= (int)$sopStats['berlaku'] ?></span><span class="sop-module-stat-label">Berlaku</span></div>
        <div class="sop-module-stat"><span class="sop-module-stat-value"><?= (int)$sopStats['mandatory'] ?></span><span class="sop-module-stat-label">Wajib Dibaca</span></div>
        <div class="sop-module-stat"><span class="sop-module-stat-value"><?= (int)$sopStats['due'] ?></span><span class="sop-module-stat-label">Perlu Tinjau</span></div>
    </div>

    <?php if (!$sopHighlight): ?>
        <div class="sop-module-empty">
            Belum ada SOP yang diterbitkan. Hubungi tim IT bila SOP unit Anda belum tersedia di portal ini.
        </div>
    <?php else: ?>
        <div class="sop-list">
            <?php foreach ($sopHighlight as $s): ?>
                <?php
                $st = docs_sop_status($s);
                $rv = docs_sop_review_state($s);
                ?>
                <a class="sop-row<?= !empty($s['user_acked']) ? ' is-acked' : '' ?>"
                   href="<?= e(url('docs/sop.php')) ?>?doc=<?= e($s['slug']) ?>">
                    <span class="sop-row-icon">🎯</span>
                    <span class="sop-row-main">
                        <span class="sop-row-title">
                            <?= e($s['title']) ?>
                            <?php if (!empty($s['is_mandatory'])): ?><span class="tag tag-mandatory">Wajib</span><?php endif; ?>
                            <?php if ($rv['state'] === 'due'): ?><span class="tag tag-warn">Tinjau <?= (int)max(0, (int)$rv['days']) ?> hr</span><?php endif; ?>
                            <?php if ($rv['state'] === 'overdue'): ?><span class="tag tag-danger">Tinjau lewat</span><?php endif; ?>
                        </span>
                        <span class="sop-row-meta">
                            <?php if (!empty($s['sop_number'])): ?><span><code><?= e($s['sop_number']) ?></code></span><?php endif; ?>
                            <span class="badge <?= e($st['badge']) ?>"><?= e($st['label']) ?></span>
                            <span><?= (int)$s['sections_count'] ?> bagian</span>
                            <span><?= (int)$s['pdf_count'] ?> PDF</span>
                        </span>
                    </span>
                    <span class="sop-row-side">
                        <?php if (!empty($s['user_acked'])): ?>
                            <span class="sop-acked-flag">✅ Sudah dibaca</span>
                        <?php else: ?>
                            <span class="sop-row-cta">Baca SOP →</span>
                        <?php endif; ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="docs-bottom">
    <div class="card docs-contact">
        <h3 class="card-title">💬 Pusat Bantuan &amp; Layanan IT</h3>
        <p class="text-muted text-sm" style="margin-top:0">Masih butuh bantuan? Tim Transformasi Digital siap membantu.</p>
        <div class="contact-grid">
            <div class="contact-tile">
                <div class="contact-tile-title">☎ Helpdesk</div>
                <div class="contact-tile-body">Ext. 104 / 108 (Kantor Pusat)<br><span class="text-muted text-sm">Senin – Jumat 08.00–17.00 WIB</span></div>
            </div>
            <div class="contact-tile">
                <div class="contact-tile-title">💬 WhatsApp Support</div>
                <div class="contact-tile-body">Tim IT Biro Transformasi Digital<br><span class="text-muted text-sm">Tiket otomatis via portal</span></div>
            </div>
        </div>
        <a href="<?= e(url('tickets/create.php')) ?>" class="btn btn-primary" style="width:100%;margin-top:12px">Kirim Tiket Pengaduan</a>
    </div>

    <div class="card docs-offline" id="unduhan">
        <h3 class="card-title">📥 Dokumentasi Offline</h3>
        <p class="text-muted text-sm" style="margin-top:0">Paket PDF dari panduan yang tersedia.</p>
        <?php if (!$popular): ?>
            <p class="text-muted text-sm">Belum ada paket PDF.</p>
        <?php endif; ?>
        <div class="offline-list">
            <?php foreach ($popular as $p): ?>
                <?php $pdfs = docs_files($pdo, (int)$p['id'], 'pdf'); ?>
                <?php foreach ($pdfs as $pdf): ?>
                    <a class="offline-item" href="<?= e(url('docs/download.php')) ?>?id=<?= (int)$pdf['id'] ?>">
                        <span class="offline-icon">📄</span>
                        <span class="offline-body">
                            <span class="offline-name"><?= e($pdf['caption'] ?: $pdf['file_name']) ?></span>
                            <span class="offline-meta">PDF · <?= e(docs_format_size($pdf['file_size'])) ?></span>
                        </span>
                        <span class="offline-cta">Unduh</span>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
        <div class="offline-note">
            <strong>Catatan:</strong> dokumentasi diperbarui secara berkala oleh tim IT. Gunakan versi terbaru
            dari portal ini sebagai rujukan resmi.
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
