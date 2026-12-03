<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/admin_service.php';

$admin = requireLogin();
$tab = strtolower(trim((string) ($_REQUEST['tab'] ?? 'reviews')));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!verifyCsrf()) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('admin/moderation.php?tab=' . urlencode($tab));
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'delete_review') {
        $res = deleteReview($db, (int) ($_POST['review_id'] ?? 0), null);
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'delete_collection') {
        $res = deleteCollection($db, (int) ($_POST['collection_id'] ?? 0), null);
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'toggle_collection_vis') {
        $cid = (int) ($_POST['collection_id'] ?? 0);
        $nextVis = ((string) ($_POST['next_vis'] ?? 'private') === 'public') ? 'public' : 'private';
        $stmt = $db->prepare("UPDATE collections SET visibility = ? WHERE id = ?");
        $stmt->bind_param("si", $nextVis, $cid);
        $stmt->execute();
        setFlash('success', 'Visibilitas koleksi diubah menjadi ' . $nextVis . '.');
    } elseif ($action === 'delete_activity') {
        $res = adminDeleteActivity($db, (int) ($_POST['activity_id'] ?? 0));
        setFlash($res['ok'] ? 'success' : 'error', $res['message'] ?? 'Selesai.');
    }

    redirect('admin/moderation.php?tab=' . urlencode($tab));
}

$search = trim((string) ($_GET['search'] ?? ''));
$ratingFilter = isset($_GET['rating']) && $_GET['rating'] !== '' ? (int) $_GET['rating'] : null;
$visFilter = strtolower(trim((string) ($_GET['visibility'] ?? '')));
$actFilter = strtolower(trim((string) ($_GET['action_type'] ?? '')));

$reviews = ($db && $tab === 'reviews') ? adminListReviews($db, $koneksi, $search, $ratingFilter, 60) : array();
$collections = ($db && $tab === 'collections') ? adminListCollections($db, $search, $visFilter, 60) : array();
$activities = ($db && $tab === 'activities') ? adminListActivities($db, $actFilter, 80) : array();

renderHeader('Moderasi Konten', 'admin_moderation', true);
?>

<div class="page-header">
    <div>
        <h1>Moderasi Ulasan, Koleksi &amp; Aktivitas</h1>
        <p>Tinjau konten yang dibuat pengguna, atur visibilitas koleksi, atau hapus entri bermasalah.</p>
    </div>
</div>

<div class="tabs-bar" role="tablist">
    <a class="tab-link <?= $tab === 'reviews' ? 'is-active' : '' ?>" href="<?= e(appUrl('admin/moderation.php?tab=reviews')) ?>">Ulasan Pengguna</a>
    <a class="tab-link <?= $tab === 'collections' ? 'is-active' : '' ?>" href="<?= e(appUrl('admin/moderation.php?tab=collections')) ?>">Koleksi Pengguna</a>
    <a class="tab-link <?= $tab === 'activities' ? 'is-active' : '' ?>" href="<?= e(appUrl('admin/moderation.php?tab=activities')) ?>">Log Aktivitas Feed</a>
</div>

<?php if ($tab === 'collections'): ?>
    <form method="get" action="<?= e(appUrl('admin/moderation.php')) ?>" class="panel-soft mb-3">
        <input type="hidden" name="tab" value="collections">
        <div class="form-row-2">
            <div class="form-group">
                <label class="form-label" for="mcSearch">Cari Nama Koleksi / Pemilik</label>
                <input class="input" type="search" id="mcSearch" name="search" value="<?= e($search) ?>" placeholder="Nama koleksi atau username">
            </div>
            <div class="form-group">
                <label class="form-label" for="mcVis">Visibilitas</label>
                <div class="btn-row">
                    <select class="select" id="mcVis" name="visibility" style="flex:1;">
                        <option value="">Semua</option>
                        <option value="public" <?= $visFilter === 'public' ? 'selected' : '' ?>>Publik</option>
                        <option value="private" <?= $visFilter === 'private' ? 'selected' : '' ?>>Privat</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Filter</button>
                </div>
            </div>
        </div>
    </form>

    <?php if (count($collections) > 0): ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Koleksi</th>
                        <th>Pemilik</th>
                        <th>Item</th>
                        <th>Visibilitas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($collections as $col):
                        $nextVis = $col['visibility'] === 'public' ? 'private' : 'public';
                    ?>
                        <tr>
                            <td>#<?= (int) $col['id'] ?></td>
                            <td>
                                <a class="fw-600" href="<?= e(appUrl('collection.php?id=' . $col['id'])) ?>"><?= e($col['name']) ?></a>
                                <?php if (!empty($col['description'])): ?>
                                    <div class="text-xs text-muted"><?= e(mb_strimwidth($col['description'], 0, 80, '...')) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><a href="<?= e(appUrl('profile.php?id=' . $col['user_id'])) ?>">@<?= e($col['owner_username']) ?></a></td>
                            <td><?= (int) $col['item_count'] ?></td>
                            <td><span class="badge badge-<?= e($col['visibility']) ?>"><?= e($col['visibility']) ?></span></td>
                            <td>
                                <div class="btn-row" style="gap:0.35rem;">
                                    <form method="post" action="<?= e(appUrl('admin/moderation.php')) ?>">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="tab" value="collections">
                                        <input type="hidden" name="action" value="toggle_collection_vis">
                                        <input type="hidden" name="collection_id" value="<?= (int) $col['id'] ?>">
                                        <input type="hidden" name="next_vis" value="<?= e($nextVis) ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">Set <?= e($nextVis) ?></button>
                                    </form>
                                    <form method="post" action="<?= e(appUrl('admin/moderation.php')) ?>" data-confirm="Hapus koleksi &quot;<?= e($col['name']) ?>&quot;?">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="tab" value="collections">
                                        <input type="hidden" name="action" value="delete_collection">
                                        <input type="hidden" name="collection_id" value="<?= (int) $col['id'] ?>">
                                        <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state"><h3>Tidak ada koleksi yang cocok</h3><p>Ubah kata kunci pencarian atau filter visibilitas.</p></div>
    <?php endif; ?>

