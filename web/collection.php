<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/user_service.php';

$user = requireLogin();
$colId = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;

if ($colId <= 0) {
    redirect('shelf.php?tab=collections');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!verifyCsrf()) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('collection.php?id=' . $colId);
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'update_collection') {
        $res = updateCollection($db, $colId, (string) ($_POST['name'] ?? ''), (string) ($_POST['description'] ?? ''), (string) ($_POST['visibility'] ?? 'private'), null);
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'delete_collection') {
        $res = deleteCollection($db, $colId, null);
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
        if ($res['ok']) {
            redirect('shelf.php?tab=collections');
        }
    } elseif ($action === 'add_item') {
        $res = addMediaToCollection($db, $colId, (int) ($_POST['media_id'] ?? 0));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'remove_item') {
        $res = removeMediaFromCollection($db, $colId, (int) ($_POST['media_id'] ?? 0));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    }

    redirect('collection.php?id=' . $colId);
}

$search = trim((string) ($_GET['search'] ?? ''));
$typeFilter = strtolower(trim((string) ($_GET['type'] ?? '')));
$sortBy = strtolower(trim((string) ($_GET['sort_by'] ?? 'added_at')));

$collection = $db ? getCollectionDetail($db, $koneksi, $colId, $user['id'], true, $search, $typeFilter, $sortBy) : null;
$mediaOptions = array();
if ($db && $collection) {
    $mRes = $db->query("SELECT id, title, type, release_year FROM media_items ORDER BY title ASC LIMIT 300");
    while ($mRes && ($r = $mRes->fetch_assoc())) {
        $mediaOptions[] = $r;
    }
}

renderHeader($collection ? $collection['name'] : 'Koleksi Tidak Ditemukan', 'shelf', false);
?>

<?php if ($collection === null): ?>
    <div class="empty-state">
        <h3>Koleksi tidak ditemukan</h3>
        <p>Koleksi mungkin telah dihapus.</p>
        <a class="btn btn-primary btn-sm" href="<?= e(appUrl('shelf.php?tab=collections')) ?>">Kembali ke Koleksi</a>
    </div>
