<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

try {
    $id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : null;

    // Mendukung single/multiple category lewat parameter `type` atau `category`
    // Contoh: type=movie,game | category=movie,book | type[]=movie&type[]=game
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
    // Contoh: genre_id=1,2,3 | genre_id[]=1&genre_id[]=2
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
    $avgRating = (isset($_REQUEST['avg_rating']) && trim($_REQUEST['avg_rating']) !== "" && is_numeric($_REQUEST['avg_rating'])) ? (float) $_REQUEST['avg_rating'] : null;
    $sortBy = isset($_REQUEST['sort_by']) ? strtolower(trim($_REQUEST['sort_by'])) : null;
    $direction = isset($_REQUEST['direction']) ? strtolower(trim($_REQUEST['direction'])) : null;
    $limit = (isset($_REQUEST['limit']) && trim($_REQUEST['limit']) !== "") ? (int) $_REQUEST['limit'] : null;

    $sql = "SELECT DISTINCT m.id, m.title, m.type, m.creator, m.release_year, m.cover_url, m.avg_rating
            FROM media_items m";

    $conditions = array();
    $params = array();
    $types = "";

    if (count($genreIds) > 0) {
        $sql .= " JOIN genres_media gm ON m.id = gm.media_items_id";
        $placeholders = implode(", ", array_fill(0, count($genreIds), "?"));
        $conditions[] = "gm.genre_id IN (" . $placeholders . ")";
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

    if ($avgRating !== null) {
        $conditions[] = "m.avg_rating >= ?";
        $params[] = $avgRating;
        $types .= "d";
    }

    if (count($conditions) > 0) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $sortMap = array(
        "title" => "m.title",
        "year" => "m.release_year",
        "release_year" => "m.release_year",
        "avg_rating" => "m.avg_rating"
    );
    $orderColumn = isset($sortMap[$sortBy]) ? $sortMap[$sortBy] : "m.avg_rating";
    $orderDir = ($direction === "ascending" || $direction === "asc") ? "ASC" : "DESC";

    $sql .= " ORDER BY " . $orderColumn . " " . $orderDir . ", m.id DESC";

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
        while ($row = $result->fetch_assoc()) {
            $row["id"] = (int) $row["id"];
            $row["release_year"] = (int) $row["release_year"];
            $row["avg_rating"] = (float) $row["avg_rating"];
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
