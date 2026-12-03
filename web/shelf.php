<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/user_service.php';

$user = requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!verifyCsrf()) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('shelf.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'toggle_visibility') {
        $st = (string) ($_POST['status'] ?? '');
        $nextVal = ((string) ($_POST['next_public'] ?? '0') === '1');
        $w = ($st === 'wishlist') ? $nextVal : null;
        $p = ($st === 'in_progress') ? $nextVal : null;
        $c = ($st === 'finished') ? $nextVal : null;
        $res = updateShelfVisibility($db, $user['id'], $w, $p, $c);
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'update_shelf_status') {
        $res = setShelfStatus($db, $user['id'], (int) ($_POST['media_id'] ?? 0), (string) ($_POST['status'] ?? ''));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'remove_shelf') {
        $res = removeShelfItem($db, $user['id'], (int) ($_POST['media_id'] ?? 0));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'create_collection') {
        $res = createCollection($db, $user['id'], (string) ($_POST['name'] ?? ''), (string) ($_POST['description'] ?? ''), (string) ($_POST['visibility'] ?? 'private'));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    }

    redirect('shelf.php' . (!empty($_POST['return_tab']) ? '?tab=' . urlencode((string) $_POST['return_tab']) : ''));
}

$tab = strtolower(trim((string) ($_GET['tab'] ?? 'shelf')));
$search = trim((string) ($_GET['search'] ?? ''));
$typeFilter = strtolower(trim((string) ($_GET['type'] ?? '')));
$sortBy = strtolower(trim((string) ($_GET['sort_by'] ?? 'added_at')));

$shelfGroups = $db ? getUserShelf($db, $koneksi, $user['id'], $user['id'], $search, $typeFilter, $sortBy) : array();
$collections = $db ? getUserCollections($db, $koneksi, $user['id'], $user['id'], 'updated_at') : array();

renderHeader('Rak & Koleksi Saya', 'shelf', false);
?>

<div class="page-header">
    <div>
        <h1>Rak &amp; Koleksi Pribadi</h1>
        <p>Atur daftar tontonan, bacaan, game, visibilitas rak, serta koleksi kustom Anda.</p>
    </div>
    <div class="btn-row">
        <a class="btn btn-outline btn-sm" href="<?= e(appUrl('browse.php')) ?>">Cari Media Baru</a>
        <button type="button" class="btn btn-primary btn-sm" data-open-modal="modalCreateCollection">+ Buat Koleksi Baru</button>
    </div>
</div>

<div class="tabs-bar" role="tablist">
    <a class="tab-link <?= $tab !== 'collections' ? 'is-active' : '' ?>" href="<?= e(appUrl('shelf.php?tab=shelf')) ?>">Rak Media</a>
    <a class="tab-link <?= $tab === 'collections' ? 'is-active' : '' ?>" href="<?= e(appUrl('shelf.php?tab=collections')) ?>">Koleksi Saya (<?= count($collections) ?>)</a>
</div>

<?php if ($tab === 'collections'): ?>
    <?php if (count($collections) > 0): ?>
        <div class="editorial-grid">
            <?php foreach ($collections as $col):
                $img = $col['resolved_banner_url'] ?: $col['resolved_poster_url'];
            ?>
                <article class="editorial-card">
                    <a class="editorial-banner" href="<?= e(appUrl('collection.php?id=' . $col['id'])) ?>">
                        <?php if ($img): ?>
                            <img src="<?= e($img) ?>" alt="Sampul <?= e($col['name']) ?>" loading="lazy">
                        <?php else: ?>
                            <div class="poster-fallback"><?= e($col['name']) ?></div>
                        <?php endif; ?>
                    </a>
                    <div class="editorial-body">
                        <div class="media-card-meta">
                            <span class="badge badge-<?= e($col['visibility']) ?>"><?= e($col['visibility']) ?></span>
                            <span><?= (int) $col['item_count'] ?> item</span>
                        </div>
                        <a class="media-card-title" href="<?= e(appUrl('collection.php?id=' . $col['id'])) ?>"><?= e($col['name']) ?></a>
                        <?php if (!empty($col['description'])): ?>
                            <p class="text-sm text-muted"><?= e(mb_strimwidth($col['description'], 0, 100, '...')) ?></p>
                        <?php endif; ?>
                        <div class="text-xs text-muted mt-1">Diperbarui <?= e(formatRelativeTime($col['updated_at'])) ?></div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h3>Belum ada koleksi kustom</h3>
            <p>Buat koleksi untuk mengelompokkan media lintas kategori sesuai tema pilihan Anda.</p>
            <button type="button" class="btn btn-primary btn-sm" data-open-modal="modalCreateCollection">Buat Koleksi Pertama</button>
        </div>
    <?php endif; ?>
