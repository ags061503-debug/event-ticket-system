<?php
/**
 * HÀM DÙNG CHUNG CHO TRANG CHI TIẾT SỰ KIỆN VÀ TRANG CHỌN VÉ
 * Nạp bằng: require_once __DIR__ . '/php/includes/event-helpers.php';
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
