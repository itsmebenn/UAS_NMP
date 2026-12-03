<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/admin_service.php';

$admin = requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!verifyCsrf()) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('admin/users.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'create_user') {
        $res = registerUser(
            $db,
            $koneksi,
            (string) ($_POST['username'] ?? ''),
            (string) ($_POST['name'] ?? ''),
            (string) ($_POST['email'] ?? ''),
            (string) ($_POST['password'] ?? ''),
            (string) ($_POST['bio'] ?? '')
        );
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Akun pengguna baru berhasil dibuat.' : $res['error']);
    } elseif ($action === 'reset_password') {
        $res = adminResetUserPassword(
            $db,
            (int) ($_POST['target_user_id'] ?? 0),
            (string) ($_POST['new_password'] ?? ''),
            (string) ($_POST['confirm_password'] ?? '')
        );
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'edit_user') {
        $targetId = (int) ($_POST['target_user_id'] ?? 0);
        $payload = array(
            'username' => $_POST['username'] ?? '',
            'name' => $_POST['name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'bio' => $_POST['bio'] ?? '',
            'avatar_url' => $_POST['avatar_url'] ?? '',
            'reset_avatar' => !empty($_POST['reset_avatar']),
            'has_visibility_fields' => true,
            'show_wishlist' => !empty($_POST['show_wishlist']),
            'show_in_progress' => !empty($_POST['show_in_progress']),
            'show_completed' => !empty($_POST['show_completed']),
        );
        $res = updateUserProfileData($db, $targetId, $payload, null);
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Data pengguna berhasil diperbarui.' : $res['error']);
    } elseif ($action === 'delete_user') {
        $targetId = (int) ($_POST['target_user_id'] ?? 0);
        if ($targetId === $admin['id']) {
            setFlash('error', 'Untuk menghapus akun Anda sendiri, gunakan halaman Pengaturan Akun.');
        } else {
            $res = deleteUserAccount($db, $targetId, null);
            setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
        }
    }

    redirect('admin/users.php' . (!empty($_POST['return_qs']) ? '?' . ltrim((string) $_POST['return_qs'], '?') : ''));
}

$search = trim((string) ($_GET['search'] ?? ''));
$sortBy = strtolower(trim((string) ($_GET['sort_by'] ?? 'id')));
$direction = strtolower(trim((string) ($_GET['direction'] ?? 'desc')));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

$result = $db ? adminListUsers($db, $koneksi, $search, $sortBy, $direction, $page, $perPage) : array('items' => array(), 'total' => 0);
$totalPages = max(1, (int) ceil($result['total'] / $perPage));
$currentQs = http_build_query($_GET);

renderHeader('Kelola Pengguna', 'admin_users', true);
?>

<div class="page-header">
    <div>
        <h1>Kelola Pengguna (<?= number_format($result['total']) ?>)</h1>
        <p>Cari akun pengguna, ubah profil, reset kata sandi pengguna secara langsung, atau hapus akun.</p>
    </div>
    <button type="button" class="btn btn-primary btn-sm" data-open-modal="modalCreateUser">+ Tambah Pengguna</button>
</div>

<form method="get" action="<?= e(appUrl('admin/users.php')) ?>" class="panel-soft mb-3">
    <div class="form-row-3">
        <div class="form-group">
            <label class="form-label" for="uSearch">Cari Nama, Username, atau Email</label>
            <input class="input" type="search" id="uSearch" name="search" value="<?= e($search) ?>" placeholder="Ketik kata kunci...">
        </div>
        <div class="form-group">
            <label class="form-label" for="uSort">Urutkan</label>
            <select class="select" id="uSort" name="sort_by">
                <option value="id" <?= $sortBy === 'id' ? 'selected' : '' ?>>ID</option>
                <option value="name" <?= $sortBy === 'name' ? 'selected' : '' ?>>Nama</option>
                <option value="username" <?= $sortBy === 'username' ? 'selected' : '' ?>>Username</option>
                <option value="reviews_count" <?= $sortBy === 'reviews_count' ? 'selected' : '' ?>>Jumlah Ulasan</option>
                <option value="followers_count" <?= $sortBy === 'followers_count' ? 'selected' : '' ?>>Jumlah Pengikut</option>
                <option value="created_at" <?= $sortBy === 'created_at' ? 'selected' : '' ?>>Tanggal Daftar</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label" for="uDir">Arah</label>
            <div class="btn-row">
                <select class="select" id="uDir" name="direction" style="flex:1;">
                    <option value="desc" <?= $direction === 'desc' ? 'selected' : '' ?>>Menurun</option>
                    <option value="asc" <?= $direction === 'asc' ? 'selected' : '' ?>>Menaik</option>
                </select>
                <button type="submit" class="btn btn-primary">Terapkan</button>
                <a class="btn btn-outline" href="<?= e(appUrl('admin/users.php')) ?>">Reset</a>
            </div>
        </div>
    </div>
