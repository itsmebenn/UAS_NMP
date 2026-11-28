<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

try {
    $idUser = isset($_REQUEST['id_user']) ? (int) $_REQUEST['id_user'] : null;
    $type = isset($_REQUEST['type']) ? strtolower(trim($_REQUEST['type'])) : "followers";
    $limit = (isset($_REQUEST['limit']) && trim($_REQUEST['limit']) !== "") ? (int) $_REQUEST['limit'] : null;

    $params = array();
    $types = "";

    if ($idUser !== null && $idUser > 0) {
        if ($type === "following") {
            // Daftar user yang diikuti oleh id_user (id_user1 = id_user)
            $sql = "SELECT u.id, u.username, u.name, u.avatar_url, u.bio, f.created_at AS followed_at
                    FROM followers f
                    JOIN users u ON f.id_user2 = u.id
                    WHERE f.id_user1 = ?
                    ORDER BY f.created_at DESC";
        } else {
            // Default: daftar follower dari id_user (id_user2 = id_user)
            $sql = "SELECT u.id, u.username, u.name, u.avatar_url, u.bio, f.created_at AS followed_at
                    FROM followers f
                    JOIN users u ON f.id_user1 = u.id
                    WHERE f.id_user2 = ?
                    ORDER BY f.created_at DESC";
        }
        $params[] = $idUser;
        $types .= "i";
    } else {
        // Jika id_user tidak dikirim, tampilkan seluruh relasi followers
        $sql = "SELECT f.id_user1 AS follower_id, u1.username AS follower_username, u1.name AS follower_name, u1.avatar_url AS follower_avatar_url,
                       f.id_user2 AS following_id, u2.username AS following_username, u2.name AS following_name, u2.avatar_url AS following_avatar_url,
                       f.created_at
                FROM followers f
                JOIN users u1 ON f.id_user1 = u1.id
                JOIN users u2 ON f.id_user2 = u2.id
                ORDER BY f.created_at DESC";
    }

    if ($limit !== null && $limit > 0) {
        $sql .= " LIMIT ?";
        $params[] = $limit;
        $types .= "i";
    }

    $stmt = $c->prepare($sql);
    if (count($params) > 0) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $array = array();
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            if (isset($row["id"])) {
                $row["id"] = (int) $row["id"];
            }
            if (isset($row["follower_id"])) {
                $row["follower_id"] = (int) $row["follower_id"];
                $row["following_id"] = (int) $row["following_id"];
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

$koneksi->close();
?>
