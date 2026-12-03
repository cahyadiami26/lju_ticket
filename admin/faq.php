<?php
/**
 * CMS-lite: FAQ / Knowledge Base Management (Batch 10).
 * Tim IT dapat menambah, mengubah, mempublikasi, dan menghapus artikel.
 * Kategori memakai tabel faq_categories (hierarkis: induk → sub per aplikasi).
 */
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/faq.php';
require_it($pdo);

$pageTitle = 'Kelola FAQ';

$user = current_user();
$editId = (int)($_GET['edit'] ?? 0);
// Kategori FAQ (opsional bila migrasi Batch 10 belum dijalankan → fitur lama tetap jalan)
$faqCats = function_exists('faq_categories_all') ? faq_categories_all($pdo, false) : ['byId' => [], 'roots' => []];
$msg = '';
$err = '';

// --- Simpan (tambah / ubah) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['save', 'delete'], true)) {
    if (!csrf_check()) {
        $err = 'Token keamanan tidak valid.';
    } elseif ($_POST['action'] === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->prepare('DELETE FROM faq_articles WHERE id = ?')->execute([$id]);
            $msg = 'Artikel berhasil dihapus.';
        } catch (Throwable $e) {
            error_log('[FAQ DELETE] ' . $e->getMessage());
            $err = 'Gagal menghapus artikel.';
        }
        $editId = 0;
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $data = [
            'faq_category_id' => (int)($_POST['faq_category_id'] ?? 0) ?: null,
            'question'     => trim($_POST['question'] ?? ''),
            'title'        => trim($_POST['title'] ?? ''),
            'content'      => trim($_POST['content'] ?? ''),
            'keywords'     => trim($_POST['keywords'] ?? ''),
            'sort_order'   => (int)($_POST['sort_order'] ?? 0),
            'is_published' => !empty($_POST['is_published']) ? 1 : 0,
        ];
        if ($data['question'] === '') $data['question'] = $data['title'];
        if (mb_strlen($data['title']) < 5) $err = 'Judul minimal 5 karakter.';
        elseif (mb_strlen($data['content']) < 20) $err = 'Isi artikel minimal 20 karakter.';
        elseif ($data['faq_category_id'] === null && !empty($faqCats['roots'])) $err = 'Kategori FAQ wajib dipilih agar artikel tampil pada halaman FAQ.';
        else {
            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare(
                        'UPDATE faq_articles SET faq_category_id = ?, question = ?, title = ?, content = ?, keywords = ?, sort_order = ?, is_published = ? WHERE id = ?'
                    );
                    $stmt->execute([$data['faq_category_id'], $data['question'], $data['title'], $data['content'],
                                    $data['keywords'], $data['sort_order'], $data['is_published'], $id]);
                    $msg = 'Artikel berhasil diperbarui.';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO faq_articles (faq_category_id, question, title, content, keywords, sort_order, is_published) VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([$data['faq_category_id'], $data['question'], $data['title'], $data['content'],
                                    $data['keywords'], $data['sort_order'], $data['is_published']]);
                    $editId = (int)$pdo->lastInsertId();
                    $msg = 'Artikel baru berhasil ditambahkan.';
                }
            } catch (Throwable $e) {
                error_log('[FAQ SAVE] ' . $e->getMessage());
                $err = 'Gagal menyimpan artikel.';
            }
        }
    }
}

$articles = [];
$editing = null;
try {
    $articles = $pdo->query(
        'SELECT f.*, fc.name AS faq_category_name, fc.icon AS faq_category_icon,
                p.name AS parent_name
         FROM faq_articles f
         LEFT JOIN faq_categories fc ON fc.id = f.faq_category_id
         LEFT JOIN faq_categories p ON p.id = fc.parent_id
         ORDER BY COALESCE(fc.sort_order, 999), f.sort_order, f.updated_at DESC'
    )->fetchAll();
    if ($editId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM faq_articles WHERE id = ? LIMIT 1');
        $stmt->execute([$editId]);
        $editing = $stmt->fetch() ?: null;
    }
} catch (Throwable $e) {
    error_log('[FAQ ADMIN] ' . $e->getMessage());
}
$form = $editing ?: [
    'id' => 0, 'faq_category_id' => (int)($_GET['kategori'] ?? 0), 'question' => '',
    'title' => '', 'content' => '', 'keywords' => '', 'sort_order' => 0, 'is_published' => 1,
];

// Header dirender setelah semua POST selesai (agar redirect berjalan)
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

