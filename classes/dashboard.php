<?php
require_once __DIR__ . '/../config/connection.php';

class Dashboard {
    private mysqli $db;
    public function __construct() { $this->db = (new DBConnection())->get(); }

    public function count(string $table): int {
        $res = $this->db->query("SELECT COUNT(*) AS c FROM {$table}");
        return (int)($res->fetch_assoc()['c'] ?? 0);
    }
}
?>
