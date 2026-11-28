<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$collectionId = null;
if (isset($_REQUEST['collection_id']) && trim((string) $_REQUEST['collection_id']) !== "") {
    $collectionId = (int) $_REQUEST['collection_id'];
} elseif (isset($_REQUEST['id_collection']) && trim((string) $_REQUEST['id_collection']) !== "") {
    $collectionId = (int) $_REQUEST['id_collection'];
}

$mediaId = null;
if (isset($_REQUEST['media_id']) && trim((string) $_REQUEST['media_id']) !== "") {
    $mediaId = (int) $_REQUEST['media_id'];
} elseif (isset($_REQUEST['id_media']) && trim((string) $_REQUEST['id_media']) !== "") {
    $mediaId = (int) $_REQUEST['id_media'];
}

$userId = null;
if (isset($_REQUEST['user_id']) && trim((string) $_REQUEST['user_id']) !== "") {
    $userId = (int) $_REQUEST['user_id'];
} elseif (isset($_REQUEST['id_user']) && trim((string) $_REQUEST['id_user']) !== "") {
    $userId = (int) $_REQUEST['id_user'];
}

if ($collectionId !== null && $collectionId > 0 && $mediaId !== null && $mediaId > 0) {
    try {
        if ($userId !== null && $userId > 0) {
            $findStmt = $c->prepare(
                "SELECT ci.collection_id
                 FROM collection_items ci
                 JOIN collections col ON ci.collection_id = col.id
                 WHERE ci.collection_id = ? AND ci.media_id = ? AND col.user_id = ?
                 LIMIT 1"
            );
            $findStmt->bind_param("iii", $collectionId, $mediaId, $userId);
        } else {
            $findStmt = $c->prepare(
                "SELECT collection_id
                 FROM collection_items
                 WHERE collection_id = ? AND media_id = ?
                 LIMIT 1"
            );
            $findStmt->bind_param("ii", $collectionId, $mediaId);
        }

        $findStmt->execute();
        if ($findStmt->get_result()->num_rows === 0) {
            $info = array(
                "status" => "ERROR",
                "message" => "Item not found in collection"
            );
            echo json_encode($info);
            $koneksi->close();
            die();
        }

        $c->begin_transaction();

        $stmt = $c->prepare("DELETE FROM collection_items WHERE collection_id = ? AND media_id = ?");
        $stmt->bind_param("ii", $collectionId, $mediaId);
        $stmt->execute();

        $touchStmt = $c->prepare("UPDATE collections SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $touchStmt->bind_param("i", $collectionId);
        $touchStmt->execute();

        $c->commit();

        $info = array(
            "status" => "SUCCESS",
            "message" => "Media removed from collection"
        );
        echo json_encode($info);
    } catch (Exception $e) {
        $c->rollback();
        $info = array(
            "status" => "ERROR",
            "message" => "Failed to remove media from collection: " . $e->getMessage()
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
