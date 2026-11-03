<?php
/**
 * HÀM DÙNG CHUNG CHO TRANG CHI TIẾT SỰ KIỆN VÀ TRANG CHỌN VÉ
 * Nạp bằng: require_once __DIR__ . '/php/includes/Event-helpers.php';
 */

if (!function_exists('ed_date')) {
    // "2026-11-15 19:00:00" -> "15 Tháng 11, 2026"
    function ed_date(DateTime $d): string
    {
        return $d->format('j') . ' Tháng ' . $d->format('n') . ', ' . $d->format('Y');
    }
}

if (!function_exists('ed_range')) {
    // Cùng ngày -> "19:00 - 23:00, 15 Tháng 11, 2026"
    function ed_range(DateTime $start, DateTime $end): string
    {
        if ($start->format('Y-m-d') === $end->format('Y-m-d')) {
            return $start->format('H:i') . ' - ' . $end->format('H:i') . ', ' . ed_date($start);
        }
        return $start->format('H:i') . ', ' . ed_date($start) . ' - ' . $end->format('H:i') . ', ' . ed_date($end);
    }
}

if (!function_exists('ed_money')) {
    function ed_money($n): string
    {
        return number_format((float) $n, 0, ',', '.') . ' đ';
    }
}

if (!function_exists('ed_ticket_status')) {
    /**
     * Trạng thái một loại vé (ưu tiên thời gian của loại vé, không có thì dùng của sự kiện).
     * Trả về: ['label' => chữ hiển thị, 'cls' => is-on|is-soon|is-off, 'left' => số vé còn, 'onSale' => đang bán?]
     */
    function ed_ticket_status(array $ticket, array $event, DateTime $now): array
    {
        $open  = $ticket['ThoiGianMoBan']  ?? $event['ThoiGianMoBan'];
        $close = $ticket['ThoiGianDongBan'] ?? $event['ThoiGianDongBan'];
        $left  = max(0, (int) $ticket['SoLuongPhatHanh'] - (int) $ticket['SoLuongDaBan']);

        if ($left === 0) {
            return ['label' => 'Hết vé', 'cls' => 'is-off', 'left' => 0, 'onSale' => false];
        }
        if ($open && new DateTime($open) > $now) {
            return ['label' => 'Mở bán lúc ' . (new DateTime($open))->format('H:i d/m/Y'),
                    'cls' => 'is-soon', 'left' => $left, 'onSale' => false];
        }
        if ($close && new DateTime($close) < $now) {
            return ['label' => 'Đã đóng bán', 'cls' => 'is-off', 'left' => $left, 'onSale' => false];
        }
        return ['label' => 'Còn ' . $left . ' vé', 'cls' => 'is-on', 'left' => $left, 'onSale' => true];
    }
}

/**
 * Dựng đơn hàng từ số lượng khách chọn. Giá và số vé còn lấy từ CSDL, không tin dữ liệu trình duyệt gửi lên.
 */
if (!function_exists('ed_build_order')) {
    function ed_build_order(PDO $pdo, int $eventId, array $qty, bool $lock = false, int $maxPerOrder = 10): array
    {
        $fail = fn(string $msg): array => ['ok' => false, 'error' => $msg];

        $clean = [];
        foreach ($qty as $ticketId => $n) {
            $ticketId = (int) $ticketId;
            $n        = (int) $n;
            if ($ticketId > 0 && $n > 0) {
                $clean[$ticketId] = $n;
            }
        }
        if (!$clean) {
            return $fail('Bạn chưa chọn vé nào.');
        }
        if (array_sum($clean) > $maxPerOrder) {
            return $fail('Mỗi lần đặt tối đa ' . $maxPerOrder . ' vé.');
        }

        $stmt = $pdo->prepare(
            "SELECT ID, TenSuKien, DiaDiem, ThoiGianBatDau, ThoiGianKetThuc, ThoiGianMoBan, ThoiGianDongBan, ID_TaiKhoanNganHang
               FROM sukien
              WHERE ID = :id AND TrangThaiDuyet = 'approved' AND TrangThai = 'active'"
        );
        $stmt->execute(['id' => $eventId]);
        $event = $stmt->fetch();
        if (!$event) {
            return $fail('Sự kiện không tồn tại hoặc đã bị hủy.');
        }

        $now = new DateTime();
        if (new DateTime($event['ThoiGianKetThuc']) < $now) {
            return $fail('Sự kiện đã kết thúc.');
        }

        // Khóa dòng vé khi đang thanh toán thật để hai người không mua trùng vé cuối
        $sql = "SELECT ID, TenLoaiVe, GiaVe, SoLuongPhatHanh, SoLuongDaBan, ThoiGianMoBan, ThoiGianDongBan
                  FROM loaive
                 WHERE ID = :tid AND ID_SuKien = :eid AND TrangThai = 'active'" . ($lock ? ' FOR UPDATE' : '');
        $stmt = $pdo->prepare($sql);

        $lines = [];
        $total = 0.0;
        foreach ($clean as $ticketId => $n) {
            $stmt->execute(['tid' => $ticketId, 'eid' => $eventId]);
            $ticket = $stmt->fetch();
            if (!$ticket) {
                return $fail('Có loại vé không hợp lệ.');
            }
            $st = ed_ticket_status($ticket, $event, $now);
            if (!$st['onSale']) {
                return $fail('Vé "' . $ticket['TenLoaiVe'] . '" hiện không mở bán.');
            }
            if ($n > $st['left']) {
                return $fail('Vé "' . $ticket['TenLoaiVe'] . '" chỉ còn ' . $st['left'] . ' vé.');
            }
            $price = (float) $ticket['GiaVe'];
            $lines[] = ['ticket' => $ticket, 'qty' => $n, 'price' => $price, 'sub' => $price * $n];
            $total += $price * $n;
        }

        $bank = null;
        if (!empty($event['ID_TaiKhoanNganHang'])) {
            $b = $pdo->prepare('SELECT TenNganHang, SoTaiKhoan, TenChuTaiKhoan FROM taikhoan_nganhang WHERE ID = :id');
            $b->execute(['id' => (int) $event['ID_TaiKhoanNganHang']]);
            $bank = $b->fetch() ?: null;
        }

        return [
            'ok' => true, 'event' => $event, 'lines' => $lines,
            'total' => $total, 'count' => array_sum($clean), 'bank' => $bank,
        ];
    }
}