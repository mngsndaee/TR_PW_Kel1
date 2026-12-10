<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php"); exit;
}
require_once __DIR__ . '/../../controllers/AdminController.php';
$c = new AdminController();
$id      = (int)($_POST['id'] ?? 0);
$aksi    = $_POST['aksi'] ?? '';
$catatan = $_POST['catatan_admin'] ?? '';

if ($aksi === 'setuju' || $aksi === 'tolak') {
    $res = $c->ubahStatus($id, $aksi, $catatan);
    $_SESSION['flash'] = $res['msg'];
} elseif ($aksi === 'selesai') {
    $ok = $c->selesaikanPeminjaman($id);
    $_SESSION['flash'] = $ok ? 'Peminjaman ditandai selesai, stok dikembalikan.' : 'Gagal menyelesaikan peminjaman.';
}
header("Location: approval.php");
exit;
