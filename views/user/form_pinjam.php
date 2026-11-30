<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../auth/login.php"); exit; }
require_once __DIR__ . '/../../config/database.php';
$db = new Database();
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->conn->prepare("SELECT * FROM ruangan_alat WHERE id = :id");
$stmt->execute([':id' => $id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$item) { die("Item tidak ditemukan."); }
?>
<!DOCTYPE html>
<html>
<head><title>Form Peminjaman</title></head>
<body>
<p><a href="daftar_inventaris.php">&larr; Kembali</a></p>
<h2>Form Peminjaman: <?= htmlspecialchars($item['nama']) ?></h2>
<p>Jenis: <?= $item['jenis'] ?> | Lokasi: <?= htmlspecialchars($item['lokasi']) ?></p>

<form id="formPinjam" method="POST" action="proses_pinjam.php">
    <input type="hidden" name="ruangan_alat_id" value="<?= $item['id'] ?>">
    <p>Tanggal Pinjam: <input type="date" id="tanggal_pinjam" name="tanggal_pinjam" required></p>
    <p>Tanggal Kembali: <input type="date" id="tanggal_kembali" name="tanggal_kembali" required></p>
    <p>Jam Mulai: <input type="time" id="jam_mulai" name="jam_mulai" required></p>
    <p>Jam Selesai: <input type="time" id="jam_selesai" name="jam_selesai" required></p>
    <p>Keperluan: <textarea name="keperluan" required></textarea></p>
    <button type="submit">Ajukan Peminjaman</button>
</form>
<script src="../../public/js/script.js"></script>
</body>
</html>