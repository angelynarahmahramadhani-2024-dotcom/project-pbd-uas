<?php
require_once __DIR__ . '/../config/connection.php';

class Vendor {
    private mysqli $db;

    public function __construct() {
        $this->db = (new DBConnection())->get();
    }

    // ✅ Ambil semua data vendor dari VIEW (bukan tabel)
    public function getAll(): array {
        $sql = "SELECT * FROM view_vendor ORDER BY idvendor DESC";
        $result = $this->db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // ✅ Ambil satu vendor berdasarkan ID (VIEW tetap bisa digunakan)
    public function find(int $id): ?array {
        $sql = "SELECT * FROM view_vendor WHERE idvendor = $id";
        $result = $this->db->query($sql);
        return $result->fetch_assoc() ?: null;
    }

    // ✅ CRUD tetap ke tabel aslinya
    public function create(string $nama_vendor, string $badan_hukum, string $status): bool {
        $st = $this->db->prepare("INSERT INTO vendor (nama_vendor, badan_hukum, status) VALUES (?, ?, ?)");
        $st->bind_param("sss", $nama_vendor, $badan_hukum, $status);
        return $st->execute();
    }

    public function update(int $id, string $nama_vendor, string $badan_hukum, string $status): bool {
        $st = $this->db->prepare("UPDATE vendor SET nama_vendor=?, badan_hukum=?, status=? WHERE idvendor=?");
        $st->bind_param("sssi", $nama_vendor, $badan_hukum, $status, $id);
        return $st->execute();
    }

    public function delete(int $id): bool {
        $st = $this->db->prepare("DELETE FROM vendor WHERE idvendor=?");
        $st->bind_param("i", $id);
        return $st->execute();
    }
}
?>