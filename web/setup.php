<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = null;
$dbConnected = false;
$dbError = $_GET['error'] ?? null;
$tableStats = [];
$actionMsg = null;

// Coba konek ke DB yang sudah ada
try {
    $pdo = getDB();
    $dbConnected = true;
} catch (Throwable $e) {
    $dbError = $dbError ?: $e->getMessage();
}

// Handle tombol import otomatis schema.sql + seeder.sql (hanya lokal)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_seed'])) {
    if (!verifyCsrf()) {
        $actionMsg = ['type' => 'error', 'text' => 'Token keamanan tidak valid.'];
    } else {
        $host = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
        $port = (int) ($_POST['db_port'] ?? 3306);
        $user = trim((string) ($_POST['db_user'] ?? 'root'));
        $pass = (string) ($_POST['db_pass'] ?? '');

        $schemaPath = realpath(__DIR__ . '/../ws/schema.sql');
        $seederPath = realpath(__DIR__ . '/../ws/seeder.sql');

        if (!$schemaPath || !$seederPath) {
            $actionMsg = ['type' => 'error', 'text' => 'File ws/schema.sql atau ws/seeder.sql tidak ditemukan.'];
        } else {
            try {
                $rootPdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
                $schemaSql = file_get_contents($schemaPath);
                $seederSql = file_get_contents($seederPath);
                $rootPdo->exec($schemaSql);
                $rootPdo->exec($seederSql);
                $rootPdo->exec('USE omnishelf_db');
                syncAllMediaRatings($rootPdo);

                $pdo = getDB();
                $dbConnected = true;
                $dbError = null;
                $actionMsg = ['type' => 'success', 'text' => 'Database omnishelf_db berhasil dibuat, di-seed (133 media, 6 user, 85 ulasan, 66 rak), dan rating telah disinkronisasi!'];
            } catch (Throwable $e) {
                $actionMsg = ['type' => 'error', 'text' => 'Import gagal: ' . $e->getMessage()];
            }
        }
    }
}

if ($dbConnected && $pdo instanceof PDO) {
    $tables = ['users', 'followers', 'genres', 'media_items', 'genres_media', 'reviews', 'shelf'];
    foreach ($tables as $t) {
        try {
            $tableStats[$t] = (int) $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        } catch (Throwable $e) {
            $tableStats[$t] = -1;
        }
    }
}

$pageTitle = 'Status & Setup Database';
include __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="card form-card-lg" style="margin:0 auto;">
            <h1>🛠️ Status & Setup Database OmniShelf</h1>
            <p class="muted">Memeriksa koneksi ke database <code>omnishelf_db</code> berdasarkan <code>ws/schema.sql</code> dan <code>ws/seeder.sql</code>.</p>

            <?php if ($actionMsg): ?>
                <div class="alert alert-<?= e($actionMsg['type']) ?>" style="margin-top:1rem;"><?= e($actionMsg['text']) ?></div>
            <?php endif; ?>

            <?php if ($dbConnected): ?>
                <div class="alert alert-success" style="margin-top:1rem;">
                    ✅ Terhubung ke database MySQL!
                </div>

                <div class="setup-stats-grid" style="margin-top:1.25rem;">
                    <?php foreach ($tableStats as $tbl => $cnt): ?>
                        <div class="stat-mini card">
                            <strong><?= $cnt >= 0 ? $cnt : 'N/A' ?></strong>
                            <span><?= e($tbl) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="hero-actions" style="margin-top:1.5rem;">
                    <a href="index.php" class="btn btn-primary">Buka Beranda OmniShelf &rarr;</a>
                    <?php if (currentUser($pdo)): ?>
                        <form action="actions.php" method="post" style="display:inline;">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="sync_ratings">
                            <input type="hidden" name="redirect" value="setup.php">
                            <button type="submit" class="btn btn-outline">🔄 Sinkronisasi Ulang Rating</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-error" style="margin-top:1rem;">
                    ❌ Belum terhubung ke database: <?= e($dbError) ?>
                </div>
            <?php endif; ?>

            <hr class="divider">

            <h3>⚡ Import Cepat <code>ws/schema.sql</code> & <code>ws/seeder.sql</code></h3>
            <p class="muted small">Pastikan layanan MySQL (mis. di Laragon / XAMPP) sedang berjalan. Klik tombol di bawah untuk membuat ulang database <code>omnishelf_db</code> beserta seluruh data awal.</p>

            <form method="post" class="stack-sm" style="margin-top:1rem;">
                <?= csrfField() ?>
                <input type="hidden" name="run_seed" value="1">
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Host MySQL</label>
                        <input type="text" name="db_host" value="127.0.0.1" required>
                    </div>
                    <div class="form-group">
                        <label>Port</label>
                        <input type="number" name="db_port" value="3306" required>
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Username MySQL</label>
                        <input type="text" name="db_user" value="root" required>
                    </div>
                    <div class="form-group">
                        <label>Password MySQL (kosongkan jika default Laragon/XAMPP)</label>
                        <input type="password" name="db_pass" value="">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" onclick="return confirm('Ini akan menjalankan DROP/CREATE DATABASE omnishelf_db dan mengisi ulang data seeder. Lanjutkan?')">
                    🚀 Import Schema & Seeder Sekarang
                </button>
            </form>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
