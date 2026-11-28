<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$collectionId = null;
if (isset($_POST['id']) && trim((string) $_POST['id']) !== "") {
    $collectionId = (int) $_POST['id'];
} elseif (isset($_POST['collection_id']) && trim((string) $_POST['collection_id']) !== "") {
    $collectionId = (int) $_POST['collection_id'];
}

$userId = null;
if (isset($_POST['user_id']) && trim((string) $_POST['user_id']) !== "") {
    $userId = (int) $_POST['user_id'];
} elseif (isset($_POST['id_user']) && trim((string) $_POST['id_user']) !== "") {
    $userId = (int) $_POST['id_user'];
}

$hasName = array_key_exists('name', $_POST);
$hasDescription = array_key_exists('description', $_POST);
$hasVisibility = isset($_POST['visibility']) && trim((string) $_POST['visibility']) !== "";

if ($collectionId === null || $collectionId <= 0) {
    $info = array(
        "status" => "ERROR",
        "message" => "id (or collection_id) is required"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

if (!$hasName && !$hasDescription && !$hasVisibility) {
    $info = array(
        "status" => "ERROR",
        "message" => "At least one of name, description, or visibility is required"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

if ($hasName && trim((string) $_POST['name']) === "") {
    $info = array(
        "status" => "ERROR",
        "message" => "name cannot be empty"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

if ($hasVisibility) {
    $newVisibility = strtolower(trim((string) $_POST['visibility']));
    $allowedVisibility = array("public", "private");
    if (!in_array($newVisibility, $allowedVisibility, true)) {
        $info = array(
            "status" => "ERROR",
            "message" => "Invalid visibility. Allowed values: public, private"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }
}

try {
    if ($userId !== null && $userId > 0) {
        $findStmt = $c->prepare("SELECT id, name, description, user_id, visibility FROM collections WHERE id = ? AND user_id = ? LIMIT 1");
        $findStmt->bind_param("ii", $collectionId, $userId);
    } else {
        $findStmt = $c->prepare("SELECT id, name, description, user_id, visibility FROM collections WHERE id = ? LIMIT 1");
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

    $existing = $findResult->fetch_assoc();
    $finalName = $hasName ? trim((string) $_POST['name']) : $existing["name"];
    if ($hasDescription) {
        $trimmedDesc = trim((string) $_POST['description']);
        $finalDescription = ($trimmedDesc !== "") ? $trimmedDesc : null;
    } else {
        $finalDescription = $existing["description"];
    }
    $finalVisibility = $hasVisibility ? $newVisibility : $existing["visibility"];

    $sql = "UPDATE collections SET name = ?, description = ?, visibility = ? WHERE id = ?";
    $stmt = $c->prepare($sql);
    $stmt->bind_param("sssi", $finalName, $finalDescription, $finalVisibility, $collectionId);
    $stmt->execute();

    $info = array(
        "status" => "SUCCESS",
        "message" => "Collection updated",
        "data" => array(
            "id" => (int) $existing["id"],
            "name" => $finalName,
            "description" => $finalDescription,
            "user_id" => (int) $existing["user_id"],
            "visibility" => $finalVisibility
        )
    );
    echo json_encode($info);
} catch (Exception $e) {
    $info = array(
        "status" => "ERROR",
        "message" => "Failed to update collection: " . $e->getMessage()
    );
    echo json_encode($info);
}

$koneksi->close();
?>
