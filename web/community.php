<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = requireDB();
ensureRatingsSynced($pdo);
$user = currentUser($pdo);

$feedScope = ($_GET['feed'] ?? 'global') === 'following' && $user ? 'following' : 'global';
$qUser = trim((string) ($_GET['u'] ?? ''));

// Daftar ID yang diikuti user login
$followingIds = [];
if ($user) {
    $fStmt = $pdo->prepare('SELECT id_user2 FROM followers WHERE id_user1 = ?');
    $fStmt->execute([(int) $user['id']]);
    $followingIds = array_map('intval', $fStmt->fetchAll(PDO::FETCH_COLUMN));
}

// Daftar anggota komunitas
$uWhere = '';
$uParams = [];
if ($qUser !== '') {
    $uWhere = 'WHERE u.name LIKE ? OR u.username LIKE ? OR u.bio LIKE ?';
    $like = '%' . $qUser . '%';
    $uParams = [$like, $like, $like];
}
$uStmt = $pdo->prepare(
    "SELECT u.id, u.username, u.name, u.avatar_url, u.bio, u.preferences, u.created_at,
            (SELECT COUNT(*) FROM followers f WHERE f.id_user2 = u.id) AS followers_count,
            (SELECT COUNT(*) FROM followers f WHERE f.id_user1 = u.id) AS following_count,
            (SELECT COUNT(*) FROM shelf s WHERE s.id_user = u.id) AS shelf_count,
            (SELECT COUNT(*) FROM reviews r WHERE r.id_user = u.id) AS reviews_count
     FROM users u
     $uWhere
     ORDER BY followers_count DESC, reviews_count DESC, u.id ASC"
);
$uStmt->execute($uParams);
$members = $uStmt->fetchAll();

// Aktivitas Komunitas (Ulasan terbaru & Item baru selesai)
$feedReviews = [];
$feedCompleted = [];

if ($feedScope === 'following') {
    if (!empty($followingIds)) {
        $in = implode(',', array_fill(0, count($followingIds), '?'));
        $rvStmt = $pdo->prepare(
            "SELECT rv.id, rv.rating, rv.comment, rv.updated_at,
                    u.id AS user_id, u.username, u.name AS user_name, u.avatar_url,
                    m.id AS media_id, m.title AS media_title, m.type AS media_type, m.cover_url AS media_cover, m.release_year
             FROM reviews rv
             JOIN users u ON u.id = rv.id_user
             JOIN media_items m ON m.id = rv.id_media
             WHERE rv.id_user IN ($in)
             ORDER BY rv.updated_at DESC, rv.id DESC
             LIMIT 12"
        );
        $rvStmt->execute($followingIds);
        $feedReviews = $rvStmt->fetchAll();

        $shStmt = $pdo->prepare(
            "SELECT s.completed_at, s.created_at,
                    u.id AS user_id, u.username, u.name AS user_name, u.avatar_url,
                    m.id AS media_id, m.title AS media_title, m.type AS media_type, m.cover_url AS media_cover
             FROM shelf s
             JOIN users u ON u.id = s.id_user
             JOIN media_items m ON m.id = s.id_media
             WHERE s.status = 'completed' AND s.id_user IN ($in)
             ORDER BY s.completed_at DESC, s.created_at DESC
             LIMIT 10"
        );
        $shStmt->execute($followingIds);
        $feedCompleted = $shStmt->fetchAll();
    }
} else {
    $feedReviews = $pdo->query(
        'SELECT rv.id, rv.rating, rv.comment, rv.updated_at,
                u.id AS user_id, u.username, u.name AS user_name, u.avatar_url,
                m.id AS media_id, m.title AS media_title, m.type AS media_type, m.cover_url AS media_cover, m.release_year
         FROM reviews rv
         JOIN users u ON u.id = rv.id_user
         JOIN media_items m ON m.id = rv.id_media
         ORDER BY rv.updated_at DESC, rv.id DESC
         LIMIT 12'
    )->fetchAll();

    $feedCompleted = $pdo->query(
        "SELECT s.completed_at, s.created_at,
                u.id AS user_id, u.username, u.name AS user_name, u.avatar_url,
                m.id AS media_id, m.title AS media_title, m.type AS media_type, m.cover_url AS media_cover
         FROM shelf s
         JOIN users u ON u.id = s.id_user
         JOIN media_items m ON m.id = s.id_media
         WHERE s.status = 'completed'
         ORDER BY s.completed_at DESC, s.created_at DESC
         LIMIT 10"
    )->fetchAll();
}

