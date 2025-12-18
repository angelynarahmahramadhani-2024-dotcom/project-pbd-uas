<?php
require_once __DIR__ . "/../config/connection.php";

class Penerimaan {
    private $conn;

    public function __construct($db) {
        $this->conn = $conn;

    }

    // 🔹 Ambil semua data penerimaan
    public function getAll() {
        $query = "
            SELECT 
                p.idpenerimaan,
                p.created_at,
                p.status,
                pg.idpengadaan,
                v.nama_vendor,
                u.username
            FROM penerimaan p
            JOIN pengadaan pg ON p.idpengadaan = pg.idpengadaan
            JOIN vendor v ON pg.vendor_idvendor = v.idvendor
            JOIN user u ON p.iduser = u.iduser
            ORDER BY p.idpenerimaan DESC
        ";
        return $this->conn->query($query);
    }

    // 🔹 Ambil detail penerimaan tertentu
    public function getById($idpenerimaan) {
        $query = "
            SELECT 
                p.idpenerimaan,
                p.created_at,
                p.status,
                pg.idpengadaan,
                v.nama_vendor,
                u.username
            FROM penerimaan p
            JOIN pengadaan pg ON p.idpengadaan = pg.idpengadaan
            JOIN vendor v ON pg.vendor_idvendor = v.idvendor
            JOIN user u ON p.iduser = u.iduser
            WHERE p.idpenerimaan = ?
        ";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $idpenerimaan);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // 🔹 Tambah data penerimaan baru
    public function insert($idpengadaan, $iduser) {
        $status = 'Pending';
        $query = $this->conn->prepare("
            INSERT INTO penerimaan (created_at, status, idpengadaan, iduser)
            VALUES (NOW(), ?, ?, ?)
        ");
        $query->bind_param("sii", $status, $idpengadaan, $iduser);
        return $query->execute();
    }

    // 🔹 Update status penerimaan
    public function updateStatus($idpenerimaan, $status) {
        $query = $this->conn->prepare("
            UPDATE penerimaan SET status = ? WHERE idpenerimaan = ?
        ");
        $query->bind_param("si", $status, $idpenerimaan);
        return $query->execute();
    }

    // 🔹 Hapus penerimaan
    public function delete($idpenerimaan) {
        $query = $this->conn->prepare("DELETE FROM penerimaan WHERE idpenerimaan = ?");
        $query->bind_param("i", $idpenerimaan);
        return $query->execute();
    }
}
?>
