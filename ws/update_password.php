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

$identifier = null;
if (isset($_POST['username']) && trim((string) $_POST['username']) !== "") {
    $identifier = trim((string) $_POST['username']);
} elseif (isset($_POST['email']) && trim((string) $_POST['email']) !== "") {
    $identifier = trim((string) $_POST['email']);
}

$oldPassword = isset($_POST['old_password']) ? (string) $_POST['old_password'] : "";
$newPassword = isset($_POST['new_password']) ? (string) $_POST['new_password'] : "";

$hasUserLookup = ($userId !== null && $userId > 0) || ($identifier !== null);

if (!$hasUserLookup || $oldPassword === "" || $newPassword === "") {
    $info = array(
        "status" => "ERROR",
        "message" => "user_id (or username/email), old_password, and new_password are required"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

if (isset($_POST['confirm_password']) && (string) $_POST['confirm_password'] !== $newPassword) {
    $info = array(
        "status" => "ERROR",
        "message" => "New password and confirm password do not match"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

if ($newPassword === $oldPassword) {
    $info = array(
        "status" => "ERROR",
        "message" => "New password must be different from old password"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

try {
    if ($userId !== null && $userId > 0) {
        $stmt = $c->prepare("SELECT id, password FROM users WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $userId);
    } else {
        $stmt = $c->prepare("SELECT id, password FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->bind_param("ss", $identifier, $identifier);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $info = array(
            "status" => "ERROR",
            "message" => "User not found"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }

    $user = $result->fetch_assoc();
    $targetId = (int) $user["id"];

    // Mendukung password yang di-hash dengan password_hash() maupun plain text (untuk data dummy/testing)
    $isOldValid = password_verify($oldPassword, $user["password"]) || $oldPassword === $user["password"];

    if (!$isOldValid) {
        $info = array(
            "status" => "ERROR",
            "message" => "Old password is incorrect"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }

    $newHashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

    $updateStmt = $c->prepare("UPDATE users SET password = ? WHERE id = ?");
    $updateStmt->bind_param("si", $newHashedPassword, $targetId);
    $updateStmt->execute();

    $info = array(
        "status" => "SUCCESS",
        "message" => "Password changed successfully"
    );
    echo json_encode($info);
} catch (Exception $e) {
    $info = array(
        "status" => "ERROR",
        "message" => "Failed to change password: " . $e->getMessage()
    );
    echo json_encode($info);
}

$koneksi->close();
?>
