<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../auth/login.php"); exit; }
require_once __DIR__ . '/../../config/database.php';
$db = new Database();
$rows = $db->conn->query("SELECT * FROM ruangan_alat ORDER BY jenis, nama")->fetchAll(PDO::FETCH_ASSOC);
$pesan = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html>
<head><title>Daftar Inventaris</title></head>
<body>
<p>Halo, <b><?= htmlspecialchars($_SESSION['nama'] ?? 'Pengguna') ?></b> |
   <a href="riwayat.php">Riwayat Saya</a> |
   <?php if ($_SESSION['role']==='admin'): ?><a href="../admin/approval.php">Panel Admin</a> | <?php endif; ?>
   <a href="../auth/logout.php">Logout</a>
</p>
<?php if ($pesan) echo "<p style='color:green'>$pesan</p>"; ?>

<h2>Daftar Alat & Ruangan</h2>
<input type="text" id="searchBox" placeholder="Cari nama...">
<select id="filterJenis">
    <option value="">Semua Jenis</option>
    <option value="ruangan">Ruangan</option>
    <option value="alat">Alat</option>
</select>

<table border="1" cellpadding="8" id="tabelInventaris">
    <thead>
        <tr>
            <th>No</th><th>Nama</th><th>Jenis</th><th>Lokasi</th>
            <th>Tersedia</th><th>Status</th><th>Aksi</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $i => $r): ?>
        <tr>
            <td><?= $i+1 ?></td>
            <td class="nama"><?= htmlspecialchars($r['nama']) ?></td>
            <td class="jenis"><?= $r['jenis'] ?></td>
            <td><?= htmlspecialchars($r['lokasi']) ?></td>
            <td><?= $r['jumlah_tersedia'] . '/' . $r['jumlah_total'] ?></td>
            <td><?= $r['status'] ?></td>
            <td>
                <?php if ($r['status']==='tersedia' && $r['jumlah_tersedia']>0): ?>
                    <a href="form_pinjam.php?id=<?= $r['id'] ?>">Pinjam</a>
                <?php else: ?>
                    <span>Tidak tersedia</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<script src="../../public/js/script.js"></script>
</body>
</html>