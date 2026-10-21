<?php
session_start();

$base_url = '/event-ticket-system/';

// Chưa đăng nhập thì quay lại trang đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'php/pages/Login.php');
    exit();
}

$e = fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang chủ</title>
</head>
<body>
    <h1>Xin chào, <?= $e($_SESSION['user_name']) ?>!</h1>
    <p>Email: <?= $e($_SESSION['user_email']) ?></p>
    <p>Vai trò: <?= $e($_SESSION['user_role']) ?></p>
    <p><a href="<?= $e($base_url) ?>php/pages/Account.php">Thông tin tài khoản</a></p>
    <p><a href="<?= $e($base_url) ?>php/auth/logout.php">Đăng xuất</a></p>
</body>
</html>