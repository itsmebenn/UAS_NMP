<?php
class Koneksi
{
    private $servername = "localhost";
    private $username = "omnishelf_user";
    private $password = "kucingMIAW67!";
    private $dbname = "omnishelf_db";

    // Kosongkan agar auto-detect dari host & path server saat ini, atau isi misal "http://70.153.25.84/omnishelf"
    private $assetBaseUrl = "";

    private $conn = null;
    private $lastError = null;

    public function __construct()
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $this->conn = new mysqli($this->servername, $this->username, $this->password, $this->dbname);
            $this->conn->set_charset("utf8mb4");
        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            $this->conn = null;
        }
    }

    public function isConnected(): bool
    {
        return $this->conn instanceof mysqli;
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function getConnection(): ?mysqli
    {
        return $this->conn;
    }

    public function getAppBaseUrl(): string
    {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        $scheme = $isHttps ? "https" : "http";
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : "localhost";

        $scriptName = isset($_SERVER['SCRIPT_NAME']) ? str_replace("\\", "/", $_SERVER['SCRIPT_NAME']) : "";
        $dir = rtrim(str_replace("\\", "/", dirname($scriptName)), "/");
        if (preg_match('#/admin$#', $dir)) {
            $dir = rtrim(str_replace("\\", "/", dirname($dir)), "/");
        }
        return $scheme . "://" . $host . (($dir === "/" || $dir === ".") ? "" : $dir);
    }

    public function getAssetBaseUrl(): string
    {
        if ($this->assetBaseUrl !== "") {
            return rtrim($this->assetBaseUrl, "/");
        }
        return $this->getAppBaseUrl();
    }

    /**
     * Resolusi URL poster/banner media. Menangani URL http(s), path dengan prefix
     * "omnishelf/assets/...", path relatif "assets/...", maupun nama file saja.
     */
    public function resolveAssetUrl(?string $path, string $defaultSubdir = ""): ?string
    {
        if ($path === null) {
            return null;
        }
        $trimmed = trim($path);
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

        $baseUrl = $this->getAssetBaseUrl();
        $basePath = trim((string) parse_url($baseUrl, PHP_URL_PATH), "/");
        $baseLastSegment = ($basePath !== "") ? basename($basePath) : "";

        if ($basePath !== "" && stripos($cleanPath, $basePath . "/") === 0) {
            $cleanPath = substr($cleanPath, strlen($basePath) + 1);
        } elseif ($baseLastSegment !== "" && stripos($cleanPath, $baseLastSegment . "/") === 0) {
            $cleanPath = substr($cleanPath, strlen($baseLastSegment) + 1);
        } elseif (stripos($cleanPath, "omnishelf/") === 0 && is_dir(__DIR__ . "/assets")) {
            $relWithoutPrefix = substr($cleanPath, strlen("omnishelf/"));
            if (is_file(__DIR__ . "/" . $relWithoutPrefix)) {
                $cleanPath = $relWithoutPrefix;
            }
        }

        return $baseUrl . "/" . $cleanPath;
    }

    public function getDefaultAvatarUrl(string $name = ""): string
    {
        $trimmed = trim($name);
        if ($trimmed === "") {
            $trimmed = "User";
        }
        $encoded = urlencode($trimmed);
        return "https://ui-avatars.com/api/?name={$encoded}&background=2D0095&color=fff&size=256&bold=true";
    }

    /**
     * Resolusi avatar_url (null -> ui-avatars.com, http(s) -> utuh, path lokal -> URL lengkap + cache-buster).
     */
    public function resolveAvatarUrl(?string $path, string $name = ""): string
    {
        $resolved = $this->resolveAssetUrl($path, "assets/profile");
        if ($resolved === null) {
            return $this->getDefaultAvatarUrl($name);
        }

        $trimmed = trim((string) $path);
        if (!preg_match('#^https?://#i', $trimmed)) {
            $rel = ltrim($trimmed, "/");
            if (strpos($rel, "/") === false) {
                $rel = "assets/profile/" . $rel;
            } elseif (stripos($rel, "omnishelf/") === 0) {
                $rel = substr($rel, strlen("omnishelf/"));
            }
            $localFile = __DIR__ . "/" . $rel;
            if (is_file($localFile)) {
                $resolved .= "?v=" . filemtime($localFile);
            }
        }

        return $resolved;
    }

    public function close(): void
    {
        if ($this->conn instanceof mysqli) {
            $this->conn->close();
            $this->conn = null;
        }
    }
}
