<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

try {
    $idMedia = isset($_REQUEST['id_media']) ? (int) $_REQUEST['id_media'] : null;
    $idUser = isset($_REQUEST['id_user']) ? (int) $_REQUEST['id_user'] : null;
    $sortBy = isset($_REQUEST['sort_by']) ? strtolower(trim((string) $_REQUEST['sort_by'])) : null;
    $direction = isset($_REQUEST['direction']) ? strtolower(trim((string) $_REQUEST['direction'])) : null;
    $limit = (isset($_REQUEST['limit']) && trim($_REQUEST['limit']) !== "") ? (int) $_REQUEST['limit'] : null;

    $sql = "SELECT r.id, r.id_user, r.id_media, r.rating, r.comment, r.updated_at,
                   u.username, u.name AS user_name, u.avatar_url,
                   m.title AS media_title, m.type AS media_type, m.creator AS media_creator,
                   m.release_year AS media_year, m.poster_url AS media_poster_url, m.banner_url AS media_banner_url
            FROM reviews r
            JOIN users u ON r.id_user = u.id
            JOIN media_items m ON r.id_media = m.id";

    $conditions = array();
    $params = array();
    $types = "";

    if ($idMedia !== null && $idMedia > 0) {
        $conditions[] = "r.id_media = ?";
        $params[] = $idMedia;
        $types .= "i";
    }

    if ($idUser !== null && $idUser > 0) {
        $conditions[] = "r.id_user = ?";
        $params[] = $idUser;
        $types .= "i";
    }

    if (count($conditions) > 0) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $sortMap = array(
        "id" => "r.id",
        "rating" => "r.rating",
        "updated_at" => "r.updated_at",
        "name" => "u.name",
        "user_name" => "u.name",
        "media_title" => "m.title"
    );
    $orderCol = isset($sortMap[$sortBy]) ? $sortMap[$sortBy] : "r.updated_at";
    if ($direction === "descending" || $direction === "desc") {
        $orderDir = "DESC";
    } elseif ($direction === "ascending" || $direction === "asc") {
        $orderDir = "ASC";
    } else {
        $orderDir = in_array($orderCol, array("r.id", "u.name", "m.title"), true) ? "ASC" : "DESC";
    }
    $tieBreaker = ($orderCol === "r.id") ? "" : ", r.id DESC";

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
            $row["id_user"] = (int) $row["id_user"];
            $row["id_media"] = (int) $row["id_media"];
            $row["rating"] = (int) $row["rating"];
            $row["media_year"] = (int) $row["media_year"];
            $row["avatar_url"] = $koneksi->resolveAvatarUrl($row["avatar_url"], $row["user_name"]);
            $row["media_poster_url"] = $koneksi->resolveAssetUrl($row["media_poster_url"], "assets/poster");
            $row["media_banner_url"] = $koneksi->resolveAssetUrl($row["media_banner_url"], "assets/banner");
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
