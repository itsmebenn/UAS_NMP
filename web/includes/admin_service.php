<?php
require_once __DIR__ . '/user_service.php';

function getAdminDashboardData(mysqli $db, Koneksi $koneksi): array
{
    $stats = array(
        'users' => 0,
        'media' => 0,
        'genres' => 0,
        'reviews' => 0,
        'collections' => 0,
        'curated_lists' => 0,
        'shelf_items' => 0,
        'activities' => 0,
    );

    $tables = array(
        'users' => 'users',
        'media' => 'media_items',
        'genres' => 'genres',
        'reviews' => 'reviews',
        'collections' => 'collections',
        'curated_lists' => 'curated_lists',
        'shelf_items' => 'shelf',
        'activities' => 'activities',
    );
    foreach ($tables as $key => $table) {
        $res = $db->query("SELECT COUNT(*) AS c FROM $table");
        if ($res && ($row = $res->fetch_assoc())) {
            $stats[$key] = (int) $row['c'];
        }
    }

    $typeBreakdown = array('movie' => 0, 'book' => 0, 'music' => 0, 'game' => 0);
    $resType = $db->query("SELECT type, COUNT(*) AS c FROM media_items GROUP BY type");
    while ($resType && ($row = $resType->fetch_assoc())) {
        $typeBreakdown[$row['type']] = (int) $row['c'];
    }

    // Antrean media yang belum memiliki poster/banner atau belum memiliki genre
    $needsAttention = array();
    $resAtt = $db->query(
        "SELECT m.id, m.title, m.type, m.release_year, m.poster_url, m.banner_url,
                (SELECT COUNT(*) FROM genres_media gm WHERE gm.media_items_id = m.id) AS genre_count
         FROM media_items m
         WHERE m.poster_url IS NULL OR TRIM(m.poster_url) = ''
            OR m.banner_url IS NULL OR TRIM(m.banner_url) = ''
            OR NOT EXISTS (SELECT 1 FROM genres_media gm WHERE gm.media_items_id = m.id)
         ORDER BY m.id DESC
         LIMIT 8"
    );
    while ($resAtt && ($row = $resAtt->fetch_assoc())) {
        $row['id'] = (int) $row['id'];
        $row['genre_count'] = (int) $row['genre_count'];
        $needsAttention[] = $row;
    }

    $recentUsers = array();
    $resUsers = $db->query(
        "SELECT id, username, name, email, avatar_url, created_at
         FROM users ORDER BY id DESC LIMIT 6"
    );
    while ($resUsers && ($row = $resUsers->fetch_assoc())) {
        $row['id'] = (int) $row['id'];
        $row['resolved_avatar_url'] = $koneksi->resolveAvatarUrl($row['avatar_url'], $row['name']);
        $recentUsers[] = $row;
    }

    $recentReviews = array();
    $resRev = $db->query(
        "SELECT r.id, r.id_media, r.id_user, r.rating, r.comment, r.updated_at,
                u.username, u.name AS user_name, m.title AS media_title, m.type AS media_type
         FROM reviews r
         JOIN users u ON r.id_user = u.id
         JOIN media_items m ON r.id_media = m.id
         ORDER BY r.updated_at DESC, r.id DESC
         LIMIT 6"
    );
    while ($resRev && ($row = $resRev->fetch_assoc())) {
        $row['id'] = (int) $row['id'];
        $row['rating'] = (int) $row['rating'];
        $recentReviews[] = $row;
    }

    return array(
        'stats' => $stats,
        'type_breakdown' => $typeBreakdown,
        'needs_attention' => $needsAttention,
        'recent_users' => $recentUsers,
        'recent_reviews' => $recentReviews,
    );
}

