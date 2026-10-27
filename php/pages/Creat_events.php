<?php
require_once __DIR__ . '/../auth/AdminCore.php';

$admin        = AdminGuard::requireLoginPage();

// Chỉ người dùng thường được tạo sự kiện; admin chỉ quản lý/duyệt
if (AdminGuard::isAdmin($admin)) {
    header('Location: events_admin.php');
    exit;
}

$afterUrl     = 'MyEvents.php'; // nơi quay về sau khi tạo

// Loại sự kiện (khớp cột sukien.DanhMuc)
$categories = EventModel::CATEGORIES;

$h = fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

// Tài khoản ngân hàng đã lưu của người tạo (để chọn lại, không phải nhập lần nữa)
$stmt = Database::getConnection()->prepare(
    'SELECT ID, TenNganHang, SoTaiKhoan, TenChuTaiKhoan FROM taikhoan_nganhang
     WHERE ID_NguoiDung = :id ORDER BY ID DESC'
);
$stmt->execute(['id' => (int) $admin['ID']]);
$bankAccounts = $stmt->fetchAll();

// Che bớt số tài khoản khi hiển thị: ****1234
$maskAccount = static function (string $number): string {
    $len = strlen($number);
    return $len > 4 ? str_repeat('*', $len - 4) . substr($number, -4) : $number;
};

// Bố cục giống trang cá nhân: header + breadcrumb + menu tài khoản bên trái
require_once __DIR__ . '/../includes/helpers.php'; // avatar_initial(), avatar_url()

$base_url       = AdminGuard::BASE_URL;
$e              = $h; // account-sidebar.php dùng biến $e
$fullname       = (string) ($_SESSION['user_name'] ?? $admin['HoTen']);
$initial        = avatar_initial($fullname);
$avatarUrl      = avatar_url($base_url, $_SESSION['user_avatar'] ?? null);
$sidebar_active = 'events';

