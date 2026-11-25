<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = requireDB();
if (currentUser($pdo)) {
    header('Location: index.php');
    exit;
}

$error = null;
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $identifier = trim((string) ($_POST['identifier'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($identifier === '' || $password === '') {
            $error = 'Username/email dan password wajib diisi.';
        } else {
            $stmt = $pdo->prepare('SELECT id, username, name, password FROM users WHERE username = ? OR email = ? LIMIT 1');
            $stmt->execute([$identifier, $identifier]);
            $u = $stmt->fetch();

            if ($u && (password_verify($password, $u['password']) || $password === $u['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $u['id'];
                setFlash('success', 'Selamat datang kembali, ' . $u['name'] . '!');
                header('Location: index.php');
                exit;
            }
            $error = 'Username/email atau password salah.';
        }
    }
}

// Ambil akun demo dari seeder untuk memudahkan pengujian
$demoUsers = $pdo->query('SELECT username, name, email FROM users ORDER BY id ASC LIMIT 6')->fetchAll();

$pageTitle = 'Masuk';
include __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container auth-grid">
        <div class="card auth-card">
            <h1>Masuk ke OmniShelf</h1>
            <p class="muted">Lanjutkan mengelola rak media dan ulasanmu.</p>

            <?php if ($error): ?>
                <div class="alert alert-error" style="margin-top:1rem;"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" class="stack-md" style="margin-top:1.25rem;" id="loginForm">
                <?= csrfField() ?>
                <div class="form-group">
                    <label for="l-id">Username atau Email</label>
                    <input id="l-id" type="text" name="identifier" value="<?= e($identifier) ?>" placeholder="contoh: rakha_dev" required autofocus>
                </div>
                <div class="form-group">
                    <label for="l-pass">Password</label>
                    <input id="l-pass" type="password" name="password" placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg">Masuk</button>
            </form>

            <p class="muted small text-center" style="margin-top:1.25rem;">
                Belum punya akun? <a href="register.php"><strong>Daftar sekarang</strong></a>
            </p>
        </div>

        <?php if (!empty($demoUsers)): ?>
            <div class="card demo-accounts-card">
                <h3>🔑 Akun Demo (Data Seeder)</h3>
                <p class="muted small">Klik salah satu akun di bawah untuk mengisi form otomatis. Password default semua akun seeder adalah <code>password</code>.</p>
                <div class="demo-list">
                    <?php foreach ($demoUsers as $du): ?>
                        <button type="button" class="demo-account-btn" onclick="fillDemoLogin('<?= e($du['username']) ?>')">
                            <strong><?= e($du['name']) ?></strong>
                            <span>@<?= e($du['username']) ?> · <?= e($du['email']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
