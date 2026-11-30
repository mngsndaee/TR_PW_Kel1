<?php
require_once __DIR__ . '/../config/database.php';

class PeminjamanController {
    private $conn;
    public function __construct() {
        $db = new Database();
        $this->conn = $db->conn;
    }

    public function cekBentrok($ruangan_alat_id, $tgl_pinjam, $tgl_kembali, $jam_mulai, $jam_selesai) {
        $sql = "SELECT COUNT(*) AS jumlah FROM peminjaman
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
        return $stmt->fetch(PDO::FETCH_ASSOC)['jumlah'] > 0;
    }

    public function ajukanPeminjaman($data) {
        if (strtotime($data['tanggal_pinjam']) > strtotime($data['tanggal_kembali'])) {
            return ['status' => false, 'msg' => 'Tanggal pinjam tidak boleh melebihi tanggal kembali.'];
        }
        if (strtotime($data['tanggal_pinjam']) < strtotime(date('Y-m-d'))) {
            return ['status' => false, 'msg' => 'Tanggal pinjam tidak boleh di masa lalu.'];
        }
        if (strtotime($data['jam_selesai']) <= strtotime($data['jam_mulai'])) {
            return ['status' => false, 'msg' => 'Jam selesai harus lebih besar dari jam mulai.'];
        }
        if ($this->cekBentrok(
            $data['ruangan_alat_id'], $data['tanggal_pinjam'],
            $data['tanggal_kembali'], $data['jam_mulai'], $data['jam_selesai']
        )) {
            return ['status' => false, 'msg' => 'Jadwal bentrok dengan peminjaman lain.'];
        }

        $sql = "INSERT INTO peminjaman
                (user_id, ruangan_alat_id, tanggal_pinjam, tanggal_kembali,
                 jam_mulai, jam_selesai, keperluan, status)
                VALUES (:user_id, :ra_id, :tp, :tk, :jm, :js, :keperluan, 'pending')";
        $stmt = $this->conn->prepare($sql);
        $ok = $stmt->execute([
            ':user_id'   => $data['user_id'],
            ':ra_id'     => $data['ruangan_alat_id'],
            ':tp'        => $data['tanggal_pinjam'],
            ':tk'        => $data['tanggal_kembali'],
            ':jm'        => $data['jam_mulai'],
            ':js'        => $data['jam_selesai'],
            ':keperluan' => $data['keperluan']
        ]);
        return $ok
            ? ['status' => true, 'msg' => 'Pengajuan berhasil dikirim, menunggu approval admin.']
            : ['status' => false, 'msg' => 'Gagal menyimpan data.'];
    }

    public function getPeminjamanByUser($user_id) {
        $sql = "SELECT p.*, ra.nama AS nama_item, ra.jenis
                FROM peminjaman p
                JOIN ruangan_alat ra ON ra.id = p.ruangan_alat_id
                WHERE p.user_id = :uid
                ORDER BY p.created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':uid' => $user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>