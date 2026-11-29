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

$notes = "";
if (isset($_POST['notes'])) {
    $notes = trim((string) $_POST['notes']);
} elseif (isset($_POST['note'])) {
    $notes = trim((string) $_POST['note']);
}

if ($userId !== null && $userId > 0 && $mediaId !== null && $mediaId > 0 && $notes !== "") {
    try {
        $sql = "INSERT INTO personal_notes (user_id, media_id, notes) VALUES (?, ?, ?)";
        $stmt = $c->prepare($sql);
        $stmt->bind_param("iis", $userId, $mediaId, $notes);
        $stmt->execute();

        $newId = (int) $c->insert_id;

        $fetchStmt = $c->prepare(
            "SELECT id, user_id, media_id, notes, created_at, updated_at
             FROM personal_notes
             WHERE id = ?
             LIMIT 1"
        );
        $fetchStmt->bind_param("i", $newId);
        $fetchStmt->execute();
        $row = $fetchStmt->get_result()->fetch_assoc();
        $row["id"] = (int) $row["id"];
        $row["user_id"] = (int) $row["user_id"];
        $row["media_id"] = (int) $row["media_id"];

        $info = array(
            "status" => "SUCCESS",
            "message" => "Note added",
            "data" => $row
        );
        echo json_encode($info);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1452) {
            $message = "Invalid user_id or media_id";
        } else {
            $message = "Failed to add note: " . $e->getMessage();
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
        "message" => "user_id, media_id, and notes are required"
    );
    echo json_encode($info);
}

$koneksi->close();
?>
