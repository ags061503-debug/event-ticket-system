<?php
session_start();
$base_url = '/event-ticket-system/';

// Có thể bỏ khối kiểm tra đăng nhập này để khách chưa đăng nhập vẫn xem được trang chủ
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'php/pages/Login.php');
    exit();
}

$page_title  = 'Trang chủ';
$page_styles = ['assets/css/Home.css'];
require_once __DIR__ . '/php/includes/header.php';

include __DIR__ . '/assets/html/Home.html';

$page_scripts = ['assets/js/Home.js'];
require_once __DIR__ . '/php/includes/footer.php';