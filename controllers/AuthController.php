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

        // password_verify untuk akun baru (hash), $password === ... untuk akun lama (teks biasa)
        if (!$user || !(password_verify($password, $user['password']) || $password === $user['password'])) {
            return ['status' => false, 'msg' => 'Username atau password salah.'];
        }
        return ['status' => true, 'user' => $user];
    }

    public function register($nama, $username, $password, $konfirmasi) {
        if ($nama === '' || $username === '' || $password === '') {
            return ['status' => false, 'msg' => 'Semua kolom wajib diisi.'];
        }
        if (!preg_match('/^[A-Za-z0-9_]{4,20}$/', $username)) {
            return ['status' => false, 'msg' => 'Username 4-20 karakter, hanya huruf, angka, dan underscore.'];
        }
        if (strlen($password) < 6) {
            return ['status' => false, 'msg' => 'Password minimal 6 karakter.'];
        }
        if ($password !== $konfirmasi) {
            return ['status' => false, 'msg' => 'Konfirmasi password tidak cocok.'];
        }

        $cek = $this->conn->prepare("SELECT COUNT(*) FROM users WHERE username = :u");
        $cek->execute([':u' => $username]);
        if ($cek->fetchColumn() > 0) {
            return ['status' => false, 'msg' => 'Username sudah dipakai.'];
        }

        // Akun baru selalu berperan sebagai 'user' (bukan admin)
        $stmt = $this->conn->prepare(
            "INSERT INTO users (nama, username, password, role)
             VALUES (:nama, :u, :p, 'user')"
        );
        $stmt->execute([
            ':nama' => $nama,
            ':u'    => $username,
            ':p'    => password_hash($password, PASSWORD_DEFAULT)
        ]);
        return ['status' => true, 'msg' => 'Akun berhasil dibuat. Silakan login.'];
    }
}
?>