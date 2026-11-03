<?php
/**
 * TRANG TẠO SỰ KIỆN (và sửa sự kiện: Creat_events.php?id=...) - chỉ HIỂN THỊ form.
 *
 * Bấm nút gửi thì form được gửi (POST) tới php/auth/Process-event.php:
 * file đó kiểm tra dữ liệu, lưu database rồi chuyển sang "Sự kiện của tôi",
 * hoặc quay lại đây kèm các lỗi cần hiển thị.
 */
require_once __DIR__ . '/../includes/Event_common.php';
require_once __DIR__ . '/../config/Database.php';   // tạo biến $pdo (kết nối MySQL)
require_once __DIR__ . '/../includes/Helpers.php';  // avatar_initial(), avatar_url()

require_login();
if (is_admin()) {
    redirect_to('php/pages/Admin_events.php'); // admin chỉ duyệt, không tạo sự kiện
}

$userId  = (int) $_SESSION['user_id'];
$eventId = (int) ($_GET['id'] ?? 0); // có id = đang sửa
$isEdit  = $eventId > 0;

// ---------------------------------------------------------------
// 1. Khi sửa: lấy sự kiện cũ (chỉ của chính mình, chưa được duyệt và chưa có ai đăng ký)
// ---------------------------------------------------------------
$old      = null;
$oldImage = null;

if ($isEdit) {
    [$old, $problem] = load_editable_event($pdo, $eventId, $userId);
    if ($problem) {
        flash('error', $problem);
        redirect_to('php/pages/Myevents.php');
    }
    $oldImage = event_cover_path($pdo, $eventId);
}

// ---------------------------------------------------------------
// 2. Giá trị ban đầu của form
// ---------------------------------------------------------------
$form = [
    'name'        => '',
    'category'    => '',
    'location'    => '',
    'start_time'  => '',
    'end_time'    => '',
    'sale_start'  => '',
    'sale_end'    => '',
    'bank_name'   => '',
    'bank_number' => '',
    'bank_holder' => '',
    'capacity'    => '',
    'description' => '',
    'contact'     => '',
    'tickets'     => [['name' => '', 'price' => '', 'qty' => '']],
];

if ($old) {
    $form['name']        = $old['TenSuKien'];
    $form['category']    = $old['DanhMuc'];
    $form['location']    = $old['DiaDiem'];
    $form['start_time']  = date('d/m/Y H:i', strtotime($old['ThoiGianBatDau']));
    $form['end_time']    = date('d/m/Y H:i', strtotime($old['ThoiGianKetThuc']));
    $form['sale_start']  = $old['ThoiGianMoBan']   ? date('d/m/Y H:i', strtotime($old['ThoiGianMoBan']))   : '';
    $form['sale_end']    = $old['ThoiGianDongBan'] ? date('d/m/Y H:i', strtotime($old['ThoiGianDongBan'])) : '';
    $form['capacity']    = (string) $old['SoLuongToiDa'];
    $form['description'] = (string) $old['MoTaChiTiet'];
    $form['contact']     = (string) $old['ThongTinLienHe'];

    if (!empty($old['ID_TaiKhoanNganHang'])) {
        $stmt = $pdo->prepare('SELECT TenNganHang, SoTaiKhoan, TenChuTaiKhoan FROM taikhoan_nganhang WHERE ID = :id AND ID_NguoiDung = :uid');
        $stmt->execute(['id' => $old['ID_TaiKhoanNganHang'], 'uid' => $userId]);
        if ($bank = $stmt->fetch()) {
            $form['bank_name']   = $bank['TenNganHang'];
            $form['bank_number'] = $bank['SoTaiKhoan'];
            $form['bank_holder'] = $bank['TenChuTaiKhoan'];
        }
    }

    $stmt = $pdo->prepare('SELECT TenLoaiVe, GiaVe, SoLuongPhatHanh FROM loaive WHERE ID_SuKien = :id ORDER BY ID');
    $stmt->execute(['id' => $eventId]);
    $form['tickets'] = [];
    foreach ($stmt->fetchAll() as $t) {
        $form['tickets'][] = ['name' => $t['TenLoaiVe'], 'price' => (string) (int) $t['GiaVe'], 'qty' => (string) $t['SoLuongPhatHanh']];
    }
}

// ---------------------------------------------------------------
// 3. Lấy lại dữ liệu đã nhập nếu lần gửi trước bị lỗi
// ---------------------------------------------------------------
$errors = []; // tên ô => thông báo lỗi (lấy từ session nếu lần gửi trước bị lỗi)

