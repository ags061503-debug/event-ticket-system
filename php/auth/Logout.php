<?php
session_start();

$base_url = '/event-ticket-system/';

// Xóa toàn bộ dữ liệu session và cookie session
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header('Location: ' . $base_url . 'php/pages/Home.php'); // giống nút X ở trang đăng nhập / đăng ký
exit();