</form>

<?php if (count($result['items']) > 0): ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Pengguna</th>
                    <th>Email</th>
                    <th>Statistik</th>
                    <th>Privasi Rak</th>
                    <th>Aksi Admin</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result['items'] as $u): ?>
                    <tr>
                        <td>#<?= (int) $u['id'] ?></td>
                        <td>
                            <a class="author-inline" href="<?= e(appUrl('profile.php?id=' . $u['id'])) ?>">
                                <img src="<?= e($u['resolved_avatar_url']) ?>" alt="Avatar <?= e($u['name']) ?>" class="avatar-xs" loading="lazy">
                                <div>
                                    <div class="fw-600"><?= e($u['name']) ?></div>
                                    <div class="text-xs text-muted">@<?= e($u['username']) ?></div>
                                </div>
                            </a>
                        </td>
                        <td class="text-sm"><?= e($u['email']) ?></td>
                        <td class="text-xs text-muted">
                            <?= (int) $u['shelf_count'] ?> rak &middot; <?= (int) $u['collections_count'] ?> koleksi<br>
                            <?= (int) $u['reviews_count'] ?> ulasan &middot; <?= (int) $u['followers_count'] ?> pengikut
                        </td>
                        <td>
                            <div class="btn-row" style="gap:0.25rem;">
                                <span class="badge badge-<?= $u['show_wishlist'] ? 'public' : 'private' ?>">W</span>
                                <span class="badge badge-<?= $u['show_in_progress'] ? 'public' : 'private' ?>">P</span>
                                <span class="badge badge-<?= $u['show_completed'] ? 'public' : 'private' ?>">F</span>
                            </div>
                        </td>
                        <td>
                            <div class="btn-row" style="gap:0.35rem;">
                                <button type="button" class="btn btn-secondary btn-sm"
                                        data-open-modal="modalResetPw"
                                        data-fill-user-id="<?= (int) $u['id'] ?>"
                                        data-fill-user-label="<?= e($u['name'] . ' (@' . $u['username'] . ')') ?>">
                                    Ganti Sandi
                                </button>
                                <button type="button" class="btn btn-outline btn-sm"
                                        data-open-modal="modalEditUser"
                                        data-fill-user-id="<?= (int) $u['id'] ?>"
                                        data-fill-name="<?= e($u['name']) ?>"
                                        data-fill-username="<?= e($u['username']) ?>"
                                        data-fill-email="<?= e($u['email']) ?>"
                                        data-fill-bio="<?= e($u['bio'] ?? '') ?>"
                                        data-fill-show-wishlist="<?= $u['show_wishlist'] ? '1' : '0' ?>"
                                        data-fill-show-in-progress="<?= $u['show_in_progress'] ? '1' : '0' ?>"
                                        data-fill-show-completed="<?= $u['show_completed'] ? '1' : '0' ?>">
                                    Edit
                                </button>
                                <?php if ($u['id'] !== $admin['id']): ?>
                                    <form method="post" action="<?= e(appUrl('admin/users.php')) ?>" data-confirm="Hapus akun @<?= e($u['username']) ?> secara permanen? Seluruh rak, koleksi, dan ulasannya akan terhapus.">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="target_user_id" value="<?= (int) $u['id'] ?>">
                                        <input type="hidden" name="return_qs" value="<?= e($currentQs) ?>">
                                        <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Halaman pengguna">
            <?php if ($page > 1): ?>
                <a class="page-btn" href="?<?= e(queryStringWith(array('page' => $page - 1))) ?>">Sebelumnya</a>
            <?php endif; ?>
            <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                <a class="page-btn <?= $p === $page ? 'is-active' : '' ?>" href="?<?= e(queryStringWith(array('page' => $p))) ?>"><?= $p ?></a>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
                <a class="page-btn" href="?<?= e(queryStringWith(array('page' => $page + 1))) ?>">Berikutnya</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php else: ?>
    <div class="empty-state">
        <h3>Pengguna tidak ditemukan</h3>
        <p>Tidak ada akun yang cocok dengan kata kunci pencarian saat ini.</p>
        <a class="btn btn-primary btn-sm" href="<?= e(appUrl('admin/users.php')) ?>">Tampilkan Semua Pengguna</a>
    </div>
<?php endif; ?>

