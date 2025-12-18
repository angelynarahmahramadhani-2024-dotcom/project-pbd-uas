<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

class DBConnection {
    private string $host = "127.0.0.1";
    private string $user = "root";
    private string $pass = "admin@123";
    private string $db   = "db_pbd_uas";
    private mysqli $conn;

    public function __construct() {
        $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->db);
        $this->conn->set_charset("utf8mb4");
    }

    public function get(): mysqli {
        return $this->conn;
    }
}
?>