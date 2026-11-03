<?php
/**
 * KHUNG CHUNG CHO CÁC TRANG ADMIN (menu bên trái + tiêu đề + thông báo).
 * Nằm trong php/includes/.
 *
 * Cách dùng trong mỗi trang admin (đặt ở php/pages/):
 *   require_once __DIR__ . '/../includes/Event_common.php';
 *   require_admin();                         // chỉ admin được vào
 *   require_once __DIR__ . '/../includes/Admin_layout.php';
 *   admin_layout_top('Tiêu đề', 'Mô tả ngắn', 'events');   // 'events' | 'users' | 'statistics'
 *   ... nội dung trang ...
 *   admin_layout_bottom();
 *
 * Phần header và footer của website (Header.php, Footer.php cùng thư mục) dùng chung với các trang khác.
 */

function admin_layout_top(string $title, string $subtitle, string $activeMenu): void
{
    $menu = [
        'events'     => ['Sự kiện', 'Admin_events.php'],
        'users'      => ['Người dùng', 'Admin_users.php'],
        'statistics' => ['Thống kê', 'Admin_statistics.php'],
    ];

    // Các biến mà Header.php đọc
    $base_url    = BASE_URL;
    $page_title  = $title . ' - Quản trị';
    $page_styles = ['assets/css/Admin_layout.css'];

    require_once __DIR__ . '/Header.php';
    ?>
    <div class="admin-layout">
        <aside class="sidebar">
            <h2 class="logo">TICKET</h2>

            <p class="menu-title">QUẢN LÝ</p>
            <?php foreach ($menu as $key => [$label, $file]): ?>
                <a href="<?= h(BASE_URL . 'php/pages/' . $file) ?>"
                   class="menu-item<?= $key === $activeMenu ? ' active' : '' ?>"><?= h($label) ?></a>
            <?php endforeach; ?>

            <p class="menu-title">KHÁC</p>
            <a href="<?= h(BASE_URL) ?>php/pages/Home.php" class="menu-item">Về trang chủ</a>
            <a href="<?= h(BASE_URL) ?>php/auth/Logout.php" class="menu-item">Đăng xuất</a>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <h1><?= h($title) ?></h1>
                    <?php if ($subtitle !== ''): ?>
                        <p><?= h($subtitle) ?></p>
                    <?php endif; ?>
                </div>
            </header>

            <?php if ($flash = take_flash()): // thông báo của thao tác trước (duyệt, xóa...) ?>
                <div class="alert alert-<?= $flash[0] === 'success' ? 'success' : 'error' ?>"><?= h($flash[1]) ?></div>
            <?php endif; ?>
    <?php
}

function admin_layout_bottom(): void
{
    $base_url     = BASE_URL; // Footer.php đọc biến này
    $page_scripts = [];
    ?>
        </main>
    </div>
    <?php
    require_once __DIR__ . '/Footer.php';
}