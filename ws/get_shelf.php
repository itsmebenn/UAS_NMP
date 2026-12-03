<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$userId = null;
if (isset($_REQUEST['user_id']) && trim((string) $_REQUEST['user_id']) !== "") {
    $userId = (int) $_REQUEST['user_id'];
} elseif (isset($_REQUEST['id_user']) && trim((string) $_REQUEST['id_user']) !== "") {
    $userId = (int) $_REQUEST['id_user'];
}

if ($userId === null || $userId <= 0) {
    $info = array(
        "status" => "ERROR",
        "message" => "user_id (or id_user) is required"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

try {
    $viewerId = (isset($_REQUEST['viewer_id']) && trim((string) $_REQUEST['viewer_id']) !== "") ? (int) $_REQUEST['viewer_id'] : null;
    $visibilityFilter = (isset($_REQUEST['visibility']) && trim((string) $_REQUEST['visibility']) !== "") ? strtolower(trim((string) $_REQUEST['visibility'])) : null;

    // Filter status opsional (mendukung single/multi dan alias 'completed' -> 'finished')
    $allStatuses = array("wishlist", "in_progress", "finished");
    $requestedStatuses = array();
    if (isset($_REQUEST['status'])) {
        $rawStatus = $_REQUEST['status'];
        $statusItems = is_array($rawStatus) ? $rawStatus : explode(",", (string) $rawStatus);
        foreach ($statusItems as $st) {
            $cleaned = strtolower(trim((string) $st));
            if ($cleaned === "completed") {
                $cleaned = "finished";
            }
            if (in_array($cleaned, $allStatuses, true)) {
                $requestedStatuses[] = $cleaned;
            }
        }
        $requestedStatuses = array_values(array_unique($requestedStatuses));
    }
    $targetStatuses = count($requestedStatuses) > 0 ? $requestedStatuses : $allStatuses;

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

    // Parameter filter & sort khusus untuk items (berlaku saat show_extended=true)
    $rawType = null;
    if (isset($_REQUEST['type'])) {
        $rawType = $_REQUEST['type'];
    } elseif (isset($_REQUEST['category'])) {
        $rawType = $_REQUEST['category'];
    }
    $typeList = array();
    if ($rawType !== null) {
        $typeItems = is_array($rawType) ? $rawType : explode(",", (string) $rawType);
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
        $genreItems = is_array($rawGenre) ? $rawGenre : explode(",", (string) $rawGenre);
        foreach ($genreItems as $item) {
            $gid = (int) trim((string) $item);
            if ($gid > 0) {
                $genreIds[] = $gid;
            }
        }
        $genreIds = array_values(array_unique($genreIds));
    }

    $itemSearch = null;
    if (isset($_REQUEST['item_search']) && trim((string) $_REQUEST['item_search']) !== "") {
        $itemSearch = trim((string) $_REQUEST['item_search']);
    } elseif (isset($_REQUEST['search']) && trim((string) $_REQUEST['search']) !== "") {
        $itemSearch = trim((string) $_REQUEST['search']);
    }

    $releaseYear = (isset($_REQUEST['release_year']) && trim((string) $_REQUEST['release_year']) !== "") ? (int) $_REQUEST['release_year'] : null;
    $avgRating = (isset($_REQUEST['avg_rating']) && trim((string) $_REQUEST['avg_rating']) !== "" && is_numeric($_REQUEST['avg_rating'])) ? (float) $_REQUEST['avg_rating'] : null;
    $sortBy = isset($_REQUEST['sort_by']) ? strtolower(trim((string) $_REQUEST['sort_by'])) : null;
    $direction = isset($_REQUEST['direction']) ? strtolower(trim((string) $_REQUEST['direction'])) : null;

    $itemLimit = null;
    if (isset($_REQUEST['item_limit']) && trim((string) $_REQUEST['item_limit']) !== "") {
        $itemLimit = (int) $_REQUEST['item_limit'];
    } elseif (isset($_REQUEST['limit']) && trim((string) $_REQUEST['limit']) !== "") {
        $itemLimit = (int) $_REQUEST['limit'];
    }

    // Ambil profil & pengaturan privasi pemilik shelf
    $userStmt = $c->prepare(
        "SELECT id, username, name, avatar_url, show_wishlist, show_in_progress, show_completed
         FROM users
         WHERE id = ?
         LIMIT 1"
    );
    $userStmt->bind_param("i", $userId);
    $userStmt->execute();
    $userRes = $userStmt->get_result();

    if ($userRes->num_rows === 0) {
        $info = array(
            "status" => "ERROR",
            "message" => "User not found"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }

    $owner = $userRes->fetch_assoc();
    $isOwner = ($viewerId !== null && $viewerId === (int) $owner["id"]);

    $visibilityMap = array(
        "wishlist" => ((int) $owner["show_wishlist"] === 1) ? "public" : "private",
        "in_progress" => ((int) $owner["show_in_progress"] === 1) ? "public" : "private",
        "finished" => ((int) $owner["show_completed"] === 1) ? "public" : "private"
    );

    // Filter status yang boleh dilihat sesuai aturan privasi viewer_id & visibility filter
    $visibleStatuses = array();
    foreach ($targetStatuses as $st) {
        $vis = $visibilityMap[$st];
        if (!$isOwner && $vis !== "public") {
            continue;
        }
        if ($visibilityFilter !== null && ($visibilityFilter === "public" || $visibilityFilter === "private") && $vis !== $visibilityFilter) {
            continue;
        }
        $visibleStatuses[] = $st;
    }

    if (count($visibleStatuses) === 0) {
        $info = array(
            "status" => "ERROR",
            "message" => "No data found"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }

    // Siapkan query summary (item_count, updated_at, dan poster_url/banner_url item terakhir)
    $summaryStmt = $c->prepare(
        "SELECT COUNT(*) AS item_count,
                MAX(COALESCE(completed_at, created_at)) AS updated_at
         FROM shelf
         WHERE id_user = ? AND status = ?"
    );

    if (!$showExtended) {
        $coverStmt = $c->prepare(
            "SELECT m.poster_url, m.banner_url
             FROM shelf s
             JOIN media_items m ON s.id_media = m.id
             WHERE s.id_user = ? AND s.status = ?
             ORDER BY s.created_at DESC, s.id_media DESC
             LIMIT 1"
        );
    } elseif ($includeItems) {
        $itemSql = "SELECT m.id, m.title, m.poster_url, m.banner_url
                    FROM shelf s
                    JOIN media_items m ON s.id_media = m.id
                    WHERE s.id_user = ? AND s.status = ?";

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
            "added_at" => "s.created_at",
            "created_at" => "s.created_at",
            "title" => "m.title",
            "name" => "m.title",
            "year" => "m.release_year",
            "release_year" => "m.release_year",
            "avg_rating" => "m.avg_rating"
        );
        $itemOrderCol = isset($itemSortMap[$sortBy]) ? $itemSortMap[$sortBy] : "s.created_at";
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

    $array = array();
    foreach ($visibleStatuses as $st) {
        $summaryStmt->bind_param("is", $userId, $st);
        $summaryStmt->execute();
        $sumRow = $summaryStmt->get_result()->fetch_assoc();
        $itemCount = (int) $sumRow["item_count"];
        $updatedAt = $sumRow["updated_at"];

        if (!$showExtended) {
            $posterUrl = null;
            $bannerUrl = null;
            if ($itemCount > 0) {
                $coverStmt->bind_param("is", $userId, $st);
                $coverStmt->execute();
                $coverRes = $coverStmt->get_result();
                if ($coverRow = $coverRes->fetch_assoc()) {
                    $posterUrl = $koneksi->resolveAssetUrl($coverRow["poster_url"], "assets/poster");
                    $bannerUrl = $koneksi->resolveAssetUrl($coverRow["banner_url"], "assets/banner");
                }
            }

            $array[] = array(
                "status" => $st,
                "item_count" => $itemCount,
                "visibility" => $visibilityMap[$st],
                "poster_url" => $posterUrl,
                "banner_url" => $bannerUrl
            );
        } else {
            $entry = array(
                "status" => $st,
                "user_id" => (int) $owner["id"],
                "visibility" => $visibilityMap[$st],
                "updated_at" => $updatedAt,
                "owner_username" => $owner["username"],
                "owner_name" => $owner["name"],
                "owner_avatar_url" => $koneksi->resolveAvatarUrl($owner["avatar_url"], $owner["name"]),
                "item_count" => $itemCount
            );

            if ($includeItems) {
                $bindParams = array_merge(array($userId, $st), $itemParams);
                $bindTypes = "is" . $itemTypes;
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
                $entry["items"] = $items;
            }

            $array[] = $entry;
        }
    }

    $info = array(
        "status" => "SUCCESS",
        "data" => $array
    );
    echo json_encode($info);
} catch (Exception $e) {
    $info = array(
        "status" => "ERROR",
        "message" => "Query failed: " . $e->getMessage()
    );
    echo json_encode($info);
}

$koneksi->close();
?>
