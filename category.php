<?php
session_start();

$base_url = '/event-ticket-system/';

// Đã bỏ bắt buộc đăng nhập để khách vãng lai vẫn duyệt được danh mục sự kiện
/*
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'php/pages/Login.php');
    exit();
}
*/

$e = fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$page_title  = 'Danh mục sự kiện';
$page_styles = ['assets/css/Home.css', 'assets/css/Category.css'];

require_once __DIR__ . '/php/includes/header.php';

include __DIR__ . '/assets/html/Category.html';

$page_scripts = ['assets/js/Category.js'];

require_once __DIR__ . '/php/includes/footer.php';