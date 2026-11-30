<?php
require_once __DIR__ . '/../config/database.php';

class AuthController {
    private $conn;
    public function __construct() {
        $db = new Database();
        $this->conn = $db->conn;
    }

    public function login($username, $password) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE username = :u");
        $stmt->execute([':u' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || $password !== $user['password']) {
            return ['status' => false, 'msg' => 'Username atau password salah.'];
        }
        return ['status' => true, 'user' => $user];
    }
}
?>