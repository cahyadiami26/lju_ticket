<?php
/**
 * Kelola Dokumentasi (Batch 8) — khusus tim IT.
 *
 *   admin/docs.php              → daftar dokumen + form impor
 *   admin/docs.php?action=import→ proses impor XML/ZIP
 *   admin/docs.php?action=toggle→ terbitkan/sembunyikan
 *   admin/docs.php?action=delete→ hapus dokumen + berkas
 *   admin/docs.php?action=publish-all
 */
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/docs.php';
require_once __DIR__ . '/../includes/docs_import.php';
require_it($pdo);

$pageTitle = 'Kelola Dokumentasi';
$user = current_user();
$msg = '';
$err = '';
$importResult = null;
$showForm = isset($_GET['form']) || ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import');

/* ---------------- Batas unggah efektif ---------------- */
// Angka di formulir harus jujur: konstanta aplikasi bisa lebih besar dari php.ini.
$maxPdf   = docs_effective_limit('DOCS_MAX_PDF_SIZE', 'upload_max_filesize');
$maxImage = docs_effective_limit('DOCS_MAX_IMAGE_SIZE', 'upload_max_filesize');
$maxXml   = docs_effective_limit('DOCS_MAX_XML_SIZE', 'upload_max_filesize');
$postMax  = docs_ini_bytes(ini_get('post_max_size'));
$iniUpload = ini_get('upload_max_filesize');
$limitTight = $postMax > 0 && $maxPdf > 0 && $postMax < $maxPdf;

/* ---------------- Aksi POST ---------------- */
if (docs_post_overflow()) {
    // PHP mengosongkan $_POST & $_FILES bila total kiriman > post_max_size.
    // Tanpa deteksi ini admin melihat "Token keamanan tidak valid" yang menyesatkan.
    $showForm = true;
    $err = 'Total unggahan melebihi batas post_max_size server (' . ini_get('post_max_size') . ').'
        . ' Unggah paket XML/ZIP dan lampiran PDF secara terpisah, atau minta hosting menaikkan post_max_size.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!csrf_check()) {
        $err = 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif ($action === 'import') {
        $mode = ($_POST['mode'] ?? 'new') === 'replace' ? 'replace' : 'new';
        $replaceId = (int)($_POST['replace_id'] ?? 0);
        $meta = [
            'title'    => trim($_POST['title'] ?? ''),
            'slug'     => trim($_POST['slug'] ?? ''),
            'category' => trim($_POST['category'] ?? ''),
            'version'  => trim($_POST['version'] ?? ''),
            'owner'    => trim($_POST['owner'] ?? ''),
            'audience' => trim($_POST['audience'] ?? ''),
            'badge'    => trim($_POST['badge'] ?? ''),
            'summary'  => trim($_POST['summary'] ?? ''),
            'type'     => trim($_POST['doc_type'] ?? ''),
            'sop_number' => trim($_POST['sop_number'] ?? ''),
            'sop_status' => trim($_POST['sop_status'] ?? ''),
            'effective_date' => trim($_POST['effective_date'] ?? ''),
            'review_date' => trim($_POST['review_date'] ?? ''),
            'mandatory' => !empty($_POST['is_mandatory']) ? '1' : '',
        ];
        $res = docs_import(
            $pdo,
            $_FILES['xml'] ?? [],
            $_FILES['images'] ?? [],
            $_FILES['pdfs'] ?? [],
            $meta,
            $mode,
            $replaceId,
            ['id' => $user['id'], 'name' => $user['name']]
        );
        $importResult = $res;
        if ($res['ok']) {
            $msg = $res['message'];
            $showForm = false;
        } else {
            $err = 'Impor gagal: ' . $res['message'];
            $showForm = true;
        }
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->prepare('UPDATE documents SET is_published = 1 - is_published WHERE id = ?')->execute([$id]);
            $msg = 'Status terbit dokumen diperbarui.';
        } catch (Throwable $e) {
            error_log('[DOCS TOGGLE] ' . $e->getMessage());
            $err = 'Gagal memperbarui status dokumen.';
        }
    } elseif ($action === 'delete') {
        if (!is_admin()) {
            $err = 'Hanya admin yang boleh menghapus dokumen.';
        } else {
            $res = docs_delete($pdo, (int)($_POST['id'] ?? 0));
            if ($res['ok']) {
                $msg = $res['message'];
            } else {
                $err = $res['message'];
            }
        }
    } elseif ($action === 'order') {
        $id = (int)($_POST['id'] ?? 0);
        $dir = ($_POST['dir'] ?? 'up') === 'down' ? 1 : -1;
        try {
            $cur = docs_get_by_id($pdo, $id);
            if ($cur) {
                $pdo->prepare('UPDATE documents SET sort_order = GREATEST(0, sort_order + ?) WHERE id = ?')
                    ->execute([$dir * 1, $id]);
                $msg = 'Urutan dokumen diperbarui.';
            }
        } catch (Throwable $e) {
            $err = 'Gagal memperbarui urutan.';
        }
    } elseif ($action === 'settings') {
        $res = save_settings($pdo, [
            'docs_portal_title'    => trim($_POST['docs_portal_title'] ?? 'Manual Aplikasi & SOP Digital'),
            'docs_portal_subtitle' => trim($_POST['docs_portal_subtitle'] ?? ''),
        ]);
        if ($res['ok']) {
            $msg = 'Pengaturan portal dokumentasi disimpan.';
        } else {
            $err = $res['message'];
        }
    }
}

