<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$userId = null;
if (isset($_POST['user_id']) && trim((string) $_POST['user_id']) !== "") {
    $userId = (int) $_POST['user_id'];
} elseif (isset($_POST['id_user']) && trim((string) $_POST['id_user']) !== "") {
    $userId = (int) $_POST['id_user'];
}

$mediaId = null;
if (isset($_POST['media_id']) && trim((string) $_POST['media_id']) !== "") {
    $mediaId = (int) $_POST['media_id'];
} elseif (isset($_POST['id_media']) && trim((string) $_POST['id_media']) !== "") {
    $mediaId = (int) $_POST['id_media'];
}

if ($userId === null || $userId <= 0 || $mediaId === null || $mediaId <= 0) {
    $info = array(
        "status" => "ERROR",
        "message" => "user_id and media_id are required"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

// Parse collection_id (bisa kosong / uncheck semua, tunggal "1", CSV "1,2,3", JSON array "[1,2,3]", atau array POST)
$rawCollections = null;
if (array_key_exists('collection_id', $_POST)) {
    $rawCollections = $_POST['collection_id'];
} elseif (array_key_exists('collection_ids', $_POST)) {
    $rawCollections = $_POST['collection_ids'];
} elseif (array_key_exists('id_collection', $_POST)) {
    $rawCollections = $_POST['id_collection'];
}

$desiredIds = array();
if ($rawCollections !== null) {
    if (is_array($rawCollections)) {
        $items = $rawCollections;
    } else {
        $rawStr = trim((string) $rawCollections);
        if ($rawStr === "") {
            $items = array();
        } elseif ($rawStr[0] === '[') {
            $decoded = json_decode($rawStr, true);
            if (!is_array($decoded)) {
                $info = array(
                    "status" => "ERROR",
                    "message" => "Invalid collection_id format"
                );
                echo json_encode($info);
                $koneksi->close();
                die();
            }
            $items = $decoded;
        } else {
            $items = explode(",", $rawStr);
        }
    }

    foreach ($items as $item) {
        $token = trim((string) $item);
        if ($token === "") {
            continue;
        }
        if (!ctype_digit($token) || (int) $token <= 0) {
            $info = array(
                "status" => "ERROR",
                "message" => "Invalid collection_id format"
            );
            echo json_encode($info);
            $koneksi->close();
            die();
        }
        $desiredIds[] = (int) $token;
    }
    $desiredIds = array_values(array_unique($desiredIds));
}

$inTransaction = false;
try {
    // Pastikan user_id valid
    $userStmt = $c->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
    $userStmt->bind_param("i", $userId);
    $userStmt->execute();
    if ($userStmt->get_result()->num_rows === 0) {
        $info = array(
            "status" => "ERROR",
            "message" => "User not found"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }

    // Pastikan media_id valid
    $mediaStmt = $c->prepare("SELECT id FROM media_items WHERE id = ? LIMIT 1");
    $mediaStmt->bind_param("i", $mediaId);
    $mediaStmt->execute();
    if ($mediaStmt->get_result()->num_rows === 0) {
        $info = array(
            "status" => "ERROR",
            "message" => "Media not found"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }

    // Pastikan seluruh collection_id tujuan valid dan milik user_id
    if (count($desiredIds) > 0) {
        $placeholders = implode(", ", array_fill(0, count($desiredIds), "?"));
        $colTypes = str_repeat("i", count($desiredIds));
        $ownerSql = "SELECT id FROM collections WHERE id IN ($placeholders) AND user_id = ?";
        $ownerStmt = $c->prepare($ownerSql);
        $ownerParams = array_merge($desiredIds, array($userId));
        $ownerStmt->bind_param($colTypes . "i", ...$ownerParams);
        $ownerStmt->execute();
        if ($ownerStmt->get_result()->num_rows !== count($desiredIds)) {
            $info = array(
                "status" => "ERROR",
                "message" => "Collection not found or access denied"
            );
            echo json_encode($info);
            $koneksi->close();
            die();
        }
    }

    // Ambil daftar koleksi milik user_id yang saat ini sudah berisi media_id
    $existingStmt = $c->prepare(
        "SELECT ci.collection_id
         FROM collection_items ci
         JOIN collections col ON ci.collection_id = col.id
         WHERE col.user_id = ? AND ci.media_id = ?
         ORDER BY ci.collection_id ASC"
    );
    $existingStmt->bind_param("ii", $userId, $mediaId);
    $existingStmt->execute();
    $existingRes = $existingStmt->get_result();

    $existingIds = array();
    while ($row = $existingRes->fetch_assoc()) {
        $existingIds[] = (int) $row["collection_id"];
    }

    // Hitung diff: tambah yang baru dicentang, hapus yang di-uncheck, biarkan yang tetap
    $toAdd = array_values(array_diff($desiredIds, $existingIds));
    $toRemove = array_values(array_diff($existingIds, $desiredIds));
    $unchanged = array_values(array_intersect($desiredIds, $existingIds));

    if (count($toAdd) > 0 || count($toRemove) > 0) {
        $c->begin_transaction();
        $inTransaction = true;

        $touchStmt = $c->prepare("UPDATE collections SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");

        if (count($toAdd) > 0) {
            $insertStmt = $c->prepare("INSERT IGNORE INTO collection_items (collection_id, media_id) VALUES (?, ?)");
            foreach ($toAdd as $cid) {
                $insertStmt->bind_param("ii", $cid, $mediaId);
                $insertStmt->execute();
                if ($insertStmt->affected_rows > 0) {
                    $touchStmt->bind_param("i", $cid);
                    $touchStmt->execute();
                }
            }
        }

        if (count($toRemove) > 0) {
            $deleteStmt = $c->prepare("DELETE FROM collection_items WHERE collection_id = ? AND media_id = ?");
            foreach ($toRemove as $cid) {
                $deleteStmt->bind_param("ii", $cid, $mediaId);
                $deleteStmt->execute();
                if ($deleteStmt->affected_rows > 0) {
                    $touchStmt->bind_param("i", $cid);
                    $touchStmt->execute();
                }
            }
        }

        $c->commit();
        $inTransaction = false;
    }

    $addedCount = count($toAdd);
    $removedCount = count($toRemove);
    $message = ($addedCount === 0 && $removedCount === 0)
        ? "No changes made to collection items"
        : "Collection items updated";

    $info = array(
        "status" => "SUCCESS",
        "message" => $message,
        "data" => array(
            "user_id" => $userId,
            "media_id" => $mediaId,
            "collection_ids" => $desiredIds,
            "added_collection_ids" => $toAdd,
            "removed_collection_ids" => $toRemove,
            "unchanged_collection_ids" => $unchanged,
            "added_count" => $addedCount,
            "removed_count" => $removedCount
        )
    );
    echo json_encode($info);
} catch (Exception $e) {
    if ($inTransaction) {
        $c->rollback();
    }
    $info = array(
        "status" => "ERROR",
        "message" => "Failed to update collection items: " . $e->getMessage()
    );
    echo json_encode($info);
}

$koneksi->close();
?>
