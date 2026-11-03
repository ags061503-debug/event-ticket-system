<?php

/**
 * SIDEBAR TÀI KHOẢN DÙNG CHUNG
 *
 * Dùng cho: Account.php, Myorders.php, Myevents.php
 * Thêm trang mới vào menu chỉ cần thêm một dòng vào mảng $sidebar_items.
 *
 * Cách dùng (đặt bên trong thẻ <div class="account-layout">):
 *
 *   $sidebar_active = 'account';   // 'account' | 'orders' | 'events'
 *   require __DIR__ . '/../includes/Account-sidebar.php';
 */

$base_url       = $base_url ?? '/event-ticket-system/';
$e              = $e ?? fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$sidebar_active = $sidebar_active ?? 'account';

// Khai báo mặc định tránh lỗi "Undefined variable"
$avatarUrl = $avatarUrl ?? '';
$fullname  = $fullname ?? '';
$initial   = $initial ?? '';

// khóa => [nhãn, đường dẫn, icon]
$sidebar_items = [
    'account' => ['Thông tin tài khoản', 'php/pages/Account.php',  'fa-regular fa-user'],
    'orders'  => ['Vé đã mua',    'php/pages/Myorders.php', 'fa-solid fa-receipt'],
    'events'  => ['Sự kiện của tôi',     'php/pages/Myevents.php', 'fa-regular fa-calendar-check'],
];
// Admin chỉ quản lý/duyệt nên không có "Đơn hàng của tôi" và "Sự kiện của tôi"
if (($_SESSION['user_role'] ?? '') === 'admin') {
    unset($sidebar_items['orders'], $sidebar_items['events']);
}
?>
<aside class="sidebar">
    <div class="user-dropdown">
        <div class="avatar-sm" id="user-avatar-sm-container">
            <img
                <?php if ($avatarUrl !== ''): ?>src="<?= $e($avatarUrl) ?>" <?php endif; ?>
                alt="Ảnh đại diện"
                id="user-avatar-sm-img"
                <?= $avatarUrl === '' ? 'hidden="hidden"' : '' ?>>
            <span
                class="avatar-initial"
                id="user-avatar-sm-initial"
                <?= $avatarUrl !== '' ? 'hidden="hidden"' : '' ?>><?= $e($initial) ?></span>
        </div>
        <div class="user-info-sm">
            <span class="label">Tài khoản của</span>
            <span class="username" id="user-name-dropdown"><?= $e($fullname) ?></span>
        </div>
    </div>

    <nav class="sidebar-menu">
        <?php foreach ($sidebar_items as $key => [$label, $path, $icon]): ?>
            <a
                href="<?= $e($base_url . $path) ?>"
                class="menu-item<?= $sidebar_active === $key ? ' active' : '' ?>"
                <?= $sidebar_active === $key ? 'aria-current="page"' : '' ?>>
                <i class="<?= $e($icon) ?>"></i>
                <span><?= $e($label) ?></span>
            </a>
        <?php endforeach; ?>

        <!-- Đăng xuất: tách riêng khỏi các trang, không có trạng thái "active" -->
        <a href="<?= $e($base_url) ?>php/auth/Logout.php" class="menu-item menu-item--logout">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
            <span>Đăng xuất</span>
        </a>
    </nav>
</aside>