function adminListUsers(mysqli $db, Koneksi $koneksi, string $search = '', string $sortBy = 'id', string $direction = 'desc', int $page = 1, int $perPage = 20): array
{
    $whereSql = "";
    $params = array();
    $bindTypes = "";

    if (trim($search) !== '') {
        $whereSql = " WHERE u.username LIKE ? OR u.name LIKE ? OR u.email LIKE ?";
        $like = '%' . trim($search) . '%';
        $params = array($like, $like, $like);
        $bindTypes = "sss";
    }

    $cStmt = $db->prepare("SELECT COUNT(*) AS total FROM users u" . $whereSql);
    if (count($params) > 0) {
        $cStmt->bind_param($bindTypes, ...$params);
    }
    $cStmt->execute();
    $total = (int) $cStmt->get_result()->fetch_assoc()['total'];

    $sortCols = array(
        'id' => 'u.id',
        'name' => 'u.name',
        'username' => 'u.username',
        'created_at' => 'u.created_at',
        'reviews_count' => 'reviews_count',
        'followers_count' => 'followers_count',
    );
    $col = $sortCols[$sortBy] ?? 'u.id';
    $dir = (strtolower($direction) === 'asc') ? 'ASC' : 'DESC';

    $offset = max(0, ($page - 1) * $perPage);
    $sql = "SELECT u.id, u.username, u.name, u.email, u.avatar_url, u.bio,
                   u.show_wishlist, u.show_in_progress, u.show_completed, u.created_at,
                   (SELECT COUNT(*) FROM followers f WHERE f.id_user2 = u.id) AS followers_count,
                   (SELECT COUNT(*) FROM reviews r WHERE r.id_user = u.id) AS reviews_count,
                   (SELECT COUNT(*) FROM shelf s WHERE s.id_user = u.id) AS shelf_count,
                   (SELECT COUNT(*) FROM collections c WHERE c.user_id = u.id) AS collections_count
            FROM users u
            $whereSql
            ORDER BY $col $dir, u.id DESC
            LIMIT ? OFFSET ?";

    $runParams = array_merge($params, array($perPage, $offset));
    $runTypes = $bindTypes . "ii";

    $stmt = $db->prepare($sql);
    $stmt->bind_param($runTypes, ...$runParams);
    $stmt->execute();
    $res = $stmt->get_result();

    $items = array();
    while ($r = $res->fetch_assoc()) {
        $r['id'] = (int) $r['id'];
        $r['show_wishlist'] = (bool) $r['show_wishlist'];
        $r['show_in_progress'] = (bool) $r['show_in_progress'];
        $r['show_completed'] = (bool) $r['show_completed'];
        $r['followers_count'] = (int) $r['followers_count'];
        $r['reviews_count'] = (int) $r['reviews_count'];
        $r['shelf_count'] = (int) $r['shelf_count'];
        $r['collections_count'] = (int) $r['collections_count'];
        $r['resolved_avatar_url'] = $koneksi->resolveAvatarUrl($r['avatar_url'], $r['name']);
        $items[] = $r;
    }

    return array('items' => $items, 'total' => $total);
}

function adminResetUserPassword(mysqli $db, int $targetUserId, string $newPassword, string $confirmPassword): array
{
    if (strlen($newPassword) < 6) {
        return array('ok' => false, 'error' => 'Kata sandi baru minimal 6 karakter.');
    }
    if ($newPassword !== $confirmPassword) {
        return array('ok' => false, 'error' => 'Konfirmasi kata sandi tidak cocok.');
    }

    $chk = $db->prepare("SELECT username FROM users WHERE id = ? LIMIT 1");
    $chk->bind_param("i", $targetUserId);
    $chk->execute();
    $user = $chk->get_result()->fetch_assoc();
    if (!$user) {
        return array('ok' => false, 'error' => 'Pengguna tidak ditemukan.');
    }

    $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->bind_param("si", $hashed, $targetUserId);
    $stmt->execute();

    return array('ok' => true, 'message' => 'Kata sandi untuk @' . $user['username'] . ' berhasil direset.');
}

