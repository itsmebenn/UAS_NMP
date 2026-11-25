<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = requireDB();
ensureRatingsSynced($pdo);
$user = currentUser($pdo);

// 1. Statistik global
$stats = [
    'total_media'   => (int) $pdo->query('SELECT COUNT(*) FROM media_items')->fetchColumn(),
    'total_users'   => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'total_reviews' => (int) $pdo->query('SELECT COUNT(*) FROM reviews')->fetchColumn(),
    'total_shelf'   => (int) $pdo->query('SELECT COUNT(*) FROM shelf')->fetchColumn(),
    'total_genres'  => (int) $pdo->query('SELECT COUNT(*) FROM genres')->fetchColumn(),
];

$typeCountsRaw = $pdo->query('SELECT type, COUNT(*) AS cnt FROM media_items GROUP BY type')->fetchAll();
$typeCounts = ['movie' => 0, 'book' => 0, 'music' => 0, 'game' => 0];
foreach ($typeCountsRaw as $row) {
    $typeCounts[$row['type']] = (int) $row['cnt'];
}

// 2. Spotlight Hero: 1 item unggulan dengan rating tinggi & ulasan terbanyak
$spotlight = $pdo->query(
    'SELECT m.*,
            COALESCE(r.avg_r, m.avg_rating) AS live_avg_rating,
            COALESCE(r.cnt_r, m.rating_count) AS live_rating_count
     FROM media_items m
     LEFT JOIN (
         SELECT id_media, ROUND(AVG(rating), 2) AS avg_r, COUNT(*) AS cnt_r
         FROM reviews GROUP BY id_media
     ) r ON r.id_media = m.id
     ORDER BY live_rating_count DESC, live_avg_rating DESC, m.release_year DESC
     LIMIT 1'
)->fetch();

// 3. Top Rated (filter sesuai preferensi user jika login dan ada yg dimatikan, atau tampilkan semua)
$prefFilterNote = null;
$topWhere = '';
$topParams = [];
if ($user) {
    $enabledTypes = enabledTypesFromPreferences($user['preferences_decoded']);
    if (!empty($enabledTypes) && count($enabledTypes) < 4) {
        $in = implode(',', array_fill(0, count($enabledTypes), '?'));
        $topWhere = "WHERE m.type IN ($in)";
        $topParams = $enabledTypes;
        $labels = array_map(fn($t) => mediaTypeMeta($t)['label'], $enabledTypes);
        $prefFilterNote = 'Disesuaikan dengan preferensi kamu: ' . implode(', ', $labels);
    }
}

$topStmt = $pdo->prepare(
    "SELECT m.*,
            COALESCE(r.avg_r, m.avg_rating) AS live_avg_rating,
            COALESCE(r.cnt_r, m.rating_count) AS live_rating_count
     FROM media_items m
     LEFT JOIN (
         SELECT id_media, ROUND(AVG(rating), 2) AS avg_r, COUNT(*) AS cnt_r
         FROM reviews GROUP BY id_media
     ) r ON r.id_media = m.id
     $topWhere
     ORDER BY live_avg_rating DESC, live_rating_count DESC, m.release_year DESC
     LIMIT 8"
);
$topStmt->execute($topParams);
$topMedia = $topStmt->fetchAll();

// 4. Rilisan Terbaru (2025–2026+)
$latestMedia = $pdo->query(
    'SELECT m.*,
            COALESCE(r.avg_r, m.avg_rating) AS live_avg_rating,
            COALESCE(r.cnt_r, m.rating_count) AS live_rating_count
     FROM media_items m
     LEFT JOIN (
         SELECT id_media, ROUND(AVG(rating), 2) AS avg_r, COUNT(*) AS cnt_r
         FROM reviews GROUP BY id_media
     ) r ON r.id_media = m.id
     ORDER BY m.release_year DESC, live_avg_rating DESC, m.id DESC
     LIMIT 8'
)->fetchAll();

// Kumpulkan ID media untuk fetch genre & status shelf sekaligus (anti N+1)
$allIds = array_merge(
    $spotlight ? [(int) $spotlight['id']] : [],
    array_column($topMedia, 'id'),
    array_column($latestMedia, 'id')
);
$genresMap = getGenresForMediaIds($pdo, $allIds);
$shelfMap = $user ? getUserShelfMap($pdo, (int) $user['id'], $allIds) : [];

// 5. Genre Populer (Top 16 genre dengan jumlah media terbanyak)
$popularGenres = $pdo->query(
    'SELECT g.id, g.name, COUNT(gm.media_items_id) AS total_media
     FROM genres g
     LEFT JOIN genres_media gm ON gm.genre_id = g.id
     GROUP BY g.id, g.name
     ORDER BY total_media DESC, g.name ASC
     LIMIT 16'
)->fetchAll();

