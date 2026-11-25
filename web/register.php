<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = requireDB();
if (currentUser($pdo)) {
    header('Location: index.php');
    exit;
}

$error = null;
$old = [
    'username'   => '',
    'name'       => '',
    'email'      => '',
    'bio'        => '',
    'pref_movie' => true,
    'pref_book'  => true,
    'pref_music' => true,
    'pref_game'  => true,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'username'   => trim((string) ($_POST['username'] ?? '')),
        'name'       => trim((string) ($_POST['name'] ?? '')),
        'email'      => trim((string) ($_POST['email'] ?? '')),
        'bio'        => trim((string) ($_POST['bio'] ?? '')),
        'pref_movie' => isset($_POST['pref_movie']),
        'pref_book'  => isset($_POST['pref_book']),
        'pref_music' => isset($_POST['pref_music']),
        'pref_game'  => isset($_POST['pref_game']),
    ];
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password_confirm'] ?? '');

    if (!verifyCsrf()) {
        $error = 'Token keamanan tidak valid.';
    } elseif ($old['username'] === '' || $old['name'] === '' || $old['email'] === '' || $password === '') {
        $error = 'Semua kolom wajib harus diisi.';
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $old['username'])) {
        $error = 'Username harus 3–50 karakter (huruf, angka, titik, garis bawah, atau tanda hubung).';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $chk = $pdo->prepare('SELECT username, email FROM users WHERE username = ? OR email = ? LIMIT 1');
        $chk->execute([$old['username'], $old['email']]);
        $existing = $chk->fetch();
        if ($existing) {
            $error = strtolower($existing['username']) === strtolower($old['username'])
                ? 'Username sudah digunakan.'
                : 'Email sudah terdaftar.';
        } else {
            $prefsJson = json_encode([
                'isBooksEnabled' => $old['pref_book'],
                'isMovieEnabled' => $old['pref_movie'],
                'isGameEnabled'  => $old['pref_game'],
                'isMusicEnabled' => $old['pref_music'],
            ]);
            $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($old['name']) . '&background=4F46E5&color=fff&size=256';
            $ins = $pdo->prepare(
                'INSERT INTO users (username, password, name, email, avatar_url, bio, preferences)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $old['username'],
                password_hash($password, PASSWORD_DEFAULT),
                $old['name'],
                $old['email'],
                $avatarUrl,
                $old['bio'] !== '' ? $old['bio'] : null,
                $prefsJson,
            ]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $pdo->lastInsertId();
            setFlash('success', 'Akun berhasil dibuat! Selamat datang di OmniShelf, ' . $old['name'] . '.');
            header('Location: index.php');
            exit;
        }
    }
}

$pageTitle = 'Daftar Akun';
include __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="card form-card-md" style="margin:0 auto;">
            <h1>Buat Akun OmniShelf</h1>
            <p class="muted">Gabung gratis untuk membuat rak media pribadi, memberi rating, dan mengikuti anggota lain.</p>

            <?php if ($error): ?>
                <div class="alert alert-error" style="margin-top:1rem;"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" class="stack-md" style="margin-top:1.25rem;">
                <?= csrfField() ?>
                <div class="form-row-2">
                    <div class="form-group">
                        <label for="r-name">Nama Lengkap *</label>
                        <input id="r-name" type="text" name="name" value="<?= e($old['name']) ?>" placeholder="Contoh: Budi Santoso" required>
                    </div>
                    <div class="form-group">
                        <label for="r-user">Username *</label>
                        <input id="r-user" type="text" name="username" value="<?= e($old['username']) ?>" placeholder="budi_shelf" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="r-email">Email *</label>
                    <input id="r-email" type="email" name="email" value="<?= e($old['email']) ?>" placeholder="budi@email.com" required>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="r-pass">Password (min. 6 karakter) *</label>
                        <input id="r-pass" type="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label for="r-pass2">Konfirmasi Password *</label>
                        <input id="r-pass2" type="password" name="password_confirm" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="r-bio">Bio Singkat (opsional)</label>
                    <textarea id="r-bio" name="bio" rows="2" placeholder="Suka film sci-fi, buku misteri, musik indie..."><?= e($old['bio']) ?></textarea>
                </div>

                <div class="form-group">
                    <label>Kategori Media yang Kamu Minati</label>
                    <div class="pref-checkbox-grid">
                        <label class="checkbox-card"><input type="checkbox" name="pref_movie" <?= $old['pref_movie'] ? 'checked' : '' ?>><span>🎬 Film</span></label>
                        <label class="checkbox-card"><input type="checkbox" name="pref_book" <?= $old['pref_book'] ? 'checked' : '' ?>><span>📚 Buku</span></label>
                        <label class="checkbox-card"><input type="checkbox" name="pref_music" <?= $old['pref_music'] ? 'checked' : '' ?>><span>🎵 Musik</span></label>
                        <label class="checkbox-card"><input type="checkbox" name="pref_game" <?= $old['pref_game'] ? 'checked' : '' ?>><span>🎮 Game</span></label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">Daftar Sekarang</button>
            </form>

            <p class="muted small text-center" style="margin-top:1rem;">
                Sudah punya akun? <a href="login.php"><strong>Masuk di sini</strong></a>
            </p>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
