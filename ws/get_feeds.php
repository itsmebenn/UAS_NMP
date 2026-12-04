<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$userId = null;
if (isset($_REQUEST['user_id']) && trim((string) $_REQUEST['user_id']) !== "") {
    $userId = (int) $_REQUEST['user_id'];
} elseif (isset($_REQUEST['id_user']) && trim((string) $_REQUEST['id_user']) !== "") {
    $userId = (int) $_REQUEST['id_user'];
}

if ($userId === null || $userId <= 0) {
    $info = array(
        "status" => "ERROR",
        "message" => "user_id is required"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

try {
    // Filter opsional action_type (single atau multiple, dipisah koma atau array)
    // Nilai valid: wishlist, in_progress, finished, review
    $allowedActions = array("wishlist", "in_progress", "finished", "review");
    $actionTypes = array();
    if (isset($_REQUEST['action_type'])) {
        $rawAction = $_REQUEST['action_type'];
        $actionItems = is_array($rawAction) ? $rawAction : explode(",", (string) $rawAction);
        foreach ($actionItems as $item) {
            $cleaned = strtolower(trim((string) $item));
            if ($cleaned === "completed") {
                $cleaned = "finished";
            }
            if (in_array($cleaned, $allowedActions, true)) {
                $actionTypes[] = $cleaned;
            }
        }
        $actionTypes = array_values(array_unique($actionTypes));
    }

    // Opsional: sertakan aktivitas user sendiri (default false = hanya teman yang di-follow)
    $includeSelf = false;
    if (isset($_REQUEST['include_self'])) {
        $rawSelf = strtolower(trim((string) $_REQUEST['include_self']));
        if ($rawSelf === "true" || $rawSelf === "1") {
            $includeSelf = true;
        }
    }

    $limit = (isset($_REQUEST['limit']) && trim((string) $_REQUEST['limit']) !== "" && (int) $_REQUEST['limit'] > 0)
        ? (int) $_REQUEST['limit']
        : 20;
    $offset = (isset($_REQUEST['offset']) && trim((string) $_REQUEST['offset']) !== "" && (int) $_REQUEST['offset'] >= 0)
        ? (int) $_REQUEST['offset']
        : 0;

    $params = array();
    $types = "";

    if ($includeSelf) {
        $sql = "SELECT a.id, a.user_id, a.media_id, a.action_type, a.created_at,
                       u.username, u.name AS user_name, u.avatar_url,
                       m.title AS media_title, m.type AS media_type, m.creator AS media_creator,
                       m.release_year AS media_year, m.poster_url AS media_poster_url, m.banner_url AS media_banner_url,
                       r.id AS review_id, r.rating, r.comment,
                       my_s.status AS my_shelf_status
                FROM activities a
                JOIN users u ON a.user_id = u.id
                JOIN media_items m ON a.media_id = m.id
                LEFT JOIN reviews r ON a.review_id = r.id
                LEFT JOIN shelf my_s ON my_s.id_user = ? AND my_s.id_media = a.media_id
                WHERE (a.user_id = ? OR EXISTS (
                    SELECT 1 FROM followers f WHERE f.id_user1 = ? AND f.id_user2 = a.user_id
                ))";
        $params[] = $userId;
        $params[] = $userId;
        $params[] = $userId;
        $types .= "iii";
    } else {
        $sql = "SELECT a.id, a.user_id, a.media_id, a.action_type, a.created_at,
                       u.username, u.name AS user_name, u.avatar_url,
                       m.title AS media_title, m.type AS media_type, m.creator AS media_creator,
                       m.release_year AS media_year, m.poster_url AS media_poster_url, m.banner_url AS media_banner_url,
                       r.id AS review_id, r.rating, r.comment,
                       my_s.status AS my_shelf_status
                FROM activities a
                JOIN followers f ON f.id_user2 = a.user_id AND f.id_user1 = ?
                JOIN users u ON a.user_id = u.id
                JOIN media_items m ON a.media_id = m.id
                LEFT JOIN reviews r ON a.review_id = r.id
                LEFT JOIN shelf my_s ON my_s.id_user = ? AND my_s.id_media = a.media_id
                WHERE 1=1";
        $params[] = $userId;
        $params[] = $userId;
        $types .= "ii";
    }

    // Hormati pengaturan privasi shelf (show_wishlist, show_in_progress, show_completed) untuk aktivitas teman
    $sql .= " AND (
        a.user_id = ?
        OR a.action_type = 'review'
        OR (a.action_type = 'wishlist' AND u.show_wishlist = 1)
        OR (a.action_type = 'in_progress' AND u.show_in_progress = 1)
        OR (a.action_type = 'finished' AND u.show_completed = 1)
    )";
    $params[] = $userId;
    $types .= "i";

    if (count($actionTypes) > 0) {
        $placeholders = implode(", ", array_fill(0, count($actionTypes), "?"));
        $sql .= " AND a.action_type IN (" . $placeholders . ")";
        foreach ($actionTypes as $act) {
            $params[] = $act;
            $types .= "s";
        }
    }

    $sql .= " ORDER BY a.created_at DESC, a.id DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";

    $stmt = $c->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $array = array();
    if ($result->num_rows > 0) {
        $stmtCollections = $c->prepare(
            "SELECT ci.collection_id
             FROM collection_items AS ci
             JOIN collections AS col ON ci.collection_id = col.id
             WHERE ci.media_id = ? AND col.user_id = ?
             ORDER BY ci.collection_id ASC"
        );

        while ($row = $result->fetch_assoc()) {
            $mediaId = (int) $row["media_id"];
            $reviewObj = null;
            if ($row["action_type"] === "review" && $row["review_id"] !== null) {
                $reviewObj = array(
                    "id" => (int) $row["review_id"],
                    "rating" => (int) $row["rating"],
                    "comment" => $row["comment"]
                );
            }

            // my_collection_id milik user_id (null jika tidak ada)
            $stmtCollections->bind_param("ii", $mediaId, $userId);
            $stmtCollections->execute();
            $resCol = $stmtCollections->get_result();
            $colIds = array();
            while ($colRow = $resCol->fetch_assoc()) {
                $colIds[] = (int) $colRow["collection_id"];
            }
            $myCollectionId = count($colIds) > 0 ? $colIds : null;

            $array[] = array(
                "id" => (int) $row["id"],
                "action_type" => $row["action_type"],
                "created_at" => $row["created_at"],
                "user" => array(
                    "id" => (int) $row["user_id"],
                    "username" => $row["username"],
                    "name" => $row["user_name"],
                    "avatar_url" => $koneksi->resolveAvatarUrl($row["avatar_url"], $row["user_name"])
                ),
                "media" => array(
                    "id" => $mediaId,
                    "title" => $row["media_title"],
                    "type" => $row["media_type"],
                    "creator" => $row["media_creator"],
                    "release_year" => (int) $row["media_year"],
                    "poster_url" => $koneksi->resolveAssetUrl($row["media_poster_url"], "assets/poster"),
                    "banner_url" => $koneksi->resolveAssetUrl($row["media_banner_url"], "assets/banner")
                ),
                "review" => $reviewObj,
                "my_shelf_status" => $row["my_shelf_status"],
                "my_collection_id" => $myCollectionId
            );
        }

        $info = array(
            "status" => "SUCCESS",
            "data" => $array
        );
        echo json_encode($info);
    } else {
        $info = array(
            "status" => "ERROR",
            "message" => "No data found"
        );
        echo json_encode($info);
    }
} catch (Exception $e) {
    $info = array(
        "status" => "ERROR",
        "message" => "Query failed: " . $e->getMessage()
    );
    echo json_encode($info);
}

$koneksi->close();
?>