// 6. Ulasan Komunitas Terbaru
$recentReviews = $pdo->query(
    'SELECT rv.id, rv.rating, rv.comment, rv.updated_at,
            u.id AS user_id, u.username, u.name AS user_name, u.avatar_url,
            m.id AS media_id, m.title AS media_title, m.type AS media_type, m.cover_url AS media_cover, m.release_year
     FROM reviews rv
     JOIN users u ON u.id = rv.id_user
     JOIN media_items m ON m.id = rv.id_media
     ORDER BY rv.updated_at DESC, rv.id DESC
     LIMIT 6'
)->fetchAll();

$pageTitle = 'Beranda';
$activeNav = 'home';
include __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow">✨ Rak Media Terpadu · Film, Buku, Musik & Game</span>
            <h1>Kelola semua karya favoritmu di <span class="gradient-text">OmniShelf</span></h1>
            <p class="hero-lead">
                Jelajahi <strong><?= $stats['total_media'] ?></strong> koleksi kurasi lintas media, susun rak pribadimu dari Wishlist hingga Selesai, tulis ulasan, dan ikuti selera teman-temanmu.
            </p>
            <div class="hero-actions">
                <a href="explore.php" class="btn btn-primary btn-lg">Jelajahi Katalog</a>
                <?php if ($user): ?>
                    <a href="shelf.php" class="btn btn-outline btn-lg">Buka Rak Saya</a>
                <?php else: ?>
                    <a href="register.php" class="btn btn-outline btn-lg">Buat Akun Gratis</a>
                <?php endif; ?>
            </div>

            <div class="stats-strip">
                <div class="stat-mini">
                    <strong><?= $stats['total_media'] ?></strong>
                    <span>Total Media</span>
                </div>
                <div class="stat-mini">
                    <strong><?= $stats['total_reviews'] ?></strong>
                    <span>Ulasan</span>
                </div>
                <div class="stat-mini">
                    <strong><?= $stats['total_shelf'] ?></strong>
                    <span>Item di Rak</span>
                </div>
                <div class="stat-mini">
                    <strong><?= $stats['total_users'] ?></strong>
                    <span>Anggota</span>
                </div>
            </div>
        </div>

        <?php if ($spotlight): ?>
            <?php
            $spMeta = mediaTypeMeta($spotlight['type']);
            $spGenres = $genresMap[(int) $spotlight['id']] ?? [];
            $spFallback = fallbackCoverDataUri($spotlight['type'], $spotlight['title']);
            ?>
            <div class="spotlight-card">
                <div class="spotlight-label">🔥 Sorotan Komunitas</div>
                <div class="spotlight-inner">
                    <a href="media.php?id=<?= (int) $spotlight['id'] ?>" class="spotlight-poster">
                        <img
                            src="<?= e($spotlight['cover_url']) ?>"
                            alt="<?= e($spotlight['title']) ?>"
                            data-fallback="<?= e($spFallback) ?>"
                            onerror="if(!this.dataset.fb){this.dataset.fb=1;this.src=this.dataset.fallback;}"
                        >
                    </a>
                    <div class="spotlight-info">
                        <span class="type-pill <?= e($spMeta['badge_class']) ?>">
                            <?= $spMeta['icon'] ?> <?= e($spMeta['label']) ?> · <?= (int) $spotlight['release_year'] ?>
                        </span>
                        <h2><a href="media.php?id=<?= (int) $spotlight['id'] ?>"><?= e($spotlight['title']) ?></a></h2>
                        <p class="muted"><?= e($spMeta['creator_lbl']) ?>: <?= e($spotlight['creator']) ?></p>
                        <div class="spotlight-rating">
                            <?= renderStars((float) $spotlight['live_avg_rating'], true) ?>
                            <span class="muted">(<?= (int) $spotlight['live_rating_count'] ?> ulasan)</span>
                        </div>
                        <p class="spotlight-desc"><?= e(mb_strimwidth((string) $spotlight['description'], 0, 170, '...')) ?></p>
                        <div class="genre-tags compact">
                            <?php foreach (array_slice($spGenres, 0, 4) as $g): ?>
                                <a href="explore.php?genre=<?= (int) $g['id'] ?>" class="genre-tag"><?= e($g['name']) ?></a>
                            <?php endforeach; ?>
                        </div>
                        <a href="media.php?id=<?= (int) $spotlight['id'] ?>" class="btn btn-primary btn-sm" style="margin-top:0.85rem;">Lihat Detail &rarr;</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Kategori Media -->