// Trang này KHÔNG nạp admin.css (trùng tên lớp .sidebar/.main-content với Account.css)
$page_title  = 'Tạo sự kiện mới';
$page_styles = ['assets/css/Account.css', 'assets/css/CreateEvent.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="account-container">
    <div class="breadcrumb">
        <a href="<?= $h($base_url) ?>index.php">Trang chủ</a>
        <i class="fa-solid fa-chevron-right"></i>
        <span>Tạo sự kiện mới</span>
    </div>

    <div class="account-layout">
        <?php require __DIR__ . '/../includes/account-sidebar.php'; ?>

        <?php /* data-admin-page: cho admin.js biết chạy trang nào; data-api-endpoint / data-csrf-token: ApiClient đọc ở đây */ ?>
        <main class="main-content create-event"
              data-admin-page="event-create"
              data-api-endpoint="<?= $h($base_url) ?>php/auth/api.php"
              data-csrf-token="<?= $h(Csrf::token()) ?>">
            <h2 class="page-title">Tạo sự kiện mới</h2>

<div class="wz-layout"
     data-after-url="<?= $h($afterUrl) ?>">

    <!-- FORM NHIỀU BƯỚC -->
    <div class="wz-main">

        <ol class="wz-stepper" id="wz-stepper">
            <li class="wz-step active" data-step="1"><span class="wz-circle">1</span><span class="wz-label">Thông tin</span></li>
            <li class="wz-step" data-step="2"><span class="wz-circle">2</span><span class="wz-label">Vé &amp; mở bán</span></li>
            <li class="wz-step" data-step="3"><span class="wz-circle">3</span><span class="wz-label">Thanh toán &amp; giấy phép</span></li>
            <li class="wz-step" data-step="4"><span class="wz-circle">4</span><span class="wz-label">Xác nhận</span></li>
        </ol>

        <form id="wz-form" class="wz-card" novalidate>

            <!-- BƯỚC 1: sukien (TenSuKien, DiaDiem, ThoiGianBatDau/KetThuc) + chitiet_sukien + hinhanh_sukien -->
            <section class="wz-panel" data-panel="1">
                <h2 class="wz-title">Bước 1: Thông tin sự kiện</h2>

                <div class="form-group">
                    <label for="wz-name">Tên sự kiện <span class="wz-req">*</span></label>
                    <input type="text" id="wz-name" name="name" class="input" maxlength="200"
                           placeholder="Ví dụ: Đêm nhạc Acoustic - Mùa thu cho em">
                    <small class="field-error" data-error="name"></small>
                </div>

                <div class="form-group">
                    <label for="wz-category">Loại sự kiện <span class="wz-req">*</span></label>
                    <select id="wz-category" name="category" class="input">
                        <option value="" selected disabled>— Chọn loại sự kiện —</option>
                        <?php foreach ($categories as $value => $label): ?>
                            <option value="<?= $h($value) ?>"><?= $h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="field-error" data-error="category"></small>
                </div>

                <div class="form-group">
                    <label for="wz-location">Địa điểm tổ chức <span class="wz-req">*</span></label>
                    <input type="text" id="wz-location" name="location" class="input" maxlength="255"
                           placeholder="Ví dụ: Nhà hát Hòa Bình, 240 Đường 3/2, Quận 10, TP.HCM">
                    <small class="field-error" data-error="location"></small>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="wz-start">Bắt đầu <span class="wz-req">*</span></label>
                        <input type="datetime-local" id="wz-start" name="start_time" class="input">
                        <small class="field-error" data-error="start_time"></small>
                    </div>
                    <div class="form-group">
                        <label for="wz-end">Kết thúc <span class="wz-req">*</span></label>
                        <input type="datetime-local" id="wz-end" name="end_time" class="input">
                        <small class="field-error" data-error="end_time"></small>
                    </div>
                </div>

                <div class="form-group">
                    <label>Ảnh sự kiện <span class="wz-req">*</span></label>
                    <label class="wz-drop" id="wz-images-drop" for="wz-images">
                        <strong>Bấm để chọn ảnh</strong> hoặc kéo thả vào đây
                        <small>JPG, PNG, WEBP, GIF · tối đa 8 ảnh · ảnh lớn sẽ tự được thu nhỏ</small>
                    </label>
                    <input type="file" id="wz-images" class="wz-file" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
                    <div class="wz-thumbs" id="wz-images-list"></div>
                    <small class="field-error" data-error="images"></small>
                </div>

                <div class="form-group">
                    <label for="wz-description">Mô tả sự kiện</label>
                    <textarea id="wz-description" name="description" class="input" rows="5" maxlength="5000"
                              placeholder="Nội dung chương trình, khách mời, quy định tham gia..."></textarea>
                    <div class="wz-counter"><span id="wz-desc-count">0</span> / 5.000 ký tự</div>
                    <small class="field-error" data-error="description"></small>
                </div>

                <div class="form-group">
                    <label for="wz-contact">Thông tin liên hệ</label>
                    <input type="text" id="wz-contact" name="contact" class="input" maxlength="500"
                           placeholder="Số điện thoại, email hoặc fanpage của ban tổ chức">
                    <small class="field-error" data-error="contact"></small>
                </div>
            </section>

            <!-- BƯỚC 2: SoLuongToiDa, ThoiGianMoBan/DongBan + loaive -->
            <section class="wz-panel" data-panel="2" hidden>
                <h2 class="wz-title">Bước 2: Vé &amp; thời gian mở bán</h2>

                <div class="form-group">
                    <label for="wz-capacity">Số lượng tối đa (sức chứa) <span class="wz-req">*</span></label>
                    <input type="number" id="wz-capacity" name="capacity" class="input" min="1" max="1000000"
                           placeholder="Ví dụ: 200">
                    <div class="wz-chips" id="wz-chips">
                        <button type="button" class="wz-chip" data-value="50">50</button>
                        <button type="button" class="wz-chip" data-value="100">100</button>
                        <button type="button" class="wz-chip" data-value="200">200</button>
                        <button type="button" class="wz-chip" data-value="500">500</button>
                        <button type="button" class="wz-chip" data-value="1000">1.000</button>
                    </div>
                    <small class="field-error" data-error="capacity"></small>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="wz-sale-open">Mở bán vé từ</label>
                        <input type="datetime-local" id="wz-sale-open" name="sale_open" class="input">
                        <small class="field-error" data-error="sale_open"></small>
                    </div>
                    <div class="form-group">
                        <label for="wz-sale-close">Đóng bán vé lúc</label>
                        <input type="datetime-local" id="wz-sale-close" name="sale_close" class="input">
                        <small class="field-error" data-error="sale_close"></small>
                    </div>
                </div>
                <p class="form-hint">Để trống nếu muốn bán ngay khi được duyệt và bán đến lúc sự kiện kết thúc.</p>

                <div class="wz-tickets-head">
                    <h3>Loại vé <span class="wz-req">*</span></h3>
                    <span class="wz-alloc" id="wz-alloc"></span>
                </div>
                <div id="wz-tickets"></div>
                <button type="button" class="btn btn-light" id="wz-add-ticket">+ Thêm loại vé</button>
                <small class="field-error" data-error="tickets"></small>
            </section>

            <!-- BƯỚC 3: taikhoan_nganhang + giay_phep_su_kien (+ chế độ duyệt cho admin) -->
            <section class="wz-panel" data-panel="3" hidden>
                <h2 class="wz-title">Bước 3: Thanh toán &amp; giấy phép</h2>

                <div class="form-group">
                    <label for="wz-bank">Tài khoản nhận tiền bán vé <span id="wz-bank-req" class="wz-req" hidden>*</span></label>
                    <select id="wz-bank" name="bank_id" class="input">
                        <option value="">— Không chọn (sự kiện miễn phí) —</option>
                        <?php foreach ($bankAccounts as $bank): ?>
                            <option value="<?= (int) $bank['ID'] ?>">
                                <?= $h($bank['TenNganHang']) ?> · <?= $h($maskAccount((string) $bank['SoTaiKhoan'])) ?> · <?= $h($bank['TenChuTaiKhoan']) ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="new">+ Thêm tài khoản mới</option>
                    </select>
                    <small class="field-error" data-error="bank"></small>
                </div>

                <div id="wz-bank-new" hidden>
                    <div class="form-group">
                        <label for="wz-bank-name">Tên ngân hàng</label>
                        <input type="text" id="wz-bank-name" name="bank_name" class="input" maxlength="150"
                               placeholder="Ví dụ: Vietcombank">
                        <small class="field-error" data-error="bank_name"></small>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="wz-bank-number">Số tài khoản</label>
                            <input type="text" id="wz-bank-number" name="bank_number" class="input" maxlength="24" inputmode="numeric">
                            <small class="field-error" data-error="bank_number"></small>
                        </div>
                        <div class="form-group">
                            <label for="wz-bank-holder">Tên chủ tài khoản</label>
                            <input type="text" id="wz-bank-holder" name="bank_holder" class="input" maxlength="150"
                                   placeholder="NGUYEN VAN A">
                            <small class="field-error" data-error="bank_holder"></small>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Giấy phép / tài liệu chứng minh <span class="wz-req">*</span></label>
                    <label class="wz-drop" id="wz-licenses-drop" for="wz-licenses">
                        <strong>Bấm để chọn tệp</strong> hoặc kéo thả vào đây
                        <small>PDF, JPG, PNG, WEBP · tối đa 5 tệp · mỗi tệp dưới 10 MB · chỉ quản trị viên xem được</small>
                    </label>
                    <input type="file" id="wz-licenses" class="wz-file" accept="application/pdf,image/jpeg,image/png,image/webp" multiple>
                    <ul class="wz-files" id="wz-licenses-list"></ul>
                    <small class="field-error" data-error="licenses"></small>
                </div>

                <input type="hidden" name="approval" value="pending">
                <p class="form-hint">Sự kiện sẽ ở trạng thái "Chờ duyệt". Sau khi quản trị viên duyệt, sự kiện mới hiển thị và mở bán vé.</p>
            </section>

            <!-- BƯỚC 4: XÁC NHẬN -->
            <section class="wz-panel" data-panel="4" hidden>
                <h2 class="wz-title">Bước 4: Kiểm tra &amp; xác nhận</h2>

                <dl class="wz-review">
                    <div><dt>Tên sự kiện</dt><dd id="rv-name">—</dd></div>
                    <div><dt>Loại sự kiện</dt><dd id="rv-category">—</dd></div>
                    <div><dt>Địa điểm</dt><dd id="rv-location">—</dd></div>
                    <div><dt>Thời gian diễn ra</dt><dd id="rv-time">—</dd></div>
                    <div><dt>Mở bán vé</dt><dd id="rv-sale">—</dd></div>
                    <div><dt>Số lượng tối đa</dt><dd id="rv-capacity">—</dd></div>
                    <div><dt>Loại vé</dt><dd id="rv-tickets">—</dd></div>
                    <div><dt>Ảnh sự kiện</dt><dd id="rv-images">—</dd></div>
                    <div><dt>Tài khoản nhận tiền</dt><dd id="rv-bank">—</dd></div>
                    <div><dt>Giấy phép</dt><dd id="rv-licenses">—</dd></div>
                    <div><dt>Chế độ duyệt</dt><dd id="rv-approval">—</dd></div>
                    <div><dt>Người tạo</dt><dd><?= $h($admin['HoTen']) ?></dd></div>
                </dl>

                <label class="wz-agree">
                    <input type="checkbox" id="wz-agree">
                    <span>Tôi xác nhận thông tin trên là chính xác và đồng ý đăng sự kiện này.</span>
                </label>
                <small class="field-error" id="wz-agree-error"></small>
            </section>

            <div class="wz-nav">
                <button type="button" class="btn btn-light" id="wz-prev">Quay lại</button>
                <button type="button" class="btn btn-primary" id="wz-next">Tiếp theo</button>
            </div>
        </form>
    </div>

</div>
        </main>
    </div>
</div>

<div class="toast-stack" id="toast-stack" aria-live="polite"></div>

<?php
$page_scripts = ['assets/js/admin.js'];
require_once __DIR__ . '/../includes/footer.php';
