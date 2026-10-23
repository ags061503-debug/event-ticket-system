<?php
/**
 * SIDEBAR TÀI KHOẢN DÙNG CHUNG
 *
 * Dùng cho: Account.php, MyOrders.php, MyEvents.php
 * Thêm trang mới vào menu chỉ cần thêm một dòng vào mảng $sidebar_items.
 *
 * Cách dùng (đặt bên trong thẻ <div class="account-layout">):
 *
 *   $sidebar_active = 'account';   // 'account' | 'orders' | 'events'
 *   require __DIR__ . '/../includes/account-sidebar.php';
 */

$base_url       = $base_url ?? '/event-ticket-system/';
$e              = $e ?? fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$sidebar_active = $sidebar_active ?? 'account';

// Khai báo mặc định tránh lỗi "Undefined variable"
$avatarUrl = $avatarUrl ?? '';
$fullname  = $fullname ?? '';
$initial   = $initial ?? '';

// khóa => [nhãn, đường dẫn, icon, có mũi tên ">" hay không]
$sidebar_items = [
    'account' => ['Thông tin tài khoản', 'php/pages/Account.php',  'fa-regular fa-user',           true],
    'orders'  => ['Đơn hàng của tôi',    'php/pages/MyOrders.php', 'fa-solid fa-receipt',          true],
    'events'  => ['Sự kiện của tôi',     'php/pages/MyEvents.php', 'fa-regular fa-calendar-check', false],
];
?>
<aside class="sidebar">
    <div class="user-dropdown">
        <div class="avatar-sm" id="user-avatar-sm-container">
            <img
                <?php if ($avatarUrl !== ''): ?>src="<?= $e($avatarUrl) ?>"<?php endif; ?>
                alt="Ảnh đại diện"
                id="user-avatar-sm-img"
                <?= $avatarUrl === '' ? 'hidden="hidden"' : '' ?>
            >
            <span
                class="avatar-initial"
                id="user-avatar-sm-initial"
                <?= $avatarUrl !== '' ? 'hidden="hidden"' : '' ?>
            ><?= $e($initial) ?></span>
        </div>
        <div class="user-info-sm">
            <span class="label">Tài khoản của</span>
            <span class="username" id="user-name-dropdown"><?= $e($fullname) ?></span>
        </div>
    </div>

    <nav class="sidebar-menu">
        <?php foreach ($sidebar_items as $key => [$label, $path, $icon, $hasArrow]): ?>
            <a
                href="<?= $e($base_url . $path) ?>"
                class="menu-item<?= $sidebar_active === $key ? ' active' : '' ?>"
                <?= $sidebar_active === $key ? 'aria-current="page"' : '' ?>
            >
                <i class="<?= $e($icon) ?>"></i>
                <span><?= $e($label) ?></span>
                <?php if ($hasArrow): ?>
                    <i class="fa-solid fa-chevron-right arrow"></i>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>

        <a href="<?= $e($base_url) ?>php/auth/logout.php" class="menu-item">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Đăng xuất</span>
        </a>
    </nav>
</aside>