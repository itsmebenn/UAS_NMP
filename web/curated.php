<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/media_service.php';

$user = requireLogin();

$listId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$typeFilter = strtolower(trim((string) ($_GET['type'] ?? '')));
$search = trim((string) ($_GET['search'] ?? ''));
$sortBy = strtolower(trim((string) ($_GET['sort_by'] ?? 'avg_rating')));

$detail = null;
$lists = array();

if ($db) {
    if ($listId > 0) {
        $detail = getCuratedListDetail($db, $koneksi, $listId, $search, $typeFilter, $sortBy);
    } else {
        $lists = getCuratedLists($db, $koneksi, $typeFilter !== '' ? $typeFilter : null);
    }
}

renderHeader($detail ? $detail['title'] : 'Daftar Kurasi', 'curated', false);
?>

<?php if ($listId > 0 && $detail !== null): ?>
    <div class="page-header">
        <div>
            <div class="btn-row mb-1">
                <a class="btn btn-ghost btn-sm" href="<?= e(appUrl('curated.php')) ?>">&lt; Semua Kurasi</a>
                <span class="badge badge-<?= e($detail['media_type']) ?>"><?= e(mediaTypeLabel($detail['media_type'])) ?></span>
                <span class="text-sm text-muted"><?= (int) $detail['item_count'] ?> media</span>
            </div>
            <h1><?= e($detail['title']) ?></h1>
            <?php if (!empty($detail['description'])): ?>
                <p><?= e($detail['description']) ?></p>
            <?php endif; ?>
        </div>
        <a class="btn btn-outline btn-sm" href="<?= e(appUrl('admin/curated.php?manage=' . $detail['id'])) ?>">Kelola Isi Kurasi</a>
    </div>

    <form method="get" action="<?= e(appUrl('curated.php')) ?>" class="panel-soft mb-3">
        <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
        <div class="form-row-3">
            <div class="form-group">
                <label class="form-label" for="cSearch">Cari di Daftar Ini</label>
                <input class="input" type="search" id="cSearch" name="search" value="<?= e($search) ?>" placeholder="Judul atau kreator">
            </div>
            <div class="form-group">
                <label class="form-label" for="cType">Filter Kategori</label>
                <select class="select" id="cType" name="type">
                    <option value="">Semua Kategori</option>
                    <?php foreach (array('movie' => 'Film', 'book' => 'Buku', 'music' => 'Musik', 'game' => 'Game') as $tk => $tl): ?>
                        <option value="<?= e($tk) ?>" <?= $typeFilter === $tk ? 'selected' : '' ?>><?= e($tl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="cSort">Urutkan</label>
                <div class="btn-row">
                    <select class="select" id="cSort" name="sort_by" style="flex:1;">
                        <option value="avg_rating" <?= $sortBy === 'avg_rating' ? 'selected' : '' ?>>Rating Tertinggi</option>
                        <option value="title" <?= $sortBy === 'title' ? 'selected' : '' ?>>Judul (A-Z)</option>
                        <option value="year" <?= $sortBy === 'year' ? 'selected' : '' ?>>Tahun Terbaru</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Filter</button>
                </div>
            </div>
        </div>
    </form>

    <?php if (count($detail['items']) > 0): ?>
        <div class="media-grid">
            <?php foreach ($detail['items'] as $item):
                $url = appUrl('media.php?id=' . $item['id']);
            ?>
                <article class="media-card">
                    <a class="media-poster-link" href="<?= e($url) ?>">
                        <?php if (!empty($item['resolved_poster_url'])): ?>
                            <img src="<?= e($item['resolved_poster_url']) ?>" alt="Poster <?= e($item['title']) ?>" loading="lazy">
                        <?php else: ?>
                            <div class="poster-fallback"><?= e($item['title']) ?></div>
                        <?php endif; ?>
                    </a>
                    <div class="media-card-body">
                        <div class="media-card-meta">
                            <span class="badge badge-<?= e($item['type']) ?>"><?= e(mediaTypeLabel($item['type'])) ?></span>
                            <span><?= (int) $item['release_year'] ?></span>
                        </div>
                        <a class="media-card-title" href="<?= e($url) ?>"><?= e($item['title']) ?></a>
                        <div class="media-card-meta">
                            <span class="text-xs"><?= e($item['creator']) ?></span>
                            <?php if ((float) $item['avg_rating'] > 0): ?>
                                <span class="rating-pill"><?= number_format((float) $item['avg_rating'], 1) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h3>Belum ada media pada daftar kurasi ini</h3>
            <p>Tambahkan media ke daftar kurasi melalui menu Kelola Isi Kurasi di Panel Admin.</p>
            <a class="btn btn-primary btn-sm" href="<?= e(appUrl('admin/curated.php?manage=' . $detail['id'])) ?>">Tambah Media ke Kurasi</a>
        </div>
    <?php endif; ?>

<?php elseif ($listId > 0 && $detail === null): ?>
    <div class="empty-state">
        <h3>Daftar kurasi tidak ditemukan</h3>
        <p>Daftar yang Anda buka mungkin telah dihapus.</p>
        <a class="btn btn-primary btn-sm" href="<?= e(appUrl('curated.php')) ?>">Kembali ke Daftar Kurasi</a>
    </div>

<?php else: ?>
    <div class="page-header">
        <div>
            <h1>Daftar Kurasi Editorial</h1>
            <p>Kumpulan rekomendasi media pilihan berdasarkan tema, era, dan kategori.</p>
        </div>
        <a class="btn btn-primary btn-sm" href="<?= e(appUrl('admin/curated.php')) ?>">Kelola Daftar Kurasi</a>
    </div>

    <div class="tabs-bar" role="tablist" aria-label="Filter kategori kurasi">
        <?php foreach (array('' => 'Semua', 'all' => 'Lintas Media', 'movie' => 'Film', 'book' => 'Buku', 'music' => 'Musik', 'game' => 'Game') as $tk => $tl): ?>
            <a class="tab-link <?= $typeFilter === $tk ? 'is-active' : '' ?>" href="<?= e(appUrl('curated.php' . ($tk !== '' ? '?type=' . $tk : ''))) ?>">
                <?= e($tl) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (count($lists) > 0): ?>
        <div class="editorial-grid">
            <?php foreach ($lists as $cl):
                $img = $cl['resolved_banner_url'] ?: $cl['resolved_poster_url'];
            ?>
                <article class="editorial-card">
                    <a href="<?= e(appUrl('curated.php?id=' . $cl['id'])) ?>" class="editorial-banner">
                        <?php if ($img): ?>
                            <img src="<?= e($img) ?>" alt="Sampul <?= e($cl['title']) ?>" loading="lazy">
                        <?php else: ?>
                            <div class="poster-fallback"><?= e($cl['title']) ?></div>
                        <?php endif; ?>
                    </a>
                    <div class="editorial-body">
                        <div class="media-card-meta">
                            <span class="badge badge-<?= e($cl['media_type']) ?>"><?= e(mediaTypeLabel($cl['media_type'])) ?></span>
                            <span><?= (int) $cl['item_count'] ?> media</span>
                        </div>
                        <a class="media-card-title" href="<?= e(appUrl('curated.php?id=' . $cl['id'])) ?>"><?= e($cl['title']) ?></a>
                        <?php if (!empty($cl['description'])): ?>
                            <p class="text-sm text-muted"><?= e($cl['description']) ?></p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h3>Belum ada daftar kurasi pada kategori ini</h3>
            <p>Buat daftar kurasi baru melalui Panel Admin untuk menampilkan rekomendasi editorial.</p>
            <a class="btn btn-primary btn-sm" href="<?= e(appUrl('admin/curated.php')) ?>">Buat Daftar Kurasi</a>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php
renderFooter();
$koneksi->close();
