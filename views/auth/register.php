<?php
session_start();
require_once __DIR__ . '/../../controllers/AuthController.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role']==='admin' ? "../admin/approval.php" : "../user/daftar_inventaris.php"));
    exit;
}

$error = '';
$old   = ['nama' => '', 'username' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nama']     = trim($_POST['nama'] ?? '');
    $old['username'] = trim($_POST['username'] ?? '');

    $auth = new AuthController();
    $res  = $auth->register(
        $old['nama'],
        $old['username'],
        $_POST['password'] ?? '',
        $_POST['konfirmasi'] ?? ''
    );

    if ($res['status']) {
        $_SESSION['flash_register'] = $res['msg'];
        header("Location: login.php");
        exit;
    }
    $error = $res['msg'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Sistem Peminjaman Lab</title>
    <link rel="stylesheet" href="../../public/css/style.css">
</head>

<body class="login-page">

<div class="login-wrapper">

    <div class="login-intro">
        <div class="intro-content">
            <div class="logo-box">LAB</div>

            <h1>Sistem Peminjaman<br>Laboratorium</h1>

            <p>
                Buat akun untuk mulai meminjam alat dan ruangan
                laboratorium dengan lebih mudah dan cepat.
            </p>

            <div class="intro-footer">
                Sistem Informasi Peminjaman Alat & Ruangan
            </div>
        </div>
    </div>

    <div class="login-card">
        <div class="login-heading">
            <h2>Buat Akun Baru</h2>
            <p>Isi data berikut untuk mendaftar</p>
        </div>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" class="login-form">
            <label>Nama Lengkap</label>
            <input type="text" name="nama"
                   value="<?= htmlspecialchars($old['nama']) ?>"
                   placeholder="Masukkan nama lengkap" required>

            <label>Username</label>
            <input type="text" name="username"
                   value="<?= htmlspecialchars($old['username']) ?>"
                   placeholder="Masukkan username" required>

            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Minimal 6 karakter" required>

            <label>Konfirmasi Password</label>
            <input type="password" name="konfirmasi"
                   placeholder="Ulangi password" required>

            <button type="submit">Daftar</button>
        </form>

        <div class="login-link">
            Sudah punya akun? <a href="login.php">Masuk di sini</a>
        </div>

        <div class="login-bottom">
            <p>© 2026 Sistem Peminjaman Laboratorium</p>
        </div>
    </div>

</div>

</body>
</html>
