<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
error_reporting(0);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$servername = "localhost";
$username = "hybrid_160424057";
$password = "ubaya";
$dbname = "hybrid_160424057"; // ganti ke "omnishelf_db" jika menggunakan database lokal

try {
    $c = new mysqli($servername, $username, $password, $dbname);
    $c->set_charset("utf8mb4");
} catch (Exception $e) {
    $info = array(
        "status" => "ERROR",
        "message" => "Connection failed: " . $e->getMessage()
    );
    echo json_encode($info);
    die();
}

try {
    $idMedia = isset($_REQUEST['id_media']) ? (int) $_REQUEST['id_media'] : null;
    $idUser = isset($_REQUEST['id_user']) ? (int) $_REQUEST['id_user'] : null;

    $sql = "SELECT r.id, r.id_user, r.id_media, r.rating, r.comment, r.updated_at,
                   u.username, u.name AS user_name, u.avatar_url,
                   m.title AS media_title, m.type AS media_type, m.cover_url AS media_cover_url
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

    $sql .= " ORDER BY r.updated_at DESC";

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

$c->close();
?>
