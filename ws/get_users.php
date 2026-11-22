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

try {
    $id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : null;
    $uname = isset($_REQUEST['username']) ? trim($_REQUEST['username']) : null;

    $sql = "SELECT u.id, u.username, u.name, u.email, u.avatar_url, u.bio, u.preferences, u.created_at,
                   (SELECT COUNT(*) FROM followers f WHERE f.id_user2 = u.id) AS followers_count,
                   (SELECT COUNT(*) FROM followers f WHERE f.id_user1 = u.id) AS following_count
            FROM users u";

    if ($id !== null && $id > 0) {
        $sql .= " WHERE u.id = ?";
        $stmt = $c->prepare($sql);
        $stmt->bind_param("i", $id);
    } elseif ($uname !== null && $uname !== "") {
        $sql .= " WHERE u.username = ?";
        $stmt = $c->prepare($sql);
        $stmt->bind_param("s", $uname);
    } else {
        $stmt = $c->prepare($sql);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $array = array();
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $row["id"] = (int) $row["id"];
            $row["followers_count"] = (int) $row["followers_count"];
            $row["following_count"] = (int) $row["following_count"];

            $decodedPref = json_decode($row["preferences"], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $row["preferences"] = $decodedPref;
            }

            $array[] = $row;
        }
        $info = array(
            "status" => "SUCCESS",
            "data" => $array
        );
        echo json_encode($info);
    } else {
        $info = array(
            "status" => "ERROR",
            "message" => "No data found"
        );
        echo json_encode($info);
    }
} catch (Exception $e) {
    $info = array(
        "status" => "ERROR",
        "message" => "Query failed: " . $e->getMessage()
    );
    echo json_encode($info);
}

$c->close();
?>
