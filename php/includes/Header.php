<?php
/**
 * HEADER DÙNG CHUNG
 *
 * File này mở: <html>, <head>, <body>, thanh header và <div class="site-main">.
 * Footer.php sẽ đóng <div class="site-main"> rồi in footer + </body></html>.
 *
 * Cách dùng trong một trang (đặt SAU session_start() và phần xử lý đăng nhập):
 *
 *   $page_title  = 'Tên trang';                       // tiêu đề tab
 *   $page_styles = ['assets/css/TenTrang.css'];       // CSS riêng của trang (tùy chọn)
 *   require_once __DIR__ . '/../includes/Header.php';
 *   ...nội dung trang...
 *   $page_scripts = ['assets/js/TenTrang.js'];        // JS riêng của trang (tùy chọn)
 *   require_once __DIR__ . '/../includes/Footer.php';
 */

require_once __DIR__ . '/Helpers.php';

$base_url    = $base_url    ?? '/event-ticket-system/';
$page_title  = $page_title  ?? 'Event Ticket System';
$page_styles = $page_styles ?? [];
$h           = fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

// Thông tin người dùng lấy từ session (được lưu lúc đăng nhập / cập nhật tài khoản)
$isLoggedIn   = isset($_SESSION['user_id']);
$isAdmin      = $isLoggedIn && ($_SESSION['user_role'] ?? '') === 'admin';
$headerName   = (string) ($_SESSION['user_name'] ?? '');
$headerAvatar = avatar_url($base_url, $_SESSION['user_avatar'] ?? null);
$headerInit   = avatar_initial($headerName);
$searchQuery  = isset($_GET['q']) && is_string($_GET['q']) ? $_GET['q'] : '';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $h($page_title) ?></title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    >
    <link rel="stylesheet" href="<?= $h($base_url) ?>assets/css/Layout.css">
    <?php foreach ($page_styles as $style): ?>
        <link rel="stylesheet" href="<?= $h($base_url . ltrim($style, '/')) ?>">
    <?php endforeach; ?>
</head>
<body class="site-body">
    <header class="site-header">
        <div class="site-header__inner">

            <!-- Logo: chỉ chữ "ticket", bấm vào về trang chủ -->
            <a class="header-logo" href="<?= $h($base_url) ?>php/pages/Home.php" aria-label="Trang chủ">TICKET</a>

            <!-- Thanh tìm kiếm -->
            <form
                class="header-search"
                action="<?= $h($base_url) ?>php/pages/Home.php"
                method="get"
                role="search"
            >
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input
                    type="search"
                    name="q"
                    value="<?= $h($searchQuery) ?>"
                    placeholder="Bạn tìm gì hôm nay?"
                    aria-label="Tìm kiếm sự kiện"
                    autocomplete="off"
                >
            </form>

            <div class="header-actions">

                <!-- Ngôn ngữ -->
                <div class="dropdown" data-dropdown>
                    <button
                        type="button"
                        class="dropdown__toggle"
                        aria-haspopup="true"
                        aria-expanded="false"
                        aria-label="Chọn ngôn ngữ"
                    >
                        <span class="flag-vn" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M12 2l2.9 6.9 7.1.6-5.4 4.7 1.6 7.3L12 17.8 5.8 21.5l1.6-7.3L2 9.5l7.1-.6z"/></svg>
                        </span>
                        <i class="fa-solid fa-caret-down dropdown__caret" aria-hidden="true"></i>
                    </button>

                    <div class="dropdown__menu dropdown__menu--narrow" role="menu" hidden>
                        <span class="dropdown__item is-active" role="menuitem">
                            <i class="fa-solid fa-check"></i>
                            <span>Tiếng Việt</span>
                        </span>
                        <span class="dropdown__item is-disabled" role="menuitem" aria-disabled="true">
                            <i class="fa-solid fa-check"></i>
                            <span>English (sắp ra mắt)</span>
                        </span>
                    </div>
                </div>

                <?php if ($isLoggedIn): ?>
                    <!-- Tài khoản (đã đăng nhập) -->
                    <div class="dropdown" data-dropdown>
                        <button
                            type="button"
                            class="dropdown__toggle dropdown__toggle--account"
                            aria-haspopup="true"
                            aria-expanded="false"
                        >
                            <span class="header-avatar">
                                <img
                                    <?php if ($headerAvatar !== ''): ?>src="<?= $h($headerAvatar) ?>"<?php endif; ?>
                                    alt=""
                                    id="header-avatar-img"
                                    <?= $headerAvatar === '' ? 'hidden' : '' ?>
                                >
                                <span
                                    class="avatar-initial"
                                    id="header-avatar-initial"
                                    <?= $headerAvatar !== '' ? 'hidden' : '' ?>
                                ><?= $h($headerInit) ?></span>
                            </span>
                            <span class="dropdown__label">Tài khoản</span>
                            <i class="fa-solid fa-caret-down dropdown__caret" aria-hidden="true"></i>
                        </button>

                        <div class="dropdown__menu dropdown__menu--account" role="menu" hidden>
                            <?php if (!$isAdmin): // admin chỉ quản lý/duyệt, không tạo sự kiện ?>
                            <a href="<?= $h($base_url) ?>php/pages/Creat_events.php" class="btn-create-event" role="menuitem">
                                <i class="fa-solid fa-plus"></i> Tạo sự kiện
                            </a>
                            <?php endif; ?>
                            <?php if (!$isAdmin): // admin không mua vé, không tạo sự kiện ?>
                            <a href="<?= $h($base_url) ?>php/pages/Myorders.php" class="dropdown__item" role="menuitem">
                                <i class="fa-solid fa-ticket"></i>
                                <span>Vé đã mua</span>
                            </a>
                            <a href="<?= $h($base_url) ?>php/pages/Myevents.php" class="dropdown__item" role="menuitem">
                                <i class="fa-regular fa-calendar-check"></i>
                                <span>Sự kiện của tôi</span>
                            </a>
                            <?php endif; ?>
                            <a
                                href="<?= $h($base_url) ?>php/pages/Account.php"
                                class="dropdown__item"
                                role="menuitem"
                            >
                                <i class="fa-regular fa-circle-user"></i>
                                <span>Trang cá nhân</span>
                            </a>
                            <?php if ($isAdmin): ?>
                                <!-- Chỉ admin mới thấy. Trang Admin_events.php vẫn phải tự kiểm tra quyền ở phía server -->
                                <a
                                    href="<?= $h($base_url) ?>php/pages/Admin_events.php"
                                    class="dropdown__item"
                                    role="menuitem"
                                >
                                    <i class="fa-solid fa-user-shield"></i>
                                    <span>Trang quản trị</span>
                                </a>
                            <?php endif; ?>
                            <a
                                href="<?= $h($base_url) ?>php/auth/Logout.php"
                                class="dropdown__item dropdown__item--danger"
                                role="menuitem"
                            >
                                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                                <span>Đăng xuất</span>
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Chưa đăng nhập: Đăng nhập | Đăng ký (vẫn trỏ tới các trang cũ) -->
                    <div class="header-auth">
                        <a class="header-link" href="<?= $h($base_url) ?>php/pages/Login.php">Đăng nhập</a>
                        <span class="header-auth__sep" aria-hidden="true">|</span>
                        <a class="header-link" href="<?= $h($base_url) ?>php/pages/Register.php">Đăng ký</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <div class="site-main">