<?php
require_once __DIR__ . '/koneksi.php';

$koneksi = new Koneksi();
$c = $koneksi->getConnection();

try {
    // Opsional filter kategori media (single atau multi)
    $rawType = null;
    if (isset($_REQUEST['type'])) {
        $rawType = $_REQUEST['type'];
    } elseif (isset($_REQUEST['category'])) {
        $rawType = $_REQUEST['category'];
    }
    $typeList = array();
    if ($rawType !== null) {
        $typeItems = is_array($rawType) ? $rawType : explode(",", (string) $rawType);
        foreach ($typeItems as $item) {
            $cleaned = strtolower(trim((string) $item));
            if ($cleaned !== "") {
                $typeList[] = $cleaned;
            }
        }
        $typeList = array_values(array_unique($typeList));
    }

    // Opsional filter future (true = belum rilis, false = sudah rilis)
    $future = null;
    if (isset($_REQUEST['future']) && trim((string) $_REQUEST['future']) !== "") {
        $rawFuture = strtolower(trim((string) $_REQUEST['future']));
        if ($rawFuture === "true" || $rawFuture === "1") {
            $future = true;
        } elseif ($rawFuture === "false" || $rawFuture === "0") {
            $future = false;
        }
    }

    $sql = "SELECT MIN(release_year) AS min_year, MAX(release_year) AS max_year
            FROM media_items";

    $conditions = array("release_year IS NOT NULL");
    $params = array();
    $types = "";

    if (count($typeList) > 0) {
        $placeholders = implode(", ", array_fill(0, count($typeList), "?"));
        $conditions[] = "type IN (" . $placeholders . ")";
        foreach ($typeList as $t) {
            $params[] = $t;
            $types .= "s";
        }
    }

    if ($future === true) {
        $conditions[] = "release_year > ?";
        $params[] = (int) date('Y');
        $types .= "i";
    } elseif ($future === false) {
        $conditions[] = "release_year <= ?";
        $params[] = (int) date('Y');
        $types .= "i";
    }

    $sql .= " WHERE " . implode(" AND ", $conditions);

    $stmt = $c->prepare($sql);
    if (count($params) > 0) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row && $row["min_year"] !== null && $row["max_year"] !== null) {
        $info = array(
            "status" => "SUCCESS",
            "data" => array(
                "min_year" => (int) $row["min_year"],
                "max_year" => (int) $row["max_year"]
            )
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
