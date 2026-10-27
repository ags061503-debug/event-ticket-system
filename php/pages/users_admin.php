<?php
require_once __DIR__ . '/../auth/AdminCore.php';

$admin        = AdminGuard::requirePage();
$pageTitle    = 'Quản lý người dùng';
$pageSubtitle = 'Xem, tìm kiếm và xóa tài khoản';
$activeMenu   = 'users';

require_once __DIR__ . '/layout.php';
admin_layout_top($admin, $pageTitle, $pageSubtitle, $activeMenu);
?>

<section class="content-card">
    <div class="toolbar">
        <input type="search" id="search-input" class="input" placeholder="Tìm theo tên, email, số điện thoại..." autocomplete="off">
        <select id="filter-role" class="input">
            <option value="">Tất cả vai trò</option>
            <option value="admin">Quản trị viên</option>
            <option value="user">Người dùng</option>
        </select>
        <span class="toolbar-info" id="list-summary"></span>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>ID</th><th>Người dùng</th><th>Số điện thoại</th><th>Vai trò</th>
                    <th>Sự kiện đã tạo</th><th>Vé đã mua</th><th>Ngày tạo</th><th class="col-actions">Thao tác</th>
                </tr>
            </thead>
            <tbody id="list-body"></tbody>
        </table>
    </div>

    <div class="pagination" id="pagination"></div>
</section>

<!-- Hộp thoại: các sự kiện đã tạo của một người dùng -->
<div class="modal" id="user-events-modal" hidden>
    <div class="modal-dialog modal-dialog--wide" role="dialog" aria-modal="true" aria-labelledby="user-events-title">
        <div class="modal-header">
            <h3 id="user-events-title">Sự kiện đã tạo</h3>
            <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
        </div>
        <div id="user-events-body"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light" data-close>Đóng</button>
        </div>
    </div>
</div>

<?php
admin_layout_bottom();
