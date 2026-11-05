<?php
/**
 * TRANG CHỌN VÉ  (đặt cùng cấp với index.php)  -  bước 1 của việc đặt vé
 * URL: php/pages/Select-ticket.php?id=<ID sự kiện>
 *
 * Luồng: Trang chủ -> Chi tiết sự kiện -> CHỌN VÉ (trang này) -> Thanh toán -> Vé của tôi
 *
 * Trang này chỉ cho chọn số lượng từng loại vé, rồi gửi (POST) tới Checkout.php:
 *    event_id = ID sự kiện
 *    qty[<ID loại vé>] = số lượng      (chỉ gửi các loại vé có số lượng > 0)
 * KHÔNG gửi giá lên: trang thanh toán phải tự lấy giá và kiểm tra số vé còn từ CSDL.
 */
session_start();

$base_url = '/event-ticket-system/';

$id = (int) ($_GET['id'] ?? 0);

// Phải đăng nhập mới đặt vé
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'php/pages/Login.php');
    exit();
}

// Admin chỉ quản lý/duyệt sự kiện, không được mua vé
if (($_SESSION['user_role'] ?? '') === 'admin') {
    http_response_code(403);
    $page_title = 'Admin không thể mua vé';
    require_once __DIR__ . '/../includes/Header.php';
    ?>
    <div class="st-page">
        <main class="st-container st-empty">
            <h1>Admin không thể mua vé</h1>
            <p>Tài khoản admin chỉ dùng để quản lý và duyệt sự kiện. Vui lòng dùng tài khoản người dùng để mua vé.</p>
            <a class="st-btn st-btn--inline" href="<?= htmlspecialchars($base_url, ENT_QUOTES, 'UTF-8') ?>php/pages/Admin_events.php">Về trang quản trị</a>
        </main>
    </div>
    <?php
    require_once __DIR__ . '/../includes/Footer.php';
    return;
}

require_once __DIR__ . '/../config/Database.php'; // tạo biến $pdo
require_once __DIR__ . '/../includes/Event-helpers.php';

$e = fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

const ST_MAX_PER_ORDER = 10; // tối đa số vé cho một lần đặt

$event   = null;
$tickets = [];

try {
    $stmt = $pdo->prepare(
        "SELECT s.ID, s.TenSuKien, s.DiaDiem, s.ThoiGianBatDau, s.ThoiGianKetThuc,
                c.ThoiGianMoBan, c.ThoiGianDongBan
           FROM sukien s
           LEFT JOIN chitiet_sukien c ON c.ID_SuKien = s.ID
          WHERE s.ID = :id AND s.TrangThaiDuyet = 'approved'"
    );
    $stmt->execute(['id' => $id]);
    $event = $stmt->fetch() ?: null;

    if ($event) {
        $stmt = $pdo->prepare(
            "SELECT ID, TenLoaiVe, GiaVe, SoLuongPhatHanh, SoLuongDaBan
               FROM loaive
              WHERE ID_SuKien = :id
              ORDER BY GiaVe ASC, ID ASC"
        );
        $stmt->execute(['id' => $id]);
        $tickets = $stmt->fetchAll();
    }
} catch (PDOException $ex) {
    error_log('Select ticket error: ' . $ex->getMessage());
    $event = null;
}

// Đặt mã 404 TRƯỚC khi in header (sau khi có nội dung thì không đổi được nữa)
if (!$event) {
    http_response_code(404);
}

$page_title  = $event ? 'Chọn vé - ' . $event['TenSuKien'] : 'Không tìm thấy sự kiện';
$page_styles = ['assets/css/Selectticket.css'];
require_once __DIR__ . '/../includes/Header.php';

if (!$event) {
    ?>
    <div class="st-page">
        <main class="st-container st-empty">
            <h1>Không tìm thấy sự kiện</h1>
            <p>Sự kiện không tồn tại, chưa được duyệt hoặc đã bị hủy.</p>
            <a class="st-btn st-btn--inline" href="<?= $e($base_url) ?>php/pages/Home.php">Về trang chủ</a>
        </main>
    </div>
    <?php
    require_once __DIR__ . '/../includes/Footer.php';
    return;
}

$start = new DateTime($event['ThoiGianBatDau']);
$end   = new DateTime($event['ThoiGianKetThuc']);
$now   = new DateTime();

