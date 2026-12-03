<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

try {
    $id = null;
    if (isset($_REQUEST['id']) && trim((string) $_REQUEST['id']) !== "") {
        $id = (int) $_REQUEST['id'];
    } elseif (isset($_REQUEST['user_id']) && trim((string) $_REQUEST['user_id']) !== "") {
        $id = (int) $_REQUEST['user_id'];
    } elseif (isset($_REQUEST['id_user']) && trim((string) $_REQUEST['id_user']) !== "") {
        $id = (int) $_REQUEST['id_user'];
    }

    $uname = (isset($_REQUEST['username']) && trim((string) $_REQUEST['username']) !== "") ? trim((string) $_REQUEST['username']) : null;
    $search = (isset($_REQUEST['search']) && trim((string) $_REQUEST['search']) !== "") ? trim((string) $_REQUEST['search']) : null;
    $sortBy = isset($_REQUEST['sort_by']) ? strtolower(trim((string) $_REQUEST['sort_by'])) : null;
    $direction = isset($_REQUEST['direction']) ? strtolower(trim((string) $_REQUEST['direction'])) : null;
    $limit = (isset($_REQUEST['limit']) && trim((string) $_REQUEST['limit']) !== "") ? (int) $_REQUEST['limit'] : null;

    $sql = "SELECT u.id, u.username, u.name, u.avatar_url, u.bio,
                   u.show_wishlist, u.show_in_progress, u.show_completed,
                   (SELECT COUNT(*) FROM followers f WHERE f.id_user2 = u.id) AS followers_count,
                   (SELECT COUNT(*) FROM followers f WHERE f.id_user1 = u.id) AS following_count,
                   (SELECT COUNT(*) FROM reviews r WHERE r.id_user = u.id) AS reviews_count,
                   ((SELECT COUNT(*) FROM collections col WHERE col.user_id = u.id AND col.visibility = 'public')
                    + IF(u.show_wishlist = 1, 1, 0)
                    + IF(u.show_in_progress = 1, 1, 0)
                    + IF(u.show_completed = 1, 1, 0)) AS public_collections_count
            FROM users u";

    $conditions = array();
    $params = array();
    $types = "";

    if ($id !== null && $id > 0) {
        $conditions[] = "u.id = ?";
        $params[] = $id;
        $types .= "i";
    } elseif ($uname !== null) {
        $conditions[] = "u.username = ?";
        $params[] = $uname;
        $types .= "s";
    } elseif ($search !== null) {
        $conditions[] = "(u.username LIKE ? OR u.name LIKE ?)";
        $likeSearch = "%" . $search . "%";
        $params[] = $likeSearch;
        $params[] = $likeSearch;
        $types .= "ss";
    }

    if (count($conditions) > 0) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $sortMap = array(
        "id" => "u.id",
        "name" => "u.name",
        "username" => "u.username",
        "followers_count" => "followers_count",
        "reviews_count" => "reviews_count"
    );
    $orderCol = isset($sortMap[$sortBy]) ? $sortMap[$sortBy] : "u.id";
    if ($direction === "descending" || $direction === "desc") {
        $orderDir = "DESC";
    } elseif ($direction === "ascending" || $direction === "asc") {
        $orderDir = "ASC";
    } else {
        $orderDir = in_array($orderCol, array("u.id", "u.name", "u.username"), true) ? "ASC" : "DESC";
    }
    $tieBreaker = ($orderCol === "u.id") ? "" : ", u.id ASC";

    $sql .= " ORDER BY " . $orderCol . " " . $orderDir . $tieBreaker;

    if ($limit !== null && $limit > 0) {
        $sql .= " LIMIT ?";
        $params[] = $limit;
        $types .= "i";
    }

    $stmt = $c->prepare($sql);
    if (count($params) > 0) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $array = array();
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $row["id"] = (int) $row["id"];
            $row["avatar_url"] = $koneksi->resolveAvatarUrl($row["avatar_url"], $row["name"]);
            $row["show_wishlist"] = (bool) $row["show_wishlist"];
            $row["show_in_progress"] = (bool) $row["show_in_progress"];
            $row["show_completed"] = (bool) $row["show_completed"];
            $row["followers_count"] = (int) $row["followers_count"];
            $row["following_count"] = (int) $row["following_count"];
            $row["reviews_count"] = (int) $row["reviews_count"];
            $row["public_collections_count"] = (int) $row["public_collections_count"];

            $array[] = $row;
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
