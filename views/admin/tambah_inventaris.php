
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Inventaris</title>
</head>
<body>

<h2>Tambah Inventaris</h2>

<form action="proses_inventaris.php" method="POST">

    <input type="hidden" name="aksi" value="tambah">

    <label>Nama Inventaris</label><br>
    <input type="text" name="nama" required>
    <br><br>

    <label>Jenis</label><br>
    <select name="jenis" required>
        <option value="">-- Pilih Jenis --</option>
        <option value="alat">Alat</option>
        <option value="ruangan">Ruangan</option>
    </select>
    <br><br>

    <label>Lokasi</label><br>
    <input type="text" name="lokasi">
    <br><br>

    <label>Jumlah Total</label><br>
    <input type="number" name="jumlah_total" min="1" value="1" required>
    <br><br>

    <label>Jumlah Tersedia</label><br>
    <input type="number" name="jumlah_tersedia" min="0" value="1" required>
    <br><br>

    <label>Status</label><br>
    <select name="status" required>
        <option value="tersedia">Tersedia</option>
        <option value="dipinjam">Dipinjam</option>
        <option value="rusak">Rusak</option>
    </select>
    <br><br>

    <label>Deskripsi</label><br>
    <textarea name="deskripsi"></textarea>
    <br><br>

    <button type="submit">Simpan Inventaris</button>
    <a href="inventaris.php">Batal</a>

</form>

</body>
</html>