<div class="card">
    <h3 class="card-title"><?= $editing ? 'Ubah Artikel' : 'Tambah Artikel Baru' ?></h3>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">

        <div class="form-group">
            <label for="faq_category_id">Kategori FAQ *</label>
            <select id="faq_category_id" name="faq_category_id" class="form-control"<?= $faqCats['roots'] ? ' required' : '' ?>>
                <option value="0">— Pilih kategori —</option>
                <?php foreach ($faqCats['roots'] as $rootId): ?>
                    <?php $root = $faqCats['byId'][$rootId]; ?>
                    <optgroup label="<?= e($root['icon'] ? $root['icon'] . ' ' : '') . e($root['name']) ?>">
                        <option value="<?= (int)$root['id'] ?>"<?= (int)$form['faq_category_id'] === (int)$root['id'] ? ' selected' : '' ?>>
                            <?= e($root['name']) ?> (umum)
                        </option>
                        <?php foreach ($root['children'] as $childId): ?>
                            <?php $child = $faqCats['byId'][$childId]; ?>
                            <option value="<?= (int)$child['id'] ?>"<?= (int)$form['faq_category_id'] === (int)$child['id'] ? ' selected' : '' ?>>
                                — <?= e($child['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
            <div class="form-hint">
                Kategori per aplikasi berada di bawah <em>Aplikasi Perusahaan</em>.
                <?php if (!$faqCats['roots']): ?>
                    <strong>Belum ada kategori</strong> — jalankan <code>database/migration_batch10.sql</code>.
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="question">Pertanyaan (tampil sebagai judul di halaman FAQ)</label>
            <input type="text" id="question" name="question" class="form-control" maxlength="500" value="<?= e($form['question']) ?>" placeholder="Bagaimana cara login ke Portal LJU?">
        </div>

        <div class="form-group">
            <label for="title">Judul Internal *</label>
            <input type="text" id="title" name="title" class="form-control" required maxlength="255" value="<?= e($form['title']) ?>">
            <div class="form-hint">Dipakai pada daftar admin &amp; pencarian. Bila pertanyaan dikosongkan, judul ini yang ditampilkan.</div>
        </div>

        <div class="form-group">
            <label for="content">Jawaban / Isi Panduan *</label>
            <textarea id="content" name="content" class="form-control" style="min-height:200px" required placeholder="Tulis langkah-langkah penyelesaian..."><?= e($form['content']) ?></textarea>
            <div class="form-hint">Gunakan **teks** untuk menebalkan, dan tulis URL lengkap agar otomatis menjadi tautan.</div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="keywords">Kata Kunci</label>
                <input type="text" id="keywords" name="keywords" class="form-control" maxlength="255" value="<?= e($form['keywords']) ?>" placeholder="wifi, internet, password">
            </div>
            <div class="form-group">
                <label for="sort_order">Urutan</label>
                <input type="number" id="sort_order" name="sort_order" class="form-control" value="<?= (int)$form['sort_order'] ?>" min="0">
            </div>
        </div>

        <label style="display:flex;gap:8px;align-items:center;margin-bottom:14px">
            <input type="checkbox" name="is_published" value="1"<?= !empty($form['is_published']) ? ' checked' : '' ?>> Publikasikan ke karyawan
        </label>

        <div class="quick-actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Simpan Perubahan' : 'Tambah Artikel' ?></button>
            <?php if ($editing): ?><a href="<?= e(url('admin/faq.php')) ?>" class="btn btn-ghost">Batal</a><?php endif; ?>
        </div>
    </form>
</div>

<?php if (!empty($faqCats['roots'])): ?>
<div class="card">
    <h3 class="card-title">Struktur Kategori FAQ</h3>
    <p class="text-muted text-sm" style="margin-top:-6px">
        Setiap aplikasi memiliki sub-kategori di bawah <strong>Aplikasi Perusahaan</strong>.
        Klik jumlah pertanyaan untuk memfilter daftar artikel.
    </p>
    <div class="admin-cat-tree">
        <?php foreach ($faqCats['roots'] as $rootId): ?>
            <?php $root = $faqCats['byId'][$rootId]; ?>
            <div class="admin-cat-root">
                <a class="admin-cat-root-name" href="<?= e(url('faq.php')) ?>?kategori=<?= e($root['slug']) ?>" target="_blank" rel="noopener">
                    <span class="faq-group-icon"><?= e($root['icon'] ?: faq_default_icon()) ?></span>
                    <?= e($root['name']) ?>
                </a>
                <?php if ($root['children']): ?>
                    <div class="admin-cat-children">
                        <?php foreach ($root['children'] as $childId): ?>
                            <?php $child = $faqCats['byId'][$childId]; ?>
                            <a class="admin-cat-child" href="<?= e(url('faq.php')) ?>?kategori=<?= e($child['slug']) ?>" target="_blank" rel="noopener">
                                <?= e($child['name']) ?>
                                <?php if (!empty($child['app_url'])): ?>
                                    <span class="admin-cat-url"><?= e($child['app_url']) ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <h3 class="card-title">Daftar Artikel (<?= count($articles) ?>)</h3>
    <?php if (empty($articles)): ?>
        <p class="text-muted">Belum ada artikel.</p>
    <?php else: ?>
        <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Pertanyaan</th><th>Kategori</th><th>Status</th><th>Dilihat</th><th>Diperbarui</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($articles as $a): ?>
                <tr>
                    <td>
                        <a href="<?= e(url('faq.php')) ?>?id=<?= (int)$a['id'] ?>" target="_blank" rel="noopener">
                            <?= e($a['question'] ?: $a['title']) ?>
                        </a>
                        <?php if (!empty($a['keywords'])): ?>
                            <div class="text-muted text-sm"><?= e($a['keywords']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($a['faq_category_name'])): ?>
                            <?= !empty($a['parent_name']) ? '<span class="text-muted text-sm">' . e($a['parent_name']) . ' › </span>' : '' ?>
                            <?= e($a['faq_category_name']) ?>
                        <?php else: ?>
                            <span class="badge badge-waiting">Belum berkategori</span>
                        <?php endif; ?>
                    </td>
                    <td><?= !empty($a['is_published']) ? '<span class="badge badge-resolved">Published</span>' : '<span class="badge badge-closed">Draft</span>' ?></td>
                    <td class="text-muted"><?= (int)$a['views'] ?></td>
                    <td class="text-muted"><?= e(time_ago($a['updated_at'])) ?></td>
                    <td style="white-space:nowrap">
                        <a href="<?= e(url('admin/faq.php')) ?>?edit=<?= (int)$a['id'] ?>" class="btn btn-sm btn-ghost">Ubah</a>
                        <form method="post" style="display:inline" onsubmit="return confirm('Hapus artikel ini?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-ghost">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
