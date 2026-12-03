<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/media_service.php';

$user = requireLogin();

$search = trim((string) ($_GET['search'] ?? ''));
$selectedTypes = array();
if (isset($_GET['type'])) {
    $rawTypes = is_array($_GET['type']) ? $_GET['type'] : explode(',', (string) $_GET['type']);
    foreach ($rawTypes as $t) {
        $t = strtolower(trim((string) $t));
        if (in_array($t, array('movie', 'book', 'music', 'game'), true)) {
            $selectedTypes[] = $t;
        }
    }
    $selectedTypes = array_values(array_unique($selectedTypes));
}

$selectedGenres = array();
if (isset($_GET['genre_id'])) {
    $rawGenres = is_array($_GET['genre_id']) ? $_GET['genre_id'] : explode(',', (string) $_GET['genre_id']);
    foreach ($rawGenres as $g) {
        $gid = (int) $g;
        if ($gid > 0) {
            $selectedGenres[] = $gid;
        }
    }
    $selectedGenres = array_values(array_unique($selectedGenres));
}

$yearMin = isset($_GET['year_min']) && trim((string) $_GET['year_min']) !== '' ? (int) $_GET['year_min'] : null;
$yearMax = isset($_GET['year_max']) && trim((string) $_GET['year_max']) !== '' ? (int) $_GET['year_max'] : null;
$futureParam = strtolower(trim((string) ($_GET['future'] ?? '')));
$future = ($futureParam === 'true') ? true : (($futureParam === 'false') ? false : null);
$avgRating = isset($_GET['avg_rating']) && trim((string) $_GET['avg_rating']) !== '' && is_numeric($_GET['avg_rating']) ? (float) $_GET['avg_rating'] : '';
$special = strtolower(trim((string) ($_GET['special'] ?? '')));
if (!in_array($special, array('top_rated', 'trending'), true)) {
    $special = '';
}
$sortBy = strtolower(trim((string) ($_GET['sort_by'] ?? '')));
$direction = strtolower(trim((string) ($_GET['direction'] ?? '')));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

$genres = array();
$yearBounds = array('min_year' => 1970, 'max_year' => (int) date('Y'));
$result = array('items' => array(), 'total' => 0);

if ($db) {
    $genres = getGenres($db, $selectedTypes, 'name', 'asc');
    $yearBounds = getYearRange($db, $selectedTypes, $future);
    $result = queryMedia($db, $koneksi, array(
        'search' => $search,
        'types' => $selectedTypes,
        'genre_ids' => $selectedGenres,
        'year_min' => $yearMin,
        'year_max' => $yearMax,
        'future' => $future,
        'avg_rating' => $avgRating,
        'special' => $special,
        'sort_by' => $sortBy,
        'direction' => $direction,
        'limit' => $perPage,
        'offset' => ($page - 1) * $perPage,
    ));
}

$totalPages = max(1, (int) ceil($result['total'] / $perPage));
renderHeader('Katalog Media', 'browse', false);
?>

<div class="page-header">
    <div>
        <h1>Katalog &amp; Pencarian Media</h1>
        <p>Menampilkan <?= count($result['items']) ?> dari <?= (int) $result['total'] ?> media yang sesuai filter.</p>
    </div>
    <div class="btn-row">
        <a class="btn btn-tonal btn-sm" href="<?= e(appUrl('curated.php')) ?>">Daftar Kurasi</a>
        <a class="btn btn-primary btn-sm" href="<?= e(appUrl('admin/media.php?action=new')) ?>">Tambah Media</a>
    </div>
</div>

