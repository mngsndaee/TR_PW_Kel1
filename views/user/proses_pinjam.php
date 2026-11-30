<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../auth/login.php"); exit; }
require_once __DIR__ . '/../../controllers/PeminjamanController.php';

$controller = new PeminjamanController();
$data = [
    'user_id'         => $_SESSION['user_id'],
    'ruangan_alat_id' => $_POST['ruangan_alat_id'],
    'tanggal_pinjam'  => $_POST['tanggal_pinjam'],
    'tanggal_kembali' => $_POST['tanggal_kembali'],
    'jam_mulai'       => $_POST['jam_mulai'],
    'jam_selesai'     => $_POST['jam_selesai'],
    'keperluan'       => $_POST['keperluan']
];
$hasil = $controller->ajukanPeminjaman($data);

$_SESSION['flash'] = $hasil['msg'];
header("Location: daftar_inventaris.php");
exit;