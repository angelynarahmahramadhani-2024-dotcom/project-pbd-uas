<?php
require_once __DIR__ . "/../config/connection.php";

class DetailPenerimaan {
    private $conn;

    public function __construct($db) {
        $this->conn = $db->get();
    }

    // 🔹 Ambil detail penerimaan berdasarkan ID penerimaan
    public function getByPenerimaan($idpenerimaan) {
        $query = "
            SELECT dp.iddetail_penerimaan, b.nama AS nama_barang, s.nama_satuan, 
                   dp.jumlah_terima, dp.harga_satuan_terima, dp.sub_total_terima
            FROM detail_penerimaan dp
            JOIN barang b ON dp.barang_idbarang = b.idbarang
            JOIN satuan s ON b.idsatuan = s.idsatuan
            WHERE dp.idpenerimaan = ?
        ";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $idpenerimaan);
        $stmt->execute();
        return $stmt->get_result();
    }

    // 🔹 Tambah detail penerimaan
    public function insert($idpenerimaan, $idbarang, $jumlah, $harga) {
        $subtotal = $jumlah * $harga;
        $query = $this->conn->prepare("
            INSERT INTO detail_penerimaan (iddetail_penerimaan, barang_idbarang, jumlah_terima, harga_satuan_terima, sub_total_terima)
            VALUES (?, ?, ?, ?, ?)
        ");
        $query->bind_param("iiidd", $idpenerimaan, $idbarang, $jumlah, $harga, $subtotal);
        return $query->execute();
    }

    // 🔹 Hapus detail penerimaan
    public function delete($iddetail_penerimaan) {
        $query = $this->conn->prepare("DELETE FROM detail_penerimaan WHERE iddetail_penerimaan = ?");
        $query->bind_param("i", $iddetail_penerimaan);
        return $query->execute();
    }
}
?>
