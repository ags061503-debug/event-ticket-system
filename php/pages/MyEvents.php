<?php
session_start();

$base_url = '/event-ticket-system/';

// Chưa đăng nhập thì quay lại trang đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'php/pages/Login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/AdminCore.php'; // Csrf, EventModel::CATEGORIES (cho hộp thoại chi tiết/sửa)
require_once __DIR__ . '/../includes/helpers.php'; // avatar_initial(), avatar_url()

$e = fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

// Thông tin hiển thị ở sidebar lấy từ session (giống header)
$fullname  = (string) ($_SESSION['user_name'] ?? '');
$initial   = avatar_initial($fullname);
$avatarUrl = avatar_url($base_url, $_SESSION['user_avatar'] ?? null);

// Nhãn + màu cho trạng thái duyệt và trạng thái hoạt động (theo ENUM trong bảng sukien)
$approvalBadges = [
    'pending'  => ['Chờ duyệt',    'is-pending'],
    'approved' => ['Đã duyệt',     'is-success'],
    'rejected' => ['Bị từ chối',   'is-cancelled'],
];
$eventBadges = [
    'active'    => ['Đang hoạt động', 'is-success'],
    'cancelled' => ['Đã hủy',         'is-cancelled'],
];

$events    = [];
$loadError = false;

try {
    // Sự kiện do chính người dùng tạo + số người đã đăng ký còn hiệu lực
    $stmt = $pdo->prepare(
        "SELECT s.ID, s.TenSuKien, s.DiaDiem, s.ThoiGianBatDau, s.SoLuongToiDa,
                s.TrangThaiDuyet, s.TrangThai, s.LyDoKhongDuyet,
                (SELECT COUNT(*)
                   FROM dangkysukien d
                  WHERE d.ID_SuKien = s.ID
                    AND d.TrangThai IN ('confirmed', 'checked_in')) AS DaDangKy
         FROM sukien s
         WHERE s.ID_NguoiTao = :uid
         ORDER BY s.ThoiGianBatDau DESC, s.ID DESC"
    );
    $stmt->execute(['uid' => (int) $_SESSION['user_id']]);
    $events = $stmt->fetchAll();
} catch (PDOException $ex) {
    error_log('My events page error: ' . $ex->getMessage());
    $loadError = true;
}

$page_title     = 'Sự kiện của tôi';
$page_styles    = ['assets/css/Account.css', 'assets/css/MyOrders.css', 'assets/css/MyEvents.css'];
$sidebar_active = 'events';
require_once __DIR__ . '/../includes/header.php';
?>
    <div class="account-container">
        <div class="breadcrumb">
            <a href="<?= $e($base_url) ?>index.php">Trang chủ</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Sự kiện của tôi</span>
        </div>

        <div class="account-layout">
            <?php require __DIR__ . '/../includes/account-sidebar.php'; ?>

            <?php /* data-admin-page: cho admin.js biết chạy trang nào; data-api-endpoint / data-csrf-token: ApiClient đọc ở đây */ ?>
            <main class="main-content"
                  data-admin-page="my-events"
                  data-api-endpoint="<?= $e($base_url) ?>php/auth/api.php"
                  data-csrf-token="<?= $e(Csrf::token()) ?>">
                <h2 class="page-title">Sự kiện của tôi</h2>

                <?php if ($loadError): ?>
                    <p class="orders-error" role="alert">
                        Không thể tải danh sách sự kiện. Vui lòng thử lại sau.
                    </p>
                <?php elseif (empty($events)): ?>
                    <div class="orders-empty">
                        
                        <p class="orders-empty__text">Bạn chưa tạo sự kiện nào</p>
                        <a class="btn-buy" href="<?= $e($base_url) ?>php/pages/Creat_events.php">Tạo sự kiện</a>
                    </div>
                <?php else: ?>
                    <ul class="order-list order-list--flush">
                        <?php foreach ($events as $event): ?>
                            <?php
                            $eventTime = new DateTimeImmutable((string) $event['ThoiGianBatDau']);
                            [$approvalLabel, $approvalClass] = $approvalBadges[$event['TrangThaiDuyet']] ?? [(string) $event['TrangThaiDuyet'], 'is-muted'];
                            [$stateLabel, $stateClass]       = $eventBadges[$event['TrangThai']] ?? [(string) $event['TrangThai'], 'is-muted'];
                            ?>
                            <li class="order-card order-card--clickable" data-event-id="<?= (int) $event['ID'] ?>" role="button" tabindex="0"
                                title="Bấm để xem chi tiết và chỉnh sửa">
                                <div class="order-date" aria-hidden="true">
                                    <span class="order-date__day"><?= $e($eventTime->format('d')) ?></span>
                                    <span class="order-date__month">Th<?= $e($eventTime->format('m')) ?></span>
                                </div>

                                <div class="order-info">
                                    <h3 class="order-name"><?= $e($event['TenSuKien']) ?></h3>
                                    <p class="order-meta">
                                        <i class="fa-regular fa-clock"></i>
                                        <?= $e($eventTime->format('H:i - d/m/Y')) ?>
                                    </p>
                                    <p class="order-meta">
                                        <i class="fa-solid fa-location-dot"></i>
                                        <?= $e($event['DiaDiem']) ?>
                                    </p>
                                    <p class="order-meta">
                                        <i class="fa-solid fa-users"></i>
                                        Đã đăng ký: <?= $e((int) $event['DaDangKy']) ?> / <?= $e((int) $event['SoLuongToiDa']) ?>
                                    </p>
                                    <?php if ($event['TrangThaiDuyet'] === 'rejected' && !empty($event['LyDoKhongDuyet'])): ?>
                                        <p class="order-meta">
                                            <i class="fa-solid fa-circle-exclamation"></i>
                                            Lý do từ chối: <?= $e($event['LyDoKhongDuyet']) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>

                                <div class="order-badges">
                                    <span class="order-badge <?= $e($approvalClass) ?>"><?= $e($approvalLabel) ?></span>
                                    <span class="order-badge <?= $e($stateClass) ?>"><?= $e($stateLabel) ?></span>
                                    <span class="order-more">Chi tiết <i class="fa-solid fa-chevron-right"></i></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </main>
        </div>
    </div>

<!-- Hộp thoại chi tiết sự kiện (nội dung do admin.js nạp qua API events/detail) -->
<div class="modal ev-modal" id="detail-modal" hidden>
    <div class="modal-dialog modal-dialog--wide" role="dialog" aria-modal="true" aria-labelledby="detail-title">
        <div class="modal-header">
            <h3 id="detail-title">Chi tiết sự kiện</h3>
            <button type="button" class="modal-close" data-close aria-label="Đóng">&times;</button>
        </div>
        <div id="detail-body"></div>
        <div class="modal-footer" id="detail-actions"></div>
    </div>
</div>

<!-- Hộp thoại chỉnh sửa (ảnh, giấy phép và loại vé không sửa ở đây) -->
<div class="modal ev-modal" id="event-modal" hidden>
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="event-modal-title">
        <div class="modal-header">
            <h3 id="event-modal-title">Chỉnh sửa sự kiện</h3>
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
                        <option value="<?= $e($value) ?>"><?= $e($label) ?></option>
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
                <button type="submit" class="btn btn-primary" id="event-save">Lưu thay đổi</button>
            </div>
        </form>
    </div>
</div>

<div class="toast-stack" id="toast-stack" aria-live="polite"></div>

<?php
$page_scripts = ['assets/js/admin.js'];
require_once __DIR__ . '/../includes/footer.php';