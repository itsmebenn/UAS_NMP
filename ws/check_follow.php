<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$me = null;
if (isset($_REQUEST['me']) && trim((string) $_REQUEST['me']) !== "") {
    $me = (int) $_REQUEST['me'];
} elseif (isset($_REQUEST['id_user1']) && trim((string) $_REQUEST['id_user1']) !== "") {
    $me = (int) $_REQUEST['id_user1'];
} elseif (isset($_REQUEST['follower_id']) && trim((string) $_REQUEST['follower_id']) !== "") {
    $me = (int) $_REQUEST['follower_id'];
} elseif (isset($_REQUEST['user_id']) && trim((string) $_REQUEST['user_id']) !== "") {
    $me = (int) $_REQUEST['user_id'];
}

$other = null;
if (isset($_REQUEST['other']) && trim((string) $_REQUEST['other']) !== "") {
    $other = (int) $_REQUEST['other'];
} elseif (isset($_REQUEST['id_user2']) && trim((string) $_REQUEST['id_user2']) !== "") {
    $other = (int) $_REQUEST['id_user2'];
} elseif (isset($_REQUEST['following_id']) && trim((string) $_REQUEST['following_id']) !== "") {
    $other = (int) $_REQUEST['following_id'];
} elseif (isset($_REQUEST['target_id']) && trim((string) $_REQUEST['target_id']) !== "") {
    $other = (int) $_REQUEST['target_id'];
} elseif (isset($_REQUEST['other_id']) && trim((string) $_REQUEST['other_id']) !== "") {
    $other = (int) $_REQUEST['other_id'];
}

if ($me === null || $me <= 0 || $other === null || $other <= 0) {
    echo json_encode(array(
        "status" => "ERROR",
        "message" => "me and other are required"
    ));
    $koneksi->close();
    die();
}

try {
    $stmt = $c->prepare(
        "SELECT created_at
         FROM followers
         WHERE id_user1 = ? AND id_user2 = ?
         LIMIT 1"
    );
    $stmt->bind_param("ii", $me, $other);
    $stmt->execute();
    $result = $stmt->get_result();

    $isFollowing = false;
    $followedAt = null;
    if ($row = $result->fetch_assoc()) {
        $isFollowing = true;
        $followedAt = $row["created_at"];
    }

    echo json_encode(array(
        "status" => "SUCCESS",
        "data" => array(
            "me" => $me,
            "other" => $other,
            "is_following" => $isFollowing,
            "followed_at" => $followedAt
        )
    ));
} catch (Exception $e) {
    echo json_encode(array(
        "status" => "ERROR",
        "message" => "Query failed: " . $e->getMessage()
    ));
}

$koneksi->close();
?>
