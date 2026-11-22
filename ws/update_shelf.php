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

if (isset($_POST['id_user']) && isset($_POST['id_media']) && isset($_POST['status'])) {
    $idUser = (int) $_POST['id_user'];
    $idMedia = (int) $_POST['id_media'];
    $status = trim($_POST['status']);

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
        // Cek apakah data shelf ada
        $checkSql = "SELECT status FROM shelf WHERE id_user = ? AND id_media = ? LIMIT 1";
        $checkStmt = $c->prepare($checkSql);
        $checkStmt->bind_param("ii", $idUser, $idMedia);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows === 0) {
            $info = array(
                "status" => "ERROR",
                "message" => "Shelf item not found"
            );
            echo json_encode($info);
            $c->close();
            die();
        }

        if ($status === "completed") {
            $sql = "UPDATE shelf SET status = ?, completed_at = NOW() WHERE id_user = ? AND id_media = ?";
        } else {
            $sql = "UPDATE shelf SET status = ?, completed_at = NULL WHERE id_user = ? AND id_media = ?";
        }

        $stmt = $c->prepare($sql);
        $stmt->bind_param("sii", $status, $idUser, $idMedia);
        $stmt->execute();

        $info = array(
            "status" => "SUCCESS",
            "message" => "Shelf updated"
        );
        echo json_encode($info);
    } catch (Exception $e) {
        $info = array(
            "status" => "ERROR",
            "message" => "Failed to update shelf: " . $e->getMessage()
        );
        echo json_encode($info);
    }
} else {
    $info = array(
        "status" => "ERROR",
        "message" => "id_user, id_media, and status are required"
    );
    echo json_encode($info);
}

$c->close();
?>