$pageTitle = 'Komunitas';
$activeNav = 'community';
include __DIR__ . '/includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="page-header-row">
            <div>
                <h1>👥 Komunitas OmniShelf</h1>
                <p class="muted">Temukan anggota dengan selera serupa, ikuti mereka, dan pantau ulasan terbaru.</p>
            </div>
            <form action="community.php" method="get" class="inline-search">
                <?php if ($feedScope === 'following'): ?>
                    <input type="hidden" name="feed" value="following">
                <?php endif; ?>
                <input type="search" name="u" value="<?= e($qUser) ?>" placeholder="Cari anggota...">
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            </form>
        </div>

        <div class="pill-tabs" style="margin-top:1rem;">
            <a href="community.php?feed=global<?= $qUser ? '&u=' . urlencode($qUser) : '' ?>" class="pill-tab <?= $feedScope === 'global' ? 'active' : '' ?>">🌐 Semua Aktivitas</a>
            <?php if ($user): ?>
                <a href="community.php?feed=following<?= $qUser ? '&u=' . urlencode($qUser) : '' ?>" class="pill-tab <?= $feedScope === 'following' ? 'active' : '' ?>">🤝 Mengikuti (<?= count($followingIds) ?>)</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Direktori Anggota -->
<section class="section">
    <div class="container">
        <div class="section-head compact">
            <h2>Anggota Komunitas (<?= count($members) ?>)</h2>
        </div>

        <?php if (empty($members)): ?>
            <div class="empty-state compact">
                <p class="muted">Tidak ada anggota yang cocok dengan pencarian "<?= e($qUser) ?>".</p>
                <a href="community.php" class="btn btn-ghost btn-sm">Reset Pencarian</a>
            </div>
        <?php else: ?>
            <div class="users-grid">
                <?php foreach ($members as $m): ?>
                    <?php
                    $isMe = $user && (int) $user['id'] === (int) $m['id'];
                    $isFollowing = in_array((int) $m['id'], $followingIds, true);
                    $mPrefs = enabledTypesFromPreferences(decodePreferences($m['preferences']));
                    ?>
                    <article class="card user-card">
                        <div class="user-card-head">
                            <a href="profile.php?id=<?= (int) $m['id'] ?>" class="reviewer-link">
                                <img src="<?= e(userAvatarUrl($m)) ?>" alt="<?= e($m['name']) ?>" class="avatar-lg">
                                <div>
                                    <strong><?= e($m['name']) ?></strong>
                                    <span>@<?= e($m['username']) ?></span>
                                </div>
                            </a>
                            <?php if ($user && !$isMe): ?>
                                <form action="actions.php" method="post">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="toggle_follow">
                                    <input type="hidden" name="target_user_id" value="<?= (int) $m['id'] ?>">
                                    <input type="hidden" name="redirect" value="community.php?feed=<?= e($feedScope) ?>">
                                    <button type="submit" class="btn btn-sm <?= $isFollowing ? 'btn-outline' : 'btn-primary' ?>">
                                        <?= $isFollowing ? 'Mengikuti ✓' : '+ Ikuti' ?>
                                    </button>
                                </form>
                            <?php elseif ($isMe): ?>
                                <span class="badge-you">Kamu</span>
                            <?php endif; ?>
                        </div>

                        <p class="user-card-bio"><?= e($m['bio'] ?: 'Belum menulis bio.') ?></p>

                        <div class="pref-icons">
                            <?php foreach ($mPrefs as $pt): ?>
                                <?php $pm = mediaTypeMeta($pt); ?>
                                <span class="type-pill xs <?= e($pm['badge_class']) ?>"><?= $pm['icon'] ?> <?= e($pm['label']) ?></span>
                            <?php endforeach; ?>
                        </div>

                        <div class="user-card-stats">
                            <div><strong><?= (int) $m['shelf_count'] ?></strong><span>Rak</span></div>
                            <div><strong><?= (int) $m['reviews_count'] ?></strong><span>Ulasan</span></div>
                            <div><strong><?= (int) $m['followers_count'] ?></strong><span>Pengikut</span></div>
                            <div><strong><?= (int) $m['following_count'] ?></strong><span>Mengikuti</span></div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Feed Aktivitas -->