<div class="catalog-layout">
    <aside class="filter-panel" aria-label="Filter katalog media">
        <form method="get" action="<?= e(appUrl('browse.php')) ?>">
            <div class="form-group">
                <label class="form-label" for="search">Kata Kunci</label>
                <input class="input" type="search" id="search" name="search" value="<?= e($search) ?>" placeholder="Judul, kreator, atau sinopsis">
            </div>

            <div class="form-group">
                <span class="form-label">Kategori Media</span>
                <div class="chip-group">
                    <?php foreach (array('movie' => 'Film', 'book' => 'Buku', 'music' => 'Musik', 'game' => 'Game') as $tk => $tl): ?>
                        <label class="chip-check">
                            <input type="checkbox" name="type[]" value="<?= e($tk) ?>" <?= in_array($tk, $selectedTypes, true) ? 'checked' : '' ?>>
                            <span><?= e($tl) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="special">Sorotan Khusus</label>
                <select class="select" id="special" name="special">
                    <option value="">Semua Media</option>
                    <option value="trending" <?= $special === 'trending' ? 'selected' : '' ?>>Trending (Paling Banyak Disimpan)</option>
                    <option value="top_rated" <?= $special === 'top_rated' ? 'selected' : '' ?>>Rating Tertinggi</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="future">Status Rilis</label>
                <select class="select" id="future" name="future">
                    <option value="">Semua Tahun</option>
                    <option value="false" <?= $futureParam === 'false' ? 'selected' : '' ?>>Sudah Rilis (<= <?= date('Y') ?>)</option>
                    <option value="true" <?= $futureParam === 'true' ? 'selected' : '' ?>>Belum Rilis (> <?= date('Y') ?>)</option>
                </select>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label" for="year_min">Tahun Min</label>
                    <input class="input" type="number" id="year_min" name="year_min" value="<?= $yearMin !== null ? $yearMin : '' ?>" placeholder="<?= $yearBounds['min_year'] ?>" min="1800" max="2100">
                </div>
                <div class="form-group">
                    <label class="form-label" for="year_max">Tahun Maks</label>
                    <input class="input" type="number" id="year_max" name="year_max" value="<?= $yearMax !== null ? $yearMax : '' ?>" placeholder="<?= $yearBounds['max_year'] ?>" min="1800" max="2100">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="avg_rating">Rating Minimal</label>
                <select class="select" id="avg_rating" name="avg_rating">
                    <option value="">Semua Rating</option>
                    <?php foreach (array('4.5', '4', '3.5', '3', '2') as $rOpt): ?>
                        <option value="<?= e($rOpt) ?>" <?= (string) $avgRating === $rOpt ? 'selected' : '' ?>>Minimal <?= e($rOpt) ?> / 5</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label" for="sort_by">Urutkan</label>
                    <select class="select" id="sort_by" name="sort_by">
                        <option value="">Default</option>
                        <option value="avg_rating" <?= $sortBy === 'avg_rating' ? 'selected' : '' ?>>Rating</option>
                        <option value="year" <?= $sortBy === 'year' ? 'selected' : '' ?>>Tahun Rilis</option>
                        <option value="title" <?= $sortBy === 'title' ? 'selected' : '' ?>>Judul</option>
                        <option value="id" <?= $sortBy === 'id' ? 'selected' : '' ?>>ID</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="direction">Arah</label>
                    <select class="select" id="direction" name="direction">
                        <option value="">Otomatis</option>
                        <option value="desc" <?= $direction === 'desc' ? 'selected' : '' ?>>Menurun (Z-A / Baru)</option>
                        <option value="asc" <?= $direction === 'asc' ? 'selected' : '' ?>>Menaik (A-Z / Lama)</option>
                    </select>
                </div>
            </div>

            <?php if (count($genres) > 0): ?>
                <div class="form-group">
                    <span class="form-label">Genre (<?= count($genres) ?>)</span>
                    <div class="genre-scroll-box">
                        <?php foreach ($genres as $g): ?>
                            <label class="chip-check">
                                <input type="checkbox" name="genre_id[]" value="<?= (int) $g['id'] ?>" <?= in_array((int) $g['id'], $selectedGenres, true) ? 'checked' : '' ?>>
                                <span><?= e($g['name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="btn-row mt-2">
                <button type="submit" class="btn btn-primary" style="flex:1;">Terapkan Filter</button>
                <a class="btn btn-outline" href="<?= e(appUrl('browse.php')) ?>">Reset</a>
            </div>
        </form>
    </aside>

    <section aria-label="Hasil katalog">
        <?php if (count($result['items']) > 0): ?>
            <div class="media-grid-4">
                <?php foreach ($result['items'] as $item):
                    $url = appUrl('media.php?id=' . $item['id']);
                ?>
                    <article class="media-card">
                        <a class="media-poster-link" href="<?= e($url) ?>">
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
                            <a class="media-card-title" href="<?= e($url) ?>"><?= e($item['title']) ?></a>
                            <div class="media-card-meta">
                                <span class="text-xs"><?= e($item['creator']) ?></span>
                                <?php if ((float) $item['avg_rating'] > 0): ?>
                                    <span class="rating-pill"><?= number_format((float) $item['avg_rating'], 1) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Navigasi halaman katalog">
                    <?php if ($page > 1): ?>
                        <a class="page-btn" href="?<?= e(queryStringWith(array('page' => $page - 1))) ?>">Sebelumnya</a>
                    <?php endif; ?>
                    <?php
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    for ($p = $start; $p <= $end; $p++):
                    ?>
                        <a class="page-btn <?= $p === $page ? 'is-active' : '' ?>" href="?<?= e(queryStringWith(array('page' => $p))) ?>"><?= $p ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a class="page-btn" href="?<?= e(queryStringWith(array('page' => $page + 1))) ?>">Berikutnya</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <h3>Tidak ada media yang cocok dengan filter</h3>
                <p>Coba kurangi kombinasi genre, ubah rentang tahun, atau reset seluruh filter untuk melihat katalog lengkap.</p>
                <a class="btn btn-primary btn-sm" href="<?= e(appUrl('browse.php')) ?>">Tampilkan Semua Media</a>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php
renderFooter();
$koneksi->close();
