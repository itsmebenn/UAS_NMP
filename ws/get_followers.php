<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

try {
    $idUser = isset($_REQUEST['id_user']) ? (int) $_REQUEST['id_user'] : null;
    $type = isset($_REQUEST['type']) ? strtolower(trim($_REQUEST['type'])) : "followers";
    $sortBy = isset($_REQUEST['sort_by']) ? strtolower(trim((string) $_REQUEST['sort_by'])) : null;
    $direction = isset($_REQUEST['direction']) ? strtolower(trim((string) $_REQUEST['direction'])) : null;
    $limit = (isset($_REQUEST['limit']) && trim($_REQUEST['limit']) !== "") ? (int) $_REQUEST['limit'] : null;

    $params = array();
    $types = "";

    if ($idUser !== null && $idUser > 0) {
        $sortMap = array(
            "id" => "u.id",
            "name" => "u.name",
            "username" => "u.username",
            "followed_at" => "f.created_at",
            "created_at" => "f.created_at"
        );
        $orderCol = isset($sortMap[$sortBy]) ? $sortMap[$sortBy] : "f.created_at";
        if ($direction === "descending" || $direction === "desc") {
            $orderDir = "DESC";
        } elseif ($direction === "ascending" || $direction === "asc") {
            $orderDir = "ASC";
        } else {
            $orderDir = in_array($orderCol, array("u.id", "u.name", "u.username"), true) ? "ASC" : "DESC";
        }
        $tieBreaker = ($orderCol === "u.id") ? "" : ", u.id ASC";

        if ($type === "following") {
            // Daftar user yang diikuti oleh id_user (id_user1 = id_user)
            $sql = "SELECT u.id, u.username, u.name, u.avatar_url, u.bio, f.created_at AS followed_at
                    FROM followers f
                    JOIN users u ON f.id_user2 = u.id
                    WHERE f.id_user1 = ?
                    ORDER BY " . $orderCol . " " . $orderDir . $tieBreaker;
        } else {
            // Default: daftar follower dari id_user (id_user2 = id_user)
            $sql = "SELECT u.id, u.username, u.name, u.avatar_url, u.bio, f.created_at AS followed_at
                    FROM followers f
                    JOIN users u ON f.id_user1 = u.id
                    WHERE f.id_user2 = ?
                    ORDER BY " . $orderCol . " " . $orderDir . $tieBreaker;
        }
        $params[] = $idUser;
        $types .= "i";
    } else {
        $sortMap = array(
            "id" => "f.id_user1",
            "follower_id" => "f.id_user1",
            "following_id" => "f.id_user2",
            "name" => "u1.name",
            "follower_name" => "u1.name",
            "following_name" => "u2.name",
            "created_at" => "f.created_at"
        );
        $orderCol = isset($sortMap[$sortBy]) ? $sortMap[$sortBy] : "f.created_at";
        if ($direction === "descending" || $direction === "desc") {
            $orderDir = "DESC";
        } elseif ($direction === "ascending" || $direction === "asc") {
            $orderDir = "ASC";
        } else {
            $orderDir = ($orderCol === "f.created_at") ? "DESC" : "ASC";
        }

        // Jika id_user tidak dikirim, tampilkan seluruh relasi followers
        $sql = "SELECT f.id_user1 AS follower_id, u1.username AS follower_username, u1.name AS follower_name, u1.avatar_url AS follower_avatar_url,
                       f.id_user2 AS following_id, u2.username AS following_username, u2.name AS following_name, u2.avatar_url AS following_avatar_url,
                       f.created_at
                FROM followers f
                JOIN users u1 ON f.id_user1 = u1.id
                JOIN users u2 ON f.id_user2 = u2.id
                ORDER BY " . $orderCol . " " . $orderDir . ", f.id_user1 ASC, f.id_user2 ASC";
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
                $row["avatar_url"] = $koneksi->resolveAvatarUrl($row["avatar_url"], $row["name"]);
            }
            if (isset($row["follower_id"])) {
                $row["follower_id"] = (int) $row["follower_id"];
                $row["following_id"] = (int) $row["following_id"];
                $row["follower_avatar_url"] = $koneksi->resolveAvatarUrl($row["follower_avatar_url"], $row["follower_name"]);
                $row["following_avatar_url"] = $koneksi->resolveAvatarUrl($row["following_avatar_url"], $row["following_name"]);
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
