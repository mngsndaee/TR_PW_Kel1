
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../controllers/AdminController.php';

$c = new AdminController();
$rows = $c->getAllInventaris();
$pesan = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Inventaris</title>
</head>
<body>

<h2>Kelola Inventaris Alat & Ruangan</h2>

<p>
    Admin: <b><?= htmlspecialchars($_SESSION['nama']) ?></b> |
    <a href="approval.php">Panel Approval</a> |
    <a href="../user/daftar_inventaris.php">Lihat Halaman User</a> |
    <a href="../auth/logout.php">Logout</a>
</p>

<?php if ($pesan): ?>
    <p style="color:green;">
        <?= htmlspecialchars($pesan) ?>
    </p>
<?php endif; ?>

<p>
    <a href="tambah_inventaris.php">+ Tambah Inventaris</a>
</p>

<table border="1" cellpadding="8" cellspacing="0">
    <thead>
        <tr>
            <th>No</th>
            <th>Nama</th>
            <th>Jenis</th>
            <th>Lokasi</th>
            <th>Jumlah Total</th>
            <th>Jumlah Tersedia</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>

    <tbody>
    <?php if (empty($rows)): ?>
        <tr>
            <td colspan="8">Belum ada data inventaris.</td>
        </tr>
    <?php else: ?>
        <?php foreach ($rows as $i => $r): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= htmlspecialchars($r['nama']) ?></td>
            <td><?= htmlspecialchars($r['jenis']) ?></td>
            <td><?= htmlspecialchars($r['lokasi'] ?? '-') ?></td>
            <td><?= $r['jumlah_total'] ?></td>
            <td><?= $r['jumlah_tersedia'] ?></td>
            <td><?= htmlspecialchars($r['status']) ?></td>
            <td>
                <a href="edit_inventaris.php?id=<?= $r['id'] ?>">Edit</a>

                |

                <form method="POST"
                      action="proses_inventaris.php"
                      style="display:inline"
                      onsubmit="return confirm('Yakin ingin menghapus inventaris ini?')">

                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= $r['id'] ?>">

                    <button type="submit">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

</body>
</html>
