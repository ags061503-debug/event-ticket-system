<?php
/**
 * TRANG THANH TOÁN  (đặt cùng cấp với index.php)
 * Nhận POST từ Select-ticket.php: event_id + qty[<ID loại vé>]
 * Luồng: Chọn vé -> THANH TOÁN (trang này) -> php/auth/Process-checkout.php -> Đơn hàng của tôi
 */
session_start();

$base_url = '/event-ticket-system/';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'php/pages/Login.php');
    exit();
}
// Vào thẳng bằng đường dẫn (GET) hoặc F5 mất dữ liệu -> về trang chủ
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $base_url . 'php/pages/Home.php');
    exit();
}

require_once __DIR__ . '/../config/Database.php'; // tạo biến $pdo
require_once __DIR__ . '/../includes/Event-helpers.php';

$e = fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$eventId = (int) ($_POST['event_id'] ?? 0);
$qty     = is_array($_POST['qty'] ?? null) ? $_POST['qty'] : [];

$order = ['ok' => false, 'error' => 'Không thể tải đơn hàng.'];
try {
    $order = ed_build_order($pdo, $eventId, $qty);
} catch (PDOException $ex) {
    error_log('Checkout error: ' . $ex->getMessage());
}

if (empty($_SESSION['checkout_csrf'])) {
    $_SESSION['checkout_csrf'] = bin2hex(random_bytes(32));
}

if (!$order['ok']) {
    http_response_code(400);
}

$page_title  = 'Thanh toán';
$page_styles = ['assets/css/Checkout.css'];
require_once __DIR__ . '/../includes/Header.php';

if (!$order['ok']): ?>
    <div class="co-page">
        <main class="co-container co-empty">
            <h1>Không thể thanh toán</h1>
            <p><?= $e($order['error']) ?></p>
            <a class="co-btn co-btn--inline" href="<?= $e($base_url) ?>php/pages/Select-ticket.php?id=<?= $eventId ?>">Chọn lại vé</a>
        </main>
    </div>
    <?php
    require_once __DIR__ . '/../includes/Footer.php';
    return;
endif;

$event = $order['event'];
$bank  = $order['bank'];
$free  = $order['total'] <= 0;
$start = new DateTime($event['ThoiGianBatDau']);
$end   = new DateTime($event['ThoiGianKetThuc']);
$memo  = 'VE' . (int) $event['ID'] . 'U' . (int) $_SESSION['user_id'];
?>
<div class="co-page">
    <main class="co-container">

        <a class="co-back" href="<?= $e($base_url) ?>php/pages/Select-ticket.php?id=<?= (int) $event['ID'] ?>">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Chọn lại vé
        </a>
        <h1 class="co-heading">Thanh toán</h1>

        <div class="co-grid">

            <!-- Thông tin đơn hàng -->
            <section class="co-card">
                <h2 class="co-card__head">Thông tin đơn hàng</h2>
                <div class="co-card__body">
                    <h3 class="co-title"><?= $e($event['TenSuKien']) ?></h3>
                    <p class="co-line"><i class="fa-regular fa-calendar" aria-hidden="true"></i>
                        <span><?= $e(ed_range($start, $end)) ?></span></p>
                    <p class="co-line"><i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                        <span><?= $e($event['DiaDiem']) ?></span></p>

                    <table class="co-table">
                        <thead>
                            <tr><th>Loại vé</th><th>SL</th><th>Đơn giá</th><th>Thành tiền</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($order['lines'] as $l): ?>
                            <tr>
                                <td><?= $e($l['ticket']['TenLoaiVe']) ?></td>
                                <td><?= (int) $l['qty'] ?></td>
                                <td><?= $l['price'] == 0 ? 'Miễn phí' : $e(ed_money($l['price'])) ?></td>
                                <td><?= $l['sub'] == 0 ? 'Miễn phí' : $e(ed_money($l['sub'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div class="co-total">
                        <span>Tổng cộng (<?= (int) $order['count'] ?> vé)</span>
                        <strong><?= $free ? 'Miễn phí' : $e(ed_money($order['total'])) ?></strong>
                    </div>
                </div>
            </section>

            <!-- Thông tin chuyển khoản -->
            <section class="co-card">
                <h2 class="co-card__head"><?= $free ? 'Xác nhận đăng ký' : 'Thông tin chuyển khoản' ?></h2>
                <div class="co-card__body">
                    <?php if ($free): ?>
                        <p class="co-muted">Đơn hàng miễn phí, không cần chuyển khoản.</p>
                    <?php elseif ($bank): ?>
                        <p class="co-muted">Chuyển khoản đến tài khoản của nhà tổ chức:</p>
                        <dl class="co-bank">
                            <dt>Ngân hàng</dt><dd><?= $e($bank['TenNganHang']) ?></dd>
                            <dt>Số tài khoản</dt><dd class="co-copy"><?= $e($bank['SoTaiKhoan']) ?></dd>
                            <dt>Chủ tài khoản</dt><dd><?= $e($bank['TenChuTaiKhoan']) ?></dd>
                            <dt>Số tiền</dt><dd class="co-copy"><?= $e((string) (int) $order['total']) ?></dd>
                            <dt>Nội dung</dt><dd class="co-copy"><?= $e($memo) ?></dd>
                        </dl>
                    <?php else: ?>
                        <p class="co-muted">Nhà tổ chức chưa cập nhật tài khoản ngân hàng cho sự kiện này.</p>
                    <?php endif; ?>

                    <form id="co-pay-form" method="post" action="<?= $e($base_url) ?>php/auth/Process-checkout.php">                 
                        <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['checkout_csrf']) ?>">
                        <input type="hidden" name="event_id" value="<?= (int) $event['ID'] ?>">
                        <?php foreach ($order['lines'] as $l): ?>
                            <input type="hidden" name="qty[<?= (int) $l['ticket']['ID'] ?>]" value="<?= (int) $l['qty'] ?>">
                        <?php endforeach; ?>
                        <button type="submit" class="co-btn">
                            <i class="fa-solid fa-circle-check" aria-hidden="true"></i> Thanh toán
                        </button>
                    </form>
                </div>
            </section>
        </div>
            <div class="co-toast" id="co-toast" role="status">
        <i class="fa-solid fa-circle-check" aria-hidden="true"></i> Thanh toán thành công
    </div>
    </main>
</div>
<?php
$page_scripts = ['assets/js/Checkout.js'];
require_once __DIR__ . '/../includes/Footer.php';
