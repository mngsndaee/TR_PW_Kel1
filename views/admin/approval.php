<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../controllers/AdminController.php';

$c = new AdminController();

$pending = $c->getPengajuanPending();
$disetujui = $c->getPengajuanDisetujui();

$pesan = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$namaAdmin = $_SESSION['nama'] ?? 'Admin';
$totalPending = count($pending);
$totalDisetujui = count($disetujui);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin | LabPinjam</title>

    <link rel="stylesheet" href="../../public/css/style.css?v=2">
</head>

<body class="approval-page">

<header class="main-header">
    <div class="header-content">

        <a href="approval.php" class="brand">
            <span class="brand-icon">L</span>
            <span>Lab<span class="brand-highlight">Pinjam</span></span>
        </a>

        <nav class="main-nav">
            <a href="approval.php" class="active">Persetujuan</a>
            <a href="inventaris.php">Kelola Inventaris</a>
            <a href="../user/daftar_inventaris.php">Lihat Inventaris</a>
            <a href="../auth/logout.php" class="logout-link">Keluar</a>
        </nav>

    </div>
</header>

<main class="approval-container">

    <!-- Banner -->
    <section class="welcome-section">
        <div class="welcome-content">
            <span class="welcome-label">ADMINISTRATOR PANEL</span>
            <h1>Panel Persetujuan Peminjaman</h1>
            <p>
                Selamat datang, <?= htmlspecialchars($namaAdmin) ?>!
                Kelola pengajuan dan pantau aktivitas peminjaman laboratorium di sini.
            </p>
        </div>

        <div class="welcome-decoration">✓</div>
    </section>

    <!-- Pesan Notifikasi -->
    <?php if ($pesan): ?>
        <div class="approval-alert">
            <span>ℹ</span>
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- Statistik -->
    <section class="approval-stats">

        <div class="approval-stat-card">
            <div class="approval-stat-icon stat-blue">▤</div>
            <div>
                <p>Pengajuan Menunggu</p>
                <h2><?= $totalPending ?></h2>
            </div>
        </div>

        <div class="approval-stat-card">
            <div class="approval-stat-icon stat-green">✓</div>
            <div>
                <p>Peminjaman Disetujui</p>
                <h2><?= $totalDisetujui ?></h2>
            </div>
        </div>

    </section>

    <!-- Pengajuan Pending -->
    <section class="approval-content">

        <div class="approval-heading">
            <div>
                <h2>Pengajuan Menunggu Approval</h2>
                <p>Periksa pengajuan pengguna, berikan catatan/alasan, dan tentukan persetujuannya.</p>
            </div>

            <span class="approval-count">
                <?= $totalPending ?> Pengajuan
            </span>
        </div>

        <?php if (empty($pending)): ?>

            <div class="approval-empty">
                <div class="approval-empty-icon">✓</div>
                <h3>Tidak Ada Pengajuan Pending</h3>
                <p>Semua pengajuan baru akan ditampilkan di bagian ini.</p>
            </div>

        <?php else: ?>

            <div class="approval-table-wrapper">
                <table class="approval-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Pemohon</th>
                            <th>Inventaris</th>
                            <th>Jumlah</th>
                            <th>Tanggal</th>
                            <th>Jam</th>
                            <th>Keperluan</th>
                            <th>Catatan & Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($pending as $i => $p): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>

                                <td class="approval-user">
                                    <?= htmlspecialchars($p['nama_user'] ?? '-') ?>
                                </td>

                                <td>
                                    <strong class="approval-item-name">
                                        <?= htmlspecialchars($p['nama_item'] ?? '-') ?>
                                    </strong>
                                    <span class="approval-item-type">
                                        <?= htmlspecialchars(ucfirst($p['jenis'] ?? '-')) ?>
                                    </span>
                                </td>

                                <td>
                                    <strong><?= (int)($p['jumlah'] ?? 1) ?></strong> unit
                                    <div style="font-size: 11px; color: #64748b;">
                                        (Stok: <?= (int)($p['jumlah_tersedia'] ?? 0) ?>)
                                    </div>
                                </td>

                                <td class="approval-date">
                                    <?= htmlspecialchars($p['tanggal_pinjam'] ?? '-') ?>
                                    <span>s/d</span>
                                    <?= htmlspecialchars($p['tanggal_kembali'] ?? '-') ?>
                                </td>

                                <td class="approval-date">
                                    <?= htmlspecialchars(substr($p['jam_mulai'] ?? '-', 0, 5)) ?>
                                    -
                                    <?= htmlspecialchars(substr($p['jam_selesai'] ?? '-', 0, 5)) ?>
                                </td>

                                <td class="approval-purpose">
                                    <?= htmlspecialchars($p['keperluan'] ?? '-') ?>
                                </td>

                                <td>
                                    <form method="POST" action="proses_approval.php" class="approval-note-form">
                                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">

                                        <textarea name="catatan_admin"
                                                  rows="3"
                                                  class="approval-note-input"
                                                  placeholder="Catatan jika disetujui (syarat/kondisi) atau alasan jika ditolak (wajib saat tolak)..."></textarea>

                                        <div class="approval-actions">
                                            <button type="submit" name="aksi" value="setuju"
                                                class="approval-btn approve-btn">
                                                ✓ Setuju
                                            </button>

                                            <button type="submit" name="aksi" value="tolak"
                                                class="approval-btn reject-btn">
                                                ✕ Tolak
                                            </button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </section>

    <!-- Peminjaman Disetujui -->
    <section class="approval-content approved-section">

        <div class="approval-heading">
            <div>
                <h2>Peminjaman Disetujui (Aktif)</h2>
                <p>Tandai peminjaman sebagai selesai jika sudah dikembalikan.</p>
            </div>

            <span class="approval-count approved-count">
                <?= $totalDisetujui ?> Peminjaman
            </span>
        </div>

        <?php if (empty($disetujui)): ?>

            <div class="approval-empty">
                <div class="approval-empty-icon">▤</div>
                <h3>Belum Ada Peminjaman Aktif</h3>
                <p>Peminjaman yang sudah disetujui akan muncul di bagian ini.</p>
            </div>

        <?php else: ?>

            <div class="approval-table-wrapper">
                <table class="approval-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Pemohon</th>
                            <th>Inventaris</th>
                            <th>Jumlah</th>
                            <th>Jadwal Peminjaman</th>
                            <th>Catatan Admin</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($disetujui as $i => $p): ?>
                            <?php
                                $deadlineTs = strtotime(($p['tanggal_kembali'] ?? '') . ' ' . ($p['jam_selesai'] ?? ''));
                                $isLate = $deadlineTs && (time() > $deadlineTs);
                            ?>
                            <tr>
                                <td><?= $i + 1 ?></td>

                                <td class="approval-user">
                                    <?= htmlspecialchars($p['nama_user'] ?? '-') ?>
                                </td>

                                <td>
                                    <strong class="approval-item-name">
                                        <?= htmlspecialchars($p['nama_item'] ?? '-') ?>
                                    </strong>
                                </td>

                                <td>
                                    <strong><?= (int)($p['jumlah'] ?? 1) ?></strong> unit
                                </td>

                                <td class="approval-date">
                                    <?= htmlspecialchars($p['tanggal_pinjam'] ?? '-') ?>
                                    <span>s/d</span>
                                    <?= htmlspecialchars($p['tanggal_kembali'] ?? '-') ?>
                                    <div style="font-size: 11px; color: #64748b; margin-top: 3px;">
                                        <?= htmlspecialchars(substr($p['jam_mulai'] ?? '-', 0, 5)) ?> - <?= htmlspecialchars(substr($p['jam_selesai'] ?? '-', 0, 5)) ?>
                                    </div>
                                    <?php if ($isLate): ?>
                                        <span class="return-note-badge overdue" style="margin-top: 4px;">
                                            ⚠ Belum Dikembalikan (Terlambat)
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="approval-purpose">
                                    <?= !empty(trim($p['catatan_admin'] ?? '')) ? nl2br(htmlspecialchars($p['catatan_admin'])) : '-' ?>
                                </td>

                                <td>
                                    <form method="POST" action="proses_approval.php">
                                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">

                                        <button type="submit" name="aksi" value="selesai"
                                            class="approval-btn finish-btn">
                                            ✓ Tandai Selesai
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </section>

</main>

<script>
document.querySelectorAll('.approval-note-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        const submitter = e.submitter;
        if (submitter && submitter.value === 'tolak') {
            const noteInput = form.querySelector('textarea[name="catatan_admin"]');
            if (!noteInput || noteInput.value.trim() === '') {
                e.preventDefault();
                alert('Harap isi alasan penolakan pada kolom catatan terlebih dahulu!');
                if (noteInput) noteInput.focus();
            }
        }
    });
});
</script>

</body>
</html>
