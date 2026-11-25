<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = requireDB();
ensureRatingsSynced($pdo);
$authUser = currentUser($pdo);

$profileId = (int) ($_GET['id'] ?? ($authUser['id'] ?? 0));
if ($profileId <= 0) {
    header('Location: community.php');
    exit;
}

$uStmt = $pdo->prepare(
    'SELECT u.id, u.username, u.name, u.email, u.avatar_url, u.bio, u.preferences, u.created_at,
            (SELECT COUNT(*) FROM followers f WHERE f.id_user2 = u.id) AS followers_count,
            (SELECT COUNT(*) FROM followers f WHERE f.id_user1 = u.id) AS following_count
     FROM users u
     WHERE u.id = ?
     LIMIT 1'
);
$uStmt->execute([$profileId]);
$profile = $uStmt->fetch();

if (!$profile) {
    setFlash('error', 'Profil pengguna tidak ditemukan.');
    header('Location: community.php');
    exit;
}

$isOwn = $authUser && (int) $authUser['id'] === (int) $profile['id'];
$isFollowing = false;
if ($authUser && !$isOwn) {
    $fChk = $pdo->prepare('SELECT 1 FROM followers WHERE id_user1 = ? AND id_user2 = ?');
    $fChk->execute([(int) $authUser['id'], $profileId]);
    $isFollowing = (bool) $fChk->fetchColumn();
}

$prefs = decodePreferences($profile['preferences']);
$enabledTypes = enabledTypesFromPreferences($prefs);

$tab = trim((string) ($_GET['tab'] ?? 'shelf'));
$validTabs = $isOwn ? ['shelf', 'reviews', 'followers', 'following', 'settings'] : ['shelf', 'reviews', 'followers', 'following'];
if (!in_array($tab, $validTabs, true)) {
    $tab = 'shelf';
}

// Hitung ringkasan rak
$shStatsStmt = $pdo->prepare('SELECT status, COUNT(*) AS cnt FROM shelf WHERE id_user = ? GROUP BY status');
$shStatsStmt->execute([$profileId]);
$shStats = ['wishlist' => 0, 'in_progress' => 0, 'completed' => 0];
foreach ($shStatsStmt->fetchAll() as $row) {
    $shStats[$row['status']] = (int) $row['cnt'];
}
$totalShelf = array_sum($shStats);

$rvCountStmt = $pdo->prepare('SELECT COUNT(*) FROM reviews WHERE id_user = ?');
$rvCountStmt->execute([$profileId]);
$totalReviews = (int) $rvCountStmt->fetchColumn();

// Data sesuai tab aktif
$shelfItems = [];
$userReviews = [];
$followList = [];

if ($tab === 'shelf') {
    $sStmt = $pdo->prepare(
        'SELECT s.status, s.completed_at, m.*,
                COALESCE(r.avg_r, m.avg_rating) AS live_avg_rating,
                COALESCE(r.cnt_r, m.rating_count) AS live_rating_count
         FROM shelf s
         JOIN media_items m ON m.id = s.id_media
         LEFT JOIN (
             SELECT id_media, ROUND(AVG(rating), 2) AS avg_r, COUNT(*) AS cnt_r
             FROM reviews GROUP BY id_media
         ) r ON r.id_media = m.id
         WHERE s.id_user = ?
         ORDER BY FIELD(s.status, "in_progress", "wishlist", "completed"), s.completed_at DESC, s.created_at DESC'
    );
    $sStmt->execute([$profileId]);
    $shelfItems = $sStmt->fetchAll();
    $genresMap = getGenresForMediaIds($pdo, array_column($shelfItems, 'id'));
} elseif ($tab === 'reviews') {
    $rStmt = $pdo->prepare(
        'SELECT rv.id, rv.rating, rv.comment, rv.updated_at,
                m.id AS media_id, m.title AS media_title, m.type AS media_type, m.cover_url AS media_cover, m.release_year
         FROM reviews rv
         JOIN media_items m ON m.id = rv.id_media
         WHERE rv.id_user = ?
         ORDER BY rv.updated_at DESC, rv.id DESC'
    );
    $rStmt->execute([$profileId]);
    $userReviews = $rStmt->fetchAll();
} elseif ($tab === 'followers') {
    $flStmt = $pdo->prepare(
        'SELECT u.id, u.username, u.name, u.avatar_url, u.bio, f.created_at AS followed_at
         FROM followers f
         JOIN users u ON u.id = f.id_user1
         WHERE f.id_user2 = ?
         ORDER BY f.created_at DESC'
    );
    $flStmt->execute([$profileId]);
    $followList = $flStmt->fetchAll();
} elseif ($tab === 'following') {
    $flStmt = $pdo->prepare(
        'SELECT u.id, u.username, u.name, u.avatar_url, u.bio, f.created_at AS followed_at
         FROM followers f
         JOIN users u ON u.id = f.id_user2
         WHERE f.id_user1 = ?
         ORDER BY f.created_at DESC'
    );
    $flStmt->execute([$profileId]);
    $followList = $flStmt->fetchAll();
}

