<?php
require_once __DIR__ . '/../config/database.php';

class AdminController {
    private $conn;
    public function __construct() {
        $db = new Database();
        $this->conn = $db->conn;
    }

    public function getPengajuanPending() {
        $sql = "SELECT p.*, u.nama AS nama_user, ra.nama AS nama_item, ra.jenis
                FROM peminjaman p
                JOIN users u ON u.id = p.user_id
                JOIN ruangan_alat ra ON ra.id = p.ruangan_alat_id
                WHERE p.status = 'pending'
                ORDER BY p.created_at ASC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPengajuanDisetujui() {
        $sql = "SELECT p.*, u.nama AS nama_user, ra.nama AS nama_item
                FROM peminjaman p
                JOIN users u ON u.id = p.user_id
                JOIN ruangan_alat ra ON ra.id = p.ruangan_alat_id
                WHERE p.status = 'disetujui'
                ORDER BY p.created_at DESC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function ubahStatus($peminjaman_id, $aksi) {
        $stmt = $this->conn->prepare("SELECT * FROM peminjaman WHERE id = :id");
        $stmt->execute([':id' => $peminjaman_id]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$p) return ['status' => false, 'msg' => 'Data tidak ditemukan.'];
        if ($p['status'] !== 'pending') return ['status' => false, 'msg' => 'Status sudah diproses.'];

        $statusBaru = ($aksi === 'setuju') ? 'disetujui' : 'ditolak';

        try {
            $this->conn->beginTransaction();

            $this->conn->prepare("UPDATE peminjaman SET status = :s WHERE id = :id")
                       ->execute([':s' => $statusBaru, ':id' => $peminjaman_id]);

            if ($statusBaru === 'disetujui') {
                $upd = $this->conn->prepare(
                    "UPDATE ruangan_alat
                     SET jumlah_tersedia = jumlah_tersedia - 1,
                         status = IF(jumlah_tersedia - 1 <= 0, 'dipinjam', 'tersedia')
                     WHERE id = :id AND jumlah_tersedia > 0"
                );
                $upd->execute([':id' => $p['ruangan_alat_id']]);
            }

            $this->conn->commit();
            return ['status' => true, 'msg' => "Peminjaman berhasil di-$statusBaru."];
        } catch (Exception $e) {
            $this->conn->rollBack();
            return ['status' => false, 'msg' => 'Error: ' . $e->getMessage()];
        }
    }

    public function selesaikanPeminjaman($peminjaman_id) {
        $stmt = $this->conn->prepare("SELECT * FROM peminjaman WHERE id = :id");
        $stmt->execute([':id' => $peminjaman_id]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$p || $p['status'] !== 'disetujui') return false;

        try {
            $this->conn->beginTransaction();
            $this->conn->prepare("UPDATE peminjaman SET status='selesai' WHERE id=:id")
                       ->execute([':id' => $peminjaman_id]);
            $this->conn->prepare(
                "UPDATE ruangan_alat
                 SET jumlah_tersedia = jumlah_tersedia + 1,
                     status = 'tersedia'
                 WHERE id = :id AND jumlah_tersedia < jumlah_total"
            )->execute([':id' => $p['ruangan_alat_id']]);
            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }
}
?>