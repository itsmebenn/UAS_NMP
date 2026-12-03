<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/user_service.php';

$me = requireLogin();
$targetId = isset($_GET['id']) && (int) $_GET['id'] > 0 ? (int) $_GET['id'] : $me['id'];
$isOwn = ($targetId === $me['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!verifyCsrf()) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('profile.php?id=' . $targetId);
    }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'follow' || $action === 'unfollow') {
        $res = toggleFollow($db, $me['id'], $targetId, $action);
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    }
    redirect('profile.php?id=' . $targetId);
}

$period = strtolower(trim((string) ($_GET['period'] ?? 'all_time')));
$summaryType = strtolower(trim((string) ($_GET['summary_type'] ?? '')));
$tab = strtolower(trim((string) ($_GET['tab'] ?? 'shelf')));

$profile = $db ? getUserProfile($db, $koneksi, $targetId) : null;
$followingState = ($db && $profile && !$isOwn) ? isFollowing($db, $me['id'], $targetId) : false;
$summary = ($db && $profile) ? getUserSummary($db, $targetId, $period, $summaryType) : array('period' => 'all_time', 'total_finished' => 0, 'genres' => array());
$shelfGroups = ($db && $profile) ? getUserShelf($db, $koneksi, $targetId, $me['id']) : array();
$collections = ($db && $profile) ? getUserCollections($db, $koneksi, $targetId, $me['id']) : array();
$reviews = ($db && $profile) ? getUserReviews($db, $koneksi, $targetId) : array();
$followersList = ($db && $profile) ? getFollowList($db, $koneksi, $targetId, 'followers') : array();
$followingList = ($db && $profile) ? getFollowList($db, $koneksi, $targetId, 'following') : array();

renderHeader($profile ? $profile['name'] : 'Profil Tidak Ditemukan', 'profile', false);
?>

<?php if ($profile === null): ?>
    <div class="empty-state">
        <h3>Pengguna tidak ditemukan</h3>
        <p>Akun yang Anda cari tidak tersedia di database.</p>
        <a class="btn btn-primary btn-sm" href="<?= e(appUrl('community.php')) ?>">Kembali ke Komunitas</a>
    </div>
