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

$name = isset($_POST['name']) ? trim((string) $_POST['name']) : "";
$description = (isset($_POST['description']) && trim((string) $_POST['description']) !== "") ? trim((string) $_POST['description']) : null;
$visibility = (isset($_POST['visibility']) && trim((string) $_POST['visibility']) !== "") ? strtolower(trim((string) $_POST['visibility'])) : "private";

if ($userId !== null && $userId > 0 && $name !== "") {
    $allowedVisibility = array("public", "private");
    if (!in_array($visibility, $allowedVisibility, true)) {
        $info = array(
            "status" => "ERROR",
            "message" => "Invalid visibility. Allowed values: public, private"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }

    try {
        $sql = "INSERT INTO collections (name, description, user_id, visibility) VALUES (?, ?, ?, ?)";
        $stmt = $c->prepare($sql);
        $stmt->bind_param("ssis", $name, $description, $userId, $visibility);
        $stmt->execute();

        $newId = (int) $c->insert_id;

        $info = array(
            "status" => "SUCCESS",
            "message" => "Collection created",
            "data" => array(
                "id" => $newId,
                "name" => $name,
                "description" => $description,
                "user_id" => $userId,
                "visibility" => $visibility,
                "item_count" => 0,
                "items" => array()
            )
        );
        echo json_encode($info);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1452) {
            $message = "Invalid user_id";
        } else {
            $message = "Failed to create collection: " . $e->getMessage();
        }
        $info = array(
            "status" => "ERROR",
            "message" => $message
        );
        echo json_encode($info);
    }
} else {
    $info = array(
        "status" => "ERROR",
        "message" => "user_id and name are required"
    );
    echo json_encode($info);
}

$koneksi->close();
?>
