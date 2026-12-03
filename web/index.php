<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/media_service.php';

$user = requireLogin();

$bannerMedia = array();
$newReleases = array();
$trendingMedia = array();
$topRatedMedia = array();
$upcomingMedia = array();
$curatedLists = array();

if ($db) {
    $bannerMedia = queryMedia($db, $koneksi, array('special' => 'trending', 'limit' => 5))['items'];
    if (count($bannerMedia) === 0) {
        $bannerMedia = queryMedia($db, $koneksi, array('sort_by' => 'year', 'direction' => 'desc', 'limit' => 5))['items'];
    }
    $newReleases = queryMedia($db, $koneksi, array('future' => false, 'sort_by' => 'year', 'direction' => 'desc', 'limit' => 5))['items'];
    $trendingMedia = queryMedia($db, $koneksi, array('special' => 'trending', 'limit' => 5))['items'];
    $topRatedMedia = queryMedia($db, $koneksi, array('special' => 'top_rated', 'limit' => 6))['items'];
    $upcomingMedia = queryMedia($db, $koneksi, array('future' => true, 'sort_by' => 'year', 'direction' => 'asc', 'limit' => 5))['items'];
    $curatedLists = getCuratedLists($db, $koneksi, null, 6);
}

function renderMediaCard(array $item): void
{
    $url = appUrl('media.php?id=' . $item['id']);
    $type = strtolower($item['type']);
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
                <span class="badge badge-<?= e($type) ?>"><?= e(mediaTypeLabel($type)) ?></span>
                <span><?= (int) $item['release_year'] ?></span>
            </div>
            <a class="media-card-title" href="<?= e($url) ?>"><?= e($item['title']) ?></a>
            <div class="media-card-meta">
                <span class="text-xs"><?= e($item['creator']) ?></span>
                <?php if ((float) $item['avg_rating'] > 0): ?>
                    <span class="rating-pill" title="Rata-rata rating"><?= number_format((float) $item['avg_rating'], 1) ?> / 5</span>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php
}

renderHeader('Beranda', 'explore', false);
?>

<section class="explore-hero" aria-label="Sorotan katalog">
    <div class="banner-carousel" data-carousel tabindex="0" aria-roledescription="carousel" aria-label="Media sorotan">
        <?php if (count($bannerMedia) > 0): ?>
            <?php foreach ($bannerMedia as $idx => $bm):
                $heroImg = $bm['resolved_banner_url'] ?: $bm['resolved_poster_url'];
            ?>
                <div class="banner-slide <?= $idx === 0 ? 'is-active' : '' ?>">
                    <?php if ($heroImg): ?>
                        <img src="<?= e($heroImg) ?>" alt="Banner <?= e($bm['title']) ?>">
                    <?php endif; ?>
                    <div class="banner-scrim">
                        <div>
                            <span class="badge badge-<?= e($bm['type']) ?>"><?= e(mediaTypeLabel($bm['type'])) ?></span>
                            <span class="badge badge-accent"><?= (int) $bm['release_year'] ?></span>
                        </div>
                        <h2><?= e($bm['title']) ?></h2>
                        <?php if (!empty($bm['description'])): ?>
                            <p><?= e(mb_strimwidth($bm['description'], 0, 150, '...')) ?></p>
                        <?php endif; ?>
                        <div class="btn-row mt-1">
                            <a class="btn btn-primary btn-sm" href="<?= e(appUrl('media.php?id=' . $bm['id'])) ?>">Buka Detail Media</a>
                            <a class="btn btn-outline btn-sm" href="<?= e(appUrl('browse.php?special=trending')) ?>">Lihat Semua Trending</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (count($bannerMedia) > 1): ?>
                <div class="banner-controls">
                    <button type="button" class="banner-nav-btn" data-carousel-prev aria-label="Sorotan sebelumnya">&lt;</button>
                    <button type="button" class="banner-nav-btn" data-carousel-next aria-label="Sorotan berikutnya">&gt;</button>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state" style="margin:1.5rem;">
                <h3>Katalog Media Masih Kosong</h3>
                <p>Tambahkan media pertama melalui Panel Admin agar sorotan tampil di sini.</p>
                <a class="btn btn-primary btn-sm" href="<?= e(appUrl('admin/media.php?action=new')) ?>">Tambah Media Pertama</a>
            </div>
        <?php endif; ?>
    </div>

    <aside class="panel explore-side-panel">
        <div>
            <h1>Halo, <?= e($user['name']) ?></h1>
            <p class="text-muted text-sm mt-1">Cari katalog lintas media, catat progres rak pribadi, atau kelola data langsung dari konsol admin.</p>
        </div>

        <form method="get" action="<?= e(appUrl('browse.php')) ?>">
            <label class="sr-only" for="homeSearch">Cari media</label>
            <div class="btn-row">
                <input class="input" type="search" id="homeSearch" name="search" placeholder="Cari judul atau kreator..." style="flex:1;">
                <button type="submit" class="btn btn-primary">Cari</button>
            </div>
        </form>

        <div class="category-links-grid" aria-label="Jelajahi berdasarkan kategori">
            <a class="category-tile" href="<?= e(appUrl('browse.php?type[]=movie')) ?>">
                <span class="badge badge-movie">Film</span>
                <strong>Tontonan</strong>
            </a>
            <a class="category-tile" href="<?= e(appUrl('browse.php?type[]=book')) ?>">
                <span class="badge badge-book">Buku</span>
                <strong>Bacaan</strong>
            </a>
            <a class="category-tile" href="<?= e(appUrl('browse.php?type[]=music')) ?>">
                <span class="badge badge-music">Musik</span>
                <strong>Album &amp; Lagu</strong>
            </a>
            <a class="category-tile" href="<?= e(appUrl('browse.php?type[]=game')) ?>">
                <span class="badge badge-game">Game</span>
                <strong>Permainan</strong>
            </a>
        </div>

        <div class="btn-row">
            <a class="btn btn-tonal btn-sm" href="<?= e(appUrl('admin/media.php?action=new')) ?>">Tambah Media Baru</a>
            <a class="btn btn-outline btn-sm" href="<?= e(appUrl('admin/index.php')) ?>">Buka Panel Admin</a>
        </div>
    </aside>
