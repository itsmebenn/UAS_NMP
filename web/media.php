<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = requireDB();
ensureRatingsSynced($pdo);
$user = currentUser($pdo);

$mediaId = (int) ($_GET['id'] ?? 0);
if ($mediaId <= 0) {
    setFlash('error', 'Media tidak ditemukan.');
    header('Location: explore.php');
    exit;
}

// Ambil detail media + statistik rating live
$stmt = $pdo->prepare(
    'SELECT m.*,
            COALESCE(r.avg_r, m.avg_rating) AS live_avg_rating,
            COALESCE(r.cnt_r, m.rating_count) AS live_rating_count
     FROM media_items m
     LEFT JOIN (
         SELECT id_media, ROUND(AVG(rating), 2) AS avg_r, COUNT(*) AS cnt_r
         FROM reviews GROUP BY id_media
     ) r ON r.id_media = m.id
     WHERE m.id = ?
     LIMIT 1'
);
$stmt->execute([$mediaId]);
$media = $stmt->fetch();

if (!$media) {
    setFlash('error', 'Media yang kamu cari tidak ada atau telah dihapus.');
    header('Location: explore.php');
    exit;
}

$tMeta = mediaTypeMeta($media['type']);
$meta = decodeMetadata($media['metadata']);
$genres = getGenresForMediaIds($pdo, [$mediaId])[$mediaId] ?? [];
$fallback = fallbackCoverDataUri($media['type'], $media['title']);

// Status shelf milik user & jumlah total pemilik di shelf
$userShelf = null;
$userReview = null;
if ($user) {
    $shStmt = $pdo->prepare('SELECT status, created_at, completed_at FROM shelf WHERE id_user = ? AND id_media = ? LIMIT 1');
    $shStmt->execute([(int) $user['id'], $mediaId]);
    $userShelf = $shStmt->fetch() ?: null;

    $rvStmt = $pdo->prepare('SELECT id, rating, comment, updated_at FROM reviews WHERE id_user = ? AND id_media = ? LIMIT 1');
    $rvStmt->execute([(int) $user['id'], $mediaId]);
    $userReview = $rvStmt->fetch() ?: null;
}

// Statistik shelf global untuk media ini
$shelfStatStmt = $pdo->prepare('SELECT status, COUNT(*) AS cnt FROM shelf WHERE id_media = ? GROUP BY status');
$shelfStatStmt->execute([$mediaId]);
$shelfStats = ['wishlist' => 0, 'in_progress' => 0, 'completed' => 0];
foreach ($shelfStatStmt->fetchAll() as $row) {
    $shelfStats[$row['status']] = (int) $row['cnt'];
}
$totalInShelves = array_sum($shelfStats);

// Daftar ulasan komunitas + distribusi bintang
$reviewsStmt = $pdo->prepare(
    'SELECT rv.id, rv.id_user, rv.rating, rv.comment, rv.updated_at,
            u.username, u.name, u.avatar_url
     FROM reviews rv
     JOIN users u ON u.id = rv.id_user
     WHERE rv.id_media = ?
     ORDER BY rv.updated_at DESC, rv.id DESC'
);
$reviewsStmt->execute([$mediaId]);
$reviews = $reviewsStmt->fetchAll();

$starDist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
foreach ($reviews as $rv) {
    $rVal = (int) $rv['rating'];
    if (isset($starDist[$rVal])) {
        $starDist[$rVal]++;
    }
}
$reviewCount = count($reviews);

// Media terkait (berdasarkan genre yang sama)
$relatedMedia = [];
if (!empty($genres)) {
    $gIds = array_column($genres, 'id');
    $in = implode(',', array_fill(0, count($gIds), '?'));
    $relStmt = $pdo->prepare(
        "SELECT m.*,
                COUNT(DISTINCT gm.genre_id) AS shared_genres,
                COALESCE(r.avg_r, m.avg_rating) AS live_avg_rating,
                COALESCE(r.cnt_r, m.rating_count) AS live_rating_count
         FROM media_items m
         JOIN genres_media gm ON gm.media_items_id = m.id
         LEFT JOIN (
             SELECT id_media, ROUND(AVG(rating), 2) AS avg_r, COUNT(*) AS cnt_r
             FROM reviews GROUP BY id_media
         ) r ON r.id_media = m.id
         WHERE gm.genre_id IN ($in) AND m.id <> ?
         GROUP BY m.id
         ORDER BY shared_genres DESC, live_avg_rating DESC
         LIMIT 4"
    );
    $relStmt->execute(array_merge($gIds, [$mediaId]));
    $relatedMedia = $relStmt->fetchAll();
}
$relIds = array_column($relatedMedia, 'id');
$relGenresMap = getGenresForMediaIds($pdo, $relIds);
$relShelfMap = $user ? getUserShelfMap($pdo, (int) $user['id'], $relIds) : [];

