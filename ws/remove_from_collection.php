<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$rawCollections = null;
if (isset($_REQUEST['collection_id'])) {
    $rawCollections = $_REQUEST['collection_id'];
} elseif (isset($_REQUEST['collection_ids'])) {
    $rawCollections = $_REQUEST['collection_ids'];
} elseif (isset($_REQUEST['id_collection'])) {
    $rawCollections = $_REQUEST['id_collection'];
}

$collectionIds = array();
if ($rawCollections !== null) {
    if (is_array($rawCollections)) {
        $items = $rawCollections;
    } else {
        $rawStr = trim((string) $rawCollections);
        // Dukung format JSON array "[1,2,3]", CSV "1,2,3", maupun tunggal "1"
        if ($rawStr !== "" && $rawStr[0] === '[') {
            $decoded = json_decode($rawStr, true);
            $items = is_array($decoded) ? $decoded : array();
        } else {
            $items = ($rawStr !== "") ? explode(",", $rawStr) : array();
        }
    }

    foreach ($items as $item) {
        $cid = (int) trim((string) $item);
        if ($cid > 0) {
            $collectionIds[] = $cid;
        }
    }
    $collectionIds = array_values(array_unique($collectionIds));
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

if (count($collectionIds) > 0 && $mediaId !== null && $mediaId > 0) {
    $inTransaction = false;
    try {
        // Jika user_id dikirim, pastikan seluruh collection_id dimiliki oleh user_id
        if ($userId !== null && $userId > 0) {
            $placeholders = implode(", ", array_fill(0, count($collectionIds), "?"));
            $colTypes = str_repeat("i", count($collectionIds));
            $ownerSql = "SELECT id FROM collections WHERE id IN ($placeholders) AND user_id = ?";
            $ownerStmt = $c->prepare($ownerSql);
            $ownerParams = array_merge($collectionIds, array($userId));
            $ownerStmt->bind_param($colTypes . "i", ...$ownerParams);
            $ownerStmt->execute();
            if ($ownerStmt->get_result()->num_rows !== count($collectionIds)) {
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
        $inTransaction = true;

        $deleteStmt = $c->prepare("DELETE FROM collection_items WHERE collection_id = ? AND media_id = ?");
        $touchStmt = $c->prepare("UPDATE collections SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");

        $removedIds = array();
        $skippedIds = array();

        foreach ($collectionIds as $cid) {
            $deleteStmt->bind_param("ii", $cid, $mediaId);
            $deleteStmt->execute();

            if ($deleteStmt->affected_rows > 0) {
                $removedIds[] = $cid;
                $touchStmt->bind_param("i", $cid);
                $touchStmt->execute();
            } else {
                $skippedIds[] = $cid;
            }
        }

        $c->commit();
        $inTransaction = false;

        $removedCount = count($removedIds);
        $skippedCount = count($skippedIds);

        if ($removedCount === 0) {
            if (count($collectionIds) === 1) {
                $info = array(
                    "status" => "ERROR",
                    "message" => "Item not found in collection"
                );
            } else {
                $info = array(
                    "status" => "ERROR",
                    "message" => "Item not found in any specified collections",
                    "data" => array(
                        "media_id" => $mediaId,
                        "removed_collection_ids" => $removedIds,
                        "skipped_collection_ids" => $skippedIds,
                        "removed_count" => 0,
                        "skipped_count" => $skippedCount
                    )
                );
            }
            echo json_encode($info);
        } else {
            if ($removedCount === 1 && $skippedCount === 0) {
                $message = "Media removed from collection";
            } elseif ($skippedCount === 0) {
                $message = "Media removed from " . $removedCount . " collections";
            } else {
                $message = "Media removed from " . $removedCount . " collection(s) (" . $skippedCount . " not found)";
            }

            $info = array(
                "status" => "SUCCESS",
                "message" => $message,
                "data" => array(
                    "media_id" => $mediaId,
                    "removed_collection_ids" => $removedIds,
                    "skipped_collection_ids" => $skippedIds,
                    "removed_count" => $removedCount,
                    "skipped_count" => $skippedCount
                )
            );
            echo json_encode($info);
        }
    } catch (Exception $e) {
        if ($inTransaction) {
            $c->rollback();
        }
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