// Vừa gửi form bị lỗi: Process-event.php đã lưu lại dữ liệu đã nhập + các lỗi trong session
$saved = $_SESSION['event_form'] ?? null;
unset($_SESSION['event_form']);
if ($saved) {
    $form   = $saved['values'] + $form;
    foreach (['start_time', 'end_time', 'sale_start', 'sale_end'] as $key) {
        $form[$key] = datetime_input_value($form[$key]);
    }
    $errors = $saved['errors'];
}

// ---------------------------------------------------------------
// 4. Hiển thị form
// ---------------------------------------------------------------
$base_url       = BASE_URL;
$e              = fn($value): string => h($value);  // Account-sidebar.php dùng biến $e
$fullname       = (string) ($_SESSION['user_name'] ?? '');
$initial        = avatar_initial($fullname);
$avatarUrl      = avatar_url($base_url, $_SESSION['user_avatar'] ?? null);
$sidebar_active = ''; // trang này không thuộc mục nào trong menu bên trái

$page_title   = $isEdit ? 'Sửa sự kiện' : 'Tạo sự kiện mới';
$page_styles  = ['assets/css/Account.css', 'assets/css/Createevent.css'];
$page_scripts = ['assets/js/Create-event.js'];
require_once __DIR__ . '/../includes/Header.php';

// Hàm in lỗi dưới một ô
$fieldError = fn(string $name): string => isset($errors[$name]) && is_string($errors[$name])
    ? '<small class="field-error">' . h($errors[$name]) . '</small>' : '';
