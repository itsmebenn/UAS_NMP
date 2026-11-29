<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$noteId = null;
if (isset($_POST['id']) && trim((string) $_POST['id']) !== "") {
    $noteId = (int) $_POST['id'];
} elseif (isset($_POST['note_id']) && trim((string) $_POST['note_id']) !== "") {
    $noteId = (int) $_POST['note_id'];
}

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

if ($notes === "") {
    $info = array(
        "status" => "ERROR",
        "message" => "notes is required and cannot be empty"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

$canLookupById = ($noteId !== null && $noteId > 0);
$canLookupByPair = ($userId !== null && $userId > 0 && $mediaId !== null && $mediaId > 0);

if (!$canLookupById && !$canLookupByPair) {
    $info = array(
        "status" => "ERROR",
        "message" => "Provide note id, or both user_id and media_id"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

try {
    if ($canLookupById && $userId !== null && $userId > 0) {
        $findStmt = $c->prepare("SELECT id FROM personal_notes WHERE id = ? AND user_id = ? LIMIT 1");
        $findStmt->bind_param("ii", $noteId, $userId);
    } elseif ($canLookupById) {
        $findStmt = $c->prepare("SELECT id FROM personal_notes WHERE id = ? LIMIT 1");
        $findStmt->bind_param("i", $noteId);
    } else {
        $findStmt = $c->prepare(
            "SELECT id
             FROM personal_notes
             WHERE user_id = ? AND media_id = ?
             ORDER BY updated_at DESC, id DESC
             LIMIT 1"
        );
        $findStmt->bind_param("ii", $userId, $mediaId);
    }

    $findStmt->execute();
    $findResult = $findStmt->get_result();

    if ($findResult->num_rows === 0) {
        $info = array(
            "status" => "ERROR",
            "message" => "Note not found"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }

    $targetId = (int) $findResult->fetch_assoc()["id"];

    $updateStmt = $c->prepare("UPDATE personal_notes SET notes = ? WHERE id = ?");
    $updateStmt->bind_param("si", $notes, $targetId);
    $updateStmt->execute();

    $fetchStmt = $c->prepare(
        "SELECT id, user_id, media_id, notes, created_at, updated_at
         FROM personal_notes
         WHERE id = ?
         LIMIT 1"
    );
    $fetchStmt->bind_param("i", $targetId);
    $fetchStmt->execute();
    $row = $fetchStmt->get_result()->fetch_assoc();
    $row["id"] = (int) $row["id"];
    $row["user_id"] = (int) $row["user_id"];
    $row["media_id"] = (int) $row["media_id"];

    $info = array(
        "status" => "SUCCESS",
        "message" => "Note updated",
        "data" => $row
    );
    echo json_encode($info);
} catch (Exception $e) {
    $info = array(
        "status" => "ERROR",
        "message" => "Failed to update note: " . $e->getMessage()
    );
    echo json_encode($info);
}

$koneksi->close();
?>
