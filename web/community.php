<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/user_service.php';

$user = requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!verifyCsrf()) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('community.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'follow' || $action === 'unfollow') {
        $res = toggleFollow($db, $user['id'], (int) ($_POST['target_id'] ?? 0), $action);
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'quick_shelf') {
        $res = setShelfStatus($db, $user['id'], (int) ($_POST['media_id'] ?? 0), 'wishlist');
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    }

    $qs = !empty($_POST['return_qs']) ? ('?' . ltrim((string) $_POST['return_qs'], '?')) : '';
    redirect('community.php' . $qs);
}

$includeSelf = ((string) ($_GET['include_self'] ?? '0') === '1');
$actionFilter = strtolower(trim((string) ($_GET['action_type'] ?? '')));
$actionTypes = in_array($actionFilter, array('wishlist', 'in_progress', 'finished', 'review'), true) ? array($actionFilter) : array();
$peopleSearch = trim((string) ($_GET['q_user'] ?? ''));

$feeds = $db ? getCommunityFeeds($db, $koneksi, $user['id'], $actionTypes, $includeSelf, 30, 0) : array();
$people = $db ? searchUsers($db, $koneksi, $peopleSearch, $user['id'], 10) : array();

function describeFeedAction(string $actionType): string
{
    $map = array(
        'wishlist' => 'menambahkan ke Wishlist',
        'in_progress' => 'mulai menikmati',
        'finished' => 'telah menyelesaikan',
        'review' => 'mengulas',
    );
    return $map[$actionType] ?? $actionType;
}

renderHeader('Komunitas', 'community', false);
$currentQs = http_build_query($_GET);
?>

<div class="page-header">
    <div>
        <h1>Aktivitas Komunitas</h1>
        <p>Ikuti pengguna lain untuk memantau pembaruan rak, ulasan terbaru, dan temukan rekomendasi media.</p>
    </div>
</div>