<?php else: ?>
    <form method="get" action="<?= e(appUrl('shelf.php')) ?>" class="panel-soft mb-3">
        <input type="hidden" name="tab" value="shelf">
        <div class="form-row-3">
            <div class="form-group">
                <label class="form-label" for="sSearch">Cari di Rak Saya</label>
                <input class="input" type="search" id="sSearch" name="search" value="<?= e($search) ?>" placeholder="Judul atau kreator">
            </div>
            <div class="form-group">
                <label class="form-label" for="sType">Kategori</label>
                <select class="select" id="sType" name="type">
                    <option value="">Semua Kategori</option>
                    <?php foreach (array('movie' => 'Film', 'book' => 'Buku', 'music' => 'Musik', 'game' => 'Game') as $tk => $tl): ?>
                        <option value="<?= e($tk) ?>" <?= $typeFilter === $tk ? 'selected' : '' ?>><?= e($tl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="sSort">Urutkan</label>
                <div class="btn-row">
                    <select class="select" id="sSort" name="sort_by" style="flex:1;">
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

    <?php foreach ($shelfGroups as $stKey => $group):
        $isPub = ($group['visibility'] === 'public');
    ?>
        <section class="section-block" style="margin-top:1.75rem;">
            <div class="section-head">
                <div class="btn-row">
                    <h2><?= e($group['label']) ?> (<?= (int) $group['item_count'] ?>)</h2>
                    <span class="badge badge-<?= $isPub ? 'public' : 'private' ?>">
                        <?= $isPub ? 'Publik' : 'Privat' ?>
                    </span>
                </div>
                <form method="post" action="<?= e(appUrl('shelf.php')) ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="toggle_visibility">
                    <input type="hidden" name="status" value="<?= e($stKey) ?>">
                    <input type="hidden" name="next_public" value="<?= $isPub ? '0' : '1' ?>">
                    <input type="hidden" name="return_tab" value="shelf">
                    <button type="submit" class="btn btn-outline btn-sm">
                        <?= $isPub ? 'Ubah ke Privat' : 'Ubah ke Publik' ?>
                    </button>
                </form>
            </div>

            <?php if (count($group['items']) > 0): ?>
                <div class="media-grid">
                    <?php foreach ($group['items'] as $item): ?>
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
                                <form method="post" action="<?= e(appUrl('shelf.php')) ?>" class="mt-1">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="update_shelf_status">
                                    <input type="hidden" name="media_id" value="<?= (int) $item['id'] ?>">
                                    <input type="hidden" name="return_tab" value="shelf">
                                    <label class="sr-only" for="st_<?= $stKey ?>_<?= (int) $item['id'] ?>">Ubah status rak</label>
                                    <select class="select" id="st_<?= $stKey ?>_<?= (int) $item['id'] ?>" name="status" onchange="this.form.submit()" style="min-height:38px; font-size:0.82rem;">
                                        <option value="wishlist" <?= $stKey === 'wishlist' ? 'selected' : '' ?>>Wishlist</option>
                                        <option value="in_progress" <?= $stKey === 'in_progress' ? 'selected' : '' ?>>Sedang Dinikmati</option>
                                        <option value="finished" <?= $stKey === 'finished' ? 'selected' : '' ?>>Selesai</option>
                                    </select>
                                </form>
                                <form method="post" action="<?= e(appUrl('shelf.php')) ?>" data-confirm="Hapus <?= e($item['title']) ?> dari rak?">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="remove_shelf">
                                    <input type="hidden" name="media_id" value="<?= (int) $item['id'] ?>">
                                    <input type="hidden" name="return_tab" value="shelf">
                                    <button type="submit" class="btn btn-ghost btn-sm btn-block" style="color:var(--error);">Hapus</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h3>Belum ada media di <?= e($group['label']) ?></h3>
                    <p>Buka halaman katalog untuk menambahkan media ke rak ini.</p>
                    <a class="btn btn-tonal btn-sm" href="<?= e(appUrl('browse.php')) ?>">Jelajahi Katalog</a>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
<?php endif; ?>

<div class="modal-overlay" id="modalCreateCollection" hidden>
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalCreateColTitle">
        <div class="modal-head">
            <h3 id="modalCreateColTitle">Buat Koleksi Baru</h3>
            <button type="button" class="btn btn-ghost btn-sm" data-close-modal>Tutup</button>
        </div>
        <form method="post" action="<?= e(appUrl('shelf.php')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create_collection">
            <input type="hidden" name="return_tab" value="collections">
            <div class="form-group">
                <label class="form-label" for="colName">Nama Koleksi</label>
                <input class="input" type="text" id="colName" name="name" maxlength="100" required placeholder="Misal: RPG Cerita Terbaik">
            </div>
            <div class="form-group">
                <label class="form-label" for="colDesc">Deskripsi (Opsional)</label>
                <textarea class="textarea" id="colDesc" name="description" rows="3" placeholder="Tema atau catatan singkat koleksi"></textarea>
            </div>
            <div class="form-group">
                <label class="form-label" for="colVis">Visibilitas</label>
                <select class="select" id="colVis" name="visibility">
                    <option value="private">Privat (Hanya saya)</option>
                    <option value="public">Publik (Dapat dilihat orang lain)</option>
                </select>
            </div>
            <div class="btn-row mt-2">
                <button type="submit" class="btn btn-primary">Simpan Koleksi</button>
                <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
            </div>
        </form>
    </div>
</div>

<?php
renderFooter();
$koneksi->close();