<?php elseif ($tab === 'activities'): ?>
    <form method="get" action="<?= e(appUrl('admin/moderation.php')) ?>" class="panel-soft mb-3">
        <input type="hidden" name="tab" value="activities">
        <div class="btn-row">
            <label class="form-label" for="maType">Jenis Aktivitas</label>
            <select class="select" id="maType" name="action_type" style="width:auto;">
                <option value="">Semua</option>
                <option value="wishlist" <?= $actFilter === 'wishlist' ? 'selected' : '' ?>>Wishlist</option>
                <option value="in_progress" <?= $actFilter === 'in_progress' ? 'selected' : '' ?>>Sedang Dinikmati</option>
                <option value="finished" <?= $actFilter === 'finished' ? 'selected' : '' ?>>Selesai</option>
                <option value="review" <?= $actFilter === 'review' ? 'selected' : '' ?>>Ulasan</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </div>
    </form>

    <?php if (count($activities) > 0): ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pengguna</th>
                        <th>Aksi</th>
                        <th>Media</th>
                        <th>Waktu</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activities as $a): ?>
                        <tr>
                            <td>#<?= (int) $a['id'] ?></td>
                            <td><a href="<?= e(appUrl('profile.php?id=' . $a['user_id'])) ?>">@<?= e($a['username']) ?></a></td>
                            <td><span class="badge badge-neutral"><?= e($a['action_type']) ?></span></td>
                            <td><a href="<?= e(appUrl('media.php?id=' . $a['media_id'])) ?>"><?= e($a['media_title']) ?></a></td>
                            <td class="text-xs text-muted"><?= e(formatDateId($a['created_at'])) ?></td>
                            <td>
                                <form method="post" action="<?= e(appUrl('admin/moderation.php')) ?>" data-confirm="Hapus entri log aktivitas ini?">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="tab" value="activities">
                                    <input type="hidden" name="action" value="delete_activity">
                                    <input type="hidden" name="activity_id" value="<?= (int) $a['id'] ?>">
                                    <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state"><h3>Log aktivitas kosong</h3><p>Belum ada aktivitas tercatat untuk filter yang dipilih.</p></div>
    <?php endif; ?>

<?php else: ?>
    <form method="get" action="<?= e(appUrl('admin/moderation.php')) ?>" class="panel-soft mb-3">
        <input type="hidden" name="tab" value="reviews">
        <div class="form-row-2">
            <div class="form-group">
                <label class="form-label" for="mrSearch">Cari Komentar, User, atau Judul Media</label>
                <input class="input" type="search" id="mrSearch" name="search" value="<?= e($search) ?>" placeholder="Kata kunci...">
            </div>
            <div class="form-group">
                <label class="form-label" for="mrRating">Filter Skor Bintang</label>
                <div class="btn-row">
                    <select class="select" id="mrRating" name="rating" style="flex:1;">
                        <option value="">Semua Rating</option>
                        <?php for ($s = 5; $s >= 1; $s--): ?>
                            <option value="<?= $s ?>" <?= $ratingFilter === $s ? 'selected' : '' ?>><?= $s ?> Bintang</option>
                        <?php endfor; ?>
                    </select>
                    <button type="submit" class="btn btn-primary">Filter</button>
                </div>
            </div>
        </div>
    </form>

    <?php if (count($reviews) > 0): ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pengguna</th>
                        <th>Media</th>
                        <th>Rating</th>
                        <th>Komentar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $rv): ?>
                        <tr>
                            <td>#<?= (int) $rv['id'] ?></td>
                            <td>
                                <a class="author-inline" href="<?= e(appUrl('profile.php?id=' . $rv['id_user'])) ?>">
                                    <img src="<?= e($rv['resolved_avatar_url']) ?>" alt="Avatar <?= e($rv['user_name']) ?>" class="avatar-xs" loading="lazy">
                                    <span>@<?= e($rv['username']) ?></span>
                                </a>
                            </td>
                            <td>
                                <a class="fw-600" href="<?= e(appUrl('media.php?id=' . $rv['id_media'])) ?>"><?= e($rv['media_title']) ?></a>
                                <div class="text-xs text-muted"><?= e(mediaTypeLabel($rv['media_type'])) ?></div>
                            </td>
                            <td><span class="rating-pill"><?= (int) $rv['rating'] ?> / 5</span></td>
                            <td class="text-sm" style="max-width:340px;">
                                <?= !empty($rv['comment']) ? e(mb_strimwidth($rv['comment'], 0, 140, '...')) : '<span class="text-muted">Tanpa komentar</span>' ?>
                                <div class="text-xs text-muted mt-1"><?= e(formatRelativeTime($rv['updated_at'])) ?></div>
                            </td>
                            <td>
                                <form method="post" action="<?= e(appUrl('admin/moderation.php')) ?>" data-confirm="Hapus ulasan #<?= (int) $rv['id'] ?>? Rating media akan dihitung ulang otomatis.">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="tab" value="reviews">
                                    <input type="hidden" name="action" value="delete_review">
                                    <input type="hidden" name="review_id" value="<?= (int) $rv['id'] ?>">
                                    <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state"><h3>Tidak ada ulasan yang cocok</h3><p>Belum ada ulasan dengan kriteria pencarian tersebut.</p></div>
    <?php endif; ?>
<?php endif; ?>

<?php
renderFooter();
$koneksi->close();
