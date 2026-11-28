<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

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

$rating = (isset($_POST['rating']) && trim((string) $_POST['rating']) !== "" && is_numeric($_POST['rating'])) ? (int) $_POST['rating'] : null;
$comment = (isset($_POST['comment']) && trim((string) $_POST['comment']) !== "") ? trim((string) $_POST['comment']) : null;

if ($idUser !== null && $idUser > 0 && $idMedia !== null && $idMedia > 0 && $rating !== null) {
    if ($rating < 1 || $rating > 5) {
        $info = array(
            "status" => "ERROR",
            "message" => "rating must be between 1 and 5"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }

    try {
        $c->begin_transaction();

        $sql = "INSERT INTO reviews (id_user, id_media, rating, comment) VALUES (?, ?, ?, ?)";
        $stmt = $c->prepare($sql);
        $stmt->bind_param("iiis", $idUser, $idMedia, $rating, $comment);
        $stmt->execute();
        $newId = (int) $c->insert_id;

        // Sinkronisasi rating_sum, rating_count, dan avg_rating pada media_items
        $syncSql = "UPDATE media_items
                    SET rating_sum = (SELECT COALESCE(SUM(rating), 0) FROM reviews WHERE id_media = ?),
                        rating_count = (SELECT COUNT(*) FROM reviews WHERE id_media = ?),
                        avg_rating = COALESCE((SELECT ROUND(AVG(rating), 2) FROM reviews WHERE id_media = ?), 0.00)
                    WHERE id = ?";
        $syncStmt = $c->prepare($syncSql);
        $syncStmt->bind_param("iiii", $idMedia, $idMedia, $idMedia, $idMedia);
        $syncStmt->execute();

        // Catat aktivitas review ke social feed
        $actStmt = $c->prepare("INSERT INTO activities (user_id, media_id, action_type, review_id) VALUES (?, ?, 'review', ?)");
        $actStmt->bind_param("iii", $idUser, $idMedia, $newId);
        $actStmt->execute();

        $c->commit();

        $info = array(
            "status" => "SUCCESS",
            "message" => "Review added",
            "data" => array(
                "id" => $newId,
                "id_user" => $idUser,
                "id_media" => $idMedia,
                "rating" => $rating,
                "comment" => $comment
            )
        );
        echo json_encode($info);
    } catch (mysqli_sql_exception $e) {
        $c->rollback();
        if ($e->getCode() == 1062) {
            $message = "User has already reviewed this media";
        } elseif ($e->getCode() == 1452) {
            $message = "Invalid id_user or id_media";
        } else {
            $message = "Failed to add review: " . $e->getMessage();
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
        "message" => "id_user, id_media, and rating are required"
    );
    echo json_encode($info);
}

$koneksi->close();
?>