?>
<!-- Bảng chọn ngày giờ theo kiểu ngày/tháng/năm (flatpickr). Không tải được thì vẫn gõ tay dd/mm/yyyy hh:mm được. -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/l10n/vn.js"></script>
<div class="account-container">
    <div class="breadcrumb">
        <a href="<?= h($base_url) ?>php/pages/Home.php">Trang chủ</a>
        <i class="fa-solid fa-chevron-right"></i>
        <span><?= h($page_title) ?></span>
    </div>

    <div class="account-layout">
        <?php require __DIR__ . '/../includes/Account-sidebar.php'; ?>

        <main class="main-content create-event">
            <h2 class="page-title"><?= h($page_title) ?></h2>

            <?php if (!empty($errors['general'])): ?>
                <p class="form-alert"><?= h($errors['general']) ?></p>
            <?php elseif ($errors): ?>
                <p class="form-alert">Vui lòng kiểm tra lại các ô báo lỗi bên dưới (và chọn lại ảnh nếu cần).</p>
            <?php endif; ?>

            <form class="form-card" method="post" enctype="multipart/form-data" novalidate
                  action="<?= h($base_url) ?>php/auth/Process-event.php">
                <?= csrf_field() ?>
                <?php if ($isEdit): ?>
                    <input type="hidden" name="id" value="<?= $eventId ?>">
                    <p class="form-hint">Sau khi lưu, sự kiện sẽ quay lại trạng thái "Chờ duyệt" để admin duyệt lại.</p>
                <?php endif; ?>

                <div class="form-group">
                    <label for="name">Tên sự kiện <span class="req">*</span></label>
                    <input class="input" type="text" id="name" name="name" maxlength="255"
                           placeholder="Ví dụ: Đêm nhạc Acoustic - Mùa thu cho em"
                           value="<?= h($form['name']) ?>">
                    <?= $fieldError('name') ?>
                </div>

                <div class="form-group">
                    <label for="category">Loại sự kiện <span class="req">*</span></label>
                    <select class="input" id="category" name="category">
                        <option value="">— Chọn loại sự kiện —</option>
                        <?php foreach (EVENT_CATEGORIES as $key => $label): ?>
                            <option value="<?= h($key) ?>" <?= $form['category'] === $key ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= $fieldError('category') ?>
                </div>

                <div class="form-group">
                    <label for="location">Địa điểm tổ chức <span class="req">*</span></label>
                    <input class="input" type="text" id="location" name="location" maxlength="255"
                           placeholder="Ví dụ: Nhà hát Hòa Bình, 240 Đường 3/2, Quận 10, TP.HCM"
                           value="<?= h($form['location']) ?>">
                    <?= $fieldError('location') ?>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="start_time">Bắt đầu <span class="req">*</span></label>
                        <input class="input" type="text" id="start_time" name="start_time" value="<?= h($form['start_time']) ?>" placeholder="dd/mm/yyyy hh:mm" autocomplete="off">
                        <?= $fieldError('start_time') ?>
                    </div>
                    <div class="form-group">
                        <label for="end_time">Kết thúc <span class="req">*</span></label>
                        <input class="input" type="text" id="end_time" name="end_time" value="<?= h($form['end_time']) ?>" placeholder="dd/mm/yyyy hh:mm" autocomplete="off">
                        <?= $fieldError('end_time') ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="sale_start">Ngày bắt đầu bán vé <span class="req">*</span></label>
                        <input class="input" type="text" id="sale_start" name="sale_start" value="<?= h($form['sale_start']) ?>" placeholder="dd/mm/yyyy hh:mm" autocomplete="off">
                        <?= $fieldError('sale_start') ?>
                    </div>
                    <div class="form-group">
                        <label for="sale_end">Ngày kết thúc bán vé <span class="req">*</span></label>
                        <input class="input" type="text" id="sale_end" name="sale_end" value="<?= h($form['sale_end']) ?>" placeholder="dd/mm/yyyy hh:mm" autocomplete="off">
                        <?= $fieldError('sale_end') ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="capacity">Số lượng tối đa (người tham dự) <span class="req">*</span></label>
                    <input class="input" type="number" id="capacity" name="capacity" min="1" max="1000000"
                           value="<?= h($form['capacity']) ?>">
                    <?= $fieldError('capacity') ?>
                </div>

                <div class="form-group">
                    <label for="description">Mô tả sự kiện</label>
                    <textarea class="input" id="description" name="description" rows="5" maxlength="5000"><?= h($form['description']) ?></textarea>
                    <?= $fieldError('description') ?>
                </div>

                <div class="form-group">
                    <label for="contact">Thông tin liên hệ</label>
                    <input class="input" type="text" id="contact" name="contact" maxlength="500"
                           placeholder="Số điện thoại hoặc email của đơn vị tổ chức"
                           value="<?= h($form['contact']) ?>">
                    <?= $fieldError('contact') ?>
                </div>

                <div class="form-group">
                    <label for="image">Ảnh sự kiện <?= $isEdit ? '' : '<span class="req">*</span>' ?></label>
                    <?php if ($isEdit): ?>
                        <?php if ($oldImage): ?>
                            <img class="image-preview" src="<?= h(event_image_url($oldImage)) ?>" alt="Ảnh hiện tại">
                        <?php endif; ?>
                        <p class="form-hint">Không thể thay đổi ảnh khi sửa sự kiện.</p>
                    <?php else: ?>
                        <input class="input" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                        <p class="form-hint">Chỉ 1 ảnh, định dạng JPG/PNG/WEBP, tối đa 5MB.</p>
                        <?= $fieldError('image') ?>
                    <?php endif; ?>
                </div>

                <h3 class="form-subtitle">Loại vé <span class="req">*</span></h3>
                <?php if (!empty($errors['tickets'])): ?>
                    <ul class="ticket-errors">
                        <?php foreach ($errors['tickets'] as $message): ?>
                            <li><?= h($message) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <div id="tickets">
                    <?php foreach ($form['tickets'] as $t): ?>
                        <div class="ticket-row">
                            <input class="input" type="text" name="ticket_name[]" maxlength="100" placeholder="Tên loại vé (VD: Vé thường)" value="<?= h($t['name']) ?>">
                            <input class="input" type="number" name="ticket_price[]" min="0" placeholder="Giá (đ), 0 = miễn phí" value="<?= h($t['price']) ?>">
                            <input class="input" type="number" name="ticket_qty[]" min="1" placeholder="Số lượng" value="<?= h($t['qty']) ?>">
                            <button type="button" class="btn btn-light remove-ticket" title="Xóa dòng này">&times;</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-light" id="add-ticket">+ Thêm loại vé</button>

                <h3 class="form-subtitle">Tài khoản ngân hàng nhận tiền</h3>
                <p class="form-hint bank-hint">Bắt buộc nếu sự kiện có vé thu phí. Sự kiện miễn phí có thể để trống.</p>
                <div class="form-row">
                    <div class="form-group">
                        <label for="bank_name">Ngân hàng</label>
                        <input class="input" type="text" id="bank_name" name="bank_name" maxlength="150"
                               placeholder="VD: Vietcombank" value="<?= h($form['bank_name']) ?>">
                        <?= $fieldError('bank_name') ?>
                    </div>
                    <div class="form-group">
                        <label for="bank_number">Số tài khoản</label>
                        <input class="input" type="text" id="bank_number" name="bank_number" maxlength="30" inputmode="numeric"
                               placeholder="VD: 0123456789" value="<?= h($form['bank_number']) ?>">
                        <?= $fieldError('bank_number') ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="bank_holder">Tên chủ tài khoản</label>
                    <input class="input" type="text" id="bank_holder" name="bank_holder" maxlength="150"
                           placeholder="VD: NGUYEN VAN A" value="<?= h($form['bank_holder']) ?>">
                    <?= $fieldError('bank_holder') ?>
                </div>

                <div class="form-actions">
                    <a class="btn btn-light" href="<?= h($base_url) ?>php/pages/Myevents.php">Hủy</a>
                    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Lưu thay đổi' : 'Gửi sự kiện' ?></button>
                </div>
            </form>
        </main>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/Footer.php';
