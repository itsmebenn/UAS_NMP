<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = requireDB();
ensureRatingsSynced($pdo);
$user = requireLogin($pdo);
$userId = (int) $user['id'];

$statusFilter = trim((string) ($_GET['status'] ?? ''));
if (!in_array($statusFilter, ['wishlist', 'in_progress', 'completed'], true)) {
    $statusFilter = '';
}
$typeFilter = trim((string) ($_GET['type'] ?? ''));
if (!in_array($typeFilter, ['movie', 'book', 'music', 'game'], true)) {
    $typeFilter = '';
}

// Ringkasan jumlah berdasarkan status
$statusStmt = $pdo->prepare('SELECT status, COUNT(*) AS cnt FROM shelf WHERE id_user = ? GROUP BY status');
$statusStmt->execute([$userId]);
$statusCounts = ['wishlist' => 0, 'in_progress' => 0, 'completed' => 0];
foreach ($statusStmt->fetchAll() as $row) {
    $statusCounts[$row['status']] = (int) $row['cnt'];
}
$totalShelf = array_sum($statusCounts);

// Ringkasan berdasarkan tipe
$typeStmt = $pdo->prepare(
    'SELECT m.type, COUNT(*) AS cnt
     FROM shelf s
     JOIN media_items m ON m.id = s.id_media
     WHERE s.id_user = ?
     GROUP BY m.type'
);
$typeStmt->execute([$userId]);
$typeCounts = ['movie' => 0, 'book' => 0, 'music' => 0, 'game' => 0];
foreach ($typeStmt->fetchAll() as $row) {
    $typeCounts[$row['type']] = (int) $row['cnt'];
}

// Ambil isi rak sesuai filter
$where = ['s.id_user = ?'];
$params = [$userId];
if ($statusFilter !== '') {
    $where[] = 's.status = ?';
    $params[] = $statusFilter;
}
if ($typeFilter !== '') {
    $where[] = 'm.type = ?';
    $params[] = $typeFilter;
}

$sql = 'SELECT s.id_media, s.status, s.created_at, s.completed_at,
               m.title, m.type, m.creator, m.release_year, m.cover_url,
               COALESCE(r.avg_r, m.avg_rating) AS live_avg_rating,
               COALESCE(r.cnt_r, m.rating_count) AS live_rating_count,
               ur.rating AS my_rating
        FROM shelf s
        JOIN media_items m ON m.id = s.id_media
        LEFT JOIN (
            SELECT id_media, ROUND(AVG(rating), 2) AS avg_r, COUNT(*) AS cnt_r
            FROM reviews GROUP BY id_media
        ) r ON r.id_media = m.id
        LEFT JOIN reviews ur ON ur.id_media = m.id AND ur.id_user = s.id_user
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY FIELD(s.status, "in_progress", "wishlist", "completed"), s.completed_at DESC, s.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$genresMap = getGenresForMediaIds($pdo, array_column($items, 'id_media'));

function shelfUrl(array $overrides = []): string
{
    $merged = array_merge([
        'status' => $_GET['status'] ?? '',
        'type'   => $_GET['type'] ?? '',
    ], $overrides);
    $clean = array_filter($merged, fn($v) => $v !== '' && $v !== null);
    return 'shelf.php' . (!empty($clean) ? '?' . http_build_query($clean) : '');
}

