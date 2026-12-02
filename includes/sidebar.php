<?php
/**
 * Sidebar navigasi (design v2, Batch 8).
 * Variabel dari header.php: $currentRel, $user, $unreadNotifications, $itUser.
 * Item dinonaktifkan cukup dengan status false.
 */
require_once __DIR__ . '/url.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/docs.php';

$it = is_it($pdo ?? null);

// Jumlah dokumen terbit (badge di menu Dokumentasi)
$docsCount = 0;
try {
    $docsCount = (int)$pdo->query("SELECT COUNT(*) c FROM documents WHERE is_published = 1 AND doc_type = 'panduan'")->fetch()['c'];
} catch (Throwable $e) {
    $docsCount = 0;
}

// Badge SOP: jumlah SOP wajib yang belum ditandai dibaca pengguna ini
$sopPending = function_exists('docs_sop_pending_count')
    ? docs_sop_pending_count($pdo ?? null, (int)($_SESSION['user_id'] ?? 0))
    : 0;

/**
 * Struktur menu: [grup, [ [path, label, ikon, tampil, badge] … ]]
 * Grup kosong otomatis tidak ditampilkan.
 */
$menu = [
    [
        'Struktur Dokumentasi',
        [
            ['dashboard.php', 'Dashboard', '▦', true, 0],
            ['docs/index.php', 'Panduan Aplikasi', '📘', true, $docsCount],
            ['docs/sop.php', 'SOP Digital', '🎯', true, $sopPending],
            ['faq.php', 'FAQ / Knowledge Base', '❓', true, 0],
        ],
    ],
    [
        'Aplikasi Operasional',
        [
            ['tickets.php', 'Tiket Saya', '✉', true, 0],
            ['tickets/create.php', 'Buat Tiket', '＋', true, 0],
            ['network/index.php', 'Pengaduan Jaringan', '◉', true, 0],
            ['notifications.php', 'Notifikasi', '🔔', true, $unreadNotifications],
        ],
    ],
    [
        'Tata Kelola & Panduan Teknis',
        [
            ['admin/tickets.php', 'Manajemen Tiket', '⚙', $it, 0],
            ['admin/faq.php', 'Kelola FAQ', '✎', $it, 0],
            ['admin/docs.php', 'Kelola Dokumentasi', '📚', $it, 0],
            ['admin/sop.php', 'Kelola SOP', '🎯', $it, 0],
            ['reports/sla.php', 'Laporan SLA', '⏱', $it, 0],
            ['reports/index.php', 'Laporan & Analitik', '▤', $it, 0],
            ['settings/index.php', 'Pengaturan', '⚙', $it, 0],
            ['install-check.php', 'System Check', '✓', $it, 0],
        ],
    ],
];

/** Tentukan status aktif sebuah menu terhadap halaman saat ini. */
$isActive = function ($href) use ($currentRel) {
    if ($currentRel === $href) return true;
    // Tiket Saya aktif juga di halaman detail tiket
    if ($href === 'tickets.php' && $currentRel === 'tickets/view.php') return true;
    // Panduan aktif juga saat membaca satu dokumen
    if ($href === 'docs/index.php' && strpos($currentRel, 'docs/') === 0) return true;
    // Kelola Dokumentasi tidak ikut aktif saat membaca dokumen
    if ($href === 'admin/docs.php' && $currentRel === 'admin/docs.php') return true;
    return false;
};
?>
<aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
    <div class="sidebar-brand">
        <img src="<?= e(LOGO_URL) ?>" alt="Logo LJU" class="sidebar-logo" onerror="this.style.display='none'">
        <div style="min-width:0">
            <div class="sidebar-brand-name">LJU IT Helpdesk</div>
            <div class="sidebar-brand-sub">PT Lampung Jasa Utama</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($menu as $group): ?>
            <?php
            $items = array_values(array_filter($group[1], function ($i) { return !empty($i[3]); }));
            if (!$items) continue;
            ?>
            <div class="sidebar-group-label"><?= e($group[0]) ?></div>
            <?php foreach ($items as $item): ?>
                <a href="<?= e(url($item[0])) ?>" class="sidebar-link<?= $isActive($item[0]) ? ' active' : '' ?>">
                    <span class="sidebar-icon" aria-hidden="true"><?= $item[2] ?></span>
                    <span><?= e($item[1]) ?></span>
                    <?php if (!empty($item[4])): ?>
                        <span class="sidebar-badge"><?= (int)$item[4] > 99 ? '99+' : (int)$item[4] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <?= avatar_html($user ?? current_user(), 32) ?>
            <div style="min-width:0">
                <div class="sidebar-user-name"><?= e($user['name'] ?? '') ?></div>
                <div class="sidebar-user-role"><?= e($it ? 'Tim IT / Administrator' : 'Karyawan') ?></div>
            </div>
        </div>
        <div class="sidebar-version">
            <strong>v2.0 — Dokumentasi &amp; SOP</strong>
            <span>Diperbarui <?= date('F Y') ?></span>
            <a href="<?= e(url('logout.php')) ?>">Keluar dari akun</a>
        </div>
    </div>
</aside>
