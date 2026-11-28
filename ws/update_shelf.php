<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

if (isset($_POST['id_user']) && isset($_POST['id_media']) && isset($_POST['status'])) {
    $idUser = (int) $_POST['id_user'];
    $idMedia = (int) $_POST['id_media'];
    $status = trim($_POST['status']);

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
            $koneksi->close();
            die();
        }

        $existing = $checkResult->fetch_assoc();
        $oldStatus = $existing["status"];

        $c->begin_transaction();

        if ($status === "finished") {
            $sql = "UPDATE shelf SET status = ?, completed_at = NOW() WHERE id_user = ? AND id_media = ?";
        } else {
            $sql = "UPDATE shelf SET status = ?, completed_at = NULL WHERE id_user = ? AND id_media = ?";
        }

        $stmt = $c->prepare($sql);
        $stmt->bind_param("sii", $status, $idUser, $idMedia);
        $stmt->execute();

        // Catat aktivitas ke social feed hanya jika status berubah
        if ($status !== $oldStatus) {
            $actStmt = $c->prepare("INSERT INTO activities (user_id, media_id, action_type) VALUES (?, ?, ?)");
            $actStmt->bind_param("iis", $idUser, $idMedia, $status);
            $actStmt->execute();
        }

        $c->commit();

        $info = array(
            "status" => "SUCCESS",
            "message" => "Shelf updated"
        );
        echo json_encode($info);
    } catch (Exception $e) {
        $c->rollback();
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

$koneksi->close();
?>