<div class="modal-overlay" id="modalResetPw" hidden>
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalResetPwTitle">
        <div class="modal-head">
            <h3 id="modalResetPwTitle">Ganti Kata Sandi Pengguna</h3>
            <button type="button" class="btn btn-ghost btn-sm" data-close-modal>Tutup</button>
        </div>
        <p class="text-sm text-muted mb-2">Mengatur ulang kata sandi untuk: <strong data-modal-field="user-label"></strong></p>
        <form method="post" action="<?= e(appUrl('admin/users.php')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="target_user_id" data-modal-field="user-id" value="">
            <input type="hidden" name="return_qs" value="<?= e($currentQs) ?>">
            <div class="form-group">
                <label class="form-label" for="adminNewPw">Kata Sandi Baru</label>
                <input class="input" type="password" id="adminNewPw" name="new_password" minlength="6" required placeholder="Minimal 6 karakter">
            </div>
            <div class="form-group">
                <label class="form-label" for="adminConfirmPw">Konfirmasi Kata Sandi Baru</label>
                <input class="input" type="password" id="adminConfirmPw" name="confirm_password" minlength="6" required placeholder="Ketik ulang kata sandi baru">
            </div>
            <div class="btn-row mt-2">
                <button type="submit" class="btn btn-primary">Simpan Kata Sandi Baru</button>
                <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalEditUser" hidden>
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalEditUserTitle">
        <div class="modal-head">
            <h3 id="modalEditUserTitle">Edit Data Pengguna</h3>
            <button type="button" class="btn btn-ghost btn-sm" data-close-modal>Tutup</button>
        </div>
        <form method="post" action="<?= e(appUrl('admin/users.php')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="edit_user">
            <input type="hidden" name="target_user_id" data-modal-field="user-id" value="">
            <input type="hidden" name="return_qs" value="<?= e($currentQs) ?>">
            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label" for="euName">Nama Lengkap</label>
                    <input class="input" type="text" id="euName" name="name" data-modal-field="name" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="euUsername">Username</label>
                    <input class="input" type="text" id="euUsername" name="username" data-modal-field="username" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="euEmail">Email</label>
                <input class="input" type="email" id="euEmail" name="email" data-modal-field="email" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="euBio">Bio</label>
                <textarea class="textarea" id="euBio" name="bio" rows="2" data-modal-field="bio"></textarea>
            </div>
            <div class="form-group">
                <label class="form-label" for="euAvatarUrl">Ganti URL Avatar (Opsional)</label>
                <input class="input" type="url" id="euAvatarUrl" name="avatar_url" placeholder="Kosongkan jika tidak mengubah avatar">
            </div>
            <div class="form-group">
                <label class="chip-check" style="width:fit-content;">
                    <input type="checkbox" name="reset_avatar" value="1">
                    <span>Reset avatar ke default inisial</span>
                </label>
            </div>
            <div class="form-group">
                <span class="form-label">Visibilitas Rak</span>
                <div class="chip-group">
                    <label class="chip-check">
                        <input type="checkbox" name="show_wishlist" value="1" data-modal-field="show-wishlist">
                        <span>Wishlist</span>
                    </label>
                    <label class="chip-check">
                        <input type="checkbox" name="show_in_progress" value="1" data-modal-field="show-in-progress">
                        <span>Sedang Dinikmati</span>
                    </label>
                    <label class="chip-check">
                        <input type="checkbox" name="show_completed" value="1" data-modal-field="show-completed">
                        <span>Selesai</span>
                    </label>
                </div>
            </div>
            <div class="btn-row mt-2">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalCreateUser" hidden>
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modalCreateUserTitle">
        <div class="modal-head">
            <h3 id="modalCreateUserTitle">Tambah Pengguna Baru</h3>
            <button type="button" class="btn btn-ghost btn-sm" data-close-modal>Tutup</button>
        </div>
        <form method="post" action="<?= e(appUrl('admin/users.php')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create_user">
            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label" for="cuName">Nama Lengkap</label>
                    <input class="input" type="text" id="cuName" name="name" required placeholder="Nama lengkap">
                </div>
                <div class="form-group">
                    <label class="form-label" for="cuUsername">Username</label>
                    <input class="input" type="text" id="cuUsername" name="username" required placeholder="username_baru">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="cuEmail">Email</label>
                <input class="input" type="email" id="cuEmail" name="email" required placeholder="email@example.com">
            </div>
            <div class="form-group">
                <label class="form-label" for="cuPw">Kata Sandi Awal</label>
                <input class="input" type="password" id="cuPw" name="password" minlength="6" required placeholder="Minimal 6 karakter">
            </div>
            <div class="form-group">
                <label class="form-label" for="cuBio">Bio (Opsional)</label>
                <textarea class="textarea" id="cuBio" name="bio" rows="2"></textarea>
            </div>
            <div class="btn-row mt-2">
                <button type="submit" class="btn btn-primary">Buat Pengguna</button>
                <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
            </div>
        </form>
    </div>
</div>

<?php
renderFooter();
$koneksi->close();
