<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

if (isset($_POST['id_user']) && isset($_POST['id_media'])) {
    $idUser = (int) $_POST['id_user'];
    $idMedia = (int) $_POST['id_media'];
    $status = isset($_POST['status']) && trim($_POST['status']) !== "" ? trim($_POST['status']) : "wishlist";

    $allowedStatuses = array("wishlist", "in_progress", "finished");
    if (!in_array($status, $allowedStatuses, true)) {
        $info = array(
            "status" => "ERROR",
            "message" => "Invalid status. Allowed values: wishlist, in_progress, finished"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }

    try {
        $c->begin_transaction();

        if ($status === "finished") {
            $sql = "INSERT INTO shelf (id_user, id_media, status, completed_at) VALUES (?, ?, ?, NOW())";
        } else {
            $sql = "INSERT INTO shelf (id_user, id_media, status, completed_at) VALUES (?, ?, ?, NULL)";
        }

        $stmt = $c->prepare($sql);
        $stmt->bind_param("iis", $idUser, $idMedia, $status);
        $stmt->execute();

        // Catat aktivitas ke social feed
        $actStmt = $c->prepare("INSERT INTO activities (user_id, media_id, action_type) VALUES (?, ?, ?)");
        $actStmt->bind_param("iis", $idUser, $idMedia, $status);
        $actStmt->execute();

        $c->commit();

        $info = array(
            "status" => "SUCCESS",
            "message" => "Media added to shelf"
        );
        echo json_encode($info);
    } catch (mysqli_sql_exception $e) {
        $c->rollback();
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

$koneksi->close();
?>
