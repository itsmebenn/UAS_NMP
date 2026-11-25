<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = requireDB();
$user = requireLogin($pdo);

$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
$selectedGenres = [];
$meta = [];
$error = null;

// Handle DELETE atau SAVE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('error', 'Token keamanan tidak valid.');
        header('Location: manage_media.php');
        exit;
    }

    $postAction = trim((string) ($_POST['form_action'] ?? 'save'));

    if ($postAction === 'delete') {
        $delId = (int) ($_POST['id'] ?? 0);
        if ($delId > 0) {
            $delStmt = $pdo->prepare('DELETE FROM media_items WHERE id = ?');
            $delStmt->execute([$delId]);
            setFlash('success', 'Media berhasil dihapus dari katalog.');
        }
        header('Location: manage_media.php');
        exit;
    }

    if ($postAction === 'add_genre') {
        $newGenreName = trim((string) ($_POST['new_genre_name'] ?? ''));
        if ($newGenreName !== '') {
            try {
                $gIns = $pdo->prepare('INSERT INTO genres (name) VALUES (?)');
                $gIns->execute([$newGenreName]);
                setFlash('success', 'Genre "' . $newGenreName . '" berhasil ditambahkan.');
            } catch (PDOException $e) {
                setFlash('warning', 'Genre "' . $newGenreName . '" sudah ada.');
            }
        }
        header('Location: manage_media.php' . ($editId > 0 ? '?edit=' . $editId : ''));
        exit;
    }

    // Simpan (Create / Update) Media
    $id = (int) ($_POST['id'] ?? 0);
    $title = trim((string) ($_POST['title'] ?? ''));
    $type = trim((string) ($_POST['type'] ?? 'movie'));
    $creator = trim((string) ($_POST['creator'] ?? ''));
    $releaseYear = (int) ($_POST['release_year'] ?? date('Y'));
    $description = trim((string) ($_POST['description'] ?? ''));
    $coverUrl = trim((string) ($_POST['cover_url'] ?? ''));
    $genreIds = array_values(array_unique(array_filter(array_map('intval', $_POST['genres'] ?? []))));

    if (!in_array($type, ['movie', 'book', 'music', 'game'], true)) {
        $error = 'Tipe media tidak valid.';
    } elseif ($title === '' || $creator === '' || $coverUrl === '') {
        $error = 'Judul, kreator, dan URL cover wajib diisi.';
    } elseif ($releaseYear < 1800 || $releaseYear > 2100) {
        $error = 'Tahun rilis tidak valid (1800–2100).';
    } else {
        // Susun metadata JSON sesuai skema per-tipe di seeder.sql
        $extUrl = trim((string) ($_POST['meta_external_url'] ?? ''));
        $metaObj = ['external_url' => $extUrl !== '' ? $extUrl : null];

        if ($type === 'movie') {
            $metaObj['duration_minutes'] = (int) ($_POST['meta_duration_minutes'] ?? 0);
            $metaObj['trailer_url'] = trim((string) ($_POST['meta_trailer_url'] ?? '')) ?: null;
            $metaObj['cast'] = trim((string) ($_POST['meta_cast'] ?? '')) ?: null;
            $metaObj['age_rating'] = trim((string) ($_POST['meta_age_rating'] ?? '')) ?: null;
            $metaObj['studio'] = trim((string) ($_POST['meta_studio'] ?? '')) ?: null;
        } elseif ($type === 'book') {
            $metaObj['publisher'] = trim((string) ($_POST['meta_publisher'] ?? '')) ?: null;
            $metaObj['page_count'] = (int) ($_POST['meta_page_count'] ?? 0);
            $metaObj['isbn'] = trim((string) ($_POST['meta_isbn'] ?? '')) ?: null;
        } elseif ($type === 'music') {
            $metaObj['duration_seconds'] = (int) ($_POST['meta_duration_seconds'] ?? 0);
            $metaObj['record_label'] = trim((string) ($_POST['meta_record_label'] ?? '')) ?: null;
        } elseif ($type === 'game') {
            $metaObj['publisher'] = trim((string) ($_POST['meta_game_publisher'] ?? '')) ?: null;
            $metaObj['platform'] = trim((string) ($_POST['meta_platform'] ?? '')) ?: null;
            $metaObj['estimated_hours'] = (int) ($_POST['meta_estimated_hours'] ?? 0);
        }

        $metaJson = json_encode($metaObj, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        try {
            $pdo->beginTransaction();
            if ($id > 0) {
                $upd = $pdo->prepare(
                    'UPDATE media_items
                     SET title = ?, type = ?, creator = ?, release_year = ?, metadata = ?, description = ?, cover_url = ?
                     WHERE id = ?'
                );
                $upd->execute([$title, $type, $creator, $releaseYear, $metaJson, $description !== '' ? $description : null, $coverUrl, $id]);
                $savedId = $id;
                $pdo->prepare('DELETE FROM genres_media WHERE media_items_id = ?')->execute([$savedId]);
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO media_items (title, type, creator, release_year, metadata, description, cover_url)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([$title, $type, $creator, $releaseYear, $metaJson, $description !== '' ? $description : null, $coverUrl]);
                $savedId = (int) $pdo->lastInsertId();
            }

            if (!empty($genreIds)) {
                $gmIns = $pdo->prepare('INSERT IGNORE INTO genres_media (genre_id, media_items_id) VALUES (?, ?)');
                foreach ($genreIds as $gid) {
                    $gmIns->execute([$gid, $savedId]);
                }
            }
            $pdo->commit();
            setFlash('success', $id > 0 ? 'Media berhasil diperbarui!' : 'Media baru berhasil ditambahkan ke katalog!');
            header('Location: media.php?id=' . $savedId);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Gagal menyimpan media: ' . $e->getMessage();
        }
    }
}

