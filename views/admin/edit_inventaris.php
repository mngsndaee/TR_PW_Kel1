
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../controllers/AdminController.php';

$c = new AdminController();

$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: inventaris.php");
    exit;
}

$item = $c->getInventarisById($id);

if (!$item) {
    header("Location: inventaris.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Inventaris</title>
</head>
<body>

<h2>Edit Inventaris</h2>

<form action="proses_inventaris.php" method="POST">

    <input type="hidden" name="aksi" value="update">
    <input type="hidden" name="id" value="<?= htmlspecialchars($item['id']) ?>">

    <label>Nama Inventaris</label><br>
    <input type="text" name="nama"
        value="<?= htmlspecialchars($item['nama']) ?>" required>
    <br><br>

    <label>Jenis</label><br>
    <select name="jenis" required>
        <option value="alat" <?= $item['jenis'] == 'alat' ? 'selected' : '' ?>>Alat</option>
        <option value="ruangan" <?= $item['jenis'] == 'ruangan' ? 'selected' : '' ?>>Ruangan</option>
    </select>
    <br><br>

    <label>Lokasi</label><br>
    <input type="text" name="lokasi"
        value="<?= htmlspecialchars($item['lokasi'] ?? '') ?>">
    <br><br>

    <label>Jumlah Total</label><br>
    <input type="number" name="jumlah_total" min="1"
        value="<?= htmlspecialchars($item['jumlah_total']) ?>" required>
    <br><br>

    <label>Jumlah Tersedia</label><br>
    <input type="number" name="jumlah_tersedia" min="0"
        value="<?= htmlspecialchars($item['jumlah_tersedia']) ?>" required>
    <br><br>

    <label>Status</label><br>
    <select name="status" required>
        <option value="tersedia" <?= $item['status'] == 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
        <option value="dipinjam" <?= $item['status'] == 'dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
        <option value="rusak" <?= $item['status'] == 'rusak' ? 'selected' : '' ?>>Rusak</option>
    </select>
    <br><br>

    <label>Deskripsi</label><br>
    <textarea name="deskripsi"><?= htmlspecialchars($item['deskripsi'] ?? '') ?></textarea>
    <br><br>

    <button type="submit">Simpan Perubahan</button>
    <a href="inventaris.php">Batal</a>

</form>

</body>
</html>
