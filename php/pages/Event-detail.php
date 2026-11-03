<?php
/**
 * TRANG CHI TIẾT SỰ KIỆN  (đặt cùng cấp với index.php)
 * URL: php/pages/Event-detail.php?id=<ID sự kiện>
 *
 * Hiển thị: thẻ thông tin vé (tên, thời gian, địa điểm, giá từ, nút mua vé) + ảnh bìa,
 *           phần giới thiệu (chữ), danh sách loại vé.
 * Chỉ hiện sự kiện đã duyệt (approved) và đang hoạt động (active).
 */
session_start();

$base_url = '/event-ticket-system/';

require_once __DIR__ . '/../config/Database.php'; // tạo biến $pdo

$e = fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../includes/Event-helpers.php'; // ed_date, ed_range, ed_money, ed_ticket_status

// ---------- Lấy dữ liệu ----------
$id    = (int) ($_GET['id'] ?? 0);
$event = null;
$tickets = [];
$cover = '';

try {
    $stmt = $pdo->prepare(
        "SELECT s.ID, s.TenSuKien, s.DiaDiem, s.ThoiGianBatDau, s.ThoiGianKetThuc,
                s.ThoiGianMoBan, s.ThoiGianDongBan, c.MoTaChiTiet, c.ThongTinLienHe
           FROM sukien s
           LEFT JOIN chitiet_sukien c ON c.ID_SuKien = s.ID
          WHERE s.ID = :id AND s.TrangThaiDuyet = 'approved' AND s.TrangThai = 'active'"
    );
    $stmt->execute(['id' => $id]);
    $event = $stmt->fetch() ?: null;

    if ($event) {
        $stmt = $pdo->prepare(
            "SELECT ID, TenLoaiVe, MoTa, GiaVe, SoLuongPhatHanh, SoLuongDaBan, ThoiGianMoBan, ThoiGianDongBan
               FROM loaive
              WHERE ID_SuKien = :id AND TrangThai = 'active'
              ORDER BY GiaVe ASC, ID ASC"
        );
        $stmt->execute(['id' => $id]);
        $tickets = $stmt->fetchAll();

        $stmt = $pdo->prepare(
            "SELECT DuongDanAnh FROM hinhanh_sukien
              WHERE ID_SuKien = :id ORDER BY LaAnhBia DESC, ThuTu ASC, ID ASC LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $path = $stmt->fetchColumn();
        if ($path) {
            $cover = $base_url . 'uploads/' . ltrim((string) $path, '/');
        }
    }
} catch (PDOException $ex) {
    error_log('Event detail error: ' . $ex->getMessage());
    $event = null;
}

// Đặt mã 404 TRƯỚC khi in header (sau khi có nội dung thì không đổi được nữa)
if (!$event) {
    http_response_code(404);
}

$page_title  = $event ? $event['TenSuKien'] : 'Không tìm thấy sự kiện';
$page_styles = ['assets/css/Eventdetail.css'];
require_once __DIR__ . '/../includes/Header.php'; // cũng tạo biến $h (htmlspecialchars)

// ---------- Không có sự kiện ----------
if (!$event) {
    ?>
    <div class="ed-page">
        <main class="ed-container ed-empty">
            <h1>Không tìm thấy sự kiện</h1>
            <p>Sự kiện không tồn tại, chưa được duyệt hoặc đã bị hủy.</p>
            <a class="ed-btn ed-btn--inline" href="<?= $e($base_url) ?>php/pages/Home.php">Về trang chủ</a>
        </main>
    </div>
    <?php
    require_once __DIR__ . '/../includes/Footer.php';
    return;
}

// ---------- Tính toán hiển thị ----------
$start = new DateTime($event['ThoiGianBatDau']);
$end   = new DateTime($event['ThoiGianKetThuc']);
$now   = new DateTime();

// Trạng thái từng loại vé
$ticketRows = [];
foreach ($tickets as $t) {
    $st = ed_ticket_status($t, $event, $now);
    $ticketRows[] = ['t' => $t, 'label' => $st['label'], 'cls' => $st['cls']];
}

// "Giá từ": giá thấp nhất trong các vé ĐANG BÁN. Nếu chưa vé nào đang bán thì lấy giá thấp nhất của tất cả vé.
$onSale   = array_filter($ticketRows, fn($r) => $r['cls'] === 'is-on');
$pool     = $onSale ?: $ticketRows;
$minPrice = $pool ? min(array_map(fn($r) => (float) $r['t']['GiaVe'], $pool)) : null;
$isAdmin  = ($_SESSION['user_role'] ?? '') === 'admin'; // admin không được mua vé
$canBuy   = (bool) $onSale && !$isAdmin;

$intro = trim((string) ($event['MoTaChiTiet'] ?? ''));
?>
<div class="ed-page">
    <main class="ed-container">

        <!-- ===== Thẻ thông tin + ảnh bìa ===== -->
        <section class="ed-hero">
            <div class="ed-info">
                <h1 class="ed-title"><?= $e($event['TenSuKien']) ?></h1>

                <p class="ed-line ed-line--time">
                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                    <span><?= $e(ed_range($start, $end)) ?></span>
                </p>
                <p class="ed-line ed-line--place">
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    <span><?= $e($event['DiaDiem']) ?></span>
                </p>

                <div class="ed-buy">
                    <?php if ($minPrice !== null): ?>
                        <p class="ed-price">
                            Giá từ
                            <strong><?= $minPrice == 0 ? 'Miễn phí' : $e(ed_money($minPrice)) ?></strong>
                        </p>
                        <?php if ($canBuy): ?>
                            <a class="ed-btn" href="<?= $e($base_url) ?>php/pages/Select-ticket.php?id=<?= (int) $event['ID'] ?>">Mua vé ngay</a>
                        <?php elseif ($isAdmin): ?>
                            <span class="ed-btn is-disabled">Admin không thể mua vé</span>
                        <?php else: ?>
                            <span class="ed-btn is-disabled">Chưa mở bán</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="ed-price">Chưa có thông tin vé</p>
                        <span class="ed-btn is-disabled">Chưa mở bán</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="ed-cover">
                <?php if ($cover !== ''): ?>
                    <img src="<?= $e($cover) ?>" alt="<?= $e($event['TenSuKien']) ?>">
                <?php else: ?>
                    <div class="ed-cover__empty"><i class="fa-regular fa-image" aria-hidden="true"></i></div>
                <?php endif; ?>
            </div>
        </section>

        <!-- ===== Giới thiệu (chữ) ===== -->
        <section class="ed-card" id="gioi-thieu">
            <h2 class="ed-card__head">Giới thiệu</h2>
            <div class="ed-card__body">
                <div class="ed-intro" id="ed-intro">
                    <h3 class="ed-intro__title"><?= $e($event['TenSuKien']) ?></h3>
                    <?php if ($intro !== ''): ?>
                        <p><?= nl2br($e($intro)) ?></p>
                    <?php else: ?>
                        <p class="ed-muted">Chưa có mô tả cho sự kiện này.</p>
                    <?php endif; ?>
                    <?php if (!empty($event['ThongTinLienHe'])): ?>
                        <p class="ed-contact"><strong>Liên hệ:</strong> <?= $e($event['ThongTinLienHe']) ?></p>
                    <?php endif; ?>
                </div>
                <button type="button" class="ed-more" id="ed-more" hidden aria-expanded="false">
                    <span>Xem thêm</span> <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                </button>
            </div>
        </section>

        <!-- ===== Thông tin vé ===== -->
        <section class="ed-card" id="ve">
            <h2 class="ed-card__head">Thông tin vé</h2>
            <div class="ed-card__body">
                <?php if (!$ticketRows): ?>
                    <p class="ed-muted">Chưa có loại vé nào được mở bán.</p>
                <?php else: ?>
                    <ul class="ed-tickets">
                        <?php foreach ($ticketRows as $row): $t = $row['t']; ?>
                            <li class="ed-ticket">
                                <div class="ed-ticket__main">
                                    <h3><?= $e($t['TenLoaiVe']) ?></h3>
                                    <?php if (!empty($t['MoTa'])): ?>
                                        <p><?= nl2br($e($t['MoTa'])) ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="ed-ticket__side">
                                    <span class="ed-ticket__price">
                                        <?= (float) $t['GiaVe'] == 0 ? 'Miễn phí' : $e(ed_money($t['GiaVe'])) ?>
                                    </span>
                                    <span class="ed-tag <?= $e($row['cls']) ?>"><?= $e($row['label']) ?></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>

    </main>
</div>
<?php
$page_scripts = ['assets/js/Eventdetail.js'];
require_once __DIR__ . '/../includes/Footer.php';
