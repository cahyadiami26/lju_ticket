<?php
/**
 * Halaman SOP untuk pengguna (Batch 9).
 *
 *   docs/sop.php            → daftar SOP: cari, saring status, unduh PDF, tanda baca
 *   docs/sop.php?doc=slug   → tampilan baca SOP memakai TOC + panel keberlakuan
 *
 * SOP hanyalah dokumen ber-doc_type 'sop' sehingga memakai modul dokumentasi
 * yang sudah ada (impor XML, TOC, PDF, sanitasi HTML).
 */
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/docs.php';
require_once __DIR__ . '/../includes/settings.php';

$user = current_user();
$msg = '';
$err = '';

/* ---------------- Aksi: tanda "sudah dibaca & dipahami" ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!csrf_check()) {
        $err = 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif ($action === 'ack') {
        $docId = (int)($_POST['id'] ?? 0);
        $slug  = trim($_POST['slug'] ?? '');
        $doc   = docs_get_by_id($pdo, $docId);
        if (!$doc || !docs_is_sop($doc)) {
            $err = 'SOP tidak ditemukan.';
        } else {
            $res = docs_ack_record($pdo, $docId, (int)$user['id'], (string)$user['name']);
            $res['ok'] ? $msg = $res['message'] : $err = $res['message'];
            if ($res['ok'] && $slug !== '') {
                // kembali ke halaman baca agar konfirmasi terlihat di konteks SOP
                header('Location: ' . url('docs/sop.php') . '?doc=' . rawurlencode($slug) . '&acked=1');
                exit;
            }
        }
    } elseif ($action === 'unack') {
        $docId = (int)($_POST['id'] ?? 0);
        $res = docs_ack_remove($pdo, $docId, (int)$user['id']);
        $res['ok'] ? $msg = $res['message'] : $err = $res['message'];
    }
}

$docSlug = trim($_GET['doc'] ?? '');
$q       = trim($_GET['q'] ?? '');
$status  = trim($_GET['status'] ?? '');
if (!empty($_GET['acked'])) {
    $msg = 'Terima kasih. Tanda baca SOP Anda sudah tercatat.';
}

require_once __DIR__ . '/../includes/header.php';

/* ============================================================
 * A) Halaman baca satu SOP
 * ============================================================ */
