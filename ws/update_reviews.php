<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$reviewId = (isset($_POST['id']) && trim((string) $_POST['id']) !== "") ? (int) $_POST['id'] : null;

$idUser = null;
if (isset($_POST['id_user']) && trim((string) $_POST['id_user']) !== "") {
    $idUser = (int) $_POST['id_user'];
} elseif (isset($_POST['user_id']) && trim((string) $_POST['user_id']) !== "") {
    $idUser = (int) $_POST['user_id'];
}

$idMedia = null;
if (isset($_POST['id_media']) && trim((string) $_POST['id_media']) !== "") {
    $idMedia = (int) $_POST['id_media'];
} elseif (isset($_POST['media_id']) && trim((string) $_POST['media_id']) !== "") {
    $idMedia = (int) $_POST['media_id'];
}

$hasRating = isset($_POST['rating']) && trim((string) $_POST['rating']) !== "";
$hasComment = array_key_exists('comment', $_POST);

if (!$hasRating && !$hasComment) {
    $info = array(
        "status" => "ERROR",
        "message" => "rating or comment is required to update"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

if ($hasRating) {
    if (!is_numeric($_POST['rating'])) {
        $info = array(
            "status" => "ERROR",
            "message" => "rating must be a number between 1 and 5"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }
    $newRating = (int) $_POST['rating'];
    if ($newRating < 1 || $newRating > 5) {
        $info = array(
            "status" => "ERROR",
            "message" => "rating must be between 1 and 5"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }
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
    // Cari review yang akan diupdate
    if ($canLookupById && $idUser !== null && $idUser > 0) {
        $findStmt = $c->prepare("SELECT id, id_user, id_media, rating, comment FROM reviews WHERE id = ? AND id_user = ? LIMIT 1");
        $findStmt->bind_param("ii", $reviewId, $idUser);
    } elseif ($canLookupById) {
        $findStmt = $c->prepare("SELECT id, id_user, id_media, rating, comment FROM reviews WHERE id = ? LIMIT 1");
        $findStmt->bind_param("i", $reviewId);
    } else {
        $findStmt = $c->prepare("SELECT id, id_user, id_media, rating, comment FROM reviews WHERE id_user = ? AND id_media = ? LIMIT 1");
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
    $targetUser = (int) $existing["id_user"];
    $targetMedia = (int) $existing["id_media"];

    $finalRating = $hasRating ? $newRating : (int) $existing["rating"];
    if ($hasComment) {
        $trimmedComment = trim((string) $_POST['comment']);
        $finalComment = ($trimmedComment !== "") ? $trimmedComment : null;
    } else {
        $finalComment = $existing["comment"];
    }

    $c->begin_transaction();

    $sql = "UPDATE reviews SET rating = ?, comment = ? WHERE id = ?";
    $stmt = $c->prepare($sql);
    $stmt->bind_param("isi", $finalRating, $finalComment, $targetId);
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
        "message" => "Review updated",
        "data" => array(
            "id" => $targetId,
            "id_user" => $targetUser,
            "id_media" => $targetMedia,
            "rating" => $finalRating,
            "comment" => $finalComment
        )
    );
    echo json_encode($info);
} catch (Exception $e) {
    $c->rollback();
    $info = array(
        "status" => "ERROR",
        "message" => "Failed to update review: " . $e->getMessage()
    );
    echo json_encode($info);
}

$koneksi->close();
?>
