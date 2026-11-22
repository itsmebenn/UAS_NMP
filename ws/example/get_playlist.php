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

$sql = "SELECT * FROM playlists";
$stmt = $c->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();

$array = array();

if ($result->num_rows > 0) {
    $playlists = array();
    while ($row = $result->fetch_assoc()) {
        $id = $row["id"];
        $sql2 = "SELECT s.song_name, s.duration
                FROM playlists_songs AS ps
                JOIN songs AS s
                ON ps.songs_id = s.id
                WHERE ps.playlists_id = $id;";
        $stmt2 = $c->prepare($sql2);
        $stmt2->execute();
        $result2 = $stmt2->get_result();
        $row["songs"] = $result2->fetch_all(MYSQLI_ASSOC);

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
$c->close();