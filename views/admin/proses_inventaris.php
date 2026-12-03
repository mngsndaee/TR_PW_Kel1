
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../controllers/AdminController.php';

$c = new AdminController();

$aksi = $_POST['aksi'] ?? '';

try {

    if ($aksi === 'tambah' || $aksi === 'update') {

        $nama = trim($_POST['nama'] ?? '');
        $jenis = $_POST['jenis'] ?? '';
        $lokasi = trim($_POST['lokasi'] ?? '');
        $jumlah_total = filter_var($_POST['jumlah_total'] ?? null, FILTER_VALIDATE_INT);
        $jumlah_tersedia = filter_var($_POST['jumlah_tersedia'] ?? null, FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? '';
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if ($nama === '' || !in_array($jenis, ['alat', 'ruangan'], true)
            || $jumlah_total === false || $jumlah_total < 1
            || $jumlah_tersedia === false || $jumlah_tersedia < 0
            || $jumlah_tersedia > $jumlah_total
            || !in_array($status, ['tersedia', 'dipinjam', 'rusak'], true)) {
            throw new Exception("Data inventaris tidak valid. Periksa kembali isianmu.");
        }

        $data = [
            'nama' => $nama,
            'jenis' => $jenis,
            'lokasi' => $lokasi,
            'jumlah_total' => $jumlah_total,
            'jumlah_tersedia' => $jumlah_tersedia,
            'status' => $status,
            'deskripsi' => $deskripsi
        ];

        if ($aksi === 'tambah') {
            $berhasil = $c->tambahInventaris($data);
            $pesan = 'Inventaris berhasil ditambahkan!';
        } else {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

            if (!$id || $id < 1) {
                throw new Exception("ID inventaris tidak valid.");
            }

            $berhasil = $c->updateInventaris($id, $data);
            $pesan = 'Inventaris berhasil diperbarui!';
        }

        if (!$berhasil) {
            throw new Exception("Inventaris gagal disimpan.");
        }

    } elseif ($aksi === 'hapus') {

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id < 1) {
            throw new Exception("ID inventaris tidak valid.");
        }

        $berhasil = $c->hapusInventaris($id);

        if (!$berhasil) {
            throw new Exception("Inventaris tidak dapat dihapus karena sudah memiliki riwayat peminjaman.");
        }

        $pesan = 'Inventaris berhasil dihapus!';

    } else {
        throw new Exception("Aksi tidak dikenal.");
    }

    $_SESSION['pesan_inventaris'] = $pesan;

} catch (Throwable $e) {
    $_SESSION['pesan_inventaris'] = $e->getMessage();
}

header("Location: inventaris.php");
exit;
