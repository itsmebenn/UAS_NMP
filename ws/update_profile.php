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
    $info = array(
        "status" => "ERROR",
        "message" => "user_id is required"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

$hasUsername = array_key_exists('username', $_POST);
$hasName = array_key_exists('name', $_POST);
$hasEmail = array_key_exists('email', $_POST);
$hasAvatarBase64 = array_key_exists('avatar_base64', $_POST);
$hasAvatarUrl = array_key_exists('avatar_url', $_POST);
$hasBio = array_key_exists('bio', $_POST);
$hasShowWishlist = array_key_exists('show_wishlist', $_POST);
$hasShowInProgress = array_key_exists('show_in_progress', $_POST);
$hasShowCompleted = array_key_exists('show_completed', $_POST);

if (
    !$hasUsername && !$hasName && !$hasEmail && !$hasAvatarBase64 && !$hasAvatarUrl &&
    !$hasBio && !$hasShowWishlist && !$hasShowInProgress && !$hasShowCompleted
) {
    $info = array(
        "status" => "ERROR",
        "message" => "At least one field to update is required"
    );
    echo json_encode($info);
    $koneksi->close();
    die();
}

function parseBoolFlag($rawValue)
{
    $val = strtolower(trim((string) $rawValue));
    if ($val === "1" || $val === "true") {
        return 1;
    }
    if ($val === "0" || $val === "false") {
        return 0;
    }
    return null;
}

if ($hasUsername && trim((string) $_POST['username']) === "") {
    echo json_encode(array("status" => "ERROR", "message" => "username cannot be empty"));
    $koneksi->close();
    die();
}

if ($hasName && trim((string) $_POST['name']) === "") {
    echo json_encode(array("status" => "ERROR", "message" => "name cannot be empty"));
    $koneksi->close();
    die();
}

if ($hasEmail) {
    $emailCheck = trim((string) $_POST['email']);
    if ($emailCheck === "" || !filter_var($emailCheck, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(array("status" => "ERROR", "message" => "Invalid email format"));
        $koneksi->close();
        die();
    }
}

$parsedShowWishlist = null;
if ($hasShowWishlist) {
    $parsedShowWishlist = parseBoolFlag($_POST['show_wishlist']);
    if ($parsedShowWishlist === null) {
        echo json_encode(array("status" => "ERROR", "message" => "Invalid show_wishlist. Allowed values: true, false, 1, 0"));
        $koneksi->close();
        die();
    }
}

$parsedShowInProgress = null;
if ($hasShowInProgress) {
    $parsedShowInProgress = parseBoolFlag($_POST['show_in_progress']);
    if ($parsedShowInProgress === null) {
        echo json_encode(array("status" => "ERROR", "message" => "Invalid show_in_progress. Allowed values: true, false, 1, 0"));
        $koneksi->close();
        die();
    }
}

$parsedShowCompleted = null;
if ($hasShowCompleted) {
    $parsedShowCompleted = parseBoolFlag($_POST['show_completed']);
    if ($parsedShowCompleted === null) {
        echo json_encode(array("status" => "ERROR", "message" => "Invalid show_completed. Allowed values: true, false, 1, 0"));
        $koneksi->close();
        die();
    }
}

// Validasi awal avatar_base64 / avatar_url sebelum menyentuh file/DB
$avatarBinary = null;
$newAvatarUrl = null;
$resetAvatar = false;

$rawBase64 = $hasAvatarBase64 ? trim((string) $_POST['avatar_base64']) : "";
$rawAvatarUrl = $hasAvatarUrl ? trim((string) $_POST['avatar_url']) : "";

if ($rawBase64 !== "") {
    $cleanBase64 = preg_replace('#^data:image/[a-zA-Z0-9.+-]+;base64,#i', '', $rawBase64);
    // Bersihkan newline dari Android Base64.DEFAULT dan kembalikan spasi hasil form-urlencoded ke '+'
    $cleanBase64 = str_replace(array("\r", "\n", " "), array("", "", "+"), $cleanBase64);
    $decoded = base64_decode($cleanBase64, true);

    if ($decoded === false || strlen($decoded) === 0) {
        echo json_encode(array("status" => "ERROR", "message" => "Invalid avatar_base64 encoding"));
        $koneksi->close();
        die();
    }

    // Batas ukuran file gambar 5MB
    if (strlen($decoded) > 5 * 1024 * 1024) {
        echo json_encode(array("status" => "ERROR", "message" => "Avatar image is too large (max 5MB)"));
        $koneksi->close();
        die();
    }

    $imageInfo = @getimagesizefromstring($decoded);
    if ($imageInfo === false) {
        echo json_encode(array("status" => "ERROR", "message" => "Invalid avatar image data"));
        $koneksi->close();
        die();
    }

    $avatarBinary = $decoded;
} elseif ($rawAvatarUrl !== "") {
    if (!preg_match('#^https?://#i', $rawAvatarUrl) || !filter_var($rawAvatarUrl, FILTER_VALIDATE_URL)) {
        echo json_encode(array("status" => "ERROR", "message" => "Invalid avatar_url format"));
        $koneksi->close();
        die();
    }
    $newAvatarUrl = $rawAvatarUrl;
} elseif ($hasAvatarBase64 || $hasAvatarUrl) {
    $resetAvatar = true;
}

try {
    $findStmt = $c->prepare(
        "SELECT id, username, name, email, avatar_url, bio, show_wishlist, show_in_progress, show_completed
         FROM users
         WHERE id = ?
         LIMIT 1"
    );
    $findStmt->bind_param("i", $userId);
    $findStmt->execute();
    $findResult = $findStmt->get_result();

    if ($findResult->num_rows === 0) {
        echo json_encode(array("status" => "ERROR", "message" => "User not found"));
        $koneksi->close();
        die();
    }

    $existing = $findResult->fetch_assoc();

    $finalUsername = $hasUsername ? trim((string) $_POST['username']) : $existing["username"];
    $finalName = $hasName ? trim((string) $_POST['name']) : $existing["name"];
    $finalEmail = $hasEmail ? trim((string) $_POST['email']) : $existing["email"];

    if ($hasBio) {
        $trimmedBio = trim((string) $_POST['bio']);
        $finalBio = ($trimmedBio !== "") ? $trimmedBio : null;
    } else {
        $finalBio = $existing["bio"];
    }

    $finalShowWishlist = $hasShowWishlist ? $parsedShowWishlist : (int) $existing["show_wishlist"];
    $finalShowInProgress = $hasShowInProgress ? $parsedShowInProgress : (int) $existing["show_in_progress"];
    $finalShowCompleted = $hasShowCompleted ? $parsedShowCompleted : (int) $existing["show_completed"];

    // Cek duplikasi username / email milik user lain sebelum menulis file avatar
    if ($hasUsername || $hasEmail) {
        $dupStmt = $c->prepare(
            "SELECT username, email
             FROM users
             WHERE (username = ? OR email = ?) AND id != ?
             LIMIT 1"
        );
        $dupStmt->bind_param("ssi", $finalUsername, $finalEmail, $userId);
        $dupStmt->execute();
        $dupRes = $dupStmt->get_result();

        if ($dupRes->num_rows > 0) {
            $dupRow = $dupRes->fetch_assoc();
            $msg = (strtolower($dupRow["username"]) === strtolower($finalUsername))
                ? "Username already exists"
                : "Email already exists";
            echo json_encode(array("status" => "ERROR", "message" => $msg));
            $koneksi->close();
            die();
        }
    }

    // Proses penyimpanan / penghapusan file avatar lokal ke assets/profile/{id}.jpg
    $finalAvatar = $existing["avatar_url"];
    $profileDir = __DIR__ . '/assets/profile';
    $avatarFileName = $userId . '.jpg';
    $avatarFilePath = $profileDir . '/' . $avatarFileName;

    if ($avatarBinary !== null) {
        if (!is_dir($profileDir) && !mkdir($profileDir, 0755, true) && !is_dir($profileDir)) {
            echo json_encode(array("status" => "ERROR", "message" => "Failed to create profile asset directory"));
            $koneksi->close();
            die();
        }

        $saved = false;
        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $srcImg = @imagecreatefromstring($avatarBinary);
            if ($srcImg !== false) {
                $width = imagesx($srcImg);
                $height = imagesy($srcImg);
                $dstImg = imagecreatetruecolor($width, $height);
                // Isi background putih agar PNG/WebP transparan tidak menghitam saat disimpan ke JPG
                $white = imagecolorallocate($dstImg, 255, 255, 255);
                imagefilledrectangle($dstImg, 0, 0, $width, $height, $white);
                imagecopy($dstImg, $srcImg, 0, 0, 0, 0, $width, $height);
                $saved = @imagejpeg($dstImg, $avatarFilePath, 85);
                unset($srcImg, $dstImg);
            }
        }

        if (!$saved) {
            $saved = (@file_put_contents($avatarFilePath, $avatarBinary) !== false);
        }

        if (!$saved) {
            echo json_encode(array("status" => "ERROR", "message" => "Failed to save avatar image"));
            $koneksi->close();
            die();
        }

        $finalAvatar = 'omnishelf/assets/profile/' . $avatarFileName;
    } elseif ($newAvatarUrl !== null) {
        if (is_file($avatarFilePath)) {
            @unlink($avatarFilePath);
        }
        $finalAvatar = $newAvatarUrl;
    } elseif ($resetAvatar) {
        if (is_file($avatarFilePath)) {
            @unlink($avatarFilePath);
        }
        $finalAvatar = null;
    }

    $sql = "UPDATE users
            SET username = ?, name = ?, email = ?, avatar_url = ?, bio = ?,
                show_wishlist = ?, show_in_progress = ?, show_completed = ?
            WHERE id = ?";
    $stmt = $c->prepare($sql);
    $stmt->bind_param(
        "sssssiiii",
        $finalUsername,
        $finalName,
        $finalEmail,
        $finalAvatar,
        $finalBio,
        $finalShowWishlist,
        $finalShowInProgress,
        $finalShowCompleted,
        $userId
    );
    $stmt->execute();

    $info = array(
        "status" => "SUCCESS",
        "message" => "Profile updated",
        "data" => array(
            "id" => $userId,
            "username" => $finalUsername,
            "name" => $finalName,
            "email" => $finalEmail,
            "avatar_url" => $koneksi->resolveAvatarUrl($finalAvatar, $finalName),
            "bio" => $finalBio,
            "show_wishlist" => (bool) $finalShowWishlist,
            "show_in_progress" => (bool) $finalShowInProgress,
            "show_completed" => (bool) $finalShowCompleted
        )
    );
    echo json_encode($info);
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() == 1062) {
        $message = "Username or email already exists";
    } else {
        $message = "Failed to update profile: " . $e->getMessage();
    }
    echo json_encode(array("status" => "ERROR", "message" => $message));
}

$koneksi->close();
?>
