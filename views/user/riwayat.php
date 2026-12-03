
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../controllers/PeminjamanController.php';

$controller = new PeminjamanController();
$riwayat = $controller->getPeminjamanByUser($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Peminjaman</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        h2 {
            margin-bottom: 8px;
            color: #26364a;
        }

        .subtitle {
            color: #777;
            margin-top: 0;
        }

        .btn {
            display: inline-block;
            padding: 11px 17px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #f1f5f9;
            color: #334155;
        }

        tr:hover {
            background: #f8fafc;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .pending {
            background: #fef3c7;
            color: #92400e;
        }

        .disetujui {
            background: #dcfce7;
            color: #166534;
        }

        .ditolak {
            background: #fee2e2;
            color: #991b1b;
        }

        .selesai {
            background: #dbeafe;
            color: #1e40af;
        }

        .kosong {
            text-align: center;
            padding: 35px;
            color: #777;
        }

        @media (max-width: 600px) {
            body {
                padding: 15px;
            }
        }
    </style>
</head>

<body>
<div class="container">

    <div class="header">
        <div>
            <h2>Riwayat Peminjaman</h2>
            <p class="subtitle">
                Halo, <?= htmlspecialchars($_SESSION['nama']) ?>!
                Berikut daftar peminjaman kamu.
            </p>
        </div>

        <a href="daftar_inventaris.php" class="btn">
            &larr; Kembali ke Inventaris
        </a>
    </div>

    <div class="card">

        <?php if (empty($riwayat)): ?>

            <div class="kosong">
                <h3>Belum Ada Riwayat Peminjaman</h3>
                <p>Kamu belum pernah mengajukan peminjaman alat atau ruangan.</p>
                <a href="daftar_inventaris.php" class="btn">
                    Lihat Inventaris
                </a>
            </div>

        <?php else: ?>

            <table>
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
                        $status = strtolower($r['status']);
                        $kelas = in_array(
                            $status,
                            ['pending', 'disetujui', 'ditolak', 'selesai']
                        ) ? $status : '';
                    ?>

                    <tr>
                        <td><?= $i + 1 ?></td>

                        <td>
                            <?= htmlspecialchars($r['nama_item']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($r['jenis']) ?>
                        </td>

                        <td><?= htmlspecialchars($r['tanggal_pinjam']) ?></td>

                        <td><?= htmlspecialchars($r['tanggal_kembali']) ?></td>

                        <td>
                            <?= htmlspecialchars($r['jam_mulai']) ?>
                            -
                            <?= htmlspecialchars($r['jam_selesai']) ?>
                        </td>

                        <td><?= htmlspecialchars($r['keperluan']) ?></td>

                        <td>
                            <span class="status <?= $kelas ?>">
                                <?= htmlspecialchars(ucfirst($status)) ?>
                            </span>
                        </td>
                    </tr>

                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>

    </div>
</div>
</body>
</html>
