<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$idUser = null;
if (isset($_REQUEST['id_user']) && trim((string) $_REQUEST['id_user']) !== "") {
    $idUser = (int) $_REQUEST['id_user'];
} elseif (isset($_REQUEST['user_id']) && trim((string) $_REQUEST['user_id']) !== "") {
    $idUser = (int) $_REQUEST['user_id'];
}

$idMedia = null;
if (isset($_REQUEST['id_media']) && trim((string) $_REQUEST['id_media']) !== "") {
    $idMedia = (int) $_REQUEST['id_media'];
} elseif (isset($_REQUEST['media_id']) && trim((string) $_REQUEST['media_id']) !== "") {
    $idMedia = (int) $_REQUEST['media_id'];
}

if ($idUser !== null && $idUser > 0 && $idMedia !== null && $idMedia > 0) {
    try {
        $checkStmt = $c->prepare("SELECT status FROM shelf WHERE id_user = ? AND id_media = ? LIMIT 1");
        $checkStmt->bind_param("ii", $idUser, $idMedia);
        $checkStmt->execute();

        if ($checkStmt->get_result()->num_rows === 0) {
            $info = array(
                "status" => "ERROR",
                "message" => "Shelf item not found"
            );
            echo json_encode($info);
            $koneksi->close();
            die();
        }

        $c->begin_transaction();

        $stmt = $c->prepare("DELETE FROM shelf WHERE id_user = ? AND id_media = ?");
        $stmt->bind_param("ii", $idUser, $idMedia);
        $stmt->execute();

        // Hapus log aktivitas shelf terkait (tetap pertahankan aktivitas review jika ada)
        $actStmt = $c->prepare(
            "DELETE FROM activities
             WHERE user_id = ? AND media_id = ? AND action_type IN ('wishlist', 'in_progress', 'finished')"
        );
        $actStmt->bind_param("ii", $idUser, $idMedia);
        $actStmt->execute();

        $c->commit();

        $info = array(
            "status" => "SUCCESS",
            "message" => "Media removed from shelf"
        );
        echo json_encode($info);
    } catch (Exception $e) {
        $c->rollback();
        $info = array(
            "status" => "ERROR",
            "message" => "Failed to remove from shelf: " . $e->getMessage()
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
