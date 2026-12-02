<?php
/**
 * Kelola SOP (Batch 9) — khusus tim IT.
 *
 *   admin/sop.php                → daftar SOP + kartu statistik + form metadata
 *   admin/sop.php?edit=ID        → sunting metadata satu SOP (nomor, status, masa berlaku)
 *   POST action=meta             → simpan metadata SOP
 *   POST action=status           → ubah cepat status keberlakuan
 *   POST action=toggle-publish   → terbitkan / sembunyikan
 *   POST action=order            → geser urutan tampil
 *
 * Isi SOP (bab, gambar, PDF) tetap diimpor lewat admin/docs.php memakai XML.
 */
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/docs.php';
require_it($pdo);

$pageTitle = 'Kelola SOP';
$user = current_user();
$msg = '';
$err = '';
$editId = (int)($_GET['edit'] ?? 0);

/* ---------------- Aksi POST ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!csrf_check()) {
        $err = 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif ($action === 'meta') {
        $res = docs_sop_save_meta($pdo, (int)($_POST['id'] ?? 0), [
            'doc_type'       => $_POST['doc_type'] ?? 'sop',
            'sop_number'     => $_POST['sop_number'] ?? '',
            'sop_status'     => $_POST['sop_status'] ?? 'berlaku',
            'effective_date' => $_POST['effective_date'] ?? '',
            'review_date'    => $_POST['review_date'] ?? '',
            'is_mandatory'   => $_POST['is_mandatory'] ?? '',
        ]);
        $res['ok'] ? $msg = $res['message'] : $err = $res['message'];
        if ($res['ok']) {
            $editId = 0;
        }
    } elseif ($action === 'status') {
        $id = (int)($_POST['id'] ?? 0);
        $status = (string)($_POST['sop_status'] ?? 'berlaku');
        $doc = docs_get_by_id($pdo, $id);
        if (!$doc) {
            $err = 'SOP tidak ditemukan.';
        } elseif (!array_key_exists($status, docs_sop_statuses())) {
            $err = 'Status SOP tidak dikenal.';
        } else {
            try {
                $pdo->prepare('UPDATE documents SET sop_status = ?, doc_type = ?, updated_at = NOW() WHERE id = ?')
                    ->execute([$status, 'sop', $id]);
                $msg = 'Status SOP "' . $doc['title'] . '" diubah menjadi ' . docs_sop_statuses()[$status][0] . '.';
            } catch (Throwable $e) {
                error_log('[SOP STATUS] ' . $e->getMessage());
                $err = 'Gagal mengubah status SOP.';
            }
        }
    } elseif ($action === 'toggle_publish') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->prepare('UPDATE documents SET is_published = 1 - is_published WHERE id = ?')->execute([$id]);
            $msg = 'Status terbit SOP diperbarui.';
        } catch (Throwable $e) {
            error_log('[SOP PUBLISH] ' . $e->getMessage());
            $err = 'Gagal memperbarui status terbit.';
        }
    } elseif ($action === 'order') {
        $id = (int)($_POST['id'] ?? 0);
        $dir = ($_POST['dir'] ?? 'up') === 'down' ? 1 : -1;
        try {
            $pdo->prepare('UPDATE documents SET sort_order = GREATEST(0, sort_order + ?) WHERE id = ?')->execute([$dir, $id]);
            $msg = 'Urutan SOP diperbarui.';
        } catch (Throwable $e) {
            $err = 'Gagal memperbarui urutan.';
        }
    } elseif ($action === 'mark_panduan') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->prepare("UPDATE documents SET doc_type = 'panduan', is_mandatory = 0 WHERE id = ?")->execute([$id]);
            $msg = 'Dokumen dipindahkan kembali ke daftar panduan (bukan SOP).';
        } catch (Throwable $e) {
            $err = 'Gagal memindahkan dokumen.';
        }
    }
}

/* ---------------- Data tampilan ---------------- */
$sopList  = docs_sop_list($pdo, ['ack_user_id' => 0]);
$sopStats = docs_sop_stats($pdo);
$editDoc  = $editId > 0 ? docs_get_by_id($pdo, $editId) : null;

// Dokumen non-SOP yang bisa dijadikan SOP
$panduanList = [];
foreach (docs_list($pdo, ['only_published' => false]) as $d) {
    if (($d['doc_type'] ?? 'panduan') !== 'sop') {
        $panduanList[] = $d;
    }
}

