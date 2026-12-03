<?php

function getGenres(mysqli $db, array $types = array(), string $sortBy = 'name', string $direction = 'asc'): array
{
    $sql = "SELECT g.id, g.name FROM genres g";
    $params = array();
    $bindTypes = "";

    if (count($types) > 0) {
        $placeholders = implode(", ", array_fill(0, count($types), "?"));
        $sql .= " WHERE EXISTS (
                    SELECT 1 FROM genres_media gm
                    JOIN media_items m ON gm.media_items_id = m.id
                    WHERE gm.genre_id = g.id AND m.type IN ($placeholders)
                  )";
        foreach ($types as $t) {
            $params[] = $t;
            $bindTypes .= "s";
        }
    }

    $col = ($sortBy === 'id') ? 'g.id' : 'g.name';
    $dir = (strtolower($direction) === 'desc') ? 'DESC' : 'ASC';
    $sql .= " ORDER BY $col $dir" . ($col === 'g.id' ? '' : ', g.id ASC');

    $stmt = $db->prepare($sql);
    if (count($params) > 0) {
        $stmt->bind_param($bindTypes, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = array();
    while ($r = $res->fetch_assoc()) {
        $r['id'] = (int) $r['id'];
        $rows[] = $r;
    }
    return $rows;
}

function getYearRange(mysqli $db, array $types = array(), ?bool $future = null): array
{
    $conditions = array("release_year IS NOT NULL");
    $params = array();
    $bindTypes = "";

    if (count($types) > 0) {
        $placeholders = implode(", ", array_fill(0, count($types), "?"));
        $conditions[] = "type IN ($placeholders)";
        foreach ($types as $t) {
            $params[] = $t;
            $bindTypes .= "s";
        }
    }

    if ($future === true) {
        $conditions[] = "release_year > ?";
        $params[] = (int) date('Y');
        $bindTypes .= "i";
    } elseif ($future === false) {
        $conditions[] = "release_year <= ?";
        $params[] = (int) date('Y');
        $bindTypes .= "i";
    }

    $sql = "SELECT MIN(release_year) AS min_year, MAX(release_year) AS max_year
            FROM media_items WHERE " . implode(" AND ", $conditions);
    $stmt = $db->prepare($sql);
    if (count($params) > 0) {
        $stmt->bind_param($bindTypes, ...$params);
    }
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    return array(
        'min_year' => ($row && $row['min_year'] !== null) ? (int) $row['min_year'] : 1970,
        'max_year' => ($row && $row['max_year'] !== null) ? (int) $row['max_year'] : (int) date('Y') + 2,
    );
}

function queryMedia(mysqli $db, Koneksi $koneksi, array $filters = array()): array
{
    $conditions = array();
    $params = array();
    $bindTypes = "";

    $mediaTypes = $filters['types'] ?? array();
    if (count($mediaTypes) > 0) {
        $placeholders = implode(", ", array_fill(0, count($mediaTypes), "?"));
        $conditions[] = "m.type IN ($placeholders)";
        foreach ($mediaTypes as $t) {
            $params[] = $t;
            $bindTypes .= "s";
        }
    }

    $genreIds = $filters['genre_ids'] ?? array();
    if (count($genreIds) > 0) {
        $placeholders = implode(", ", array_fill(0, count($genreIds), "?"));
        $conditions[] = "EXISTS (SELECT 1 FROM genres_media gm WHERE gm.media_items_id = m.id AND gm.genre_id IN ($placeholders))";
        foreach ($genreIds as $gid) {
            $params[] = (int) $gid;
            $bindTypes .= "i";
        }
    }

    $search = trim((string) ($filters['search'] ?? ''));
    if ($search !== '') {
        $conditions[] = "(m.title LIKE ? OR m.creator LIKE ? OR m.description LIKE ?)";
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $bindTypes .= "sss";
    }

    $yearMin = isset($filters['year_min']) && $filters['year_min'] > 0 ? (int) $filters['year_min'] : null;
    $yearMax = isset($filters['year_max']) && $filters['year_max'] > 0 ? (int) $filters['year_max'] : null;
    if ($yearMin !== null) {
        $conditions[] = "m.release_year >= ?";
        $params[] = $yearMin;
        $bindTypes .= "i";
    }
    if ($yearMax !== null) {
        $conditions[] = "m.release_year <= ?";
        $params[] = $yearMax;
        $bindTypes .= "i";
    }

    $future = $filters['future'] ?? null;
    if ($future === true) {
        $conditions[] = "m.release_year > ?";
        $params[] = (int) date('Y');
        $bindTypes .= "i";
    } elseif ($future === false) {
        $conditions[] = "m.release_year <= ?";
        $params[] = (int) date('Y');
        $bindTypes .= "i";
    }

    if (isset($filters['avg_rating']) && $filters['avg_rating'] !== '' && is_numeric($filters['avg_rating'])) {
        $conditions[] = "m.avg_rating >= ?";
        $params[] = (float) $filters['avg_rating'];
        $bindTypes .= "d";
    }

    $trendingExpr = "((SELECT COUNT(*) FROM shelf s WHERE s.id_media = m.id AND s.status = 'wishlist') + (SELECT COUNT(*) FROM collection_items ci WHERE ci.media_id = m.id))";
    $special = strtolower(trim((string) ($filters['special'] ?? '')));
    if ($special === 'top_rated') {
        $conditions[] = "(m.rating_count > 0 OR m.avg_rating > 0)";
    } elseif ($special === 'trending') {
        $conditions[] = "$trendingExpr > 0";
    }

    $whereSql = count($conditions) > 0 ? (" WHERE " . implode(" AND ", $conditions)) : "";

    $countSql = "SELECT COUNT(*) AS total FROM media_items m" . $whereSql;
    $countStmt = $db->prepare($countSql);
    if (count($params) > 0) {
        $countStmt->bind_param($bindTypes, ...$params);
    }
    $countStmt->execute();
    $total = (int) $countStmt->get_result()->fetch_assoc()['total'];

    $sortMap = array(
        'id' => 'm.id',
        'title' => 'm.title',
        'name' => 'm.title',
        'year' => 'm.release_year',
        'release_year' => 'm.release_year',
        'avg_rating' => 'm.avg_rating',
        'created_at' => 'm.created_at',
    );
    $sortBy = strtolower(trim((string) ($filters['sort_by'] ?? '')));
    $direction = strtolower(trim((string) ($filters['direction'] ?? '')));

    if ($sortBy !== '' && isset($sortMap[$sortBy])) {
        $orderCol = $sortMap[$sortBy];
        if ($direction === 'asc' || $direction === 'ascending') {
            $orderDir = 'ASC';
        } elseif ($direction === 'desc' || $direction === 'descending') {
            $orderDir = 'DESC';
        } else {
            $orderDir = in_array($orderCol, array('m.id', 'm.title'), true) ? 'ASC' : 'DESC';
        }
        $orderSql = " ORDER BY $orderCol $orderDir" . ($orderCol === 'm.id' ? '' : ', m.id DESC');
    } elseif ($special === 'top_rated') {
        $orderDir = ($direction === 'asc') ? 'ASC' : 'DESC';
        $orderSql = " ORDER BY m.avg_rating $orderDir, m.rating_count DESC, m.id DESC";
    } elseif ($special === 'trending') {
        $orderDir = ($direction === 'asc') ? 'ASC' : 'DESC';
        $orderSql = " ORDER BY $trendingExpr $orderDir, m.avg_rating DESC, m.id DESC";
    } else {
        $orderSql = " ORDER BY m.avg_rating DESC, m.id DESC";
    }

    $limit = isset($filters['limit']) && (int) $filters['limit'] > 0 ? (int) $filters['limit'] : 24;
    $offset = isset($filters['offset']) && (int) $filters['offset'] >= 0 ? (int) $filters['offset'] : 0;

    $sql = "SELECT m.id, m.title, m.type, m.creator, m.release_year, m.description,
                   m.poster_url, m.banner_url, m.avg_rating, m.rating_count, m.created_at,
                   $trendingExpr AS save_count
            FROM media_items m" . $whereSql . $orderSql . " LIMIT ? OFFSET ?";

    $runParams = array_merge($params, array($limit, $offset));
    $runTypes = $bindTypes . "ii";

    $stmt = $db->prepare($sql);
    $stmt->bind_param($runTypes, ...$runParams);
    $stmt->execute();
    $res = $stmt->get_result();

    $items = array();
    while ($row = $res->fetch_assoc()) {
        $row['id'] = (int) $row['id'];
        $row['release_year'] = (int) $row['release_year'];
        $row['avg_rating'] = (float) $row['avg_rating'];
        $row['rating_count'] = (int) $row['rating_count'];
        $row['save_count'] = (int) $row['save_count'];
        $row['resolved_poster_url'] = $koneksi->resolveAssetUrl($row['poster_url'], 'assets/poster');
        $row['resolved_banner_url'] = $koneksi->resolveAssetUrl($row['banner_url'], 'assets/banner');
        $items[] = $row;
    }

    return array(
        'items' => $items,
        'total' => $total,
    );
}

function getMediaDetail(mysqli $db, Koneksi $koneksi, int $mediaId, ?int $userId = null): ?array
{
    $stmt = $db->prepare(
        "SELECT id, title, type, creator, release_year, metadata, description,
                poster_url, banner_url, rating_sum, rating_count, avg_rating, created_at
         FROM media_items WHERE id = ? LIMIT 1"
    );
    $stmt->bind_param("i", $mediaId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) {
        return null;
    }

    $row['id'] = (int) $row['id'];
    $row['release_year'] = (int) $row['release_year'];
    $row['rating_sum'] = (int) $row['rating_sum'];
    $row['rating_count'] = (int) $row['rating_count'];
    $row['avg_rating'] = (float) $row['avg_rating'];
    $row['resolved_poster_url'] = $koneksi->resolveAssetUrl($row['poster_url'], 'assets/poster');
    $row['resolved_banner_url'] = $koneksi->resolveAssetUrl($row['banner_url'], 'assets/banner');
    $row['metadata_array'] = array();
    if ($row['metadata'] !== null && trim($row['metadata']) !== '') {
        $decoded = json_decode($row['metadata'], true);
        if (is_array($decoded)) {
            $row['metadata_array'] = $decoded;
        }
    }

    $gStmt = $db->prepare(
        "SELECT g.id, g.name FROM genres g
         JOIN genres_media gm ON g.id = gm.genre_id
         WHERE gm.media_items_id = ?
         ORDER BY g.name ASC"
    );
    $gStmt->bind_param("i", $mediaId);
    $gStmt->execute();
    $genres = array();
    $gRes = $gStmt->get_result();
    while ($g = $gRes->fetch_assoc()) {
        $g['id'] = (int) $g['id'];
        $genres[] = $g;
    }
    $row['genres'] = $genres;

    $rStmt = $db->prepare(
        "SELECT r.id, r.id_user, r.rating, r.comment, r.updated_at,
                u.username, u.name AS user_name, u.avatar_url
         FROM reviews r
         JOIN users u ON r.id_user = u.id
         WHERE r.id_media = ?
         ORDER BY r.updated_at DESC, r.id DESC"
    );
    $rStmt->bind_param("i", $mediaId);
    $rStmt->execute();
    $reviews = array();
    $rRes = $rStmt->get_result();
    while ($rev = $rRes->fetch_assoc()) {
        $rev['id'] = (int) $rev['id'];
        $rev['id_user'] = (int) $rev['id_user'];
        $rev['rating'] = (int) $rev['rating'];
        $rev['resolved_avatar_url'] = $koneksi->resolveAvatarUrl($rev['avatar_url'], $rev['user_name']);
        $reviews[] = $rev;
    }
    $row['reviews'] = $reviews;

    $row['my_review'] = null;
    $row['shelf_status'] = null;
    $row['collection_ids'] = array();
    $row['personal_notes'] = array();

    if ($userId !== null && $userId > 0) {
        foreach ($reviews as $rev) {
            if ($rev['id_user'] === $userId) {
                $row['my_review'] = $rev;
                break;
            }
        }

        $sStmt = $db->prepare("SELECT status FROM shelf WHERE id_user = ? AND id_media = ? LIMIT 1");
        $sStmt->bind_param("ii", $userId, $mediaId);
        $sStmt->execute();
        if ($sRow = $sStmt->get_result()->fetch_assoc()) {
            $row['shelf_status'] = $sRow['status'];
        }

        $cStmt = $db->prepare(
            "SELECT ci.collection_id FROM collection_items ci
             JOIN collections col ON ci.collection_id = col.id
             WHERE ci.media_id = ? AND col.user_id = ?
             ORDER BY ci.collection_id ASC"
        );
        $cStmt->bind_param("ii", $mediaId, $userId);
        $cStmt->execute();
        $cRes = $cStmt->get_result();
        while ($cRow = $cRes->fetch_assoc()) {
            $row['collection_ids'][] = (int) $cRow['collection_id'];
        }

        $nStmt = $db->prepare(
            "SELECT id, notes, created_at, updated_at
             FROM personal_notes
             WHERE user_id = ? AND media_id = ?
             ORDER BY updated_at DESC, id DESC"
        );
        $nStmt->bind_param("ii", $userId, $mediaId);
        $nStmt->execute();
        $nRes = $nStmt->get_result();
        while ($nRow = $nRes->fetch_assoc()) {
            $nRow['id'] = (int) $nRow['id'];
            $row['personal_notes'][] = $nRow;
        }
    }

    return $row;
}

function getCuratedLists(mysqli $db, Koneksi $koneksi, ?string $mediaType = null, ?int $limit = null): array
{
    $sql = "SELECT cl.id, cl.title, cl.description, cl.media_type, cl.sort_order, cl.created_at,
                   (SELECT COUNT(*) FROM curated_list_items cli WHERE cli.curated_list_id = cl.id) AS item_count,
                   (SELECT m.poster_url FROM curated_list_items cli JOIN media_items m ON cli.media_id = m.id
                    WHERE cli.curated_list_id = cl.id ORDER BY m.avg_rating DESC, m.id ASC LIMIT 1) AS poster_url,
                   (SELECT m.banner_url FROM curated_list_items cli JOIN media_items m ON cli.media_id = m.id
                    WHERE cli.curated_list_id = cl.id ORDER BY m.avg_rating DESC, m.id ASC LIMIT 1) AS banner_url
            FROM curated_lists cl";

    $params = array();
    $bindTypes = "";
    if ($mediaType !== null && $mediaType !== '' && $mediaType !== 'any') {
        $sql .= " WHERE cl.media_type = ?";
        $params[] = $mediaType;
        $bindTypes .= "s";
    }
    $sql .= " ORDER BY cl.sort_order ASC, cl.id ASC";
    if ($limit !== null && $limit > 0) {
        $sql .= " LIMIT ?";
        $params[] = $limit;
        $bindTypes .= "i";
    }

    $stmt = $db->prepare($sql);
    if (count($params) > 0) {
        $stmt->bind_param($bindTypes, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = array();
    while ($r = $res->fetch_assoc()) {
        $r['id'] = (int) $r['id'];
        $r['sort_order'] = (int) $r['sort_order'];
        $r['item_count'] = (int) $r['item_count'];
        $r['resolved_poster_url'] = $koneksi->resolveAssetUrl($r['poster_url'], 'assets/poster');
        $r['resolved_banner_url'] = $koneksi->resolveAssetUrl($r['banner_url'], 'assets/banner');
        $rows[] = $r;
    }
    return $rows;
}

function getCuratedListDetail(mysqli $db, Koneksi $koneksi, int $listId, string $search = '', string $typeFilter = '', string $sortBy = 'avg_rating'): ?array
{
    $stmt = $db->prepare(
        "SELECT id, title, description, media_type, sort_order, created_at
         FROM curated_lists WHERE id = ? LIMIT 1"
    );
    $stmt->bind_param("i", $listId);
    $stmt->execute();
    $list = $stmt->get_result()->fetch_assoc();
    if (!$list) {
        return null;
    }

    $list['id'] = (int) $list['id'];
    $list['sort_order'] = (int) $list['sort_order'];

    $sql = "SELECT m.id, m.title, m.type, m.creator, m.release_year, m.poster_url, m.banner_url, m.avg_rating, m.rating_count
            FROM curated_list_items cli
            JOIN media_items m ON cli.media_id = m.id
            WHERE cli.curated_list_id = ?";
    $params = array($listId);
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
        'avg_rating' => 'm.avg_rating DESC, m.id ASC',
        'title' => 'm.title ASC, m.id ASC',
        'year' => 'm.release_year DESC, m.id ASC',
        'id' => 'm.id ASC',
    );
    $sql .= " ORDER BY " . ($sortCols[$sortBy] ?? 'm.avg_rating DESC, m.id ASC');

    $iStmt = $db->prepare($sql);
    $iStmt->bind_param($bindTypes, ...$params);
    $iStmt->execute();
    $iRes = $iStmt->get_result();

    $items = array();
    while ($item = $iRes->fetch_assoc()) {
        $item['id'] = (int) $item['id'];
        $item['release_year'] = (int) $item['release_year'];
        $item['avg_rating'] = (float) $item['avg_rating'];
        $item['rating_count'] = (int) $item['rating_count'];
        $item['resolved_poster_url'] = $koneksi->resolveAssetUrl($item['poster_url'], 'assets/poster');
        $item['resolved_banner_url'] = $koneksi->resolveAssetUrl($item['banner_url'], 'assets/banner');
        $items[] = $item;
    }

    $list['items'] = $items;
    $list['item_count'] = count($items);
    return $list;
}

function syncMediaRating(mysqli $db, int $mediaId): void
{
    $stmt = $db->prepare(
        "UPDATE media_items
         SET rating_sum = (SELECT COALESCE(SUM(rating), 0) FROM reviews WHERE id_media = ?),
             rating_count = (SELECT COUNT(*) FROM reviews WHERE id_media = ?),
             avg_rating = COALESCE((SELECT ROUND(AVG(rating), 2) FROM reviews WHERE id_media = ?), 0.00)
         WHERE id = ?"
    );
    $stmt->bind_param("iiii", $mediaId, $mediaId, $mediaId, $mediaId);
    $stmt->execute();
}

function buildMediaMetadataJson(string $type, array $post): ?string
{
    $meta = array();
    $extUrl = trim((string) ($post['meta_external_url'] ?? ''));
    if ($extUrl !== '') {
        $meta['external_url'] = $extUrl;
    }

    if ($type === 'movie') {
        if (isset($post['meta_duration_minutes']) && trim((string) $post['meta_duration_minutes']) !== '') {
            $meta['duration_minutes'] = (int) $post['meta_duration_minutes'];
        }
        if (trim((string) ($post['meta_studio'] ?? '')) !== '') {
            $meta['studio'] = trim((string) $post['meta_studio']);
        }
        if (trim((string) ($post['meta_age_rating'] ?? '')) !== '') {
            $meta['age_rating'] = trim((string) $post['meta_age_rating']);
        }
        if (trim((string) ($post['meta_trailer_url'] ?? '')) !== '') {
            $meta['trailer_url'] = trim((string) $post['meta_trailer_url']);
        }
        if (trim((string) ($post['meta_cast'] ?? '')) !== '') {
            $castList = array_values(array_filter(array_map('trim', explode(',', (string) $post['meta_cast']))));
            if (count($castList) > 0) {
                $meta['cast'] = $castList;
            }
        }
    } elseif ($type === 'book') {
        if (trim((string) ($post['meta_publisher'] ?? '')) !== '') {
            $meta['publisher'] = trim((string) $post['meta_publisher']);
        }
        if (isset($post['meta_page_count']) && trim((string) $post['meta_page_count']) !== '') {
            $meta['page_count'] = (int) $post['meta_page_count'];
        }
        if (trim((string) ($post['meta_isbn'] ?? '')) !== '') {
            $meta['isbn'] = trim((string) $post['meta_isbn']);
        }
    } elseif ($type === 'music') {
        if (isset($post['meta_duration_seconds']) && trim((string) $post['meta_duration_seconds']) !== '') {
            $meta['duration_seconds'] = (int) $post['meta_duration_seconds'];
        }
        if (trim((string) ($post['meta_record_label'] ?? '')) !== '') {
            $meta['record_label'] = trim((string) $post['meta_record_label']);
        }
    } elseif ($type === 'game') {
        if (trim((string) ($post['meta_game_publisher'] ?? '')) !== '') {
            $meta['publisher'] = trim((string) $post['meta_game_publisher']);
        }
        if (trim((string) ($post['meta_platform'] ?? '')) !== '') {
            $platforms = array_values(array_filter(array_map('trim', explode(',', (string) $post['meta_platform']))));
            $meta['platform'] = count($platforms) > 1 ? $platforms : trim((string) $post['meta_platform']);
        }
        if (isset($post['meta_estimated_hours']) && trim((string) $post['meta_estimated_hours']) !== '') {
            $meta['estimated_hours'] = (int) $post['meta_estimated_hours'];
        }
    }

    if (count($meta) === 0) {
        return null;
    }
    return json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
