<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

try {
    $id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : null;
    $idMedia = isset($_REQUEST['id_media']) ? (int) $_REQUEST['id_media'] : null;
    $sortBy = isset($_REQUEST['sort_by']) ? strtolower(trim((string) $_REQUEST['sort_by'])) : null;
    $direction = isset($_REQUEST['direction']) ? strtolower(trim((string) $_REQUEST['direction'])) : null;
    $limit = (isset($_REQUEST['limit']) && trim($_REQUEST['limit']) !== "") ? (int) $_REQUEST['limit'] : null;

    $params = array();
    $types = "";

    $orderDir = ($direction === "descending" || $direction === "desc") ? "DESC" : "ASC";

    if ($idMedia !== null && $idMedia > 0) {
        $sortMap = array(
            "id" => "g.id",
            "name" => "g.name"
        );
        $orderCol = isset($sortMap[$sortBy]) ? $sortMap[$sortBy] : "g.name";
        $tieBreaker = ($orderCol === "g.id") ? "" : ", g.id ASC";

        $sql = "SELECT g.id, g.name
                FROM genres g
                JOIN genres_media gm ON g.id = gm.genre_id
                WHERE gm.media_items_id = ?
                ORDER BY " . $orderCol . " " . $orderDir . $tieBreaker;
        $params[] = $idMedia;
        $types .= "i";
    } elseif ($id !== null && $id > 0) {
        $sql = "SELECT id, name FROM genres WHERE id = ?";
        $params[] = $id;
        $types .= "i";
    } else {
        $sortMap = array(
            "id" => "id",
            "name" => "name"
        );
        $orderCol = isset($sortMap[$sortBy]) ? $sortMap[$sortBy] : "name";
        $tieBreaker = ($orderCol === "id") ? "" : ", id ASC";

        $sql = "SELECT id, name FROM genres ORDER BY " . $orderCol . " " . $orderDir . $tieBreaker;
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
