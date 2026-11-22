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
    $type = isset($_REQUEST['type']) ? trim($_REQUEST['type']) : null;
    $genreId = isset($_REQUEST['genre_id']) ? (int) $_REQUEST['genre_id'] : null;
    $search = isset($_REQUEST['search']) ? trim($_REQUEST['search']) : null;

    $sql = "SELECT DISTINCT m.id, m.title, m.type, m.creator, m.release_year, m.metadata,
                            m.description, m.cover_url, m.rating_sum, m.rating_count, m.avg_rating, m.created_at
            FROM media_items m";

    $conditions = array();
    $params = array();
    $types = "";

    if ($genreId !== null && $genreId > 0) {
        $sql .= " JOIN genres_media gm ON m.id = gm.media_items_id";
        $conditions[] = "gm.genre_id = ?";
        $params[] = $genreId;
        $types .= "i";
    }

    if ($id !== null && $id > 0) {
        $conditions[] = "m.id = ?";
        $params[] = $id;
        $types .= "i";
    }

    if ($type !== null && $type !== "") {
        $conditions[] = "m.type = ?";
        $params[] = $type;
        $types .= "s";
    }

    if ($search !== null && $search !== "") {
        $conditions[] = "(m.title LIKE ? OR m.creator LIKE ?)";
        $likeSearch = "%" . $search . "%";
        $params[] = $likeSearch;
        $params[] = $likeSearch;
        $types .= "ss";
    }

    if (count($conditions) > 0) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $sql .= " ORDER BY m.avg_rating DESC, m.created_at DESC";

    $stmt = $c->prepare($sql);
    if (count($params) > 0) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $array = array();
    if ($result->num_rows > 0) {
        $sqlGenre = "SELECT g.id, g.name
                     FROM genres_media AS gm
                     JOIN genres AS g ON gm.genre_id = g.id
                     WHERE gm.media_items_id = ?
                     ORDER BY g.name ASC";
        $stmtGenre = $c->prepare($sqlGenre);

        while ($row = $result->fetch_assoc()) {
            $mediaId = (int) $row["id"];
            $row["id"] = $mediaId;
            $row["release_year"] = (int) $row["release_year"];
            $row["rating_sum"] = (int) $row["rating_sum"];
            $row["rating_count"] = (int) $row["rating_count"];
            $row["avg_rating"] = (float) $row["avg_rating"];

            if ($row["metadata"] !== null) {
                $decodedMeta = json_decode($row["metadata"], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $row["metadata"] = $decodedMeta;
                }
            }

            $stmtGenre->bind_param("i", $mediaId);
            $stmtGenre->execute();
            $resultGenre = $stmtGenre->get_result();
            $genres = array();
            while ($g = $resultGenre->fetch_assoc()) {
                $g["id"] = (int) $g["id"];
                $genres[] = $g;
            }
            $row["genres"] = $genres;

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
