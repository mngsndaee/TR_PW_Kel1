<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: views/auth/login.php");
} elseif ($_SESSION['role'] === 'admin') {
    header("Location: views/admin/approval.php");
} else {
    header("Location: views/user/daftar_inventaris.php");
}
exit;