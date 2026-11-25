<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = requireDB();
ensureRatingsSynced($pdo);
$user = currentUser($pdo);

// Parameter filter
$q = trim((string) ($_GET['q'] ?? ''));
$type = trim((string) ($_GET['type'] ?? ''));
$allowedTypes = ['movie', 'book', 'music', 'game'];
if (!in_array($type, $allowedTypes, true)) {
    $type = '';
}
$genreId = (int) ($_GET['genre'] ?? 0);
$year = (int) ($_GET['year'] ?? 0);
$sort = trim((string) ($_GET['sort'] ?? 'rating'));
$usePref = isset($_GET['pref']) && $_GET['pref'] === '1' && $user !== null;
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 16;

// Ambil semua genre + jumlah media untuk dropdown/filter
$genres = $pdo->query(
    'SELECT g.id, g.name, COUNT(gm.media_items_id) AS total_media
     FROM genres g
     LEFT JOIN genres_media gm ON gm.genre_id = g.id
     GROUP BY g.id, g.name
     ORDER BY g.name ASC'
)->fetchAll();

// Daftar tahun unik
$years = $pdo->query('SELECT DISTINCT release_year FROM media_items ORDER BY release_year DESC')->fetchAll(PDO::FETCH_COLUMN);

// Bangun query dinamis dengan prepared statement
$where = [];
$params = [];
$joinGenre = '';

if ($genreId > 0) {
    $joinGenre = 'INNER JOIN genres_media gm ON gm.media_items_id = m.id';
    $where[] = 'gm.genre_id = ?';
    $params[] = $genreId;
}

if ($type !== '') {
    $where[] = 'm.type = ?';
    $params[] = $type;
} elseif ($usePref) {
    $enabled = enabledTypesFromPreferences($user['preferences_decoded']);
    if (!empty($enabled)) {
        $placeholders = implode(',', array_fill(0, count($enabled), '?'));
        $where[] = "m.type IN ($placeholders)";
        $params = array_merge($params, $enabled);
    }
}

if ($year > 0) {
    $where[] = 'm.release_year = ?';
    $params[] = $year;
}

if ($q !== '') {
    $where[] = '(m.title LIKE ? OR m.creator LIKE ? OR m.description LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$orderSql = match ($sort) {
    'reviews' => 'live_rating_count DESC, live_avg_rating DESC, m.title ASC',
    'newest'  => 'm.release_year DESC, live_avg_rating DESC, m.id DESC',
    'oldest'  => 'm.release_year ASC, m.title ASC',
    'title'   => 'm.title ASC',
    default   => 'live_avg_rating DESC, live_rating_count DESC, m.release_year DESC',
};

// Hitung total hasil
$countStmt = $pdo->prepare("SELECT COUNT(DISTINCT m.id) FROM media_items m $joinGenre $whereSql");
$countStmt->execute($params);
$totalItems = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalItems / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Query data halaman ini
$sql = "SELECT DISTINCT m.*,
               COALESCE(r.avg_r, m.avg_rating) AS live_avg_rating,
               COALESCE(r.cnt_r, m.rating_count) AS live_rating_count
        FROM media_items m
        $joinGenre
        LEFT JOIN (
            SELECT id_media, ROUND(AVG(rating), 2) AS avg_r, COUNT(*) AS cnt_r
            FROM reviews GROUP BY id_media
        ) r ON r.id_media = m.id
        $whereSql
        ORDER BY $orderSql
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$mediaIds = array_column($items, 'id');
$genresMap = getGenresForMediaIds($pdo, $mediaIds);
$shelfMap = $user ? getUserShelfMap($pdo, (int) $user['id'], $mediaIds) : [];

// Helper bikin URL dengan query string terjaga
function exploreUrl(array $overrides = []): string
{
    $base = [
        'q'     => $_GET['q'] ?? '',
        'type'  => $_GET['type'] ?? '',
        'genre' => $_GET['genre'] ?? '',
        'year'  => $_GET['year'] ?? '',
        'sort'  => $_GET['sort'] ?? 'rating',
        'pref'  => $_GET['pref'] ?? '',
        'page'  => $_GET['page'] ?? '',
    ];
    $merged = array_merge($base, $overrides);
    $clean = array_filter($merged, fn($v) => $v !== '' && $v !== null && $v !== 0 && $v !== '0');
    return 'explore.php' . (!empty($clean) ? '?' . http_build_query($clean) : '');
}

