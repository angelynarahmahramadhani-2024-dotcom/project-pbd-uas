<?php
require_once __DIR__ . '/../config/connection.php';

class Penjualan {
    private mysqli $db;
    public function __construct(){ $this->db = (new DBConnection())->get(); }

    public function all(): array {
        return $this->db->query("SELECT * FROM penjualan ORDER BY idpenjualan DESC")->fetch_all(MYSQLI_ASSOC);
    }

    public function create(string $nama_pelanggan, int $total): bool {
        $st = $this->db->prepare("INSERT INTO penjualan(nama_pelanggan,total) VALUES(?,?)");
        $st->bind_param("si", $nama_pelanggan, $total);
        return $st->execute();
    }

    public function delete(int $id): bool {
        return $this->db->query("DELETE FROM penjualan WHERE idpenjualan=$id");
    }
}
?>
