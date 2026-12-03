<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/user_service.php';

$user = requireLogin();
$mediaId = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;

if ($mediaId <= 0) {
    setFlash('error', 'ID media tidak valid.');
    redirect('browse.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!verifyCsrf()) {
        setFlash('error', 'Token keamanan tidak valid. Coba ulangi.');
        redirect('media.php?id=' . $mediaId);
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'set_shelf') {
        $res = setShelfStatus($db, $user['id'], $mediaId, (string) ($_POST['status'] ?? ''));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'remove_shelf') {
        $res = removeShelfItem($db, $user['id'], $mediaId);
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'sync_collections') {
        $selected = isset($_POST['collection_ids']) && is_array($_POST['collection_ids']) ? $_POST['collection_ids'] : array();
        $res = syncMediaCollections($db, $user['id'], $mediaId, $selected);
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'create_collection_quick') {
        $res = createCollection($db, $user['id'], (string) ($_POST['name'] ?? ''), (string) ($_POST['description'] ?? ''), (string) ($_POST['visibility'] ?? 'private'));
        if ($res['ok']) {
            addMediaToCollection($db, $res['id'], $mediaId);
            setFlash('success', 'Koleksi baru dibuat dan media langsung dimasukkan.');
        } else {
            setFlash('error', $res['error']);
        }
    } elseif ($action === 'add_note') {
        $res = addPersonalNote($db, $user['id'], $mediaId, (string) ($_POST['notes'] ?? ''));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'update_note') {
        $res = updatePersonalNote($db, (int) ($_POST['note_id'] ?? 0), $user['id'], (string) ($_POST['notes'] ?? ''));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'delete_note') {
        $res = deletePersonalNote($db, (int) ($_POST['note_id'] ?? 0), $user['id']);
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'save_review') {
        $res = saveReview($db, $user['id'], $mediaId, (int) ($_POST['rating'] ?? 0), (string) ($_POST['comment'] ?? ''));
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'delete_review') {
        // Seluruh akun login di web memiliki hak admin untuk memoderasi ulasan
        $res = deleteReview($db, (int) ($_POST['review_id'] ?? 0), null);
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    }

    redirect('media.php?id=' . $mediaId);
}

$media = $db ? getMediaDetail($db, $koneksi, $mediaId, $user['id']) : null;
$myCollections = $db ? getUserCollections($db, $koneksi, $user['id'], $user['id'], 'name') : array();

renderHeader($media ? $media['title'] : 'Media Tidak Ditemukan', 'browse', false);
?>

<?php if ($media === null): ?>
    <div class="empty-state">
        <h3>Media tidak ditemukan</h3>
        <p>Media dengan ID tersebut tidak tersedia atau sudah dihapus dari katalog.</p>
        <a class="btn btn-primary btn-sm" href="<?= e(appUrl('browse.php')) ?>">Kembali ke Katalog</a>
    </div>
