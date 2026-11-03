<?php
session_start();

$base_url = '/event-ticket-system/';

// Chưa đăng nhập thì quay lại trang đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'php/pages/Login.php');
    exit();
}

// Admin không dùng trang này (chỉ quản lý/duyệt) -> chuyển về trang quản trị
if (($_SESSION['user_role'] ?? '') === 'admin') {
    header('Location: ' . $base_url . 'php/pages/Admin_events.php');
    exit();
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../includes/Event_common.php'; // csrf_field(), take_flash()...
require_once __DIR__ . '/../includes/Helpers.php'; // avatar_initial(), avatar_url()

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
                    AND d.TrangThai IN ('confirmed', 'checked_in')) AS DaDangKy,
                (SELECT COUNT(*) FROM dangkysukien d2 WHERE d2.ID_SuKien = s.ID) AS TongDangKy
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
$page_styles    = ['assets/css/Account.css', 'assets/css/Myorders.css', 'assets/css/Myevents.css'];
$flash          = take_flash(); // thông báo sau khi tạo / sửa / xóa sự kiện
$sidebar_active = 'events';
require_once __DIR__ . '/../includes/Header.php';
?>
    <div class="account-container">
        <div class="breadcrumb">
            <a href="<?= $e($base_url) ?>php/pages/Home.php">Trang chủ</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Sự kiện của tôi</span>
        </div>

        <div class="account-layout">
            <?php require __DIR__ . '/../includes/Account-sidebar.php'; ?>

            <main class="main-content">
                <h2 class="page-title">Sự kiện của tôi</h2>

                <?php if ($flash): ?>
                    <p class="orders-flash<?= $flash[0] === 'error' ? ' orders-flash--error' : '' ?>" role="status"><?= $e($flash[1]) ?></p>
                <?php endif; ?>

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
                            <li class="order-card order-card--clickable" data-event-detail="<?= $e($base_url) ?>php/pages/My_event_detail.php?id=<?= (int) $event['ID'] ?>">
                                <div class="order-date" aria-hidden="true">
                                    <span class="order-date__day"><?= $e($eventTime->format('d')) ?></span>
                                    <span class="order-date__month">Th<?= $e($eventTime->format('m')) ?></span>
                                </div>

                                <div class="order-info">
                                    <h3 class="order-name"><a class="order-name__link" href="#"><?= $e($event['TenSuKien']) ?></a></h3>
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

                                    <?php
                                    $noRegistrations = (int) $event['TongDangKy'] === 0;          // đã có người đăng ký thì không sửa / xóa được
                                    $canEdit         = $noRegistrations && $event['TrangThaiDuyet'] !== 'approved'; // đã duyệt thì không sửa được
                                    ?>
                                    <?php if ($noRegistrations): ?>
                                        <div class="order-actions">
                                            <?php if ($canEdit): ?>
                                                <a class="order-action order-action--primary"
                                                   href="<?= $e($base_url) ?>php/pages/Creat_events.php?id=<?= (int) $event['ID'] ?>">Sửa</a>
                                            <?php endif; ?>
                                            <form method="post" action="<?= $e($base_url) ?>php/auth/Process-event-actions.php"
                                                  onsubmit="return confirm('Xóa sự kiện này? Không thể hoàn tác.')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int) $event['ID'] ?>">
                                                <button type="submit" class="order-action">Xóa</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="order-badges">
                                    <span class="order-badge <?= $e($approvalClass) ?>"><?= $e($approvalLabel) ?></span>
                                    <span class="order-badge <?= $e($stateClass) ?>"><?= $e($stateLabel) ?></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </main>
        </div>
    </div>

<!-- Hộp thoại chi tiết sự kiện: nổi lên trên danh sách -->
<div class="modal-overlay" id="event-modal" hidden>
    <div class="modal-box" role="dialog" aria-modal="true" id="event-modal-box"></div>
</div>

<script>
(function () {
    var overlay = document.getElementById('event-modal');
    var box = document.getElementById('event-modal-box');

    function closeModal() {
        overlay.hidden = true;
        box.innerHTML = '';
        document.body.style.overflow = '';
    }

    function openModal(url) {
        box.innerHTML = '<p class="modal-loading">Đang tải...</p>';
        overlay.hidden = false;
        document.body.style.overflow = 'hidden';

        fetch(url + '&modal=1', { credentials: 'same-origin' })
            .then(function (res) {
                if (!res.ok || res.redirected) { throw new Error('http ' + res.status); }
                return res.text();
            })
            .then(function (html) { box.innerHTML = html; box.scrollTop = 0; })
            .catch(function () {
                box.innerHTML = '<div class="modal-head"><h3>Không tải được chi tiết</h3>' +
                    '<button type="button" class="modal-x" data-modal-close aria-label="Đóng">&times;</button></div>' +
                    '<p class="modal-loading">Vui lòng thử lại.</p>';
            });
    }

    document.addEventListener('click', function (e) {
        if (e.target === overlay || e.target.closest('[data-modal-close]')) {
            closeModal();
            return;
        }
        // Bấm vào thẻ sự kiện (trừ nút Sửa / Xóa) thì mở chi tiết
        var card = e.target.closest('[data-event-detail]');
        if (card && !e.target.closest('.order-actions')) {
            e.preventDefault();
            openModal(card.getAttribute('data-event-detail'));
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !overlay.hidden) { closeModal(); }
    });
})();
</script>

<?php
require_once __DIR__ . '/../includes/Footer.php';