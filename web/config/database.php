<?php
declare(strict_types=1);

/**
 * Konfigurasi koneksi database OmniShelf.
 * Mendukung environment variables, database lokal (omnishelf_db),
 * serta fallback ke konfigurasi server (hybrid_160424057) seperti di folder ws/.
 */

function getDbConfigCandidates(): array
{
    $candidates = [];

    // 1. Jika environment variable diset secara eksplisit
    if (getenv('OMNISHELF_DB_NAME')) {
        $candidates[] = [
            'host' => getenv('OMNISHELF_DB_HOST') ?: '127.0.0.1',
            'port' => (int) (getenv('OMNISHELF_DB_PORT') ?: 3306),
            'user' => getenv('OMNISHELF_DB_USER') ?: 'root',
            'pass' => getenv('OMNISHELF_DB_PASS') ?: '',
            'name' => getenv('OMNISHELF_DB_NAME'),
        ];
    }

    // 2. Default lokal Laragon / XAMPP (sesuai schema.sql & seeder.sql)
    $candidates[] = [
        'host' => '127.0.0.1',
        'port' => 3306,
        'user' => 'root',
        'pass' => '',
        'name' => 'omnishelf_db',
    ];

    // 3. Fallback konfigurasi server UBAYA (sesuai ws/*.php)
    $candidates[] = [
        'host' => 'localhost',
        'port' => 3306,
        'user' => 'hybrid_160424057',
        'pass' => 'ubaya',
        'name' => 'hybrid_160424057',
    ];

    return $candidates;
}

/**
 * Mengembalikan instance PDO yang aktif atau melempar PDOException jika semua kandidat gagal.
 */
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $lastError = null;
    foreach (getDbConfigCandidates() as $cfg) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $cfg['host'],
            $cfg['port'],
            $cfg['name']
        );
        try {
            $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => 3,
            ]);
            return $pdo;
        } catch (PDOException $e) {
            $lastError = $e;
        }
    }

    throw $lastError ?? new PDOException('Gagal terhubung ke database MySQL.');
}

/**
 * Mengembalikan instance PDO untuk aplikasi web.
 * Jika database belum siap, otomatis arahkan ke halaman setup.php.
 */
function requireDB(): PDO
{
    try {
        $pdo = getDB();
        // Pastikan tabel utama tersedia
        $pdo->query('SELECT 1 FROM media_items LIMIT 1');
        return $pdo;
    } catch (Throwable $e) {
        $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
        if ($script !== 'setup.php') {
            header('Location: setup.php?error=' . urlencode($e->getMessage()));
            exit;
        }
        throw $e;
    }
}
