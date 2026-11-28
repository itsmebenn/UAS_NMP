<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$collectionId = null;
if (isset($_POST['collection_id']) && trim((string) $_POST['collection_id']) !== "") {
    $collectionId = (int) $_POST['collection_id'];
} elseif (isset($_POST['id_collection']) && trim((string) $_POST['id_collection']) !== "") {
    $collectionId = (int) $_POST['id_collection'];
}

$mediaId = null;
if (isset($_POST['media_id']) && trim((string) $_POST['media_id']) !== "") {
    $mediaId = (int) $_POST['media_id'];
} elseif (isset($_POST['id_media']) && trim((string) $_POST['id_media']) !== "") {
    $mediaId = (int) $_POST['id_media'];
}

$userId = null;
if (isset($_POST['user_id']) && trim((string) $_POST['user_id']) !== "") {
    $userId = (int) $_POST['user_id'];
} elseif (isset($_POST['id_user']) && trim((string) $_POST['id_user']) !== "") {
    $userId = (int) $_POST['id_user'];
}

if ($collectionId !== null && $collectionId > 0 && $mediaId !== null && $mediaId > 0) {
    try {
        // Jika user_id dikirim, pastikan collection tersebut milik user_id
        if ($userId !== null && $userId > 0) {
            $ownerStmt = $c->prepare("SELECT id FROM collections WHERE id = ? AND user_id = ? LIMIT 1");
            $ownerStmt->bind_param("ii", $collectionId, $userId);
            $ownerStmt->execute();
            if ($ownerStmt->get_result()->num_rows === 0) {
                $info = array(
                    "status" => "ERROR",
                    "message" => "Collection not found or access denied"
                );
                echo json_encode($info);
                $koneksi->close();
                die();
            }
        }

        $c->begin_transaction();

        $sql = "INSERT INTO collection_items (collection_id, media_id) VALUES (?, ?)";
        $stmt = $c->prepare($sql);
        $stmt->bind_param("ii", $collectionId, $mediaId);
        $stmt->execute();

        $touchStmt = $c->prepare("UPDATE collections SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $touchStmt->bind_param("i", $collectionId);
        $touchStmt->execute();

        $c->commit();

        $info = array(
            "status" => "SUCCESS",
            "message" => "Media added to collection"
        );
        echo json_encode($info);
    } catch (mysqli_sql_exception $e) {
        $c->rollback();
        if ($e->getCode() == 1062) {
            $message = "Media is already in collection";
        } elseif ($e->getCode() == 1452) {
            $message = "Invalid collection_id or media_id";
        } else {
            $message = "Failed to add media to collection: " . $e->getMessage();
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
        "message" => "collection_id and media_id are required"
    );
    echo json_encode($info);
}

$koneksi->close();
?>
