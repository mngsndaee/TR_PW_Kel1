<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php"); exit;
}
require_once __DIR__ . '/../../controllers/AdminController.php';
$c = new AdminController();
$pending   = $c->getPengajuanPending();
$disetujui = $c->getPengajuanDisetujui();
$pesan = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html>
<head><title>Panel Admin - Approval</title></head>
<body>
<<p>Admin: <b><?= htmlspecialchars($_SESSION['nama']) ?></b> |
   <a href="inventaris.php">Kelola Inventaris</a> |
   <a href="../user/daftar_inventaris.php">Lihat Inventaris</a> |
   <a href="../auth/logout.php">Logout</a>
</p>
<?php if ($pesan) echo "<p style='color:green'>$pesan</p>"; ?>

<h2>Pengajuan Menunggu Approval</h2>
<table border="1" cellpadding="8">
    <tr>
        <th>No</th><th>Pemohon</th><th>Item</th><th>Tanggal</th><th>Jam</th>
        <th>Keperluan</th><th>Aksi</th>
    </tr>
    <?php if (!$pending): ?>
        <tr><td colspan="7">Tidak ada pengajuan pending.</td></tr>
    <?php endif; ?>
    <?php foreach ($pending as $i => $p): ?>
    <tr>
        <td><?= $i+1 ?></td>
        <td><?= htmlspecialchars($p['nama_user']) ?></td>
        <td><?= htmlspecialchars($p['nama_item']) ?> (<?= $p['jenis'] ?>)</td>
        <td><?= $p['tanggal_pinjam'] ?> s/d <?= $p['tanggal_kembali'] ?></td>
        <td><?= $p['jam_mulai'] ?> - <?= $p['jam_selesai'] ?></td>
        <td><?= htmlspecialchars($p['keperluan']) ?></td>
        <td>
            <form method="POST" action="proses_approval.php" style="display:inline">
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <button name="aksi" value="setuju">Setuju</button>
                <button name="aksi" value="tolak">Tolak</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

<h2 style="margin-top:30px">Peminjaman Disetujui (aktif)</h2>
<table border="1" cellpadding="8">
    <tr>
        <th>No</th><th>Pemohon</th><th>Item</th><th>Tanggal</th><th>Aksi</th>
    </tr>
    <?php if (!$disetujui): ?>
        <tr><td colspan="5">Belum ada peminjaman aktif.</td></tr>
    <?php endif; ?>
    <?php foreach ($disetujui as $i => $p): ?>
    <tr>
        <td><?= $i+1 ?></td>
        <td><?= htmlspecialchars($p['nama_user']) ?></td>
        <td><?= htmlspecialchars($p['nama_item']) ?></td>
        <td><?= $p['tanggal_pinjam'] ?> s/d <?= $p['tanggal_kembali'] ?></td>
        <td>
            <form method="POST" action="proses_approval.php" style="display:inline">
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <button name="aksi" value="selesai">Tandai Selesai</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</body>
</html>