$pageTitle = 'Jelajahi Katalog';
$activeNav = 'explore';
include __DIR__ . '/includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="page-header-row">
            <div>
                <h1>Jelajahi Katalog Media</h1>
                <p class="muted">Menampilkan <strong><?= $totalItems ?></strong> karya lintas Film, Buku, Musik, dan Game.</p>
            </div>
            <?php if ($user): ?>
                <a href="manage_media.php" class="btn btn-primary">+ Tambah Media Baru</a>
            <?php endif; ?>
        </div>

        <!-- Tab Tipe Media -->
        <div class="pill-tabs" style="margin-top:1.25rem;">
            <a href="<?= e(exploreUrl(['type' => '', 'page' => ''])) ?>" class="pill-tab <?= $type === '' ? 'active' : '' ?>">Semua</a>
            <?php foreach ($allowedTypes as $t): ?>
                <?php $tm = mediaTypeMeta($t); ?>
                <a href="<?= e(exploreUrl(['type' => $t, 'page' => ''])) ?>" class="pill-tab <?= $type === $t ? 'active' : '' ?>">
                    <?= $tm['icon'] ?> <?= e($tm['label']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Filter Bar -->
        <form action="explore.php" method="get" class="filter-bar">
            <?php if ($type !== ''): ?>
                <input type="hidden" name="type" value="<?= e($type) ?>">
            <?php endif; ?>

            <div class="filter-field grow">
                <label for="f-q">Pencarian</label>
                <input id="f-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Judul, sutradara, penulis, artis, developer...">
            </div>

            <div class="filter-field">
                <label for="f-genre">Genre</label>
                <select id="f-genre" name="genre">
                    <option value="">Semua Genre (<?= count($genres) ?>)</option>
                    <?php foreach ($genres as $g): ?>
                        <option value="<?= (int) $g['id'] ?>" <?= $genreId === (int) $g['id'] ? 'selected' : '' ?>>
                            <?= e($g['name']) ?> (<?= (int) $g['total_media'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-field">
                <label for="f-year">Tahun Rilis</label>
                <select id="f-year" name="year">
                    <option value="">Semua Tahun</option>
                    <?php foreach ($years as $y): ?>
                        <option value="<?= (int) $y ?>" <?= $year === (int) $y ? 'selected' : '' ?>><?= (int) $y ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-field">
                <label for="f-sort">Urutkan</label>
                <select id="f-sort" name="sort">
                    <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Rating Tertinggi</option>
                    <option value="reviews" <?= $sort === 'reviews' ? 'selected' : '' ?>>Ulasan Terbanyak</option>
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Tahun Terbaru</option>
                    <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Tahun Terlama</option>
                    <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Judul (A–Z)</option>
                </select>
            </div>

            <?php if ($user && $type === ''): ?>
                <label class="checkbox-pill">
                    <input type="checkbox" name="pref" value="1" <?= $usePref ? 'checked' : '' ?>>
                    <span>Sesuai Preferensi Saya</span>
                </label>
            <?php endif; ?>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Terapkan</button>
                <a href="explore.php" class="btn btn-ghost">Reset</a>
            </div>
        </form>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (empty($items)): ?>
            <div class="empty-state">
                <div class="empty-icon">🔎</div>
                <h3>Tidak ada media yang cocok</h3>
                <p class="muted">Coba ubah kata kunci pencarian, genre, atau filter tahun rilis.</p>
                <a href="explore.php" class="btn btn-primary">Tampilkan Semua Media</a>
            </div>
        <?php else: ?>
            <div class="media-grid">
                <?php foreach ($items as $item): ?>
                    <?= renderMediaCard($item, $genresMap[(int) $item['id']] ?? [], $shelfMap[(int) $item['id']] ?? null) ?>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Navigasi Halaman">
                    <?php if ($page > 1): ?>
                        <a href="<?= e(exploreUrl(['page' => $page - 1])) ?>" class="page-btn">&larr; Sebelumnya</a>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    for ($p = $start; $p <= $end; $p++):
                    ?>
                        <a href="<?= e(exploreUrl(['page' => $p])) ?>" class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= e(exploreUrl(['page' => $page + 1])) ?>" class="page-btn">Berikutnya &rarr;</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