function adminSaveMedia(mysqli $db, ?int $mediaId, array $post, ?array $posterFile = null, ?array $bannerFile = null): array
{
    $title = trim((string) ($post['title'] ?? ''));
    $type = strtolower(trim((string) ($post['type'] ?? '')));
    $creator = trim((string) ($post['creator'] ?? ''));
    $releaseYear = (int) ($post['release_year'] ?? 0);
    $description = trim((string) ($post['description'] ?? ''));
    $descriptionVal = $description !== '' ? $description : null;

    if ($title === '' || $creator === '' || $releaseYear < 1800 || $releaseYear > 2100) {
        return array('ok' => false, 'error' => 'Judul, kreator, dan tahun rilis (1800-2100) wajib diisi.');
    }
    if (!in_array($type, array('movie', 'book', 'music', 'game'), true)) {
        return array('ok' => false, 'error' => 'Tipe media tidak valid.');
    }

    $existing = null;
    if ($mediaId !== null && $mediaId > 0) {
        $find = $db->prepare("SELECT id, poster_url, banner_url FROM media_items WHERE id = ? LIMIT 1");
        $find->bind_param("i", $mediaId);
        $find->execute();
        $existing = $find->get_result()->fetch_assoc();
        if (!$existing) {
            return array('ok' => false, 'error' => 'Media tidak ditemukan.');
        }
    }

    $posterUrl = trim((string) ($post['poster_url'] ?? ''));
    $bannerUrl = trim((string) ($post['banner_url'] ?? ''));
    if ($existing !== null) {
        if ($posterUrl === '' && empty($post['clear_poster'])) {
            $posterUrl = (string) ($existing['poster_url'] ?? '');
        }
        if ($bannerUrl === '' && empty($post['clear_banner'])) {
            $bannerUrl = (string) ($existing['banner_url'] ?? '');
        }
    }
    $posterVal = $posterUrl !== '' ? $posterUrl : null;
    $bannerVal = $bannerUrl !== '' ? $bannerUrl : null;

    $metadataJson = buildMediaMetadataJson($type, $post);
    $genreIds = array();
    if (isset($post['genre_ids']) && is_array($post['genre_ids'])) {
        foreach ($post['genre_ids'] as $gid) {
            $id = (int) $gid;
            if ($id > 0) {
                $genreIds[] = $id;
            }
        }
        $genreIds = array_values(array_unique($genreIds));
    }

    $db->begin_transaction();
    try {
        if ($existing === null) {
            $ins = $db->prepare(
                "INSERT INTO media_items (title, type, creator, release_year, metadata, description, poster_url, banner_url)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $ins->bind_param("sssissss", $title, $type, $creator, $releaseYear, $metadataJson, $descriptionVal, $posterVal, $bannerVal);
            $ins->execute();
            $targetId = (int) $db->insert_id;
        } else {
            $targetId = (int) $existing['id'];
            $upd = $db->prepare(
                "UPDATE media_items
                 SET title = ?, type = ?, creator = ?, release_year = ?, metadata = ?, description = ?, poster_url = ?, banner_url = ?
                 WHERE id = ?"
            );
            $upd->bind_param("sssissssi", $title, $type, $creator, $releaseYear, $metadataJson, $descriptionVal, $posterVal, $bannerVal, $targetId);
            $upd->execute();
        }

        // Tangani unggahan file poster/banner lokal jika dikirim
        $slug = preg_replace('/[^a-z0-9]+/', '_', strtolower($title));
        $slug = trim((string) $slug, '_');
        if ($slug === '') {
            $slug = 'media';
        }
        $slug = substr($slug, 0, 48);

        $updatedPoster = $posterVal;
        $updatedBanner = $bannerVal;
        $needsAssetUpdate = false;

        if ($posterFile !== null && isset($posterFile['error']) && $posterFile['error'] !== UPLOAD_ERR_NO_FILE) {
            $up = saveUploadedImage($posterFile, 'poster', $targetId . '_' . $slug . '_poster');
            if (!$up['ok']) {
                $db->rollback();
                return array('ok' => false, 'error' => 'Poster: ' . $up['error']);
            }
            $updatedPoster = $up['path'];
            $needsAssetUpdate = true;
        }
        if ($bannerFile !== null && isset($bannerFile['error']) && $bannerFile['error'] !== UPLOAD_ERR_NO_FILE) {
            $up = saveUploadedImage($bannerFile, 'banner', $targetId . '_' . $slug . '_banner');
            if (!$up['ok']) {
                $db->rollback();
                return array('ok' => false, 'error' => 'Banner: ' . $up['error']);
            }
            $updatedBanner = $up['path'];
            $needsAssetUpdate = true;
        }

        if ($needsAssetUpdate) {
            $aUpd = $db->prepare("UPDATE media_items SET poster_url = ?, banner_url = ? WHERE id = ?");
            $aUpd->bind_param("ssi", $updatedPoster, $updatedBanner, $targetId);
            $aUpd->execute();
        }

        // Sinkronisasi genres_media
        $delG = $db->prepare("DELETE FROM genres_media WHERE media_items_id = ?");
        $delG->bind_param("i", $targetId);
        $delG->execute();

        if (count($genreIds) > 0) {
            $insG = $db->prepare("INSERT IGNORE INTO genres_media (genre_id, media_items_id) VALUES (?, ?)");
            foreach ($genreIds as $gid) {
                $insG->bind_param("ii", $gid, $targetId);
                $insG->execute();
            }
        }

        $db->commit();
        return array(
            'ok' => true,
            'id' => $targetId,
            'message' => $existing === null ? 'Media baru "' . $title . '" berhasil ditambahkan.' : 'Data media "' . $title . '" berhasil diperbarui.'
        );
    } catch (Throwable $e) {
        $db->rollback();
        return array('ok' => false, 'error' => 'Gagal menyimpan media: ' . $e->getMessage());
    }
}

function adminDeleteMedia(mysqli $db, int $mediaId): array
{
    $stmt = $db->prepare("DELETE FROM media_items WHERE id = ?");
    $stmt->bind_param("i", $mediaId);
    $stmt->execute();
    if ($stmt->affected_rows === 0) {
        return array('ok' => false, 'error' => 'Media tidak ditemukan.');
    }
    return array('ok' => true, 'message' => 'Media berhasil dihapus beserta relasinya.');
}

function adminRecalculateAllRatings(mysqli $db): array
{
    $db->query(
        "UPDATE media_items m
         SET m.rating_sum = COALESCE((SELECT SUM(r.rating) FROM reviews r WHERE r.id_media = m.id), 0),
             m.rating_count = (SELECT COUNT(*) FROM reviews r WHERE r.id_media = m.id),
             m.avg_rating = COALESCE((SELECT ROUND(AVG(r.rating), 2) FROM reviews r WHERE r.id_media = m.id), 0.00)"
    );
    return array('ok' => true, 'message' => 'Seluruh statistik rating media telah disinkronkan ulang dari tabel reviews.');
}

function adminListGenresWithCounts(mysqli $db, string $search = '', string $sortBy = 'name', string $direction = 'asc'): array
{
    $sql = "SELECT g.id, g.name,
                   (SELECT COUNT(*) FROM genres_media gm WHERE gm.genre_id = g.id) AS media_count
            FROM genres g";
    $params = array();
    $bindTypes = "";
    if (trim($search) !== '') {
        $sql .= " WHERE g.name LIKE ?";
        $params[] = '%' . trim($search) . '%';
        $bindTypes .= "s";
    }

    $sortCols = array('id' => 'g.id', 'name' => 'g.name', 'media_count' => 'media_count');
    $col = $sortCols[$sortBy] ?? 'g.name';
    $dir = (strtolower($direction) === 'desc') ? 'DESC' : 'ASC';
    $sql .= " ORDER BY $col $dir, g.id ASC";

    $stmt = $db->prepare($sql);
    if (count($params) > 0) {
        $stmt->bind_param($bindTypes, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = array();
    while ($r = $res->fetch_assoc()) {
        $r['id'] = (int) $r['id'];
        $r['media_count'] = (int) $r['media_count'];
        $rows[] = $r;
    }
    return $rows;
}

function adminCreateGenre(mysqli $db, string $name): array
{
    $name = trim($name);
    if ($name === '') {
        return array('ok' => false, 'error' => 'Nama genre wajib diisi.');
    }
    try {
        $stmt = $db->prepare("INSERT INTO genres (name) VALUES (?)");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        return array('ok' => true, 'message' => 'Genre "' . $name . '" berhasil ditambahkan.');
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            return array('ok' => false, 'error' => 'Nama genre sudah ada.');
        }
        return array('ok' => false, 'error' => 'Gagal menambah genre.');
    }
}

function adminUpdateGenre(mysqli $db, int $genreId, string $name): array
{
    $name = trim($name);
    if ($name === '') {
        return array('ok' => false, 'error' => 'Nama genre wajib diisi.');
    }
    try {
        $stmt = $db->prepare("UPDATE genres SET name = ? WHERE id = ?");
        $stmt->bind_param("si", $name, $genreId);
        $stmt->execute();
        return array('ok' => true, 'message' => 'Genre berhasil diubah menjadi "' . $name . '".');
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            return array('ok' => false, 'error' => 'Nama genre sudah digunakan.');
        }
        return array('ok' => false, 'error' => 'Gagal mengubah genre.');
    }
}

function adminDeleteGenre(mysqli $db, int $genreId): array
{
    $stmt = $db->prepare("DELETE FROM genres WHERE id = ?");
    $stmt->bind_param("i", $genreId);
    $stmt->execute();
    return array('ok' => true, 'message' => 'Genre berhasil dihapus.');
}

function adminSaveCuratedList(mysqli $db, ?int $listId, string $title, ?string $description, string $mediaType, int $sortOrder): array
{
    $title = trim($title);
    if ($title === '') {
        return array('ok' => false, 'error' => 'Judul daftar kurasi wajib diisi.');
    }
    $desc = ($description !== null && trim($description) !== '') ? trim($description) : null;
    $type = in_array($mediaType, array('all', 'movie', 'book', 'music', 'game'), true) ? $mediaType : 'all';

    if ($listId !== null && $listId > 0) {
        $stmt = $db->prepare("UPDATE curated_lists SET title = ?, description = ?, media_type = ?, sort_order = ? WHERE id = ?");
        $stmt->bind_param("sssii", $title, $desc, $type, $sortOrder, $listId);
        $stmt->execute();
        return array('ok' => true, 'id' => $listId, 'message' => 'Daftar kurasi diperbarui.');
    }

    $stmt = $db->prepare("INSERT INTO curated_lists (title, description, media_type, sort_order) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssi", $title, $desc, $type, $sortOrder);
    $stmt->execute();
    return array('ok' => true, 'id' => (int) $db->insert_id, 'message' => 'Daftar kurasi "' . $title . '" berhasil dibuat.');
}

function adminDeleteCuratedList(mysqli $db, int $listId): array
{
    $stmt = $db->prepare("DELETE FROM curated_lists WHERE id = ?");
    $stmt->bind_param("i", $listId);
    $stmt->execute();
    return array('ok' => true, 'message' => 'Daftar kurasi berhasil dihapus.');
}

function adminAddCuratedItem(mysqli $db, int $listId, int $mediaId): array
{
    $stmt = $db->prepare("INSERT IGNORE INTO curated_list_items (curated_list_id, media_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $listId, $mediaId);
    $stmt->execute();
    if ($stmt->affected_rows === 0) {
        return array('ok' => false, 'error' => 'Media sudah ada di daftar kurasi ini.');
    }
    return array('ok' => true, 'message' => 'Media ditambahkan ke daftar kurasi.');
}

function adminRemoveCuratedItem(mysqli $db, int $listId, int $mediaId): array
{
    $stmt = $db->prepare("DELETE FROM curated_list_items WHERE curated_list_id = ? AND media_id = ?");
    $stmt->bind_param("ii", $listId, $mediaId);
    $stmt->execute();
    return array('ok' => true, 'message' => 'Media dikeluarkan dari daftar kurasi.');
}

function adminListReviews(mysqli $db, Koneksi $koneksi, string $search = '', ?int $rating = null, int $limit = 50): array
{
    $conditions = array();
    $params = array();
    $bindTypes = "";

    if (trim($search) !== '') {
        $conditions[] = "(r.comment LIKE ? OR u.username LIKE ? OR u.name LIKE ? OR m.title LIKE ?)";
        $like = '%' . trim($search) . '%';
        $params = array_merge($params, array($like, $like, $like, $like));
        $bindTypes .= "ssss";
    }
    if ($rating !== null && $rating >= 1 && $rating <= 5) {
        $conditions[] = "r.rating = ?";
        $params[] = $rating;
        $bindTypes .= "i";
    }

    $whereSql = count($conditions) > 0 ? (" WHERE " . implode(" AND ", $conditions)) : "";
    $sql = "SELECT r.id, r.id_user, r.id_media, r.rating, r.comment, r.updated_at,
                   u.username, u.name AS user_name, u.avatar_url,
                   m.title AS media_title, m.type AS media_type
            FROM reviews r
            JOIN users u ON r.id_user = u.id
            JOIN media_items m ON r.id_media = m.id
            $whereSql
            ORDER BY r.updated_at DESC, r.id DESC
            LIMIT ?";
    $params[] = $limit;
    $bindTypes .= "i";

    $stmt = $db->prepare($sql);
    $stmt->bind_param($bindTypes, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = array();
    while ($r = $res->fetch_assoc()) {
        $r['id'] = (int) $r['id'];
        $r['rating'] = (int) $r['rating'];
        $r['resolved_avatar_url'] = $koneksi->resolveAvatarUrl($r['avatar_url'], $r['user_name']);
        $rows[] = $r;
    }
    return $rows;
}

function adminListCollections(mysqli $db, string $search = '', string $visibility = '', int $limit = 50): array
{
    $conditions = array();
    $params = array();
    $bindTypes = "";

    if (trim($search) !== '') {
        $conditions[] = "(col.name LIKE ? OR col.description LIKE ? OR u.username LIKE ?)";
        $like = '%' . trim($search) . '%';
        $params = array_merge($params, array($like, $like, $like));
        $bindTypes .= "sss";
    }
    if (in_array($visibility, array('public', 'private'), true)) {
        $conditions[] = "col.visibility = ?";
        $params[] = $visibility;
        $bindTypes .= "s";
    }

    $whereSql = count($conditions) > 0 ? (" WHERE " . implode(" AND ", $conditions)) : "";
    $sql = "SELECT col.id, col.name, col.description, col.visibility, col.user_id, col.updated_at,
                   u.username AS owner_username, u.name AS owner_name,
                   (SELECT COUNT(*) FROM collection_items ci WHERE ci.collection_id = col.id) AS item_count
            FROM collections col
            JOIN users u ON col.user_id = u.id
            $whereSql
            ORDER BY col.updated_at DESC, col.id DESC
            LIMIT ?";
    $params[] = $limit;
    $bindTypes .= "i";

    $stmt = $db->prepare($sql);
    $stmt->bind_param($bindTypes, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = array();
    while ($r = $res->fetch_assoc()) {
        $r['id'] = (int) $r['id'];
        $r['item_count'] = (int) $r['item_count'];
        $rows[] = $r;
    }
    return $rows;
}

function adminListActivities(mysqli $db, string $actionType = '', int $limit = 60): array
{
    $sql = "SELECT a.id, a.user_id, a.media_id, a.action_type, a.created_at,
                   u.username, u.name AS user_name, m.title AS media_title, m.type AS media_type
            FROM activities a
            JOIN users u ON a.user_id = u.id
            JOIN media_items m ON a.media_id = m.id";
    $params = array();
    $bindTypes = "";

    if (in_array($actionType, array('wishlist', 'in_progress', 'finished', 'review'), true)) {
        $sql .= " WHERE a.action_type = ?";
        $params[] = $actionType;
        $bindTypes .= "s";
    }

    $sql .= " ORDER BY a.created_at DESC, a.id DESC LIMIT ?";
    $params[] = $limit;
    $bindTypes .= "i";

    $stmt = $db->prepare($sql);
    $stmt->bind_param($bindTypes, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = array();
    while ($r = $res->fetch_assoc()) {
        $r['id'] = (int) $r['id'];
        $rows[] = $r;
    }
    return $rows;
}

function adminDeleteActivity(mysqli $db, int $activityId): array
{
    $stmt = $db->prepare("DELETE FROM activities WHERE id = ?");
    $stmt->bind_param("i", $activityId);
    $stmt->execute();
    return array('ok' => true, 'message' => 'Log aktivitas dihapus.');
}
