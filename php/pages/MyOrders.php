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

/**
 * CÁC TAB LỌC THEO TRẠNG THÁI
 * 'db' là danh sách giá trị cột dangkysukien.TrangThai tương ứng:
 *   - null : không lọc (Tất cả)
 *   - []   : chưa có trạng thái nào trong database -> luôn rỗng
 *
 * Bảng dangkysukien hiện chỉ có: confirmed, cancelled, checked_in.
 * "Đang xử lý" chưa có trạng thái tương ứng nên tạm thời luôn rỗng.
 * Sau này nếu thêm 'pending' vào ENUM, chỉ cần đổi [] thành ['pending'].
 */
$statusTabs = [
    'all'        => ['label' => 'Tất cả',     'db' => null],
    'success'    => ['label' => 'Thành công', 'db' => ['confirmed', 'checked_in']],
    'processing' => ['label' => 'Đang xử lý', 'db' => []],
    'cancelled'  => ['label' => 'Đã hủy',     'db' => ['cancelled']],
];

$timeTabs = [
    'upcoming' => 'Sắp diễn ra',
    'past'     => 'Đã kết thúc',
];

// Nhãn + màu của từng trạng thái đơn
$statusBadges = [
    'confirmed'  => ['Thành công',  'is-success'],
    'checked_in' => ['Đã check-in', 'is-checked'],
    'cancelled'  => ['Đã hủy',      'is-cancelled'],
];

// Chỉ chấp nhận giá trị nằm trong danh sách cho phép
$status = (string) ($_GET['status'] ?? 'all');
if (!isset($statusTabs[$status])) {
    $status = 'all';
}
$time = (string) ($_GET['time'] ?? 'upcoming');
if (!isset($timeTabs[$time])) {
    $time = 'upcoming';
}

$tabUrl = fn(string $s, string $t): string => '?status=' . $s . '&time=' . $t;

// Dùng giờ Việt Nam để so sánh với thời gian sự kiện
$now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d H:i:s');

$orders    = [];
$loadError = false;

try {
    $where  = ['d.ID_NguoiDung = :uid'];
    $params = ['uid' => (int) $_SESSION['user_id'], 'now' => $now];

    // Lọc theo trạng thái (giá trị lấy từ mảng cố định phía trên, không lấy từ người dùng)
    $dbStatuses = $statusTabs[$status]['db'];
    if ($dbStatuses !== null) {
        if ($dbStatuses === []) {
            $where[] = '1 = 0';
        } else {
            $placeholders = [];
            foreach ($dbStatuses as $i => $value) {
                $key            = 'st' . $i;
                $placeholders[] = ':' . $key;
                $params[$key]   = $value;
            }
            $where[] = 'd.TrangThai IN (' . implode(', ', $placeholders) . ')';
        }
    }

    // Lọc theo thời gian diễn ra sự kiện
    $where[] = $time === 'upcoming' ? 's.ThoiGianBatDau >= :now' : 's.ThoiGianBatDau < :now';

    $orderBy = $time === 'upcoming' ? 's.ThoiGianBatDau ASC' : 's.ThoiGianBatDau DESC';

    $stmt = $pdo->prepare(
        'SELECT d.ID, d.MaVe, d.TrangThai, d.NgayDangKy, d.NgayCheckIn,
                s.ID AS SuKienID, s.TenSuKien, s.DiaDiem, s.ThoiGianBatDau
         FROM dangkysukien d
         INNER JOIN sukien s ON s.ID = d.ID_SuKien
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY ' . $orderBy . ', d.ID DESC'
    );
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
} catch (PDOException $ex) {
    error_log('My orders page error: ' . $ex->getMessage());
    $loadError = true;
}

$page_title     = 'Đơn hàng của tôi';
$page_styles    = ['assets/css/Account.css', 'assets/css/MyOrders.css'];
$sidebar_active = 'orders';
require_once __DIR__ . '/../includes/header.php';
?>
    <div class="account-container">
        <div class="breadcrumb">
            <a href="<?= $e($base_url) ?>index.php">Trang chủ</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Đơn hàng của tôi</span>
        </div>

        <div class="account-layout">
            <?php require __DIR__ . '/../includes/account-sidebar.php'; ?>

            <main class="main-content">
                <h2 class="page-title">Đơn hàng của tôi</h2>

                <!-- Tab trạng thái: Tất cả / Thành công / Đang xử lý / Đã hủy -->
                <nav class="order-filters" aria-label="Lọc theo trạng thái">
                    <?php foreach ($statusTabs as $key => $tab): ?>
                        <a
                            href="<?= $e($tabUrl($key, $time)) ?>"
                            class="order-filter<?= $status === $key ? ' is-active' : '' ?>"
                            <?= $status === $key ? 'aria-current="true"' : '' ?>
                        ><?= $e($tab['label']) ?></a>
                    <?php endforeach; ?>
                </nav>

                <!-- Tab thời gian: Sắp diễn ra / Đã kết thúc -->
                <nav class="order-subtabs" aria-label="Lọc theo thời gian">
                    <?php foreach ($timeTabs as $key => $label): ?>
                        <a
                            href="<?= $e($tabUrl($status, $key)) ?>"
                            class="order-subtab<?= $time === $key ? ' is-active' : '' ?>"
                            <?= $time === $key ? 'aria-current="true"' : '' ?>
                        ><?= $e($label) ?></a>
                    <?php endforeach; ?>
                </nav>

                <?php if ($loadError): ?>
                    <p class="orders-error" role="alert">
                        Không thể tải danh sách đơn hàng. Vui lòng thử lại sau.
                    </p>
                <?php elseif (empty($orders)): ?>
                    <div class="orders-empty">
                        
                        <p class="orders-empty__text">
                            <?= $status === 'all' ? 'Bạn chưa có vé nào' : 'Chưa có vé nào trong mục này' ?>
                        </p>
                        <a class="btn-buy" href="<?= $e($base_url) ?>index.php">Mua vé ngay</a>
                    </div>
                <?php else: ?>
                    <ul class="order-list">
                        <?php foreach ($orders as $order): ?>
                            <?php
                            $eventTime = new DateTimeImmutable((string) $order['ThoiGianBatDau']);
                            [$badgeLabel, $badgeClass] = $statusBadges[$order['TrangThai']] ?? [(string) $order['TrangThai'], 'is-muted'];
                            ?>
                            <li class="order-card">
                                <div class="order-date" aria-hidden="true">
                                    <span class="order-date__day"><?= $e($eventTime->format('d')) ?></span>
                                    <span class="order-date__month">Th<?= $e($eventTime->format('m')) ?></span>
                                </div>

                                <div class="order-info">
                                    <h3 class="order-name"><?= $e($order['TenSuKien']) ?></h3>
                                    <p class="order-meta">
                                        <i class="fa-regular fa-clock"></i>
                                        <?= $e($eventTime->format('H:i - d/m/Y')) ?>
                                    </p>
                                    <p class="order-meta">
                                        <i class="fa-solid fa-location-dot"></i>
                                        <?= $e($order['DiaDiem']) ?>
                                    </p>
                                    <p class="order-meta">
                                        <i class="fa-solid fa-ticket"></i>
                                        Mã vé: <span class="order-code"><?= $e($order['MaVe']) ?></span>
                                    </p>
                                </div>

                                <span class="order-badge <?= $e($badgeClass) ?>"><?= $e($badgeLabel) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </main>
        </div>
    </div>

<?php
require_once __DIR__ . '/../includes/footer.php';