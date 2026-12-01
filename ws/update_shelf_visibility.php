<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$userId = null;
if (isset($_POST['user_id']) && trim((string) $_POST['user_id']) !== "") {
    $userId = (int) $_POST['user_id'];
} elseif (isset($_POST['id_user']) && trim((string) $_POST['id_user']) !== "") {
    $userId = (int) $_POST['id_user'];
} elseif (isset($_POST['id']) && trim((string) $_POST['id']) !== "") {
    $userId = (int) $_POST['id'];
}

if ($userId === null || $userId <= 0) {
    echo json_encode(array(
        "status" => "ERROR",
        "message" => "user_id is required"
    ));
    $koneksi->close();
    die();
}

function parseVisibilityFlag($rawValue)
{
    $val = strtolower(trim((string) $rawValue));
    if ($val === "1" || $val === "true" || $val === "public") {
        return 1;
    }
    if ($val === "0" || $val === "false" || $val === "private") {
        return 0;
    }
    return null;
}

$hasShowWishlist = array_key_exists('show_wishlist', $_POST);
$hasShowInProgress = array_key_exists('show_in_progress', $_POST);
$hasShowFinished = array_key_exists('show_finished', $_POST) || array_key_exists('show_completed', $_POST);

$parsedShowWishlist = null;
$parsedShowInProgress = null;
$parsedShowCompleted = null;

// Mode opsional: kirim status ('wishlist'/'in_progress'/'finished'/'completed') + visibility ('public'/'private'/true/false)
if (isset($_POST['status']) && trim((string) $_POST['status']) !== "" && array_key_exists('visibility', $_POST)) {
    $statusKey = strtolower(trim((string) $_POST['status']));
    $parsedVis = parseVisibilityFlag($_POST['visibility']);
    if ($parsedVis === null) {
        echo json_encode(array(
            "status" => "ERROR",
            "message" => "Invalid visibility. Allowed values: public, private, true, false, 1, 0"
        ));
        $koneksi->close();
        die();
    }

    if ($statusKey === "wishlist") {
        $hasShowWishlist = true;
        $parsedShowWishlist = $parsedVis;
    } elseif ($statusKey === "in_progress") {
        $hasShowInProgress = true;
        $parsedShowInProgress = $parsedVis;
    } elseif ($statusKey === "finished" || $statusKey === "completed") {
        $hasShowFinished = true;
        $parsedShowCompleted = $parsedVis;
    } else {
        echo json_encode(array(
            "status" => "ERROR",
            "message" => "Invalid status. Allowed values: wishlist, in_progress, finished"
        ));
        $koneksi->close();
        die();
    }
}

if (!$hasShowWishlist && !$hasShowInProgress && !$hasShowFinished) {
    echo json_encode(array(
        "status" => "ERROR",
        "message" => "At least one of show_wishlist, show_in_progress, show_finished (or status + visibility) is required"
    ));
    $koneksi->close();
    die();
}

if (array_key_exists('show_wishlist', $_POST)) {
    $parsedShowWishlist = parseVisibilityFlag($_POST['show_wishlist']);
    if ($parsedShowWishlist === null) {
        echo json_encode(array(
            "status" => "ERROR",
            "message" => "Invalid show_wishlist. Allowed values: true, false, 1, 0, public, private"
        ));
        $koneksi->close();
        die();
    }
}

if (array_key_exists('show_in_progress', $_POST)) {
    $parsedShowInProgress = parseVisibilityFlag($_POST['show_in_progress']);
    if ($parsedShowInProgress === null) {
        echo json_encode(array(
            "status" => "ERROR",
            "message" => "Invalid show_in_progress. Allowed values: true, false, 1, 0, public, private"
        ));
        $koneksi->close();
        die();
    }
}

if (array_key_exists('show_finished', $_POST) || array_key_exists('show_completed', $_POST)) {
    $rawFinished = array_key_exists('show_finished', $_POST) ? $_POST['show_finished'] : $_POST['show_completed'];
    $parsedShowCompleted = parseVisibilityFlag($rawFinished);
    if ($parsedShowCompleted === null) {
        echo json_encode(array(
            "status" => "ERROR",
            "message" => "Invalid show_finished. Allowed values: true, false, 1, 0, public, private"
        ));
        $koneksi->close();
        die();
    }
}

try {
    $findStmt = $c->prepare(
        "SELECT id, show_wishlist, show_in_progress, show_completed
         FROM users
         WHERE id = ?
         LIMIT 1"
    );
    $findStmt->bind_param("i", $userId);
    $findStmt->execute();
    $findResult = $findStmt->get_result();

    if ($findResult->num_rows === 0) {
        echo json_encode(array(
            "status" => "ERROR",
            "message" => "User not found"
        ));
        $koneksi->close();
        die();
    }

    $existing = $findResult->fetch_assoc();
    $finalShowWishlist = $hasShowWishlist ? $parsedShowWishlist : (int) $existing["show_wishlist"];
    $finalShowInProgress = $hasShowInProgress ? $parsedShowInProgress : (int) $existing["show_in_progress"];
    $finalShowCompleted = $hasShowFinished ? $parsedShowCompleted : (int) $existing["show_completed"];

    $stmt = $c->prepare(
        "UPDATE users
         SET show_wishlist = ?, show_in_progress = ?, show_completed = ?
         WHERE id = ?"
    );
    $stmt->bind_param("iiii", $finalShowWishlist, $finalShowInProgress, $finalShowCompleted, $userId);
    $stmt->execute();

    $info = array(
        "status" => "SUCCESS",
        "message" => "Shelf visibility updated",
        "data" => array(
            "user_id" => $userId,
            "show_wishlist" => (bool) $finalShowWishlist,
            "show_in_progress" => (bool) $finalShowInProgress,
            "show_completed" => (bool) $finalShowCompleted,
            "show_finished" => (bool) $finalShowCompleted
        )
    );
    echo json_encode($info);
} catch (Exception $e) {
    echo json_encode(array(
        "status" => "ERROR",
        "message" => "Failed to update shelf visibility: " . $e->getMessage()
    ));
}

$koneksi->close();
?>
