<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    $savePath = session_save_path();
    if ($savePath !== '' && !is_writable($savePath)) {
        session_save_path(sys_get_temp_dir());
    }
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/**
 * Escape HTML untuk mencegah XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * CSRF token helper.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Flash message helpers.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Redirect helper yang aman (hanya path relatif lokal).
 */
function safeRedirect(string $fallback = 'index.php', ?string $candidate = null): never
{
    $target = $candidate ?? ($_POST['redirect'] ?? $_SERVER['HTTP_REFERER'] ?? $fallback);
    // Pastikan redirect tidak mengarah ke domain eksternal
    if (!is_string($target) || $target === '' || preg_match('#^https?://#i', $target) || str_starts_with($target, '//')) {
        // Jika HTTP_REFERER berasal dari host yang sama, ambil path + query-nya
        if (is_string($target) && !empty($_SERVER['HTTP_HOST'])) {
            $parsed = parse_url($target);
            if (($parsed['host'] ?? '') === $_SERVER['HTTP_HOST']) {
                $path = $parsed['path'] ?? $fallback;
                $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
                $target = $path . $query;
            } else {
                $target = $fallback;
            }
        } else {
            $target = $fallback;
        }
    }
    header('Location: ' . $target);
    exit;
}

/**
 * Auth helpers.
 */
function currentUser(PDO $pdo): ?array
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }

    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        $cached = null;
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT u.id, u.username, u.name, u.email, u.avatar_url, u.bio, u.preferences, u.created_at,
                (SELECT COUNT(*) FROM followers f WHERE f.id_user2 = u.id) AS followers_count,
                (SELECT COUNT(*) FROM followers f WHERE f.id_user1 = u.id) AS following_count
         FROM users u
         WHERE u.id = ?
         LIMIT 1'
    );
    $stmt->execute([(int) $userId]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        $cached = null;
        return null;
    }

    $user['preferences_decoded'] = decodePreferences($user['preferences']);
    $cached = $user;
    return $cached;
}

function requireLogin(PDO $pdo): array
{
    $user = currentUser($pdo);
    if (!$user) {
        setFlash('warning', 'Silakan masuk terlebih dahulu untuk mengakses fitur ini.');
        header('Location: login.php');
        exit;
    }
    return $user;
}

/**
 * Decode preferences JSON user dengan default aman.
 */
function decodePreferences(?string $raw): array
{
    $defaults = [
        'isMovieEnabled' => true,
        'isBooksEnabled' => true,
        'isMusicEnabled' => true,
        'isGameEnabled'  => true,
    ];
    if (!$raw) {
        return $defaults;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return $defaults;
    }
    return array_merge($defaults, $decoded);
}

/**
 * Konversi preferensi user ke array tipe media aktif (movie, book, music, game).
 */
function enabledTypesFromPreferences(array $prefs): array
{
    $map = [
        'isMovieEnabled' => 'movie',
        'isBooksEnabled' => 'book',
        'isMusicEnabled' => 'music',
        'isGameEnabled'  => 'game',
    ];
    $types = [];
    foreach ($map as $key => $type) {
        if (!empty($prefs[$key])) {
            $types[] = $type;
        }
    }
    return $types;
}

/**
 * Decode metadata JSON media.
 */