// Jika mode edit, muat data lama
if ($editId > 0) {
    $eStmt = $pdo->prepare('SELECT * FROM media_items WHERE id = ? LIMIT 1');
    $eStmt->execute([$editId]);
    $editing = $eStmt->fetch() ?: null;
    if ($editing) {
        $meta = decodeMetadata($editing['metadata']);
        $gStmt = $pdo->prepare('SELECT genre_id FROM genres_media WHERE media_items_id = ?');
        $gStmt->execute([$editId]);
        $selectedGenres = array_map('intval', $gStmt->fetchAll(PDO::FETCH_COLUMN));
    }
}

$allGenres = $pdo->query('SELECT id, name FROM genres ORDER BY name ASC')->fetchAll();

// Daftar media terbaru untuk manajemen cepat
$qManage = trim((string) ($_GET['q'] ?? ''));
if ($qManage !== '') {
    $mStmt = $pdo->prepare('SELECT id, title, type, creator, release_year, avg_rating, rating_count FROM media_items WHERE title LIKE ? OR creator LIKE ? ORDER BY id DESC LIMIT 30');
    $like = '%' . $qManage . '%';
    $mStmt->execute([$like, $like]);
    $recentList = $mStmt->fetchAll();
} else {
    $recentList = $pdo->query('SELECT id, title, type, creator, release_year, avg_rating, rating_count FROM media_items ORDER BY id DESC LIMIT 20')->fetchAll();
}

$curType = $editing['type'] ?? ($_POST['type'] ?? 'movie');