<div class="detail-grid">
    <section aria-label="Linimasa aktivitas">
        <form method="get" action="<?= e(appUrl('community.php')) ?>" class="panel-soft mb-2">
            <?php if ($peopleSearch !== ''): ?>
                <input type="hidden" name="q_user" value="<?= e($peopleSearch) ?>">
            <?php endif; ?>
            <div class="btn-row" style="justify-content:space-between;">
                <div class="btn-row">
                    <label class="sr-only" for="feedActionFilter">Filter jenis aktivitas</label>
                    <select class="select" id="feedActionFilter" name="action_type" style="width:auto;">
                        <option value="">Semua Aktivitas</option>
                        <option value="review" <?= $actionFilter === 'review' ? 'selected' : '' ?>>Ulasan</option>
                        <option value="finished" <?= $actionFilter === 'finished' ? 'selected' : '' ?>>Selesai</option>
                        <option value="in_progress" <?= $actionFilter === 'in_progress' ? 'selected' : '' ?>>Sedang Dinikmati</option>
                        <option value="wishlist" <?= $actionFilter === 'wishlist' ? 'selected' : '' ?>>Wishlist</option>
                    </select>
                    <label class="chip-check">
                        <input type="checkbox" name="include_self" value="1" <?= $includeSelf ? 'checked' : '' ?>>
                        <span>Sertakan aktivitas saya</span>
                    </label>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
            </div>
        </form>

        <?php if (count($feeds) > 0): ?>
            <div class="stack-list">
                <?php foreach ($feeds as $f): ?>
                    <article class="feed-card">
                        <div class="feed-head">
                            <a class="author-inline" href="<?= e(appUrl('profile.php?id=' . $f['user_id'])) ?>">
                                <img src="<?= e($f['resolved_avatar_url']) ?>" alt="Avatar <?= e($f['user_name']) ?>" class="avatar-sm" loading="lazy">
                                <div>
                                    <div>
                                        <strong><?= e($f['user_name']) ?></strong>
                                        <span class="text-muted text-sm"><?= e(describeFeedAction($f['action_type'])) ?></span>
                                    </div>
                                    <div class="text-xs text-muted">@<?= e($f['username']) ?> &middot; <?= e(formatRelativeTime($f['created_at'])) ?></div>
                                </div>
                            </a>
                            <?php if ($f['action_type'] === 'review' && $f['rating'] !== null): ?>
                                <span class="rating-pill"><?= (int) $f['rating'] ?> / 5</span>
                            <?php endif; ?>
                        </div>

                        <?php if ($f['action_type'] === 'review' && !empty($f['comment'])): ?>
                            <p class="text-sm"><?= nl2br(e($f['comment'])) ?></p>
                        <?php endif; ?>

                        <div class="feed-media-row">
                            <a href="<?= e(appUrl('media.php?id=' . $f['media_id'])) ?>">
                                <?php if (!empty($f['resolved_poster_url'])): ?>
                                    <img class="feed-media-poster" src="<?= e($f['resolved_poster_url']) ?>" alt="Poster <?= e($f['media_title']) ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="feed-media-poster poster-fallback text-xs"><?= e(mb_substr($f['media_title'], 0, 2)) ?></div>
                                <?php endif; ?>
                            </a>
                            <div style="flex:1; min-width:0;">
                                <div class="btn-row" style="gap:0.4rem;">
                                    <span class="badge badge-<?= e($f['media_type']) ?>"><?= e(mediaTypeLabel($f['media_type'])) ?></span>
                                    <span class="text-xs text-muted"><?= (int) $f['media_year'] ?></span>
                                </div>
                                <a class="media-card-title mt-1" href="<?= e(appUrl('media.php?id=' . $f['media_id'])) ?>"><?= e($f['media_title']) ?></a>
                                <div class="text-xs text-muted"><?= e($f['media_creator']) ?></div>
                                <div class="mt-1">
                                    <?php if ($f['my_shelf_status'] !== null): ?>
                                        <span class="badge badge-neutral">Di rak Anda: <?= e(shelfStatusLabel($f['my_shelf_status'])) ?></span>
                                    <?php else: ?>
                                        <form method="post" action="<?= e(appUrl('community.php')) ?>" style="display:inline;">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="quick_shelf">
                                            <input type="hidden" name="media_id" value="<?= (int) $f['media_id'] ?>">
                                            <input type="hidden" name="return_qs" value="<?= e($currentQs) ?>">
                                            <button type="submit" class="btn btn-tonal btn-sm">+ Simpan ke Wishlist</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h3>Linimasa komunitas masih sepi</h3>
                <p>Ikuti pengguna lain di panel sebelah kanan atau aktifkan opsi "Sertakan aktivitas saya" untuk melihat aktivitas terbaru.</p>
            </div>
        <?php endif; ?>
    </section>

    <aside class="panel" aria-label="Temukan pengguna">
        <h2 class="mb-1">Temukan Pengguna</h2>
        <p class="text-sm text-muted mb-2">Cari anggota OmniShelf untuk diikuti.</p>

        <form method="get" action="<?= e(appUrl('community.php')) ?>" class="mb-2">
            <?php if ($includeSelf): ?><input type="hidden" name="include_self" value="1"><?php endif; ?>
            <?php if ($actionFilter !== ''): ?><input type="hidden" name="action_type" value="<?= e($actionFilter) ?>"><?php endif; ?>
            <div class="btn-row">
                <label class="sr-only" for="qUser">Cari pengguna</label>
                <input class="input" type="search" id="qUser" name="q_user" value="<?= e($peopleSearch) ?>" placeholder="Nama atau username..." style="flex:1;">
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            </div>
        </form>

        <?php if (count($people) > 0): ?>
            <div class="stack-list">
                <?php foreach ($people as $p): ?>
                    <div class="review-head" style="margin-bottom:0; padding:0.65rem 0; border-bottom:1px solid var(--border);">
                        <a class="author-inline" href="<?= e(appUrl('profile.php?id=' . $p['id'])) ?>">
                            <img src="<?= e($p['resolved_avatar_url']) ?>" alt="Avatar <?= e($p['name']) ?>" class="avatar-sm" loading="lazy">
                            <div>
                                <div class="fw-600 text-sm"><?= e($p['name']) ?></div>
                                <div class="text-xs text-muted">@<?= e($p['username']) ?> &middot; <?= (int) $p['followers_count'] ?> pengikut</div>
                            </div>
                        </a>
                        <form method="post" action="<?= e(appUrl('community.php')) ?>">
                            <?= csrfField() ?>
                            <input type="hidden" name="target_id" value="<?= (int) $p['id'] ?>">
                            <input type="hidden" name="action" value="<?= $p['is_following'] ? 'unfollow' : 'follow' ?>">
                            <input type="hidden" name="return_qs" value="<?= e($currentQs) ?>">
                            <button type="submit" class="btn <?= $p['is_following'] ? 'btn-outline' : 'btn-primary' ?> btn-sm">
                                <?= $p['is_following'] ? 'Mengikuti' : 'Ikuti' ?>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-sm text-muted">Tidak ditemukan pengguna dengan kata kunci tersebut.</p>
        <?php endif; ?>
    </aside>
</div>

<?php
renderFooter();
$koneksi->close();
