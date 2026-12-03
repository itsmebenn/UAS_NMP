<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/admin_service.php';

$admin = requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!verifyCsrf()) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('admin/genres.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'create_genre') {
        $res = adminCreateGenre($db, (string) ($_POST['name'] ?? ''));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'update_genre') {
        $res = adminUpdateGenre($db, (int) ($_POST['genre_id'] ?? 0), (string) ($_POST['name'] ?? ''));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'delete_genre') {
        $res = adminDeleteGenre($db, (int) ($_POST['genre_id'] ?? 0));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    }
    redirect('admin/genres.php');
}

$search = trim((string) ($_GET['search'] ?? ''));
$sortBy = strtolower(trim((string) ($_GET['sort_by'] ?? 'name')));
$direction = strtolower(trim((string) ($_GET['direction'] ?? 'asc')));
$genres = $db ? adminListGenresWithCounts($db, $search, $sortBy, $direction) : array();

renderHeader('Kelola Genre', 'admin_genres', true);
?>

<div class="page-header">
    <div>
        <h1>Kelola Genre (<?= count($genres) ?>)</h1>
        <p>Tambah, ubah nama, atau hapus kategori genre yang terhubung ke media katalog.</p>
    </div>
</div>

<div class="admin-split">
    <section>
        <form method="get" action="<?= e(appUrl('admin/genres.php')) ?>" class="panel-soft mb-2">
            <div class="form-row-3">
                <div class="form-group">
                    <label class="form-label" for="gSearch">Cari Genre</label>
                    <input class="input" type="search" id="gSearch" name="search" value="<?= e($search) ?>" placeholder="Nama genre">
                </div>
                <div class="form-group">
                    <label class="form-label" for="gSort">Urutkan</label>
                    <select class="select" id="gSort" name="sort_by">
                        <option value="name" <?= $sortBy === 'name' ? 'selected' : '' ?>>Nama</option>
                        <option value="id" <?= $sortBy === 'id' ? 'selected' : '' ?>>ID</option>
                        <option value="media_count" <?= $sortBy === 'media_count' ? 'selected' : '' ?>>Jumlah Media</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="gDir">Arah</label>
                    <div class="btn-row">
                        <select class="select" id="gDir" name="direction" style="flex:1;">
                            <option value="asc" <?= $direction === 'asc' ? 'selected' : '' ?>>Menaik</option>
                            <option value="desc" <?= $direction === 'desc' ? 'selected' : '' ?>>Menurun</option>
                        </select>
                        <button type="submit" class="btn btn-primary">Filter</button>
                    </div>
                </div>
            </div>
        </form>

        <?php if (count($genres) > 0): ?>
            <div class="table-wrap">
                <table class="data-table" style="min-width:480px;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Genre</th>
                            <th>Media Terkait</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($genres as $g): ?>
                            <tr>
                                <td>#<?= (int) $g['id'] ?></td>
                                <td class="fw-600"><?= e($g['name']) ?></td>
                                <td>
                                    <a href="<?= e(appUrl('browse.php?genre_id[]=' . $g['id'])) ?>">
                                        <?= (int) $g['media_count'] ?> media
                                    </a>
                                </td>
                                <td>
                                    <div class="btn-row" style="gap:0.35rem;">
                                        <button type="button" class="btn btn-outline btn-sm"
                                                data-open-modal="modalEditGenre"
                                                data-fill-genre-id="<?= (int) $g['id'] ?>"
                                                data-fill-name="<?= e($g['name']) ?>">Ubah</button>
                                        <form method="post" action="<?= e(appUrl('admin/genres.php')) ?>" data-confirm="Hapus genre &quot;<?= e($g['name']) ?>&quot;? Tautan genre pada media akan ikut dilepas.">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete_genre">
                                            <input type="hidden" name="genre_id" value="<?= (int) $g['id'] ?>">
                                            <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h3>Belum ada genre</h3>
                <p>Tambahkan genre baru melalui formulir di sebelah kanan.</p>
            </div>
        <?php endif; ?>
    </section>

    <aside class="panel">
        <h2 class="mb-2">Tambah Genre Baru</h2>
        <form method="post" action="<?= e(appUrl('admin/genres.php')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create_genre">
            <div class="form-group">
                <label class="form-label" for="newGenreName">Nama Genre</label>
                <input class="input" type="text" id="newGenreName" name="name" maxlength="50" required placeholder="Misal: Psychological Thriller">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Simpan Genre</button>
        </form>
    </aside>
</div>

<div class="modal-overlay" id="modalEditGenre" hidden>
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalEditGenreTitle">
        <div class="modal-head">
            <h3 id="modalEditGenreTitle">Ubah Nama Genre</h3>
            <button type="button" class="btn btn-ghost btn-sm" data-close-modal>Tutup</button>
        </div>
        <form method="post" action="<?= e(appUrl('admin/genres.php')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="update_genre">
            <input type="hidden" name="genre_id" data-modal-field="genre-id" value="">
            <div class="form-group">
                <label class="form-label" for="egName">Nama Genre Baru</label>
                <input class="input" type="text" id="egName" name="name" maxlength="50" data-modal-field="name" required>
            </div>
            <div class="btn-row mt-2">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
            </div>
        </form>
    </div>
</div>

<?php
renderFooter();
$koneksi->close();