$pageTitle = $editing ? 'Edit Media: ' . $editing['title'] : 'Kelola Katalog Media';
$activeNav = 'manage';
include __DIR__ . '/includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="page-header-row">
            <div>
                <h1><?= $editing ? '✏️ Edit Media' : '➕ Tambah & Kelola Media' ?></h1>
                <p class="muted">Tambahkan film, buku, musik, atau game baru lengkap dengan metadata spesifik dan genre.</p>
            </div>
            <?php if ($editing): ?>
                <a href="manage_media.php" class="btn btn-outline">+ Mode Tambah Baru</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container manage-grid">
        <!-- Form Tambah / Edit Media -->
        <div class="card">
            <h2><?= $editing ? 'Edit: ' . e($editing['title']) : 'Form Media Baru' ?></h2>
            <?php if ($error): ?>
                <div class="alert alert-error" style="margin-top:0.75rem;"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" class="stack-md" style="margin-top:1rem;">
                <?= csrfField() ?>
                <input type="hidden" name="form_action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="m-title">Judul Media *</label>
                        <input id="m-title" type="text" name="title" value="<?= e($editing['title'] ?? $_POST['title'] ?? '') ?>" required placeholder="Contoh: Dune: Part Two">
                    </div>
                    <div class="form-group">
                        <label for="m-type">Tipe Media *</label>
                        <select id="m-type" name="type" class="input-select" required>
                            <option value="movie" <?= $curType === 'movie' ? 'selected' : '' ?>>🎬 Film (movie)</option>
                            <option value="book" <?= $curType === 'book' ? 'selected' : '' ?>>📚 Buku (book)</option>
                            <option value="music" <?= $curType === 'music' ? 'selected' : '' ?>>🎵 Musik (music)</option>
                            <option value="game" <?= $curType === 'game' ? 'selected' : '' ?>>🎮 Game (game)</option>
                        </select>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="m-creator">Kreator (Sutradara / Penulis / Artis / Developer) *</label>
                        <input id="m-creator" type="text" name="creator" value="<?= e($editing['creator'] ?? $_POST['creator'] ?? '') ?>" required placeholder="Contoh: Denis Villeneuve">
                    </div>
                    <div class="form-group">
                        <label for="m-year">Tahun Rilis *</label>
                        <input id="m-year" type="number" name="release_year" min="1800" max="2100" value="<?= (int) ($editing['release_year'] ?? $_POST['release_year'] ?? date('Y')) ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="m-cover">URL Cover / Poster *</label>
                    <input id="m-cover" type="url" name="cover_url" value="<?= e($editing['cover_url'] ?? $_POST['cover_url'] ?? '') ?>" required placeholder="https://image.tmdb.org/...">
                </div>

                <div class="form-group">
                    <label for="m-desc">Deskripsi / Sinopsis</label>
                    <textarea id="m-desc" name="description" rows="4" placeholder="Ringkasan cerita atau informasi utama karya..."><?= e($editing['description'] ?? $_POST['description'] ?? '') ?></textarea>
                </div>

                <!-- Metadata Dinamis Sesuai Tipe -->
                <div class="meta-fieldset">
                    <h4>Metadata Spesifik Tipe</h4>
                    <div class="form-group">
                        <label for="m-ext">URL Eksternal (Netflix / Steam / YouTube / Google Books)</label>
                        <input id="m-ext" type="url" name="meta_external_url" value="<?= e($meta['external_url'] ?? '') ?>" placeholder="https://...">
                    </div>

                    <!-- MOVIE -->
                    <div class="meta-type-group" data-type="movie">
                        <div class="form-row-2">
                            <div class="form-group">
                                <label>Durasi (menit)</label>
                                <input type="number" name="meta_duration_minutes" min="0" value="<?= e($meta['duration_minutes'] ?? '') ?>" placeholder="148">
                            </div>
                            <div class="form-group">
                                <label>Rating Usia</label>
                                <input type="text" name="meta_age_rating" value="<?= e($meta['age_rating'] ?? '') ?>" placeholder="PG-13 / R / SU">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Studio</label>
                            <input type="text" name="meta_studio" value="<?= e($meta['studio'] ?? '') ?>" placeholder="Warner Bros., Legendary Pictures">
                        </div>
                        <div class="form-group">
                            <label>Pemeran Utama (Cast)</label>
                            <input type="text" name="meta_cast" value="<?= e($meta['cast'] ?? '') ?>" placeholder="Timothee Chalamet, Zendaya">
                        </div>
                        <div class="form-group">
                            <label>URL Trailer</label>
                            <input type="url" name="meta_trailer_url" value="<?= e($meta['trailer_url'] ?? '') ?>" placeholder="https://www.youtube.com/...">
                        </div>
                    </div>

                    <!-- BOOK -->
                    <div class="meta-type-group" data-type="book">
                        <div class="form-row-2">
                            <div class="form-group">
                                <label>Penerbit</label>
                                <input type="text" name="meta_publisher" value="<?= e($meta['publisher'] ?? '') ?>" placeholder="Gramedia Pustaka Utama">
                            </div>
                            <div class="form-group">
                                <label>Jumlah Halaman</label>
                                <input type="number" name="meta_page_count" min="0" value="<?= e($meta['page_count'] ?? '') ?>" placeholder="380">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>ISBN</label>
                            <input type="text" name="meta_isbn" value="<?= e($meta['isbn'] ?? '') ?>" placeholder="978-6024246945">
                        </div>
                    </div>

                    <!-- MUSIC -->
                    <div class="meta-type-group" data-type="music">
                        <div class="form-row-2">
                            <div class="form-group">
                                <label>Durasi (detik)</label>
                                <input type="number" name="meta_duration_seconds" min="0" value="<?= e($meta['duration_seconds'] ?? '') ?>" placeholder="215">
                            </div>
                            <div class="form-group">
                                <label>Label Rekaman</label>
                                <input type="text" name="meta_record_label" value="<?= e($meta['record_label'] ?? '') ?>" placeholder="Interscope Records">
                            </div>
                        </div>
                    </div>

                    <!-- GAME -->
                    <div class="meta-type-group" data-type="game">
                        <div class="form-row-2">
                            <div class="form-group">
                                <label>Publisher</label>
                                <input type="text" name="meta_game_publisher" value="<?= e($meta['publisher'] ?? '') ?>" placeholder="Capcom / CD Projekt">
                            </div>
                            <div class="form-group">
                                <label>Estimasi Jam Main (0 = multiplayer)</label>
                                <input type="number" name="meta_estimated_hours" min="0" value="<?= e($meta['estimated_hours'] ?? '') ?>" placeholder="45">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Platform</label>
                            <input type="text" name="meta_platform" value="<?= e($meta['platform'] ?? '') ?>" placeholder="PC, PS5, Xbox Series X/S, Nintendo Switch">
                        </div>
                    </div>
                </div>

                <!-- Pilih Genre -->
                <div class="form-group">
                    <label>Genre (pilih satu atau lebih)</label>
                    <div class="genre-checklist">
                        <?php foreach ($allGenres as $g): ?>
                            <label class="genre-check-pill">
                                <input type="checkbox" name="genres[]" value="<?= (int) $g['id'] ?>" <?= in_array((int) $g['id'], $selectedGenres, true) ? 'checked' : '' ?>>
                                <span><?= e($g['name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-actions-row">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <?= $editing ? 'Simpan Perubahan' : 'Tambahkan ke Katalog' ?>
                    </button>
                    <?php if ($editing): ?>
                        <a href="media.php?id=<?= (int) $editing['id'] ?>" class="btn btn-ghost">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Sidebar: Tambah Genre & Daftar Media -->
        <aside class="stack-md">
            <div class="card">
                <h3>🏷️ Tambah Genre Baru</h3>
                <form method="post" class="inline-search" style="margin-top:0.75rem;">
                    <?= csrfField() ?>
                    <input type="hidden" name="form_action" value="add_genre">
                    <input type="text" name="new_genre_name" placeholder="Nama genre baru..." required>
                    <button type="submit" class="btn btn-primary btn-sm">Tambah</button>
                </form>
            </div>

            <div class="card">
                <div class="section-head compact">
                    <h3>📋 Kelola Daftar Media</h3>
                </div>
                <form method="get" class="inline-search" style="margin-bottom:0.85rem;">
                    <input type="search" name="q" value="<?= e($qManage) ?>" placeholder="Cari judul/kreator...">
                    <button type="submit" class="btn btn-outline btn-sm">Cari</button>
                </form>

                <div class="manage-list">
                    <?php foreach ($recentList as $rm): ?>
                        <?php $tm = mediaTypeMeta($rm['type']); ?>
                        <div class="manage-list-item">
                            <div>
                                <a href="media.php?id=<?= (int) $rm['id'] ?>"><strong><?= e($rm['title']) ?></strong></a>
                                <div class="muted xs"><?= $tm['icon'] ?> <?= e($tm['label']) ?> · <?= (int) $rm['release_year'] ?> · <?= e($rm['creator']) ?></div>
                            </div>
                            <div class="manage-item-btns">
                                <a href="manage_media.php?edit=<?= (int) $rm['id'] ?>" class="btn btn-ghost btn-xs">Edit</a>
                                <form method="post" style="display:inline;">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="form_action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $rm['id'] ?>">
                                    <button type="submit" class="btn btn-danger-ghost btn-xs" onclick="return confirm('Hapus media <?= e($rm['title']) ?> beserta seluruh ulasan & data rak terkait?')">Hapus</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </aside>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
