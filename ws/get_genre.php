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
    $id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : null;
    $idMedia = isset($_REQUEST['id_media']) ? (int) $_REQUEST['id_media'] : null;

    if ($idMedia !== null && $idMedia > 0) {
        $sql = "SELECT g.id, g.name
                FROM genres g
                JOIN genres_media gm ON g.id = gm.genre_id
                WHERE gm.media_items_id = ?
                ORDER BY g.name ASC";
        $stmt = $c->prepare($sql);
        $stmt->bind_param("i", $idMedia);
    } elseif ($id !== null && $id > 0) {
        $sql = "SELECT id, name FROM genres WHERE id = ?";
        $stmt = $c->prepare($sql);
        $stmt->bind_param("i", $id);
    } else {
        $sql = "SELECT id, name FROM genres ORDER BY name ASC";
        $stmt = $c->prepare($sql);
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

$c->close();
?>
