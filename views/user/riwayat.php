<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../controllers/PeminjamanController.php';

$controller = new PeminjamanController();

// Handle tutup pemberitahuan (tanda silang X)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tutup_notif') {
    $notifId = (int)($_POST['id'] ?? 0);
    if ($notifId > 0) {
        $controller->tutupNotifikasi($notifId, $_SESSION['user_id']);
    }
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['status' => true]);
        exit;
    }
    header("Location: riwayat.php");
    exit;
}

$riwayat = $controller->getPeminjamanByUser($_SESSION['user_id']);
$notifikasiList = $controller->getNotifikasiUser($_SESSION['user_id']);

$namaUser = $_SESSION['nama'] ?? 'Pengguna';

function formatDurasiSelisih($detik) {
    $detik = abs((int)$detik);
    $hari = floor($detik / 86400);
    $jam = floor(($detik % 86400) / 3600);
    $menit = floor(($detik % 3600) / 60);

    $parts = [];
    if ($hari > 0) $parts[] = $hari . ' hari';
    if ($jam > 0) $parts[] = $jam . ' jam';
    if ($menit > 0 || empty($parts)) $parts[] = $menit . ' menit';
    return implode(' ', $parts);
}

// Menghitung jumlah peminjaman berdasarkan status & mengecek tenggat pengembalian
$totalRiwayat = count($riwayat);
$totalPending = 0;
$totalDisetujui = 0;
$totalDitolak = 0;
$totalSelesai = 0;

$sekarang = time();
$alertLimaJam = [];
$warningTerlambat = [];

