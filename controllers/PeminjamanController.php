<?php
require_once __DIR__ . '/../config/database.php';

class PeminjamanController {
    private $conn;
    public function __construct() {
        $db = new Database();
        $this->conn = $db->conn;
    }

    public function cekBentrok($ruangan_alat_id, $tgl_pinjam, $tgl_kembali, $jam_mulai, $jam_selesai, $jumlah_diminta = 1) {
        $stmtItem = $this->conn->prepare("SELECT jumlah_total FROM ruangan_alat WHERE id = :id");
        $stmtItem->execute([':id' => $ruangan_alat_id]);
        $item = $stmtItem->fetch(PDO::FETCH_ASSOC);
        if (!$item) {
            return true;
        }
        $jumlahTotal = (int)$item['jumlah_total'];

        $sql = "SELECT COALESCE(SUM(jumlah), 0) AS total_terpakai FROM peminjaman
                WHERE ruangan_alat_id = :id
                  AND status IN ('pending', 'disetujui')
                  AND tanggal_pinjam <= :tgl_kembali
                  AND tanggal_kembali >= :tgl_pinjam
                  AND (jam_mulai < :jam_selesai AND jam_selesai > :jam_mulai)";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':id'          => $ruangan_alat_id,
            ':tgl_pinjam'  => $tgl_pinjam,
            ':tgl_kembali' => $tgl_kembali,
            ':jam_mulai'   => $jam_mulai,
            ':jam_selesai' => $jam_selesai
        ]);
        $totalTerpakai = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total_terpakai'] ?? 0);

        return ($totalTerpakai + $jumlah_diminta) > $jumlahTotal;
    }

    public function ajukanPeminjaman($data) {
        $jumlah = (int)($data['jumlah'] ?? 1);
        if ($jumlah < 1) {
            return ['status' => false, 'msg' => 'Jumlah pinjam minimal 1 unit.'];
        }

        $stmtItem = $this->conn->prepare("SELECT nama, jumlah_tersedia, status FROM ruangan_alat WHERE id = :id");
        $stmtItem->execute([':id' => $data['ruangan_alat_id']]);
        $item = $stmtItem->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            return ['status' => false, 'msg' => 'Inventaris tidak ditemukan.'];
        }
        if ($item['status'] !== 'tersedia' || (int)$item['jumlah_tersedia'] < $jumlah) {
            return ['status' => false, 'msg' => 'Jumlah pinjam melebihi stok tersedia (' . (int)$item['jumlah_tersedia'] . ' unit).'];
        }

        if (strtotime($data['tanggal_pinjam']) > strtotime($data['tanggal_kembali'])) {
            return ['status' => false, 'msg' => 'Tanggal pinjam tidak boleh melebihi tanggal kembali.'];
        }
        if (strtotime($data['tanggal_pinjam']) < strtotime(date('Y-m-d'))) {
            return ['status' => false, 'msg' => 'Tanggal pinjam tidak boleh di masa lalu.'];
        }

        $waktuMulai   = strtotime($data['tanggal_pinjam'] . ' ' . $data['jam_mulai']);
        $waktuSelesai = strtotime($data['tanggal_kembali'] . ' ' . $data['jam_selesai']);
        if ($waktuSelesai <= $waktuMulai) {
            return ['status' => false, 'msg' => 'Waktu selesai harus lebih besar dari waktu mulai.'];
        }

        if ($this->cekBentrok(
            $data['ruangan_alat_id'],
            $data['tanggal_pinjam'],
            $data['tanggal_kembali'],
            $data['jam_mulai'],
            $data['jam_selesai'],
            $jumlah
        )) {
            return ['status' => false, 'msg' => 'Jadwal bentrok atau stok unit pada jadwal tersebut tidak mencukupi.'];
        }

        $sql = "INSERT INTO peminjaman
                (user_id, ruangan_alat_id, jumlah, tanggal_pinjam, tanggal_kembali,
                 jam_mulai, jam_selesai, keperluan, status, notif_dibaca)
                VALUES (:user_id, :ra_id, :jumlah, :tp, :tk, :jm, :js, :keperluan, 'pending', 0)";
        $stmt = $this->conn->prepare($sql);
        $ok = $stmt->execute([
            ':user_id'   => $data['user_id'],
            ':ra_id'     => $data['ruangan_alat_id'],
            ':jumlah'    => $jumlah,
            ':tp'        => $data['tanggal_pinjam'],
            ':tk'        => $data['tanggal_kembali'],
            ':jm'        => $data['jam_mulai'],
            ':js'        => $data['jam_selesai'],
            ':keperluan' => $data['keperluan']
        ]);
        return $ok
            ? ['status' => true, 'msg' => 'Pengajuan peminjaman (' . $jumlah . ' unit) berhasil dikirim, menunggu approval admin.']
            : ['status' => false, 'msg' => 'Gagal menyimpan data.'];
    }

    public function getPeminjamanByUser($user_id) {
        $sql = "SELECT p.*, ra.nama AS nama_item, ra.jenis
                FROM peminjaman p
                JOIN ruangan_alat ra ON ra.id = p.ruangan_alat_id
                WHERE p.user_id = :uid
                ORDER BY p.created_at DESC, p.id DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':uid' => $user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getNotifikasiUser($user_id) {
        $sql = "SELECT p.*, ra.nama AS nama_item, ra.jenis
                FROM peminjaman p
                JOIN ruangan_alat ra ON ra.id = p.ruangan_alat_id
                WHERE p.user_id = :uid
                  AND p.status IN ('disetujui', 'ditolak')
                  AND p.notif_dibaca = 0
                ORDER BY p.id DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':uid' => $user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function tutupNotifikasi($peminjaman_id, $user_id) {
        $stmt = $this->conn->prepare(
            "UPDATE peminjaman SET notif_dibaca = 1 WHERE id = :id AND user_id = :uid"
        );
        return $stmt->execute([
            ':id'  => $peminjaman_id,
            ':uid' => $user_id
        ]);
    }
}
?>