<section class="section">
    <div class="container community-feed-grid">
        <div>
            <div class="section-head compact">
                <h2>💬 <?= $feedScope === 'following' ? 'Ulasan dari yang Kamu Ikuti' : 'Ulasan Terbaru Komunitas' ?></h2>
            </div>

            <?php if (empty($feedReviews)): ?>
                <div class="empty-state compact">
                    <p class="muted">
                        <?= $feedScope === 'following'
                            ? 'Belum ada ulasan dari akun yang kamu ikuti. Coba ikuti beberapa anggota di atas!'
                            : 'Belum ada ulasan yang ditulis.' ?>
                    </p>
                </div>
            <?php else: ?>
                <div class="stack-sm">
                    <?php foreach ($feedReviews as $rv): ?>
                        <?php
                        $tm = mediaTypeMeta($rv['media_type']);
                        $fb = fallbackCoverDataUri($rv['media_type'], $rv['media_title']);
                        ?>
                        <article class="card review-showcase-card">
                            <div class="review-showcase-head">
                                <a href="profile.php?id=<?= (int) $rv['user_id'] ?>" class="reviewer-link">
                                    <img src="<?= e(userAvatarUrl(['name' => $rv['user_name'], 'avatar_url' => $rv['avatar_url']])) ?>" alt="<?= e($rv['user_name']) ?>">
                                    <div>
                                        <strong><?= e($rv['user_name']) ?></strong>
                                        <span>@<?= e($rv['username']) ?> · <?= formatDateIndo($rv['updated_at'], true) ?></span>
                                    </div>
                                </a>
                                <?= renderStars((float) $rv['rating'], true) ?>
                            </div>
                            <a href="media.php?id=<?= (int) $rv['media_id'] ?>" class="review-media-mini">
                                <img src="<?= e($rv['media_cover']) ?>" alt="<?= e($rv['media_title']) ?>" data-fallback="<?= e($fb) ?>" onerror="if(!this.dataset.fb){this.dataset.fb=1;this.src=this.dataset.fallback;}">
                                <div>
                                    <span class="type-pill xs <?= e($tm['badge_class']) ?>"><?= $tm['icon'] ?> <?= e($tm['label']) ?></span>
                                    <h4><?= e($rv['media_title']) ?> <small>(<?= (int) $rv['release_year'] ?>)</small></h4>
                                </div>
                            </a>
                            <p class="review-quote">“<?= e($rv['comment'] ?: 'Memberikan rating tanpa komentar.') ?>”</p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <aside>
            <div class="section-head compact">
                <h2>✅ Baru Diselesaikan</h2>
            </div>
            <?php if (empty($feedCompleted)): ?>
                <div class="empty-state compact">
                    <p class="muted">Belum ada aktivitas penyelesaian terbaru.</p>
                </div>
            <?php else: ?>
                <div class="card stack-sm">
                    <?php foreach ($feedCompleted as $act): ?>
                        <?php $tm = mediaTypeMeta($act['media_type']); ?>
                        <div class="activity-row">
                            <a href="profile.php?id=<?= (int) $act['user_id'] ?>">
                                <img src="<?= e(userAvatarUrl(['name' => $act['user_name'], 'avatar_url' => $act['avatar_url']])) ?>" alt="<?= e($act['user_name']) ?>" class="avatar-sm">
                            </a>
                            <div>
                                <p class="small">
                                    <a href="profile.php?id=<?= (int) $act['user_id'] ?>"><strong><?= e($act['user_name']) ?></strong></a>
                                    menyelesaikan <?= $tm['icon'] ?>
                                    <a href="media.php?id=<?= (int) $act['media_id'] ?>"><strong><?= e($act['media_title']) ?></strong></a>
                                </p>
                                <span class="muted xs"><?= formatDateIndo($act['completed_at'] ?: $act['created_at'], true) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
