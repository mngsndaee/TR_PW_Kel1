<?php
require_once __DIR__ . '/../config/database.php';

class PeminjamanController {
    private $conn;
    public function __construct() {
        $db = new Database();
        $this->conn = $db->conn;
    }

    
    public function cekBentrok($ruangan_alat_id, $tgl_pinjam, $tgl_kembali, $jam_mulai, $jam_selesai, $jumlah_diminta = 1) {

    // Ambil jenis dan total stok inventaris
    $stmtItem = $this->conn->prepare(
        "SELECT jenis, jumlah_total
         FROM ruangan_alat
         WHERE id = :id"
    );

    $stmtItem->execute([':id' => $ruangan_alat_id]);
    $item = $stmtItem->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        return true;
    }

    $jumlahTotal = (int)$item['jumlah_total'];

    $sql = "SELECT COALESCE(SUM(jumlah), 0) AS total_terpakai
            FROM peminjaman
            WHERE ruangan_alat_id = :id
              AND status IN ('pending', 'disetujui')
              AND TIMESTAMP(tanggal_pinjam, jam_mulai)
                    < TIMESTAMP(:tgl_kembali, :jam_selesai)
              AND TIMESTAMP(tanggal_kembali, jam_selesai)
                    > TIMESTAMP(:tgl_pinjam, :jam_mulai)";

    $stmt = $this->conn->prepare($sql);

    $stmt->execute([
        ':id' => $ruangan_alat_id,
        ':tgl_pinjam' => $tgl_pinjam,
        ':tgl_kembali' => $tgl_kembali,
        ':jam_mulai' => $jam_mulai,
        ':jam_selesai' => $jam_selesai
    ]);

    $totalTerpakai = (int)(
        $stmt->fetch(PDO::FETCH_ASSOC)['total_terpakai'] ?? 0
    );

    // Ruangan hanya boleh digunakan satu peminjam pada satu waktu
    if ($item['jenis'] === 'ruangan') {
        return ($totalTerpakai + $jumlah_diminta) > 1;
    }

    // Alat boleh dipinjam bersamaan selama stok mencukupi
    return ($totalTerpakai + $jumlah_diminta) > $jumlahTotal;
    }


    
    public function ajukanPeminjaman($data) {

    $jumlah = (int)($data['jumlah'] ?? 1);

    if ($jumlah < 1) {
        return ['status' => false, 'msg' => 'Jumlah pinjam minimal 1 unit.'];
    }

    // Ambil data inventaris
    $stmtItem = $this->conn->prepare(
        "SELECT nama, jenis, jumlah_total, status
         FROM ruangan_alat
         WHERE id = :id"
    );

    $stmtItem->execute([':id' => $data['ruangan_alat_id']]);
    $item = $stmtItem->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        return ['status' => false, 'msg' => 'Inventaris tidak ditemukan.'];
    }

    if ($item['jenis'] === 'ruangan' && $jumlah > 1) {
        return ['status' => false, 'msg' => 'Peminjaman ruangan hanya dapat dilakukan 1 unit.'];
    }

    if ($jumlah > (int)$item['jumlah_total']) {
        return ['status' => false, 'msg' => 'Jumlah pinjam melebihi stok total inventaris.'];
    }

    // Validasi tanggal
    $tglPinjam = DateTime::createFromFormat('!Y-m-d', $data['tanggal_pinjam']);
    $tglKembali = DateTime::createFromFormat('!Y-m-d', $data['tanggal_kembali']);

    if (
        !$tglPinjam || !$tglKembali ||
        $tglPinjam->format('Y-m-d') !== $data['tanggal_pinjam'] ||
        $tglKembali->format('Y-m-d') !== $data['tanggal_kembali']
    ) {
        return ['status' => false, 'msg' => 'Tanggal peminjaman tidak valid.'];
    }

    if ($tglPinjam->format('Y-m-d') < date('Y-m-d')) {
        return ['status' => false, 'msg' => 'Tanggal pinjam tidak boleh sebelum hari ini.'];
    }

    if ($tglKembali < $tglPinjam) {
        return ['status' => false, 'msg' => 'Tanggal kembali tidak boleh sebelum tanggal pinjam.'];
    }

    // Validasi jam
    $jamMulai = DateTime::createFromFormat('!H:i', $data['jam_mulai']);
    $jamSelesai = DateTime::createFromFormat('!H:i', $data['jam_selesai']);

    if (
        !$jamMulai || !$jamSelesai ||
        $jamMulai->format('H:i') !== $data['jam_mulai'] ||
        $jamSelesai->format('H:i') !== $data['jam_selesai']
    ) {
        return ['status' => false, 'msg' => 'Jam peminjaman tidak valid.'];
    }

    $waktuMulai = strtotime(
        $tglPinjam->format('Y-m-d') . ' ' . $jamMulai->format('H:i')
    );

    $waktuSelesai = strtotime(
        $tglKembali->format('Y-m-d') . ' ' . $jamSelesai->format('H:i')
    );

    if ($waktuSelesai <= $waktuMulai) {
        return ['status' => false, 'msg' => 'Waktu selesai harus lebih besar dari waktu mulai.'];
    }

    // Periksa bentrok berdasarkan jadwal dan stok
    if ($this->cekBentrok(
        $data['ruangan_alat_id'],
        $data['tanggal_pinjam'],
        $data['tanggal_kembali'],
        $data['jam_mulai'],
        $data['jam_selesai'],
        $jumlah
    )) {
        return ['status' => false, 'msg' => 'Jadwal bentrok atau stok inventaris pada jadwal tersebut tidak mencukupi.'];
    }

    // Simpan pengajuan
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