<?php else: ?>
    <?php
    $bannerUrl = $media['resolved_banner_url'] ?: $media['resolved_poster_url'];
    $meta = $media['metadata_array'];
    ?>
    <section class="detail-backdrop">
        <?php if ($bannerUrl): ?>
            <img class="detail-backdrop-img" src="<?= e($bannerUrl) ?>" alt="Banner <?= e($media['title']) ?>">
        <?php else: ?>
            <div class="detail-backdrop-img" style="background: var(--primary);"></div>
        <?php endif; ?>

        <div class="detail-hero-overlay">
            <?php if ($media['resolved_poster_url']): ?>
                <img class="detail-poster" src="<?= e($media['resolved_poster_url']) ?>" alt="Poster <?= e($media['title']) ?>">
            <?php else: ?>
                <div class="detail-poster poster-fallback"><?= e($media['title']) ?></div>
            <?php endif; ?>

            <div class="detail-title-box">
                <div class="btn-row mb-1">
                    <span class="badge badge-<?= e($media['type']) ?>"><?= e(mediaTypeLabel($media['type'])) ?></span>
                    <span class="badge badge-neutral"><?= (int) $media['release_year'] ?></span>
                    <?php if ($media['rating_count'] > 0): ?>
                        <span class="rating-pill"><?= number_format($media['avg_rating'], 2) ?> / 5 (<?= (int) $media['rating_count'] ?> ulasan)</span>
                    <?php else: ?>
                        <span class="text-xs text-muted">Belum ada rating</span>
                    <?php endif; ?>
                </div>
                <h1><?= e($media['title']) ?></h1>
                <p class="text-muted mt-1">Kreator: <strong><?= e($media['creator']) ?></strong></p>

                <?php if (count($media['genres']) > 0): ?>
                    <div class="btn-row mt-2" aria-label="Genre media">
                        <?php foreach ($media['genres'] as $g): ?>
                            <a class="badge badge-neutral" href="<?= e(appUrl('browse.php?genre_id[]=' . $g['id'])) ?>"><?= e($g['name']) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="btn-row mt-2">
                    <a class="btn btn-outline btn-sm" href="<?= e(appUrl('admin/media.php?edit=' . $media['id'])) ?>">Edit Media (Admin)</a>
                    <?php if (!empty($meta['external_url'])): ?>
                        <a class="btn btn-ghost btn-sm" href="<?= e((string) $meta['external_url']) ?>" target="_blank" rel="noopener noreferrer">Tautan Eksternal</a>
                    <?php endif; ?>
                    <?php if (!empty($meta['trailer_url'])): ?>
                        <a class="btn btn-ghost btn-sm" href="<?= e((string) $meta['trailer_url']) ?>" target="_blank" rel="noopener noreferrer">Tonton Trailer</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <div class="detail-grid">
        <div class="stack-list">
            <section class="panel">
                <h2>Sinopsis &amp; Informasi</h2>
                <?php if (!empty($media['description'])): ?>
                    <p class="mt-2"><?= nl2br(e($media['description'])) ?></p>
                <?php else: ?>
                    <p class="text-muted mt-2">Belum ada deskripsi untuk media ini.</p>
                <?php endif; ?>

                <?php if (count($meta) > 0): ?>
                    <hr class="drawer-divider mt-2 mb-2">
                    <h3 class="mb-2">Metadata Teknis</h3>
                    <dl class="meta-dl">
                        <?php foreach ($meta as $k => $v):
                            if ($k === 'external_url' || $k === 'trailer_url') continue;
                            $label = ucwords(str_replace('_', ' ', (string) $k));
                            $valStr = is_array($v) ? implode(', ', $v) : (string) $v;
                        ?>
                            <div>
                                <dt><?= e($label) ?></dt>
                                <dd><?= e($valStr) ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
            </section>

            <section class="panel">
                <div class="section-head">
                    <h2>Ulasan Komunitas (<?= count($media['reviews']) ?>)</h2>
                </div>

                <form method="post" action="<?= e(appUrl('media.php?id=' . $media['id'])) ?>" class="panel-soft mb-3">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="save_review">
                    <h3 class="mb-1"><?= $media['my_review'] ? 'Perbarui Ulasan Anda' : 'Tulis Ulasan &amp; Rating' ?></h3>

                    <div class="form-group">
                        <span class="form-label">Skor Bintang (1 sampai 5)</span>
                        <div class="star-picker" role="radiogroup" aria-label="Pilih skor bintang">
                            <?php
                            $curRating = $media['my_review'] ? (int) $media['my_review']['rating'] : 5;
                            for ($s = 5; $s >= 1; $s--):
                            ?>
                                <input type="radio" id="star<?= $s ?>" name="rating" value="<?= $s ?>" <?= $curRating === $s ? 'checked' : '' ?> required>
                                <label for="star<?= $s ?>"><?= $s ?></label>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="reviewComment">Komentar Ulasan (Opsional)</label>
                        <textarea class="textarea" id="reviewComment" name="comment" placeholder="Bagikan pendapat Anda tentang media ini..."><?= e($media['my_review']['comment'] ?? '') ?></textarea>
                    </div>

                    <div class="btn-row">
                        <button type="submit" class="btn btn-primary"><?= $media['my_review'] ? 'Simpan Perubahan Ulasan' : 'Terbitkan Ulasan' ?></button>
                    </div>
                </form>

                <?php if (count($media['reviews']) > 0): ?>
                    <div class="stack-list">
                        <?php foreach ($media['reviews'] as $rev): ?>
                            <article class="review-card">
                                <div class="review-head">
                                    <a class="author-inline" href="<?= e(appUrl('profile.php?id=' . $rev['id_user'])) ?>">
                                        <img src="<?= e($rev['resolved_avatar_url']) ?>" alt="Avatar <?= e($rev['user_name']) ?>" class="avatar-sm" loading="lazy">
                                        <div>
                                            <div class="fw-600"><?= e($rev['user_name']) ?></div>
                                            <div class="text-xs text-muted">@<?= e($rev['username']) ?> &middot; <?= e(formatRelativeTime($rev['updated_at'])) ?></div>
                                        </div>
                                    </a>
                                    <div class="btn-row">
                                        <span class="rating-pill"><?= (int) $rev['rating'] ?> / 5</span>
                                        <form method="post" action="<?= e(appUrl('media.php?id=' . $media['id'])) ?>" data-confirm="Hapus ulasan ini? Rating rata-rata media akan dihitung ulang.">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete_review">
                                            <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                                            <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                                <?php if (!empty($rev['comment'])): ?>
                                    <p><?= nl2br(e($rev['comment'])) ?></p>
                                <?php else: ?>
                                    <p class="text-muted text-sm">Memberikan rating tanpa komentar teks.</p>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>Belum ada ulasan</h3>
                        <p>Jadilah yang pertama menulis ulasan untuk media ini melalui formulir di atas.</p>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <aside class="stack-list">
            <section class="panel">
                <h2 class="mb-1">Status Rak Pribadi</h2>
                <p class="text-sm text-muted mb-2">
                    Status saat ini: <strong><?= e(shelfStatusLabel($media['shelf_status'])) ?></strong>
                </p>

                <div class="btn-row">
                    <?php foreach (array('wishlist' => 'Wishlist', 'in_progress' => 'Sedang Dinikmati', 'finished' => 'Selesai') as $stKey => $stLabel):
                        $activeBtn = ($media['shelf_status'] === $stKey) ? 'btn-primary' : 'btn-outline';
                    ?>
                        <form method="post" action="<?= e(appUrl('media.php?id=' . $media['id'])) ?>">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="set_shelf">
                            <input type="hidden" name="status" value="<?= e($stKey) ?>">
                            <button type="submit" class="btn <?= $activeBtn ?> btn-sm"><?= e($stLabel) ?></button>
                        </form>
                    <?php endforeach; ?>
                </div>

                <?php if ($media['shelf_status'] !== null): ?>
                    <form method="post" action="<?= e(appUrl('media.php?id=' . $media['id'])) ?>" class="mt-2" data-confirm="Hapus media ini dari rak pribadi Anda?">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="remove_shelf">
                        <button type="submit" class="btn btn-danger-outline btn-sm">Keluarkan dari Rak</button>
                    </form>
                <?php endif; ?>
            </section>

            <section class="panel">
                <div class="section-head">
                    <h2>Simpan ke Koleksi</h2>
                    <button type="button" class="btn btn-ghost btn-sm" data-open-modal="modalQuickCollection">+ Koleksi Baru</button>
                </div>

                <?php if (count($myCollections) > 0): ?>
                    <form method="post" action="<?= e(appUrl('media.php?id=' . $media['id'])) ?>">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="sync_collections">
                        <div class="stack-list mb-2">
                            <?php foreach ($myCollections as $col):
                                $checked = in_array($col['id'], $media['collection_ids'], true);
                            ?>
                                <label class="chip-check" style="justify-content:space-between; width:100%;">
                                    <span style="display:inline-flex; align-items:center; gap:0.5rem;">
                                        <input type="checkbox" name="collection_ids[]" value="<?= (int) $col['id'] ?>" <?= $checked ? 'checked' : '' ?>>
                                        <span><?= e($col['name']) ?></span>
                                    </span>
                                    <span class="badge badge-<?= e($col['visibility']) ?>"><?= e($col['visibility']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm btn-block">Simpan Pilihan Koleksi</button>
                    </form>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>Belum ada koleksi</h3>
                        <p>Buat koleksi pertama Anda untuk mengelompokkan media ini.</p>
                        <button type="button" class="btn btn-primary btn-sm" data-open-modal="modalQuickCollection">Buat Koleksi Pertama</button>
                    </div>
                <?php endif; ?>
            </section>

            <section class="panel">
                <h2 class="mb-2">Catatan Pribadi (<?= count($media['personal_notes']) ?>)</h2>

                <form method="post" action="<?= e(appUrl('media.php?id=' . $media['id'])) ?>" class="mb-2">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add_note">
                    <div class="form-group">
                        <label class="form-label" for="newNoteText">Tambah Catatan Baru</label>
                        <textarea class="textarea" id="newNoteText" name="notes" rows="3" placeholder="Tulis progres, kutipan, atau catatan pribadi (hanya terlihat oleh Anda)..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-tonal btn-sm">Simpan Catatan</button>
                </form>

                <?php if (count($media['personal_notes']) > 0): ?>
                    <div class="stack-list">
                        <?php foreach ($media['personal_notes'] as $note): ?>
                            <article class="note-card">
                                <p class="text-sm"><?= nl2br(e($note['notes'])) ?></p>
                                <div class="media-card-meta mt-1">
                                    <span class="text-xs text-muted">Diperbarui <?= e(formatRelativeTime($note['updated_at'])) ?></span>
                                    <div class="btn-row">
                                        <button type="button" class="btn btn-ghost btn-sm"
                                                data-open-modal="modalEditNote"
                                                data-fill-note-id="<?= (int) $note['id'] ?>"
                                                data-fill-notes="<?= e($note['notes']) ?>">Ubah</button>
                                        <form method="post" action="<?= e(appUrl('media.php?id=' . $media['id'])) ?>" data-confirm="Hapus catatan pribadi ini?">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete_note">
                                            <input type="hidden" name="note_id" value="<?= (int) $note['id'] ?>">
                                            <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-sm text-muted">Belum ada catatan pribadi untuk media ini.</p>
                <?php endif; ?>
            </section>
        </aside>
    </div>

    <div class="modal-overlay" id="modalQuickCollection" hidden>
        <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalQuickColTitle">
            <div class="modal-head">
                <h3 id="modalQuickColTitle">Buat Koleksi Baru</h3>
                <button type="button" class="btn btn-ghost btn-sm" data-close-modal>Tutup</button>
            </div>
            <form method="post" action="<?= e(appUrl('media.php?id=' . $media['id'])) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create_collection_quick">
                <div class="form-group">
                    <label class="form-label" for="qcName">Nama Koleksi</label>
                    <input class="input" type="text" id="qcName" name="name" maxlength="100" required placeholder="Misal: Favorit Sci-Fi">
                </div>
                <div class="form-group">
                    <label class="form-label" for="qcDesc">Deskripsi (Opsional)</label>
                    <textarea class="textarea" id="qcDesc" name="description" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label" for="qcVis">Visibilitas</label>
                    <select class="select" id="qcVis" name="visibility">
                        <option value="private">Private (Hanya saya)</option>
                        <option value="public">Public (Terlihat di profil)</option>
                    </select>
                </div>
                <div class="btn-row mt-2">
                    <button type="submit" class="btn btn-primary">Buat &amp; Masukkan Media</button>
                    <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="modalEditNote" hidden>
        <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalEditNoteTitle">
            <div class="modal-head">
                <h3 id="modalEditNoteTitle">Ubah Catatan Pribadi</h3>
                <button type="button" class="btn btn-ghost btn-sm" data-close-modal>Tutup</button>
            </div>
            <form method="post" action="<?= e(appUrl('media.php?id=' . $media['id'])) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update_note">
                <input type="hidden" name="note_id" data-modal-field="note-id" value="">
                <div class="form-group">
                    <label class="form-label" for="editNoteTextarea">Isi Catatan</label>
                    <textarea class="textarea" id="editNoteTextarea" name="notes" rows="4" data-modal-field="notes" required></textarea>
                </div>
                <div class="btn-row mt-2">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php
renderFooter();
$koneksi->close();