// Màu nhận diện cho từng loại vé (xoay vòng)
$palette = ['#7dd3fc', '#38bdf8', '#2f7f9e', '#8b5cf6', '#a855f7', '#6d3fb5', '#c026d3', '#6366f1'];

$rows = [];
$anyOnSale = false;
foreach ($tickets as $i => $t) {
    $st = ed_ticket_status($t, $event, $now);
    $anyOnSale = $anyOnSale || $st['onSale'];
    $rows[] = [
        't'     => $t,
        'st'    => $st,
        'max'   => $st['onSale'] ? min($st['left'], ST_MAX_PER_ORDER) : 0,
        'color' => $palette[$i % count($palette)],
    ];
}
?>
<div class="st-page">
    <main class="st-container">

        <a class="st-back" href="<?= $e($base_url) ?>php/pages/Event-detail.php?id=<?= (int) $event['ID'] ?>">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Trở về
        </a>

        <h1 class="st-heading">Chọn vé</h1>
        <p class="st-sub">Chọn số lượng vé bạn muốn mua (tối đa <?= ST_MAX_PER_ORDER ?> vé mỗi lần đặt)</p>

        <form class="st-card" id="st-form" method="post" action="<?= $e($base_url) ?>php/pages/Checkout.php"
              data-max-order="<?= ST_MAX_PER_ORDER ?>">
            <input type="hidden" name="event_id" value="<?= (int) $event['ID'] ?>">

            <!-- Thông tin sự kiện -->
            <div class="st-summary">
                <h2 class="st-title"><?= $e($event['TenSuKien']) ?></h2>
                <p class="st-line">
                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                    <span><?= $e(ed_range($start, $end)) ?></span>
                </p>
                <p class="st-line">
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    <span><?= $e($event['DiaDiem']) ?></span>
                </p>
            </div>

            <!-- Danh sách loại vé -->
            <div class="st-list-wrap">
                <h3 class="st-list-head">Giá vé</h3>

                <?php if (!$rows): ?>
                    <p class="st-muted">Chưa có loại vé nào được mở bán.</p>
                <?php else: ?>
                    <ul class="st-list">
                        <?php foreach ($rows as $r): $t = $r['t']; $st = $r['st']; ?>
                            <li class="st-row<?= $r['max'] === 0 ? ' is-disabled' : '' ?>"
                                data-price="<?= (float) $t['GiaVe'] ?>"
                                data-max="<?= (int) $r['max'] ?>">
                                <span class="st-swatch" style="background:<?= $e($r['color']) ?>"></span>

                                <div class="st-name">
                                    <strong><?= $e($t['TenLoaiVe']) ?></strong>
                                    <span class="st-tag <?= $e($st['cls']) ?>"><?= $e($st['label']) ?></span>
                                </div>

                                <span class="st-price">
                                    <?= (float) $t['GiaVe'] == 0 ? 'Miễn phí' : $e(ed_money($t['GiaVe'])) ?>
                                </span>

                                <div class="st-qty">
                                    <button type="button" class="st-step" data-dir="-1"
                                            aria-label="Giảm số lượng <?= $e($t['TenLoaiVe']) ?>" disabled>&minus;</button>
                                    <input type="text" class="st-num" value="0" readonly
                                           inputmode="numeric" aria-label="Số lượng <?= $e($t['TenLoaiVe']) ?>"
                                           data-name="qty[<?= (int) $t['ID'] ?>]">
                                    <button type="button" class="st-step" data-dir="1"
                                            aria-label="Tăng số lượng <?= $e($t['TenLoaiVe']) ?>"
                                            <?= $r['max'] === 0 ? 'disabled' : '' ?>>+</button>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Chân thẻ: tổng tiền + nút tiếp tục -->
            <div class="st-footer">
                <div class="st-total" id="st-total" hidden>
                    <span><span id="st-count">0</span> vé</span>
                    <strong id="st-sum">0 đ</strong>
                </div>
                <button type="submit" class="st-btn" id="st-submit" disabled>
                    <span id="st-submit-text">
                        <?= $anyOnSale ? 'Vui lòng chọn vé' : 'Hiện chưa có vé để mua' ?>
                    </span>
                    <i class="fa-solid fa-angles-right" aria-hidden="true"></i>
                </button>
            </div>
        </form>

    </main>
</div>
<?php
$page_scripts = ['assets/js/Selectticket.js'];
require_once __DIR__ . '/../includes/Footer.php';