foreach ($riwayat as $r) {
    $statusHitung = strtolower($r['status'] ?? '');

    if ($statusHitung === 'pending') {
        $totalPending++;
    } elseif ($statusHitung === 'disetujui') {
        $totalDisetujui++;

        $deadlineTs = strtotime(($r['tanggal_kembali'] ?? '') . ' ' . ($r['jam_selesai'] ?? ''));
        if ($deadlineTs) {
            $selisih = $deadlineTs - $sekarang;
            if ($selisih < 0) {
                $warningTerlambat[] = [
                    'nama_item' => $r['nama_item'] ?? '-',
                    'jumlah'    => (int)($r['jumlah'] ?? 1),
                    'deadline'  => ($r['tanggal_kembali'] ?? '') . ' ' . substr($r['jam_selesai'] ?? '', 0, 5),
                    'durasi'    => formatDurasiSelisih($selisih)
                ];
            } elseif ($selisih <= 5 * 3600) {
                $alertLimaJam[] = [
                    'nama_item' => $r['nama_item'] ?? '-',
                    'jumlah'    => (int)($r['jumlah'] ?? 1),
                    'deadline'  => ($r['tanggal_kembali'] ?? '') . ' ' . substr($r['jam_selesai'] ?? '', 0, 5),
                    'durasi'    => formatDurasiSelisih($selisih)
                ];
            }
        }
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

    <link rel="stylesheet" href="../../public/css/style.css?v=2">
</head>

<body class="history-page">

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
        <a href="riwayat.php" class="active">Riwayat Saya</a>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            <a href="../admin/approval.php">Panel Admin</a>
        <?php endif; ?>
        <a href="../auth/logout.php" class="logout-link">Logout</a>
    </nav>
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

    <!-- Warning Melebihi Jam Peminjaman & Alert 5 Jam Sebelum Selesai -->
    <?php if (!empty($warningTerlambat) || !empty($alertLimaJam)): ?>
        <section class="return-banner-stack">
            <?php foreach ($warningTerlambat as $w): ?>
                <div class="return-alert-box warning-overdue" role="alert">
                    <div class="return-alert-icon">⚠</div>
                    <div class="return-alert-body">
                        <strong>WARNING: Melebihi Jam Peminjaman (Belum Mengembalikan)</strong>
                        <p>
                            Peminjaman <strong><?= htmlspecialchars($w['nama_item']) ?></strong>
                            (<?= $w['jumlah'] ?> unit) telah melewati batas pengembalian
                            (<strong><?= htmlspecialchars($w['deadline']) ?></strong>) selama
                            <strong><?= htmlspecialchars($w['durasi']) ?></strong>.
                            Harap segera kembalikan inventaris ke laboratorium!
                        </p>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php foreach ($alertLimaJam as $a): ?>
                <div class="return-alert-box alert-soon" role="alert">
                    <div class="return-alert-icon">⏰</div>
                    <div class="return-alert-body">
                        <strong>ALERT PENGEMBALIAN: Sisa Waktu Kurang dari 5 Jam</strong>
                        <p>
                            Waktu pemakaian <strong><?= htmlspecialchars($a['nama_item']) ?></strong>
                            (<?= $a['jumlah'] ?> unit) akan berakhir dalam
                            <strong><?= htmlspecialchars($a['durasi']) ?></strong>
                            (batas: <strong><?= htmlspecialchars($a['deadline']) ?></strong>).
                            Harap segera bersiap mengembalikan inventaris tepat waktu.
                        </p>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <!-- Text Box Pemberitahuan Status Pengajuan (Disetujui / Ditolak) dengan Tombol Silang (X) -->
    <?php if (!empty($notifikasiList)): ?>
        <section class="user-notif-stack" id="userNotifStack">
            <?php foreach ($notifikasiList as $n): ?>
                <?php
                    $isApproved = ($n['status'] === 'disetujui');
                    $boxClass = $isApproved ? 'approved' : 'rejected';
                    $judulNotif = $isApproved
                        ? 'Pengajuan Peminjaman Disetujui'
                        : 'Pengajuan Peminjaman Ditolak';
                    $ikonNotif = $isApproved ? '✓' : '✕';
                ?>
                <div class="user-notif-box <?= $boxClass ?>" id="notif-box-<?= (int)$n['id'] ?>">
                    <div class="user-notif-main">
                        <div class="user-notif-badge"><?= $ikonNotif ?></div>
                        <div class="user-notif-content">
                            <div class="user-notif-title">
                                <strong><?= $judulNotif ?></strong>
                                <span>
                                    • <?= htmlspecialchars($n['nama_item']) ?>
                                    (<?= (int)($n['jumlah'] ?? 1) ?> unit)
                                    | <?= htmlspecialchars($n['tanggal_pinjam']) ?>
                                    (<?= htmlspecialchars(substr($n['jam_mulai'], 0, 5)) ?> - <?= htmlspecialchars(substr($n['jam_selesai'], 0, 5)) ?>)
                                </span>
                            </div>

                            <?php if (!empty(trim($n['catatan_admin'] ?? ''))): ?>
                                <div class="user-notif-note">
                                    <strong><?= $isApproved ? 'Catatan Admin:' : 'Alasan Penolakan:' ?></strong>
                                    <?= nl2br(htmlspecialchars($n['catatan_admin'])) ?>
                                </div>
                            <?php elseif ($isApproved): ?>
                                <p class="user-notif-subtext">
                                    Pengajuan kamu telah disetujui oleh admin. Silakan gunakan inventaris sesuai jadwal yang diajukan.
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <form method="POST" action="riwayat.php" class="notif-dismiss-form" data-notif-id="<?= (int)$n['id'] ?>">
                        <input type="hidden" name="aksi" value="tutup_notif">
                        <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                        <button type="submit" class="notif-close-btn" title="Hapus pemberitahuan" aria-label="Tutup pemberitahuan">✕</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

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
                            <th>Jumlah</th>
                            <th>Tanggal Pinjam</th>
                            <th>Tanggal Kembali</th>
                            <th>Jam</th>
                            <th>Keperluan</th>
                            <th>Status Pengajuan</th>
                            <th>Status Pengembalian</th>
                            <th>Catatan Admin</th>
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

                                $deadlineTs = strtotime(($r['tanggal_kembali'] ?? '') . ' ' . ($r['jam_selesai'] ?? ''));
                                $selisih = $deadlineTs ? ($deadlineTs - $sekarang) : null;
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
                                    <strong><?= (int)($r['jumlah'] ?? 1) ?></strong> unit
                                </td>

                                <td>
                                    <?= htmlspecialchars($r['tanggal_pinjam'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($r['tanggal_kembali'] ?? '-') ?>
                                </td>

                                <td class="history-time">
                                    <?= htmlspecialchars(substr($r['jam_mulai'] ?? '-', 0, 5)) ?>
                                    -
                                    <?= htmlspecialchars(substr($r['jam_selesai'] ?? '-', 0, 5)) ?>
                                </td>

                                <td class="history-purpose">
                                    <?= htmlspecialchars($r['keperluan'] ?? '-') ?>
                                </td>

                                <td>
                                    <span class="history-status <?= $kelasStatus ?>">
                                        <?= htmlspecialchars(ucfirst($status ?: 'Tidak diketahui')) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($status === 'disetujui'): ?>
                                        <span class="history-status belum-kembali">
                                            Belum Mengembalikan
                                        </span>

                                        <?php if ($selisih !== null && ($selisih < 0 || $selisih <= 5 * 3600)): ?>
                                            <div class="return-status-group">
                                                <?php if ($selisih < 0): ?>
                                                    <span class="return-note-badge overdue">
                                                        ⚠ Terlambat <?= htmlspecialchars(formatDurasiSelisih($selisih)) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="return-note-badge soon">
                                                        ⏰ Sisa <?= htmlspecialchars(formatDurasiSelisih($selisih)) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php elseif ($status === 'selesai'): ?>
                                        <span class="history-status sudah-kembali">
                                            Sudah Dikembalikan
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>

                                <td class="history-purpose">
                                    <?php if (!empty(trim($r['catatan_admin'] ?? ''))): ?>
                                        <div class="admin-note-preview">
                                            <?= nl2br(htmlspecialchars($r['catatan_admin'])) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    // AJAX dismiss untuk tombol silang (X) pemberitahuan agar langsung hilang mulus
    document.querySelectorAll('.notif-dismiss-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const notifId = form.getAttribute('data-notif-id');
            const box = document.getElementById('notif-box-' + notifId);
            const formData = new FormData(form);

            fetch('riwayat.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            }).then(function () {
                if (box) {
                    box.style.opacity = '0';
                    box.style.transform = 'translateY(-6px)';
                    setTimeout(function () {
                        box.remove();
                        const stack = document.getElementById('userNotifStack');
                        if (stack && stack.children.length === 0) {
                            stack.remove();
                        }
                    }, 180);
                }
            }).catch(function () {
                form.submit();
            });
        });
    });

    // Browser alert sekali per sesi jika ada warning terlambat atau alert < 5 jam
    const overdueCount = <?= count($warningTerlambat) ?>;
    const soonCount = <?= count($alertLimaJam) ?>;
    if ((overdueCount > 0 || soonCount > 0) && !sessionStorage.getItem('labpinjam_return_alert_shown')) {
        let msgs = [];
        if (overdueCount > 0) {
            msgs.push('WARNING: Anda memiliki ' + overdueCount + ' peminjaman yang sudah MELEBIHI jam peminjaman dan belum dikembalikan!');
        }
        if (soonCount > 0) {
            msgs.push('ALERT: Anda memiliki ' + soonCount + ' peminjaman yang akan berakhir dalam waktu kurang dari 5 jam. Harap segera dikembalikan!');
        }
        sessionStorage.setItem('labpinjam_return_alert_shown', '1');
        alert(msgs.join('\n\n'));
    }
});
</script>

</body>
</html>