<?php else: ?>
    <section class="profile-banner">
        <div class="profile-identity">
            <img src="<?= e($profile['resolved_avatar_url']) ?>" alt="Avatar <?= e($profile['name']) ?>" class="avatar-lg">
            <div>
                <h1><?= e($profile['name']) ?></h1>
                <div class="text-muted text-sm">@<?= e($profile['username']) ?> &middot; Bergabung <?= e(formatDateId($profile['created_at'])) ?></div>
                <?php if (!empty($profile['bio'])): ?>
                    <p class="mt-1 text-sm"><?= nl2br(e($profile['bio'])) ?></p>
                <?php endif; ?>
                <div class="btn-row mt-2">
                    <?php if ($isOwn): ?>
                        <a class="btn btn-primary btn-sm" href="<?= e(appUrl('settings.php')) ?>">Edit Profil &amp; Pengaturan</a>
                    <?php else: ?>
                        <form method="post" action="<?= e(appUrl('profile.php?id=' . $profile['id'])) ?>">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="<?= $followingState ? 'unfollow' : 'follow' ?>">
                            <button type="submit" class="btn <?= $followingState ? 'btn-outline' : 'btn-primary' ?> btn-sm">
                                <?= $followingState ? 'Berhenti Mengikuti' : 'Ikuti Pengguna' ?>
                            </button>
                        </form>
                        <a class="btn btn-outline btn-sm" href="<?= e(appUrl('admin/users.php?search=' . urlencode($profile['username']))) ?>">Kelola di Admin</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="profile-counters">
            <button type="button" class="counter-box" data-open-modal="modalFollowers" style="cursor:pointer;">
                <strong><?= (int) $profile['followers_count'] ?></strong>
                <span>Pengikut</span>
            </button>
            <button type="button" class="counter-box" data-open-modal="modalFollowing" style="cursor:pointer;">
                <strong><?= (int) $profile['following_count'] ?></strong>
                <span>Mengikuti</span>
            </button>
            <div class="counter-box">
                <strong><?= (int) $profile['reviews_count'] ?></strong>
                <span>Ulasan</span>
            </div>
            <div class="counter-box">
                <strong><?= (int) $profile['public_collections_count'] ?></strong>
                <span>Koleksi Publik</span>
            </div>
        </div>
    </section>

    <section class="panel mb-3" aria-label="Ringkasan media selesai">
        <div class="section-head">
            <div>
                <h2>Ringkasan Media Selesai (<?= (int) $summary['total_finished'] ?>)</h2>
                <p class="text-sm text-muted">Statistik genre dari media berstatus Selesai pada rak berdasarkan periode.</p>
            </div>
            <form method="get" action="<?= e(appUrl('profile.php')) ?>" class="btn-row">
                <input type="hidden" name="id" value="<?= (int) $profile['id'] ?>">
                <input type="hidden" name="tab" value="<?= e($tab) ?>">
                <label class="sr-only" for="sumPeriod">Periode</label>
                <select class="select" id="sumPeriod" name="period" style="width:auto;">
                    <option value="this_week" <?= $summary['period'] === 'this_week' ? 'selected' : '' ?>>Minggu Ini</option>
                    <option value="this_month" <?= $summary['period'] === 'this_month' ? 'selected' : '' ?>>Bulan Ini</option>
                    <option value="this_year" <?= $summary['period'] === 'this_year' ? 'selected' : '' ?>>Tahun Ini</option>
                    <option value="all_time" <?= $summary['period'] === 'all_time' ? 'selected' : '' ?>>Sepanjang Waktu</option>
                </select>
                <label class="sr-only" for="sumType">Kategori</label>
                <select class="select" id="sumType" name="summary_type" style="width:auto;">
                    <option value="">Semua Kategori</option>
                    <?php foreach (array('movie' => 'Film', 'book' => 'Buku', 'music' => 'Musik', 'game' => 'Game') as $tk => $tl): ?>
                        <option value="<?= e($tk) ?>" <?= $summaryType === $tk ? 'selected' : '' ?>><?= e($tl) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-tonal btn-sm">Tampilkan</button>
            </form>
        </div>

        <?php if (count($summary['genres']) > 0):
            $maxVal = max(1, (int) $summary['genres'][0]['total_finished']);
        ?>
            <div class="stack-list mt-2">
                <?php foreach ($summary['genres'] as $sg):
                    $pct = round(($sg['total_finished'] / $maxVal) * 100);
                ?>
                    <div class="summary-bar-row">
                        <span class="fw-600"><?= e($sg['name']) ?></span>
                        <div class="summary-bar-track" aria-hidden="true">
                            <div class="summary-bar-fill" style="width: <?= $pct ?>%;"></div>
                        </div>
                        <span style="text-align:right; font-weight:600;"><?= (int) $sg['total_finished'] ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-sm text-muted mt-1">Belum ada media yang selesai pada periode dan kategori terpilih.</p>
        <?php endif; ?>
    </section>

    <div class="tabs-bar" role="tablist">
        <a class="tab-link <?= $tab === 'shelf' ? 'is-active' : '' ?>" href="?<?= e(queryStringWith(array('tab' => 'shelf'))) ?>">Rak (<?= count($shelfGroups) ?>)</a>
        <a class="tab-link <?= $tab === 'collections' ? 'is-active' : '' ?>" href="?<?= e(queryStringWith(array('tab' => 'collections'))) ?>">Koleksi (<?= count($collections) ?>)</a>
        <a class="tab-link <?= $tab === 'reviews' ? 'is-active' : '' ?>" href="?<?= e(queryStringWith(array('tab' => 'reviews'))) ?>">Ulasan (<?= count($reviews) ?>)</a>
    </div>

    <?php if ($tab === 'collections'): ?>
        <?php if (count($collections) > 0): ?>
            <div class="editorial-grid">
                <?php foreach ($collections as $col):
                    $img = $col['resolved_banner_url'] ?: $col['resolved_poster_url'];
                ?>
                    <article class="editorial-card">
                        <a class="editorial-banner" href="<?= e(appUrl('collection.php?id=' . $col['id'])) ?>">
                            <?php if ($img): ?><img src="<?= e($img) ?>" alt="Sampul <?= e($col['name']) ?>" loading="lazy"><?php else: ?><div class="poster-fallback"><?= e($col['name']) ?></div><?php endif; ?>
                        </a>
                        <div class="editorial-body">
                            <div class="media-card-meta">
                                <span class="badge badge-<?= e($col['visibility']) ?>"><?= e($col['visibility']) ?></span>
                                <span><?= (int) $col['item_count'] ?> item</span>
                            </div>
                            <a class="media-card-title" href="<?= e(appUrl('collection.php?id=' . $col['id'])) ?>"><?= e($col['name']) ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state"><h3>Belum ada koleksi yang tampil</h3><p>Pengguna ini belum memiliki koleksi publik.</p></div>
        <?php endif; ?>

    <?php elseif ($tab === 'reviews'): ?>
        <?php if (count($reviews) > 0): ?>
            <div class="stack-list">
                <?php foreach ($reviews as $r): ?>
                    <article class="review-card">
                        <div class="review-head">
                            <div>
                                <span class="badge badge-<?= e($r['media_type']) ?>"><?= e(mediaTypeLabel($r['media_type'])) ?></span>
                                <a class="fw-600" href="<?= e(appUrl('media.php?id=' . $r['id_media'])) ?>"><?= e($r['media_title']) ?></a>
                                <span class="text-xs text-muted">(<?= (int) $r['media_year'] ?>)</span>
                            </div>
                            <span class="rating-pill"><?= (int) $r['rating'] ?> / 5</span>
                        </div>
                        <?php if (!empty($r['comment'])): ?>
                            <p class="text-sm"><?= nl2br(e($r['comment'])) ?></p>
                        <?php endif; ?>
                        <div class="text-xs text-muted"><?= e(formatRelativeTime($r['updated_at'])) ?></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state"><h3>Belum ada ulasan</h3><p>Pengguna ini belum menulis ulasan media apa pun.</p></div>
        <?php endif; ?>

    <?php else: ?>
        <?php if (count($shelfGroups) > 0): ?>
            <?php foreach ($shelfGroups as $group): ?>
                <div class="mb-3">
                    <div class="section-head">
                        <h3><?= e($group['label']) ?> (<?= (int) $group['item_count'] ?>)</h3>
                        <span class="badge badge-<?= e($group['visibility']) ?>"><?= e($group['visibility']) ?></span>
                    </div>
                    <?php if (count($group['items']) > 0): ?>
                        <div class="media-grid">
                            <?php foreach ($group['items'] as $item): ?>
                                <article class="media-card">
                                    <a class="media-poster-link" href="<?= e(appUrl('media.php?id=' . $item['id'])) ?>">
                                        <?php if (!empty($item['resolved_poster_url'])): ?><img src="<?= e($item['resolved_poster_url']) ?>" alt="Poster <?= e($item['title']) ?>" loading="lazy"><?php else: ?><div class="poster-fallback"><?= e($item['title']) ?></div><?php endif; ?>
                                    </a>
                                    <div class="media-card-body">
                                        <span class="badge badge-<?= e($item['type']) ?>"><?= e(mediaTypeLabel($item['type'])) ?></span>
                                        <a class="media-card-title" href="<?= e(appUrl('media.php?id=' . $item['id'])) ?>"><?= e($item['title']) ?></a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-sm text-muted">Belum ada media pada rak <?= e($group['label']) ?>.</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state"><h3>Rak bersifat privat</h3><p>Pengguna ini menyembunyikan seluruh raknya dari publik.</p></div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="modal-overlay" id="modalFollowers" hidden>
        <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalFollowersTitle">
            <div class="modal-head">
                <h3 id="modalFollowersTitle">Pengikut (<?= count($followersList) ?>)</h3>
                <button type="button" class="btn btn-ghost btn-sm" data-close-modal>Tutup</button>
            </div>
            <?php if (count($followersList) > 0): ?>
                <div class="stack-list">
                    <?php foreach ($followersList as $fl): ?>
                        <a class="author-inline" href="<?= e(appUrl('profile.php?id=' . $fl['id'])) ?>">
                            <img src="<?= e($fl['resolved_avatar_url']) ?>" alt="Avatar <?= e($fl['name']) ?>" class="avatar-sm">
                            <div>
                                <div class="fw-600"><?= e($fl['name']) ?></div>
                                <div class="text-xs text-muted">@<?= e($fl['username']) ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-sm text-muted">Belum ada pengikut.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="modal-overlay" id="modalFollowing" hidden>
        <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalFollowingTitle">
            <div class="modal-head">
                <h3 id="modalFollowingTitle">Mengikuti (<?= count($followingList) ?>)</h3>
                <button type="button" class="btn btn-ghost btn-sm" data-close-modal>Tutup</button>
            </div>
            <?php if (count($followingList) > 0): ?>
                <div class="stack-list">
                    <?php foreach ($followingList as $fl): ?>
                        <a class="author-inline" href="<?= e(appUrl('profile.php?id=' . $fl['id'])) ?>">
                            <img src="<?= e($fl['resolved_avatar_url']) ?>" alt="Avatar <?= e($fl['name']) ?>" class="avatar-sm">
                            <div>
                                <div class="fw-600"><?= e($fl['name']) ?></div>
                                <div class="text-xs text-muted">@<?= e($fl['username']) ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-sm text-muted">Belum mengikuti siapa pun.</p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php
renderFooter();
$koneksi->close();
