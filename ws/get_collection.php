<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

try {
    $id = null;
    if (isset($_REQUEST['id']) && trim((string) $_REQUEST['id']) !== "") {
        $id = (int) $_REQUEST['id'];
    } elseif (isset($_REQUEST['collection_id']) && trim((string) $_REQUEST['collection_id']) !== "") {
        $id = (int) $_REQUEST['collection_id'];
    }

    $userId = null;
    if (isset($_REQUEST['user_id']) && trim((string) $_REQUEST['user_id']) !== "") {
        $userId = (int) $_REQUEST['user_id'];
    } elseif (isset($_REQUEST['id_user']) && trim((string) $_REQUEST['id_user']) !== "") {
        $userId = (int) $_REQUEST['id_user'];
    }

    $viewerId = (isset($_REQUEST['viewer_id']) && trim((string) $_REQUEST['viewer_id']) !== "") ? (int) $_REQUEST['viewer_id'] : null;

    $visibility = (isset($_REQUEST['visibility']) && trim((string) $_REQUEST['visibility']) !== "") ? strtolower(trim((string) $_REQUEST['visibility'])) : null;
    $search = (isset($_REQUEST['search']) && trim((string) $_REQUEST['search']) !== "") ? trim((string) $_REQUEST['search']) : null;
    $listSortBy = isset($_REQUEST['list_sort_by']) ? strtolower(trim((string) $_REQUEST['list_sort_by'])) : null;
    $listDirection = isset($_REQUEST['list_direction']) ? strtolower(trim((string) $_REQUEST['list_direction'])) : null;
    $limit = (isset($_REQUEST['limit']) && trim((string) $_REQUEST['limit']) !== "") ? (int) $_REQUEST['limit'] : null;

    // Parameter filter & sort khusus untuk items di dalam collection (berlaku saat show_extended=true)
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

    $itemSearch = (isset($_REQUEST['item_search']) && trim((string) $_REQUEST['item_search']) !== "") ? trim((string) $_REQUEST['item_search']) : null;
    $releaseYear = (isset($_REQUEST['release_year']) && trim((string) $_REQUEST['release_year']) !== "") ? (int) $_REQUEST['release_year'] : null;
    $avgRating = (isset($_REQUEST['avg_rating']) && trim((string) $_REQUEST['avg_rating']) !== "" && is_numeric($_REQUEST['avg_rating'])) ? (float) $_REQUEST['avg_rating'] : null;
    $sortBy = isset($_REQUEST['sort_by']) ? strtolower(trim((string) $_REQUEST['sort_by'])) : null;
    $direction = isset($_REQUEST['direction']) ? strtolower(trim((string) $_REQUEST['direction'])) : null;
    $itemLimit = (isset($_REQUEST['item_limit']) && trim((string) $_REQUEST['item_limit']) !== "") ? (int) $_REQUEST['item_limit'] : null;

    $showExtended = false;
    if (isset($_REQUEST['show_extended'])) {
        $rawExtended = strtolower(trim((string) $_REQUEST['show_extended']));
        if ($rawExtended === "true" || $rawExtended === "1") {
            $showExtended = true;
        }
    }

    $includeItems = true;
    if (isset($_REQUEST['include_items'])) {
        $rawInclude = strtolower(trim((string) $_REQUEST['include_items']));
        if ($rawInclude === "false" || $rawInclude === "0") {
            $includeItems = false;
        }
    }

    if ($showExtended) {
        $sql = "SELECT col.id, col.name, col.description, col.user_id, col.visibility, col.created_at, col.updated_at,
                       u.username AS owner_username, u.name AS owner_name, u.avatar_url AS owner_avatar_url,
                       (SELECT COUNT(*) FROM collection_items ci WHERE ci.collection_id = col.id) AS item_count
                FROM collections col
                JOIN users u ON col.user_id = u.id";
    } else {
        $sql = "SELECT col.id, col.name,
                       (SELECT COUNT(*) FROM collection_items ci WHERE ci.collection_id = col.id) AS item_count,
                       col.visibility,
                       (SELECT m.poster_url
                        FROM collection_items ci
                        JOIN media_items m ON ci.media_id = m.id
                        WHERE ci.collection_id = col.id
                        ORDER BY ci.added_at DESC, ci.media_id DESC
                        LIMIT 1) AS poster_url,
                       (SELECT m.banner_url
                        FROM collection_items ci
                        JOIN media_items m ON ci.media_id = m.id
                        WHERE ci.collection_id = col.id
                        ORDER BY ci.added_at DESC, ci.media_id DESC
                        LIMIT 1) AS banner_url
                FROM collections col";
    }

    $conditions = array();
    $params = array();
    $types = "";

    // Aturan privasi: koleksi private hanya boleh dilihat oleh pemiliknya (col.user_id = viewer_id);
    // jika viewer_id != pemilik atau tidak dikirim, hanya tampilkan visibility = 'public'
    if ($viewerId !== null && $viewerId > 0) {
        $conditions[] = "(col.visibility = 'public' OR col.user_id = ?)";
        $params[] = $viewerId;
        $types .= "i";
    } else {
        $conditions[] = "col.visibility = 'public'";
    }

    if ($id !== null && $id > 0) {
        $conditions[] = "col.id = ?";
        $params[] = $id;
        $types .= "i";
    }

    if ($userId !== null && $userId > 0) {
        $conditions[] = "col.user_id = ?";
        $params[] = $userId;
        $types .= "i";
    }

    if ($visibility !== null && ($visibility === "public" || $visibility === "private")) {
        $conditions[] = "col.visibility = ?";
        $params[] = $visibility;
        $types .= "s";
    }

    if ($search !== null) {
        $conditions[] = "(col.name LIKE ? OR col.description LIKE ?)";
        $likeSearch = "%" . $search . "%";
        $params[] = $likeSearch;
        $params[] = $likeSearch;
        $types .= "ss";
    }

    if (count($conditions) > 0) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    // Jika show_extended=false dan list_sort_by tidak dikirim, izinkan sort_by/direction untuk mengurutkan daftar koleksi
    $effectiveListSortBy = ($listSortBy !== null && $listSortBy !== "") ? $listSortBy : (!$showExtended ? $sortBy : null);
    $effectiveListDir = ($listDirection !== null && $listDirection !== "") ? $listDirection : (!$showExtended ? $direction : null);

    $listSortMap = array(
        "id" => "col.id",
        "name" => "col.name",
        "updated_at" => "col.updated_at",
        "created_at" => "col.created_at",
        "item_count" => "item_count"
    );
    $listOrderCol = isset($listSortMap[$effectiveListSortBy]) ? $listSortMap[$effectiveListSortBy] : "col.updated_at";
    if ($effectiveListDir === "descending" || $effectiveListDir === "desc") {
        $listOrderDir = "DESC";
    } elseif ($effectiveListDir === "ascending" || $effectiveListDir === "asc") {
        $listOrderDir = "ASC";
    } else {
        $listOrderDir = in_array($listOrderCol, array("col.id", "col.name"), true) ? "ASC" : "DESC";
    }
    $listTieBreaker = ($listOrderCol === "col.id") ? "" : ", col.id DESC";

    $sql .= " ORDER BY " . $listOrderCol . " " . $listOrderDir . $listTieBreaker;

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
        if ($showExtended && $includeItems) {
            $itemSql = "SELECT m.id, m.title, m.poster_url, m.banner_url
                        FROM collection_items ci
                        JOIN media_items m ON ci.media_id = m.id
                        WHERE ci.collection_id = ?";

            $itemConditions = array();
            $itemParams = array();
            $itemTypes = "";

            if (count($typeList) > 0) {
                $placeholders = implode(", ", array_fill(0, count($typeList), "?"));
                $itemConditions[] = "m.type IN (" . $placeholders . ")";
                foreach ($typeList as $t) {
                    $itemParams[] = $t;
                    $itemTypes .= "s";
                }
            }

            if (count($genreIds) > 0) {
                $placeholders = implode(", ", array_fill(0, count($genreIds), "?"));
                $itemConditions[] = "EXISTS (SELECT 1 FROM genres_media gm WHERE gm.media_items_id = m.id AND gm.genre_id IN (" . $placeholders . "))";
                foreach ($genreIds as $gid) {
                    $itemParams[] = $gid;
                    $itemTypes .= "i";
                }
            }

            if ($itemSearch !== null) {
                $itemConditions[] = "(m.title LIKE ? OR m.creator LIKE ?)";
                $likeItemSearch = "%" . $itemSearch . "%";
                $itemParams[] = $likeItemSearch;
                $itemParams[] = $likeItemSearch;
                $itemTypes .= "ss";
            }

            if ($releaseYear !== null && $releaseYear > 0) {
                $itemConditions[] = "m.release_year = ?";
                $itemParams[] = $releaseYear;
                $itemTypes .= "i";
            }

            if ($avgRating !== null) {
                $itemConditions[] = "m.avg_rating >= ?";
                $itemParams[] = $avgRating;
                $itemTypes .= "d";
            }

            if (count($itemConditions) > 0) {
                $itemSql .= " AND " . implode(" AND ", $itemConditions);
            }

            $itemSortMap = array(
                "id" => "m.id",
                "added_at" => "ci.added_at",
                "title" => "m.title",
                "name" => "m.title",
                "year" => "m.release_year",
                "release_year" => "m.release_year",
                "avg_rating" => "m.avg_rating"
            );
            $itemOrderCol = isset($itemSortMap[$sortBy]) ? $itemSortMap[$sortBy] : "ci.added_at";
            if ($direction === "descending" || $direction === "desc") {
                $itemOrderDir = "DESC";
            } elseif ($direction === "ascending" || $direction === "asc") {
                $itemOrderDir = "ASC";
            } else {
                $itemOrderDir = in_array($itemOrderCol, array("m.id", "m.title"), true) ? "ASC" : "DESC";
            }
            $itemTieBreaker = ($itemOrderCol === "m.id") ? "" : ", m.id DESC";

            $itemSql .= " ORDER BY " . $itemOrderCol . " " . $itemOrderDir . $itemTieBreaker;

            if ($itemLimit !== null && $itemLimit > 0) {
                $itemSql .= " LIMIT ?";
                $itemParams[] = $itemLimit;
                $itemTypes .= "i";
            }

            $stmtItems = $c->prepare($itemSql);
        }

        while ($row = $result->fetch_assoc()) {
            $colId = (int) $row["id"];
            $row["id"] = $colId;
            $row["item_count"] = (int) $row["item_count"];

            if ($showExtended) {
                $row["user_id"] = (int) $row["user_id"];
                $row["owner_avatar_url"] = $koneksi->resolveAvatarUrl($row["owner_avatar_url"], $row["owner_name"]);

                if ($includeItems) {
                    $bindParams = array_merge(array($colId), $itemParams);
                    $bindTypes = "i" . $itemTypes;
                    $stmtItems->bind_param($bindTypes, ...$bindParams);
                    $stmtItems->execute();
                    $resItems = $stmtItems->get_result();
                    $items = array();
                    while ($item = $resItems->fetch_assoc()) {
                        $item["id"] = (int) $item["id"];
                        $item["poster_url"] = $koneksi->resolveAssetUrl($item["poster_url"], "assets/poster");
                        $item["banner_url"] = $koneksi->resolveAssetUrl($item["banner_url"], "assets/banner");
                        $items[] = $item;
                    }
                    $row["items"] = $items;
                }
            } else {
                $row["poster_url"] = $koneksi->resolveAssetUrl($row["poster_url"], "assets/poster");
                $row["banner_url"] = $koneksi->resolveAssetUrl($row["banner_url"], "assets/banner");
            }

            $array[] = $row;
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
