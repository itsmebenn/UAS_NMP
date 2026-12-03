<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/admin_service.php';

$admin = requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!verifyCsrf()) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('admin/curated.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'save_list') {
        $lid = isset($_POST['list_id']) && (int) $_POST['list_id'] > 0 ? (int) $_POST['list_id'] : null;
        $res = adminSaveCuratedList(
            $db,
            $lid,
            (string) ($_POST['title'] ?? ''),
            (string) ($_POST['description'] ?? ''),
            (string) ($_POST['media_type'] ?? 'all'),
            (int) ($_POST['sort_order'] ?? 0)
        );
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
        redirect('admin/curated.php' . (!empty($res['id']) ? '?manage=' . $res['id'] : ''));
    } elseif ($action === 'delete_list') {
        $res = adminDeleteCuratedList($db, (int) ($_POST['list_id'] ?? 0));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
        redirect('admin/curated.php');
    } elseif ($action === 'add_item') {
        $lid = (int) ($_POST['list_id'] ?? 0);
        $res = adminAddCuratedItem($db, $lid, (int) ($_POST['media_id'] ?? 0));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
        redirect('admin/curated.php?manage=' . $lid);
    } elseif ($action === 'remove_item') {
        $lid = (int) ($_POST['list_id'] ?? 0);
        $res = adminRemoveCuratedItem($db, $lid, (int) ($_POST['media_id'] ?? 0));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
        redirect('admin/curated.php?manage=' . $lid);
    }
}

$manageId = isset($_GET['manage']) ? (int) $_GET['manage'] : 0;
$lists = $db ? getCuratedLists($db, $koneksi, null, null) : array();
$managedList = ($db && $manageId > 0) ? getCuratedListDetail($db, $koneksi, $manageId) : null;

$mediaOptions = array();
if ($db && $managedList) {
    $mRes = $db->query("SELECT id, title, type, release_year FROM media_items ORDER BY title ASC LIMIT 400");
    while ($mRes && ($r = $mRes->fetch_assoc())) {
        $mediaOptions[] = $r;
    }
}

renderHeader('Kelola Daftar Kurasi', 'admin_curated', true);
?>

<div class="page-header">
    <div>
        <h1>Kelola Daftar Kurasi (<?= count($lists) ?>)</h1>
        <p>Atur daftar kurasi editorial untuk layar Beranda &amp; Jelajahi beserta media di dalamnya.</p>
    </div>
    <button type="button" class="btn btn-primary btn-sm" data-open-modal="modalCreateList">+ Buat Daftar Kurasi</button>
</div>

