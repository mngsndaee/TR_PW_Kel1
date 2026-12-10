<?php
date_default_timezone_set('Asia/Jakarta');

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
            $this->ensureSchema();
        } catch (PDOException $e) {
            die("Koneksi gagal: " . $e->getMessage());
        }
    }

    public function ensureSchema() {
        try {
            $cols = $this->conn->query("SHOW COLUMNS FROM peminjaman")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('jumlah', $cols, true)) {
                $this->conn->exec("ALTER TABLE peminjaman ADD COLUMN jumlah INT NOT NULL DEFAULT 1 AFTER ruangan_alat_id");
            }
            if (!in_array('catatan_admin', $cols, true)) {
                $this->conn->exec("ALTER TABLE peminjaman ADD COLUMN catatan_admin TEXT NULL AFTER status");
            }
            if (!in_array('notif_dibaca', $cols, true)) {
                $this->conn->exec("ALTER TABLE peminjaman ADD COLUMN notif_dibaca TINYINT(1) NOT NULL DEFAULT 0 AFTER catatan_admin");
            }
        } catch (PDOException $e) {
            // Abaikan jika tabel belum dibuat
        }
    }
}
?>
