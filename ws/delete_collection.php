<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$collectionId = null;
if (isset($_REQUEST['id']) && trim((string) $_REQUEST['id']) !== "") {
    $collectionId = (int) $_REQUEST['id'];
} elseif (isset($_REQUEST['collection_id']) && trim((string) $_REQUEST['collection_id']) !== "") {
    $collectionId = (int) $_REQUEST['collection_id'];
}

$userId = null;
if (isset($_REQUEST['user_id']) && trim((string) $_REQUEST['user_id']) !== "") {
    $userId = (int) $_REQUEST['user_id'];
} elseif (isset($_REQUEST['id_user']) && trim((string) $_REQUEST['id_user']) !== "") {
    $userId = (int) $_REQUEST['id_user'];
}

if ($collectionId !== null && $collectionId > 0) {
    try {
        if ($userId !== null && $userId > 0) {
            $findStmt = $c->prepare("SELECT id FROM collections WHERE id = ? AND user_id = ? LIMIT 1");
            $findStmt->bind_param("ii", $collectionId, $userId);
        } else {
            $findStmt = $c->prepare("SELECT id FROM collections WHERE id = ? LIMIT 1");
            $findStmt->bind_param("i", $collectionId);
        }

        $findStmt->execute();
        $findResult = $findStmt->get_result();

        if ($findResult->num_rows === 0) {
            $info = array(
                "status" => "ERROR",
                "message" => "Collection not found"
            );
            echo json_encode($info);
            $koneksi->close();
            die();
        }

        // collection_items otomatis terhapus oleh ON DELETE CASCADE
        $stmt = $c->prepare("DELETE FROM collections WHERE id = ?");
        $stmt->bind_param("i", $collectionId);
        $stmt->execute();

        $info = array(
            "status" => "SUCCESS",
            "message" => "Collection deleted"
        );
        echo json_encode($info);
    } catch (Exception $e) {
        $info = array(
            "status" => "ERROR",
            "message" => "Failed to delete collection: " . $e->getMessage()
        );
        echo json_encode($info);
    }
} else {
    $info = array(
        "status" => "ERROR",
        "message" => "id (or collection_id) is required"
    );
    echo json_encode($info);
}

$koneksi->close();
?>
