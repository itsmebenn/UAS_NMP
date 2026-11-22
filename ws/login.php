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

$identifier = null;
if (isset($_POST['username']) && trim($_POST['username']) !== "") {
    $identifier = trim($_POST['username']);
} elseif (isset($_POST['email']) && trim($_POST['email']) !== "") {
    $identifier = trim($_POST['email']);
}

if ($identifier !== null && isset($_POST['password']) && $_POST['password'] !== "") {
    $passInput = $_POST['password'];

    try {
        $sql = "SELECT u.id, u.username, u.password, u.name, u.email, u.avatar_url, u.bio, u.preferences, u.created_at,
                       (SELECT COUNT(*) FROM followers f WHERE f.id_user2 = u.id) AS followers_count,
                       (SELECT COUNT(*) FROM followers f WHERE f.id_user1 = u.id) AS following_count
                FROM users u
                WHERE u.username = ? OR u.email = ?
                LIMIT 1";
        $stmt = $c->prepare($sql);
        $stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();

            // Mendukung password yang di-hash dengan password_hash() maupun plain text (untuk data dummy/testing)
            $isPasswordValid = password_verify($passInput, $user["password"]) || $passInput === $user["password"];

            if ($isPasswordValid) {
                unset($user["password"]);
                $user["id"] = (int) $user["id"];
                $user["followers_count"] = (int) $user["followers_count"];
                $user["following_count"] = (int) $user["following_count"];

                $decodedPref = json_decode($user["preferences"], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $user["preferences"] = $decodedPref;
                }

                $info = array(
                    "status" => "SUCCESS",
                    "message" => "Login successful",
                    "data" => $user
                );
                echo json_encode($info);
            } else {
                $info = array(
                    "status" => "ERROR",
                    "message" => "Invalid username or password"
                );
                echo json_encode($info);
            }
        } else {
            $info = array(
                "status" => "ERROR",
                "message" => "Invalid username or password"
            );
            echo json_encode($info);
        }
    } catch (Exception $e) {
        $info = array(
            "status" => "ERROR",
            "message" => "Login failed: " . $e->getMessage()
        );
        echo json_encode($info);
    }
} else {
    $info = array(
        "status" => "ERROR",
        "message" => "username and password are required"
    );
    echo json_encode($info);
}

$c->close();
?>