</section>

<section class="section-block">
    <div class="section-head">
        <h2>Rilisan Terbaru</h2>
        <a class="section-link" href="<?= e(appUrl('browse.php?future=false&sort_by=year&direction=desc')) ?>">Lihat katalog rilisan terbaru</a>
    </div>
    <?php if (count($newReleases) > 0): ?>
        <div class="media-grid">
            <?php foreach ($newReleases as $item) renderMediaCard($item); ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h3>Belum ada rilisan terbaru</h3>
            <p>Belum ditemukan media dengan tahun rilis hingga tahun ini di database.</p>
        </div>
    <?php endif; ?>
</section>

<section class="section-block">
    <div class="section-head">
        <h2>Paling Banyak Disimpan (Trending)</h2>
        <a class="section-link" href="<?= e(appUrl('browse.php?special=trending')) ?>">Lihat seluruh daftar trending</a>
    </div>
    <?php if (count($trendingMedia) > 0): ?>
        <div class="media-grid">
            <?php foreach ($trendingMedia as $item) renderMediaCard($item); ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h3>Belum ada media di daftar trending</h3>
            <p>Media akan muncul di sini setelah pengguna menyimpannya ke Wishlist atau koleksi.</p>
        </div>
    <?php endif; ?>
</section>

<section class="section-block">
    <div class="section-head">
        <h2>Rating Tertinggi Komunitas</h2>
        <a class="section-link" href="<?= e(appUrl('browse.php?special=top_rated')) ?>">Lihat semua rating tertinggi</a>
    </div>
    <?php if (count($topRatedMedia) > 0): ?>
        <div class="ranked-list">
            <?php foreach ($topRatedMedia as $idx => $item): ?>
                <article class="ranked-item">
                    <div class="ranked-num"><?= $idx + 1 ?></div>
                    <?php if (!empty($item['resolved_poster_url'])): ?>
                        <img class="ranked-thumb" src="<?= e($item['resolved_poster_url']) ?>" alt="Poster <?= e($item['title']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="ranked-thumb poster-fallback text-xs"><?= e(mb_substr($item['title'], 0, 2)) ?></div>
                    <?php endif; ?>
                    <div class="ranked-info">
                        <div class="btn-row" style="gap:0.4rem;">
                            <span class="badge badge-<?= e($item['type']) ?>"><?= e(mediaTypeLabel($item['type'])) ?></span>
                            <span class="text-xs text-muted"><?= (int) $item['release_year'] ?></span>
                        </div>
                        <a class="media-card-title mt-1" href="<?= e(appUrl('media.php?id=' . $item['id'])) ?>"><?= e($item['title']) ?></a>
                        <div class="text-xs text-muted"><?= e($item['creator']) ?></div>
                    </div>
                    <div style="text-align:right;">
                        <div class="rating-pill"><?= number_format((float) $item['avg_rating'], 2) ?> / 5</div>
                        <div class="text-xs text-muted mt-1"><?= (int) $item['rating_count'] ?> ulasan</div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h3>Belum ada ulasan bintang</h3>
            <p>Buka salah satu detail media dan berikan rating pertama agar peringkat muncul di sini.</p>
        </div>
    <?php endif; ?>
</section>

<?php if (count($curatedLists) > 0): ?>
<section class="section-block">
    <div class="section-head">
        <h2>Daftar Kurasi Editorial</h2>
        <a class="section-link" href="<?= e(appUrl('curated.php')) ?>">Lihat semua daftar kurasi</a>
    </div>
    <div class="editorial-grid">
        <?php foreach ($curatedLists as $cl):
            $clImg = $cl['resolved_banner_url'] ?: $cl['resolved_poster_url'];
        ?>
            <article class="editorial-card">
                <a href="<?= e(appUrl('curated.php?id=' . $cl['id'])) ?>" class="editorial-banner">
                    <?php if ($clImg): ?>
                        <img src="<?= e($clImg) ?>" alt="Sampul <?= e($cl['title']) ?>" loading="lazy">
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
                        <p class="text-sm text-muted"><?= e(mb_strimwidth($cl['description'], 0, 110, '...')) ?></p>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if (count($upcomingMedia) > 0): ?>
<section class="section-block">
    <div class="section-head">
        <h2>Akan Datang (Belum Rilis)</h2>
        <a class="section-link" href="<?= e(appUrl('browse.php?future=true&sort_by=year&direction=asc')) ?>">Lihat seluruh jadwal mendatang</a>
    </div>
    <div class="media-grid">
        <?php foreach ($upcomingMedia as $item) renderMediaCard($item); ?>
    </div>
</section>
<?php endif; ?>

<?php
renderFooter();
$koneksi->close();
