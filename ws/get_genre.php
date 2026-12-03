<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

try {
    $id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : null;
    $idMedia = isset($_REQUEST['id_media']) ? (int) $_REQUEST['id_media'] : null;

    // Mendukung single/multiple kategori media lewat parameter `type` atau `category`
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

    $sortBy = isset($_REQUEST['sort_by']) ? strtolower(trim((string) $_REQUEST['sort_by'])) : null;
    $direction = isset($_REQUEST['direction']) ? strtolower(trim((string) $_REQUEST['direction'])) : null;
    $limit = (isset($_REQUEST['limit']) && trim($_REQUEST['limit']) !== "") ? (int) $_REQUEST['limit'] : null;

    $sql = "SELECT g.id, g.name FROM genres g";
    $conditions = array();
    $params = array();
    $types = "";

    $orderDir = ($direction === "descending" || $direction === "desc") ? "DESC" : "ASC";

    if ($idMedia !== null && $idMedia > 0) {
        $conditions[] = "EXISTS (SELECT 1 FROM genres_media gm WHERE gm.genre_id = g.id AND gm.media_items_id = ?)";
        $params[] = $idMedia;
        $types .= "i";
    } elseif ($id !== null && $id > 0) {
        $conditions[] = "g.id = ?";
        $params[] = $id;
        $types .= "i";
    }

    if (count($typeList) > 0) {
        $placeholders = implode(", ", array_fill(0, count($typeList), "?"));
        $conditions[] = "EXISTS (SELECT 1 FROM genres_media gm JOIN media_items m ON gm.media_items_id = m.id WHERE gm.genre_id = g.id AND m.type IN (" . $placeholders . "))";
        foreach ($typeList as $t) {
            $params[] = $t;
            $types .= "s";
        }
    }

    if (count($conditions) > 0) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $sortMap = array(
        "id" => "g.id",
        "name" => "g.name"
    );
    $orderCol = isset($sortMap[$sortBy]) ? $sortMap[$sortBy] : "g.name";
    $orderDir = ($direction === "descending" || $direction === "desc") ? "DESC" : "ASC";
    $tieBreaker = ($orderCol === "g.id") ? "" : ", g.id ASC";

    $sql .= " ORDER BY " . $orderCol . " " . $orderDir . $tieBreaker;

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
