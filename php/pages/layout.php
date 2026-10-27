<?php
/**
 * KHUNG TRANG ADMIN (gộp layout_top + layout_bottom) - đặt trong php/pages/layout.php.
 *
 * Mỗi trang admin dùng như sau:
 *   require_once __DIR__ . '/../auth/AdminCore.php';
 *   $admin = AdminGuard::requirePage();
 *   require_once __DIR__ . '/layout.php';
 *   admin_layout_top($admin, 'Tiêu đề', 'Mô tả ngắn', 'dashboard|events|users|statistics' [, 'khóa data-page riêng']);
 *   ...nội dung trang...
 *   admin_layout_bottom();
 *
 * Header và footer là của website (php/includes/header.php, footer.php).
 */

function admin_layout_top(array $admin, string $pageTitle, string $pageSubtitle, string $activeMenu, ?string $pageKey = null): void
{
    $base = AdminGuard::BASE_URL;
    $h = fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

    $menu = [
        'dashboard'  => ['Dashboard', 'index_admin.php'],
        'events'     => ['Sự kiện', 'events_admin.php'],
        'users'      => ['Người dùng', 'users_admin.php'],
        'statistics' => ['Thống kê', 'statistics_admin.php'],
    ];

    // User thường chỉ thấy tạo sự kiện và danh sách sự kiện của mình (các trang quản trị chỉ dành cho admin)
    if (!AdminGuard::isAdmin($admin)) {
        $menu = [
            'events' => ['Tạo sự kiện', 'Creat_events.php'],
            'mine'   => ['Sự kiện của tôi', 'MyEvents.php'],
        ];
    }

    // Biến mà header.php (dùng chung cho cả website) đọc
    $base_url    = $base;
    $page_title  = $pageTitle . ' - Quản trị';
    $page_styles = ['assets/css/admin.css']; // nạp sau Layout.css của header

    require_once __DIR__ . '/../includes/header.php';
    ?>
<?php /* data-api-endpoint / data-csrf-token: admin.js đọc ở đây; data-page: cho admin.js biết cần chạy trang nào */ ?>
<div class="admin-layout"
     data-page="<?= $h($pageKey ?? $activeMenu) ?>"
     data-api-endpoint="<?= $h($base) ?>php/auth/api.php"
     data-csrf-token="<?= $h(Csrf::token()) ?>">

    <aside class="sidebar">
        <h2 class="logo">Event<span>Ticket</span></h2>

        <p class="menu-title">QUẢN LÝ</p>
        <?php foreach ($menu as $key => [$label, $file]): ?>
            <a href="<?= $h($base . 'php/pages/' . $file) ?>"
               class="menu-item<?= $key === $activeMenu ? ' active' : '' ?>"><?= $h($label) ?></a>
        <?php endforeach; ?>

        <p class="menu-title">KHÁC</p>
        <a href="<?= $h($base) ?>index.php" class="menu-item">Về trang chủ</a>
        <a href="<?= $h($base) ?>php/auth/logout.php" class="menu-item">Đăng xuất</a>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <h1><?= $h($pageTitle) ?></h1>
                <?php if ($pageSubtitle !== ''): ?>
                    <p><?= $h($pageSubtitle) ?></p>
                <?php endif; ?>
            </div>

        </header>
<?php
}

function admin_layout_bottom(): void
{
    // Biến mà footer.php đọc (footer tự thêm $base_url phía trước)
    $base_url     = AdminGuard::BASE_URL;
    $page_scripts = ['assets/js/admin.js'];
    ?>
    </main>
</div>

<div class="toast-stack" id="toast-stack" aria-live="polite"></div>

<?php
    require_once __DIR__ . '/../includes/footer.php';
}
