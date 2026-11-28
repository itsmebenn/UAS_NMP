<?php
class Koneksi
{
    private $servername = "localhost";
    private $username = "omnishelf_user";
    private $password = "kucingMIAW67!";
    private $dbname = "omnishelf_db"; // ganti ke "omnishelf_db" jika menggunakan database lokal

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

    public function close()
    {
        if ($this->conn instanceof mysqli) {
            $this->conn->close();
            $this->conn = null;
        }
    }
}
?>
