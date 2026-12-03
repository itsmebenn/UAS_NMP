<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$userId = null;
if (isset($_REQUEST['user_id']) && trim((string) $_REQUEST['user_id']) !== "") {
    $userId = (int) $_REQUEST['user_id'];
} elseif (isset($_REQUEST['id_user']) && trim((string) $_REQUEST['id_user']) !== "") {
    $userId = (int) $_REQUEST['id_user'];
} elseif (isset($_REQUEST['id']) && trim((string) $_REQUEST['id']) !== "") {
    $userId = (int) $_REQUEST['id'];
}

$uname = (isset($_REQUEST['username']) && trim((string) $_REQUEST['username']) !== "") ? trim((string) $_REQUEST['username']) : null;
$email = (isset($_REQUEST['email']) && trim((string) $_REQUEST['email']) !== "") ? trim((string) $_REQUEST['email']) : null;

if (($userId === null || $userId <= 0) && $uname === null && $email === null) {
    $info = array(
        "status" => "ERROR",
        "message" => "user_id (or username/email) is required"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

try {
    $sql = "SELECT u.id, u.username, u.name, u.email, u.avatar_url, u.bio,
                   u.show_wishlist, u.show_in_progress, u.show_completed, u.created_at,
                   (SELECT COUNT(*) FROM followers f WHERE f.id_user2 = u.id) AS followers_count,
                   (SELECT COUNT(*) FROM followers f WHERE f.id_user1 = u.id) AS following_count,
                   (SELECT COUNT(*) FROM reviews r WHERE r.id_user = u.id) AS reviews_count,
                   (SELECT COUNT(*) FROM collections col WHERE col.user_id = u.id) AS collections_count,
                   ((SELECT COUNT(*) FROM collections col WHERE col.user_id = u.id AND col.visibility = 'public')
                    + IF(u.show_wishlist = 1, 1, 0)
                    + IF(u.show_in_progress = 1, 1, 0)
                    + IF(u.show_completed = 1, 1, 0)) AS public_collections_count,
                   (SELECT COUNT(*) FROM shelf s WHERE s.id_user = u.id) AS shelf_count
            FROM users u";

    if ($userId !== null && $userId > 0) {
        $sql .= " WHERE u.id = ? LIMIT 1";
        $stmt = $c->prepare($sql);
        $stmt->bind_param("i", $userId);
    } elseif ($uname !== null) {
        $sql .= " WHERE u.username = ? LIMIT 1";
        $stmt = $c->prepare($sql);
        $stmt->bind_param("s", $uname);
    } else {
        $sql .= " WHERE u.email = ? LIMIT 1";
        $stmt = $c->prepare($sql);
        $stmt->bind_param("s", $email);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $user["id"] = (int) $user["id"];
        $user["avatar_url"] = $koneksi->resolveAvatarUrl($user["avatar_url"], $user["name"]);
        $user["show_wishlist"] = (bool) $user["show_wishlist"];
        $user["show_in_progress"] = (bool) $user["show_in_progress"];
        $user["show_completed"] = (bool) $user["show_completed"];
        $user["followers_count"] = (int) $user["followers_count"];
        $user["following_count"] = (int) $user["following_count"];
        $user["reviews_count"] = (int) $user["reviews_count"];
        $user["collections_count"] = (int) $user["collections_count"];
        $user["public_collections_count"] = (int) $user["public_collections_count"];
        $user["shelf_count"] = (int) $user["shelf_count"];

        $info = array(
            "status" => "SUCCESS",
            "data" => $user
        );
        echo json_encode($info);
    } else {
        $info = array(
            "status" => "ERROR",
            "message" => "User not found"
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