<div class="admin-split">
    <section>
        <?php if (count($lists) > 0): ?>
            <div class="table-wrap">
                <table class="data-table" style="min-width:540px;">
                    <thead>
                        <tr>
                            <th>Urutan</th>
                            <th>Judul Daftar</th>
                            <th>Tipe</th>
                            <th>Item</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lists as $cl): ?>
                            <tr>
                                <td><?= (int) $cl['sort_order'] ?></td>
                                <td>
                                    <a class="fw-600" href="<?= e(appUrl('admin/curated.php?manage=' . $cl['id'])) ?>"><?= e($cl['title']) ?></a>
                                    <?php if (!empty($cl['description'])): ?>
                                        <div class="text-xs text-muted"><?= e(mb_strimwidth($cl['description'], 0, 75, '...')) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-<?= e($cl['media_type']) ?>"><?= e(mediaTypeLabel($cl['media_type'])) ?></span></td>
                                <td><?= (int) $cl['item_count'] ?></td>
                                <td>
                                    <div class="btn-row" style="gap:0.35rem;">
                                        <a class="btn btn-tonal btn-sm" href="<?= e(appUrl('admin/curated.php?manage=' . $cl['id'])) ?>">Kelola Isi</a>
                                        <button type="button" class="btn btn-outline btn-sm"
                                                data-open-modal="modalEditList"
                                                data-fill-list-id="<?= (int) $cl['id'] ?>"
                                                data-fill-title="<?= e($cl['title']) ?>"
                                                data-fill-description="<?= e($cl['description'] ?? '') ?>"
                                                data-fill-media-type="<?= e($cl['media_type']) ?>"
                                                data-fill-sort-order="<?= (int) $cl['sort_order'] ?>">Edit</button>
                                        <form method="post" action="<?= e(appUrl('admin/curated.php')) ?>" data-confirm="Hapus daftar kurasi &quot;<?= e($cl['title']) ?>&quot;?">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete_list">
                                            <input type="hidden" name="list_id" value="<?= (int) $cl['id'] ?>">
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
                <h3>Belum ada daftar kurasi</h3>
                <p>Buat daftar kurasi pertama untuk menampilkan koleksi editorial di halaman Beranda.</p>
                <button type="button" class="btn btn-primary btn-sm" data-open-modal="modalCreateList">Buat Daftar Kurasi</button>
            </div>
        <?php endif; ?>
    </section>

    <aside class="panel">
        <?php if ($managedList !== null): ?>
            <div class="section-head">
                <div>
                    <h2>Isi: <?= e($managedList['title']) ?></h2>
                    <p class="text-xs text-muted"><?= (int) $managedList['item_count'] ?> media terdaftar</p>
                </div>
                <a class="btn btn-ghost btn-sm" href="<?= e(appUrl('curated.php?id=' . $managedList['id'])) ?>">Pratinjau</a>
            </div>

            <form method="post" action="<?= e(appUrl('admin/curated.php')) ?>" class="panel-soft mb-2">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add_item">
                <input type="hidden" name="list_id" value="<?= (int) $managedList['id'] ?>">
                <div class="form-group">
                    <label class="form-label" for="clAddMedia">Tambahkan Media ke Daftar</label>
                    <div class="btn-row">
                        <select class="select" id="clAddMedia" name="media_id" style="flex:1;" required>
                            <option value="">Pilih media</option>
                            <?php foreach ($mediaOptions as $mo): ?>
                                <option value="<?= (int) $mo['id'] ?>"><?= e($mo['title']) ?> (<?= e(mediaTypeLabel($mo['type'])) ?>, <?= (int) $mo['release_year'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Tambah</button>
                    </div>
                </div>
            </form>

            <?php if (count($managedList['items']) > 0): ?>
                <div class="stack-list">
                    <?php foreach ($managedList['items'] as $it): ?>
                        <div class="review-head" style="margin-bottom:0; padding:0.55rem 0; border-bottom:1px solid var(--border);">
                            <div>
                                <a class="fw-600 text-sm" href="<?= e(appUrl('media.php?id=' . $it['id'])) ?>"><?= e($it['title']) ?></a>
                                <div class="text-xs text-muted"><?= e(mediaTypeLabel($it['type'])) ?> &middot; <?= (int) $it['release_year'] ?></div>
                            </div>
                            <form method="post" action="<?= e(appUrl('admin/curated.php')) ?>">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="remove_item">
                                <input type="hidden" name="list_id" value="<?= (int) $managedList['id'] ?>">
                                <input type="hidden" name="media_id" value="<?= (int) $it['id'] ?>">
                                <button type="submit" class="btn btn-danger-outline btn-sm">Lepas</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-sm text-muted">Belum ada media di dalam daftar ini. Pilih media di atas untuk menambahkan.</p>
            <?php endif; ?>
        <?php else: ?>
            <h2>Kelola Isi Daftar Kurasi</h2>
            <p class="text-sm text-muted mt-1">Pilih salah satu daftar kurasi pada tabel di samping dan klik <strong>Kelola Isi</strong> untuk menambahkan atau mengeluarkan media.</p>
        <?php endif; ?>
    </aside>
</div>

<div class="modal-overlay" id="modalCreateList" hidden>
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalCreateListTitle">
        <div class="modal-head">
            <h3 id="modalCreateListTitle">Buat Daftar Kurasi Baru</h3>
            <button type="button" class="btn btn-ghost btn-sm" data-close-modal>Tutup</button>
        </div>
        <form method="post" action="<?= e(appUrl('admin/curated.php')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save_list">
            <div class="form-group">
                <label class="form-label" for="ncTitle">Judul Daftar</label>
                <input class="input" type="text" id="ncTitle" name="title" maxlength="100" required placeholder="Misal: Pilihan Sci-Fi Terbaik">
            </div>
            <div class="form-group">
                <label class="form-label" for="ncDesc">Deskripsi</label>
                <textarea class="textarea" id="ncDesc" name="description" rows="3"></textarea>
            </div>
            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label" for="ncType">Kategori</label>
                    <select class="select" id="ncType" name="media_type">
                        <option value="all">Semua Media</option>
                        <option value="movie">Film</option>
                        <option value="book">Buku</option>
                        <option value="music">Musik</option>
                        <option value="game">Game</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="ncSort">Urutan Tampil (sort_order)</label>
                    <input class="input" type="number" id="ncSort" name="sort_order" value="0">
                </div>
            </div>
            <div class="btn-row mt-2">
                <button type="submit" class="btn btn-primary">Simpan Daftar</button>
                <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalEditList" hidden>
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalEditListTitle">
        <div class="modal-head">
            <h3 id="modalEditListTitle">Ubah Daftar Kurasi</h3>
            <button type="button" class="btn btn-ghost btn-sm" data-close-modal>Tutup</button>
        </div>
        <form method="post" action="<?= e(appUrl('admin/curated.php')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save_list">
            <input type="hidden" name="list_id" data-modal-field="list-id" value="">
            <div class="form-group">
                <label class="form-label" for="ecTitle">Judul Daftar</label>
                <input class="input" type="text" id="ecTitle" name="title" maxlength="100" data-modal-field="title" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="ecDesc">Deskripsi</label>
                <textarea class="textarea" id="ecDesc" name="description" rows="3" data-modal-field="description"></textarea>
            </div>
            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label" for="ecType">Kategori</label>
                    <select class="select" id="ecType" name="media_type" data-modal-field="media-type">
                        <option value="all">Semua Media</option>
                        <option value="movie">Film</option>
                        <option value="book">Buku</option>
                        <option value="music">Musik</option>
                        <option value="game">Game</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="ecSort">Urutan Tampil</label>
                    <input class="input" type="number" id="ecSort" name="sort_order" data-modal-field="sort-order">
                </div>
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
