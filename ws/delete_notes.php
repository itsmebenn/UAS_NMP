<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$noteId = null;
if (isset($_REQUEST['id']) && trim((string) $_REQUEST['id']) !== "") {
    $noteId = (int) $_REQUEST['id'];
} elseif (isset($_REQUEST['note_id']) && trim((string) $_REQUEST['note_id']) !== "") {
    $noteId = (int) $_REQUEST['note_id'];
}

$userId = null;
if (isset($_REQUEST['user_id']) && trim((string) $_REQUEST['user_id']) !== "") {
    $userId = (int) $_REQUEST['user_id'];
} elseif (isset($_REQUEST['id_user']) && trim((string) $_REQUEST['id_user']) !== "") {
    $userId = (int) $_REQUEST['id_user'];
}

$mediaId = null;
if (isset($_REQUEST['media_id']) && trim((string) $_REQUEST['media_id']) !== "") {
    $mediaId = (int) $_REQUEST['media_id'];
} elseif (isset($_REQUEST['id_media']) && trim((string) $_REQUEST['id_media']) !== "") {
    $mediaId = (int) $_REQUEST['id_media'];
}

$canLookupById = ($noteId !== null && $noteId > 0);
$canLookupByPair = ($userId !== null && $userId > 0 && $mediaId !== null && $mediaId > 0);

if (!$canLookupById && !$canLookupByPair) {
    echo json_encode(array(
        "status" => "ERROR",
        "message" => "Provide note id, or both user_id and media_id"
    ));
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
        echo json_encode(array(
            "status" => "ERROR",
            "message" => "Note not found"
        ));
        $koneksi->close();
        die();
    }

    $targetId = (int) $findResult->fetch_assoc()["id"];

    $delStmt = $c->prepare("DELETE FROM personal_notes WHERE id = ?");
    $delStmt->bind_param("i", $targetId);
    $delStmt->execute();

    echo json_encode(array(
        "status" => "SUCCESS",
        "message" => "Note deleted"
    ));
} catch (Exception $e) {
    echo json_encode(array(
        "status" => "ERROR",
        "message" => "Failed to delete note: " . $e->getMessage()
    ));
}

$koneksi->close();
?>
