<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../koneksi.php';

$koneksi = new Koneksi();
$db = $koneksi->getConnection();
$dbError = $koneksi->getLastError();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function appUrl(string $path = ''): string
{
    $scriptName = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '';
    $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    if (preg_match('#/admin$#', $dir)) {
        $dir = rtrim(str_replace('\\', '/', dirname($dir)), '/');
    }
    $prefix = ($dir === '' || $dir === '/' || $dir === '.') ? '' : $dir;
    return $prefix . '/' . ltrim($path, '/');
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string
{
    return (string) ($_SESSION['csrf_token'] ?? '');
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): bool
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    return $token !== '' && hash_equals(csrfToken(), $token);
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = array(
        'type' => $type,
        'message' => $message
    );
}

function popFlashes(): array
{
    $items = $_SESSION['flash_messages'] ?? array();
    unset($_SESSION['flash_messages']);
    return $items;
}

function redirect(string $relativePath): void
{
    header('Location: ' . appUrl($relativePath));
    exit;
}

function currentUserId(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function currentUser(): ?array
{
    global $db, $koneksi;
    $uid = currentUserId();
    if ($uid === null || !$db) {
        return null;
    }
    static $cached = false;
    static $userRow = null;
    if ($cached) {
        return $userRow;
    }
    $cached = true;
    $stmt = $db->prepare(
        "SELECT id, username, name, email, avatar_url, bio, show_wishlist, show_in_progress, show_completed, created_at
         FROM users WHERE id = ? LIMIT 1"
    );
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $row['id'] = (int) $row['id'];
        $row['show_wishlist'] = (bool) $row['show_wishlist'];
        $row['show_in_progress'] = (bool) $row['show_in_progress'];
        $row['show_completed'] = (bool) $row['show_completed'];
        $row['resolved_avatar_url'] = $koneksi->resolveAvatarUrl($row['avatar_url'], $row['name']);
        $userRow = $row;
    } else {
        unset($_SESSION['user_id']);
        $userRow = null;
    }
    return $userRow;
}

function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        $next = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        setFlash('info', 'Masuk terlebih dahulu untuk mengakses halaman ini.');
        redirect('login.php' . ($next !== '' ? '?next=' . urlencode($next) : ''));
    }
    return $user;
}

function mediaTypeLabel(string $type): string
{
    $map = array(
        'movie' => 'Film',
        'book' => 'Buku',
        'music' => 'Musik',
        'game' => 'Game',
        'all' => 'Semua Media'
    );
    return $map[strtolower($type)] ?? ucfirst($type);
}

function shelfStatusLabel(?string $status): string
{
    $map = array(
        'wishlist' => 'Wishlist',
        'in_progress' => 'Sedang Dinikmati',
        'finished' => 'Selesai'
    );
    return $status !== null ? ($map[$status] ?? ucfirst($status)) : 'Belum di Rak';
}

function formatDateId(?string $datetime): string
{
    if ($datetime === null || trim($datetime) === '') {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $months = array(
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    );
    $m = (int) date('n', $ts);
    return date('d', $ts) . ' ' . ($months[$m] ?? date('M', $ts)) . ' ' . date('Y', $ts);
}

function formatRelativeTime(?string $datetime): string
{
    if ($datetime === null || trim($datetime) === '') {
        return '';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Baru saja';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' menit lalu';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' jam lalu';
    }
    if ($diff < 604800) {
        return floor($diff / 86400) . ' hari lalu';
    }
    return formatDateId($datetime);
}

function saveUploadedImage(array $file, string $subDir, string $baseFilename): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return array('ok' => false, 'path' => null, 'error' => null);
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return array('ok' => false, 'path' => null, 'error' => 'Unggahan gambar gagal (kode ' . (int) $file['error'] . ').');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        return array('ok' => false, 'path' => null, 'error' => 'Ukuran gambar maksimal 5 MB.');
    }

    $tmp = $file['tmp_name'];
    $info = @getimagesize($tmp);
    if ($info === false) {
        return array('ok' => false, 'path' => null, 'error' => 'File yang dipilih bukan gambar valid.');
    }

    $targetDir = __DIR__ . '/../assets/' . trim($subDir, '/');
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return array('ok' => false, 'path' => null, 'error' => 'Folder tujuan unggahan tidak dapat dibuat.');
    }

    $fileName = $baseFilename . '.jpg';
    $targetPath = $targetDir . '/' . $fileName;
    $saved = false;

    $raw = @file_get_contents($tmp);
    if ($raw !== false && function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
        $src = @imagecreatefromstring($raw);
        if ($src !== false) {
            $w = imagesx($src);
            $h = imagesy($src);
            $dst = imagecreatetruecolor($w, $h);
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefilledrectangle($dst, 0, 0, $w, $h, $white);
            imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);
            $saved = @imagejpeg($dst, $targetPath, 86);
            unset($src, $dst);
        }
    }

    if (!$saved) {
        $saved = @move_uploaded_file($tmp, $targetPath) || ($raw !== false && @file_put_contents($targetPath, $raw) !== false);
    }

    if (!$saved) {
        return array('ok' => false, 'path' => null, 'error' => 'Gagal menyimpan file gambar ke server.');
    }

    return array(
        'ok' => true,
        'path' => 'omnishelf/assets/' . trim($subDir, '/') . '/' . $fileName,
        'error' => null
    );
}

function queryStringWith(array $overrides): string
{
    $params = $_GET;
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    return http_build_query($params);
}
