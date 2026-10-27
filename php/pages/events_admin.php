<?php
require_once __DIR__ . '/../auth/AdminCore.php';

$admin        = AdminGuard::requirePage();
$pageTitle    = 'Quản lý sự kiện';
$pageSubtitle = 'Xem xét giấy phép, duyệt, chỉnh sửa và theo dõi sự kiện do người dùng tạo';
$activeMenu   = 'events';

require_once __DIR__ . '/layout.php';
admin_layout_top($admin, $pageTitle, $pageSubtitle, $activeMenu);
?>

<section class="content-card">
    <div class="toolbar">
        <input type="search" id="search-input" class="input"  autocomplete="off">
        <select id="filter-approval" class="input">
            <option value="">Tất cả</option>
            <option value="pending">Chờ duyệt</option>
            <option value="approved">Đã duyệt</option>
            <option value="rejected">Từ chối</option>
        </select>
        <select id="filter-status" class="input">
            <option value="">Tất cả </option>
            <option value="upcoming">Sắp mở bán</option>
            <option value="selling">Đang bán</option>
            <option value="closed">Đã đóng bán</option>
            <option value="ended">Đã kết thúc</option>
            <option value="cancelled">Đã hủy</option>
        </select>
        <span class="toolbar-info" id="list-summary"></span>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Mã</th>
                    <th>Sự kiện</th>
                    <th>Thời gian</th>
                    <th>Người tạo</th>
                    <th>Đã đăng ký</th>
                    <th>Trạng thái</th>
                    <th>Giai đoạn</th>
                    <th class="col-actions">Thao tác</th>
                </tr>
            </thead>
            <tbody id="list-body"></tbody>
        </table>
    </div>

    <div class="pagination" id="pagination"></div>
</section>

<!-- Hộp thoại xem chi tiết (ảnh, vé, tài khoản, giấy phép, lịch sử duyệt) -->
<div class="modal" id="detail-modal" hidden>
    <div class="modal-dialog modal-dialog--wide" role="dialog" aria-modal="true" aria-labelledby="detail-title">
        <div class="modal-header">
            <h3 id="detail-title">Chi tiết sự kiện</h3>
            <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
        </div>
        <div id="detail-body"></div>
        <div class="modal-footer" id="detail-actions"></div>
    </div>
</div>

<!-- Hộp thoại sửa thông tin (ảnh, giấy phép và loại vé không sửa ở đây) -->
<div class="modal" id="event-modal" hidden>
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="event-modal-title">
        <div class="modal-header">
            <h3 id="event-modal-title">Sửa sự kiện</h3>
            <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
        </div>
        <form id="event-form" novalidate>
            <input type="hidden" name="id">
            <div class="form-group">
                <label for="event-name">Tên sự kiện</label>
                <input type="text" id="event-name" name="name" class="input" maxlength="200">
                <small class="field-error" data-error="name"></small>
            </div>
            <div class="form-group">
                <label for="event-category">Loại sự kiện</label>
                <select id="event-category" name="category" class="input">
                    <?php foreach (EventModel::CATEGORIES as $value => $label): ?>
                        <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error" data-error="category"></small>
            </div>
            <div class="form-group">
                <label for="event-location">Địa điểm</label>
                <input type="text" id="event-location" name="location" class="input" maxlength="255">
                <small class="field-error" data-error="location"></small>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="event-start">Bắt đầu</label>
                    <input type="datetime-local" id="event-start" name="start_time" class="input">
                    <small class="field-error" data-error="start_time"></small>
                </div>
                <div class="form-group">
                    <label for="event-end">Kết thúc</label>
                    <input type="datetime-local" id="event-end" name="end_time" class="input">
                    <small class="field-error" data-error="end_time"></small>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="event-sale-open">Mở bán vé từ</label>
                    <input type="datetime-local" id="event-sale-open" name="sale_open" class="input">
                    <small class="field-error" data-error="sale_open"></small>
                </div>
                <div class="form-group">
                    <label for="event-sale-close">Đóng bán vé lúc</label>
                    <input type="datetime-local" id="event-sale-close" name="sale_close" class="input">
                    <small class="field-error" data-error="sale_close"></small>
                </div>
            </div>
            <div class="form-group">
                <label for="event-capacity">Số lượng tối đa</label>
                <input type="number" id="event-capacity" name="capacity" class="input" min="1" max="1000000">
                <small class="field-error" data-error="capacity"></small>
            </div>
            <div class="form-group">
                <label for="event-description">Mô tả</label>
                <textarea id="event-description" name="description" class="input" rows="4" maxlength="5000"></textarea>
                <small class="field-error" data-error="description"></small>
            </div>
            <div class="form-group">
                <label for="event-contact">Thông tin liên hệ</label>
                <input type="text" id="event-contact" name="contact" class="input" maxlength="500">
                <small class="field-error" data-error="contact"></small>
            </div>
            <p class="form-hint" id="event-hint"></p>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-close>Hủy</button>
                <button type="submit" class="btn btn-primary" id="event-save">Lưu</button>
            </div>
        </form>
    </div>
</div>

<!-- Hộp thoại từ chối: bắt buộc nhập lý do (người tổ chức sẽ thấy lý do này) -->
<div class="modal" id="reject-modal" hidden>
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="reject-title">
        <div class="modal-header">
            <h3 id="reject-title">Từ chối sự kiện</h3>
            <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
        </div>
        <form id="reject-form" novalidate>
            <input type="hidden" name="id">
            <input type="hidden" name="decision" value="rejected">
            <p class="form-hint" id="reject-name"></p>
            <div class="form-group">
                <label for="reject-reason">Lý do từ chối <span class="wz-req">*</span></label>
                <textarea id="reject-reason" name="reason" class="input" rows="4" maxlength="1000"
                          placeholder="Ví dụ: Giấy phép không rõ nét / thiếu xác nhận của đơn vị cho thuê địa điểm..."></textarea>
                <small class="field-error" data-error="reason"></small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-close>Hủy</button>
                <button type="submit" class="btn btn-danger" id="reject-save">Từ chối sự kiện</button>
            </div>
        </form>
    </div>
</div>

<?php
admin_layout_bottom();
