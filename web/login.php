<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/user_service.php';

if (currentUser() !== null) {
    redirect('index.php');
}

$error = null;
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman dan coba lagi.';
    } elseif (!$db) {
        $error = 'Tidak dapat terhubung ke database.';
    } else {
        $identifier = trim((string) ($_POST['identifier'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if ($identifier === '' || $password === '') {
            $error = 'Username atau email serta kata sandi wajib diisi.';
        } else {
            $res = authenticateUser($db, $identifier, $password);
            if ($res['ok']) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $res['user_id'];
                setFlash('success', 'Selamat datang kembali, ' . $res['name'] . '.');
                redirect('index.php');
            } else {
                $error = $res['error'];
            }
        }
    }
}

renderHeader('Masuk', 'login', false);
?>

<section class="auth-shell">
    <h1>Masuk ke OmniShelf</h1>
    <p class="text-muted text-sm mb-3">Masuk dengan akun OmniShelf Anda untuk mengelola katalog media, rak pribadi, komunitas, dan panel admin.</p>

    <?php if ($error !== null): ?>
        <div class="alert alert-error" role="alert">
            <span><?= e($error) ?></span>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(appUrl('login.php')) ?>" novalidate>
        <?= csrfField() ?>
        <div class="form-group">
            <label class="form-label" for="identifier">Username atau Email</label>
            <input class="input" type="text" id="identifier" name="identifier" value="<?= e($identifier) ?>" placeholder="username atau email@domain.com" autocomplete="username" required>
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Kata Sandi</label>
            <input class="input" type="password" id="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block mt-2">Masuk ke Akun</button>
    </form>

    <p class="text-sm text-muted mt-3">
        Belum memiliki akun? <a href="<?= e(appUrl('register.php')) ?>" class="fw-600">Buat akun baru</a>.
    </p>
</section>

<?php
renderFooter();
$koneksi->close();
