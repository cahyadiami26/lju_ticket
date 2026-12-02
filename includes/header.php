<?php
/**
 * Layout header + topbar (design v2, Batch 8).
 * Dipakai setelah session.php (yang sudah memuat constants, db, url, auth, functions).
 */
require_once __DIR__ . '/url.php';
require_once __DIR__ . '/auth.php';

$user = current_user();
$currentScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$currentRel = ltrim(preg_replace('#^' . preg_quote(app_base_url(), '#') . '#', '', $currentScript), '/');
$currentPage = basename($currentRel);

// Jumlah notifikasi belum dibaca (badge topbar)
$unreadNotifications = 0;
try {
    $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$user['id']]);
    $unreadNotifications = (int)$stmt->fetch()['c'];
} catch (Throwable $e) {
    error_log('[NOTIF COUNT] ' . $e->getMessage());
}

/** Judul halaman ringkas untuk breadcrumb. */
$crumbTitle = $pageTitle ?? 'Dashboard';
$itUser = is_it($pdo);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#1d3fb5">
<meta name="description" content="<?= e(APP_NAME) ?> — portal pengaduan dan dokumentasi layanan TI PT Lampung Jasa Utama.">
<title><?= e($crumbTitle) ?> — <?= e(APP_NAME) ?></title>
<link rel="icon" href="<?= e(LOGO_URL) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body>
<div class="layout" id="appLayout">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="main">
        <header class="topbar">
            <button class="btn-icon sidebar-toggle" id="sidebarToggle" aria-label="Buka menu" aria-expanded="false">☰</button>
            <nav class="topbar-crumbs" aria-label="Breadcrumb">
                <a href="<?= e(url('dashboard.php')) ?>">Beranda</a>
                <span class="sep">›</span>
                <strong><?= e($crumbTitle) ?></strong>
            </nav>
            <form class="topbar-search" method="get" action="<?= e(url('docs/index.php')) ?>" role="search">
                <span aria-hidden="true">🔎</span>
                <input type="search" name="q" placeholder="Cari panduan, SOP, atau fitur…"
                       aria-label="Cari panduan dan SOP" id="topbarSearch">
                <span class="kbd">Ctrl K</span>
            </form>
            <span class="topbar-status"><span class="dot"></span> Sistem Berjalan Normal</span>
            <div class="topbar-divider"></div>
            <div class="topbar-user">
                <div class="topbar-user-info">
                    <div class="topbar-user-name"><?= e($user['name']) ?></div>
                    <div class="topbar-user-meta"><?= e($user['position'] ?: ($itUser ? 'Tim IT' : 'Karyawan')) ?></div>
                </div>
                <a href="<?= e(url('profile.php')) ?>" title="Profil saya"><?= avatar_html($user, 36) ?></a>
                <a href="<?= e(url('notifications.php')) ?>" class="btn-icon notif-link" title="Notifikasi">
                    🔔<?php if ($unreadNotifications > 0): ?><span class="notif-badge"><?= $unreadNotifications > 99 ? '99+' : (int)$unreadNotifications ?></span><?php endif; ?>
                </a>
            </div>
        </header>
        <main class="content">
