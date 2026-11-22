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

if (isset($_POST['title']) && isset($_POST['subtitle']) && isset($_POST['description']) && isset($_POST['image_url'])) {
    $title = $_POST['title'];
    $subtitle = $_POST['subtitle'];
    $description = $_POST['description'];
    $image_url = $_POST['image_url'];

    $sql = "INSERT INTO playlists (title, subtitle, description, image_url) VALUES (?, ?, ?, ?)";
    $stmt = $c->prepare($sql);
    $stmt->bind_param("ssss", $title, $subtitle, $description, $image_url);
    $stmt->execute();

    $info = array(
        "result" => "SUCCESS",
        "message" => "Playlist added"
    );
    echo json_encode($info);
} else {
    $info = array("result" => "ERROR", "message" => "All fields are required");
    echo json_encode($info);
}
$c->close();