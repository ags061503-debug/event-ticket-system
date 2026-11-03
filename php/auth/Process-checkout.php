<?php
/**
 * XỬ LÝ "THANH TOÁN THÀNH CÔNG"  (đặt trong php/auth/)
 * Tạo mỗi vé một dòng trong dangkysukien (đúng cách trang Đơn hàng của tôi đang đọc),
 * cộng SoLuongDaBan, rồi chuyển sang Đơn hàng của tôi.
 */
session_start();

$base_url = '/event-ticket-system/';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'php/pages/Login.php');
    exit();
}

function checkout_fail(string $msg, string $back): void
{
    http_response_code(400);
    echo '<!doctype html><meta charset="utf-8"><title>Lỗi thanh toán</title>'
       . '<body style="font-family:sans-serif;text-align:center;padding:60px">'
       . '<h2>Không thể hoàn tất thanh toán</h2><p>' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</p>'
       . '<a href="' . htmlspecialchars($back, ENT_QUOTES, 'UTF-8') . '">Quay lại</a></body>';
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $base_url . 'php/pages/Home.php');
    exit();
}

$sent = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['checkout_csrf']) || !is_string($sent) || !hash_equals($_SESSION['checkout_csrf'], $sent)) {
    checkout_fail('Phiên thanh toán không hợp lệ, vui lòng thử lại.', $base_url . 'php/pages/Home.php');
}

require_once __DIR__ . '/../config/Database.php'; // tạo biến $pdo
require_once __DIR__ . '/../includes/Event-helpers.php';

$eventId = (int) ($_POST['event_id'] ?? 0);
$qty     = is_array($_POST['qty'] ?? null) ? $_POST['qty'] : [];
$userId  = (int) $_SESSION['user_id'];
$back    = $base_url . 'php/pages/Select-ticket.php?id=' . $eventId;

try {
    $pdo->beginTransaction();

    // Kiểm tra lại toàn bộ và khóa dòng vé (FOR UPDATE) trong transaction
    $order = ed_build_order($pdo, $eventId, $qty, true);
    if (!$order['ok']) {
        $pdo->rollBack();
        checkout_fail($order['error'], $back);
    }

    $insert = $pdo->prepare(
        "INSERT INTO dangkysukien
            (ID_NguoiDung, ID_SuKien, ID_LoaiVe, MaVe, GiaVeTaiThoiDiem, TrangThai, TrangThaiThanhToan, NgayThanhToan)
         VALUES (:uid, :eid, :tid, :ma, :gia, 'confirmed', 'paid', NOW())"
    );
    $bump = $pdo->prepare('UPDATE loaive SET SoLuongDaBan = SoLuongDaBan + :n WHERE ID = :tid');

    foreach ($order['lines'] as $l) {
        $tid = (int) $l['ticket']['ID'];
        for ($i = 0; $i < $l['qty']; $i++) {
            $insert->execute([
                'uid' => $userId,
                'eid' => $eventId,
                'tid' => $tid,
                'ma'  => 'ETS' . strtoupper(bin2hex(random_bytes(6))),
                'gia' => $l['price'],      // giá lấy từ CSDL
            ]);
        }
        $bump->execute(['n' => $l['qty'], 'tid' => $tid]);
    }

    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Process checkout error: ' . $ex->getMessage());
    checkout_fail('Có lỗi hệ thống, vui lòng thử lại.', $back);
}

// Dùng xong thì đổi token để F5 không gửi lại đơn cũ
unset($_SESSION['checkout_csrf']);

header('Location: ' . $base_url . 'php/pages/Myorders.php');
exit();