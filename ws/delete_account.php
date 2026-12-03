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

$hasUserLookup = ($userId !== null && $userId > 0) || ($identifier !== null);

if (!$hasUserLookup) {
    echo json_encode(array(
        "status" => "ERROR",
        "message" => "user_id (or username/email) is required"
    ));
    $koneksi->close();
    die();
}

$hasPassword = array_key_exists('password', $_POST);
$password = $hasPassword ? (string) $_POST['password'] : "";

$inTransaction = false;
try {
    if ($userId !== null && $userId > 0) {
        $findStmt = $c->prepare("SELECT id, password FROM users WHERE id = ? LIMIT 1");
        $findStmt->bind_param("i", $userId);
    } else {
        $findStmt = $c->prepare("SELECT id, password FROM users WHERE username = ? OR email = ? LIMIT 1");
        $findStmt->bind_param("ss", $identifier, $identifier);
    }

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

    $user = $findResult->fetch_assoc();
    $targetId = (int) $user["id"];

    // Jika parameter password dikirim, verifikasi terlebih dahulu sebelum menghapus akun
    if ($hasPassword) {
        $isValid = ($password !== "") && (password_verify($password, $user["password"]) || $password === $user["password"]);
        if (!$isValid) {
            echo json_encode(array(
                "status" => "ERROR",
                "message" => "Password is incorrect"
            ));
            $koneksi->close();
            die();
        }
    }

    // Kumpulkan seluruh id_media yang pernah di-review user agar rating media tetap sinkron setelah cascade delete
    $mediaStmt = $c->prepare("SELECT DISTINCT id_media FROM reviews WHERE id_user = ?");
    $mediaStmt->bind_param("i", $targetId);
    $mediaStmt->execute();
    $mediaRes = $mediaStmt->get_result();

    $reviewedMediaIds = array();
    while ($mRow = $mediaRes->fetch_assoc()) {
        $reviewedMediaIds[] = (int) $mRow["id_media"];
    }

    $c->begin_transaction();
    $inTransaction = true;

    // Menghapus user; tabel turunan (followers, reviews, shelf, collections, collection_items, personal_notes, activities) terhapus via ON DELETE CASCADE
    $delStmt = $c->prepare("DELETE FROM users WHERE id = ?");
    $delStmt->bind_param("i", $targetId);
    $delStmt->execute();

    // Sinkronisasi rating_sum, rating_count, dan avg_rating untuk media yang terdampak
    if (count($reviewedMediaIds) > 0) {
        $syncSql = "UPDATE media_items
                    SET rating_sum = (SELECT COALESCE(SUM(rating), 0) FROM reviews WHERE id_media = ?),
                        rating_count = (SELECT COUNT(*) FROM reviews WHERE id_media = ?),
                        avg_rating = COALESCE((SELECT ROUND(AVG(rating), 2) FROM reviews WHERE id_media = ?), 0.00)
                    WHERE id = ?";
        $syncStmt = $c->prepare($syncSql);
        foreach ($reviewedMediaIds as $mid) {
            $syncStmt->bind_param("iiii", $mid, $mid, $mid, $mid);
            $syncStmt->execute();
        }
    }

    $c->commit();
    $inTransaction = false;

    // Bersihkan file avatar lokal milik user jika ada
    $localAvatarPath = __DIR__ . '/assets/profile/' . $targetId . '.jpg';
    if (is_file($localAvatarPath)) {
        @unlink($localAvatarPath);
    }

    echo json_encode(array(
        "status" => "SUCCESS",
        "message" => "Account deleted"
    ));
} catch (Exception $e) {
    if ($inTransaction) {
        $c->rollback();
    }
    echo json_encode(array(
        "status" => "ERROR",
        "message" => "Failed to delete account: " . $e->getMessage()
    ));
}

$koneksi->close();
?>
