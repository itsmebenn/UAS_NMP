<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$myId = null;
if (isset($_POST['my_id']) && trim((string) $_POST['my_id']) !== "") {
    $myId = (int) $_POST['my_id'];
} elseif (isset($_POST['me']) && trim((string) $_POST['me']) !== "") {
    $myId = (int) $_POST['me'];
} elseif (isset($_POST['id_user1']) && trim((string) $_POST['id_user1']) !== "") {
    $myId = (int) $_POST['id_user1'];
}

$otherId = null;
if (isset($_POST['other_id']) && trim((string) $_POST['other_id']) !== "") {
    $otherId = (int) $_POST['other_id'];
} elseif (isset($_POST['other']) && trim((string) $_POST['other']) !== "") {
    $otherId = (int) $_POST['other'];
} elseif (isset($_POST['id_user2']) && trim((string) $_POST['id_user2']) !== "") {
    $otherId = (int) $_POST['id_user2'];
}

$action = isset($_POST['action']) ? strtolower(trim((string) $_POST['action'])) : "";

if ($myId === null || $myId <= 0 || $otherId === null || $otherId <= 0 || $action === "") {
    echo json_encode(array(
        "status" => "ERROR",
        "message" => "my_id, other_id, and action are required"
    ));
    $koneksi->close();
    die();
}

if (!in_array($action, array("follow", "unfollow"), true)) {
    echo json_encode(array(
        "status" => "ERROR",
        "message" => "Invalid action. Allowed values: follow, unfollow"
    ));
    $koneksi->close();
    die();
}

if ($myId === $otherId) {
    echo json_encode(array(
        "status" => "ERROR",
        "message" => "Cannot follow or unfollow yourself"
    ));
    $koneksi->close();
    die();
}

try {
    if ($action === "follow") {
        $stmt = $c->prepare("INSERT INTO followers (id_user1, id_user2) VALUES (?, ?)");
        $stmt->bind_param("ii", $myId, $otherId);
        $stmt->execute();

        $isFollowing = true;
        $message = "Followed successfully";
    } else {
        $stmt = $c->prepare("DELETE FROM followers WHERE id_user1 = ? AND id_user2 = ?");
        $stmt->bind_param("ii", $myId, $otherId);
        $stmt->execute();

        if ($stmt->affected_rows === 0) {
            echo json_encode(array(
                "status" => "ERROR",
                "message" => "You are not following this user"
            ));
            $koneksi->close();
            die();
        }

        $isFollowing = false;
        $message = "Unfollowed successfully";
    }

    // Ambil jumlah followers terbaru milik other_id agar UI bisa langsung update
    $countStmt = $c->prepare("SELECT COUNT(*) AS followers_count FROM followers WHERE id_user2 = ?");
    $countStmt->bind_param("i", $otherId);
    $countStmt->execute();
    $followersCount = (int) $countStmt->get_result()->fetch_assoc()["followers_count"];

    echo json_encode(array(
        "status" => "SUCCESS",
        "message" => $message,
        "data" => array(
            "my_id" => $myId,
            "other_id" => $otherId,
            "is_following" => $isFollowing,
            "other_followers_count" => $followersCount
        )
    ));
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() == 1062) {
        $errMsg = "Already following this user";
    } elseif ($e->getCode() == 1452) {
        $errMsg = "Invalid my_id or other_id";
    } else {
        $errMsg = "Failed to process follow action: " . $e->getMessage();
    }
    echo json_encode(array(
        "status" => "ERROR",
        "message" => $errMsg
    ));
}

$koneksi->close();
?>