<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../auth/login.php"); exit; }
require_once __DIR__ . '/../../config/database.php';
$db = new Database();
$rows = $db->conn->query("SELECT * FROM ruangan_alat ORDER BY jenis, nama")->fetchAll(PDO::FETCH_ASSOC);
$pesan = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
?>

<?php
$totalItem = count($rows);
$totalAlat = count(array_filter($rows, fn($r) => $r['jenis'] === 'alat'));
$totalRuangan = count(array_filter($rows, fn($r) => $r['jenis'] === 'ruangan'));
$totalTersedia = count(array_filter($rows, fn($r) => $r['status'] === 'tersedia'));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventaris Laboratorium</title>
    <link rel="stylesheet" href="../../public/css/style.css">
</head>
<body class="inventory-page">

<header class="main-header">
    <div class="brand">
        <div class="brand-logo">LAB</div>
        <div>
            <strong>LABORATORY</strong>
            <small>Management System</small>
        </div>
    </div>

    <nav>
        <a href="daftar_inventaris.php" class="active">Inventaris</a>
        <a href="riwayat.php">Riwayat Saya</a>
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="../admin/approval.php">Panel Admin</a>
        <?php endif; ?>
        <a href="../auth/logout.php" class="logout-link">Logout</a>
    </nav>
</header>

<main class="dashboard-content">

    <section class="welcome-section">
        <div>
            <span class="section-label">LABORATORY MANAGEMENT</span>
            <h1>Daftar Inventaris</h1>
            <p>Halo, <?= htmlspecialchars($_SESSION['nama'] ?? 'Pengguna') ?>!
               Temukan alat dan ruangan yang kamu butuhkan.</p>
        </div>
        <div class="welcome-icon">🔬</div>
    </section>

    <?php if ($pesan): ?>
        <div class="approval-alert" style="margin-top: 20px;">
            <span>ℹ</span>
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <section class="stats-grid">
        <div class="stat-card">
            <span>Total Inventaris</span>
            <h2><?= $totalItem ?></h2>
            <small>Seluruh data inventaris</small>
        </div>

        <div class="stat-card">
            <span>Peralatan</span>
            <h2><?= $totalAlat ?></h2>
            <small>Jumlah jenis alat</small>
        </div>

        <div class="stat-card">
            <span>Ruangan</span>
            <h2><?= $totalRuangan ?></h2>
            <small>Jumlah ruangan</small>
        </div>

        <div class="stat-card">
            <span>Tersedia</span>
            <h2><?= $totalTersedia ?></h2>
            <small>Inventaris siap dipinjam</small>
        </div>
    </section>

    <section class="inventory-section">
        <div class="section-heading">
            <div>
                <h2>Inventaris Laboratorium</h2>
                <p>Daftar alat dan ruangan yang tersedia di laboratorium.</p>
            </div>
        </div>

        <div class="search-area">
            <input type="text" id="searchBox"
                   placeholder="Cari nama inventaris...">

            <select id="filterJenis">
                <option value="">Semua Jenis</option>
                <option value="ruangan">Ruangan</option>
                <option value="alat">Alat</option>
            </select>
        </div>

        <div class="table-container">
            <table id="tabelInventaris">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Inventaris</th>
                        <th>Jenis</th>
                        <th>Lokasi</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="7" class="empty-state">
                            <div class="empty-icon">📦</div>
                            <strong>Belum Ada Inventaris</strong>
                            <p>Data alat dan ruangan belum ditambahkan.</p>
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($rows as $i => $r): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td class="nama"><?= htmlspecialchars($r['nama']) ?></td>
                        <td class="jenis"><?= htmlspecialchars($r['jenis']) ?></td>
                        <td><?= htmlspecialchars($r['lokasi'] ?? '-') ?></td>
                        <td><?= $r['jumlah_tersedia'] ?>/<?= $r['jumlah_total'] ?></td>
                        <td>
                            <span class="status-label">
                                <?= htmlspecialchars($r['status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($r['status'] === 'tersedia' && $r['jumlah_tersedia'] > 0): ?>
                                <a class="borrow-button"
                                   href="form_pinjam.php?id=<?= $r['id'] ?>">Pinjam</a>
                            <?php else: ?>
                                <span>Tidak tersedia</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<script src="../../public/js/script.js"></script>
</body>
</html>
