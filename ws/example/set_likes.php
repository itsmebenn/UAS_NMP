<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
error_reporting(0);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$servername = "localhost";
$username = "hybrid_160424057";
$password = "ubaya";
$dbname = "hybrid_160424057";

try{
    $c = new mysqli($servername, $username, $password, $dbname);
} catch (Exception $e) {
    $info = array(
        "status" => "ERROR",
        "message" => "Connection failed: " . $e->getMessage()
    );
    echo json_encode($info);
    die();
}

if (isset($_POST['id'])) {
    $id = (int) $_POST['id'];
    $sql = "UPDATE playlists SET num_likes = num_likes+1 WHERE id = ?";
    $stmt = $c->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $info = array(
        "result" => "SUCCESS",
        "message" => "likes updated"
    );
    echo json_encode($info);
} else {
    $info = array("result" => "ERROR", "message" => "id is required");
    echo json_encode($info);
}
?>