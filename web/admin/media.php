<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/admin_service.php';

$admin = requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!verifyCsrf()) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('admin/media.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'save_media') {
        $editId = isset($_POST['media_id']) && (int) $_POST['media_id'] > 0 ? (int) $_POST['media_id'] : null;
        $posterFile = isset($_FILES['poster_file']) ? $_FILES['poster_file'] : null;
        $bannerFile = isset($_FILES['banner_file']) ? $_FILES['banner_file'] : null;
        $res = adminSaveMedia($db, $editId, $_POST, $posterFile, $bannerFile);
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
        if ($res['ok']) {
            redirect('admin/media.php');
        }
        redirect('admin/media.php' . ($editId ? '?edit=' . $editId : '?action=new'));
    } elseif ($action === 'delete_media') {
        $res = adminDeleteMedia($db, (int) ($_POST['media_id'] ?? 0));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
        redirect('admin/media.php');
    }
}

$isNew = ((string) ($_GET['action'] ?? '') === 'new');
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editingMedia = ($db && $editId > 0) ? getMediaDetail($db, $koneksi, $editId, null) : null;
$allGenres = $db ? getGenres($db, array(), 'name', 'asc') : array();

$showForm = $isNew || ($editingMedia !== null);

$search = trim((string) ($_GET['search'] ?? ''));
$typeFilter = strtolower(trim((string) ($_GET['type'] ?? '')));
$sortBy = strtolower(trim((string) ($_GET['sort_by'] ?? 'id')));
$direction = strtolower(trim((string) ($_GET['direction'] ?? 'desc')));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

$listResult = array('items' => array(), 'total' => 0);
if ($db && !$showForm) {
    $listResult = queryMedia($db, $koneksi, array(
        'search' => $search,
        'types' => in_array($typeFilter, array('movie', 'book', 'music', 'game'), true) ? array($typeFilter) : array(),
        'sort_by' => $sortBy,
        'direction' => $direction,
        'limit' => $perPage,
        'offset' => ($page - 1) * $perPage,
    ));
}
$totalPages = max(1, (int) ceil($listResult['total'] / $perPage));

renderHeader($showForm ? ($editingMedia ? 'Edit Media' : 'Tambah Media Baru') : 'Kelola Media', 'admin_media', true);
?>

<?php if ($showForm):
    $m = $editingMedia;
    $meta = $m ? $m['metadata_array'] : array();
    $curType = $m ? $m['type'] : 'movie';
    $curGenreIds = array();
    if ($m) {
        foreach ($m['genres'] as $g) {
            $curGenreIds[] = (int) $g['id'];
        }
    }
    $castStr = isset($meta['cast']) ? (is_array($meta['cast']) ? implode(', ', $meta['cast']) : (string) $meta['cast']) : '';
    $platformStr = isset($meta['platform']) ? (is_array($meta['platform']) ? implode(', ', $meta['platform']) : (string) $meta['platform']) : '';