// Siapkan daftar metadata terformat sesuai tipe
$metaRows = [];
if ($media['type'] === 'movie') {
    if (!empty($meta['duration_minutes'])) {
        $metaRows[] = ['Durasi', formatMinutes($meta['duration_minutes'])];
    }
    if (!empty($meta['age_rating'])) {
        $metaRows[] = ['Rating Usia', (string) $meta['age_rating']];
    }
    if (!empty($meta['studio'])) {
        $metaRows[] = ['Studio', (string) $meta['studio']];
    }
    if (!empty($meta['cast'])) {
        $metaRows[] = ['Pemeran', (string) $meta['cast']];
    }
} elseif ($media['type'] === 'book') {
    if (!empty($meta['publisher'])) {
        $metaRows[] = ['Penerbit', (string) $meta['publisher']];
    }
    if (!empty($meta['page_count'])) {
        $metaRows[] = ['Jumlah Halaman', (int) $meta['page_count'] . ' halaman'];
    }
    if (!empty($meta['isbn'])) {
        $metaRows[] = ['ISBN', (string) $meta['isbn']];
    }
} elseif ($media['type'] === 'music') {
    if (!empty($meta['duration_seconds'])) {
        $metaRows[] = ['Durasi Lagu', formatSeconds($meta['duration_seconds'])];
    }
    if (!empty($meta['record_label'])) {
        $metaRows[] = ['Label Rekaman', (string) $meta['record_label']];
    }
} elseif ($media['type'] === 'game') {
    if (!empty($meta['publisher'])) {
        $metaRows[] = ['Publisher', (string) $meta['publisher']];
    }
    if (!empty($meta['platform'])) {
        $metaRows[] = ['Platform', (string) $meta['platform']];
    }
    if (array_key_exists('estimated_hours', $meta) && $meta['estimated_hours'] !== null && $meta['estimated_hours'] !== '') {
        $hrs = (int) $meta['estimated_hours'];
        $metaRows[] = ['Estimasi Waktu Main', $hrs > 0 ? "~{$hrs} jam" : 'Multiplayer / Tanpa batas'];
    }
}

$pageTitle = $media['title'];
$activeNav = 'explore';
include __DIR__ . '/includes/header.php';
?>

