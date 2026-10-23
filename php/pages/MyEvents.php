<?php
session_start();

$base_url = '/event-ticket-system/';

// Chưa đăng nhập thì quay lại trang đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'php/pages/Login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php'; // avatar_initial(), avatar_url()

$e = fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

// Thông tin hiển thị ở sidebar lấy từ session (giống header)
$fullname  = (string) ($_SESSION['user_name'] ?? '');
$initial   = avatar_initial($fullname);
$avatarUrl = avatar_url($base_url, $_SESSION['user_avatar'] ?? null);

// Nhãn + màu cho trạng thái duyệt và trạng thái sự kiện (theo ENUM trong bảng sukien)
$approvalBadges = [
    'pending'  => ['Chờ duyệt',    'is-pending'],
    'approved' => ['Đã duyệt',     'is-success'],
    'rejected' => ['Bị từ chối',   'is-cancelled'],
];
$eventBadges = [
    'open'      => ['Đang mở bán', 'is-success'],
    'closed'    => ['Đã đóng',     'is-muted'],
    'cancelled' => ['Đã hủy',      'is-cancelled'],
    'completed' => ['Đã kết thúc', 'is-muted'],
];

$events    = [];
$loadError = false;

try {
    // Sự kiện do chính người dùng tạo + số người đã đăng ký còn hiệu lực
    $stmt = $pdo->prepare(
        "SELECT s.ID, s.TenSuKien, s.DiaDiem, s.ThoiGian, s.SoLuongToiDa,
                s.TrangThaiDuyet, s.TrangThai,
                (SELECT COUNT(*)
                   FROM dangkysukien d
                  WHERE d.ID_SuKien = s.ID
                    AND d.TrangThai IN ('confirmed', 'checked_in')) AS DaDangKy
         FROM sukien s
         WHERE s.ID_NguoiTao = :uid
         ORDER BY s.ThoiGian DESC, s.ID DESC"
    );
    $stmt->execute(['uid' => (int) $_SESSION['user_id']]);
    $events = $stmt->fetchAll();
} catch (PDOException $ex) {
    error_log('My events page error: ' . $ex->getMessage());
    $loadError = true;
}

$page_title     = 'Sự kiện của tôi';
$page_styles    = ['assets/css/Account.css', 'assets/css/MyOrders.css'];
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

            <main class="main-content">
                <h2 class="page-title">Sự kiện của tôi</h2>

                <?php if ($loadError): ?>
                    <p class="orders-error" role="alert">
                        Không thể tải danh sách sự kiện. Vui lòng thử lại sau.
                    </p>
                <?php elseif (empty($events)): ?>
                    <div class="orders-empty">
                        <div class="orders-empty__art" aria-hidden="true">
                            <svg viewBox="0 0 260 260" xmlns="http://www.w3.org/2000/svg">
                                <defs>
                                    <clipPath id="events-empty-clip"><circle cx="130" cy="130" r="130"/></clipPath>
                                </defs>
                                <g clip-path="url(#events-empty-clip)">
                                    <rect width="260" height="260" fill="#c4834f"/>
                                    <circle cx="170" cy="82" r="44" fill="#cdab2d"/>
                                    <rect y="78" width="260" height="76" fill="#bd4619"/>
                                    <path d="M0 150 Q60 138 130 150 T260 146 V260 H0 Z" fill="#cdb094"/>
                                    <path d="M0 215 L110 175 L150 260 L0 260 Z" fill="#26272b" opacity=".55"/>
                                    <g transform="translate(92 112)">
                                        <rect width="76" height="68" rx="8" fill="#cdab2d" stroke="#26272b" stroke-width="3"/>
                                        <path d="M0 20 H76" stroke="#26272b" stroke-width="3"/>
                                        <path d="M20 -8 V8 M56 -8 V8" stroke="#26272b" stroke-width="4" stroke-linecap="round"/>
                                        <path d="M18 36 H58 M18 50 H44" stroke="#26272b" stroke-width="3" stroke-linecap="round"/>
                                    </g>
                                </g>
                            </svg>
                        </div>
                        <p class="orders-empty__text">Bạn chưa tạo sự kiện nào</p>
                        <!-- Chưa có trang tạo sự kiện: thay # bằng đường dẫn khi trang này hoàn thành -->
                        <a class="btn-buy" href="#">Tạo sự kiện</a>
                    </div>
                <?php else: ?>
                    <ul class="order-list order-list--flush">
                        <?php foreach ($events as $event): ?>
                            <?php
                            $eventTime = new DateTimeImmutable((string) $event['ThoiGian']);
                            [$approvalLabel, $approvalClass] = $approvalBadges[$event['TrangThaiDuyet']] ?? [(string) $event['TrangThaiDuyet'], 'is-muted'];
                            [$stateLabel, $stateClass]       = $eventBadges[$event['TrangThai']] ?? [(string) $event['TrangThai'], 'is-muted'];
                            ?>
                            <li class="order-card">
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

<?php
require_once __DIR__ . '/../includes/footer.php';