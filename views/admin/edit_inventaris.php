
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Inventaris</title>
    <link rel="stylesheet" href="../../public/css/style.css">
</head>
<body class="admin-inventory-page">

<header class="admin-inventory-header">
    <div class="admin-inventory-brand">
        <div class="admin-inventory-logo">L</div>
        <div>
            <h2>Lab<span>Borrow</span></h2>
            <p>Sistem Peminjaman Laboratorium</p>
        </div>
    </div>

    <nav class="admin-inventory-nav">
        <a href="approval.php">Persetujuan</a>
        <a href="inventaris.php" class="active">Kelola Inventaris</a>
        <a href="../auth/logout.php">Logout</a>
    </nav>
</header>

<main class="add-inventory-container">

    <section class="add-inventory-banner">
        <div>
            <span class="add-inventory-eyebrow">MANAJEMEN INVENTARIS</span>
            <h1>Edit Inventaris</h1>
            <p>Perbarui informasi inventaris sesuai dengan data terbaru.</p>
        </div>
        <div class="add-inventory-banner-icon">✎</div>
    </section>

    <div class="add-inventory-breadcrumb">
        <a href="inventaris.php">Kelola Inventaris</a>
        <span>/</span>
        <strong>Edit Inventaris</strong>
    </div>

    <section class="add-inventory-card">

        <div class="add-inventory-card-heading">
            <div>
                <h2>Informasi Inventaris</h2>
                <p>Silakan ubah informasi yang ingin diperbarui.</p>
            </div>
            <span class="add-inventory-required">* Wajib diisi</span>
        </div>

        <form action="proses_inventaris.php" method="POST" class="add-inventory-form">

            <input type="hidden" name="aksi" value="update">
            <input type="hidden" name="id" value="<?= htmlspecialchars($item['id']) ?>">

            <div class="add-inventory-grid">

                <div class="add-inventory-field full">
                    <label for="nama">Nama Inventaris <span>*</span></label>
                    <input type="text" id="nama" name="nama"
                           value="<?= htmlspecialchars($item['nama']) ?>"
                           placeholder="Masukkan nama inventaris" required>
                </div>

                <div class="add-inventory-field">
                    <label for="jenis">Jenis Inventaris <span>*</span></label>
                    <select id="jenis" name="jenis" required>
                        <option value="alat" <?= $item['jenis'] == 'alat' ? 'selected' : '' ?>>Alat</option>
                        <option value="ruangan" <?= $item['jenis'] == 'ruangan' ? 'selected' : '' ?>>Ruangan</option>
                    </select>
                </div>

                <div class="add-inventory-field">
                    <label for="lokasi">Lokasi</label>
                    <input type="text" id="lokasi" name="lokasi"
                           value="<?= htmlspecialchars($item['lokasi'] ?? '') ?>"
                           placeholder="Masukkan lokasi inventaris">
                </div>

                <div class="add-inventory-field">
                    <label for="jumlah_total">Jumlah Total <span>*</span></label>
                    <input type="number" id="jumlah_total" name="jumlah_total"
                           min="1"
                           value="<?= htmlspecialchars($item['jumlah_total']) ?>"
                           required>
                </div>

                <div class="add-inventory-field">
                    <label for="jumlah_tersedia">Jumlah Tersedia <span>*</span></label>
                    <input type="number" id="jumlah_tersedia" name="jumlah_tersedia"
                           min="0"
                           value="<?= htmlspecialchars($item['jumlah_tersedia']) ?>"
                           required>
                </div>

                <div class="add-inventory-field full">
                    <label for="status">Status <span>*</span></label>
                    <select id="status" name="status" required>
                        <option value="tersedia" <?= $item['status'] == 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                        <option value="dipinjam" <?= $item['status'] == 'dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
                        <option value="rusak" <?= $item['status'] == 'rusak' ? 'selected' : '' ?>>Rusak</option>
                    </select>
                </div>

                <div class="add-inventory-field full">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="4"
                              placeholder="Tambahkan keterangan inventaris..."><?= htmlspecialchars($item['deskripsi'] ?? '') ?></textarea>
                </div>

            </div>

            <div class="add-inventory-actions">
                <a href="inventaris.php" class="add-inventory-cancel">Batal</a>
                <button type="submit" class="add-inventory-submit">
                    Simpan Perubahan
                </button>
            </div>

        </form>
    </section>

</main>

</body>
</html>
