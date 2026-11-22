<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
error_reporting(0);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$servername = "localhost";
$username = "hybrid_160424057";
$password = "ubaya";
$dbname = "hybrid_160424057"; // ganti ke "omnishelf_db" jika menggunakan database lokal

try {
    $c = new mysqli($servername, $username, $password, $dbname);
    $c->set_charset("utf8mb4");
} catch (Exception $e) {
    $info = array(
        "status" => "ERROR",
        "message" => "Connection failed: " . $e->getMessage()
    );
    echo json_encode($info);
    die();
}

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
    $avatarUrl = (isset($_POST['avatar_url']) && trim($_POST['avatar_url']) !== "") ? trim($_POST['avatar_url']) : null;
    $bio = (isset($_POST['bio']) && trim($_POST['bio']) !== "") ? trim($_POST['bio']) : null;

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $info = array(
            "status" => "ERROR",
            "message" => "Invalid email format"
        );
        echo json_encode($info);
        $c->close();
        die();
    }

    // Pastikan preferences selalu tersimpan sebagai JSON string (kolom NOT NULL)
    if (isset($_POST['preferences'])) {
        if (is_array($_POST['preferences'])) {
            $preferencesJson = json_encode($_POST['preferences']);
        } else {
            $rawPref = trim($_POST['preferences']);
            if ($rawPref === "") {
                $preferencesJson = "{}";
            } else {
                json_decode($rawPref);
                $preferencesJson = (json_last_error() === JSON_ERROR_NONE) ? $rawPref : json_encode($rawPref);
            }
        }
    } else {
        $preferencesJson = "{}";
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
            $c->close();
            die();
        }

        $hashedPassword = password_hash($passInput, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (username, password, name, email, avatar_url, bio, preferences)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $c->prepare($sql);
        $stmt->bind_param("sssssss", $uname, $hashedPassword, $name, $email, $avatarUrl, $bio, $preferencesJson);
        $stmt->execute();

        $newId = (int) $c->insert_id;
        $decodedPref = json_decode($preferencesJson, true);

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
                "preferences" => (json_last_error() === JSON_ERROR_NONE) ? $decodedPref : $preferencesJson,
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

$c->close();
?>
