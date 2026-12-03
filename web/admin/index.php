<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/admin_service.php';

$admin = requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!verifyCsrf()) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('admin/index.php');
    }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'recalc_ratings') {
        $res = adminRecalculateAllRatings($db);
        setFlash($res['ok'] ? 'success' : 'error', $res['message'] ?? 'Selesai.');
    } elseif ($action === 'delete_review') {
        $res = deleteReview($db, (int) ($_POST['review_id'] ?? 0), null);
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    }
    redirect('admin/index.php');
}

$dash = $db ? getAdminDashboardData($db, $koneksi) : array(
    'stats' => array('users' => 0, 'media' => 0, 'genres' => 0, 'reviews' => 0, 'collections' => 0, 'curated_lists' => 0, 'shelf_items' => 0, 'activities' => 0),
    'type_breakdown' => array('movie' => 0, 'book' => 0, 'music' => 0, 'game' => 0),
    'needs_attention' => array(),
    'recent_users' => array(),
    'recent_reviews' => array(),
);

$s = $dash['stats'];
$tb = $dash['type_breakdown'];

renderHeader('Ringkasan Admin', 'admin_overview', true);
?>

<div class="page-header">
    <div>
        <h1>Konsol Pengelolaan OmniShelf</h1>
        <p>Pantau kondisi basis data, lengkapi katalog media, kelola akun pengguna, dan moderasi konten komunitas.</p>
    </div>
    <div class="btn-row">
        <a class="btn btn-primary btn-sm" href="<?= e(appUrl('admin/media.php?action=new')) ?>">+ Tambah Media Baru</a>
        <a class="btn btn-tonal btn-sm" href="<?= e(appUrl('admin/users.php')) ?>">Kelola &amp; Reset Sandi User</a>
        <form method="post" action="<?= e(appUrl('admin/index.php')) ?>" data-confirm="Hitung ulang rating_sum, rating_count, dan avg_rating untuk seluruh media dari tabel reviews?">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="recalc_ratings">
            <button type="submit" class="btn btn-outline btn-sm">Sinkronkan Rating Media</button>
        </form>
    </div>
</div>

<section class="metric-strip" aria-label="Ringkasan jumlah data aktual">
    <div class="metric-cell">
        <div class="metric-cell-label">Total Media Katalog</div>
        <div class="metric-cell-value"><?= number_format($s['media']) ?></div>
        <div class="metric-cell-sub">
            <?= $tb['movie'] ?> Film &middot; <?= $tb['book'] ?> Buku &middot; <?= $tb['music'] ?> Musik &middot; <?= $tb['game'] ?> Game
        </div>
    </div>
    <div class="metric-cell">
        <div class="metric-cell-label">Pengguna Terdaftar</div>
        <div class="metric-cell-value"><?= number_format($s['users']) ?></div>
        <div class="metric-cell-sub"><?= number_format($s['shelf_items']) ?> item tersimpan di rak</div>
    </div>
    <div class="metric-cell">
        <div class="metric-cell-label">Ulasan &amp; Koleksi</div>
        <div class="metric-cell-value"><?= number_format($s['reviews']) ?></div>
        <div class="metric-cell-sub"><?= number_format($s['collections']) ?> koleksi pengguna</div>
    </div>
    <div class="metric-cell">
        <div class="metric-cell-label">Taksonomi &amp; Kurasi</div>
        <div class="metric-cell-value"><?= number_format($s['genres']) ?></div>
        <div class="metric-cell-sub">genre &middot; <?= number_format($s['curated_lists']) ?> daftar kurasi</div>
    </div>
</section>