<?php else: ?>
    <div class="page-header">
        <div>
            <div class="btn-row mb-1">
                <a class="btn btn-ghost btn-sm" href="<?= e(appUrl('shelf.php?tab=collections')) ?>">&lt; Koleksi Saya</a>
                <span class="badge badge-<?= e($collection['visibility']) ?>"><?= e($collection['visibility']) ?></span>
                <span class="text-sm text-muted"><?= (int) $collection['item_count'] ?> item</span>
            </div>
            <h1><?= e($collection['name']) ?></h1>
            <?php if (!empty($collection['description'])): ?>
                <p><?= e($collection['description']) ?></p>
            <?php endif; ?>
            <p class="text-xs text-muted mt-1">
                Pemilik: <a href="<?= e(appUrl('profile.php?id=' . $collection['user_id'])) ?>">@<?= e($collection['owner_username']) ?></a>
                &middot; Diperbarui <?= e(formatRelativeTime($collection['updated_at'])) ?>
            </p>
        </div>

        <div class="btn-row">
            <button type="button" class="btn btn-primary btn-sm" data-open-modal="modalAddMedia">+ Tambah Media</button>
            <button type="button" class="btn btn-outline btn-sm" data-open-modal="modalEditCollection">Ubah Koleksi</button>
            <form method="post" action="<?= e(appUrl('collection.php?id=' . $collection['id'])) ?>" data-confirm="Hapus koleksi ini secara permanen?">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete_collection">
                <button type="submit" class="btn btn-danger-outline btn-sm">Hapus Koleksi</button>
            </form>
        </div>
    </div>

    <form method="get" action="<?= e(appUrl('collection.php')) ?>" class="panel-soft mb-3">
        <input type="hidden" name="id" value="<?= (int) $collection['id'] ?>">
        <div class="form-row-3">
            <div class="form-group">
                <label class="form-label" for="colSearch">Cari Media di Koleksi</label>
                <input class="input" type="search" id="colSearch" name="search" value="<?= e($search) ?>" placeholder="Judul atau kreator">
            </div>
            <div class="form-group">
                <label class="form-label" for="colType">Filter Kategori</label>
                <select class="select" id="colType" name="type">
                    <option value="">Semua Kategori</option>
                    <?php foreach (array('movie' => 'Film', 'book' => 'Buku', 'music' => 'Musik', 'game' => 'Game') as $tk => $tl): ?>
                        <option value="<?= e($tk) ?>" <?= $typeFilter === $tk ? 'selected' : '' ?>><?= e($tl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="colSort">Urutkan</label>
                <div class="btn-row">
                    <select class="select" id="colSort" name="sort_by" style="flex:1;">
                        <option value="added_at" <?= $sortBy === 'added_at' ? 'selected' : '' ?>>Terakhir Ditambahkan</option>
                        <option value="title" <?= $sortBy === 'title' ? 'selected' : '' ?>>Judul (A-Z)</option>
                        <option value="year" <?= $sortBy === 'year' ? 'selected' : '' ?>>Tahun Rilis</option>
                        <option value="avg_rating" <?= $sortBy === 'avg_rating' ? 'selected' : '' ?>>Rating Tertinggi</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Filter</button>
                </div>
            </div>
        </div>
    </form>

    <?php if (count($collection['items']) > 0): ?>
        <div class="media-grid">
            <?php foreach ($collection['items'] as $item): ?>
                <article class="media-card">
                    <a class="media-poster-link" href="<?= e(appUrl('media.php?id=' . $item['id'])) ?>">
                        <?php if (!empty($item['resolved_poster_url'])): ?>
                            <img src="<?= e($item['resolved_poster_url']) ?>" alt="Poster <?= e($item['title']) ?>" loading="lazy">
                        <?php else: ?>
                            <div class="poster-fallback"><?= e($item['title']) ?></div>
                        <?php endif; ?>
                    </a>
                    <div class="media-card-body">
                        <div class="media-card-meta">
                            <span class="badge badge-<?= e($item['type']) ?>"><?= e(mediaTypeLabel($item['type'])) ?></span>
                            <span><?= (int) $item['release_year'] ?></span>
                        </div>
                        <a class="media-card-title" href="<?= e(appUrl('media.php?id=' . $item['id'])) ?>"><?= e($item['title']) ?></a>
                        <form method="post" action="<?= e(appUrl('collection.php?id=' . $collection['id'])) ?>" class="mt-1" data-confirm="Keluarkan media ini dari koleksi?">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="remove_item">
                            <input type="hidden" name="media_id" value="<?= (int) $item['id'] ?>">
                            <button type="submit" class="btn btn-danger-outline btn-sm btn-block">Keluarkan</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h3>Koleksi ini masih kosong</h3>
            <p>Tambahkan media lewat tombol "+ Tambah Media" di atas atau dari halaman detail media mana pun.</p>
            <button type="button" class="btn btn-primary btn-sm" data-open-modal="modalAddMedia">Tambah Media ke Koleksi</button>
        </div>
    <?php endif; ?>

    <div class="modal-overlay" id="modalAddMedia" hidden>
        <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalAddMediaTitle">
            <div class="modal-head">
                <h3 id="modalAddMediaTitle">Tambah Media ke Koleksi</h3>
                <button type="button" class="btn btn-ghost btn-sm" data-close-modal>Tutup</button>
            </div>
            <form method="post" action="<?= e(appUrl('collection.php?id=' . $collection['id'])) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add_item">
                <div class="form-group">
                    <label class="form-label" for="addMediaId">Pilih Media</label>
                    <select class="select" id="addMediaId" name="media_id" required>
                        <option value="">Pilih judul media</option>
                        <?php foreach ($mediaOptions as $mo): ?>
                            <option value="<?= (int) $mo['id'] ?>"><?= e($mo['title']) ?> (<?= e(mediaTypeLabel($mo['type'])) ?>, <?= (int) $mo['release_year'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="btn-row mt-2">
                    <button type="submit" class="btn btn-primary">Tambahkan</button>
                    <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="modalEditCollection" hidden>
        <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalEditColTitle">
            <div class="modal-head">
                <h3 id="modalEditColTitle">Ubah Detail Koleksi</h3>
                <button type="button" class="btn btn-ghost btn-sm" data-close-modal>Tutup</button>
            </div>
            <form method="post" action="<?= e(appUrl('collection.php?id=' . $collection['id'])) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update_collection">
                <div class="form-group">
                    <label class="form-label" for="eColName">Nama Koleksi</label>
                    <input class="input" type="text" id="eColName" name="name" value="<?= e($collection['name']) ?>" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="eColDesc">Deskripsi</label>
                    <textarea class="textarea" id="eColDesc" name="description" rows="3"><?= e($collection['description'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label" for="eColVis">Visibilitas</label>
                    <select class="select" id="eColVis" name="visibility">
                        <option value="private" <?= $collection['visibility'] === 'private' ? 'selected' : '' ?>>Privat</option>
                        <option value="public" <?= $collection['visibility'] === 'public' ? 'selected' : '' ?>>Publik</option>
                    </select>
                </div>
                <div class="btn-row mt-2">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php
renderFooter();
$koneksi->close();