if ($docSlug !== '') {
    $doc = docs_get_by_slug($pdo, $docSlug);
    if (!$doc || !docs_is_sop($doc)) {
        echo '<div class="card"><div class="empty-state"><div class="empty-icon">📕</div>'
            . '<p>SOP tidak ditemukan atau belum diterbitkan.</p>'
            . '<a href="' . e(url('docs/sop.php')) . '" class="btn btn-primary">Kembali ke Daftar SOP</a></div></div>';
        require_once __DIR__ . '/../includes/footer.php';
        exit;
    }

    $sections = docs_sections($pdo, (int)$doc['id']);
    $pdfs     = docs_files($pdo, (int)$doc['id'], 'pdf');
    $readMin  = docs_read_minutes($sections);
    $st       = docs_sop_status($doc);
    $rv       = docs_sop_review_state($doc);
    $acked    = docs_ack_has($pdo, (int)$doc['id'], (int)$user['id']);
    $totalAck = 0;
    try {
        $stAck = $pdo->prepare('SELECT COUNT(*) c FROM document_acknowledgements WHERE document_id = ?');
        $stAck->execute([(int)$doc['id']]);
        $totalAck = (int)$stAck->fetch()['c'];
    } catch (Throwable $e) {
        error_log('[SOP ACK COUNT] ' . $e->getMessage());
    }
    docs_record_view($pdo, (int)$doc['id'], $user['id'] ?? null);

    $coverUrl = !empty($doc['cover_image'])
        ? url(docs_document_url($doc['slug']) . '/' . rawurlencode($doc['cover_image']))
        : '';
    ?>
    <?php if ($msg !== ''): ?><div class="alert alert-success" data-auto-hide><?= e($msg) ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

    <div class="doc-layout" id="docLayout">
        <!-- ===== TOC ===== -->
        <aside class="doc-toc" id="docToc" aria-label="Daftar isi SOP">
            <div class="doc-toc-head">
                <span class="doc-toc-title">Daftar Isi SOP</span>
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
                <a href="<?= e(url('docs/sop.php')) ?>" class="btn btn-ghost btn-sm" style="width:100%">← Semua SOP</a>
            </div>
        </aside>
        <div class="doc-toc-backdrop" id="docTocBackdrop"></div>

        <article class="doc-article">
            <nav class="crumbs no-print">
                <a href="<?= e(url('dashboard.php')) ?>">Dashboard</a>
                <span>›</span>
                <a href="<?= e(url('docs/index.php')) ?>">Dokumentasi</a>
                <span>›</span>
                <a href="<?= e(url('docs/sop.php')) ?>">SOP</a>
                <span>›</span>
                <span class="crumbs-current"><?= e($doc['title']) ?></span>
            </nav>

            <header class="doc-hero sop-hero">
                <div class="doc-hero-main">
                    <div class="doc-meta-row">
                        <span class="pill pill-primary">🎯 SOP</span>
                        <?php if (!empty($doc['sop_number'])): ?>
                            <span class="pill"><code><?= e($doc['sop_number']) ?></code></span>
                        <?php endif; ?>
                        <span class="badge <?= e($st['badge']) ?>"><?= e($st['label']) ?></span>
                        <?php if (!empty($doc['is_mandatory'])): ?>
                            <span class="pill pill-ghost">📌 Wajib Dibaca</span>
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
                        <span>👥 <?= (int)$totalAck ?> pegawai sudah membaca</span>
                        <?php if ($pdfs): ?><span>📄 <?= count($pdfs) ?> PDF</span><?php endif; ?>
                    </div>
                    <div class="doc-actions no-print">
                        <button type="button" class="btn btn-primary" id="docTocOpen">☰ Daftar Isi</button>
                        <?php foreach ($pdfs as $pdf): ?>
                            <a href="<?= e(url('docs/download.php')) ?>?id=<?= (int)$pdf['id'] ?>" class="btn btn-outline">
                                ⬇ <?= e($pdf['caption'] ?: 'Unduh SOP (PDF)')
                                ?>
                            </a>
                        <?php endforeach; ?>
                        <?php if ($acked): ?>
                            <span class="badge badge-resolved">✅ Sudah Anda baca</span>
                        <?php endif; ?>
                        <button type="button" class="btn btn-ghost" onclick="window.print()">🖨 Versi cetak</button>
                    </div>
                </div>
                <?php if ($coverUrl !== ''): ?>
                    <div class="doc-hero-cover">
                        <img src="<?= e($coverUrl) ?>" alt="Sampul <?= e($doc['title']) ?>">
                    </div>
                <?php endif; ?>
            </header>

            <!-- Panel keberlakuan SOP -->
            <section class="sop-panel no-print">
                <div class="sop-panel-grid">
                    <div class="sop-panel-item">
                        <div class="sop-panel-label">Nomor SOP</div>
                        <div class="sop-panel-value"><?= e($doc['sop_number'] ?: '—') ?></div>
                    </div>
                    <div class="sop-panel-item">
                        <div class="sop-panel-label">Status</div>
                        <div class="sop-panel-value"><span class="badge <?= e($st['badge']) ?>"><?= e($st['label']) ?></span></div>
                    </div>
                    <div class="sop-panel-item">
                        <div class="sop-panel-label">Mulai berlaku</div>
                        <div class="sop-panel-value"><?= $doc['effective_date'] ? e(format_date($doc['effective_date'], 'd M Y')) : '—' ?></div>
                    </div>
                    <div class="sop-panel-item">
                        <div class="sop-panel-label">Tinjau ulang</div>
                        <div class="sop-panel-value">
                            <?= $doc['review_date'] ? e(format_date($doc['review_date'], 'd M Y')) : '—' ?>
                            <?php if ($rv['state'] === 'due'): ?>
                                <span class="badge badge-medium" style="margin-left:6px"><?= e($rv['label']) ?></span>
                            <?php elseif ($rv['state'] === 'overdue'): ?>
                                <span class="badge badge-critical" style="margin-left:6px">Lewat jadwal</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="sop-panel-item">
                        <div class="sop-panel-label">Pemilik SOP</div>
                        <div class="sop-panel-value"><?= e($doc['owner'] ?: '—') ?></div>
                    </div>
                    <div class="sop-panel-item">
                        <div class="sop-panel-label">Berlaku untuk</div>
                        <div class="sop-panel-value"><?= e($doc['audience'] ?: 'Seluruh Pegawai') ?></div>
                    </div>
                </div>

                <?php if ($st['key'] === 'dicabut'): ?>
                    <div class="alert alert-error" style="margin:14px 0 0">
                        <strong>SOP ini sudah dicabut.</strong> Jangan lagi dipakai sebagai rujukan kerja.
                        Hubungi tim IT untuk versi terbaru.
                    </div>
                <?php elseif ($st['key'] === 'direvisi'): ?>
                    <div class="alert alert-warn" style="margin:14px 0 0">
                        <strong>SOP sedang dalam revisi.</strong> Periksa kembali sebelum dijadikan dasar pelaksanaan.
                    </div>
                <?php endif; ?>

                <div class="sop-ack">
                    <?php if ($acked): ?>
                        <div class="sop-ack-done">
                            <span class="sop-ack-icon">✅</span>
                            <div>
                                <div class="sop-ack-title">Anda sudah menyatakan membaca &amp; memahami SOP ini.</div>
                                <div class="text-muted text-sm">Tanda baca tercatat pada akun <?= e($user['name']) ?>.</div>
                            </div>
                        </div>
                        <form method="post" style="margin:0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="unack">
                            <input type="hidden" name="id" value="<?= (int)$doc['id'] ?>">
                            <button type="submit" class="btn btn-ghost btn-sm">Batalkan tanda baca</button>
                        </form>
                    <?php else: ?>
                        <div class="sop-ack-todo">
                            <span class="sop-ack-icon">📌</span>
                            <div>
                                <div class="sop-ack-title">Konfirmasi sudah membaca</div>
                                <div class="text-muted text-sm">Tandai setelah Anda membaca seluruh isi SOP ini.</div>
                            </div>
                        </div>
                        <form method="post" style="margin:0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="ack">
                            <input type="hidden" name="id" value="<?= (int)$doc['id'] ?>">
                            <input type="hidden" name="slug" value="<?= e($doc['slug']) ?>">
                            <button type="submit" class="btn btn-primary">✅ Saya sudah membaca &amp; memahami</button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>

            <?php if ($pdfs): ?>
                <section class="doc-downloads no-print">
                    <div class="doc-downloads-title">📥 Unduh SOP (PDF)</div>
                    <p class="text-muted text-sm" style="margin:0 0 12px">
                        Simpan salinan resmi SOP untuk ditempel di area kerja atau dibaca offline.
                    </p>
                    <div class="download-grid">
                        <?php foreach ($pdfs as $pdf): ?>
                            <a class="download-card" href="<?= e(url('docs/download.php')) ?>?id=<?= (int)$pdf['id'] ?>">
                                <span class="download-icon"><?= docs_file_icon('pdf') ?></span>
                                <span class="download-body">
                                    <span class="download-name"><?= e($pdf['caption'] ?: $pdf['file_name']) ?></span>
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
                    <p class="text-muted">Isi SOP belum tersedia.</p>
                <?php endif; ?>
                <?php foreach ($sections as $s): ?>
                    <section class="doc-section level-<?= (int)$s['level'] ?>" id="<?= e($s['anchor']) ?>" data-anchor="<?= e($s['anchor']) ?>">
                        <h<?= (int)$s['level'] === 1 ? 2 : 3 ?> class="doc-section-title">
                            <?php if (!empty($s['number_label'])): ?>
                                <span class="doc-section-num"><?= e($s['number_label']) ?></span>
                            <?php endif; ?>
                            <?= e($s['title']) ?>
                        </h<?= (int)$s['level'] === 1 ? 2 : 3 ?>>
                        <div class="doc-section-content">
                            <?= docs_render_html($s['body_html']) ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>

            <footer class="doc-foot no-print">
                <div class="text-muted text-sm">
                    Terakhir diperbarui <?= e(format_date($doc['updated_at'], 'd M Y')) ?>
                    <?= !empty($doc['created_by_name']) ? ' · diunggah oleh ' . e($doc['created_by_name']) : '' ?>
                </div>
                <div class="doc-foot-nav">
                    <button type="button" class="btn btn-ghost btn-sm" id="docPrint">🖨 Cetak SOP</button>
                    <a href="<?= e(url('docs/sop.php')) ?>" class="btn btn-ghost btn-sm">Semua SOP</a>
                </div>
            </footer>
        </article>
    </div>

    <a href="#docBody" class="doc-fab no-print" id="docFab" title="Daftar isi">☰</a>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

/* ============================================================
 * B) Daftar SOP
 * ============================================================ */
$sopList  = docs_sop_list($pdo, ['q' => $q, 'status' => $status, 'ack_user_id' => (int)$user['id']]);
$sopStats = docs_sop_stats($pdo);
$pending  = docs_sop_pending_count($pdo, (int)$user['id']);

// Kelompokkan: wajib & belum dibaca lebih dulu
$mandatoryPending = [];
$berlaku = [];
$lainnya = [];
foreach ($sopList as $s) {
    $stKey = $s['sop_status'] ?? 'berlaku';
    if (!empty($s['is_mandatory']) && !$s['user_acked'] && $stKey === 'berlaku') {
        $mandatoryPending[] = $s;
    } elseif ($stKey === 'berlaku') {
        $berlaku[] = $s;
    } else {
        $lainnya[] = $s;
    }
}
?>

<?php if ($msg !== ''): ?><div class="alert alert-success" data-auto-hide><?= e($msg) ?></div><?php endif; ?>
<?php if ($err !== ''): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

<section class="docs-hero sop-hero-top">
    <div class="docs-hero-inner">
        <div class="doc-meta-row">
            <span class="pill pill-primary">🎯 Standar Operasional Prosedur</span>
            <span class="pill">Diperbarui <?= e(format_date(date('Y-m-d'), 'd M Y')) ?></span>
            <?php if ($pending > 0): ?>
                <span class="pill pill-ghost">📌 <?= (int)$pending ?> SOP wajib belum Anda baca</span>
            <?php endif; ?>
        </div>
        <h1 class="docs-hero-title">SOP Digital LJU</h1>
        <p class="docs-hero-sub">
            Kumpulan Standar Operasional Prosedur resmi PT Lampung Jasa Utama. Baca, unduh PDF, lalu
            tandai sebagai sudah dibaca &amp; dipahami.
        </p>

        <form class="docs-search" method="get" action="<?= e(url('docs/sop.php')) ?>">
            <span class="docs-search-icon">🔎</span>
            <input type="search" name="q" value="<?= e($q) ?>" class="docs-search-input"
                   placeholder="Cari nomor SOP, judul, atau kata kunci…" aria-label="Cari SOP">
            <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <button type="submit" class="btn btn-primary">Cari</button>
        </form>

        <div class="docs-hero-links">
            <a href="<?= e(url('docs/index.php')) ?>" class="docs-hero-link">📘 Panduan Aplikasi</a>
            <a href="#daftar-sop" class="docs-hero-link">📑 Daftar SOP</a>
            <?php if ($q !== ''): ?>
                <span class="docs-hero-result">Menampilkan <?= count($sopList) ?> hasil untuk “<?= e($q) ?>”</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="docs-stats">
        <div class="docs-stat"><div class="docs-stat-value"><?= (int)$sopStats['total'] ?></div><div class="docs-stat-label">SOP Terbit</div></div>
        <div class="docs-stat"><div class="docs-stat-value"><?= (int)$sopStats['berlaku'] ?></div><div class="docs-stat-label">Berlaku</div></div>
        <div class="docs-stat"><div class="docs-stat-value"><?= (int)$sopStats['mandatory'] ?></div><div class="docs-stat-label">Wajib Dibaca</div></div>
        <div class="docs-stat"><div class="docs-stat-value"><?= (int)$sopStats['due'] ?></div><div class="docs-stat-label">Perlu Tinjau</div></div>
    </div>
</section>

<div class="docs-toolbar" id="daftar-sop">
    <div class="docs-tabs">
        <a href="<?= e(url('docs/sop.php')) ?><?= $q !== '' ? '?q=' . urlencode($q) : '' ?>"
           class="docs-tab<?= $status === '' ? ' active' : '' ?>">Semua SOP</a>
        <?php foreach (docs_sop_statuses() as $k => $row): ?>
            <?php if ($k === 'draf') continue; ?>
            <a href="<?= e(url('docs/sop.php')) ?>?<?= $q !== '' ? 'q=' . urlencode($q) . '&' : '' ?>status=<?= e($k) ?>"
               class="docs-tab<?= $status === $k ? ' active' : '' ?>"><?= e($row[0]) ?></a>
        <?php endforeach; ?>
    </div>
    <div class="docs-toolbar-note">Klik kartu untuk membaca SOP selengkapnya</div>
</div>

<?php if (!$sopList): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-icon">🎯</div>
            <p><?= $q !== '' || $status !== '' ? 'Tidak ada SOP yang cocok dengan pencarian Anda.' : 'Belum ada SOP yang diterbitkan.' ?></p>
            <?php if ($q !== '' || $status !== ''): ?>
                <a href="<?= e(url('docs/sop.php')) ?>" class="btn btn-ghost">Reset filter</a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php
/** Render satu kartu SOP. */
$renderSopCard = function (array $s) {
    $st = docs_sop_status($s);
    $rv = docs_sop_review_state($s);
    $url = url('docs/sop.php') . '?doc=' . rawurlencode($s['slug']);
    ?>
    <a class="doc-card sop-card<?= !empty($s['user_acked']) ? ' is-acked' : '' ?>" href="<?= e($url) ?>">
        <div class="doc-card-top">
            <span class="doc-card-icon">🎯</span>
            <span class="badge <?= e($st['badge']) ?>"><?= e($st['label']) ?></span>
        </div>
        <?php if (!empty($s['sop_number'])): ?>
            <div class="sop-card-number"><code><?= e($s['sop_number']) ?></code></div>
        <?php endif; ?>
        <div class="doc-card-title"><?= e($s['title']) ?></div>
        <div class="doc-card-sub"><?= e($s['subtitle'] ?: mb_strimwidth((string)$s['summary'], 0, 140, '…')) ?></div>
        <div class="doc-card-tags">
            <?php if (!empty($s['is_mandatory'])): ?><span class="tag tag-mandatory">📌 Wajib Dibaca</span><?php endif; ?>
            <?php if (!empty($s['audience'])): ?><span class="tag"><?= e($s['audience']) ?></span><?php endif; ?>
            <?php if ($rv['state'] === 'due'): ?><span class="tag tag-warn">⏳ Tinjau <?= (int)max(0, (int)$rv['days']) ?> hari</span><?php endif; ?>
            <?php if ($rv['state'] === 'overdue'): ?><span class="tag tag-danger">⚠ Tinjau ulang lewat</span><?php endif; ?>
        </div>
        <div class="doc-card-foot">
            <span><?= (int)$s['sections_count'] ?> bagian</span>
            <span><?= (int)$s['pdf_count'] ?> PDF</span>
            <?php if (!empty($s['user_acked'])): ?>
                <span class="sop-acked-flag">✅ Sudah dibaca</span>
            <?php else: ?>
                <span><?= (int)$s['ack_count'] ?> pembaca</span>
            <?php endif; ?>
        </div>
    </a>
    <?php
};
?>

<?php if ($mandatoryPending): ?>
<div class="docs-section-head">
    <h2 class="docs-section-title">📌 Wajib Dibaca — Belum Anda Tandai</h2>
    <span class="docs-section-count"><?= count($mandatoryPending) ?> SOP</span>
</div>
<div class="doc-grid">
    <?php foreach ($mandatoryPending as $s) { $renderSopCard($s); } ?>
</div>
<?php endif; ?>

<?php if ($berlaku): ?>
<div class="docs-section-head">
    <h2 class="docs-section-title">SOP Berlaku</h2>
    <span class="docs-section-count"><?= count($berlaku) ?> SOP</span>
</div>
<div class="doc-grid">
    <?php foreach ($berlaku as $s) { $renderSopCard($s); } ?>
</div>
<?php endif; ?>

<?php if ($lainnya): ?>
<div class="docs-section-head">
    <h2 class="docs-section-title">Draf, Revisi &amp; Dicabut</h2>
    <span class="docs-section-count"><?= count($lainnya) ?> SOP</span>
</div>
<div class="doc-grid">
    <?php foreach ($lainnya as $s) { $renderSopCard($s); } ?>
</div>
<?php endif; ?>

<section class="docs-bottom">
    <div class="card docs-contact">
        <h3 class="card-title">💬 Butuh Penjelasan SOP?</h3>
        <p class="text-muted text-sm" style="margin-top:0">Tim Transformasi Digital siap membantu pemahaman SOP yang berkaitan
            dengan pekerjaan Anda.</p>
        <div class="contact-grid">
            <div class="contact-tile">
                <div class="contact-tile-title">☎ Helpdesk</div>
                <div class="contact-tile-body">Ext. 104 / 108 (Kantor Pusat)<br><span class="text-muted text-sm">Senin – Jumat 08.00–17.00 WIB</span></div>
            </div>
            <div class="contact-tile">
                <div class="contact-tile-title">📘 Panduan Aplikasi</div>
                <div class="contact-tile-body">Manual penggunaan sistem<br><span class="text-muted text-sm">Tersedia online &amp; PDF</span></div>
            </div>
        </div>
        <a href="<?= e(url('tickets/create.php')) ?>" class="btn btn-primary" style="width:100%;margin-top:12px">Kirim Tiket</a>
    </div>

    <div class="card docs-offline">
        <h3 class="card-title">📥 Unduh Cepat PDF SOP</h3>
        <p class="text-muted text-sm" style="margin-top:0">Salinan resmi untuk dibaca offline.</p>
        <div class="offline-list">
            <?php $shown = 0; ?>
            <?php foreach ($sopList as $s): ?>
                <?php foreach (docs_files($pdo, (int)$s['id'], 'pdf') as $pdf): ?>
                    <?php if ($shown >= 5) break 2; $shown++; ?>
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
            <?php if ($shown === 0): ?>
                <p class="text-muted text-sm" style="margin:0">Belum ada PDF SOP.</p>
            <?php endif; ?>
        </div>
        <div class="offline-note">
            <strong>Catatan:</strong> gunakan versi terbaru dari portal ini sebagai rujukan resmi.
            SOP yang statusnya <em>Dicabut</em> tidak boleh dipakai lagi.
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
