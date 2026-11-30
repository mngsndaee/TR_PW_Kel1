<?php
class Database {
    private $host = "localhost";
    private $db   = "db_lab";
    private $user = "root";
    private $pass = "";        // <-- isi sesuai MySQL lokal masing-masing
    public $conn;

    public function __construct() {
        try {
            $this->conn = new PDO(
                "mysql:host={$this->host};dbname={$this->db};charset=utf8mb4",
                $this->user, $this->pass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
        } catch (PDOException $e) {
            die("Koneksi gagal: " . $e->getMessage());
        }
    }
}
?>