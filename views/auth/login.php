<?php
session_start();
require_once __DIR__ . '/../../controllers/AuthController.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role']==='admin' ? "../admin/approval.php" : "../user/daftar_inventaris.php"));
    exit;
}

$error = '';
$success = $_SESSION['flash_register'] ?? '';
unset($_SESSION['flash_register']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new AuthController();
    $res  = $auth->login($_POST['username'], $_POST['password']);
    if ($res['status']) {
        $_SESSION['user_id'] = $res['user']['id'];
        $_SESSION['nama']    = $res['user']['nama'];
        $_SESSION['role']    = $res['user']['role'];
        header("Location: " . ($_SESSION['role']==='admin' ? "../admin/approval.php" : "../user/daftar_inventaris.php"));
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
    <title>Login - Sistem Peminjaman Lab</title>
    <link rel="stylesheet" href="../../public/css/style.css">
</head>

<body class="login-page">

<div class="login-wrapper">

    <div class="login-intro">
        <div class="intro-content">
            <div class="logo-box">LAB</div>

            <h1>Sistem Peminjaman<br>Laboratorium</h1>

            <p>
                Kelola peminjaman alat dan ruangan laboratorium
                dengan lebih mudah, cepat, dan terorganisir.
            </p>

            <div class="intro-footer">
                Sistem Informasi Peminjaman Alat & Ruangan
            </div>
        </div>
    </div>

    <div class="login-card">
        <div class="login-heading">
            <h2>Selamat Datang!</h2>
            <p>Silakan masuk ke akun Anda</p>
        </div>

        <?php if ($success): ?>
            <p class="success"><?= htmlspecialchars($success) ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" class="login-form">
            <label>Username</label>
            <input type="text" name="username"
                   placeholder="Masukkan username" required>

            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Masukkan password" required>

            <button type="submit">Masuk ke Sistem</button>
        </form>

        <div class="login-link">
            Belum punya akun? <a href="register.php">Daftar sekarang</a>
        </div>

        <div class="login-bottom">
            <p>© 2026 Sistem Peminjaman Laboratorium</p>
        </div>
    </div>

</div>

</body>
</html>
