<?php
require_once __DIR__ . '/../config/connection.php';

class User {
    private mysqli $db;
    public function __construct() {
        $this->db = (new DBConnection())->get();
    }

    public function login(string $username, string $password): ?array {
        $stmt = $this->db->prepare("SELECT * FROM user WHERE username=? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if ($user && $password === $user['password']) return $user;
        return null;
    }

    public function register(string $username, string $password): bool {
        $stmt = $this->db->prepare("INSERT INTO user (username,password,role) VALUES (?,?, 'user')");
        $stmt->bind_param("ss", $username, $password);
        return $stmt->execute();
    }

    public function countAll(): int {
        $r = $this->db->query("SELECT COUNT(*) AS c FROM user");
        return (int)$r->fetch_assoc()['c'];
    }
}
?>
