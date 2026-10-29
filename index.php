<?php
session_start();
$base_url = '/event-ticket-system/';

// Khách chưa đăng nhập vẫn vào thẳng trang chủ; nút Đăng nhập / Đăng ký nằm ở header

$page_title  = 'Trang chủ';
$page_styles = ['assets/css/Home.css'];
require_once __DIR__ . '/php/includes/header.php';

include __DIR__ . '/assets/html/Home.html';

$page_scripts = ['assets/js/Home.js'];
require_once __DIR__ . '/php/includes/footer.php';