/* ---------------- Data tampilan ---------------- */
$documents = docs_list($pdo, ['only_published' => false]);
$allPublished = [];
$allDraft = [];
foreach ($documents as $d) {
    if ((int)$d['is_published']) $allPublished[] = $d; else $allDraft[] = $d;
}

$imports = [];
try {
    $stmt = $pdo->query('SELECT i.*, d.title FROM document_imports i LEFT JOIN documents d ON d.id = i.document_id ORDER BY i.id DESC LIMIT 12');
    $imports = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('[DOCS IMPORTS] ' . $e->getMessage());
}

$stats = docs_portal_stats($pdo);
require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex-between" style="margin-bottom:16px">
    <div>
        <h2 class="mt-0 mb-0">Kelola Dokumentasi</h2>
        <div class="text-muted text-sm">Impor panduan dari XML + gambar + PDF, atur penerbitan, dan pantau pembacaan.</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="<?= e(url('docs/index.php')) ?>" class="btn btn-ghost" target="_blank" rel="noopener">↗ Lihat Portal</a>
        <a href="<?= e(url('admin/sop.php')) ?>" class="btn btn-ghost">🎯 Kelola SOP</a>
        <a href="<?= e(url('admin/docs.php')) ?>?form=1" class="btn btn-primary">＋ Impor Dokumentasi</a>
    </div>
</div>

<?php if ($msg !== ''): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err !== ''): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
<?php if (!empty($importResult['skipped'])): ?>
    <div class="alert alert-warn">
        <strong><?= count($importResult['skipped']) ?> berkas tidak terunggah:</strong>
        <ul style="margin:8px 0 0;padding-left:18px">
            <?php foreach ($importResult['skipped'] as $skipMsg): ?>
                <li><?= e($skipMsg) ?></li>
            <?php endforeach; ?>
        </ul>
        <div class="text-sm" style="margin-top:8px">
            Perkecil berkasnya, atau naikkan <code>upload_max_filesize</code> / <code>post_max_size</code> di hosting.
        </div>
    </div>
<?php endif; ?>

<div class="stats-grid">
    <div class="stat-card"><div class="stat-label">Panduan Terbit</div><div class="stat-value"><?= count($allPublished) ?></div></div>
    <div class="stat-card"><div class="stat-label">Draf</div><div class="stat-value" style="color:var(--warning)"><?= count($allDraft) ?></div></div>
    <div class="stat-card"><div class="stat-label">Total Bab</div><div class="stat-value"><?= (int)$stats['sections'] ?></div></div>
    <div class="stat-card"><div class="stat-label">Paket PDF</div><div class="stat-value"><?= (int)$stats['pdf'] ?></div></div>
</div>

