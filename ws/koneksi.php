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
     * Menormalkan path asset lokal dari DB (misal "omnishelf/assets/poster/a.jpg",
     * "assets/poster/a.jpg", atau "a.jpg") agar tidak terjadi duplikasi prefix baseUrl.
     */
    private function normalizeRelativeAssetPath($path, $defaultSubdir = "")
    {
        $cleanPath = ltrim(trim((string) $path), "/");

        if ($defaultSubdir !== "" && strpos($cleanPath, "/") === false) {
            $cleanPath = trim($defaultSubdir, "/") . "/" . $cleanPath;
        }

        $basePath = trim((string) parse_url($this->getBaseUrl(), PHP_URL_PATH), "/");
        $baseLastSegment = ($basePath !== "") ? basename($basePath) : "";

        if ($basePath !== "" && stripos($cleanPath, $basePath . "/") === 0) {
            $cleanPath = substr($cleanPath, strlen($basePath) + 1);
        } elseif ($baseLastSegment !== "" && stripos($cleanPath, $baseLastSegment . "/") === 0) {
            $cleanPath = substr($cleanPath, strlen($baseLastSegment) + 1);
        }

        return $cleanPath;
    }

    /**
     * Mengubah path asset lokal (misal "omnishelf/assets/poster/film.jpg",
     * "assets/poster/film.jpg", atau "film.jpg") menjadi URL lengkap siap pakai,
     * sambil tetap mempertahankan URL eksternal http(s).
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
        $cleanPath = $this->normalizeRelativeAssetPath($trimmed, $defaultSubdir);
        return $this->getBaseUrl() . "/" . $cleanPath;
    }

    /**
     * URL avatar default berbasis inisial nama via ui-avatars.com (sama seperti register.php).
     */
    public function getDefaultAvatarUrl($name = "")
    {
        $trimmedName = trim((string) $name);
        if ($trimmedName === "") {
            $trimmedName = "User";
        }
        $avatarName = urlencode($trimmedName);
        return "https://ui-avatars.com/api/?name={$avatarName}&background=1D4ED8&color=fff&size=256&bold=true";
    }

    /**
     * Mengubah nilai kolom avatar_url (null/kosong, URL eksternal/default, atau path lokal
     * seperti "omnishelf/assets/profile/1.jpg", "assets/profile/1.jpg", atau "1.jpg")
     * menjadi URL lengkap siap pakai. Jika null/kosong, otomatis mengembalikan URL default ui-avatars.com.
     */
    public function resolveAvatarUrl($path, $name = "")
    {
        $resolved = $this->resolveAssetUrl($path, "assets/profile");
        if ($resolved === null) {
            return $this->getDefaultAvatarUrl($name);
        }

        // Cache-buster ringan (?v=filemtime) untuk avatar lokal agar client langsung memuat foto terbaru
        $trimmed = trim((string) $path);
        if (!preg_match('#^https?://#i', $trimmed)) {
            $relPath = $this->normalizeRelativeAssetPath($trimmed, "assets/profile");
            $localFile = __DIR__ . "/" . $relPath;
            if (!is_file($localFile)) {
                $dirName = basename(__DIR__);
                if ($dirName !== "" && stripos($relPath, $dirName . "/") === 0) {
                    $localFile = __DIR__ . "/" . substr($relPath, strlen($dirName) + 1);
                }
            }
            if (is_file($localFile)) {
                $resolved .= "?v=" . filemtime($localFile);
            }
        }

        return $resolved;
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