?>
    <div class="page-header">
        <div>
            <a class="btn btn-ghost btn-sm mb-1" href="<?= e(appUrl('admin/media.php')) ?>">&lt; Kembali ke Daftar Media</a>
            <h1><?= $m ? 'Edit Media: ' . e($m['title']) : 'Tambah Media Baru' ?></h1>
            <p>Isi data utama, pilih genre, unggah poster/banner lokal atau masukkan URL, serta lengkapi metadata khusus tipe media.</p>
        </div>
        <?php if ($m): ?>
            <a class="btn btn-outline btn-sm" href="<?= e(appUrl('media.php?id=' . $m['id'])) ?>">Lihat Halaman Publik</a>
        <?php endif; ?>
    </div>

    <form method="post" action="<?= e(appUrl('admin/media.php')) ?>" enctype="multipart/form-data" class="panel">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_media">
        <?php if ($m): ?><input type="hidden" name="media_id" value="<?= (int) $m['id'] ?>"><?php endif; ?>

        <div class="form-row-3">
            <div class="form-group" style="grid-column: span 2;">
                <label class="form-label" for="mTitle">Judul Media</label>
                <input class="input" type="text" id="mTitle" name="title" value="<?= e($m['title'] ?? '') ?>" maxlength="500" required placeholder="Judul film, buku, album, atau game">
            </div>
            <div class="form-group">
                <label class="form-label" for="mType">Kategori Media</label>
                <select class="select" id="mType" name="type" data-media-type-select required>
                    <option value="movie" <?= $curType === 'movie' ? 'selected' : '' ?>>Film (movie)</option>
                    <option value="book" <?= $curType === 'book' ? 'selected' : '' ?>>Buku (book)</option>
                    <option value="music" <?= $curType === 'music' ? 'selected' : '' ?>>Musik (music)</option>
                    <option value="game" <?= $curType === 'game' ? 'selected' : '' ?>>Game (game)</option>
                </select>
            </div>
        </div>

        <div class="form-row-2">
            <div class="form-group">
                <label class="form-label" for="mCreator">Kreator (Sutradara / Penulis / Artis / Developer)</label>
                <input class="input" type="text" id="mCreator" name="creator" value="<?= e($m['creator'] ?? '') ?>" required placeholder="Nama kreator">
            </div>
            <div class="form-group">
                <label class="form-label" for="mYear">Tahun Rilis</label>
                <input class="input" type="number" id="mYear" name="release_year" value="<?= e(isset($m['release_year']) ? (string) $m['release_year'] : date('Y')) ?>" min="1800" max="2100" required>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="mDesc">Sinopsis / Deskripsi</label>
            <textarea class="textarea" id="mDesc" name="description" rows="4" placeholder="Ringkasan cerita atau informasi media"><?= e($m['description'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <span class="form-label">Genre Terkait</span>
            <div class="genre-scroll-box">
                <?php foreach ($allGenres as $g): ?>
                    <label class="chip-check">
                        <input type="checkbox" name="genre_ids[]" value="<?= (int) $g['id'] ?>" <?= in_array((int) $g['id'], $curGenreIds, true) ? 'checked' : '' ?>>
                        <span><?= e($g['name']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <hr class="drawer-divider mt-2 mb-2">
        <h2 class="mb-2">Gambar Poster &amp; Banner</h2>
        <div class="form-row-2">
            <div class="panel-soft">
                <div class="form-group">
                    <label class="form-label" for="mPosterFile">Unggah Poster Lokal (opsional)</label>
                    <input class="input" type="file" id="mPosterFile" name="poster_file" accept="image/*">
                    <span class="form-hint">Disimpan ke <code>assets/poster/{id}_{slug}_poster.jpg</code>.</span>
                </div>
                <div class="form-group">
                    <label class="form-label" for="mPosterUrl">Atau Path / URL Poster</label>
                    <input class="input" type="text" id="mPosterUrl" name="poster_url" value="<?= e($m['poster_url'] ?? '') ?>" placeholder="omnishelf/assets/poster/... atau https://...">
                </div>
                <?php if ($m && !empty($m['resolved_poster_url'])): ?>
                    <img src="<?= e($m['resolved_poster_url']) ?>" alt="Pratinjau poster" style="width:92px; border-radius:6px; margin-top:0.5rem;">
                <?php endif; ?>
            </div>

            <div class="panel-soft">
                <div class="form-group">
                    <label class="form-label" for="mBannerFile">Unggah Banner Lokal (opsional)</label>
                    <input class="input" type="file" id="mBannerFile" name="banner_file" accept="image/*">
                    <span class="form-hint">Disimpan ke <code>assets/banner/{id}_{slug}_banner.jpg</code>.</span>
                </div>
                <div class="form-group">
                    <label class="form-label" for="mBannerUrl">Atau Path / URL Banner</label>
                    <input class="input" type="text" id="mBannerUrl" name="banner_url" value="<?= e($m['banner_url'] ?? '') ?>" placeholder="omnishelf/assets/banner/... atau https://...">
                </div>
                <?php if ($m && !empty($m['resolved_banner_url'])): ?>
                    <img src="<?= e($m['resolved_banner_url']) ?>" alt="Pratinjau banner" style="width:180px; border-radius:6px; margin-top:0.5rem;">
                <?php endif; ?>
            </div>
        </div>

        <hr class="drawer-divider mt-3 mb-2">
        <h2 class="mb-2">Metadata Tambahan (JSON)</h2>

        <div class="form-group">
            <label class="form-label" for="metaExtUrl">Tautan Eksternal (IMDb / Steam / Goodreads / Spotify)</label>
            <input class="input" type="url" id="metaExtUrl" name="meta_external_url" value="<?= e((string) ($meta['external_url'] ?? '')) ?>" placeholder="https://...">
        </div>

        <div data-meta-panel="movie" class="panel-soft mb-2">
            <h3 class="mb-1">Metadata Khusus Film</h3>
            <div class="form-row-3">
                <div class="form-group">
                    <label class="form-label" for="metaDurMin">Durasi (menit)</label>
                    <input class="input" type="number" id="metaDurMin" name="meta_duration_minutes" value="<?= e((string) ($meta['duration_minutes'] ?? '')) ?>" min="1">
                </div>
                <div class="form-group">
                    <label class="form-label" for="metaStudio">Studio</label>
                    <input class="input" type="text" id="metaStudio" name="meta_studio" value="<?= e((string) ($meta['studio'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="metaAge">Rating Usia</label>
                    <input class="input" type="text" id="metaAge" name="meta_age_rating" value="<?= e((string) ($meta['age_rating'] ?? '')) ?>" placeholder="PG-13, R, SU">
                </div>
            </div>
            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label" for="metaCast">Pemeran (pisahkan koma)</label>
                    <input class="input" type="text" id="metaCast" name="meta_cast" value="<?= e($castStr) ?>" placeholder="Aktor 1, Aktor 2">
                </div>
                <div class="form-group">
                    <label class="form-label" for="metaTrailer">URL Trailer</label>
                    <input class="input" type="url" id="metaTrailer" name="meta_trailer_url" value="<?= e((string) ($meta['trailer_url'] ?? '')) ?>" placeholder="https://youtube.com/...">
                </div>
            </div>
        </div>

        <div data-meta-panel="book" class="panel-soft mb-2" hidden>
            <h3 class="mb-1">Metadata Khusus Buku</h3>
            <div class="form-row-3">
                <div class="form-group">
                    <label class="form-label" for="metaPub">Penerbit</label>
                    <input class="input" type="text" id="metaPub" name="meta_publisher" value="<?= e((string) ($meta['publisher'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="metaPages">Jumlah Halaman</label>
                    <input class="input" type="number" id="metaPages" name="meta_page_count" value="<?= e((string) ($meta['page_count'] ?? '')) ?>" min="1">
                </div>
                <div class="form-group">
                    <label class="form-label" for="metaIsbn">ISBN</label>
                    <input class="input" type="text" id="metaIsbn" name="meta_isbn" value="<?= e((string) ($meta['isbn'] ?? '')) ?>">
                </div>
            </div>
        </div>

        <div data-meta-panel="music" class="panel-soft mb-2" hidden>
            <h3 class="mb-1">Metadata Khusus Musik</h3>
            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label" for="metaDurSec">Durasi (detik)</label>
                    <input class="input" type="number" id="metaDurSec" name="meta_duration_seconds" value="<?= e((string) ($meta['duration_seconds'] ?? '')) ?>" min="1">
                </div>
                <div class="form-group">
                    <label class="form-label" for="metaLabel">Label Rekaman</label>
                    <input class="input" type="text" id="metaLabel" name="meta_record_label" value="<?= e((string) ($meta['record_label'] ?? '')) ?>">
                </div>
            </div>
        </div>

        <div data-meta-panel="game" class="panel-soft mb-2" hidden>
            <h3 class="mb-1">Metadata Khusus Game</h3>
            <div class="form-row-3">
                <div class="form-group">
                    <label class="form-label" for="metaGPub">Publisher</label>
                    <input class="input" type="text" id="metaGPub" name="meta_game_publisher" value="<?= e((string) ($meta['publisher'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="metaPlatform">Platform (pisahkan koma)</label>
                    <input class="input" type="text" id="metaPlatform" name="meta_platform" value="<?= e($platformStr) ?>" placeholder="PC, PS5, Switch">
                </div>
                <div class="form-group">
                    <label class="form-label" for="metaHours">Estimasi Durasi (jam)</label>
                    <input class="input" type="number" id="metaHours" name="meta_estimated_hours" value="<?= e((string) ($meta['estimated_hours'] ?? '')) ?>" min="1">
                </div>
            </div>
        </div>

        <div class="btn-row mt-3">
            <button type="submit" class="btn btn-primary"><?= $m ? 'Simpan Perubahan Media' : 'Tambahkan Media ke Katalog' ?></button>
            <a class="btn btn-outline" href="<?= e(appUrl('admin/media.php')) ?>">Batal</a>
        </div>
    </form>

<?php else: ?>
    <div class="page-header">
        <div>
            <h1>Kelola Katalog Media (<?= number_format($listResult['total']) ?>)</h1>
            <p>Tambah, ubah metadata, perbarui poster/banner, atau hapus entri dari tabel <code>media_items</code>.</p>
        </div>
        <a class="btn btn-primary btn-sm" href="<?= e(appUrl('admin/media.php?action=new')) ?>">+ Tambah Media Baru</a>
    </div>

    <form method="get" action="<?= e(appUrl('admin/media.php')) ?>" class="panel-soft mb-3">
        <div class="form-row-3">
            <div class="form-group">
                <label class="form-label" for="amSearch">Cari Judul / Kreator</label>
                <input class="input" type="search" id="amSearch" name="search" value="<?= e($search) ?>" placeholder="Cari media...">
            </div>
            <div class="form-group">
                <label class="form-label" for="amType">Filter Kategori</label>
                <select class="select" id="amType" name="type">
                    <option value="">Semua Kategori</option>
                    <?php foreach (array('movie' => 'Film', 'book' => 'Buku', 'music' => 'Musik', 'game' => 'Game') as $tk => $tl): ?>
                        <option value="<?= e($tk) ?>" <?= $typeFilter === $tk ? 'selected' : '' ?>><?= e($tl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="amSort">Urutkan</label>
                <div class="btn-row">
                    <select class="select" id="amSort" name="sort_by" style="flex:1;">
                        <option value="id" <?= $sortBy === 'id' ? 'selected' : '' ?>>ID</option>
                        <option value="title" <?= $sortBy === 'title' ? 'selected' : '' ?>>Judul</option>
                        <option value="year" <?= $sortBy === 'year' ? 'selected' : '' ?>>Tahun Rilis</option>
                        <option value="avg_rating" <?= $sortBy === 'avg_rating' ? 'selected' : '' ?>>Rating</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a class="btn btn-outline" href="<?= e(appUrl('admin/media.php')) ?>">Reset</a>
                </div>
            </div>
        </div>
    </form>

    <?php if (count($listResult['items']) > 0): ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Media</th>
                        <th>Tipe</th>
                        <th>Tahun</th>
                        <th>Rating</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($listResult['items'] as $item): ?>
                        <tr>
                            <td>#<?= (int) $item['id'] ?></td>
                            <td>
                                <div class="author-inline">
                                    <?php if (!empty($item['resolved_poster_url'])): ?>
                                        <img class="table-thumb" src="<?= e($item['resolved_poster_url']) ?>" alt="Poster <?= e($item['title']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <div class="table-thumb poster-fallback text-xs">N/A</div>
                                    <?php endif; ?>
                                    <div>
                                        <a class="fw-600" href="<?= e(appUrl('media.php?id=' . $item['id'])) ?>"><?= e($item['title']) ?></a>
                                        <div class="text-xs text-muted"><?= e($item['creator']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge-<?= e($item['type']) ?>"><?= e(mediaTypeLabel($item['type'])) ?></span></td>
                            <td><?= (int) $item['release_year'] ?></td>
                            <td>
                                <span class="rating-pill"><?= number_format((float) $item['avg_rating'], 2) ?></span>
                                <div class="text-xs text-muted"><?= (int) $item['rating_count'] ?> ulasan</div>
                            </td>
                            <td>
                                <div class="btn-row" style="gap:0.35rem;">
                                    <a class="btn btn-outline btn-sm" href="<?= e(appUrl('admin/media.php?edit=' . $item['id'])) ?>">Edit</a>
                                    <form method="post" action="<?= e(appUrl('admin/media.php')) ?>" data-confirm="Hapus media &quot;<?= e($item['title']) ?>&quot; beserta ulasan & relasi rak terkait?">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete_media">
                                        <input type="hidden" name="media_id" value="<?= (int) $item['id'] ?>">
                                        <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Halaman media">
                <?php if ($page > 1): ?><a class="page-btn" href="?<?= e(queryStringWith(array('page' => $page - 1))) ?>">Sebelumnya</a><?php endif; ?>
                <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                    <a class="page-btn <?= $p === $page ? 'is-active' : '' ?>" href="?<?= e(queryStringWith(array('page' => $p))) ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?><a class="page-btn" href="?<?= e(queryStringWith(array('page' => $page + 1))) ?>">Berikutnya</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <h3>Tidak ada media ditemukan</h3>
            <p>Ubah filter pencarian atau tambahkan media baru ke katalog.</p>
            <a class="btn btn-primary btn-sm" href="<?= e(appUrl('admin/media.php?action=new')) ?>">+ Tambah Media Baru</a>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php
renderFooter();
$koneksi->close();
