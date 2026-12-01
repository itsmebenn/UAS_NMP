<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$userId = null;
if (isset($_REQUEST['user_id']) && trim((string) $_REQUEST['user_id']) !== "") {
    $userId = (int) $_REQUEST['user_id'];
} elseif (isset($_REQUEST['id_user']) && trim((string) $_REQUEST['id_user']) !== "") {
    $userId = (int) $_REQUEST['id_user'];
} elseif (isset($_REQUEST['id']) && trim((string) $_REQUEST['id']) !== "") {
    $userId = (int) $_REQUEST['id'];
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

// Terima parameter period (alias filter / range), default all_time
$rawPeriod = null;
if (isset($_REQUEST['period']) && trim((string) $_REQUEST['period']) !== "") {
    $rawPeriod = $_REQUEST['period'];
} elseif (isset($_REQUEST['filter']) && trim((string) $_REQUEST['filter']) !== "") {
    $rawPeriod = $_REQUEST['filter'];
} elseif (isset($_REQUEST['range']) && trim((string) $_REQUEST['range']) !== "") {
    $rawPeriod = $_REQUEST['range'];
}

$period = "all_time";
if ($rawPeriod !== null) {
    $normalized = strtolower(trim((string) $rawPeriod));
    $normalized = preg_replace('/[\s\-]+/', '_', $normalized);
    $periodAliases = array(
        "this_week" => "this_week",
        "week" => "this_week",
        "this_month" => "this_month",
        "month" => "this_month",
        "this_year" => "this_year",
        "year" => "this_year",
        "all_time" => "all_time",
        "all" => "all_time"
    );
    if (!isset($periodAliases[$normalized])) {
        $info = array(
            "status" => "ERROR",
            "message" => "Invalid period. Allowed values: this_week, this_month, this_year, all_time"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }
    $period = $periodAliases[$normalized];
}

// Opsional filter type/category (single atau multi)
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

$limit = (isset($_REQUEST['limit']) && trim((string) $_REQUEST['limit']) !== "") ? (int) $_REQUEST['limit'] : null;

try {
    // Pastikan user ada
    $userStmt = $c->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
    $userStmt->bind_param("i", $userId);
    $userStmt->execute();
    if ($userStmt->get_result()->num_rows === 0) {
        $info = array(
            "status" => "ERROR",
            "message" => "User not found"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }

    $conditions = array("s.id_user = ?", "s.status = 'finished'");
    $params = array($userId);
    $types = "i";

    if ($period === "this_week") {
        $conditions[] = "YEARWEEK(COALESCE(s.completed_at, s.created_at), 1) = YEARWEEK(CURDATE(), 1)";
    } elseif ($period === "this_month") {
        $conditions[] = "YEAR(COALESCE(s.completed_at, s.created_at)) = YEAR(CURDATE()) AND MONTH(COALESCE(s.completed_at, s.created_at)) = MONTH(CURDATE())";
    } elseif ($period === "this_year") {
        $conditions[] = "YEAR(COALESCE(s.completed_at, s.created_at)) = YEAR(CURDATE())";
    }

    if (count($typeList) > 0) {
        $placeholders = implode(", ", array_fill(0, count($typeList), "?"));
        $conditions[] = "m.type IN (" . $placeholders . ")";
        foreach ($typeList as $t) {
            $params[] = $t;
            $types .= "s";
        }
    }

    $whereClause = implode(" AND ", $conditions);

    // 1. Hitung total media unik berstatus finished pada periode tersebut
    $totalSql = "SELECT COUNT(*) AS total_finished
                 FROM shelf s
                 JOIN media_items m ON s.id_media = m.id
                 WHERE " . $whereClause;
    $totalStmt = $c->prepare($totalSql);
    $totalStmt->bind_param($types, ...$params);
    $totalStmt->execute();
    $totalRow = $totalStmt->get_result()->fetch_assoc();
    $totalFinished = (int) $totalRow["total_finished"];

    // 2. Hitung rincian total finished per genre
    $genreSql = "SELECT g.id, g.name, COUNT(DISTINCT s.id_media) AS total_finished
                 FROM shelf s
                 JOIN media_items m ON s.id_media = m.id
                 JOIN genres_media gm ON m.id = gm.media_items_id
                 JOIN genres g ON gm.genre_id = g.id
                 WHERE " . $whereClause . "
                 GROUP BY g.id, g.name
                 ORDER BY total_finished DESC, g.name ASC";

    $genreParams = $params;
    $genreTypes = $types;
    if ($limit !== null && $limit > 0) {
        $genreSql .= " LIMIT ?";
        $genreParams[] = $limit;
        $genreTypes .= "i";
    }

    $genreStmt = $c->prepare($genreSql);
    $genreStmt->bind_param($genreTypes, ...$genreParams);
    $genreStmt->execute();
    $genreRes = $genreStmt->get_result();

    $genres = array();
    while ($row = $genreRes->fetch_assoc()) {
        $genres[] = array(
            "id" => (int) $row["id"],
            "name" => $row["name"],
            "total_finished" => (int) $row["total_finished"]
        );
    }

    $info = array(
        "status" => "SUCCESS",
        "data" => array(
            "user_id" => $userId,
            "period" => $period,
            "total_finished" => $totalFinished,
            "genres" => $genres
        )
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