<?php if ($showForm): ?>
<div class="card" id="importForm">
    <div class="flex-between" style="margin-bottom:12px">
        <h3 class="card-title mb-0">Impor Dokumentasi (XML / ZIP)</h3>
        <a href="#panduan-xml" class="text-sm">Lihat format XML ↓</a>
    </div>

    <div class="alert alert-info" style="margin-bottom:12px">
        <strong>Batas unggah server:</strong> maks per berkas <strong><?= e(docs_format_size($iniUpload === false ? 0 : docs_ini_bytes($iniUpload))) ?></strong>
        (<code>upload_max_filesize</code>), total per kiriman <strong><?= e(docs_format_size($postMax > 0 ? $postMax : 0)) ?></strong>
        (<code>post_max_size</code>). Modul <code>zip</code>:
        <strong><?= class_exists('ZipArchive') ? 'tersedia' : 'TIDAK tersedia — unggah XML & lampiran terpisah' ?></strong>.
    </div>
    <?php if ($limitTight): ?>
        <div class="alert alert-warn" style="margin-bottom:12px">
            <strong>Perhatian:</strong> batas PDF saat ini <strong><?= e(docs_format_size($maxPdf)) ?></strong>, tetapi
            <code>post_max_size</code> hanya <strong><?= e(docs_format_size($postMax)) ?></strong>.
            Bila paket ZIP + PDF dikirim bersamaan, unggahan akan gagal.
            Unggah PDF lewat kolom lampiran terpisah, atau minta hosting menaikkan <code>post_max_size</code>.
        </div>
    <?php endif; ?>

    <div class="alert alert-info" style="margin-bottom:16px">
        <strong>Dua cara unggah:</strong>
        <br>1. <strong>Satu file ZIP</strong> — berisi <code>document.xml</code>, gambar pendukung, dan file PDF.
        Seluruh berkas di dalamnya ikut diproses otomatis (nama gambar dirujuk pada atribut <code>src</code>).
        <br>2. <strong>XML + lampiran terpisah</strong> — pilih file <code>.xml</code>, lalu pilih gambar (boleh banyak)
        dan PDF (boleh banyak) pada kolom di bawah.
    </div>

    <form method="post" action="<?= e(url('admin/docs.php')) ?>" enctype="multipart/form-data" id="docsImportForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="import">

        <div class="form-grid-2">
            <div class="form-group">
                <label for="xml">1. Paket XML / ZIP <span class="req">*</span></label>
                <input type="file" class="form-control" id="xml" name="xml" accept=".xml,.zip" required>
                <div class="text-muted text-sm">Maks <?= e(docs_format_size($maxXml)) ?> per paket.</div>
            </div>
            <div class="form-group">
                <label for="images">2. Gambar pendukung (boleh banyak)</label>
                <input type="file" class="form-control" id="images" name="images[]" accept=".png,.jpg,.jpeg,.gif,.webp,.svg" multiple>
                <div class="text-muted text-sm">Nama file harus sama dengan yang dirujuk di XML. Maks <?= e(docs_format_size($maxImage)) ?> per gambar.</div>
            </div>
            <div class="form-group">
                <label for="pdfs">3. File PDF manual (boleh banyak)</label>
                <input type="file" class="form-control" id="pdfs" name="pdfs[]" accept=".pdf" multiple>
                <div class="text-muted text-sm">Maks <?= e(docs_format_size($maxPdf)) ?> per PDF. Bisa diunduh pengguna dari portal dokumentasi.</div>
            </div>
            <div class="form-group">
                <label>Mode impor</label>
                <div class="radio-row">
                    <label class="radio-pill">
                        <input type="radio" name="mode" value="new" checked> Buat dokumen baru
                    </label>
                    <label class="radio-pill">
                        <input type="radio" name="mode" value="replace"> Ganti isi dokumen yang ada
                    </label>
                </div>
                <select class="form-control" name="replace_id" style="margin-top:8px">
                    <option value="0">— pilih dokumen (untuk mode ganti) —</option>
                    <?php foreach ($documents as $d): ?>
                        <option value="<?= (int)$d['id'] ?>"><?= e($d['title']) ?> (<?= e($d['slug']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <h4 style="margin:18px 0 8px">Penimpaan metadata (opsional)</h4>
        <p class="text-muted text-sm" style="margin-top:0">Biarkan kosong agar nilai dari XML yang dipakai.</p>
        <div class="form-grid-2">
            <div class="form-group">
                <label for="title">Judul</label>
                <input type="text" class="form-control" id="title" name="title" placeholder="Ikuti XML">
            </div>
            <div class="form-group">
                <label for="slug">Slug (URL)</label>
                <input type="text" class="form-control" id="slug" name="slug" placeholder="otomatis dari judul">
            </div>
            <div class="form-group">
                <label for="category">Kategori</label>
                <select class="form-control" id="category" name="category">
                    <option value="">Ikuti XML</option>
                    <?php foreach (docs_categories() as $k => $label): ?>
                        <option value="<?= e($k) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="version">Versi</label>
                <input type="text" class="form-control" id="version" name="version" placeholder="mis. v2.4 (2025 Teknis)">
            </div>
            <div class="form-group">
                <label for="owner">Pemilik / Unit</label>
                <input type="text" class="form-control" id="owner" name="owner" placeholder="mis. Tim Transformasi Digital">
            </div>
            <div class="form-group">
                <label for="audience">Pengguna</label>
                <input type="text" class="form-control" id="audience" name="audience" placeholder="mis. Seluruh Pegawai">
            </div>
            <div class="form-group">
                <label for="badge">Label kartu</label>
                <input type="text" class="form-control" id="badge" name="badge" placeholder="mis. Aktif Digunakan">
            </div>
            <div class="form-group">
                <label for="summary">Ringkasan</label>
                <input type="text" class="form-control" id="summary" name="summary" placeholder="Ringkasan singkat">
            </div>
            <div class="form-group">
                <label for="doc_type">Tipe dokumen</label>
                <select class="form-control" id="doc_type" name="doc_type">
                    <option value="">Ikuti XML</option>
                    <option value="panduan">Panduan / Manual Aplikasi</option>
                    <option value="sop">SOP (Standar Operasional Prosedur)</option>
                </select>
                <div class="form-hint">Pilih SOP agar dokumen masuk ke halaman SOP &amp; wajib-baca.</div>
            </div>
        </div>

        <h4 style="margin:18px 0 8px">Metadata SOP (opsional)</h4>
        <p class="text-muted text-sm" style="margin-top:0">
            Hanya dipakai bila tipe dokumen <strong>SOP</strong>. Nilai dapat diubah lagi di
            <a href="<?= e(url('admin/sop.php')) ?>">Kelola SOP</a>.
        </p>
        <div class="form-grid-2">
            <div class="form-group">
                <label for="sop_number">Nomor SOP</label>
                <input type="text" class="form-control" id="sop_number" name="sop_number" placeholder="SOP/IT/001">
            </div>
            <div class="form-group">
                <label for="sop_status_f">Status keberlakuan</label>
                <select class="form-control" id="sop_status_f" name="sop_status">
                    <option value="">Berlaku (default)</option>
                    <?php foreach (docs_sop_statuses() as $k => $row): ?>
                        <option value="<?= e($k) ?>"><?= e($row[0]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="effective_date">Tanggal mulai berlaku</label>
                <input type="date" class="form-control" id="effective_date" name="effective_date">
            </div>
            <div class="form-group">
                <label for="review_date">Jadwal tinjau ulang</label>
                <input type="date" class="form-control" id="review_date" name="review_date">
            </div>
        </div>
        <label class="check-row" style="margin-bottom:16px">
            <input type="checkbox" name="is_mandatory" value="1">
            <span>Wajib dibaca seluruh pengguna (tampil sebagai pengingat di dashboard)</span>
        </label>

        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
            <button type="submit" class="btn btn-primary">⬆ Impor Sekarang</button>
            <a href="<?= e(url('admin/docs.php')) ?>" class="btn btn-ghost">Batal</a>
            <a href="<?= e(url('docs/contoh-xml.php')) ?>" class="btn btn-ghost" target="_blank" rel="noopener">⬇ Contoh XML Panduan</a>
            <a href="<?= e(url('docs/contoh-xml.php')) ?>?type=sop" class="btn btn-ghost" target="_blank" rel="noopener">⬇ Contoh XML SOP</a>
        </div>
    </form>
</div>

<div class="card" id="panduan-xml">
    <h3 class="card-title">Format XML</h3>
    <pre class="code-block">&lt;?xml version="1.0" encoding="UTF-8"?&gt;
&lt;document&gt;
  &lt;meta&gt;
    &lt;slug&gt;manual-project-management&lt;/slug&gt;
    &lt;title&gt;Manual Project Management System&lt;/title&gt;
    &lt;subtitle&gt;Panduan Proyek &amp;amp; Tugas&lt;/subtitle&gt;
    &lt;summary&gt;Ringkasan singkat dokumen.&lt;/summary&gt;
    &lt;version&gt;v2.4 (2025 Teknis)&lt;/version&gt;
    &lt;category&gt;operasional&lt;/category&gt;   &lt;!-- operasional | administrasi | teknis --&gt;
    &lt;badge&gt;Aktif Digunakan&lt;/badge&gt;
    &lt;audience&gt;Seluruh Pegawai&lt;/audience&gt;
    &lt;owner&gt;Tim Transformasi Digital&lt;/owner&gt;
    &lt;cover&gt;cover.png&lt;/cover&gt;

    &lt;!-- Metadata SOP (opsional; isi bila dokumen ini SOP) --&gt;
    &lt;type&gt;sop&lt;/type&gt;
    &lt;sop_number&gt;SOP/IT/012&lt;/sop_number&gt;
    &lt;sop_status&gt;berlaku&lt;/sop_status&gt;      &lt;!-- draf|berlaku|direvisi|dicabut --&gt;
    &lt;effective_date&gt;2026-01-02&lt;/effective_date&gt;
    &lt;review_date&gt;2027-01-02&lt;/review_date&gt;
    &lt;mandatory&gt;1&lt;/mandatory&gt;
  &lt;/meta&gt;
  &lt;sections&gt;
    &lt;section number="1" level="1" title="Pengenalan"&gt;
      &lt;body&gt;&lt;![CDATA[
        &lt;p&gt;Project Management System membantu memantau proyek…&lt;/p&gt;
        &lt;img src="gambar-1.png" alt="Dasbor proyek" /&gt;
      ]]&gt;&lt;/body&gt;
    &lt;/section&gt;
    &lt;section number="1.1" level="2" title="Membuat Proyek Baru"&gt;
      &lt;body&gt;&lt;![CDATA[ &lt;ol&gt;&lt;li&gt;Buka menu Proyek&lt;/li&gt;&lt;li&gt;Klik “Proyek Baru”&lt;/li&gt;&lt;/ol&gt; ]]&gt;&lt;/body&gt;
    &lt;/section&gt;
  &lt;/sections&gt;
  &lt;files&gt;
    &lt;pdf file="manual-lengkap.pdf" caption="Manual Lengkap Semua Modul" /&gt;
  &lt;/files&gt;
&lt;/document&gt;</pre>
    <ul class="text-sm text-muted" style="margin:8px 0 0;padding-left:18px">
        <li><code>level="1"</code> untuk bab, <code>level="2"</code> untuk sub-bab (mempengaruhi tampilan daftar isi).</li>
        <li>Isi <code>&lt;body&gt;</code> berupa HTML sederhana (CDATA). Tag yang diizinkan: p, ul/ol/li, h2–h6, table, img, a, strong, em, pre, code, blockquote, figure.</li>
        <li>Gambar dirujuk dengan nama file (<code>src="gambar-1.png"</code>); sistem otomatis mengarahkan ke folder dokumen.</li>
        <li><code>&lt;cover&gt;</code> opsional — tampil sebagai sampul di halaman baca.</li>
        <li><code>&lt;type&gt;sop&lt;/type&gt;</code> menandai dokumen sebagai SOP sehingga muncul di halaman
            <a href="<?= e(url('admin/sop.php')) ?>">Kelola SOP</a> dan wajib-baca pegawai.</li>
        <li><code>&lt;sop_status&gt;</code>: <code>draf</code>, <code>berlaku</code>, <code>direvisi</code>, atau <code>dicabut</code>.</li>
    </ul>
</div>
<?php endif; ?>

<div class="card">
    <div class="flex-between" style="margin-bottom:12px">
        <h3 class="card-title mb-0">Daftar Dokumen (<?= count($documents) ?>)</h3>
    </div>
    <?php if (!$documents): ?>
        <div class="empty-state">
            <div class="empty-icon">📚</div>
            <p>Belum ada dokumentasi. Mulai dengan mengimpor XML.</p>
            <a href="<?= e(url('admin/sop.php')) ?>" class="btn btn-ghost">🎯 Kelola SOP</a>
        <a href="<?= e(url('admin/docs.php')) ?>?form=1" class="btn btn-primary">＋ Impor Dokumentasi</a>
        </div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Dokumen</th>
                    <th>Kategori</th>
                    <th>Isi</th>
                    <th>Baca</th>
                    <th>Status</th>
                    <th style="width:210px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($documents as $d): ?>
                    <tr>
                        <td>
                            <div style="font-weight:600"><?= e($d['title']) ?></div>
                            <div class="text-muted text-sm"><code><?= e($d['slug']) ?></code>
                                <?= $d['version'] ? ' · ' . e($d['version']) : '' ?>
                            </div>
                        </td>
                        <td class="text-sm">
                            <?= e(docs_category_label($d['category'])) ?>
                            <div style="margin-top:3px">
                                <?php if (docs_is_sop($d)): ?>
                                    <span class="badge badge-medium">🎯 SOP</span>
                                <?php else: ?>
                                    <span class="badge badge-open">📘 Panduan</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="text-sm"><?= (int)$d['sections_count'] ?> bagian<br><?= (int)$d['pdf_count'] ?> PDF</td>
                        <td class="text-sm"><?= (int)$d['views'] ?>×</td>
                        <td>
                            <?php if ((int)$d['is_published']): ?>
                                <span class="badge badge-resolved">Terbit</span>
                            <?php else: ?>
                                <span class="badge badge-closed">Draf</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="<?= e(url('docs/index.php')) ?>?doc=<?= e($d['slug']) ?>" target="_blank" rel="noopener"
                                   class="btn btn-sm btn-ghost" title="Buka">↗</a>
                                <form method="post" style="display:inline"><?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-ghost"><?= (int)$d['is_published'] ? 'Sembunyikan' : 'Terbitkan' ?></button>
                                </form>
                                <form method="post" style="display:inline" onsubmit="return confirm('Hapus dokumen ini beserta berkasnya?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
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

<div class="card">
    <h3 class="card-title">Pengaturan Portal</h3>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="settings">
        <div class="form-group">
            <label for="docs_portal_title">Judul portal</label>
            <input type="text" class="form-control" id="docs_portal_title" name="docs_portal_title"
                   value="<?= e(setting($pdo, 'docs_portal_title', 'Manual Aplikasi & SOP Digital')) ?>">
        </div>
        <div class="form-group">
            <label for="docs_portal_subtitle">Subjudul</label>
            <textarea class="form-control" id="docs_portal_subtitle" name="docs_portal_subtitle" rows="2"><?= e(setting($pdo, 'docs_portal_subtitle', '')) ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
    </form>
</div>

<div class="card">
    <h3 class="card-title">Riwayat Impor</h3>
    <?php if (!$imports): ?>
        <p class="text-muted text-sm" style="margin:0">Belum ada riwayat impor.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Waktu</th><th>Dokumen</th><th>Sumber</th><th>Hasil</th><th>Status</th><th>Oleh</th></tr>
            </thead>
            <tbody>
                <?php foreach ($imports as $im): ?>
                    <tr>
                        <td class="text-sm"><?= e(format_date($im['created_at'], 'd/m/Y H:i')) ?></td>
                        <td class="text-sm"><?= e($im['title'] ?: '(tidak ada)') ?></td>
                        <td class="text-sm"><?= e($im['source_name']) ?><br><span class="text-muted"><?= e($im['mode']) ?></span></td>
                        <td class="text-sm">
                            <?php if ($im['status'] === 'success'): ?>
                                <?= (int)$im['sections_count'] ?> bagian · <?= (int)$im['images_count'] ?> gambar · <?= (int)$im['pdf_count'] ?> PDF
                            <?php else: ?>
                                <span class="text-muted"><?= e(mb_strimwidth((string)$im['message'], 0, 70, '…')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($im['status'] === 'success'): ?>
                                <span class="badge badge-resolved">Berhasil</span>
                            <?php else: ?>
                                <span class="badge badge-critical">Gagal</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-sm"><?= e($im['imported_by_name'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
