
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../controllers/PeminjamanController.php';

$controller = new PeminjamanController();
$riwayat = $controller->getPeminjamanByUser($_SESSION['user_id']);

$namaUser = $_SESSION['nama'] ?? 'Pengguna';

// Menghitung jumlah peminjaman berdasarkan status
$totalRiwayat = count($riwayat);
$totalPending = 0;
$totalDisetujui = 0;
$totalDitolak = 0;
$totalSelesai = 0;

foreach ($riwayat as $r) {
    $statusHitung = strtolower($r['status'] ?? '');

    if ($statusHitung === 'pending') {
        $totalPending++;
    } elseif ($statusHitung === 'disetujui') {
        $totalDisetujui++;
    } elseif ($statusHitung === 'ditolak') {
        $totalDitolak++;
    } elseif ($statusHitung === 'selesai') {
        $totalSelesai++;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Peminjaman | LabPinjam</title>

    <link rel="stylesheet" href="../../public/css/style.css">
</head>

<body class="history-page">

<header class="main-header">
    <div class="header-content">
        <a href="daftar_inventaris.php" class="brand">
            <span class="brand-icon">L</span>
            <span>Lab<span class="brand-highlight">Pinjam</span></span>
        </a>

        <nav class="main-nav">
            <a href="daftar_inventaris.php">Inventaris</a>
            <a href="riwayat.php" class="active">Riwayat Peminjaman</a>
            <a href="../auth/logout.php" class="logout-link">Keluar</a>
        </nav>
    </div>
</header>

<main class="history-container">

    <!-- Banner Selamat Datang -->
    <section class="welcome-section">
        <div class="welcome-content">
            <span class="welcome-label">RIWAYAT PEMINJAMAN</span>
            <h1>Riwayat Peminjaman</h1>
            <p>
                Halo, <?= htmlspecialchars($namaUser) ?>!
                Pantau semua pengajuan peminjaman alat dan ruangan laboratorium kamu di sini.
            </p>
        </div>

        <div class="welcome-decoration">▤</div>
    </section>

    <!-- Statistik -->
    <section class="history-stats">

        <div class="history-stat-card">
            <div class="history-stat-icon icon-total">▤</div>
            <div>
                <p>Total Pengajuan</p>
                <h2><?= $totalRiwayat ?></h2>
            </div>
        </div>

        <div class="history-stat-card">
            <div class="history-stat-icon icon-pending">◷</div>
            <div>
                <p>Menunggu</p>
                <h2><?= $totalPending ?></h2>
            </div>
        </div>

        <div class="history-stat-card">
            <div class="history-stat-icon icon-approved">✓</div>
            <div>
                <p>Disetujui</p>
                <h2><?= $totalDisetujui ?></h2>
            </div>
        </div>

        <div class="history-stat-card">
            <div class="history-stat-icon icon-finished">★</div>
            <div>
                <p>Selesai</p>
                <h2><?= $totalSelesai ?></h2>
            </div>
        </div>

    </section>

    <!-- Tabel Riwayat -->
    <section class="history-content">

        <div class="history-section-heading">
            <div>
                <h2>Daftar Riwayat</h2>
                <p>Informasi seluruh pengajuan peminjaman kamu.</p>
            </div>

            <a href="daftar_inventaris.php" class="history-back-button">
                ← Kembali ke Inventaris
            </a>
        </div>

        <?php if (empty($riwayat)): ?>

            <div class="history-empty">
                <div class="empty-icon">▤</div>
                <h3>Belum Ada Riwayat Peminjaman</h3>
                <p>
                    Kamu belum pernah mengajukan peminjaman alat atau ruangan.
                    Yuk, mulai ajukan peminjaman sekarang!
                </p>

                <a href="daftar_inventaris.php" class="history-primary-button">
                    Lihat Inventaris
                </a>
            </div>

        <?php else: ?>

            <div class="history-table-wrapper">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Inventaris</th>
                            <th>Jenis</th>
                            <th>Tanggal Pinjam</th>
                            <th>Tanggal Kembali</th>
                            <th>Jam</th>
                            <th>Keperluan</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($riwayat as $i => $r): ?>
                            <?php
                                $status = strtolower($r['status'] ?? '');

                                $kelasStatus = in_array(
                                    $status,
                                    ['pending', 'disetujui', 'ditolak', 'selesai']
                                ) ? $status : 'lainnya';
                            ?>

                            <tr>
                                <td><?= $i + 1 ?></td>

                                <td class="history-item-name">
                                    <?= htmlspecialchars($r['nama_item'] ?? '-') ?>
                                </td>

                                <td>
                                    <span class="history-type">
                                        <?= htmlspecialchars(ucfirst($r['jenis'] ?? '-')) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($r['tanggal_pinjam'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($r['tanggal_kembali'] ?? '-') ?>
                                </td>

                                <td class="history-time">
                                    <?= htmlspecialchars($r['jam_mulai'] ?? '-') ?>
                                    -
                                    <?= htmlspecialchars($r['jam_selesai'] ?? '-') ?>
                                </td>

                                <td class="history-purpose">
                                    <?= htmlspecialchars($r['keperluan'] ?? '-') ?>
                                </td>

                                <td>
                                    <span class="history-status <?= $kelasStatus ?>">
                                        <?= htmlspecialchars(ucfirst($status ?: 'Tidak diketahui')) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="history-table-footer">
                Menampilkan <?= $totalRiwayat ?> data peminjaman.
            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
