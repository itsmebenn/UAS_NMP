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

if (isset($_POST['id_user']) && isset($_POST['id_media'])) {
    $idUser = (int) $_POST['id_user'];
    $idMedia = (int) $_POST['id_media'];
    $status = isset($_POST['status']) && trim($_POST['status']) !== "" ? trim($_POST['status']) : "wishlist";

    $allowedStatuses = array("wishlist", "in_progress", "completed");
    if (!in_array($status, $allowedStatuses, true)) {
        $info = array(
            "status" => "ERROR",
            "message" => "Invalid status. Allowed values: wishlist, in_progress, completed"
        );
        echo json_encode($info);
        $c->close();
        die();
    }

    try {
        if ($status === "completed") {
            $sql = "INSERT INTO shelf (id_user, id_media, status, completed_at) VALUES (?, ?, ?, NOW())";
        } else {
            $sql = "INSERT INTO shelf (id_user, id_media, status, completed_at) VALUES (?, ?, ?, NULL)";
        }

        $stmt = $c->prepare($sql);
        $stmt->bind_param("iis", $idUser, $idMedia, $status);
        $stmt->execute();

        $info = array(
            "status" => "SUCCESS",
            "message" => "Media added to shelf"
        );
        echo json_encode($info);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $message = "Media is already in shelf";
        } elseif ($e->getCode() == 1452) {
            $message = "Invalid id_user or id_media";
        } else {
            $message = "Failed to add to shelf: " . $e->getMessage();
        }
        $info = array(
            "status" => "ERROR",
            "message" => $message
        );
        echo json_encode($info);
    }
} else {
    $info = array(
        "status" => "ERROR",
        "message" => "id_user and id_media are required"
    );
    echo json_encode($info);
}

$c->close();
?>
