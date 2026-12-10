<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';

$db = new Database();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->conn->prepare("SELECT * FROM ruangan_alat WHERE id = :id");
$stmt->execute([':id' => $id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    die("Item tidak ditemukan.");
}

$stokTersedia = max(0, (int)$item['jumlah_tersedia']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Peminjaman - Laboratorium</title>
    <link rel="stylesheet" href="../../public/css/style.css">
</head>

<body class="form-pinjam-page">

<header class="main-header">
    <div class="brand">
        <div class="brand-logo">LAB</div>
        <div>
            <strong>LABORATORY</strong>
            <small>Management System</small>
        </div>
    </div>

    <nav>
        <a href="daftar_inventaris.php">Inventaris</a>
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
            <h1>Form Peminjaman</h1>
            <p>Lengkapi formulir untuk mengajukan peminjaman inventaris.</p>
        </div>
        <div class="welcome-icon">📝</div>
    </section>

    <div class="back-link">
        <a href="daftar_inventaris.php">← Kembali ke Daftar Inventaris</a>
    </div>

    <section class="form-item-info">
        <div class="item-icon">🔬</div>
        <div>
            <small>INVENTARIS YANG DIPILIH</small>
            <h2><?= htmlspecialchars($item['nama']) ?></h2>
            <p>
                Jenis: <?= htmlspecialchars(ucfirst($item['jenis'])) ?>
                &nbsp; | &nbsp;
                Lokasi: <?= htmlspecialchars($item['lokasi'] ?? '-') ?>
                &nbsp; | &nbsp;
                Tersedia: <strong><?= $stokTersedia ?> / <?= (int)$item['jumlah_total'] ?> unit</strong>
            </p>
        </div>
    </section>

    <section class="loan-form-section">

        <div class="section-heading">
            <h2>Informasi Peminjaman</h2>
            <p>Isi semua informasi berikut dengan benar.</p>
        </div>

        <form id="formPinjam" method="POST" action="proses_pinjam.php">

            <input type="hidden" name="ruangan_alat_id"
                   value="<?= (int)$item['id'] ?>">

            <div class="loan-form-grid">

                <div class="form-group">
                    <label for="tanggal_pinjam">Tanggal Pinjam</label>
                    <input type="date" id="tanggal_pinjam"
                           name="tanggal_pinjam" required>
                </div>

                <div class="form-group">
                    <label for="tanggal_kembali">Tanggal Kembali</label>
                    <input type="date" id="tanggal_kembali"
                           name="tanggal_kembali" required>
                </div>

                <div class="form-group">
                    <label for="jam_mulai">Jam Mulai</label>
                    <input type="time" id="jam_mulai"
                           name="jam_mulai" required>
                </div>

                <div class="form-group">
                    <label for="jam_selesai">Jam Selesai</label>
                    <input type="time" id="jam_selesai"
                           name="jam_selesai" required>
                </div>

                <div class="form-group full-width">
                    <label for="jumlah">Jumlah Pinjam (Tersedia: <?= $stokTersedia ?> unit)</label>
                    <input type="number" id="jumlah" name="jumlah"
                           min="1" max="<?= max(1, $stokTersedia) ?>"
                           value="1" required>
                </div>

                <div class="form-group full-width">
                    <label for="keperluan">Keperluan Peminjaman</label>
                    <textarea id="keperluan" name="keperluan"
                              placeholder="Tuliskan tujuan peminjaman..."
                              required></textarea>
                </div>

            </div>

            <div class="form-actions">
                <a href="daftar_inventaris.php" class="cancel-button">
                    Batal
                </a>

                <button type="submit" <?= ($stokTersedia <= 0 || $item['status'] !== 'tersedia') ? 'disabled' : '' ?>>
                    Ajukan Peminjaman →
                </button>
            </div>

        </form>
    </section>

</main>

<script src="../../public/js/script.js"></script>

</body>
</html>
