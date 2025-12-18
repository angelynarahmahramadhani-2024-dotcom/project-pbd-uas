<?php
require_once __DIR__ . '/../config/connection.php';

class Barang {
    private mysqli $conn;

    public function __construct() {
        $db = new DBConnection();
        $this->conn = $db->get(); // ✅ akses koneksi pakai getter resmi
    }

    // ✅ Ambil semua data barang
    public function getAll(): array {
        $sql = "
            SELECT 
                b.idbarang,
                b.nama,
                b.jenis,
                b.harga,
                s.nama_satuan
            FROM barang b
            JOIN satuan s ON b.idsatuan = s.idsatuan
            ORDER BY b.idbarang DESC
        ";

        $result = $this->conn->query($sql);
        $data = [];

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }

        return $data;
    }
}