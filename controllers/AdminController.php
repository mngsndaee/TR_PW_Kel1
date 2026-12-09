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


    private function cekBentrokJadwalAdmin($p) {

    $stmtItem = $this->conn->prepare(
        "SELECT jenis, jumlah_total
         FROM ruangan_alat
         WHERE id = :id"
    );

    $stmtItem->execute([':id' => $p['ruangan_alat_id']]);
    $item = $stmtItem->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        return true;
    }

    $sql = "SELECT COALESCE(SUM(jumlah), 0) AS total_terpakai
            FROM peminjaman
            WHERE ruangan_alat_id = :id
              AND id <> :peminjaman_id
              AND status IN ('pending', 'disetujui')
              AND TIMESTAMP(tanggal_pinjam, jam_mulai)
                    < TIMESTAMP(:tgl_kembali, :jam_selesai)
              AND TIMESTAMP(tanggal_kembali, jam_selesai)
                    > TIMESTAMP(:tgl_pinjam, :jam_mulai)";

    $stmt = $this->conn->prepare($sql);

    $stmt->execute([
        ':id' => $p['ruangan_alat_id'],
        ':peminjaman_id' => $p['id'],
        ':tgl_pinjam' => $p['tanggal_pinjam'],
        ':tgl_kembali' => $p['tanggal_kembali'],
        ':jam_mulai' => $p['jam_mulai'],
        ':jam_selesai' => $p['jam_selesai']
    ]);

    $totalTerpakai = (int)(
        $stmt->fetch(PDO::FETCH_ASSOC)['total_terpakai'] ?? 0
    );

    $jumlahDiminta = (int)$p['jumlah'];

    if ($item['jenis'] === 'ruangan') {
        return ($totalTerpakai + $jumlahDiminta) > 1;
    }

    return ($totalTerpakai + $jumlahDiminta) > (int)$item['jumlah_total'];
    }


    
    public function ubahStatus($peminjaman_id, $aksi, $catatan_admin = '') {

    $catatan = trim($catatan_admin);

    if ($aksi !== 'setuju' && $aksi !== 'tolak') {
        return ['status' => false, 'msg' => 'Aksi tidak valid.'];
    }

    if ($aksi === 'tolak' && $catatan === '') {
        return ['status' => false, 'msg' => 'Alasan penolakan wajib diisi pada kolom catatan!'];
    }

    try {
        $this->conn->beginTransaction();

        // Ambil pengajuan yang akan diproses
        $stmt = $this->conn->prepare(
            "SELECT * FROM peminjaman WHERE id = :id FOR UPDATE"
        );
        $stmt->execute([':id' => $peminjaman_id]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$p) {
            $this->conn->rollBack();
            return ['status' => false, 'msg' => 'Data tidak ditemukan.'];
        }

        if ($p['status'] !== 'pending') {
            $this->conn->rollBack();
            return ['status' => false, 'msg' => 'Status sudah diproses.'];
        }

        $statusBaru = ($aksi === 'setuju') ? 'disetujui' : 'ditolak';
        $qty = max(1, (int)($p['jumlah'] ?? 1));

        if ($statusBaru === 'disetujui') {

            // Kunci data inventaris selama pemeriksaan
            $stmtItem = $this->conn->prepare(
                "SELECT jenis, jumlah_total, jumlah_tersedia
                 FROM ruangan_alat
                 WHERE id = :id
                 FOR UPDATE"
            );
            $stmtItem->execute([':id' => $p['ruangan_alat_id']]);
            $item = $stmtItem->fetch(PDO::FETCH_ASSOC);

            if (!$item) {
                $this->conn->rollBack();
                return ['status' => false, 'msg' => 'Inventaris tidak ditemukan.'];
            }

            // Hitung peminjaman lain yang jadwalnya bertabrakan
            $sqlBentrok = "SELECT COALESCE(SUM(jumlah), 0) AS total_terpakai
                           FROM peminjaman
                           WHERE ruangan_alat_id = :id
                             AND id <> :peminjaman_id
                             AND status IN ('pending', 'disetujui')
                             AND TIMESTAMP(tanggal_pinjam, jam_mulai)
                                  < TIMESTAMP(:tgl_kembali, :jam_selesai)
                             AND TIMESTAMP(tanggal_kembali, jam_selesai)
                                  > TIMESTAMP(:tgl_pinjam, :jam_mulai)";

            $stmtBentrok = $this->conn->prepare($sqlBentrok);
            $stmtBentrok->execute([
                ':id' => $p['ruangan_alat_id'],
                ':peminjaman_id' => $peminjaman_id,
                ':tgl_pinjam' => $p['tanggal_pinjam'],
                ':tgl_kembali' => $p['tanggal_kembali'],
                ':jam_mulai' => $p['jam_mulai'],
                ':jam_selesai' => $p['jam_selesai']
            ]);

            $totalTerpakai = (int)(
                $stmtBentrok->fetch(PDO::FETCH_ASSOC)['total_terpakai'] ?? 0
            );

            $kapasitas = ($item['jenis'] === 'ruangan')
                ? 1
                : (int)$item['jumlah_total'];

            if (($totalTerpakai + $qty) > $kapasitas) {
                $this->conn->rollBack();
                return [
                    'status' => false,
                    'msg' => 'Jadwal tidak dapat disetujui karena kapasitas inventaris pada waktu tersebut tidak mencukupi.'
                ];
            }

            // Periksa stok fisik yang belum dikembalikan
            $upd = $this->conn->prepare(
                "UPDATE ruangan_alat
                 SET jumlah_tersedia = jumlah_tersedia - :qty,
                     status = IF(jumlah_tersedia - :qty <= 0, 'dipinjam', 'tersedia')
                 WHERE id = :id AND jumlah_tersedia >= :qty"
            );

            $upd->execute([
                ':qty' => $qty,
                ':id' => $p['ruangan_alat_id']
            ]);

            if ($upd->rowCount() === 0) {
                $this->conn->rollBack();
                return [
                    'status' => false,
                    'msg' => "Stok inventaris tidak mencukupi untuk menyetujui peminjaman ($qty unit)."
                ];
            }
        }

        // Perbarui status pengajuan
        $stmtUpdate = $this->conn->prepare(
            "UPDATE peminjaman
             SET status = :s,
                 catatan_admin = :catatan,
                 notif_dibaca = 0
             WHERE id = :id"
        );

        $stmtUpdate->execute([
            ':s' => $statusBaru,
            ':catatan' => ($catatan !== '' ? $catatan : null),
            ':id' => $peminjaman_id
        ]);

        $this->conn->commit();

        return [
            'status' => true,
            'msg' => "Peminjaman berhasil di-$statusBaru."
        ];

    } catch (Exception $e) {

        if ($this->conn->inTransaction()) {
            $this->conn->rollBack();
        }

        return [
            'status' => false,
            'msg' => 'Error: ' . $e->getMessage()
        ];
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
