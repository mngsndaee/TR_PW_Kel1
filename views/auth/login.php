<?php
session_start();
require_once __DIR__ . '/../../controllers/AuthController.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role']==='admin' ? "../admin/approval.php" : "../user/daftar_inventaris.php"));
    exit;
}

$error = '';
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
<html>
<head><title>Login - Lab</title></head>
<body>
<h2>Login Sistem Peminjaman Lab</h2>
<?php if ($error) echo "<p style='color:red'>$error</p>"; ?>
<form method="POST">
    <p>Username: <input name="username" required></p>
    <p>Password: <input name="password" type="password" required></p>
    <button>Login</button>
</form>
<p><small>Demo: admin/admin123 | budi/budikeren111</small></p>
</body>
</html>