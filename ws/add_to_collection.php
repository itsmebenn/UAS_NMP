<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$rawCollections = null;
if (isset($_POST['collection_id'])) {
    $rawCollections = $_POST['collection_id'];
} elseif (isset($_POST['collection_ids'])) {
    $rawCollections = $_POST['collection_ids'];
} elseif (isset($_POST['id_collection'])) {
    $rawCollections = $_POST['id_collection'];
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

if (count($collectionIds) > 0 && $mediaId !== null && $mediaId > 0) {
    $inTransaction = false;
    try {
        $placeholders = implode(", ", array_fill(0, count($collectionIds), "?"));
        $colTypes = str_repeat("i", count($collectionIds));

        // Pastikan seluruh collection_id valid (dan milik user_id jika dikirim)
        if ($userId !== null && $userId > 0) {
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
        } else {
            $colSql = "SELECT id FROM collections WHERE id IN ($placeholders)";
            $colStmt = $c->prepare($colSql);
            $colStmt->bind_param($colTypes, ...$collectionIds);
            $colStmt->execute();
            if ($colStmt->get_result()->num_rows !== count($collectionIds)) {
                $info = array(
                    "status" => "ERROR",
                    "message" => "Invalid collection_id or media_id"
                );
                echo json_encode($info);
                $koneksi->close();
                die();
            }
        }

        // Pastikan media_id valid sebelum INSERT IGNORE
        $mediaStmt = $c->prepare("SELECT id FROM media_items WHERE id = ? LIMIT 1");
        $mediaStmt->bind_param("i", $mediaId);
        $mediaStmt->execute();
        if ($mediaStmt->get_result()->num_rows === 0) {
            $info = array(
                "status" => "ERROR",
                "message" => "Invalid collection_id or media_id"
            );
            echo json_encode($info);
            $koneksi->close();
            die();
        }

        $c->begin_transaction();
        $inTransaction = true;

        $insertStmt = $c->prepare("INSERT IGNORE INTO collection_items (collection_id, media_id) VALUES (?, ?)");
        $touchStmt = $c->prepare("UPDATE collections SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");

        $addedIds = array();
        $skippedIds = array();

        foreach ($collectionIds as $cid) {
            $insertStmt->bind_param("ii", $cid, $mediaId);
            $insertStmt->execute();

            if ($insertStmt->affected_rows > 0) {
                $addedIds[] = $cid;
                $touchStmt->bind_param("i", $cid);
                $touchStmt->execute();
            } else {
                $skippedIds[] = $cid;
            }
        }

        $c->commit();
        $inTransaction = false;

        $addedCount = count($addedIds);
        $skippedCount = count($skippedIds);

        if ($addedCount === 0) {
            if (count($collectionIds) === 1) {
                $info = array(
                    "status" => "ERROR",
                    "message" => "Media is already in collection"
                );
            } else {
                $info = array(
                    "status" => "ERROR",
                    "message" => "Media is already in all specified collections",
                    "data" => array(
                        "media_id" => $mediaId,
                        "added_collection_ids" => $addedIds,
                        "skipped_collection_ids" => $skippedIds,
                        "added_count" => 0,
                        "skipped_count" => $skippedCount
                    )
                );
            }
            echo json_encode($info);
        } else {
            if ($addedCount === 1 && $skippedCount === 0) {
                $message = "Media added to collection";
            } elseif ($skippedCount === 0) {
                $message = "Media added to " . $addedCount . " collections";
            } else {
                $message = "Media added to " . $addedCount . " collection(s) (" . $skippedCount . " already existed)";
            }

            $info = array(
                "status" => "SUCCESS",
                "message" => $message,
                "data" => array(
                    "media_id" => $mediaId,
                    "added_collection_ids" => $addedIds,
                    "skipped_collection_ids" => $skippedIds,
                    "added_count" => $addedCount,
                    "skipped_count" => $skippedCount
                )
            );
            echo json_encode($info);
        }
    } catch (mysqli_sql_exception $e) {
        if ($inTransaction) {
            $c->rollback();
        }
        $info = array(
            "status" => "ERROR",
            "message" => "Failed to add media to collection: " . $e->getMessage()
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
