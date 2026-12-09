<?php
require_once __DIR__ . '/../config/database.php';

class AdminController {
    private $conn;
    public function __construct() {
        $db = new Database();
        $this->conn = $db->conn;
    }

    public function getPengajuanPending() {
        $sql = "SELECT p.*, u.nama AS nama_user, ra.nama AS nama_item, ra.jenis, ra.jumlah_tersedia
                FROM peminjaman p
                JOIN users u ON u.id = p.user_id
                JOIN ruangan_alat ra ON ra.id = p.ruangan_alat_id
                WHERE p.status = 'pending'
                ORDER BY p.created_at ASC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPengajuanDisetujui() {
        $sql = "SELECT p.*, u.nama AS nama_user, ra.nama AS nama_item, ra.jenis
                FROM peminjaman p
                JOIN users u ON u.id = p.user_id
                JOIN ruangan_alat ra ON ra.id = p.ruangan_alat_id
                WHERE p.status = 'disetujui'
                ORDER BY p.created_at DESC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function ubahStatus($peminjaman_id, $aksi, $catatan_admin = '') {
        $stmt = $this->conn->prepare("SELECT * FROM peminjaman WHERE id = :id");
        $stmt->execute([':id' => $peminjaman_id]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$p) return ['status' => false, 'msg' => 'Data tidak ditemukan.'];
        if ($p['status'] !== 'pending') return ['status' => false, 'msg' => 'Status sudah diproses.'];

        $catatan = trim($catatan_admin);
        if ($aksi === 'tolak' && $catatan === '') {
            return ['status' => false, 'msg' => 'Alasan penolakan wajib diisi pada kolom catatan!'];
        }

        $statusBaru = ($aksi === 'setuju') ? 'disetujui' : 'ditolak';
        $qty = max(1, (int)($p['jumlah'] ?? 1));

        try {
            $this->conn->beginTransaction();

            if ($statusBaru === 'disetujui') {
                $upd = $this->conn->prepare(
                    "UPDATE ruangan_alat
                     SET jumlah_tersedia = jumlah_tersedia - :qty,
                         status = IF(jumlah_tersedia - :qty <= 0, 'dipinjam', 'tersedia')
                     WHERE id = :id AND jumlah_tersedia >= :qty"
                );
                $upd->execute([
                    ':qty' => $qty,
                    ':id'  => $p['ruangan_alat_id']
                ]);

                if ($upd->rowCount() === 0) {
                    $this->conn->rollBack();
                    return ['status' => false, 'msg' => "Stok inventaris tidak mencukupi untuk menyetujui peminjaman ($qty unit)."];
                }
            }

            $this->conn->prepare(
                "UPDATE peminjaman
                 SET status = :s,
                     catatan_admin = :catatan,
                     notif_dibaca = 0
                 WHERE id = :id"
            )->execute([
                ':s'       => $statusBaru,
                ':catatan' => ($catatan !== '' ? $catatan : null),
                ':id'      => $peminjaman_id
            ]);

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

        $qty = max(1, (int)($p['jumlah'] ?? 1));

        try {
            $this->conn->beginTransaction();
            $this->conn->prepare("UPDATE peminjaman SET status='selesai' WHERE id=:id")
                       ->execute([':id' => $peminjaman_id]);
            $this->conn->prepare(
                "UPDATE ruangan_alat
                 SET jumlah_tersedia = LEAST(jumlah_total, jumlah_tersedia + :qty),
                     status = 'tersedia'
                 WHERE id = :id"
            )->execute([
                ':qty' => $qty,
                ':id'  => $p['ruangan_alat_id']
            ]);
            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    public function getAllInventaris() {
        $sql = "SELECT * FROM ruangan_alat ORDER BY jenis, nama";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getInventarisById($id) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM ruangan_alat WHERE id = :id"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function tambahInventaris($data) {
        $sql = "INSERT INTO ruangan_alat
                (nama, jenis, lokasi, jumlah_total, jumlah_tersedia, status, deskripsi)
                VALUES
                (:nama, :jenis, :lokasi, :total, :tersedia, :status, :deskripsi)";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ':nama' => $data['nama'],
            ':jenis' => $data['jenis'],
            ':lokasi' => $data['lokasi'],
            ':total' => $data['jumlah_total'],
            ':tersedia' => $data['jumlah_tersedia'],
            ':status' => $data['status'],
            ':deskripsi' => $data['deskripsi']
        ]);
    }

    public function updateInventaris($id, $data) {
        $sql = "UPDATE ruangan_alat SET
                nama = :nama,
                jenis = :jenis,
                lokasi = :lokasi,
                jumlah_total = :total,
                jumlah_tersedia = :tersedia,
                status = :status,
                deskripsi = :deskripsi
                WHERE id = :id";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ':nama' => $data['nama'],
            ':jenis' => $data['jenis'],
            ':lokasi' => $data['lokasi'],
            ':total' => $data['jumlah_total'],
            ':tersedia' => $data['jumlah_tersedia'],
            ':status' => $data['status'],
            ':deskripsi' => $data['deskripsi'],
            ':id' => $id
        ]);
    }

    public function hapusInventaris($id) {
        $cek = $this->conn->prepare(
            "SELECT COUNT(*) FROM peminjaman WHERE ruangan_alat_id = :id"
        );
        $cek->execute([':id' => $id]);

        if ($cek->fetchColumn() > 0) {
            return false;
        }

        $stmt = $this->conn->prepare(
            "DELETE FROM ruangan_alat WHERE id = :id"
        );

        return $stmt->execute([':id' => $id]);
    }
}
?>