<section class="detail-hero">
    <div class="detail-backdrop" style="background-image:url('<?= e($media['cover_url']) ?>');"></div>
    <div class="container detail-hero-inner">
        <div class="detail-cover-col">
            <div class="detail-cover <?= $media['type'] === 'game' ? 'cover-landscape' : ($media['type'] === 'music' ? 'cover-square' : '') ?>">
                <img
                    src="<?= e($media['cover_url']) ?>"
                    alt="<?= e($media['title']) ?>"
                    data-fallback="<?= e($fallback) ?>"
                    onerror="if(!this.dataset.fb){this.dataset.fb=1;this.src=this.dataset.fallback;}"
                >
            </div>

            <!-- Widget Aksi Rak -->
            <div class="card shelf-widget">
                <h4>Rak Pribadi</h4>
                <?php if ($user): ?>
                    <form action="actions.php" method="post" class="stack-sm">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="shelf_save">
                        <input type="hidden" name="id_media" value="<?= $mediaId ?>">
                        <input type="hidden" name="redirect" value="media.php?id=<?= $mediaId ?>">

                        <label for="shelf-status" class="sr-only">Status Rak</label>
                        <select id="shelf-status" name="status" class="input-select">
                            <option value="wishlist" <?= ($userShelf['status'] ?? '') === 'wishlist' ? 'selected' : '' ?>>🔖 Wishlist</option>
                            <option value="in_progress" <?= ($userShelf['status'] ?? '') === 'in_progress' ? 'selected' : '' ?>>⏳ Sedang Dinikmati</option>
                            <option value="completed" <?= ($userShelf['status'] ?? '') === 'completed' ? 'selected' : '' ?>>✅ Selesai</option>
                        </select>
                        <button type="submit" class="btn btn-primary btn-block">
                            <?= $userShelf ? 'Perbarui Status Rak' : '+ Tambahkan ke Rak' ?>
                        </button>
                    </form>

                    <?php if ($userShelf): ?>
                        <?php if (!empty($userShelf['completed_at'])): ?>
                            <p class="muted small" style="margin-top:0.5rem;">Selesai pada <?= formatDateIndo($userShelf['completed_at'], true) ?></p>
                        <?php endif; ?>
                        <form action="actions.php" method="post" style="margin-top:0.5rem;">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="shelf_remove">
                            <input type="hidden" name="id_media" value="<?= $mediaId ?>">
                            <input type="hidden" name="redirect" value="media.php?id=<?= $mediaId ?>">
                            <button type="submit" class="btn btn-danger-ghost btn-sm btn-block" onclick="return confirm('Hapus media ini dari rak kamu?')">Hapus dari Rak</button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="muted small">Masuk untuk menyimpan karya ini ke Wishlist, Sedang Dinikmati, atau Selesai.</p>
                    <a href="login.php" class="btn btn-primary btn-block btn-sm">Masuk Sekarang</a>
                <?php endif; ?>

                <div class="shelf-mini-stats">
                    <span>🔖 <?= $shelfStats['wishlist'] ?></span>
                    <span>⏳ <?= $shelfStats['in_progress'] ?></span>
                    <span>✅ <?= $shelfStats['completed'] ?></span>
                </div>
                <p class="muted small text-center"><?= $totalInShelves ?> anggota menyimpan di rak</p>
            </div>
        </div>

        <div class="detail-info-col">
            <div class="detail-badges">
                <span class="type-pill <?= e($tMeta['badge_class']) ?>"><?= $tMeta['icon'] ?> <?= e($tMeta['label']) ?></span>
                <span class="year-badge"><?= (int) $media['release_year'] ?></span>
                <?php if ($user): ?>
                    <a href="manage_media.php?edit=<?= $mediaId ?>" class="btn btn-ghost btn-xs" style="margin-left:auto;">✏️ Edit Media</a>
                <?php endif; ?>
            </div>

            <h1><?= e($media['title']) ?></h1>
            <p class="detail-creator"><?= e($tMeta['creator_lbl']) ?>: <strong><?= e($media['creator']) ?></strong></p>

            <div class="detail-rating-row">
                <div class="big-score">
                    <strong><?= (float) $media['live_avg_rating'] > 0 ? number_format((float) $media['live_avg_rating'], 2) : '—' ?></strong>
                    <span>/ 5.00</span>
                </div>
                <div>
                    <?= renderStars((float) $media['live_avg_rating'], false) ?>
                    <div class="muted small"><?= (int) $media['live_rating_count'] ?> ulasan komunitas</div>
                </div>
            </div>

            <?php if (!empty($genres)): ?>
                <div class="genre-tags" style="margin:1rem 0;">
                    <?php foreach ($genres as $g): ?>
                        <a href="explore.php?genre=<?= (int) $g['id'] ?>" class="genre-tag"><?= e($g['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <p class="detail-description"><?= nl2br(e($media['description'] ?: 'Belum ada sinopsis atau deskripsi untuk media ini.')) ?></p>

            <!-- Tautan Eksternal -->
            <div class="external-links">
                <?php if (!empty($meta['external_url'])): ?>
                    <a href="<?= e($meta['external_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
                        🔗 <?= e($tMeta['action_lbl']) ?>
                    </a>
                <?php endif; ?>
                <?php if (!empty($meta['trailer_url'])): ?>
                    <a href="<?= e($meta['trailer_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">
                        ▶️ Tonton Trailer
                    </a>
                <?php endif; ?>
            </div>

            <!-- Metadata Spesifik Tipe -->
            <?php if (!empty($metaRows)): ?>
                <div class="meta-grid card">
                    <?php foreach ($metaRows as [$label, $val]): ?>
                        <div class="meta-item">
                            <span class="meta-label"><?= e($label) ?></span>
                            <span class="meta-value"><?= e($val) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Bagian Rating & Ulasan -->
<section class="section">
    <div class="container detail-body-grid">
        <!-- Kolom Distribusi Rating & Form Ulasan -->
        <div class="stack-md">
            <div class="card">
                <h3>Distribusi Rating</h3>
                <div class="rating-bars">
                    <?php for ($s = 5; $s >= 1; $s--): ?>
                        <?php $pct = $reviewCount > 0 ? round(($starDist[$s] / $reviewCount) * 100) : 0; ?>
                        <div class="rating-bar-row">
                            <span><?= $s ?> ★</span>
                            <div class="bar-track"><div class="bar-fill" style="width:<?= $pct ?>%;"></div></div>
                            <span class="muted small"><?= $starDist[$s] ?></span>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="card">
                <h3><?= $userReview ? '✏️ Edit Ulasan Kamu' : '✍️ Tulis Ulasan' ?></h3>
                <?php if ($user): ?>
                    <form action="actions.php" method="post" class="stack-sm">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="review_save">
                        <input type="hidden" name="id_media" value="<?= $mediaId ?>">
                        <input type="hidden" name="redirect" value="media.php?id=<?= $mediaId ?>">

                        <div>
                            <label class="field-label">Rating Kamu</label>
                            <div class="star-picker" data-initial="<?= (int) ($userReview['rating'] ?? 5) ?>">
                                <?php $curRating = (int) ($userReview['rating'] ?? 5); ?>
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <label class="star-opt">
                                        <input type="radio" name="rating" value="<?= $i ?>" <?= $curRating === $i ? 'checked' : '' ?> required>
                                        <span data-value="<?= $i ?>">★</span>
                                    </label>
                                <?php endfor; ?>
                                <span class="star-picker-label"><?= $curRating ?>/5</span>
                            </div>
                        </div>

                        <div>
                            <label for="rev-comment" class="field-label">Komentar / Ulasan</label>
                            <textarea id="rev-comment" name="comment" rows="4" placeholder="Bagikan pendapatmu tentang karya ini..."><?= e($userReview['comment'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            <?= $userReview ? 'Simpan Perubahan Ulasan' : 'Publikasikan Ulasan' ?>
                        </button>
                    </form>

                    <?php if ($userReview): ?>
                        <form action="actions.php" method="post" style="margin-top:0.5rem;">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="review_delete">
                            <input type="hidden" name="id_media" value="<?= $mediaId ?>">
                            <input type="hidden" name="redirect" value="media.php?id=<?= $mediaId ?>">
                            <button type="submit" class="btn btn-danger-ghost btn-sm btn-block" onclick="return confirm('Hapus ulasan kamu untuk media ini?')">Hapus Ulasan</button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="muted">Masuk ke akun OmniShelf untuk memberi rating dan menulis ulasan.</p>
                    <a href="login.php" class="btn btn-primary btn-sm">Masuk untuk Mengulas</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Kolom Daftar Ulasan -->
        <div class="stack-md">
            <div class="section-head compact">
                <h2>Ulasan Komunitas (<?= $reviewCount ?>)</h2>
            </div>

            <?php if (empty($reviews)): ?>
                <div class="empty-state compact">
                    <div class="empty-icon">💬</div>
                    <h3>Belum ada ulasan</h3>
                    <p class="muted">Jadilah orang pertama yang mengulas <strong><?= e($media['title']) ?></strong>!</p>
                </div>
            <?php else: ?>
                <div class="stack-sm">
                    <?php foreach ($reviews as $rv): ?>
                        <article class="card review-item <?= ($user && (int) $user['id'] === (int) $rv['id_user']) ? 'is-own' : '' ?>">
                            <div class="review-item-head">
                                <a href="profile.php?id=<?= (int) $rv['id_user'] ?>" class="reviewer-link">
                                    <img src="<?= e(userAvatarUrl($rv)) ?>" alt="<?= e($rv['name']) ?>">
                                    <div>
                                        <strong><?= e($rv['name']) ?></strong>
                                        <span>@<?= e($rv['username']) ?> · <?= formatDateIndo($rv['updated_at'], true) ?></span>
                                    </div>
                                </a>
                                <?= renderStars((float) $rv['rating'], true) ?>
                            </div>
                            <p class="review-body"><?= nl2br(e($rv['comment'] ?: 'Memberikan rating tanpa komentar tambahan.')) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Media Terkait -->
<?php if (!empty($relatedMedia)): ?>
    <section class="section">
        <div class="container">
            <div class="section-head">
                <h2>✨ Mungkin Kamu Juga Suka</h2>
                <a href="explore.php?type=<?= e($media['type']) ?>" class="btn btn-ghost btn-sm">Lihat lainnya &rarr;</a>
            </div>
            <div class="media-grid">
                <?php foreach ($relatedMedia as $rm): ?>
                    <?= renderMediaCard($rm, $relGenresMap[(int) $rm['id']] ?? [], $relShelfMap[(int) $rm['id']] ?? null) ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