// Dibaca oleh siapa (hanya untuk SOP yang sedang disunting)
$ackUsers = $editDoc ? docs_ack_users($pdo, (int)$editDoc['id'], 50) : [];

// Ringkasan kepatuhan: berapa pengguna menandai tiap SOP
$totalAck = 0;
foreach ($sopList as $s) {
    $totalAck += (int)$s['ack_count'];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1 class="page-title">Kelola SOP</h1>
        <p class="page-sub">Kelola Standar Operasional Prosedur: nomor, status keberlakuan, masa tinjau ulang,
            dan tanda baca pegawai. Isi SOP diimpor dari XML di halaman Kelola Dokumentasi.</p>
    </div>
    <div class="page-head-actions">
        <a href="<?= e(url('docs/sop.php')) ?>" class="btn btn-ghost" target="_blank" rel="noopener">↗ Halaman SOP Pengguna</a>
        <a href="<?= e(url('admin/docs.php')) ?>?form=1" class="btn btn-primary">＋ Impor XML SOP</a>
    </div>
</div>

<?php if ($msg !== ''): ?><div class="alert alert-success" data-auto-hide><?= e($msg) ?></div><?php endif; ?>
<?php if ($err !== ''): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

<div class="stats-grid">
    <a class="stat-card stat-link" href="<?= e(url('admin/sop.php')) ?>">
        <div class="stat-label">Total SOP</div><div class="stat-value"><?= (int)$sopStats['total'] ?></div>
        <div class="stat-sub">Seluruh SOP terbit</div>
    </a>
    <div class="stat-card">
        <div class="stat-label">Berlaku</div>
        <div class="stat-value" style="color:var(--success)"><?= (int)$sopStats['berlaku'] ?></div>
        <div class="stat-sub"><?= (int)$sopStats['mandatory'] ?> wajib dibaca</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Tinjau Ulang ≤ 60 hari</div>
        <div class="stat-value" style="color:var(--warning)"><?= (int)$sopStats['due'] ?></div>
        <div class="stat-sub">Perlu dijadwalkan</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Tanda Baca Pegawai</div>
        <div class="stat-value"><?= (int)$totalAck ?></div>
        <div class="stat-sub">Total pernyataan "sudah dibaca"</div>
    </div>
</div>

<?php if ($editDoc): ?>
<!-- ================= Form metadata SOP ================= -->
<a href="<?= e(url('admin/sop.php')) ?>" class="btn btn-ghost btn-sm" style="margin-bottom:12px">← Kembali ke daftar</a>
<div class="settings-grid">
    <section class="card settings-card">
        <div class="settings-card-head">
            <span class="settings-card-icon">🎯</span>
            <div>
                <h3 class="card-title mb-0">Metadata SOP</h3>
                <p class="settings-card-sub"><?= e($editDoc['title']) ?></p>
            </div>
        </div>

        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="meta">
            <input type="hidden" name="id" value="<?= (int)$editDoc['id'] ?>">

            <div class="form-group">
                <label for="doc_type">Tipe dokumen</label>
                <select class="form-control" id="doc_type" name="doc_type">
                    <?php foreach (docs_types() as $k => $label): ?>
                        <option value="<?= e($k) ?>"<?= ($editDoc['doc_type'] ?? 'panduan') === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-hint">Pilih <strong>SOP</strong> agar dokumen tampil di halaman SOP dan wajib-baca.</div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="sop_number">Nomor SOP</label>
                    <input type="text" class="form-control" id="sop_number" name="sop_number"
                           placeholder="SOP/IT/001" value="<?= e((string)($editDoc['sop_number'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label for="sop_status">Status keberlakuan</label>
                    <select class="form-control" id="sop_status" name="sop_status">
                        <?php foreach (docs_sop_statuses() as $k => $row): ?>
                            <option value="<?= e($k) ?>"<?= ($editDoc['sop_status'] ?? 'berlaku') === $k ? ' selected' : '' ?>><?= e($row[0]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="effective_date">Tanggal mulai berlaku</label>
                    <input type="date" class="form-control" id="effective_date" name="effective_date"
                           value="<?= e((string)($editDoc['effective_date'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label for="review_date">Jadwal tinjau ulang</label>
                    <input type="date" class="form-control" id="review_date" name="review_date"
                           value="<?= e((string)($editDoc['review_date'] ?? '')) ?>">
                    <div class="form-hint">Sistem menandai SOP yang mendekati/melewati jadwal tinjau.</div>
                </div>
            </div>

            <label class="check-row" style="margin-bottom:16px">
                <input type="checkbox" name="is_mandatory" value="1"<?= !empty($editDoc['is_mandatory']) ? ' checked' : '' ?>>
                <span>Wajib dibaca — tampil sebagai pengingat di dashboard pegawai</span>
            </label>

            <div class="settings-actions">
                <button type="submit" class="btn btn-primary">Simpan Metadata SOP</button>
                <a href="<?= e(url('admin/sop.php')) ?>" class="btn btn-ghost">Batal</a>
            </div>
        </form>

        <div class="settings-divider"></div>
        <div class="alert alert-info text-sm" style="margin-bottom:0">
            Isi bab, gambar, dan PDF SOP dikelola lewat impor XML:
            <a href="<?= e(url('admin/docs.php')) ?>?form=1">buka form impor</a>,
            lalu pilih mode <strong>Ganti isi dokumen</strong> dan pilih SOP ini.
        </div>
    </section>

    <section class="card settings-card">
        <div class="settings-card-head">
            <span class="settings-card-icon">👁</span>
            <div>
                <h3 class="card-title mb-0">Tanda Baca Pegawai</h3>
                <p class="settings-card-sub"><?= count($ackUsers) ?> pegawai sudah menyatakan membaca SOP ini.</p>
            </div>
        </div>

        <?php if (!$ackUsers): ?>
            <div class="empty-state" style="padding:26px 10px">
                <div class="empty-icon">🕓</div>
                <p style="margin:0">Belum ada pegawai yang menandai SOP ini sebagai sudah dibaca.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Pegawai</th><th>Waktu</th></tr></thead>
                    <tbody>
                    <?php foreach ($ackUsers as $a): ?>
                        <tr>
                            <td class="text-sm"><?= e($a['user_name'] ?: ('Pengguna #' . (int)$a['user_id'])) ?></td>
                            <td class="text-muted text-sm"><?= e(format_date($a['acked_at'], 'd/m/Y H:i')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php else: ?>

<!-- ================= Daftar SOP ================= -->
<div class="card">
    <div class="flex-between" style="margin-bottom:14px">
        <div>
            <h3 class="card-title mb-0">Daftar SOP (<?= count($sopList) ?>)</h3>
            <div class="text-muted text-sm">Klik <strong>Sunting</strong> untuk mengatur nomor, status, dan masa berlaku.</div>
        </div>
        <div class="pill">Status berubah otomatis di portal pengguna</div>
    </div>

    <?php if (!$sopList): ?>
        <div class="empty-state">
            <div class="empty-icon">🎯</div>
            <p>Belum ada SOP. Impor XML terlebih dahulu, lalu tandai dokumen sebagai SOP.</p>
            <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap">
                <a href="<?= e(url('admin/docs.php')) ?>?form=1" class="btn btn-primary">＋ Impor XML SOP</a>
                <?php if ($panduanList): ?>
                    <a href="#jadikan-sop" class="btn btn-ghost">Tandai panduan lama sebagai SOP</a>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th style="width:38%">SOP</th>
                    <th>Status</th>
                    <th>Berlaku / Tinjau</th>
                    <th>Dibaca</th>
                    <th>Terbit</th>
                    <th style="width:230px">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($sopList as $s): ?>
                <?php
                $st = docs_sop_status($s);
                $rv = docs_sop_review_state($s);
                ?>
                <tr>
                    <td>
                        <div style="font-weight:700"><?= e($s['title']) ?></div>
                        <div class="text-muted text-sm">
                            <?php if (!empty($s['sop_number'])): ?><code><?= e($s['sop_number']) ?></code> · <?php endif; ?>
                            <?= (int)$s['sections_count'] ?> bab · <?= (int)$s['pdf_count'] ?> PDF
                            <?= !empty($s['is_mandatory']) ? ' · <span class="badge badge-medium">Wajib</span>' : '' ?>
                        </div>
                    </td>
                    <td>
                        <form method="post" class="status-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                            <select name="sop_status" class="form-control form-control-sm" onchange="this.form.submit()" aria-label="Status SOP">
                                <?php foreach (docs_sop_statuses() as $k => $row): ?>
                                    <option value="<?= e($k) ?>"<?= $st['key'] === $k ? ' selected' : '' ?>><?= e($row[0]) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td class="text-sm">
                        <div><?= $s['effective_date'] ? e(format_date($s['effective_date'], 'd M Y')) : '<span class="text-muted">—</span>' ?></div>
                        <?php if ($rv['state'] === 'overdue'): ?>
                            <span class="badge badge-critical" title="<?= e($rv['label']) ?>">Tinjau ulang lewat</span>
                        <?php elseif ($rv['state'] === 'due'): ?>
                            <span class="badge badge-medium" title="<?= e($rv['label']) ?>">Tinjau <?= (int)max(0, (int)$rv['days']) ?> hr</span>
                        <?php elseif ($s['review_date']): ?>
                            <span class="text-muted">s.d. <?= e(format_date($s['review_date'], 'd M Y')) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-sm">
                        <?= (int)$s['ack_count'] ?> pegawai
                    </td>
                    <td>
                        <?php if ((int)$s['is_published']): ?>
                            <span class="badge badge-resolved">Terbit</span>
                        <?php else: ?>
                            <span class="badge badge-closed">Draf</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="row-actions">
                            <a href="<?= e(url('admin/sop.php')) ?>?edit=<?= (int)$s['id'] ?>" class="btn btn-sm btn-ghost">Sunting</a>
                            <a href="<?= e(url('docs/index.php')) ?>?doc=<?= e($s['slug']) ?>" target="_blank" rel="noopener"
                               class="btn btn-sm btn-ghost" title="Buka di portal">↗</a>
                            <form method="post" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_publish">
                                <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-ghost"><?= (int)$s['is_published'] ? 'Sembunyikan' : 'Terbitkan' ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php if ($panduanList): ?>
<!-- ================= Jadikan panduan sebagai SOP ================= -->
<div class="card" id="jadikan-sop">
    <h3 class="card-title">Tandai Panduan sebagai SOP</h3>
    <p class="text-muted text-sm" style="margin-top:0">
        Panduan yang sudah pernah diimpor bisa dipindahkan ke daftar SOP tanpa mengunggah ulang XML.
        Setelah ditandai, atur nomor dan masa berlakunya lewat tombol <strong>Sunting</strong>.
    </p>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Panduan</th><th>Kategori</th><th>Isi</th><th style="width:150px">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($panduanList as $p): ?>
                <tr>
                    <td>
                        <div style="font-weight:600"><?= e($p['title']) ?></div>
                        <div class="text-muted text-sm"><code><?= e($p['slug']) ?></code></div>
                    </td>
                    <td class="text-sm"><?= e(docs_category_label($p['category'])) ?></td>
                    <td class="text-sm"><?= (int)$p['sections_count'] ?> bab · <?= (int)$p['pdf_count'] ?> PDF</td>
                    <td>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="meta">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <input type="hidden" name="doc_type" value="sop">
                            <input type="hidden" name="sop_status" value="berlaku">
                            <input type="hidden" name="sop_number" value="">
                            <button type="submit" class="btn btn-sm btn-outline">Jadikan SOP</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <h3 class="card-title">Alur Kerja SOP</h3>
    <div class="flow-grid">
        <div class="flow-card">
            <div class="flow-num">01</div>
            <div class="flow-title">Susun XML</div>
            <p class="flow-desc">Tulis isi SOP dalam XML (<code>&lt;document&gt;</code> + <code>&lt;sections&gt;</code>),
                sertakan gambar dan PDF bila ada.</p>
            <div class="flow-foot">📝 Format sama dengan panduan</div>
        </div>
        <div class="flow-card">
            <div class="flow-num">02</div>
            <div class="flow-title">Impor</div>
            <p class="flow-desc">Unggah lewat Kelola Dokumentasi. Dokumen langsung tampil di portal.</p>
            <div class="flow-foot">⬆ XML / ZIP</div>
        </div>
        <div class="flow-card">
            <div class="flow-num">03</div>
            <div class="flow-title">Tandai SOP</div>
            <p class="flow-desc">Isi nomor SOP, status, tanggal berlaku, jadwal tinjau, dan tanda wajib-baca.</p>
            <div class="flow-foot">🎯 Metadata SOP</div>
        </div>
        <div class="flow-card">
            <div class="flow-num">04</div>
            <div class="flow-title">Pantau Kepatuhan</div>
            <p class="flow-desc">Lihat siapa yang sudah menandai SOP sebagai dibaca &amp; dipahami.</p>
            <div class="flow-foot">✅ Tanda baca pegawai</div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
