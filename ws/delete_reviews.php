<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$reviewId = (isset($_REQUEST['id']) && trim((string) $_REQUEST['id']) !== "") ? (int) $_REQUEST['id'] : null;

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

$canLookupById = ($reviewId !== null && $reviewId > 0);
$canLookupByPair = ($idUser !== null && $idUser > 0 && $idMedia !== null && $idMedia > 0);

if (!$canLookupById && !$canLookupByPair) {
    $info = array(
        "status" => "ERROR",
        "message" => "Provide review id, or both id_user and id_media"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

try {
    if ($canLookupById && $idUser !== null && $idUser > 0) {
        $findStmt = $c->prepare("SELECT id, id_media FROM reviews WHERE id = ? AND id_user = ? LIMIT 1");
        $findStmt->bind_param("ii", $reviewId, $idUser);
    } elseif ($canLookupById) {
        $findStmt = $c->prepare("SELECT id, id_media FROM reviews WHERE id = ? LIMIT 1");
        $findStmt->bind_param("i", $reviewId);
    } else {
        $findStmt = $c->prepare("SELECT id, id_media FROM reviews WHERE id_user = ? AND id_media = ? LIMIT 1");
        $findStmt->bind_param("ii", $idUser, $idMedia);
    }

    $findStmt->execute();
    $findResult = $findStmt->get_result();

    if ($findResult->num_rows === 0) {
        $info = array(
            "status" => "ERROR",
            "message" => "Review not found"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }

    $existing = $findResult->fetch_assoc();
    $targetId = (int) $existing["id"];
    $targetMedia = (int) $existing["id_media"];

    $c->begin_transaction();

    $stmt = $c->prepare("DELETE FROM reviews WHERE id = ?");
    $stmt->bind_param("i", $targetId);
    $stmt->execute();

    // Sinkronisasi rating_sum, rating_count, dan avg_rating pada media_items
    $syncSql = "UPDATE media_items
                SET rating_sum = (SELECT COALESCE(SUM(rating), 0) FROM reviews WHERE id_media = ?),
                    rating_count = (SELECT COUNT(*) FROM reviews WHERE id_media = ?),
                    avg_rating = COALESCE((SELECT ROUND(AVG(rating), 2) FROM reviews WHERE id_media = ?), 0.00)
                WHERE id = ?";
    $syncStmt = $c->prepare($syncSql);
    $syncStmt->bind_param("iiii", $targetMedia, $targetMedia, $targetMedia, $targetMedia);
    $syncStmt->execute();

    $c->commit();

    $info = array(
        "status" => "SUCCESS",
        "message" => "Review deleted"
    );
    echo json_encode($info);
} catch (Exception $e) {
    $c->rollback();
    $info = array(
        "status" => "ERROR",
        "message" => "Failed to delete review: " . $e->getMessage()
    );
    echo json_encode($info);
}

$koneksi->close();
?>