<section class="section">
    <div class="container">
        <div class="category-grid">
            <?php foreach (['movie', 'book', 'music', 'game'] as $t): ?>
                <?php $m = mediaTypeMeta($t); ?>
                <a href="explore.php?type=<?= $t ?>" class="category-card cat-<?= $t ?>">
                    <span class="cat-icon"><?= $m['icon'] ?></span>
                    <div>
                        <h3><?= e($m['label']) ?></h3>
                        <p><?= $typeCounts[$t] ?> koleksi tersedia</p>
                    </div>
                    <span class="cat-arrow">&rarr;</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Top Rated -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>⭐ Rating Tertinggi</h2>
                <?php if ($prefFilterNote): ?>
                    <p class="muted"><?= e($prefFilterNote) ?> · <a href="profile.php?id=<?= (int) $user['id'] ?>&tab=settings">Ubah preferensi</a></p>
                <?php else: ?>
                    <p class="muted">Karya dengan skor terbaik berdasarkan ulasan komunitas OmniShelf</p>
                <?php endif; ?>
            </div>
            <a href="explore.php?sort=rating" class="btn btn-ghost btn-sm">Lihat Semua &rarr;</a>
        </div>

        <div class="media-grid">
            <?php foreach ($topMedia as $item): ?>
                <?= renderMediaCard($item, $genresMap[(int) $item['id']] ?? [], $shelfMap[(int) $item['id']] ?? null) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Rilisan Terbaru -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>🚀 Rilisan Terbaru (2025–2026)</h2>
                <p class="muted">Film, buku, lagu hits, dan game terbaru di katalog OmniShelf</p>
            </div>
            <a href="explore.php?sort=newest" class="btn btn-ghost btn-sm">Lihat Semua &rarr;</a>
        </div>

        <div class="media-grid">
            <?php foreach ($latestMedia as $item): ?>
                <?= renderMediaCard($item, $genresMap[(int) $item['id']] ?? [], $shelfMap[(int) $item['id']] ?? null) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Jelajahi Genre -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>🏷️ Jelajahi Berdasarkan Genre</h2>
                <p class="muted">Tersedia <?= $stats['total_genres'] ?> genre lintas kategori media</p>
            </div>
            <a href="explore.php" class="btn btn-ghost btn-sm">Semua Genre &rarr;</a>
        </div>
        <div class="genre-cloud">
            <?php foreach ($popularGenres as $g): ?>
                <a href="explore.php?genre=<?= (int) $g['id'] ?>" class="genre-chip">
                    <span><?= e($g['name']) ?></span>
                    <small><?= (int) $g['total_media'] ?></small>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Ulasan Komunitas Terbaru -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>💬 Ulasan Komunitas Terbaru</h2>
                <p class="muted">Pendapat jujur dari para anggota OmniShelf</p>
            </div>
            <a href="community.php" class="btn btn-ghost btn-sm">Buka Feed Komunitas &rarr;</a>
        </div>

        <div class="reviews-grid">
            <?php foreach ($recentReviews as $rv): ?>
                <?php
                $tm = mediaTypeMeta($rv['media_type']);
                $fb = fallbackCoverDataUri($rv['media_type'], $rv['media_title']);
                ?>
                <article class="review-showcase-card">
                    <div class="review-showcase-head">
                        <a href="profile.php?id=<?= (int) $rv['user_id'] ?>" class="reviewer-link">
                            <img src="<?= e(userAvatarUrl(['name' => $rv['user_name'], 'avatar_url' => $rv['avatar_url']])) ?>" alt="<?= e($rv['user_name']) ?>">
                            <div>
                                <strong><?= e($rv['user_name']) ?></strong>
                                <span>@<?= e($rv['username']) ?></span>
                            </div>
                        </a>
                        <?= renderStars((float) $rv['rating'], false) ?>
                    </div>
                    <a href="media.php?id=<?= (int) $rv['media_id'] ?>" class="review-media-mini">
                        <img src="<?= e($rv['media_cover']) ?>" alt="<?= e($rv['media_title']) ?>" data-fallback="<?= e($fb) ?>" onerror="if(!this.dataset.fb){this.dataset.fb=1;this.src=this.dataset.fallback;}">
                        <div>
                            <span class="type-pill sm <?= e($tm['badge_class']) ?>"><?= $tm['icon'] ?> <?= e($tm['label']) ?></span>
                            <h4><?= e($rv['media_title']) ?> <small>(<?= (int) $rv['release_year'] ?>)</small></h4>
                        </div>
                    </a>
                    <p class="review-quote">“<?= e($rv['comment'] ?: 'Memberikan rating tanpa komentar.') ?>”</p>
                    <div class="review-showcase-foot">
                        <span class="muted"><?= formatDateIndo($rv['updated_at'], true) ?></span>
                        <a href="media.php?id=<?= (int) $rv['media_id'] ?>">Baca selengkapnya &rarr;</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
