<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/user_service.php';

if (currentUser() !== null) {
    redirect('index.php');
}

$error = null;
$form = array('username' => '', 'name' => '', 'email' => '', 'bio' => '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['username'] = trim((string) ($_POST['username'] ?? ''));
    $form['name'] = trim((string) ($_POST['name'] ?? ''));
    $form['email'] = trim((string) ($_POST['email'] ?? ''));
    $form['bio'] = trim((string) ($_POST['bio'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (!verifyCsrf()) {
        $error = 'Sesi formulir kedaluwarsa. Silakan coba lagi.';
    } elseif (!$db) {
        $error = 'Tidak dapat terhubung ke database.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        $res = registerUser($db, $koneksi, $form['username'], $form['name'], $form['email'], $password, $form['bio']);
        if ($res['ok']) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $res['user_id'];
            setFlash('success', 'Akun berhasil dibuat. Anda sudah masuk ke OmniShelf.');
            redirect('index.php');
        } else {
            $error = $res['error'];
        }
    }
}

renderHeader('Daftar Akun', 'register', false);
?>

<section class="auth-shell">
    <h1>Buat Akun OmniShelf</h1>
    <p class="text-muted text-sm mb-3">Daftarkan akun baru untuk mengakses seluruh fitur katalog, rak, koleksi, dan panel admin.</p>

    <?php if ($error !== null): ?>
        <div class="alert alert-error" role="alert">
            <span><?= e($error) ?></span>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(appUrl('register.php')) ?>" novalidate>
        <?= csrfField() ?>
        <div class="form-group">
            <label class="form-label" for="name">Nama Lengkap</label>
            <input class="input" type="text" id="name" name="name" value="<?= e($form['name']) ?>" placeholder="Nama Anda" autocomplete="name" required>
        </div>

        <div class="form-group">
            <label class="form-label" for="username">Username</label>
            <input class="input" type="text" id="username" name="username" value="<?= e($form['username']) ?>" placeholder="username_unik" autocomplete="username" required>
        </div>

        <div class="form-group">
            <label class="form-label" for="email">Alamat Email</label>
            <input class="input" type="email" id="email" name="email" value="<?= e($form['email']) ?>" placeholder="email@example.com" autocomplete="email" required>
        </div>

        <div class="form-row-2">
            <div class="form-group">
                <label class="form-label" for="password">Kata Sandi</label>
                <input class="input" type="password" id="password" name="password" placeholder="Minimal 6 karakter" autocomplete="new-password" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="confirm_password">Ulangi Kata Sandi</label>
                <input class="input" type="password" id="confirm_password" name="confirm_password" placeholder="Ketik ulang" autocomplete="new-password" required>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="bio">Bio Singkat (Opsional)</label>
            <textarea class="textarea" id="bio" name="bio" rows="2" placeholder="Genre atau jenis media favorit Anda"><?= e($form['bio']) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-block mt-2">Daftar &amp; Masuk</button>
    </form>

    <p class="text-sm text-muted mt-3">
        Sudah memiliki akun? <a href="<?= e(appUrl('login.php')) ?>" class="fw-600">Masuk di sini</a>.
    </p>
</section>

<?php
renderFooter();
$koneksi->close();
