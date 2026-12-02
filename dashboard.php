<?php
/**
 * Dashboard — titik masuk karyawan (design v2).
 *
 * Susunan mengikuti referensi: sambutan + pencarian panduan, statistik ringkas,
 * pilihan aplikasi (kartu dokumentasi), alur cepat, banner SOP, lalu bantuan
 * dan unduhan manual. Statistik tiket & IT tetap ditampilkan.
 */
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/url.php';
require_once __DIR__ . '/includes/docs.php';
require_once __DIR__ . '/includes/settings.php';

$pageTitle = 'Beranda Panduan';
$user = current_user();
$it = is_it($pdo);

/* ---------------- Statistik tiket saya ---------------- */
$myStats = ['total' => 0, 'open' => 0, 'progress' => 0, 'resolved' => 0];
$myRecent = [];
$myAttention = 0;
try {
    $stmt = $pdo->prepare('SELECT COUNT(*) AS total FROM tickets WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    $myStats['total'] = (int)$stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM tickets WHERE user_id = ? AND status IN ('open','assigned')");
    $stmt->execute([$user['id']]);
    $myStats['open'] = (int)$stmt->fetch()['c'];

    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM tickets WHERE user_id = ? AND status IN ('in_progress','waiting_user')");
    $stmt->execute([$user['id']]);
    $myStats['progress'] = (int)$stmt->fetch()['c'];

    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM tickets WHERE user_id = ? AND status IN ('resolved','closed')");
    $stmt->execute([$user['id']]);
    $myStats['resolved'] = (int)$stmt->fetch()['c'];

    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM tickets WHERE user_id = ? AND status = 'waiting_user'");
    $stmt->execute([$user['id']]);
    $myAttention = (int)$stmt->fetch()['c'];

    $stmt = $pdo->prepare(
        "SELECT t.*, c.name AS category_name FROM tickets t
         LEFT JOIN categories c ON c.id = t.category_id
         WHERE t.user_id = ?
         ORDER BY (t.status = 'waiting_user') DESC, t.created_at DESC LIMIT 5"
    );
    $stmt->execute([$user['id']]);
    $myRecent = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('[DASHBOARD] ' . $e->getMessage());
}

/* ---------------- Statistik IT ---------------- */
$itStats = null;
if ($it) {
    try {
        $itStats = [
            'open'     => (int)$pdo->query("SELECT COUNT(*) AS c FROM tickets WHERE status = 'open'")->fetch()['c'],
            'assigned' => (int)$pdo->query("SELECT COUNT(*) AS c FROM tickets WHERE status = 'assigned'")->fetch()['c'],
            'progress' => (int)$pdo->query("SELECT COUNT(*) AS c FROM tickets WHERE status IN ('in_progress','waiting_user')")->fetch()['c'],
            'critical' => (int)$pdo->query("SELECT COUNT(*) AS c FROM tickets WHERE priority = 'critical' AND status NOT IN ('resolved','closed')")->fetch()['c'],
            'overdue'  => (int)$pdo->query("SELECT COUNT(*) AS c FROM tickets WHERE sla_due_at IS NOT NULL AND sla_due_at < NOW() AND status NOT IN ('resolved','closed')")->fetch()['c'],
        ];
    } catch (Throwable $e) {
        error_log('[DASHBOARD IT] ' . $e->getMessage());
    }
}

/* ---------------- Dokumentasi ---------------- */
$docsStats = docs_portal_stats($pdo);
$docsLatest = docs_list($pdo, ['limit' => 6, 'type' => 'panduan']);
$docsPopular = docs_popular($pdo, 3);
$portalTitle = setting($pdo, 'docs_portal_title', 'Manual Aplikasi & SOP Digital');
$portalSub   = setting($pdo, 'docs_portal_subtitle', 'Kumpulan panduan resmi penggunaan sistem dan aplikasi operasional.');
$downloadTotal = docs_download_total($pdo);

/* ---------------- SOP wajib (Batch 9) ---------------- */
$sopPending = docs_sop_pending_count($pdo, (int)$user['id']);
$sopStats = docs_sop_stats($pdo);
$sopMandatory = [];
try {
    $sopMandatory = docs_sop_list($pdo, ['status' => 'berlaku', 'ack_user_id' => (int)$user['id']]);
    $sopMandatory = array_slice(array_values(array_filter($sopMandatory, function ($s) {
        return !empty($s['is_mandatory']) && empty($s['user_acked']);
    })), 0, 3);
} catch (Throwable $e) {
    error_log('[DASHBOARD SOP] ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- ===================== HERO / BERANDA PANDUAN ===================== -->
<section class="docs-hero">
    <div class="docs-hero-inner">
        <div class="doc-meta-row">
            <span class="pill pill-primary">📘 <?= e($portalTitle) ?></span>
            <span class="pill">Repositori v2.0 (<?= date('Y') ?>)</span>
            <span class="pill pill-ghost">👤 <?= e($user['division'] ?: 'Seluruh Pegawai') ?></span>
        </div>
        <h1 class="docs-hero-title">Halo, <?= e($user['name']) ?></h1>
        <p class="docs-hero-sub">
            <?= e($portalSub) ?>
            <?php if (!empty($user['position']) || !empty($user['department'])): ?>
                <br><span class="text-muted"><?= e($user['position'] ?: '-') ?> · <?= e($user['department'] ?: '-') ?></span>
            <?php endif; ?>
        </p>

        <form class="docs-search" method="get" action="<?= e(url('docs/index.php')) ?>" role="search">
            <span class="docs-search-icon" aria-hidden="true">🔎</span>
            <input type="search" name="q" class="docs-search-input"
                   placeholder="Cari fitur, modul, kata kunci, atau SOP…" aria-label="Cari panduan">
            <span class="docs-search-kbd">Ctrl K</span>
            <button type="submit" class="btn btn-primary">Cari</button>
        </form>

        <div class="docs-hero-links">
            <a class="docs-hero-link" href="<?= e(url('docs/index.php')) ?>#daftar">📑 Daftar Isi (TOC)</a>
            <a class="docs-hero-link" href="#unduhan">📥 Unduh Paket Manual</a>
            <a class="docs-hero-link" href="<?= e(url('tickets/create.php')) ?>">🎫 Buat Tiket</a>
        </div>

        <div class="docs-stats">
            <div class="docs-stat">
                <div class="docs-stat-value"><?= (int)$docsStats['documents'] ?></div>
                <div class="docs-stat-label">Panduan Terbit</div>
            </div>
            <div class="docs-stat">
                <div class="docs-stat-value"><?= (int)$docsStats['sections'] ?></div>
                <div class="docs-stat-label">Bab Panduan</div>
            </div>
            <div class="docs-stat">
                <div class="docs-stat-value"><?= (int)$downloadTotal ?></div>
                <div class="docs-stat-label">Unduhan PDF</div>
            </div>
            <div class="docs-stat">
                <div class="docs-stat-value"><?= (int)$myStats['total'] ?></div>
                <div class="docs-stat-label">Tiket Saya</div>
            </div>
        </div>
    </div>
</section>

<?php if ($myAttention > 0): ?>
<div class="alert alert-info">
    <strong><?= (int)$myAttention ?> tiket</strong> menunggu tanggapan Anda.
    <a href="<?= e(url('tickets.php')) ?>?status=waiting_user">Lihat tiket</a>
</div>
<?php endif; ?>

<!-- ===================== PILIHAN APLIKASI / DOKUMEN ===================== -->
<div class="docs-toolbar">
    <div class="docs-tabs">
        <a href="<?= e(url('docs/index.php')) ?>" class="docs-tab active">Semua Aplikasi</a>
        <a href="<?= e(url('docs/index.php')) ?>?kategori=operasional" class="docs-tab">Operasional &amp; Proyek</a>
        <a href="<?= e(url('docs/index.php')) ?>?kategori=administrasi" class="docs-tab">Administrasi &amp; Tata Usaha</a>
    </div>
    <div class="docs-toolbar-note">Klik kartu untuk membaca panduan &amp; daftar isi</div>
</div>

<?php if (!$docsLatest): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-icon">📚</div>
            <p>Dokumentasi belum tersedia. Tim IT dapat mengimpornya dari menu <strong>Kelola Dokumentasi</strong>.</p>
            <?php if ($it): ?>
                <a href="<?= e(url('admin/docs.php')) ?>?form=1" class="btn btn-primary">＋ Impor Dokumentasi</a>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="doc-grid">
        <?php foreach ($docsLatest as $d): ?>
            <?php $cover = !empty($d['cover_image']) ? url(docs_document_url($d['slug']) . '/' . rawurlencode($d['cover_image'])) : ''; ?>
            <a class="doc-card<?= $cover !== '' ? ' has-cover' : '' ?>"
               href="<?= e(url('docs/index.php')) ?>?doc=<?= e($d['slug']) ?>">
                <?php if ($cover !== ''): ?>
                    <img src="<?= e($cover) ?>" alt="" class="doc-card-cover">
                <?php endif; ?>
                <div class="doc-card-top">
                    <span class="doc-card-icon">📄</span>
                    <span class="doc-card-badge soft"><?= e($d['badge'] ?: docs_category_label($d['category'])) ?></span>
                </div>
                <div class="doc-card-cat"><?= e(docs_category_label($d['category'])) ?></div>
                <div class="doc-card-title"><?= e($d['title']) ?></div>
                <div class="doc-card-sub"><?= e($d['subtitle'] ?: mb_strimwidth((string)$d['summary'], 0, 120, '…')) ?></div>
                <div class="doc-card-tags">
                    <?php if (!empty($d['audience'])): ?><span class="tag">👥 <?= e($d['audience']) ?></span><?php endif; ?>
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
<?php endif; ?>

<!-- ===================== ALUR CEPAT ===================== -->
<section class="docs-flow">
    <h2 class="docs-flow-title">Alur Cepat Memulai</h2>
    <p class="docs-flow-sub">Empat langkah singkat berinteraksi dengan ekosistem digital LJU.</p>
    <div class="flow-grid">
        <div class="flow-card">
            <div class="flow-num">01</div>
            <div class="flow-title">Autentikasi SSO</div>
            <p class="flow-desc">Gunakan kredensial akun <code>@lju.co.id</code> terdaftar untuk mengakses seluruh aplikasi.</p>
            <div class="flow-foot">🔒 Aman &amp; terenkripsi</div>
        </div>
        <div class="flow-card">
            <div class="flow-num">02</div>
            <div class="flow-title">Baca Panduan</div>
            <p class="flow-desc">Telusuri daftar isi panduan sesuai aplikasi yang Anda gunakan.</p>
            <div class="flow-foot">📑 Akses dokumentasi</div>
        </div>
        <div class="flow-card">
            <div class="flow-num">03</div>
            <div class="flow-title">Unduh Manual</div>
            <p class="flow-desc">Simpan paket PDF agar tetap bisa dibaca saat jaringan terbatas.</p>
            <div class="flow-foot">📥 Referensi offline</div>
        </div>
        <div class="flow-card">
            <div class="flow-num">04</div>
            <div class="flow-title">Hubungi Helpdesk</div>
            <p class="flow-desc">Jika panduan belum cukup, buat tiket dan tim IT akan menindaklanjuti.</p>
            <div class="flow-foot">🎫 Respons cepat IT</div>
        </div>
    </div>
</section>

<!-- ===================== SOP ===================== -->
<?php if ($sopPending > 0): ?>
<section class="docs-sop-banner" id="sop">
    <div class="sop-icon" aria-hidden="true">🎯</div>
    <div class="sop-body">
        <div class="sop-title">
            <span class="sop-flag">Perlu Tindakan</span>
            <?= (int)$sopPending ?> SOP wajib belum Anda tandai dibaca
        </div>
        <p class="sop-text">Baca lalu tandai sebagai sudah dipahami agar kepatuhan SOP Anda tercatat.</p>
        <div class="sop-quick">
            <?php foreach ($sopMandatory as $sm): ?>
                <a class="sop-quick-item" href="<?= e(url('docs/sop.php')) ?>?doc=<?= e($sm['slug']) ?>">
                    <span class="sop-quick-num"><?= e($sm['sop_number'] ?: 'SOP') ?></span>
                    <span class="sop-quick-title"><?= e($sm['title']) ?></span>
                    <span class="sop-quick-go">Baca →</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <a href="<?= e(url('docs/sop.php')) ?>" class="btn btn-outline">Buka Daftar SOP</a>
</section>
<?php else: ?>
<section class="docs-sop-banner">
    <div class="sop-icon" aria-hidden="true">🎯</div>
    <div class="sop-body">
        <div class="sop-title">
            Standar Operasional Prosedur (SOP) Digital LJU
            <span class="sop-flag"><?= (int)$sopStats['berlaku'] ?> Berlaku</span>
        </div>
        <p class="sop-text">Seluruh tata cara penggunaan sistem diatur dalam SOP resmi.
            <?= (int)$sopStats['total'] ?> SOP tersedia dan siap diunduh dalam format PDF.</p>
    </div>
    <a href="<?= e(url('docs/sop.php')) ?>" class="btn btn-outline">Lihat SOP Digital</a>
</section>
<?php endif; ?>

<!-- ===================== TIKET SAYA ===================== -->
<div class="card">
    <div class="flex-between" style="margin-bottom:12px">
        <h3 class="card-title mb-0">🎫 Tiket Terakhir Saya</h3>
        <a href="<?= e(url('tickets.php')) ?>" class="btn btn-sm btn-ghost">Lihat Semua</a>
    </div>
    <div class="stats-grid" style="margin-bottom:16px">
        <div class="stat-card"><div class="stat-label">Total Tiket</div><div class="stat-value"><?= (int)$myStats['total'] ?></div></div>
        <div class="stat-card"><div class="stat-label">Menunggu</div><div class="stat-value" style="color:var(--warning)"><?= (int)$myStats['open'] ?></div></div>
        <div class="stat-card"><div class="stat-label">Diproses</div><div class="stat-value" style="color:var(--brand)"><?= (int)$myStats['progress'] ?></div></div>
        <div class="stat-card"><div class="stat-label">Selesai</div><div class="stat-value" style="color:var(--success)"><?= (int)$myStats['resolved'] ?></div></div>
    </div>
    <?php if (empty($myRecent)): ?>
        <div class="empty-state">
            <div class="empty-icon">✉</div>
            <p>Belum ada tiket. Jika Anda mengalami kendala IT, silakan buat tiket baru.</p>
            <a href="<?= e(url('tickets/create.php')) ?>" class="btn btn-primary">Buat Tiket</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nomor</th><th>Judul</th><th>Kategori</th><th>Prioritas</th><th>Status</th><th>Dibuat</th></tr></thead>
                <tbody>
                <?php foreach ($myRecent as $t): ?>
                    <tr>
                        <td><a href="<?= e(url('tickets/view.php')) ?>?id=<?= (int)$t['id'] ?>"><?= e($t['ticket_number']) ?></a></td>
                        <td><?= e($t['title']) ?></td>
                        <td class="text-muted"><?= e($t['category_name'] ?? '-') ?></td>
                        <td><?= priority_badge($t['priority']) ?></td>
                        <td><?= status_badge($t['status']) ?></td>
                        <td class="text-muted"><?= e(time_ago($t['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($itStats): ?>
<div class="card">
    <div class="flex-between" style="margin-bottom:12px">
        <h3 class="card-title mb-0">⚙ Ringkasan Operasional IT</h3>
        <div class="row-actions">
            <a href="<?= e(url('admin/tickets.php')) ?>" class="btn btn-sm btn-ghost">Meja Kerja</a>
            <a href="<?= e(url('admin/docs.php')) ?>" class="btn btn-sm btn-ghost">Kelola Dokumentasi</a>
        </div>
    </div>
    <div class="stats-grid" style="margin-bottom:0">
        <div class="stat-card"><div class="stat-label">Open</div><div class="stat-value"><?= (int)$itStats['open'] ?></div></div>
        <div class="stat-card"><div class="stat-label">Assigned</div><div class="stat-value"><?= (int)$itStats['assigned'] ?></div></div>
        <div class="stat-card"><div class="stat-label">In Progress</div><div class="stat-value"><?= (int)$itStats['progress'] ?></div></div>
        <div class="stat-card"><div class="stat-label">Critical Aktif</div><div class="stat-value" style="color:var(--danger)"><?= (int)$itStats['critical'] ?></div></div>
        <div class="stat-card"><div class="stat-label">Melewati SLA</div><div class="stat-value" style="color:var(--warning)"><?= (int)$itStats['overdue'] ?></div></div>
    </div>
</div>
<?php endif; ?>

<!-- ===================== BANTUAN & UNDUHAN ===================== -->
<section class="docs-bottom" id="unduhan">
    <div class="card docs-contact">
        <h3 class="card-title">💬 Pusat Bantuan &amp; Layanan IT LJU</h3>
        <p class="text-muted text-sm" style="margin-top:0">
            Mengalami kendala teknis pada sistem, akses, atau manajemen proyek? Tim Transformasi Digital siap membantu.
        </p>
        <div class="contact-grid">
            <div class="contact-tile">
                <div class="contact-tile-title">☎ Helpdesk Teknis</div>
                <div class="contact-tile-body">Ext. 104 / 108 (Kantor Pusat)<br>
                    <span class="text-muted text-sm">Senin – Jumat 08.00–17.00 WIB</span></div>
            </div>
            <div class="contact-tile">
                <div class="contact-tile-title">💬 Dukungan Internal</div>
                <div class="contact-tile-body">Biro Transformasi Digital<br>
                    <span class="text-muted text-sm">Tiket otomatis lewat portal ini</span></div>
            </div>
        </div>
        <a href="<?= e(url('tickets/create.php')) ?>" class="btn btn-primary btn-block" style="margin-top:12px">
            Kirim Tiket Pengaduan
        </a>
    </div>

    <div class="card docs-offline">
        <h3 class="card-title">📥 Dokumentasi Offline</h3>
        <p class="text-muted text-sm" style="margin-top:0">
            Dapatkan kompilasi lengkap panduan dalam format PDF untuk referensi offline.
        </p>
        <div class="offline-list">
            <?php $anyPdf = false; ?>
            <?php foreach ($docsPopular as $p): ?>
                <?php foreach (docs_files($pdo, (int)$p['id'], 'pdf') as $pdf): ?>
                    <?php $anyPdf = true; ?>
                    <a class="offline-item" href="<?= e(url('docs/download.php')) ?>?id=<?= (int)$pdf['id'] ?>">
                        <span class="offline-icon">📄</span>
                        <span class="offline-body">
                            <span class="offline-name"><?= e($pdf['caption'] ?: $pdf['file_name']) ?></span>
                            <span class="offline-meta">PDF · <?= e(docs_format_size($pdf['file_size'])) ?> · <?= (int)$pdf['download_count'] ?> unduhan</span>
                        </span>
                        <span class="offline-cta">Unduh</span>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <?php if (!$anyPdf): ?>
                <p class="text-muted text-sm" style="margin:0">
                    Belum ada paket PDF. Admin dapat menambahkannya saat mengimpor dokumentasi.
                </p>
            <?php endif; ?>
        </div>
        <div class="offline-note">
            <strong>Catatan v2.0:</strong> dokumentasi diperbarui berkala oleh tim IT.
            Gunakan versi pada portal ini sebagai rujukan resmi.
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
