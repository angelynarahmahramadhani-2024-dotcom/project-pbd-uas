<?php
require_once __DIR__ . "/../config/connection.php";

class Pengadaan {
    private $conn;

    public function __construct() {
        $db = new DBConnection();
        $this->conn = $db->get();
    }

    public function updateTotal($id, $subtotal, $ppn) {
        $stmt = $this->conn->prepare("CALL sp_update_total_pengadaan(?, ?, ?)");
        $stmt->bind_param("iii", $id, $subtotal, $ppn);
        $stmt->execute();

        $result = $stmt->get_result();
        $data = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $data;
    }
}
?>
