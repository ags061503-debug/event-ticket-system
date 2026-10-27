<?php
require_once __DIR__ . '/../auth/AdminCore.php';

$admin        = AdminGuard::requirePage();
$pageTitle    = 'Thống kê';
$pageSubtitle = 'Phân tích sự kiện, vé đăng ký và người dùng';
$activeMenu   = 'statistics';

require_once __DIR__ . '/layout.php';
admin_layout_top($admin, $pageTitle, $pageSubtitle, $activeMenu);
?>

<div id="page-error" class="alert alert-error" hidden></div>

<section class="stats-grid">
    <div class="stat-card"><p>Tổng vé đăng ký</p><h2 data-stat="registrations">…</h2><span data-note="registrations"></span></div>
    <div class="stat-card"><p>Tỉ lệ check-in</p><h2 data-stat="checkInRate">…</h2><span data-note="checkInRate"></span></div>
    <div class="stat-card"><p>Tỉ lệ lấp đầy</p><h2 data-stat="fillRate">…</h2><span data-note="fillRate"></span></div>
    <div class="stat-card"><p>Sự kiện sắp diễn ra</p><h2 data-stat="upcomingEvents">…</h2><span data-note="upcomingEvents"></span></div>
</section>

<section class="content-card">
    <div class="section-heading">
        <h2>Lượt đăng ký vé theo ngày</h2>
        <select id="range-select" class="input input-sm" aria-label="Khoảng thời gian">
            <option value="7">7 ngày</option>
            <option value="30" selected>30 ngày</option>
            <option value="90">90 ngày</option>
        </select>
    </div>
    <div id="chart-registrations" class="chart"></div>
</section>

<section class="grid-2">
    <div class="content-card">
        <div class="section-heading"><h2>Sự kiện theo tháng tổ chức</h2></div>
        <div id="chart-events" class="chart"></div>
    </div>
    <div class="content-card">
        <div class="section-heading"><h2>Người dùng mới theo tháng</h2></div>
        <div id="chart-users" class="chart"></div>
    </div>
</section>

<section class="grid-3">
    <div class="content-card">
        <div class="section-heading"><h2>Giai đoạn sự kiện (đã duyệt)</h2></div>
        <div id="chart-event-status"></div>
    </div>
    <div class="content-card">
        <div class="section-heading"><h2>Trạng thái duyệt</h2></div>
        <div id="chart-event-approval"></div>
    </div>
    <div class="content-card">
        <div class="section-heading"><h2>Trạng thái vé</h2></div>
        <div id="chart-reg-status"></div>
    </div>
</section>

<section class="content-card">
    <div class="section-heading"><h2>Top sự kiện nhiều lượt đăng ký</h2></div>
    <div id="top-events"></div>
</section>

<?php
admin_layout_bottom();
