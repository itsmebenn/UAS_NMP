<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

$identifier = null;
if (isset($_POST['username']) && trim($_POST['username']) !== "") {
    $identifier = trim($_POST['username']);
} elseif (isset($_POST['email']) && trim($_POST['email']) !== "") {
    $identifier = trim($_POST['email']);
}

if ($identifier !== null && isset($_POST['password']) && $_POST['password'] !== "") {
    $passInput = $_POST['password'];

    try {
        $sql = "SELECT id, username, password, name, avatar_url
                FROM users
                WHERE username = ? OR email = ?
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
                $info = array(
                    "status" => "SUCCESS",
                    "message" => "Login successful",
                    "data" => array(
                        "id" => (int) $user["id"],
                        "username" => $user["username"],
                        "name" => $user["name"],
                        "avatar_url" => $user["avatar_url"]
                    )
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

$koneksi->close();
?>
