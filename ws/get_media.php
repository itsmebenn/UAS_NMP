<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

try {
    $id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : null;

    // Parameter khusus mode extended & data personal user
    $userId = null;
    if (isset($_REQUEST['user_id']) && trim((string) $_REQUEST['user_id']) !== "") {
        $userId = (int) $_REQUEST['user_id'];
    } elseif (isset($_REQUEST['id_user']) && trim((string) $_REQUEST['id_user']) !== "") {
        $userId = (int) $_REQUEST['id_user'];
    }

    $showExtended = false;
    if (isset($_REQUEST['show_extended'])) {
        $rawExtended = strtolower(trim((string) $_REQUEST['show_extended']));
        if ($rawExtended === "true" || $rawExtended === "1") {
            $showExtended = true;
        }
    }

    // Mendukung single/multiple category lewat parameter `type` atau `category`
    $rawType = null;
    if (isset($_REQUEST['type'])) {
        $rawType = $_REQUEST['type'];
    } elseif (isset($_REQUEST['category'])) {
        $rawType = $_REQUEST['category'];
    }
    $typeList = array();
    if ($rawType !== null) {
        $typeItems = is_array($rawType) ? $rawType : explode(",", $rawType);
        foreach ($typeItems as $item) {
            $cleaned = strtolower(trim((string) $item));
            if ($cleaned !== "") {
                $typeList[] = $cleaned;
            }
        }
        $typeList = array_values(array_unique($typeList));
    }

    // Mendukung single/multiple genre lewat parameter `genre_id` atau `genre_ids`
    $rawGenre = null;
    if (isset($_REQUEST['genre_id'])) {
        $rawGenre = $_REQUEST['genre_id'];
    } elseif (isset($_REQUEST['genre_ids'])) {
        $rawGenre = $_REQUEST['genre_ids'];
    }
    $genreIds = array();
    if ($rawGenre !== null) {
        $genreItems = is_array($rawGenre) ? $rawGenre : explode(",", $rawGenre);
        foreach ($genreItems as $item) {
            $gid = (int) trim((string) $item);
            if ($gid > 0) {
                $genreIds[] = $gid;
            }
        }
        $genreIds = array_values(array_unique($genreIds));
    }

    $search = isset($_REQUEST['search']) ? trim($_REQUEST['search']) : null;
    $releaseYear = (isset($_REQUEST['release_year']) && trim($_REQUEST['release_year']) !== "") ? (int) $_REQUEST['release_year'] : null;

    $yearMin = null;
    if (isset($_REQUEST['year_min']) && trim((string) $_REQUEST['year_min']) !== "") {
        $yearMin = (int) $_REQUEST['year_min'];
    } elseif (isset($_REQUEST['min_year']) && trim((string) $_REQUEST['min_year']) !== "") {
        $yearMin = (int) $_REQUEST['min_year'];
    }

    $yearMax = null;
    if (isset($_REQUEST['year_max']) && trim((string) $_REQUEST['year_max']) !== "") {
        $yearMax = (int) $_REQUEST['year_max'];
    } elseif (isset($_REQUEST['max_year']) && trim((string) $_REQUEST['max_year']) !== "") {
        $yearMax = (int) $_REQUEST['max_year'];
    }
    $future = null;
    if (isset($_REQUEST['future']) && trim((string) $_REQUEST['future']) !== "") {
        $rawFuture = strtolower(trim((string) $_REQUEST['future']));
        if ($rawFuture === "true" || $rawFuture === "1") {
            $future = true;
        } elseif ($rawFuture === "false" || $rawFuture === "0") {
            $future = false;
        }
    }
    $avgRating = (isset($_REQUEST['avg_rating']) && trim($_REQUEST['avg_rating']) !== "" && is_numeric($_REQUEST['avg_rating'])) ? (float) $_REQUEST['avg_rating'] : null;
    $special = (isset($_REQUEST['special']) && trim((string) $_REQUEST['special']) !== "") ? strtolower(trim((string) $_REQUEST['special'])) : null;
    $sortBy = isset($_REQUEST['sort_by']) ? strtolower(trim($_REQUEST['sort_by'])) : null;
    $direction = isset($_REQUEST['direction']) ? strtolower(trim($_REQUEST['direction'])) : null;
    $limit = (isset($_REQUEST['limit']) && trim($_REQUEST['limit']) !== "") ? (int) $_REQUEST['limit'] : null;

    if ($special !== null && !in_array($special, array("top_rated", "trending"), true)) {
        $info = array(
            "status" => "ERROR",
            "message" => "Invalid special value. Allowed values: top_rated, trending"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }

    if ($showExtended) {
        $sql = "SELECT m.id, m.title, m.type, m.creator, m.release_year, m.metadata,
                       m.description, m.poster_url, m.banner_url, m.rating_sum, m.rating_count, m.avg_rating, m.created_at
                FROM media_items m";
    } else {
        $sql = "SELECT m.id, m.title, m.type, m.creator, m.release_year,
                       m.description, m.poster_url, m.banner_url, m.avg_rating, m.rating_count
                FROM media_items m";
    }

    $conditions = array();
    $params = array();
    $types = "";

    if (count($genreIds) > 0) {
        $placeholders = implode(", ", array_fill(0, count($genreIds), "?"));
        $conditions[] = "EXISTS (SELECT 1 FROM genres_media gm WHERE gm.media_items_id = m.id AND gm.genre_id IN (" . $placeholders . "))";
        foreach ($genreIds as $gid) {
            $params[] = $gid;
            $types .= "i";
        }
    }

    if ($id !== null && $id > 0) {
        $conditions[] = "m.id = ?";
        $params[] = $id;
        $types .= "i";
    }

    if (count($typeList) > 0) {
        $placeholders = implode(", ", array_fill(0, count($typeList), "?"));
        $conditions[] = "m.type IN (" . $placeholders . ")";
        foreach ($typeList as $t) {
            $params[] = $t;
            $types .= "s";
        }
    }

    if ($search !== null && $search !== "") {
        $conditions[] = "(m.title LIKE ? OR m.creator LIKE ?)";
        $likeSearch = "%" . $search . "%";
        $params[] = $likeSearch;
        $params[] = $likeSearch;
        $types .= "ss";
    }

    if ($releaseYear !== null && $releaseYear > 0) {
        $conditions[] = "m.release_year = ?";
        $params[] = $releaseYear;
        $types .= "i";
    }

    if ($yearMin !== null && $yearMin > 0) {
        $conditions[] = "m.release_year >= ?";
        $params[] = $yearMin;
        $types .= "i";
    }

    if ($yearMax !== null && $yearMax > 0) {
        $conditions[] = "m.release_year <= ?";
        $params[] = $yearMax;
        $types .= "i";
    }

    if ($future === true) {
        $conditions[] = "m.release_year > ?";
        $params[] = (int) date('Y');
        $types .= "i";
    } elseif ($future === false) {
        $conditions[] = "m.release_year <= ?";
        $params[] = (int) date('Y');
        $types .= "i";
    }

    if ($avgRating !== null) {
        $conditions[] = "m.avg_rating >= ?";
        $params[] = $avgRating;
        $types .= "d";
    }

    $trendingExpr = "((SELECT COUNT(*) FROM shelf s WHERE s.id_media = m.id AND s.status = 'wishlist') + (SELECT COUNT(*) FROM collection_items ci WHERE ci.media_id = m.id))";

    if ($special === "top_rated") {
        $conditions[] = "(m.rating_count > 0 OR m.avg_rating > 0)";
    } elseif ($special === "trending") {
        $conditions[] = $trendingExpr . " > 0";
    }

    if (count($conditions) > 0) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $sortMap = array(
        "id" => "m.id",
        "title" => "m.title",
        "name" => "m.title",
        "year" => "m.release_year",
        "release_year" => "m.release_year",
        "avg_rating" => "m.avg_rating"
    );

    if ($sortBy !== null && isset($sortMap[$sortBy])) {
        $orderCol = $sortMap[$sortBy];
        if ($direction === "descending" || $direction === "desc") {
            $orderDir = "DESC";
        } elseif ($direction === "ascending" || $direction === "asc") {
            $orderDir = "ASC";
        } else {
            $orderDir = in_array($orderCol, array("m.id", "m.title"), true) ? "ASC" : "DESC";
        }
        $tieBreaker = ($orderCol === "m.id") ? "" : ", m.id DESC";
        $sql .= " ORDER BY " . $orderCol . " " . $orderDir . $tieBreaker;
    } elseif ($special === "top_rated") {
        $orderDir = ($direction === "ascending" || $direction === "asc") ? "ASC" : "DESC";
        $sql .= " ORDER BY m.avg_rating " . $orderDir . ", m.rating_count DESC, m.id DESC";
    } elseif ($special === "trending") {
        $orderDir = ($direction === "ascending" || $direction === "asc") ? "ASC" : "DESC";
        $sql .= " ORDER BY " . $trendingExpr . " " . $orderDir . ", m.avg_rating DESC, m.id DESC";
    } else {
        $orderDir = ($direction === "ascending" || $direction === "asc") ? "ASC" : "DESC";
        $sql .= " ORDER BY m.avg_rating " . $orderDir . ", m.id DESC";
    }

    if ($limit !== null && $limit > 0) {
        $sql .= " LIMIT ?";
        $params[] = $limit;
        $types .= "i";
    }

    $stmt = $c->prepare($sql);
    if (count($params) > 0) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $array = array();
    if ($result->num_rows > 0) {
        $hasUser = ($userId !== null && $userId > 0);
        if ($hasUser) {
            $stmtShelf = $c->prepare(
                "SELECT status
                 FROM shelf
                 WHERE id_user = ? AND id_media = ?
                 LIMIT 1"
            );
            $stmtCollections = $c->prepare(
                "SELECT ci.collection_id
                 FROM collection_items AS ci
                 JOIN collections AS col ON ci.collection_id = col.id
                 WHERE ci.media_id = ? AND col.user_id = ?
                 ORDER BY ci.collection_id ASC"
            );
        }

        if ($showExtended) {
            $sqlGenre = "SELECT g.id, g.name
                         FROM genres_media AS gm
                         JOIN genres AS g ON gm.genre_id = g.id
                         WHERE gm.media_items_id = ?
                         ORDER BY g.name ASC";
            $stmtGenre = $c->prepare($sqlGenre);

            if ($hasUser) {
                $stmtReview = $c->prepare(
                    "SELECT rating, comment
                     FROM reviews
                     WHERE id_user = ? AND id_media = ?
                     LIMIT 1"
                );
                $stmtNotes = $c->prepare(
                    "SELECT id, notes, created_at, updated_at
                     FROM personal_notes
                     WHERE user_id = ? AND media_id = ?
                     ORDER BY updated_at DESC, id DESC"
                );
            }

            while ($row = $result->fetch_assoc()) {
                $mediaId = (int) $row["id"];
                $row["id"] = $mediaId;
                $row["release_year"] = (int) $row["release_year"];
                $row["rating_sum"] = (int) $row["rating_sum"];
                $row["rating_count"] = (int) $row["rating_count"];
                $row["avg_rating"] = (float) $row["avg_rating"];
                $row["poster_url"] = $koneksi->resolveAssetUrl($row["poster_url"], "assets/poster");
                $row["banner_url"] = $koneksi->resolveAssetUrl($row["banner_url"], "assets/banner");

                if ($row["metadata"] !== null) {
                    $decodedMeta = json_decode($row["metadata"], true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $row["metadata"] = $decodedMeta;
                    }
                }

                // Genres
                $stmtGenre->bind_param("i", $mediaId);
                $stmtGenre->execute();
                $resultGenre = $stmtGenre->get_result();
                $genres = array();
                while ($g = $resultGenre->fetch_assoc()) {
                    $g["id"] = (int) $g["id"];
                    $genres[] = $g;
                }
                $row["genres"] = $genres;

                if ($hasUser) {
                    // my_rating & my_review
                    $stmtReview->bind_param("ii", $userId, $mediaId);
                    $stmtReview->execute();
                    $resReview = $stmtReview->get_result();
                    if ($rev = $resReview->fetch_assoc()) {
                        $row["my_rating"] = (int) $rev["rating"];
                        $row["my_review"] = $rev["comment"];
                    } else {
                        $row["my_rating"] = null;
                        $row["my_review"] = null;
                    }

                    // shelf_status
                    $stmtShelf->bind_param("ii", $userId, $mediaId);
                    $stmtShelf->execute();
                    $resShelf = $stmtShelf->get_result();
                    if ($sh = $resShelf->fetch_assoc()) {
                        $row["shelf_status"] = $sh["status"];
                    } else {
                        $row["shelf_status"] = null;
                    }

                    // collection_ids milik user_id (null jika tidak ada)
                    $stmtCollections->bind_param("ii", $mediaId, $userId);
                    $stmtCollections->execute();
                    $resCol = $stmtCollections->get_result();
                    $colIds = array();
                    while ($colRow = $resCol->fetch_assoc()) {
                        $colIds[] = (int) $colRow["collection_id"];
                    }
                    $row["collection_ids"] = count($colIds) > 0 ? $colIds : null;

                    // personal_notes milik user_id (null jika tidak ada)
                    $stmtNotes->bind_param("ii", $userId, $mediaId);
                    $stmtNotes->execute();
                    $resNotes = $stmtNotes->get_result();
                    $notesList = array();
                    while ($noteRow = $resNotes->fetch_assoc()) {
                        $noteRow["id"] = (int) $noteRow["id"];
                        $notesList[] = $noteRow;
                    }
                    $row["personal_notes"] = count($notesList) > 0 ? $notesList : null;
                } else {
                    $row["my_rating"] = null;
                    $row["my_review"] = null;
                    $row["shelf_status"] = null;
                    $row["collection_ids"] = null;
                    $row["personal_notes"] = null;
                }

                $array[] = $row;
            }
        } else {
            while ($row = $result->fetch_assoc()) {
                $mediaId = (int) $row["id"];
                $row["id"] = $mediaId;
                $row["release_year"] = (int) $row["release_year"];
                $row["avg_rating"] = (float) $row["avg_rating"];
                $row["rating_count"] = (int) $row["rating_count"];
                $row["poster_url"] = $koneksi->resolveAssetUrl($row["poster_url"], "assets/poster");
                $row["banner_url"] = $koneksi->resolveAssetUrl($row["banner_url"], "assets/banner");

                if ($hasUser) {
                    // shelf_status
                    $stmtShelf->bind_param("ii", $userId, $mediaId);
                    $stmtShelf->execute();
                    $resShelf = $stmtShelf->get_result();
                    if ($sh = $resShelf->fetch_assoc()) {
                        $row["shelf_status"] = $sh["status"];
                    } else {
                        $row["shelf_status"] = null;
                    }

                    // collection_ids milik user_id (null jika tidak ada)
                    $stmtCollections->bind_param("ii", $mediaId, $userId);
                    $stmtCollections->execute();
                    $resCol = $stmtCollections->get_result();
                    $colIds = array();
                    while ($colRow = $resCol->fetch_assoc()) {
                        $colIds[] = (int) $colRow["collection_id"];
                    }
                    $row["collection_ids"] = count($colIds) > 0 ? $colIds : null;
                } else {
                    $row["shelf_status"] = null;
                    $row["collection_ids"] = null;
                }

                $array[] = $row;
            }
        }

        $info = array(
            "status" => "SUCCESS",
            "data" => $array
        );
        echo json_encode($info);
    } else {
        $info = array(
            "status" => "ERROR",
            "message" => "No data found"
        );
        echo json_encode($info);
    }
} catch (Exception $e) {
    $info = array(
        "status" => "ERROR",
        "message" => "Query failed: " . $e->getMessage()
    );
    echo json_encode($info);
}

$koneksi->close();
?>