function decodeMetadata(?string $raw): array
{
    if (!$raw) {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Label, ikon, dan kelas warna untuk setiap tipe media.
 */
function mediaTypeMeta(string $type): array
{
    return match ($type) {
        'movie' => [
            'label'       => 'Film',
            'plural'      => 'Film',
            'icon'        => '🎬',
            'badge_class' => 'badge-movie',
            'color'       => '#f43f5e',
            'creator_lbl' => 'Sutradara',
            'action_lbl'  => 'Tonton / Cari',
        ],
        'book' => [
            'label'       => 'Buku',
            'plural'      => 'Buku',
            'icon'        => '📚',
            'badge_class' => 'badge-book',
            'color'       => '#f59e0b',
            'creator_lbl' => 'Penulis',
            'action_lbl'  => 'Lihat di Google Books',
        ],
        'music' => [
            'label'       => 'Musik',
            'plural'      => 'Musik',
            'icon'        => '🎵',
            'badge_class' => 'badge-music',
            'color'       => '#10b981',
            'creator_lbl' => 'Artis',
            'action_lbl'  => 'Dengarkan di YouTube',
        ],
        'game' => [
            'label'       => 'Game',
            'plural'      => 'Game',
            'icon'        => '🎮',
            'badge_class' => 'badge-game',
            'color'       => '#8b5cf6',
            'creator_lbl' => 'Developer',
            'action_lbl'  => 'Buka di Steam',
        ],
        default => [
            'label'       => ucfirst($type),
            'plural'      => ucfirst($type),
            'icon'        => '✨',
            'badge_class' => 'badge-default',
            'color'       => '#6366f1',
            'creator_lbl' => 'Kreator',
            'action_lbl'  => 'Tautan Eksternal',
        ],
    };
}

/**
 * Label & kelas badge status shelf.
 */
function shelfStatusMeta(string $status): array
{
    return match ($status) {
        'wishlist' => [
            'label'       => 'Wishlist',
            'icon'        => '🔖',
            'badge_class' => 'status-wishlist',
        ],
        'in_progress' => [
            'label'       => 'Sedang Dinikmati',
            'icon'        => '⏳',
            'badge_class' => 'status-progress',
        ],
        'completed' => [
            'label'       => 'Selesai',
            'icon'        => '✅',
            'badge_class' => 'status-completed',
        ],
        default => [
            'label'       => ucfirst($status),
            'icon'        => '📌',
            'badge_class' => 'status-default',
        ],
    };
}

/**
 * Format durasi menit (film) -> "2j 44m"
 */
function formatMinutes(int|string|null $minutes): string
{
    $m = (int) $minutes;
    if ($m <= 0) {
        return '-';
    }
    $h = intdiv($m, 60);
    $rem = $m % 60;
    if ($h > 0 && $rem > 0) {
        return "{$h}j {$rem}m";
    }
    if ($h > 0) {
        return "{$h}j";
    }
    return "{$rem} menit";
}

/**
 * Format durasi detik (musik) -> "3:45"
 */
function formatSeconds(int|string|null $seconds): string
{
    $s = (int) $seconds;
    if ($s <= 0) {
        return '-';
    }
    return sprintf('%d:%02d', intdiv($s, 60), $s % 60);
}

/**
 * Format tanggal ringkas bahasa Indonesia.
 */
function formatDateIndo(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $d = date('d', $ts);
    $m = $months[(int) date('n', $ts)] ?? date('M', $ts);
    $y = date('Y', $ts);
    $res = "{$d} {$m} {$y}";
    if ($withTime) {
        $res .= ' · ' . date('H:i', $ts);
    }
    return $res;
}

/**
 * Render bintang rating (HTML).
 */
function renderStars(float $rating, bool $showNumeric = true): string
{
    $rounded = (int) round($rating);
    $html = '<span class="stars" aria-label="Rating ' . number_format($rating, 1) . ' dari 5">';
    for ($i = 1; $i <= 5; $i++) {
        $cls = $i <= $rounded ? 'star filled' : 'star';
        $html .= '<span class="' . $cls . '">★</span>';
    }
    if ($showNumeric) {
        $html .= '<span class="star-num">' . ($rating > 0 ? number_format($rating, 1) : 'Baru') . '</span>';
    }
    $html .= '</span>';
    return $html;
}

/**
 * Avatar fallback jika avatar_url kosong.
 */
function userAvatarUrl(array $user): string
{
    if (!empty($user['avatar_url'])) {
        return (string) $user['avatar_url'];
    }
    $name = urlencode((string) ($user['name'] ?? $user['username'] ?? 'User'));
    return "https://ui-avatars.com/api/?name={$name}&background=4F46E5&color=fff&size=256";
}

/**
 * Placeholder cover SVG data URI jika gambar eksternal gagal dimuat.
 */
function fallbackCoverDataUri(string $type, string $title = ''): string
{
    $meta = mediaTypeMeta($type);
    $color = $meta['color'];
    $label = strtoupper($meta['label']);
    $shortTitle = mb_strimwidth($title, 0, 26, '...');
    $safeTitle = htmlspecialchars($shortTitle, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="560" viewBox="0 0 400 560">'
        . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
        . '<stop offset="0%" stop-color="#1e293b"/><stop offset="100%" stop-color="' . $color . '" stop-opacity="0.45"/>'
        . '</linearGradient></defs>'
        . '<rect width="400" height="560" fill="url(#g)"/>'
        . '<rect x="24" y="24" width="352" height="512" rx="18" fill="none" stroke="rgba(255,255,255,0.16)" stroke-width="2"/>'
        . '<text x="200" y="250" text-anchor="middle" fill="#ffffff" font-family="Segoe UI, sans-serif" font-size="22" font-weight="700" letter-spacing="3">' . $label . '</text>'
        . '<text x="200" y="300" text-anchor="middle" fill="rgba(255,255,255,0.8)" font-family="Segoe UI, sans-serif" font-size="16">' . $safeTitle . '</text>'
        . '</svg>';
    return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
}

/**
 * Sinkronisasi rating_sum, rating_count, dan avg_rating pada satu item media.
 */
function syncMediaRating(PDO $pdo, int $mediaId): void
{
    $stmt = $pdo->prepare(
        'UPDATE media_items m
         LEFT JOIN (
             SELECT id_media,
                    COALESCE(SUM(rating), 0) AS r_sum,
                    COUNT(*) AS r_cnt,
                    COALESCE(ROUND(AVG(rating), 2), 0.00) AS r_avg
             FROM reviews
             WHERE id_media = ?
             GROUP BY id_media
         ) agg ON m.id = agg.id_media
         SET m.rating_sum   = COALESCE(agg.r_sum, 0),
             m.rating_count = COALESCE(agg.r_cnt, 0),
             m.avg_rating   = COALESCE(agg.r_avg, 0.00)
         WHERE m.id = ?'
    );
    $stmt->execute([$mediaId, $mediaId]);
}

/**
 * Sinkronisasi seluruh rating media_items dari tabel reviews.
 * Sangat berguna karena seeder.sql memasukkan 85 review dengan avg_rating awal 0.00.
 */
function syncAllMediaRatings(PDO $pdo): int
{
    $sql = 'UPDATE media_items m
            LEFT JOIN (
                SELECT id_media,
                       SUM(rating) AS r_sum,
                       COUNT(*) AS r_cnt,
                       ROUND(AVG(rating), 2) AS r_avg
                FROM reviews
                GROUP BY id_media
            ) agg ON m.id = agg.id_media
            SET m.rating_sum   = COALESCE(agg.r_sum, 0),
                m.rating_count = COALESCE(agg.r_cnt, 0),
                m.avg_rating   = COALESCE(agg.r_avg, 0.00)';
    return $pdo->exec($sql);
}

/**
 * Otomatis sinkronisasi sekali jika ada review di DB tetapi media_items belum terhitung.
 */
function ensureRatingsSynced(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $reviewCount = (int) $pdo->query('SELECT COUNT(*) FROM reviews')->fetchColumn();
    if ($reviewCount === 0) {
        return;
    }
    $sumCounts = (int) $pdo->query('SELECT COALESCE(SUM(rating_count), 0) FROM media_items')->fetchColumn();
    if ($sumCounts === 0) {
        syncAllMediaRatings($pdo);
    }
}

/**
 * Ambil daftar genre untuk sekumpulan ID media dalam 1 query (hindari N+1).
 *
 * @param int[] $mediaIds
 * @return array<int, array<int, array{id:int, name:string}>>
 */
function getGenresForMediaIds(PDO $pdo, array $mediaIds): array
{
    if (empty($mediaIds)) {
        return [];
    }
    $mediaIds = array_values(array_unique(array_map('intval', $mediaIds)));
    $placeholders = implode(',', array_fill(0, count($mediaIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT gm.media_items_id, g.id, g.name
         FROM genres_media gm
         JOIN genres g ON g.id = gm.genre_id
         WHERE gm.media_items_id IN ($placeholders)
         ORDER BY g.name ASC"
    );
    $stmt->execute($mediaIds);

    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $mid = (int) $row['media_items_id'];
        $map[$mid][] = ['id' => (int) $row['id'], 'name' => $row['name']];
    }
    return $map;
}

/**
 * Ambil status shelf user saat ini untuk sekumpulan ID media.
 *
 * @param int[] $mediaIds
 * @return array<int, string>
 */
function getUserShelfMap(PDO $pdo, int $userId, array $mediaIds): array
{
    if (empty($mediaIds)) {
        return [];
    }
    $mediaIds = array_values(array_unique(array_map('intval', $mediaIds)));
    $placeholders = implode(',', array_fill(0, count($mediaIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT id_media, status FROM shelf WHERE id_user = ? AND id_media IN ($placeholders)"
    );
    $stmt->execute(array_merge([$userId], $mediaIds));

    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $map[(int) $row['id_media']] = $row['status'];
    }
    return $map;
}

/**
 * Render kartu media yang konsisten di berbagai halaman.
 */
function renderMediaCard(array $item, array $genres = [], ?string $shelfStatus = null): string
{
    $type = $item['type'];
    $tMeta = mediaTypeMeta($type);
    $avg = (float) ($item['live_avg_rating'] ?? $item['avg_rating'] ?? 0);
    $cnt = (int) ($item['live_rating_count'] ?? $item['rating_count'] ?? 0);
    $fallback = fallbackCoverDataUri($type, $item['title']);
    $coverClass = $type === 'game' ? 'media-cover cover-landscape' : ($type === 'music' ? 'media-cover cover-square' : 'media-cover');

    ob_start();
    ?>
    <article class="media-card">
        <a href="media.php?id=<?= (int) $item['id'] ?>" class="media-card-thumb <?= $coverClass ?>">
            <img
                src="<?= e($item['cover_url']) ?>"
                alt="<?= e($item['title']) ?>"
                loading="lazy"
                data-fallback="<?= e($fallback) ?>"
                onerror="if(!this.dataset.fb){this.dataset.fb=1;this.src=this.dataset.fallback;}"
            >
            <span class="type-pill <?= e($tMeta['badge_class']) ?>">
                <?= $tMeta['icon'] ?> <?= e($tMeta['label']) ?>
            </span>
            <span class="year-pill"><?= (int) $item['release_year'] ?></span>
            <?php if ($shelfStatus): ?>
                <?php $sMeta = shelfStatusMeta($shelfStatus); ?>
                <span class="shelf-pill <?= e($sMeta['badge_class']) ?>">
                    <?= $sMeta['icon'] ?> <?= e($sMeta['label']) ?>
                </span>
            <?php endif; ?>
        </a>
        <div class="media-card-body">
            <h3 class="media-card-title">
                <a href="media.php?id=<?= (int) $item['id'] ?>"><?= e($item['title']) ?></a>
            </h3>
            <p class="media-card-creator"><?= e($item['creator']) ?></p>

            <?php if (!empty($genres)): ?>
                <div class="genre-tags compact">
                    <?php foreach (array_slice($genres, 0, 3) as $g): ?>
                        <a href="explore.php?genre=<?= (int) $g['id'] ?>" class="genre-tag"><?= e($g['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="media-card-footer">
                <?= renderStars($avg, true) ?>
                <span class="review-count"><?= $cnt ?> ulasan</span>
            </div>
        </div>
    </article>
    <?php
    return (string) ob_get_clean();
}