$pageTitle = $profile['name'] . ' (@' . $profile['username'] . ')';
$activeNav = $isOwn ? 'profile' : 'community';
include __DIR__ . '/includes/header.php';
?>

<section class="profile-banner">
    <div class="container">
        <div class="profile-card card">
            <img src="<?= e(userAvatarUrl($profile)) ?>" alt="<?= e($profile['name']) ?>" class="profile-avatar">
            <div class="profile-info">
                <div class="profile-title-row">
                    <div>
                        <h1><?= e($profile['name']) ?></h1>
                        <p class="muted">@<?= e($profile['username']) ?> · Bergabung <?= formatDateIndo($profile['created_at']) ?></p>
                    </div>
                    <?php if ($isOwn): ?>
                        <a href="profile.php?id=<?= $profileId ?>&tab=settings" class="btn btn-outline btn-sm">⚙️ Edit Profil</a>
                    <?php elseif ($authUser): ?>
                        <form action="actions.php" method="post">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="toggle_follow">
                            <input type="hidden" name="target_user_id" value="<?= $profileId ?>">
                            <input type="hidden" name="redirect" value="profile.php?id=<?= $profileId ?>&tab=<?= e($tab) ?>">
                            <button type="submit" class="btn <?= $isFollowing ? 'btn-outline' : 'btn-primary' ?>">
                                <?= $isFollowing ? 'Mengikuti ✓' : '+ Ikuti' ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <p class="profile-bio"><?= e($profile['bio'] ?: 'Belum menambahkan bio.') ?></p>

                <div class="pref-icons">
                    <span class="muted small">Preferensi Media:</span>
                    <?php foreach ($enabledTypes as $pt): ?>
                        <?php $pm = mediaTypeMeta($pt); ?>
                        <span class="type-pill xs <?= e($pm['badge_class']) ?>"><?= $pm['icon'] ?> <?= e($pm['label']) ?></span>
                    <?php endforeach; ?>
                </div>

                <div class="profile-stats">
                    <span><strong><?= $totalShelf ?></strong> di Rak (✅ <?= $shStats['completed'] ?> · ⏳ <?= $shStats['in_progress'] ?> · 🔖 <?= $shStats['wishlist'] ?>)</span>
                    <span><strong><?= $totalReviews ?></strong> Ulasan</span>
                    <a href="profile.php?id=<?= $profileId ?>&tab=followers"><strong><?= (int) $profile['followers_count'] ?></strong> Pengikut</a>
                    <a href="profile.php?id=<?= $profileId ?>&tab=following"><strong><?= (int) $profile['following_count'] ?></strong> Mengikuti</a>
                </div>
            </div>
        </div>

        <div class="pill-tabs" style="margin-top:1.25rem;">
            <a href="profile.php?id=<?= $profileId ?>&tab=shelf" class="pill-tab <?= $tab === 'shelf' ? 'active' : '' ?>">📚 Rak (<?= $totalShelf ?>)</a>
            <a href="profile.php?id=<?= $profileId ?>&tab=reviews" class="pill-tab <?= $tab === 'reviews' ? 'active' : '' ?>">💬 Ulasan (<?= $totalReviews ?>)</a>
            <a href="profile.php?id=<?= $profileId ?>&tab=followers" class="pill-tab <?= $tab === 'followers' ? 'active' : '' ?>">Pengikut (<?= (int) $profile['followers_count'] ?>)</a>
            <a href="profile.php?id=<?= $profileId ?>&tab=following" class="pill-tab <?= $tab === 'following' ? 'active' : '' ?>">Mengikuti (<?= (int) $profile['following_count'] ?>)</a>
            <?php if ($isOwn): ?>
                <a href="profile.php?id=<?= $profileId ?>&tab=settings" class="pill-tab <?= $tab === 'settings' ? 'active' : '' ?>">⚙️ Pengaturan Profil</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if ($tab === 'shelf'): ?>
            <?php if (empty($shelfItems)): ?>
                <div class="empty-state compact">
                    <p class="muted">Rak pengguna ini masih kosong.</p>
                </div>
            <?php else: ?>
                <div class="media-grid">
                    <?php foreach ($shelfItems as $item): ?>
                        <?= renderMediaCard($item, $genresMap[(int) $item['id']] ?? [], $item['status']) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php elseif ($tab === 'reviews'): ?>
            <?php if (empty($userReviews)): ?>
                <div class="empty-state compact">
                    <p class="muted">Belum ada ulasan yang ditulis.</p>
                </div>
            <?php else: ?>
                <div class="reviews-grid">
                    <?php foreach ($userReviews as $rv): ?>
                        <?php
                        $tm = mediaTypeMeta($rv['media_type']);
                        $fb = fallbackCoverDataUri($rv['media_type'], $rv['media_title']);
                        ?>
                        <article class="card review-showcase-card">
                            <a href="media.php?id=<?= (int) $rv['media_id'] ?>" class="review-media-mini">
                                <img src="<?= e($rv['media_cover']) ?>" alt="<?= e($rv['media_title']) ?>" data-fallback="<?= e($fb) ?>" onerror="if(!this.dataset.fb){this.dataset.fb=1;this.src=this.dataset.fallback;}">
                                <div>
                                    <span class="type-pill xs <?= e($tm['badge_class']) ?>"><?= $tm['icon'] ?> <?= e($tm['label']) ?></span>
                                    <h4><?= e($rv['media_title']) ?> <small>(<?= (int) $rv['release_year'] ?>)</small></h4>
                                    <?= renderStars((float) $rv['rating'], true) ?>
                                </div>
                            </a>
                            <p class="review-quote">“<?= e($rv['comment'] ?: 'Memberikan rating tanpa komentar.') ?>”</p>
                            <div class="review-showcase-foot">
                                <span class="muted"><?= formatDateIndo($rv['updated_at'], true) ?></span>
                                <a href="media.php?id=<?= (int) $rv['media_id'] ?>">Lihat Media &rarr;</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php elseif ($tab === 'followers' || $tab === 'following'): ?>
            <?php if (empty($followList)): ?>
                <div class="empty-state compact">
                    <p class="muted"><?= $tab === 'followers' ? 'Belum memiliki pengikut.' : 'Belum mengikuti siapa pun.' ?></p>
                </div>
            <?php else: ?>
                <div class="users-grid">
                    <?php foreach ($followList as $fu): ?>
                        <article class="card user-card">
                            <a href="profile.php?id=<?= (int) $fu['id'] ?>" class="reviewer-link">
                                <img src="<?= e(userAvatarUrl($fu)) ?>" alt="<?= e($fu['name']) ?>" class="avatar-lg">
                                <div>
                                    <strong><?= e($fu['name']) ?></strong>
                                    <span>@<?= e($fu['username']) ?></span>
                                </div>
                            </a>
                            <p class="user-card-bio"><?= e($fu['bio'] ?: 'Anggota OmniShelf') ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php elseif ($tab === 'settings' && $isOwn): ?>
            <div class="card form-card-md">
                <h2>⚙️ Pengaturan Profil & Preferensi Media</h2>
                <p class="muted">Preferensi media menentukan rekomendasi pada halaman Beranda dan filter "Sesuai Preferensi Saya".</p>
                <form action="actions.php" method="post" class="stack-md" style="margin-top:1.25rem;">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="profile_update">
                    <input type="hidden" name="redirect" value="profile.php?id=<?= $profileId ?>&tab=settings">

                    <div class="form-group">
                        <label for="p-name">Nama Lengkap</label>
                        <input id="p-name" type="text" name="name" value="<?= e($profile['name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="p-avatar">URL Avatar (opsional)</label>
                        <input id="p-avatar" type="url" name="avatar_url" value="<?= e($profile['avatar_url'] ?? '') ?>" placeholder="https://...">
                    </div>

                    <div class="form-group">
                        <label for="p-bio">Bio Singkat</label>
                        <textarea id="p-bio" name="bio" rows="3" placeholder="Ceritakan minat film, buku, musik, atau game kamu..."><?= e($profile['bio'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Preferensi Kategori Media</label>
                        <div class="pref-checkbox-grid">
                            <label class="checkbox-card">
                                <input type="checkbox" name="pref_movie" <?= !empty($prefs['isMovieEnabled']) ? 'checked' : '' ?>>
                                <span>🎬 Film</span>
                            </label>
                            <label class="checkbox-card">
                                <input type="checkbox" name="pref_book" <?= !empty($prefs['isBooksEnabled']) ? 'checked' : '' ?>>
                                <span>📚 Buku</span>
                            </label>
                            <label class="checkbox-card">
                                <input type="checkbox" name="pref_music" <?= !empty($prefs['isMusicEnabled']) ? 'checked' : '' ?>>
                                <span>🎵 Musik</span>
                            </label>
                            <label class="checkbox-card">
                                <input type="checkbox" name="pref_game" <?= !empty($prefs['isGameEnabled']) ? 'checked' : '' ?>>
                                <span>🎮 Game</span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