<div class="admin-split">
    <section class="panel">
        <div class="section-head">
            <div>
                <h2>Media Perlu Dilengkapi</h2>
                <p class="text-sm text-muted">Media yang belum memiliki poster, banner, atau belum ditautkan ke genre apa pun.</p>
            </div>
            <a class="section-link" href="<?= e(appUrl('admin/media.php')) ?>">Semua Media</a>
        </div>

        <?php if (count($dash['needs_attention']) > 0): ?>
            <div class="table-wrap">
                <table class="data-table" style="min-width:520px;">
                    <thead>
                        <tr>
                            <th>Judul Media</th>
                            <th>Tipe</th>
                            <th>Kekurangan</th>
                            <th>Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dash['needs_attention'] as $m):
                            $missing = array();
                            if (empty(trim((string) $m['poster_url']))) $missing[] = 'Poster';
                            if (empty(trim((string) $m['banner_url']))) $missing[] = 'Banner';
                            if ($m['genre_count'] === 0) $missing[] = 'Genre';
                        ?>
                            <tr>
                                <td>
                                    <strong><?= e($m['title']) ?></strong>
                                    <div class="text-xs text-muted">ID #<?= (int) $m['id'] ?> &middot; <?= (int) $m['release_year'] ?></div>
                                </td>
                                <td><span class="badge badge-<?= e($m['type']) ?>"><?= e(mediaTypeLabel($m['type'])) ?></span></td>
                                <td><span class="badge badge-error"><?= e(implode(', ', $missing)) ?></span></td>
                                <td>
                                    <a class="btn btn-tonal btn-sm" href="<?= e(appUrl('admin/media.php?edit=' . $m['id'])) ?>">Lengkapi</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h3>Seluruh media sudah lengkap</h3>
                <p>Semua media di katalog telah memiliki poster, banner, dan minimal satu genre.</p>
            </div>
        <?php endif; ?>
    </section>

    <div class="stack-list">
        <section class="panel">
            <div class="section-head">
                <h2>Pengguna Terbaru</h2>
                <a class="section-link" href="<?= e(appUrl('admin/users.php')) ?>">Kelola Semua</a>
            </div>
            <?php if (count($dash['recent_users']) > 0): ?>
                <div class="stack-list">
                    <?php foreach ($dash['recent_users'] as $u): ?>
                        <div class="review-head" style="margin-bottom:0; padding:0.5rem 0; border-bottom:1px solid var(--border);">
                            <a class="author-inline" href="<?= e(appUrl('profile.php?id=' . $u['id'])) ?>">
                                <img src="<?= e($u['resolved_avatar_url']) ?>" alt="Avatar <?= e($u['name']) ?>" class="avatar-xs">
                                <div>
                                    <div class="fw-600 text-sm"><?= e($u['name']) ?></div>
                                    <div class="text-xs text-muted">@<?= e($u['username']) ?> &middot; <?= e($u['email']) ?></div>
                                </div>
                            </a>
                            <a class="btn btn-outline btn-sm" href="<?= e(appUrl('admin/users.php?search=' . urlencode($u['username']))) ?>">Kelola</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-sm text-muted">Belum ada pengguna terdaftar.</p>
            <?php endif; ?>
        </section>

        <section class="panel">
            <div class="section-head">
                <h2>Ulasan Terbaru</h2>
                <a class="section-link" href="<?= e(appUrl('admin/moderation.php')) ?>">Moderasi</a>
            </div>
            <?php if (count($dash['recent_reviews']) > 0): ?>
                <div class="stack-list">
                    <?php foreach ($dash['recent_reviews'] as $rv): ?>
                        <div style="padding:0.55rem 0; border-bottom:1px solid var(--border);">
                            <div class="review-head" style="margin-bottom:0.25rem;">
                                <div class="text-sm">
                                    <strong>@<?= e($rv['username']) ?></strong> pada
                                    <a href="<?= e(appUrl('media.php?id=' . $rv['id_media'])) ?>"><?= e($rv['media_title']) ?></a>
                                </div>
                                <span class="rating-pill"><?= (int) $rv['rating'] ?> / 5</span>
                            </div>
                            <?php if (!empty($rv['comment'])): ?>
                                <p class="text-xs text-muted"><?= e(mb_strimwidth($rv['comment'], 0, 120, '...')) ?></p>
                            <?php endif; ?>
                            <div class="btn-row mt-1">
                                <span class="text-xs text-muted"><?= e(formatRelativeTime($rv['updated_at'])) ?></span>
                                <form method="post" action="<?= e(appUrl('admin/index.php')) ?>" data-confirm="Hapus ulasan ini?">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete_review">
                                    <input type="hidden" name="review_id" value="<?= (int) $rv['id'] ?>">
                                    <button type="submit" class="btn btn-danger-outline btn-sm" style="min-height:34px; padding:0.2rem 0.6rem; font-size:0.78rem;">Hapus</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-sm text-muted">Belum ada ulasan yang masuk.</p>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php
renderFooter();
$koneksi->close();
