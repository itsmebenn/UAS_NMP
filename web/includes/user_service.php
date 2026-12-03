<?php
require_once __DIR__ . '/media_service.php';

function authenticateUser(mysqli $db, string $identifier, string $password): array
{
    $stmt = $db->prepare("SELECT id, username, password, name FROM users WHERE username = ? OR email = ? LIMIT 1");
    $stmt->bind_param("ss", $identifier, $identifier);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user) {
        return array('ok' => false, 'error' => 'Username, email, atau kata sandi tidak cocok.');
    }

    // Mendukung hash bcrypt maupun plain text untuk akun data dummy seeder
    $valid = password_verify($password, $user['password']) || $password === $user['password'];
    if (!$valid) {
        return array('ok' => false, 'error' => 'Username, email, atau kata sandi tidak cocok.');
    }

    return array('ok' => true, 'user_id' => (int) $user['id'], 'name' => $user['name']);
}

function registerUser(mysqli $db, Koneksi $koneksi, string $username, string $name, string $email, string $password, ?string $bio = null): array
{
    $username = trim($username);
    $name = trim($name);
    $email = trim($email);
    $bio = ($bio !== null && trim($bio) !== '') ? trim($bio) : null;

    if ($username === '' || $name === '' || $email === '' || $password === '') {
        return array('ok' => false, 'error' => 'Semua kolom wajib harus diisi.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return array('ok' => false, 'error' => 'Format alamat email tidak valid.');
    }
    if (strlen($password) < 6) {
        return array('ok' => false, 'error' => 'Kata sandi minimal 6 karakter.');
    }

    $chk = $db->prepare("SELECT username, email FROM users WHERE username = ? OR email = ? LIMIT 1");
    $chk->bind_param("ss", $username, $email);
    $chk->execute();
    if ($dup = $chk->get_result()->fetch_assoc()) {
        $msg = (strtolower($dup['username']) === strtolower($username))
            ? 'Username sudah digunakan akun lain.'
            : 'Email sudah terdaftar.';
        return array('ok' => false, 'error' => $msg);
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $defaultAvatar = $koneksi->getDefaultAvatarUrl($name);

    $stmt = $db->prepare("INSERT INTO users (username, password, name, email, avatar_url, bio) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $username, $hashed, $name, $email, $defaultAvatar, $bio);
    $stmt->execute();

    return array('ok' => true, 'user_id' => (int) $db->insert_id);
}

function getUserProfile(mysqli $db, Koneksi $koneksi, int $targetUserId): ?array
{
    $stmt = $db->prepare(
        "SELECT u.id, u.username, u.name, u.email, u.avatar_url, u.bio,
                u.show_wishlist, u.show_in_progress, u.show_completed, u.created_at,
                (SELECT COUNT(*) FROM followers f WHERE f.id_user2 = u.id) AS followers_count,
                (SELECT COUNT(*) FROM followers f WHERE f.id_user1 = u.id) AS following_count,
                (SELECT COUNT(*) FROM reviews r WHERE r.id_user = u.id) AS reviews_count,
                (SELECT COUNT(*) FROM collections col WHERE col.user_id = u.id) AS collections_count,
                ((SELECT COUNT(*) FROM collections col WHERE col.user_id = u.id AND col.visibility = 'public')
                 + IF(u.show_wishlist = 1, 1, 0)
                 + IF(u.show_in_progress = 1, 1, 0)
                 + IF(u.show_completed = 1, 1, 0)) AS public_collections_count,
                (SELECT COUNT(*) FROM shelf s WHERE s.id_user = u.id) AS shelf_count
         FROM users u WHERE u.id = ? LIMIT 1"
    );
    $stmt->bind_param("i", $targetUserId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) {
        return null;
    }

    $row['id'] = (int) $row['id'];
    $row['show_wishlist'] = (bool) $row['show_wishlist'];
    $row['show_in_progress'] = (bool) $row['show_in_progress'];
    $row['show_completed'] = (bool) $row['show_completed'];
    $row['followers_count'] = (int) $row['followers_count'];
    $row['following_count'] = (int) $row['following_count'];
    $row['reviews_count'] = (int) $row['reviews_count'];
    $row['collections_count'] = (int) $row['collections_count'];
    $row['public_collections_count'] = (int) $row['public_collections_count'];
    $row['shelf_count'] = (int) $row['shelf_count'];
    $row['resolved_avatar_url'] = $koneksi->resolveAvatarUrl($row['avatar_url'], $row['name']);
    return $row;
}

function searchUsers(mysqli $db, Koneksi $koneksi, string $query, int $viewerId, int $limit = 12): array
{
    $sql = "SELECT u.id, u.username, u.name, u.avatar_url, u.bio,
                   (SELECT COUNT(*) FROM followers f WHERE f.id_user2 = u.id) AS followers_count,
                   EXISTS (SELECT 1 FROM followers f2 WHERE f2.id_user1 = ? AND f2.id_user2 = u.id) AS is_following
            FROM users u
            WHERE u.id != ?";
    $params = array($viewerId, $viewerId);
    $bindTypes = "ii";

    if (trim($query) !== '') {
        $sql .= " AND (u.username LIKE ? OR u.name LIKE ?)";
        $like = '%' . trim($query) . '%';
        $params[] = $like;
        $params[] = $like;
        $bindTypes .= "ss";
    }

    $sql .= " ORDER BY followers_count DESC, u.name ASC LIMIT ?";
    $params[] = $limit;
    $bindTypes .= "i";

    $stmt = $db->prepare($sql);
    $stmt->bind_param($bindTypes, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = array();
    while ($r = $res->fetch_assoc()) {
        $r['id'] = (int) $r['id'];
        $r['followers_count'] = (int) $r['followers_count'];
        $r['is_following'] = (bool) $r['is_following'];
        $r['resolved_avatar_url'] = $koneksi->resolveAvatarUrl($r['avatar_url'], $r['name']);
        $rows[] = $r;
    }
    return $rows;
}

function isFollowing(mysqli $db, int $meId, int $otherId): bool
{
    $stmt = $db->prepare("SELECT 1 FROM followers WHERE id_user1 = ? AND id_user2 = ? LIMIT 1");
    $stmt->bind_param("ii", $meId, $otherId);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

function toggleFollow(mysqli $db, int $meId, int $otherId, string $action): array
{
    if ($meId === $otherId) {
        return array('ok' => false, 'error' => 'Tidak dapat mengikuti akun sendiri.');
    }
    if ($action === 'follow') {
        $stmt = $db->prepare("INSERT IGNORE INTO followers (id_user1, id_user2) VALUES (?, ?)");
        $stmt->bind_param("ii", $meId, $otherId);
        $stmt->execute();
        return array('ok' => true, 'message' => 'Berhasil mengikuti pengguna.');
    }
    if ($action === 'unfollow') {
        $stmt = $db->prepare("DELETE FROM followers WHERE id_user1 = ? AND id_user2 = ?");
        $stmt->bind_param("ii", $meId, $otherId);
        $stmt->execute();
        return array('ok' => true, 'message' => 'Berhenti mengikuti pengguna.');
    }
    return array('ok' => false, 'error' => 'Aksi follow tidak valid.');
}

function getFollowList(mysqli $db, Koneksi $koneksi, int $userId, string $type = 'followers'): array
{
    if ($type === 'following') {
        $sql = "SELECT u.id, u.username, u.name, u.avatar_url, u.bio, f.created_at AS followed_at
                FROM followers f JOIN users u ON f.id_user2 = u.id
                WHERE f.id_user1 = ? ORDER BY f.created_at DESC";
    } else {
        $sql = "SELECT u.id, u.username, u.name, u.avatar_url, u.bio, f.created_at AS followed_at
                FROM followers f JOIN users u ON f.id_user1 = u.id
                WHERE f.id_user2 = ? ORDER BY f.created_at DESC";
    }
    $stmt = $db->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = array();
    while ($r = $res->fetch_assoc()) {
        $r['id'] = (int) $r['id'];
        $r['resolved_avatar_url'] = $koneksi->resolveAvatarUrl($r['avatar_url'], $r['name']);
        $rows[] = $r;
    }
    return $rows;
}

function setShelfStatus(mysqli $db, int $userId, int $mediaId, string $status): array
{
    if (!in_array($status, array('wishlist', 'in_progress', 'finished'), true)) {
        return array('ok' => false, 'error' => 'Status rak tidak valid.');
    }

    $db->begin_transaction();
    try {
        $chk = $db->prepare("SELECT status FROM shelf WHERE id_user = ? AND id_media = ? LIMIT 1");
        $chk->bind_param("ii", $userId, $mediaId);
        $chk->execute();
        $existing = $chk->get_result()->fetch_assoc();

        if ($existing) {
            $oldStatus = $existing['status'];
            $sql = ($status === 'finished')
                ? "UPDATE shelf SET status = ?, completed_at = NOW() WHERE id_user = ? AND id_media = ?"
                : "UPDATE shelf SET status = ?, completed_at = NULL WHERE id_user = ? AND id_media = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("sii", $status, $userId, $mediaId);
            $stmt->execute();

            if ($oldStatus !== $status) {
                $act = $db->prepare("INSERT INTO activities (user_id, media_id, action_type) VALUES (?, ?, ?)");
                $act->bind_param("iis", $userId, $mediaId, $status);
                $act->execute();
            }
            $msg = 'Status rak diperbarui menjadi ' . shelfStatusLabel($status) . '.';
        } else {
            $sql = ($status === 'finished')
                ? "INSERT INTO shelf (id_user, id_media, status, completed_at) VALUES (?, ?, ?, NOW())"
                : "INSERT INTO shelf (id_user, id_media, status, completed_at) VALUES (?, ?, ?, NULL)";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("iis", $userId, $mediaId, $status);
            $stmt->execute();

            $act = $db->prepare("INSERT INTO activities (user_id, media_id, action_type) VALUES (?, ?, ?)");
            $act->bind_param("iis", $userId, $mediaId, $status);
            $act->execute();
            $msg = 'Media ditambahkan ke rak ' . shelfStatusLabel($status) . '.';
        }

        $db->commit();
        return array('ok' => true, 'message' => $msg);
    } catch (Throwable $e) {
        $db->rollback();
        return array('ok' => false, 'error' => 'Gagal memperbarui rak: ' . $e->getMessage());
    }
}

function removeShelfItem(mysqli $db, int $userId, int $mediaId): array
{
    $db->begin_transaction();
    try {
        $del = $db->prepare("DELETE FROM shelf WHERE id_user = ? AND id_media = ?");
        $del->bind_param("ii", $userId, $mediaId);
        $del->execute();

        $act = $db->prepare("DELETE FROM activities WHERE user_id = ? AND media_id = ? AND action_type IN ('wishlist', 'in_progress', 'finished')");
        $act->bind_param("ii", $userId, $mediaId);
        $act->execute();

        $db->commit();
        return array('ok' => true, 'message' => 'Media dihapus dari rak.');
    } catch (Throwable $e) {
        $db->rollback();
        return array('ok' => false, 'error' => 'Gagal menghapus dari rak.');
    }
}

function getUserShelf(mysqli $db, Koneksi $koneksi, int $ownerId, ?int $viewerId, string $search = '', string $typeFilter = '', string $sortBy = 'added_at'): array
{
    $owner = getUserProfile($db, $koneksi, $ownerId);
    if (!$owner) {
        return array();
    }

    $isOwner = ($viewerId !== null && $viewerId === $ownerId);
    $visMap = array(
        'wishlist' => $owner['show_wishlist'] ? 'public' : 'private',
        'in_progress' => $owner['show_in_progress'] ? 'public' : 'private',
        'finished' => $owner['show_completed'] ? 'public' : 'private',
    );

    $sortCols = array(
        'added_at' => 's.created_at DESC, m.id DESC',
        'title' => 'm.title ASC, m.id DESC',
        'year' => 'm.release_year DESC, m.id DESC',
        'avg_rating' => 'm.avg_rating DESC, m.id DESC',
    );
    $orderSql = $sortCols[$sortBy] ?? $sortCols['added_at'];

    $groups = array();
    foreach (array('in_progress', 'wishlist', 'finished') as $st) {
        if (!$isOwner && $visMap[$st] !== 'public') {
            continue;
        }

        $sql = "SELECT m.id, m.title, m.type, m.creator, m.release_year, m.poster_url, m.banner_url, m.avg_rating,
                       s.created_at AS added_at, s.completed_at
                FROM shelf s
                JOIN media_items m ON s.id_media = m.id
                WHERE s.id_user = ? AND s.status = ?";
        $params = array($ownerId, $st);
        $bindTypes = "is";

        if ($search !== '') {
            $sql .= " AND (m.title LIKE ? OR m.creator LIKE ?)";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $bindTypes .= "ss";
        }
        if ($typeFilter !== '' && in_array($typeFilter, array('movie', 'book', 'music', 'game'), true)) {
            $sql .= " AND m.type = ?";
            $params[] = $typeFilter;
            $bindTypes .= "s";
        }

        $sql .= " ORDER BY $orderSql";
        $stmt = $db->prepare($sql);
        $stmt->bind_param($bindTypes, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();

        $items = array();
        while ($item = $res->fetch_assoc()) {
            $item['id'] = (int) $item['id'];
            $item['release_year'] = (int) $item['release_year'];
            $item['avg_rating'] = (float) $item['avg_rating'];
            $item['resolved_poster_url'] = $koneksi->resolveAssetUrl($item['poster_url'], 'assets/poster');
            $item['resolved_banner_url'] = $koneksi->resolveAssetUrl($item['banner_url'], 'assets/banner');
            $items[] = $item;
        }

        $groups[$st] = array(
            'status' => $st,
            'label' => shelfStatusLabel($st),
            'visibility' => $visMap[$st],
            'item_count' => count($items),
            'items' => $items,
        );
    }

    return $groups;
}

function updateShelfVisibility(mysqli $db, int $userId, ?bool $showWishlist, ?bool $showInProgress, ?bool $showCompleted): array
{
    $stmt = $db->prepare("SELECT show_wishlist, show_in_progress, show_completed FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $cur = $stmt->get_result()->fetch_assoc();
    if (!$cur) {
        return array('ok' => false, 'error' => 'Pengguna tidak ditemukan.');
    }

    $w = ($showWishlist !== null) ? ($showWishlist ? 1 : 0) : (int) $cur['show_wishlist'];
    $p = ($showInProgress !== null) ? ($showInProgress ? 1 : 0) : (int) $cur['show_in_progress'];
    $c = ($showCompleted !== null) ? ($showCompleted ? 1 : 0) : (int) $cur['show_completed'];

    $upd = $db->prepare("UPDATE users SET show_wishlist = ?, show_in_progress = ?, show_completed = ? WHERE id = ?");
    $upd->bind_param("iiii", $w, $p, $c, $userId);
    $upd->execute();

    return array('ok' => true, 'message' => 'Pengaturan visibilitas rak diperbarui.');
}

function getUserCollections(mysqli $db, Koneksi $koneksi, int $ownerId, ?int $viewerId, string $sortBy = 'updated_at'): array
{
    $isOwner = ($viewerId !== null && $viewerId === $ownerId);
    $sql = "SELECT col.id, col.name, col.description, col.user_id, col.visibility, col.created_at, col.updated_at,
                   (SELECT COUNT(*) FROM collection_items ci WHERE ci.collection_id = col.id) AS item_count,
                   (SELECT m.poster_url FROM collection_items ci JOIN media_items m ON ci.media_id = m.id
                    WHERE ci.collection_id = col.id ORDER BY ci.added_at DESC, ci.media_id DESC LIMIT 1) AS poster_url,
                   (SELECT m.banner_url FROM collection_items ci JOIN media_items m ON ci.media_id = m.id
                    WHERE ci.collection_id = col.id ORDER BY ci.added_at DESC, ci.media_id DESC LIMIT 1) AS banner_url
            FROM collections col
            WHERE col.user_id = ?";
    if (!$isOwner) {
        $sql .= " AND col.visibility = 'public'";
    }

    $sortCols = array(
        'updated_at' => 'col.updated_at DESC, col.id DESC',
        'name' => 'col.name ASC, col.id DESC',
        'id' => 'col.id ASC',
        'item_count' => 'item_count DESC, col.id DESC',
    );
    $sql .= " ORDER BY " . ($sortCols[$sortBy] ?? $sortCols['updated_at']);

    $stmt = $db->prepare($sql);
    $stmt->bind_param("i", $ownerId);
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = array();
    while ($r = $res->fetch_assoc()) {
        $r['id'] = (int) $r['id'];
        $r['user_id'] = (int) $r['user_id'];
        $r['item_count'] = (int) $r['item_count'];
        $r['resolved_poster_url'] = $koneksi->resolveAssetUrl($r['poster_url'], 'assets/poster');
        $r['resolved_banner_url'] = $koneksi->resolveAssetUrl($r['banner_url'], 'assets/banner');
        $rows[] = $r;
    }
    return $rows;
}

function getCollectionDetail(mysqli $db, Koneksi $koneksi, int $collectionId, ?int $viewerId, bool $allowPrivateOverride = false, string $search = '', string $typeFilter = '', string $sortBy = 'added_at'): ?array
{
    $stmt = $db->prepare(
        "SELECT col.id, col.name, col.description, col.user_id, col.visibility, col.created_at, col.updated_at,
                u.username AS owner_username, u.name AS owner_name, u.avatar_url AS owner_avatar_url
         FROM collections col
         JOIN users u ON col.user_id = u.id
         WHERE col.id = ? LIMIT 1"
    );
    $stmt->bind_param("i", $collectionId);
    $stmt->execute();
    $col = $stmt->get_result()->fetch_assoc();
    if (!$col) {
        return null;
    }

    $col['id'] = (int) $col['id'];
    $col['user_id'] = (int) $col['user_id'];
    if (!$allowPrivateOverride && $col['visibility'] === 'private' && $viewerId !== $col['user_id']) {
        return null;
    }
    $col['resolved_owner_avatar_url'] = $koneksi->resolveAvatarUrl($col['owner_avatar_url'], $col['owner_name']);

    $sql = "SELECT m.id, m.title, m.type, m.creator, m.release_year, m.poster_url, m.banner_url, m.avg_rating, ci.added_at
            FROM collection_items ci
            JOIN media_items m ON ci.media_id = m.id
            WHERE ci.collection_id = ?";
    $params = array($collectionId);
    $bindTypes = "i";

    if ($search !== '') {
        $sql .= " AND (m.title LIKE ? OR m.creator LIKE ?)";
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $bindTypes .= "ss";
    }
    if ($typeFilter !== '' && in_array($typeFilter, array('movie', 'book', 'music', 'game'), true)) {
        $sql .= " AND m.type = ?";
        $params[] = $typeFilter;
        $bindTypes .= "s";
    }

    $sortCols = array(
        'added_at' => 'ci.added_at DESC, m.id DESC',
        'title' => 'm.title ASC, m.id DESC',
        'year' => 'm.release_year DESC, m.id DESC',
        'avg_rating' => 'm.avg_rating DESC, m.id DESC',
    );
    $sql .= " ORDER BY " . ($sortCols[$sortBy] ?? $sortCols['added_at']);

    $iStmt = $db->prepare($sql);
    $iStmt->bind_param($bindTypes, ...$params);
    $iStmt->execute();
    $iRes = $iStmt->get_result();

    $items = array();
    while ($item = $iRes->fetch_assoc()) {
        $item['id'] = (int) $item['id'];
        $item['release_year'] = (int) $item['release_year'];
        $item['avg_rating'] = (float) $item['avg_rating'];
        $item['resolved_poster_url'] = $koneksi->resolveAssetUrl($item['poster_url'], 'assets/poster');
        $item['resolved_banner_url'] = $koneksi->resolveAssetUrl($item['banner_url'], 'assets/banner');
        $items[] = $item;
    }

    $col['items'] = $items;
    $col['item_count'] = count($items);
    return $col;
}

function createCollection(mysqli $db, int $userId, string $name, ?string $description, string $visibility = 'private'): array
{
    $name = trim($name);
    if ($name === '') {
        return array('ok' => false, 'error' => 'Nama koleksi tidak boleh kosong.');
    }
    $desc = ($description !== null && trim($description) !== '') ? trim($description) : null;
    $vis = in_array($visibility, array('public', 'private'), true) ? $visibility : 'private';

    $stmt = $db->prepare("INSERT INTO collections (name, description, user_id, visibility) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssis", $name, $desc, $userId, $vis);
    $stmt->execute();

    return array('ok' => true, 'id' => (int) $db->insert_id, 'message' => 'Koleksi "' . $name . '" berhasil dibuat.');
}

function updateCollection(mysqli $db, int $collectionId, string $name, ?string $description, string $visibility, ?int $mustOwnUserId = null): array
{
    $name = trim($name);
    if ($name === '') {
        return array('ok' => false, 'error' => 'Nama koleksi tidak boleh kosong.');
    }
    $desc = ($description !== null && trim($description) !== '') ? trim($description) : null;
    $vis = in_array($visibility, array('public', 'private'), true) ? $visibility : 'private';

    if ($mustOwnUserId !== null) {
        $stmt = $db->prepare("UPDATE collections SET name = ?, description = ?, visibility = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sssii", $name, $desc, $vis, $collectionId, $mustOwnUserId);
    } else {
        $stmt = $db->prepare("UPDATE collections SET name = ?, description = ?, visibility = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $desc, $vis, $collectionId);
    }
    $stmt->execute();
    return array('ok' => true, 'message' => 'Koleksi berhasil diperbarui.');
}

function deleteCollection(mysqli $db, int $collectionId, ?int $mustOwnUserId = null): array
{
    if ($mustOwnUserId !== null) {
        $stmt = $db->prepare("DELETE FROM collections WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $collectionId, $mustOwnUserId);
    } else {
        $stmt = $db->prepare("DELETE FROM collections WHERE id = ?");
        $stmt->bind_param("i", $collectionId);
    }
    $stmt->execute();
    if ($stmt->affected_rows === 0) {
        return array('ok' => false, 'error' => 'Koleksi tidak ditemukan atau tidak berhak dihapus.');
    }
    return array('ok' => true, 'message' => 'Koleksi berhasil dihapus.');
}

function syncMediaCollections(mysqli $db, int $userId, int $mediaId, array $desiredIds): array
{
    $cleanDesired = array();
    foreach ($desiredIds as $cid) {
        $id = (int) $cid;
        if ($id > 0) {
            $cleanDesired[] = $id;
        }
    }
    $cleanDesired = array_values(array_unique($cleanDesired));

    if (count($cleanDesired) > 0) {
        $placeholders = implode(", ", array_fill(0, count($cleanDesired), "?"));
        $types = str_repeat("i", count($cleanDesired)) . "i";
        $params = array_merge($cleanDesired, array($userId));
        $own = $db->prepare("SELECT id FROM collections WHERE id IN ($placeholders) AND user_id = ?");
        $own->bind_param($types, ...$params);
        $own->execute();
        if ($own->get_result()->num_rows !== count($cleanDesired)) {
            return array('ok' => false, 'error' => 'Sebagian koleksi bukan milik akun Anda.');
        }
    }

    $exStmt = $db->prepare(
        "SELECT ci.collection_id FROM collection_items ci
         JOIN collections col ON ci.collection_id = col.id
         WHERE col.user_id = ? AND ci.media_id = ?"
    );
    $exStmt->bind_param("ii", $userId, $mediaId);
    $exStmt->execute();
    $exRes = $exStmt->get_result();
    $existingIds = array();
    while ($r = $exRes->fetch_assoc()) {
        $existingIds[] = (int) $r['collection_id'];
    }

    $toAdd = array_values(array_diff($cleanDesired, $existingIds));
    $toRemove = array_values(array_diff($existingIds, $cleanDesired));

    $db->begin_transaction();
    try {
        $touch = $db->prepare("UPDATE collections SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        if (count($toAdd) > 0) {
            $ins = $db->prepare("INSERT IGNORE INTO collection_items (collection_id, media_id) VALUES (?, ?)");
            foreach ($toAdd as $cid) {
                $ins->bind_param("ii", $cid, $mediaId);
                $ins->execute();
                $touch->bind_param("i", $cid);
                $touch->execute();
            }
        }
        if (count($toRemove) > 0) {
            $del = $db->prepare("DELETE FROM collection_items WHERE collection_id = ? AND media_id = ?");
            foreach ($toRemove as $cid) {
                $del->bind_param("ii", $cid, $mediaId);
                $del->execute();
                $touch->bind_param("i", $cid);
                $touch->execute();
            }
        }
        $db->commit();
        return array(
            'ok' => true,
            'message' => 'Koleksi media disinkronkan (' . count($toAdd) . ' ditambah, ' . count($toRemove) . ' dihapus).'
        );
    } catch (Throwable $e) {
        $db->rollback();
        return array('ok' => false, 'error' => 'Gagal menyinkronkan koleksi.');
    }
}

function addMediaToCollection(mysqli $db, int $collectionId, int $mediaId): array
{
    $db->begin_transaction();
    try {
        $ins = $db->prepare("INSERT IGNORE INTO collection_items (collection_id, media_id) VALUES (?, ?)");
        $ins->bind_param("ii", $collectionId, $mediaId);
        $ins->execute();
        if ($ins->affected_rows > 0) {
            $touch = $db->prepare("UPDATE collections SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $touch->bind_param("i", $collectionId);
            $touch->execute();
            $db->commit();
            return array('ok' => true, 'message' => 'Media ditambahkan ke koleksi.');
        }
        $db->commit();
        return array('ok' => false, 'error' => 'Media sudah ada di dalam koleksi ini.');
    } catch (Throwable $e) {
        $db->rollback();
        return array('ok' => false, 'error' => 'Gagal menambahkan media ke koleksi.');
    }
}

function removeMediaFromCollection(mysqli $db, int $collectionId, int $mediaId): array
{
    $db->begin_transaction();
    try {
        $del = $db->prepare("DELETE FROM collection_items WHERE collection_id = ? AND media_id = ?");
        $del->bind_param("ii", $collectionId, $mediaId);
        $del->execute();
        if ($del->affected_rows > 0) {
            $touch = $db->prepare("UPDATE collections SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $touch->bind_param("i", $collectionId);
            $touch->execute();
        }
        $db->commit();
        return array('ok' => true, 'message' => 'Media dikeluarkan dari koleksi.');
    } catch (Throwable $e) {
        $db->rollback();
        return array('ok' => false, 'error' => 'Gagal mengeluarkan media dari koleksi.');
    }
}

function addPersonalNote(mysqli $db, int $userId, int $mediaId, string $notes): array
{
    $notes = trim($notes);
    if ($notes === '') {
        return array('ok' => false, 'error' => 'Isi catatan tidak boleh kosong.');
    }
    $stmt = $db->prepare("INSERT INTO personal_notes (user_id, media_id, notes) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $userId, $mediaId, $notes);
    $stmt->execute();
    return array('ok' => true, 'message' => 'Catatan pribadi disimpan.');
}

function updatePersonalNote(mysqli $db, int $noteId, int $userId, string $notes): array
{
    $notes = trim($notes);
    if ($notes === '') {
        return array('ok' => false, 'error' => 'Isi catatan tidak boleh kosong.');
    }
    $stmt = $db->prepare("UPDATE personal_notes SET notes = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("sii", $notes, $noteId, $userId);
    $stmt->execute();
    return array('ok' => true, 'message' => 'Catatan pribadi diperbarui.');
}

function deletePersonalNote(mysqli $db, int $noteId, int $userId): array
{
    $stmt = $db->prepare("DELETE FROM personal_notes WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $noteId, $userId);
    $stmt->execute();
    return array('ok' => true, 'message' => 'Catatan pribadi dihapus.');
}

function saveReview(mysqli $db, int $userId, int $mediaId, int $rating, ?string $comment): array
{
    if ($rating < 1 || $rating > 5) {
        return array('ok' => false, 'error' => 'Rating harus antara 1 sampai 5.');
    }
    $comment = ($comment !== null && trim($comment) !== '') ? trim($comment) : null;

    $db->begin_transaction();
    try {
        $chk = $db->prepare("SELECT id FROM reviews WHERE id_user = ? AND id_media = ? LIMIT 1");
        $chk->bind_param("ii", $userId, $mediaId);
        $chk->execute();
        $existing = $chk->get_result()->fetch_assoc();

        if ($existing) {
            $revId = (int) $existing['id'];
            $upd = $db->prepare("UPDATE reviews SET rating = ?, comment = ? WHERE id = ?");
            $upd->bind_param("isi", $rating, $comment, $revId);
            $upd->execute();
            $msg = 'Ulasan Anda diperbarui.';
        } else {
            $ins = $db->prepare("INSERT INTO reviews (id_user, id_media, rating, comment) VALUES (?, ?, ?, ?)");
            $ins->bind_param("iiis", $userId, $mediaId, $rating, $comment);
            $ins->execute();
            $revId = (int) $db->insert_id;

            $act = $db->prepare("INSERT INTO activities (user_id, media_id, action_type, review_id) VALUES (?, ?, 'review', ?)");
            $act->bind_param("iii", $userId, $mediaId, $revId);
            $act->execute();
            $msg = 'Ulasan Anda berhasil diterbitkan.';
        }

        syncMediaRating($db, $mediaId);
        $db->commit();
        return array('ok' => true, 'message' => $msg);
    } catch (Throwable $e) {
        $db->rollback();
        return array('ok' => false, 'error' => 'Gagal menyimpan ulasan: ' . $e->getMessage());
    }
}

function deleteReview(mysqli $db, int $reviewId, ?int $mustOwnUserId = null): array
{
    if ($mustOwnUserId !== null) {
        $find = $db->prepare("SELECT id, id_media FROM reviews WHERE id = ? AND id_user = ? LIMIT 1");
        $find->bind_param("ii", $reviewId, $mustOwnUserId);
    } else {
        $find = $db->prepare("SELECT id, id_media FROM reviews WHERE id = ? LIMIT 1");
        $find->bind_param("i", $reviewId);
    }
    $find->execute();
    $row = $find->get_result()->fetch_assoc();
    if (!$row) {
        return array('ok' => false, 'error' => 'Ulasan tidak ditemukan.');
    }

    $mediaId = (int) $row['id_media'];
    $db->begin_transaction();
    try {
        $del = $db->prepare("DELETE FROM reviews WHERE id = ?");
        $del->bind_param("i", $reviewId);
        $del->execute();

        syncMediaRating($db, $mediaId);
        $db->commit();
        return array('ok' => true, 'message' => 'Ulasan dihapus dan rating media disinkronkan.');
    } catch (Throwable $e) {
        $db->rollback();
        return array('ok' => false, 'error' => 'Gagal menghapus ulasan.');
    }
}

function getUserReviews(mysqli $db, Koneksi $koneksi, int $userId): array
{
    $stmt = $db->prepare(
        "SELECT r.id, r.id_media, r.rating, r.comment, r.updated_at,
                m.title AS media_title, m.type AS media_type, m.creator AS media_creator,
                m.release_year AS media_year, m.poster_url AS media_poster_url
         FROM reviews r
         JOIN media_items m ON r.id_media = m.id
         WHERE r.id_user = ?
         ORDER BY r.updated_at DESC, r.id DESC"
    );
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = array();
    while ($r = $res->fetch_assoc()) {
        $r['id'] = (int) $r['id'];
        $r['id_media'] = (int) $r['id_media'];
        $r['rating'] = (int) $r['rating'];
        $r['media_year'] = (int) $r['media_year'];
        $r['resolved_poster_url'] = $koneksi->resolveAssetUrl($r['media_poster_url'], 'assets/poster');
        $rows[] = $r;
    }
    return $rows;
}

function getCommunityFeeds(mysqli $db, Koneksi $koneksi, int $userId, array $actionTypes = array(), bool $includeSelf = false, int $limit = 25, int $offset = 0): array
{
    $params = array();
    $bindTypes = "";

    if ($includeSelf) {
        $sql = "SELECT a.id, a.user_id, a.media_id, a.action_type, a.created_at,
                       u.username, u.name AS user_name, u.avatar_url,
                       m.title AS media_title, m.type AS media_type, m.creator AS media_creator,
                       m.release_year AS media_year, m.poster_url AS media_poster_url,
                       r.id AS review_id, r.rating, r.comment,
                       my_s.status AS my_shelf_status
                FROM activities a
                JOIN users u ON a.user_id = u.id
                JOIN media_items m ON a.media_id = m.id
                LEFT JOIN reviews r ON a.review_id = r.id
                LEFT JOIN shelf my_s ON my_s.id_user = ? AND my_s.id_media = a.media_id
                WHERE (a.user_id = ? OR EXISTS (SELECT 1 FROM followers f WHERE f.id_user1 = ? AND f.id_user2 = a.user_id))";
        $params = array($userId, $userId, $userId);
        $bindTypes = "iii";
    } else {
        $sql = "SELECT a.id, a.user_id, a.media_id, a.action_type, a.created_at,
                       u.username, u.name AS user_name, u.avatar_url,
                       m.title AS media_title, m.type AS media_type, m.creator AS media_creator,
                       m.release_year AS media_year, m.poster_url AS media_poster_url,
                       r.id AS review_id, r.rating, r.comment,
                       my_s.status AS my_shelf_status
                FROM activities a
                JOIN followers f ON f.id_user2 = a.user_id AND f.id_user1 = ?
                JOIN users u ON a.user_id = u.id
                JOIN media_items m ON a.media_id = m.id
                LEFT JOIN reviews r ON a.review_id = r.id
                LEFT JOIN shelf my_s ON my_s.id_user = ? AND my_s.id_media = a.media_id
                WHERE 1=1";
        $params = array($userId, $userId);
        $bindTypes = "ii";
    }

    $sql .= " AND (
        a.user_id = ?
        OR a.action_type = 'review'
        OR (a.action_type = 'wishlist' AND u.show_wishlist = 1)
        OR (a.action_type = 'in_progress' AND u.show_in_progress = 1)
        OR (a.action_type = 'finished' AND u.show_completed = 1)
    )";
    $params[] = $userId;
    $bindTypes .= "i";

    if (count($actionTypes) > 0) {
        $placeholders = implode(", ", array_fill(0, count($actionTypes), "?"));
        $sql .= " AND a.action_type IN ($placeholders)";
        foreach ($actionTypes as $act) {
            $params[] = $act;
            $bindTypes .= "s";
        }
    }

    $sql .= " ORDER BY a.created_at DESC, a.id DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $bindTypes .= "ii";

    $stmt = $db->prepare($sql);
    $stmt->bind_param($bindTypes, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = array();
    while ($r = $res->fetch_assoc()) {
        $r['id'] = (int) $r['id'];
        $r['user_id'] = (int) $r['user_id'];
        $r['media_id'] = (int) $r['media_id'];
        $r['media_year'] = (int) $r['media_year'];
        $r['rating'] = $r['rating'] !== null ? (int) $r['rating'] : null;
        $r['resolved_avatar_url'] = $koneksi->resolveAvatarUrl($r['avatar_url'], $r['user_name']);
        $r['resolved_poster_url'] = $koneksi->resolveAssetUrl($r['media_poster_url'], 'assets/poster');
        $rows[] = $r;
    }
    return $rows;
}

function getUserSummary(mysqli $db, int $userId, string $period = 'all_time', string $typeFilter = ''): array
{
    $allowedPeriods = array('this_week', 'this_month', 'this_year', 'all_time');
    if (!in_array($period, $allowedPeriods, true)) {
        $period = 'all_time';
    }

    $conditions = array("s.id_user = ?", "s.status = 'finished'");
    $params = array($userId);
    $bindTypes = "i";

    if ($period === 'this_week') {
        $conditions[] = "YEARWEEK(COALESCE(s.completed_at, s.created_at), 1) = YEARWEEK(CURDATE(), 1)";
    } elseif ($period === 'this_month') {
        $conditions[] = "YEAR(COALESCE(s.completed_at, s.created_at)) = YEAR(CURDATE()) AND MONTH(COALESCE(s.completed_at, s.created_at)) = MONTH(CURDATE())";
    } elseif ($period === 'this_year') {
        $conditions[] = "YEAR(COALESCE(s.completed_at, s.created_at)) = YEAR(CURDATE())";
    }

    if ($typeFilter !== '' && in_array($typeFilter, array('movie', 'book', 'music', 'game'), true)) {
        $conditions[] = "m.type = ?";
        $params[] = $typeFilter;
        $bindTypes .= "s";
    }

    $whereSql = implode(" AND ", $conditions);

    $tStmt = $db->prepare("SELECT COUNT(*) AS total_finished FROM shelf s JOIN media_items m ON s.id_media = m.id WHERE $whereSql");
    $tStmt->bind_param($bindTypes, ...$params);
    $tStmt->execute();
    $totalFinished = (int) $tStmt->get_result()->fetch_assoc()['total_finished'];

    $gStmt = $db->prepare(
        "SELECT g.id, g.name, COUNT(DISTINCT s.id_media) AS total_finished
         FROM shelf s
         JOIN media_items m ON s.id_media = m.id
         JOIN genres_media gm ON m.id = gm.media_items_id
         JOIN genres g ON gm.genre_id = g.id
         WHERE $whereSql
         GROUP BY g.id, g.name
         ORDER BY total_finished DESC, g.name ASC
         LIMIT 10"
    );
    $gStmt->bind_param($bindTypes, ...$params);
    $gStmt->execute();
    $gRes = $gStmt->get_result();

    $genres = array();
    while ($g = $gRes->fetch_assoc()) {
        $genres[] = array(
            'id' => (int) $g['id'],
            'name' => $g['name'],
            'total_finished' => (int) $g['total_finished'],
        );
    }

    return array(
        'period' => $period,
        'total_finished' => $totalFinished,
        'genres' => $genres,
    );
}

function updateUserProfileData(mysqli $db, int $userId, array $data, ?array $avatarFile = null): array
{
    $stmt = $db->prepare("SELECT username, name, email, avatar_url, bio, show_wishlist, show_in_progress, show_completed FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    if (!$existing) {
        return array('ok' => false, 'error' => 'Pengguna tidak ditemukan.');
    }

    $username = trim((string) ($data['username'] ?? $existing['username']));
    $name = trim((string) ($data['name'] ?? $existing['name']));
    $email = trim((string) ($data['email'] ?? $existing['email']));
    $bio = isset($data['bio']) ? (trim((string) $data['bio']) !== '' ? trim((string) $data['bio']) : null) : $existing['bio'];

    if ($username === '' || $name === '' || $email === '') {
        return array('ok' => false, 'error' => 'Username, nama, dan email wajib diisi.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return array('ok' => false, 'error' => 'Format email tidak valid.');
    }

    $dup = $db->prepare("SELECT username, email FROM users WHERE (username = ? OR email = ?) AND id != ? LIMIT 1");
    $dup->bind_param("ssi", $username, $email, $userId);
    $dup->execute();
    if ($dRow = $dup->get_result()->fetch_assoc()) {
        $msg = (strtolower($dRow['username']) === strtolower($username))
            ? 'Username sudah digunakan akun lain.'
            : 'Email sudah digunakan akun lain.';
        return array('ok' => false, 'error' => $msg);
    }

    $finalAvatar = $existing['avatar_url'];
    $localPath = __DIR__ . '/../assets/profile/' . $userId . '.jpg';

    if ($avatarFile !== null && isset($avatarFile['error']) && $avatarFile['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload = saveUploadedImage($avatarFile, 'profile', (string) $userId);
        if (!$upload['ok']) {
            return array('ok' => false, 'error' => $upload['error']);
        }
        $finalAvatar = $upload['path'];
    } elseif (!empty($data['reset_avatar'])) {
        if (is_file($localPath)) {
            @unlink($localPath);
        }
        $finalAvatar = null;
    } elseif (isset($data['avatar_url']) && trim((string) $data['avatar_url']) !== '') {
        $url = trim((string) $data['avatar_url']);
        if (!preg_match('#^https?://#i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return array('ok' => false, 'error' => 'URL avatar harus berupa alamat http:// atau https:// yang valid.');
        }
        if (is_file($localPath)) {
            @unlink($localPath);
        }
        $finalAvatar = $url;
    }

    $showWishlist = isset($data['has_visibility_fields']) ? (!empty($data['show_wishlist']) ? 1 : 0) : (int) $existing['show_wishlist'];
    $showInProgress = isset($data['has_visibility_fields']) ? (!empty($data['show_in_progress']) ? 1 : 0) : (int) $existing['show_in_progress'];
    $showCompleted = isset($data['has_visibility_fields']) ? (!empty($data['show_completed']) ? 1 : 0) : (int) $existing['show_completed'];

    $upd = $db->prepare(
        "UPDATE users SET username = ?, name = ?, email = ?, avatar_url = ?, bio = ?,
         show_wishlist = ?, show_in_progress = ?, show_completed = ? WHERE id = ?"
    );
    $upd->bind_param("sssssiiii", $username, $name, $email, $finalAvatar, $bio, $showWishlist, $showInProgress, $showCompleted, $userId);
    $upd->execute();

    return array('ok' => true, 'message' => 'Profil berhasil diperbarui.');
}

function changeOwnPassword(mysqli $db, int $userId, string $oldPassword, string $newPassword, string $confirmPassword): array
{
    if ($oldPassword === '' || $newPassword === '') {
        return array('ok' => false, 'error' => 'Kata sandi lama dan baru wajib diisi.');
    }
    if ($newPassword !== $confirmPassword) {
        return array('ok' => false, 'error' => 'Konfirmasi kata sandi baru tidak cocok.');
    }
    if (strlen($newPassword) < 6) {
        return array('ok' => false, 'error' => 'Kata sandi baru minimal 6 karakter.');
    }
    if ($newPassword === $oldPassword) {
        return array('ok' => false, 'error' => 'Kata sandi baru harus berbeda dari kata sandi lama.');
    }

    $stmt = $db->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) {
        return array('ok' => false, 'error' => 'Akun tidak ditemukan.');
    }

    $isValid = password_verify($oldPassword, $row['password']) || $oldPassword === $row['password'];
    if (!$isValid) {
        return array('ok' => false, 'error' => 'Kata sandi lama salah.');
    }

    $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
    $upd = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
    $upd->bind_param("si", $hashed, $userId);
    $upd->execute();

    return array('ok' => true, 'message' => 'Kata sandi akun Anda berhasil diubah.');
}

function deleteUserAccount(mysqli $db, int $targetUserId, ?string $requirePassword = null): array
{
    $stmt = $db->prepare("SELECT id, password FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $targetUserId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if (!$user) {
        return array('ok' => false, 'error' => 'Akun tidak ditemukan.');
    }

    if ($requirePassword !== null) {
        $valid = ($requirePassword !== '') && (password_verify($requirePassword, $user['password']) || $requirePassword === $user['password']);
        if (!$valid) {
            return array('ok' => false, 'error' => 'Kata sandi konfirmasi tidak sesuai.');
        }
    }

    $mStmt = $db->prepare("SELECT DISTINCT id_media FROM reviews WHERE id_user = ?");
    $mStmt->bind_param("i", $targetUserId);
    $mStmt->execute();
    $mRes = $mStmt->get_result();
    $affectedMedia = array();
    while ($m = $mRes->fetch_assoc()) {
        $affectedMedia[] = (int) $m['id_media'];
    }

    $db->begin_transaction();
    try {
        $del = $db->prepare("DELETE FROM users WHERE id = ?");
        $del->bind_param("i", $targetUserId);
        $del->execute();

        foreach ($affectedMedia as $mid) {
            syncMediaRating($db, $mid);
        }

        $db->commit();
        $localAvatar = __DIR__ . '/../assets/profile/' . $targetUserId . '.jpg';
        if (is_file($localAvatar)) {
            @unlink($localAvatar);
        }
        return array('ok' => true, 'message' => 'Akun beserta seluruh data terkait berhasil dihapus.');
    } catch (Throwable $e) {
        $db->rollback();
        return array('ok' => false, 'error' => 'Gagal menghapus akun: ' . $e->getMessage());
    }
}