$pageTitle = 'Rak Saya';
$activeNav = 'shelf';
include __DIR__ . '/includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="page-header-row">
            <div>
                <h1>📚 Rak Pribadi <?= e($user['name']) ?></h1>
                <p class="muted">Pantau daftar Wishlist, yang sedang dinikmati, dan koleksi yang sudah kamu selesaikan.</p>
            </div>
            <a href="explore.php" class="btn btn-primary">+ Cari Media Lainnya</a>
        </div>

        <div class="stat-cards-grid">
            <a href="<?= e(shelfUrl(['status' => ''])) ?>" class="stat-card <?= $statusFilter === '' ? 'active' : '' ?>">
                <span class="stat-card-icon">📦</span>
                <div>
                    <strong><?= $totalShelf ?></strong>
                    <span>Total di Rak</span>
                </div>
            </a>
            <a href="<?= e(shelfUrl(['status' => 'wishlist'])) ?>" class="stat-card <?= $statusFilter === 'wishlist' ? 'active' : '' ?>">
                <span class="stat-card-icon">🔖</span>
                <div>
                    <strong><?= $statusCounts['wishlist'] ?></strong>
                    <span>Wishlist</span>
                </div>
            </a>
            <a href="<?= e(shelfUrl(['status' => 'in_progress'])) ?>" class="stat-card <?= $statusFilter === 'in_progress' ? 'active' : '' ?>">
                <span class="stat-card-icon">⏳</span>
                <div>
                    <strong><?= $statusCounts['in_progress'] ?></strong>
                    <span>Sedang Dinikmati</span>
                </div>
            </a>
            <a href="<?= e(shelfUrl(['status' => 'completed'])) ?>" class="stat-card <?= $statusFilter === 'completed' ? 'active' : '' ?>">
                <span class="stat-card-icon">✅</span>
                <div>
                    <strong><?= $statusCounts['completed'] ?></strong>
                    <span>Selesai</span>
                </div>
            </a>
        </div>

        <!-- Filter Tipe Media -->
        <div class="pill-tabs" style="margin-top:1rem;">
            <a href="<?= e(shelfUrl(['type' => ''])) ?>" class="pill-tab <?= $typeFilter === '' ? 'active' : '' ?>">Semua Tipe (<?= $totalShelf ?>)</a>
            <?php foreach (['movie', 'book', 'music', 'game'] as $t): ?>
                <?php $tm = mediaTypeMeta($t); ?>
                <a href="<?= e(shelfUrl(['type' => $t])) ?>" class="pill-tab <?= $typeFilter === $t ? 'active' : '' ?>">
                    <?= $tm['icon'] ?> <?= e($tm['label']) ?> (<?= $typeCounts[$t] ?>)
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (empty($items)): ?>
            <div class="empty-state">
                <div class="empty-icon">🗂️</div>
                <h3>Rak ini masih kosong</h3>
                <p class="muted">Jelajahi katalog OmniShelf dan tambahkan film, buku, musik, atau game ke rakmu.</p>
                <a href="explore.php" class="btn btn-primary">Jelajahi Katalog</a>
            </div>
        <?php else: ?>
            <div class="shelf-list">
                <?php foreach ($items as $item): ?>
                    <?php
                    $tm = mediaTypeMeta($item['type']);
                    $sm = shelfStatusMeta($item['status']);
                    $fb = fallbackCoverDataUri($item['type'], $item['title']);
                    $itemGenres = $genresMap[(int) $item['id_media']] ?? [];
                    ?>
                    <article class="shelf-row card">
                        <a href="media.php?id=<?= (int) $item['id_media'] ?>" class="shelf-row-thumb">
                            <img src="<?= e($item['cover_url']) ?>" alt="<?= e($item['title']) ?>" data-fallback="<?= e($fb) ?>" onerror="if(!this.dataset.fb){this.dataset.fb=1;this.src=this.dataset.fallback;}">
                        </a>
                        <div class="shelf-row-info">
                            <div class="shelf-row-top">
                                <span class="type-pill sm <?= e($tm['badge_class']) ?>"><?= $tm['icon'] ?> <?= e($tm['label']) ?></span>
                                <span class="status-badge <?= e($sm['badge_class']) ?>"><?= $sm['icon'] ?> <?= e($sm['label']) ?></span>
                                <span class="muted small"><?= (int) $item['release_year'] ?></span>
                            </div>
                            <h3><a href="media.php?id=<?= (int) $item['id_media'] ?>"><?= e($item['title']) ?></a></h3>
                            <p class="muted small"><?= e($item['creator']) ?></p>

                            <?php if (!empty($itemGenres)): ?>
                                <div class="genre-tags compact" style="margin-top:0.4rem;">
                                    <?php foreach (array_slice($itemGenres, 0, 4) as $g): ?>
                                        <a href="explore.php?genre=<?= (int) $g['id'] ?>" class="genre-tag"><?= e($g['name']) ?></a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="shelf-row-meta">
                                <span>Rating Global: <?= renderStars((float) $item['live_avg_rating'], true) ?></span>
                                <?php if ($item['my_rating']): ?>
                                    <span>· Rating Kamu: <strong><?= (int) $item['my_rating'] ?>/5 ★</strong></span>
                                <?php else: ?>
                                    <span>· <a href="media.php?id=<?= (int) $item['id_media'] ?>">Tulis ulasan</a></span>
                                <?php endif; ?>
                                <?php if (!empty($item['completed_at'])): ?>
                                    <span>· Selesai: <?= formatDateIndo($item['completed_at']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="shelf-row-actions">
                            <form action="actions.php" method="post" class="inline-status-form">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="shelf_save">
                                <input type="hidden" name="id_media" value="<?= (int) $item['id_media'] ?>">
                                <input type="hidden" name="redirect" value="<?= e(shelfUrl()) ?>">
                                <select name="status" class="input-select sm" onchange="this.form.submit()" aria-label="Ubah Status">
                                    <option value="wishlist" <?= $item['status'] === 'wishlist' ? 'selected' : '' ?>>🔖 Wishlist</option>
                                    <option value="in_progress" <?= $item['status'] === 'in_progress' ? 'selected' : '' ?>>⏳ Sedang Dinikmati</option>
                                    <option value="completed" <?= $item['status'] === 'completed' ? 'selected' : '' ?>>✅ Selesai</option>
                                </select>
                            </form>

                            <form action="actions.php" method="post">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="shelf_remove">
                                <input type="hidden" name="id_media" value="<?= (int) $item['id_media'] ?>">
                                <input type="hidden" name="redirect" value="<?= e(shelfUrl()) ?>">
                                <button type="submit" class="btn btn-danger-ghost btn-sm" onclick="return confirm('Hapus <?= e($item['title']) ?> dari rak kamu?')">Hapus</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
