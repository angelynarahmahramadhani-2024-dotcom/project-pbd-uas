<?php
require_once __DIR__ . "/../config/connection.php";

class Stok {
    private $conn;

    public function __construct() {
        $db = new DBConnection();
        $this->conn = $db->get();
    }

    public function updateStok($idbarang, $jenis, $jumlah) {
        $stmt = $this->conn->prepare("CALL sp_update_stok_barang(?, ?, ?)");
        $stmt->bind_param("isi", $idbarang, $jenis, $jumlah);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $data;
    }
}
?>
