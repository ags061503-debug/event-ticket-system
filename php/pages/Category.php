<?php
/**
 * TRANG DANH MỤC  (Category.php?cate=music | event | sport | workshop | other)
 * Nằm trong php/pages/. Danh sách sự kiện do assets/js/Category.js lấy từ php/auth/Process-home.php.
 */
session_start();

$base_url = '/event-ticket-system/';

$e = fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$page_title  = 'Danh mục sự kiện';
$page_styles = ['assets/css/Home.css', 'assets/css/Category.css'];
require_once __DIR__ . '/../includes/Header.php';
?>
<div class="home-page category-page">
<main class="home-main-container">

    <!-- Đường dẫn + bộ lọc -->
    <div class="cate-toolbar">
        <div class="cate-breadcrumb">
            <a href="<?= $e($base_url) ?>php/pages/Home.php">Trang chủ</a>
            <span>&#8250;</span>
            <strong id="cate-name">Âm nhạc</strong>
        </div>

        <div class="cate-filters">
            <div class="cate-chips" id="cate-chips">
                <a class="chip" data-category="music" href="<?= $e($base_url) ?>php/pages/Category.php?cate=music">Âm nhạc</a>
                <a class="chip" data-category="event" href="<?= $e($base_url) ?>php/pages/Category.php?cate=event">Sự kiện</a>
                <a class="chip" data-category="sport" href="<?= $e($base_url) ?>php/pages/Category.php?cate=sport">Thể thao</a>
                <a class="chip" data-category="workshop" href="<?= $e($base_url) ?>php/pages/Category.php?cate=workshop">Workshop</a>
                <a class="chip" data-category="other" href="<?= $e($base_url) ?>php/pages/Category.php?cate=other">Khác</a>
            </div>
        </div>
    </div>

    <!-- Danh sách sự kiện -->
    <section class="cate-section">
        <div class="event-grid" id="cate-grid">
            <!-- JS render dữ liệu vào đây -->
        </div>

        <!-- Nút xem thêm: JS tự hiện khi còn sự kiện chưa hiển thị -->
        <div class="cate-more">
            <button type="button" class="cate-more__btn" id="cate-more" hidden>
                <span>Xem thêm sự kiện sắp diễn ra</span>
                <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
            </button>
        </div>
    </section>

</main>
</div>
<?php
$page_scripts = ['assets/js/Category.js'];
require_once __DIR__ . '/../includes/Footer.php';