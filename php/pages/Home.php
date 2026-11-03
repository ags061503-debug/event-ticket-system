<?php
/**
 * TRANG CHỦ - trang đầu tiên khi vào website (index.php chuyển thẳng về đây).
 * Khách chưa đăng nhập vẫn xem được.
 */
session_start();
$base_url = '/event-ticket-system/';

$page_title  = 'Trang chủ';
$page_styles = ['assets/css/Home.css'];
require_once __DIR__ . '/../includes/Header.php';
?>
<div class="home-page">
<main class="home-main-container">

    <!-- 1. Danh mục: bấm vào sẽ chuyển sang trang Category.php của danh mục đó -->
    <div class="category-pills" id="category-container">
        <a class="pill-btn" href="<?= htmlspecialchars($base_url, ENT_QUOTES, 'UTF-8') ?>php/pages/Category.php?cate=music">Âm nhạc</a>
        <a class="pill-btn" href="<?= htmlspecialchars($base_url, ENT_QUOTES, 'UTF-8') ?>php/pages/Category.php?cate=event">Sự kiện</a>
        <a class="pill-btn" href="<?= htmlspecialchars($base_url, ENT_QUOTES, 'UTF-8') ?>php/pages/Category.php?cate=sport">Thể thao</a>
        <a class="pill-btn" href="<?= htmlspecialchars($base_url, ENT_QUOTES, 'UTF-8') ?>php/pages/Category.php?cate=workshop">Workshop</a>
        <a class="pill-btn" href="<?= htmlspecialchars($base_url, ENT_QUOTES, 'UTF-8') ?>php/pages/Category.php?cate=other">Khác</a>
    </div>

    <!-- 2. Hero Banner Slider -->
    <section class="hero-slider-section">
        <div class="hero-slider" id="hero-slider">
            <button type="button" class="hero-arrow hero-prev" id="hero-prev" aria-label="Trước">&#8249;</button>
            <div class="hero-viewport">
                <div class="hero-track" id="hero-track">
                    <!-- JS render dữ liệu vào đây -->
                </div>
            </div>
            <button type="button" class="hero-arrow hero-next" id="hero-next" aria-label="Sau">&#8250;</button>
        </div>
        <div class="hero-dots" id="hero-dots"></div>
    </section>

    <!-- 3. Các mục theo danh mục (JS tạo 5 mục: Âm nhạc, Sự kiện, Hài kịch, Workshop, Khác) -->
    <div id="category-sections"></div>

</main>
</div>

<?php
$page_scripts = ['assets/js/Home.js'];
require_once __DIR__ . '/../includes/Footer.php';
