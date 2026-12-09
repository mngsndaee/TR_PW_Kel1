
<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../controllers/AdminController.php';

$c = new AdminController();
$rows = $c->getAllInventaris();

$pesan = $_SESSION['pesan_inventaris'] ?? '';
unset($_SESSION['pesan_inventaris']);


$namaAdmin = $_SESSION['nama'] ?? 'Admin';

// Menghitung statistik inventaris
$totalInventaris = count($rows);
$totalAlat = 0;
$totalRuangan = 0;
$totalTersedia = 0;

foreach ($rows as $r) {
    if (($r['jenis'] ?? '') === 'alat') {
        $totalAlat++;
    } elseif (($r['jenis'] ?? '') === 'ruangan') {
        $totalRuangan++;
    }

    $totalTersedia += (int)($r['jumlah_tersedia'] ?? 0);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Inventaris | LabPinjam</title>

    <link rel="stylesheet" href="../../public/css/style.css?v=2">
</head>

<body class="admin-inventory-page">

<header class="main-header">
    <div class="header-content">

        <a href="approval.php" class="brand">
            <span class="brand-icon">L</span>
            <span>Lab<span class="brand-highlight">Pinjam</span></span>
        </a>

        <nav class="main-nav">
            <a href="approval.php">Persetujuan</a>
            <a href="inventaris.php" class="active">Kelola Inventaris</a>
            <a href="../user/daftar_inventaris.php">Lihat Inventaris</a>
            <a href="../auth/logout.php" class="logout-link">Keluar</a>
        </nav>

    </div>
</header>

<main class="admin-inventory-container">

    <!-- Banner -->
    <section class="welcome-section">
        <div class="welcome-content">
            <span class="welcome-label">ADMINISTRATOR PANEL</span>

            <h1>Kelola Inventaris</h1>

            <p>
                Halo, <?= htmlspecialchars($namaAdmin) ?>!
                Kelola data alat dan ruangan laboratorium dengan mudah melalui halaman ini.
            </p>
        </div>

        <div class="welcome-decoration">▤</div>
    </section>

    <!-- Notifikasi -->
    <?php if ($pesan): ?>
        <div class="inventory-alert">
            <span>✓</span>
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- Statistik -->
    <section class="admin-inventory-stats">

        <div class="admin-inventory-stat">
            <div class="admin-inventory-icon inventory-blue">▤</div>
            <div>
                <p>Total Inventaris</p>
                <h2><?= $totalInventaris ?></h2>
            </div>
        </div>

        <div class="admin-inventory-stat">
            <div class="admin-inventory-icon inventory-purple">▣</div>
            <div>
                <p>Total Alat</p>
                <h2><?= $totalAlat ?></h2>
            </div>
        </div>

        <div class="admin-inventory-stat">
            <div class="admin-inventory-icon inventory-orange">⌂</div>
            <div>
                <p>Total Ruangan</p>
                <h2><?= $totalRuangan ?></h2>
            </div>
        </div>

        <div class="admin-inventory-stat">
            <div class="admin-inventory-icon inventory-green">✓</div>
            <div>
                <p>Unit Tersedia</p>
                <h2><?= $totalTersedia ?></h2>
            </div>
        </div>

    </section>

    <!-- Tabel Inventaris -->
    <section class="admin-inventory-content">

        <div class="admin-inventory-heading">
            <div>
                <h2>Daftar Inventaris</h2>
                <p>Kelola seluruh data alat dan ruangan laboratorium.</p>
            </div>

            <a href="tambah_inventaris.php" class="add-inventory-button">
                + Tambah Inventaris
            </a>
        </div>

        <?php if (empty($rows)): ?>

            <div class="admin-inventory-empty">
                <div class="inventory-empty-icon">▤</div>
                <h3>Belum Ada Data Inventaris</h3>
                <p>
                    Data alat dan ruangan belum tersedia.
                    Silakan tambahkan inventaris baru.
                </p>

                <a href="tambah_inventaris.php" class="add-inventory-button">
                    + Tambah Inventaris
                </a>
            </div>

        <?php else: ?>

            <div class="admin-inventory-table-wrapper">
                <table class="admin-inventory-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Inventaris</th>
                            <th>Jenis</th>
                            <th>Lokasi</th>
                            <th>Jumlah Total</th>
                            <th>Jumlah Tersedia</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($rows as $i => $r): ?>
                            <?php
                                $status = strtolower($r['status'] ?? '');
                                $statusClass = in_array(
                                    $status,
                                    ['tersedia', 'dipinjam', 'rusak']
                                ) ? $status : 'lainnya';

                                $jenis = strtolower($r['jenis'] ?? '');
                            ?>

                            <tr>
                                <td><?= $i + 1 ?></td>

                                <td class="inventory-name">
                                    <?= htmlspecialchars($r['nama'] ?? '-') ?>
                                </td>

                                <td>
                                    <span class="inventory-type <?= $jenis ?>">
                                        <?= htmlspecialchars(ucfirst($jenis ?: '-')) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($r['lokasi'] ?? '-') ?>
                                </td>

                                <td class="inventory-number">
                                    <?= (int)$r['jumlah_total'] ?>
                                </td>

                                <td class="inventory-number">
                                    <?= (int)$r['jumlah_tersedia'] ?>
                                </td>

                                <td>
                                    <span class="inventory-status <?= $statusClass ?>">
                                        <?= htmlspecialchars(ucfirst($status ?: '-')) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="inventory-action-group">

                                        <a href="edit_inventaris.php?id=<?= (int)$r['id'] ?>"
                                           class="inventory-edit-button">
                                            ✎ Edit
                                        </a>

                                        <form method="POST"
                                              action="proses_inventaris.php"
                                              class="inventory-delete-form"
                                              onsubmit="return confirm('Yakin ingin menghapus inventaris ini?')">

                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">

                                            <button type="submit" class="inventory-delete-button">
                                                ✕ Hapus
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="admin-inventory-footer">
                Menampilkan <?= $totalInventaris ?> data inventaris.
            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
