<?php
class Koneksi
{
    private $servername = "localhost";
    private $username = "omnishelf_user";
    private $password = "kucingMIAW67!";
    private $dbname = "omnishelf_db"; 
    private $baseUrl = ""; // kosongkan untuk auto-detect dari HTTP_HOST, atau isi misal "https://api.domainkamu.com"

    private $conn;

    public function __construct()
    {
        header("Access-Control-Allow-Origin: *");
        header("Content-Type: application/json; charset=UTF-8");
        error_reporting(0);
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $this->conn = new mysqli($this->servername, $this->username, $this->password, $this->dbname);
            $this->conn->set_charset("utf8mb4");
        } catch (Exception $e) {
            $info = array(
                "status" => "ERROR",
                "message" => "Connection failed: " . $e->getMessage()
            );
            echo json_encode($info);
            die();
        }
    }

    public function getConnection()
    {
        return $this->conn;
    }

    public function getBaseUrl()
    {
        if ($this->baseUrl !== "") {
            return rtrim($this->baseUrl, "/");
        }
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        $scheme = $isHttps ? "https" : "http";
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : "localhost";
        $scriptDir = isset($_SERVER['SCRIPT_NAME']) ? dirname($_SERVER['SCRIPT_NAME']) : "";
        $scriptDir = rtrim(str_replace("\\", "/", $scriptDir), "/");
        return $scheme . "://" . $host . $scriptDir;
    }

    /**
     * Mengubah path asset lokal (misal "assets/poster/film.jpg" atau "film.jpg")
     * menjadi URL lengkap siap pakai, sambil tetap mempertahankan URL eksternal http(s).
     */
    public function resolveAssetUrl($path, $defaultSubdir = "")
    {
        if ($path === null) {
            return null;
        }
        $trimmed = trim((string) $path);
        if ($trimmed === "") {
            return null;
        }
        if (preg_match('#^https?://#i', $trimmed)) {
            return $trimmed;
        }
        $cleanPath = ltrim($trimmed, "/");
        if ($defaultSubdir !== "" && strpos($cleanPath, "/") === false) {
            $cleanPath = trim($defaultSubdir, "/") . "/" . $cleanPath;
        }
        return $this->getBaseUrl() . "/" . $cleanPath;
    }

    public function close()
    {
        if ($this->conn instanceof mysqli) {
            $this->conn->close();
            $this->conn = null;
        }
    }
}
?>
