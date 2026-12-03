<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/user_service.php';

$user = requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!verifyCsrf()) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('settings.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'update_profile') {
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
        $file = isset($_FILES['avatar_file']) ? $_FILES['avatar_file'] : null;
        $res = updateUserProfileData($db, $user['id'], $payload, $file);
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
        redirect('settings.php');
    } elseif ($action === 'change_password') {
        $res = changeOwnPassword(
            $db,
            $user['id'],
            (string) ($_POST['old_password'] ?? ''),
            (string) ($_POST['new_password'] ?? ''),
            (string) ($_POST['confirm_password'] ?? '')
        );
        setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
        redirect('settings.php');
    } elseif ($action === 'delete_account') {
        $res = deleteUserAccount($db, $user['id'], (string) ($_POST['confirm_password'] ?? ''));
        if ($res['ok']) {
            $_SESSION = array();
            session_destroy();
            session_start();
            setFlash('info', 'Akun Anda telah dihapus secara permanen.');
            redirect('login.php');
        } else {
            setFlash('error', $res['error']);
            redirect('settings.php');
        }
    }
}

$freshProfile = $db ? getUserProfile($db, $koneksi, $user['id']) : $user;
renderHeader('Pengaturan Akun', 'settings', false);
?>

<div class="page-header">
    <div>
        <h1>Pengaturan Akun</h1>
        <p>Perbarui data profil, avatar, privasi rak, kata sandi, atau hapus akun Anda.</p>
    </div>
    <a class="btn btn-outline btn-sm" href="<?= e(appUrl('profile.php')) ?>">Lihat Profil Saya</a>
</div>

<div class="detail-grid">
    <section class="panel">
        <h2 class="mb-2">Informasi Profil &amp; Avatar</h2>

        <form method="post" action="<?= e(appUrl('settings.php')) ?>" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="update_profile">

            <div class="author-inline mb-2">
                <img src="<?= e($freshProfile['resolved_avatar_url']) ?>" alt="Avatar saat ini" class="avatar-md">
                <div>
                    <div class="fw-600"><?= e($freshProfile['name']) ?></div>
                    <div class="text-xs text-muted">Unggah file gambar baru (disimpan ke <code>assets/profile/<?= (int) $user['id'] ?>.jpg</code>) atau tempel URL gambar.</div>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label" for="avatarFile">Unggah Foto Avatar (JPG/PNG/WebP, maks 5 MB)</label>
                    <input class="input" type="file" id="avatarFile" name="avatar_file" accept="image/*">
                </div>
                <div class="form-group">
                    <label class="form-label" for="avatarUrl">Atau URL Gambar Eksternal</label>
                    <input class="input" type="url" id="avatarUrl" name="avatar_url" placeholder="https://example.com/avatar.jpg">
                </div>
            </div>

            <div class="form-group">
                <label class="chip-check" style="width:fit-content;">
                    <input type="checkbox" name="reset_avatar" value="1">
                    <span>Reset ke avatar inisial default</span>
                </label>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label" for="sName">Nama Lengkap</label>
                    <input class="input" type="text" id="sName" name="name" value="<?= e($freshProfile['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="sUsername">Username</label>
                    <input class="input" type="text" id="sUsername" name="username" value="<?= e($freshProfile['username']) ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="sEmail">Email</label>
                <input class="input" type="email" id="sEmail" name="email" value="<?= e($freshProfile['email']) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="sBio">Bio</label>
                <textarea class="textarea" id="sBio" name="bio" rows="3"><?= e($freshProfile['bio'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <span class="form-label">Visibilitas Rak di Profil Publik &amp; Feed Komunitas</span>
                <div class="chip-group mt-1">
                    <label class="chip-check">
                        <input type="checkbox" name="show_wishlist" value="1" <?= !empty($freshProfile['show_wishlist']) ? 'checked' : '' ?>>
                        <span>Tampilkan Wishlist</span>
                    </label>
                    <label class="chip-check">
                        <input type="checkbox" name="show_in_progress" value="1" <?= !empty($freshProfile['show_in_progress']) ? 'checked' : '' ?>>
                        <span>Tampilkan Sedang Dinikmati</span>
                    </label>
                    <label class="chip-check">
                        <input type="checkbox" name="show_completed" value="1" <?= !empty($freshProfile['show_completed']) ? 'checked' : '' ?>>
                        <span>Tampilkan Selesai</span>
                    </label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary mt-2">Simpan Perubahan Profil</button>
        </form>
    </section>

    <div class="stack-list">
        <section class="panel">
            <h2 class="mb-2">Ganti Kata Sandi</h2>
            <form method="post" action="<?= e(appUrl('settings.php')) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                    <label class="form-label" for="oldPw">Kata Sandi Lama</label>
                    <input class="input" type="password" id="oldPw" name="old_password" autocomplete="current-password" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="newPw">Kata Sandi Baru</label>
                    <input class="input" type="password" id="newPw" name="new_password" autocomplete="new-password" minlength="6" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="confirmPw">Konfirmasi Kata Sandi Baru</label>
                    <input class="input" type="password" id="confirmPw" name="confirm_password" autocomplete="new-password" minlength="6" required>
                </div>
                <button type="submit" class="btn btn-primary">Perbarui Kata Sandi</button>
            </form>
        </section>

        <section class="panel" style="border-color: var(--error);">
            <h2 style="color: var(--error);" class="mb-1">Hapus Akun Permanen</h2>
            <p class="text-sm text-muted mb-2">Menghapus akun akan menghapus seluruh rak, koleksi, catatan pribadi, dan ulasan Anda secara permanen. Statistik rating media akan disinkronkan ulang.</p>
            <form method="post" action="<?= e(appUrl('settings.php')) ?>" data-confirm="Anda yakin ingin menghapus akun secara permanen? Tindakan ini tidak dapat dibatalkan.">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete_account">
                <div class="form-group">
                    <label class="form-label" for="delPw">Masukkan Kata Sandi untuk Konfirmasi</label>
                    <input class="input" type="password" id="delPw" name="confirm_password" required placeholder="Kata sandi akun Anda">
                </div>
                <button type="submit" class="btn btn-danger">Hapus Akun Saya</button>
            </form>
        </section>
    </div>
</div>

<?php
renderFooter();
$koneksi->close();
