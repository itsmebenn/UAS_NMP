<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

if (
    isset($_POST['username']) && trim($_POST['username']) !== "" &&
    isset($_POST['password']) && $_POST['password'] !== "" &&
    isset($_POST['name']) && trim($_POST['name']) !== "" &&
    isset($_POST['email']) && trim($_POST['email']) !== ""
) {
    $uname = trim($_POST['username']);
    $passInput = $_POST['password'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    // name for avatar. replace the space with +
    $avatarName = str_replace(" ", "+", $name);
    $avatarUrl = (isset($_POST['avatar_url']) && trim($_POST['avatar_url']) !== "") ? trim($_POST['avatar_url']) : "https://ui-avatars.com/api/?name={$avatarName}&background=1D4ED8&color=fff&size=256&bold=true";
    $bio = (isset($_POST['bio']) && trim($_POST['bio']) !== "") ? trim($_POST['bio']) : null;

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $info = array(
            "status" => "ERROR",
            "message" => "Invalid email format"
        );
        echo json_encode($info);
        $koneksi->close();
        die();
    }

    try {
        // Cek apakah username atau email sudah terdaftar
        $checkSql = "SELECT username, email FROM users WHERE username = ? OR email = ? LIMIT 1";
        $checkStmt = $c->prepare($checkSql);
        $checkStmt->bind_param("ss", $uname, $email);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows > 0) {
            $existing = $checkResult->fetch_assoc();
            $msg = (strtolower($existing["username"]) === strtolower($uname))
                ? "Username already exists"
                : "Email already exists";
            $info = array(
                "status" => "ERROR",
                "message" => $msg
            );
            echo json_encode($info);
            $koneksi->close();
            die();
        }

        $hashedPassword = password_hash($passInput, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (username, password, name, email, avatar_url, bio)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $c->prepare($sql);
        $stmt->bind_param("ssssss", $uname, $hashedPassword, $name, $email, $avatarUrl, $bio);
        $stmt->execute();

        $newId = (int) $c->insert_id;

        $info = array(
            "status" => "SUCCESS",
            "message" => "Registration successful",
            "data" => array(
                "id" => $newId,
                "username" => $uname,
                "name" => $name,
                "email" => $email,
                "avatar_url" => $avatarUrl,
                "bio" => $bio,
                "show_wishlist" => true,
                "show_in_progress" => true,
                "show_completed" => true,
                "followers_count" => 0,
                "following_count" => 0
            )
        );
        echo json_encode($info);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $message = "Username or email already exists";
        } else {
            $message = "Registration failed: " . $e->getMessage();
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
        "message" => "username, password, name, and email are required"
    );
    echo json_encode($info);
}

$koneksi->close();
?>
