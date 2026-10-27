<?php
require_once __DIR__ . '/../auth/AdminCore.php';

$admin        = AdminGuard::requirePage();
$pageTitle    = 'Dashboard';
$pageSubtitle = 'Tổng quan hoạt động website';
$activeMenu   = 'dashboard';

require_once __DIR__ . '/layout.php';
admin_layout_top($admin, $pageTitle, $pageSubtitle, $activeMenu);
?>

<div id="page-error" class="alert alert-error" hidden></div>

<section class="stats-grid" id="stats-grid">
    <div class="stat-card"><p>Người dùng</p><h2 data-stat="users">…</h2><span data-note="users"></span></div>
    <div class="stat-card"><p>Sự kiện</p><h2 data-stat="events">…</h2><span data-note="events"></span></div>
    <div class="stat-card"><p>Vé đã đăng ký</p><h2 data-stat="registrations">…</h2><span data-note="registrations"></span></div>
    <div class="stat-card"><p>Chờ duyệt</p><h2 data-stat="pendingEvents">…</h2><span data-note="pendingEvents"></span></div>
</section>

<section class="grid-2">
    <div class="content-card">
        <div class="section-heading">
            <h2>Đăng ký vé 14 ngày gần nhất</h2>
            <a href="statistics_admin.php" class="view-all">Thống kê chi tiết</a>
        </div>
        <div id="chart-registrations" class="chart"></div>
    </div>

    <div class="content-card">
        <div class="section-heading">
            <h2>Sự kiện chờ duyệt</h2>
            <a href="events_admin.php" class="view-all">Xem tất cả</a>
        </div>
        <div id="pending-list" class="mini-list"></div>
    </div>
</section>

<section class="content-card">
    <div class="section-heading">
        <h2>Sự kiện gần đây</h2>
        <a href="events_admin.php" class="view-all">Xem tất cả</a>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Mã</th><th>Tên sự kiện</th><th>Thời gian</th>
                    <th>Đã đăng ký</th><th>Trạng thái</th><th>Giai đoạn</th>
                </tr>
            </thead>
            <tbody id="recent-events"></tbody>
        </table>
    </div>
</section>

<section class="content-card">
    <div class="section-heading"><h2>Đăng ký vé mới nhất</h2></div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>Mã vé</th><th>Người đăng ký</th><th>Sự kiện</th><th>Thời gian</th><th>Trạng thái</th></tr>
            </thead>
            <tbody id="recent-registrations"></tbody>
        </table>
    </div>
</section>

<?php
admin_layout_bottom();
