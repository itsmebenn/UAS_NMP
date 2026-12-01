<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

try {
    // Filter level curated_lists
    $id = null;
    if (isset($_REQUEST['id']) && trim((string) $_REQUEST['id']) !== "") {
        $id = (int) $_REQUEST['id'];
    } elseif (isset($_REQUEST['curated_list_id']) && trim((string) $_REQUEST['curated_list_id']) !== "") {
        $id = (int) $_REQUEST['curated_list_id'];
    }

    // Mendukung single/multiple media_type: all, movie, book, music, game
    $allowedMediaTypes = array("all", "movie", "book", "music", "game");
    $mediaTypeList = array();
    if (isset($_REQUEST['media_type'])) {
        $rawMediaType = $_REQUEST['media_type'];
        $mtItems = is_array($rawMediaType) ? $rawMediaType : explode(",", (string) $rawMediaType);
        foreach ($mtItems as $mt) {
            $cleaned = strtolower(trim((string) $mt));
            if (in_array($cleaned, $allowedMediaTypes, true)) {
                $mediaTypeList[] = $cleaned;
            }
        }
        $mediaTypeList = array_values(array_unique($mediaTypeList));
    }

    $search = (isset($_REQUEST['search']) && trim((string) $_REQUEST['search']) !== "") ? trim((string) $_REQUEST['search']) : null;
    $listSortBy = isset($_REQUEST['list_sort_by']) ? strtolower(trim((string) $_REQUEST['list_sort_by'])) : null;
    $listDirection = isset($_REQUEST['list_direction']) ? strtolower(trim((string) $_REQUEST['list_direction'])) : null;
    $limit = (isset($_REQUEST['limit']) && trim((string) $_REQUEST['limit']) !== "") ? (int) $_REQUEST['limit'] : null;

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

    // Parameter filter & sort khusus untuk items di dalam curated_list (berlaku saat show_extended=true)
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

    $itemSearch = (isset($_REQUEST['item_search']) && trim((string) $_REQUEST['item_search']) !== "") ? trim((string) $_REQUEST['item_search']) : null;
    $releaseYear = (isset($_REQUEST['release_year']) && trim((string) $_REQUEST['release_year']) !== "") ? (int) $_REQUEST['release_year'] : null;
    $avgRating = (isset($_REQUEST['avg_rating']) && trim((string) $_REQUEST['avg_rating']) !== "" && is_numeric($_REQUEST['avg_rating'])) ? (float) $_REQUEST['avg_rating'] : null;
    $sortBy = isset($_REQUEST['sort_by']) ? strtolower(trim((string) $_REQUEST['sort_by'])) : null;
    $direction = isset($_REQUEST['direction']) ? strtolower(trim((string) $_REQUEST['direction'])) : null;
    $itemLimit = (isset($_REQUEST['item_limit']) && trim((string) $_REQUEST['item_limit']) !== "") ? (int) $_REQUEST['item_limit'] : null;

    if ($showExtended) {
        $sql = "SELECT cl.id, cl.title, cl.description, cl.media_type, cl.sort_order, cl.created_at,
                       (SELECT COUNT(*) FROM curated_list_items cli WHERE cli.curated_list_id = cl.id) AS item_count
                FROM curated_lists cl";
    } else {
        $sql = "SELECT cl.id, cl.title, cl.description, cl.media_type, cl.sort_order,
                       (SELECT COUNT(*) FROM curated_list_items cli WHERE cli.curated_list_id = cl.id) AS item_count,
                       (SELECT m.poster_url
                        FROM curated_list_items cli
                        JOIN media_items m ON cli.media_id = m.id
                        WHERE cli.curated_list_id = cl.id
                        ORDER BY m.avg_rating DESC, m.id ASC
                        LIMIT 1) AS poster_url,
                       (SELECT m.banner_url
                        FROM curated_list_items cli
                        JOIN media_items m ON cli.media_id = m.id
                        WHERE cli.curated_list_id = cl.id
                        ORDER BY m.avg_rating DESC, m.id ASC
                        LIMIT 1) AS banner_url
                FROM curated_lists cl";
    }

    $conditions = array();
    $params = array();
    $types = "";

    if ($id !== null && $id > 0) {
        $conditions[] = "cl.id = ?";
        $params[] = $id;
        $types .= "i";
    }

    if (count($mediaTypeList) > 0) {
        $placeholders = implode(", ", array_fill(0, count($mediaTypeList), "?"));
        $conditions[] = "cl.media_type IN (" . $placeholders . ")";
        foreach ($mediaTypeList as $mt) {
            $params[] = $mt;
            $types .= "s";
        }
    }

    if ($search !== null) {
        $conditions[] = "(cl.title LIKE ? OR cl.description LIKE ?)";
        $likeSearch = "%" . $search . "%";
        $params[] = $likeSearch;
        $params[] = $likeSearch;
        $types .= "ss";
    }

    if (count($conditions) > 0) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $effectiveListSortBy = ($listSortBy !== null && $listSortBy !== "") ? $listSortBy : (!$showExtended ? $sortBy : null);
    $effectiveListDir = ($listDirection !== null && $listDirection !== "") ? $listDirection : (!$showExtended ? $direction : null);

    $listSortMap = array(
        "id" => "cl.id",
        "sort_order" => "cl.sort_order",
        "title" => "cl.title",
        "name" => "cl.title",
        "created_at" => "cl.created_at",
        "item_count" => "item_count"
    );
    $listOrderCol = isset($listSortMap[$effectiveListSortBy]) ? $listSortMap[$effectiveListSortBy] : "cl.sort_order";
    if ($effectiveListDir === "descending" || $effectiveListDir === "desc") {
        $listOrderDir = "DESC";
    } elseif ($effectiveListDir === "ascending" || $effectiveListDir === "asc") {
        $listOrderDir = "ASC";
    } else {
        // Default: id, sort_order & title/name ASC, selain itu DESC
        $listOrderDir = in_array($listOrderCol, array("cl.id", "cl.sort_order", "cl.title"), true) ? "ASC" : "DESC";
    }
    $listTieBreaker = ($listOrderCol === "cl.id") ? "" : ", cl.id ASC";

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
            $itemSql = "SELECT m.id, m.title, m.type, m.creator, m.release_year, m.poster_url, m.banner_url, m.avg_rating
                        FROM curated_list_items cli
                        JOIN media_items m ON cli.media_id = m.id
                        WHERE cli.curated_list_id = ?";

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
                "title" => "m.title",
                "name" => "m.title",
                "year" => "m.release_year",
                "release_year" => "m.release_year",
                "avg_rating" => "m.avg_rating"
            );
            $itemOrderCol = isset($itemSortMap[$sortBy]) ? $itemSortMap[$sortBy] : "m.avg_rating";
            if ($direction === "descending" || $direction === "desc") {
                $itemOrderDir = "DESC";
            } elseif ($direction === "ascending" || $direction === "asc") {
                $itemOrderDir = "ASC";
            } else {
                $itemOrderDir = in_array($itemOrderCol, array("m.id", "m.title"), true) ? "ASC" : "DESC";
            }
            $itemTieBreaker = ($itemOrderCol === "m.id") ? "" : ", m.id ASC";

            $itemSql .= " ORDER BY " . $itemOrderCol . " " . $itemOrderDir . $itemTieBreaker;

            if ($itemLimit !== null && $itemLimit > 0) {
                $itemSql .= " LIMIT ?";
                $itemParams[] = $itemLimit;
                $itemTypes .= "i";
            }

            $stmtItems = $c->prepare($itemSql);
        }

        while ($row = $result->fetch_assoc()) {
            $listId = (int) $row["id"];
            $row["id"] = $listId;
            $row["sort_order"] = (int) $row["sort_order"];
            $row["item_count"] = (int) $row["item_count"];

            if ($showExtended && $includeItems) {
                $bindParams = array_merge(array($listId), $itemParams);
                $bindTypes = "i" . $itemTypes;
                $stmtItems->bind_param($bindTypes, ...$bindParams);
                $stmtItems->execute();
                $resItems = $stmtItems->get_result();
                $items = array();
                while ($item = $resItems->fetch_assoc()) {
                    $item["id"] = (int) $item["id"];
                    $item["release_year"] = (int) $item["release_year"];
                    $item["avg_rating"] = (float) $item["avg_rating"];
                    $item["poster_url"] = $koneksi->resolveAssetUrl($item["poster_url"], "assets/poster");
                    $item["banner_url"] = $koneksi->resolveAssetUrl($item["banner_url"], "assets/banner");
                    $items[] = $item;
                }
                $row["items"] = $items;
            } elseif (!$showExtended) {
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
