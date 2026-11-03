<?php
/**
 * HÀM DÙNG CHUNG cho phần "Tạo sự kiện" và các trang admin.
 * Trang nào cần thì nạp bằng: require_once __DIR__ . '/../includes/Event_common.php';
 *
 * Gồm: phiên đăng nhập + phân quyền, chống CSRF, thông báo (flash), phân trang, lưu ảnh.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Ho_Chi_Minh');

const BASE_URL = '/event-ticket-system/';

// Loại sự kiện: khóa lưu trong cột sukien.DanhMuc => tên hiển thị
const EVENT_CATEGORIES = [
    'music'    => 'Âm nhạc',
    'event'    => 'Sự kiện',
    'sport'    => 'Thể thao',
    'workshop' => 'Workshop',
    'other'    => 'Khác',
];

// ---------------------------------------------------------------
// 1. Tiện ích nhỏ
// ---------------------------------------------------------------

// Escape HTML để chống XSS: mọi dữ liệu in ra trang đều phải đi qua hàm này
function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Chuyển trang (đường dẫn tính từ gốc dự án) rồi dừng chương trình
function redirect_to(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

// "2026-11-25 19:30:00" -> "25/11/2026 19:30"
function format_datetime(?string $value): string
{
    return $value ? date('d/m/Y H:i', strtotime($value)) : '';
}

// Nhận ngày giờ gõ tự nhiên, ví dụ "26/12/2026 15:45" (cũng chấp nhận 26-12-2026 15h45, 26.12.26 15:45...).
// Năm 2 chữ số hiểu là 20yy. Sai định dạng hoặc ngày giờ không có thật (31/02, 25:00...) thì trả về null.
function parse_datetime(string $value): ?DateTime
{
    // Bảng lịch của trình duyệt (<input type="datetime-local">) gửi dạng "2026-12-26T15:45"
    if (preg_match('#^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})(?::\d{2})?$#', trim($value), $iso)) {
        if (!checkdate((int) $iso[2], (int) $iso[3], (int) $iso[1]) || (int) $iso[4] > 23 || (int) $iso[5] > 59) {
            return null;
        }
        return (new DateTime())->setDate((int) $iso[1], (int) $iso[2], (int) $iso[3])->setTime((int) $iso[4], (int) $iso[5]);
    }

    $pattern = '#^(\d{1,2})\s*[/.-]\s*(\d{1,2})\s*[/.-]\s*(\d{4}|\d{2}),?\s+(\d{1,2})\s*[:hH.]\s*(\d{1,2})\s*[pP]?$#';
    if (!preg_match($pattern, trim($value), $m)) {
        return null;
    }

    $day    = (int) $m[1];
    $month  = (int) $m[2];
    $year   = (int) $m[3] + (strlen($m[3]) === 2 ? 2000 : 0);
    $hour   = (int) $m[4];
    $minute = (int) $m[5];

    if (!checkdate($month, $day, $year) || $hour > 23 || $minute > 59) {
        return null;
    }

    return (new DateTime())->setDate($year, $month, $day)->setTime($hour, $minute);
}

// Giá trị đặt vào ô bảng lịch: "2026-12-26T15:45" (rỗng nếu không đọc được)
function datetime_input_value(?string $value): string
{
    $dt = parse_datetime((string) $value);
    return $dt ? $dt->format('Y-m-d\TH:i') : '';
}

// ---------------------------------------------------------------
// 2. Đăng nhập và phân quyền (dựa vào $_SESSION do Process-login.php tạo)
// ---------------------------------------------------------------

function is_admin(): bool
{
    return ($_SESSION['user_role'] ?? '') === 'admin';
}

// Chưa đăng nhập -> về trang đăng nhập
function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        redirect_to('php/pages/Login.php');
    }
}

// Không phải admin -> về trang chủ
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        redirect_to('php/pages/Home.php');
    }
}

// ---------------------------------------------------------------
// 3. Chống CSRF: mỗi form POST phải kèm token bí mật lưu trong session
// ---------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Ô ẩn đặt vào mỗi <form method="post">
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

// Gọi đầu mỗi trang xử lý POST: token không khớp thì dừng
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('Phiên làm việc không hợp lệ. Vui lòng quay lại và tải lại trang.');
    }
}

// ---------------------------------------------------------------
// 4. Thông báo một lần (flash): lưu vào session, hiện ở trang kế tiếp rồi xóa
// ---------------------------------------------------------------

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = [$type, $message]; // $type: 'success' hoặc 'error'
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// ---------------------------------------------------------------
// 5. Hiển thị trạng thái (dùng cho trang admin)
// ---------------------------------------------------------------

function approval_badge(string $status): string
{
    $labels = [
        'pending'  => ['Chờ duyệt', 'warning'],
        'approved' => ['Đã duyệt', 'success'],
        'rejected' => ['Từ chối', 'danger'],
    ];
    [$text, $color] = $labels[$status] ?? [$status, 'muted'];
    return '<span class="badge badge-' . $color . '">' . h($text) . '</span>';
}

function ticket_status_badge(string $status): string
{
    $labels = [
        'confirmed'  => ['Đã xác nhận', 'success'],
        'checked_in' => ['Đã check-in', 'info'],
        'cancelled'  => ['Đã hủy', 'danger'],
    ];
    [$text, $color] = $labels[$status] ?? [$status, 'muted'];
    return '<span class="badge badge-' . $color . '">' . h($text) . '</span>';
}

// Thanh phân trang dạng liên kết. $query: các ô lọc cần giữ lại trên đường link
function pagination_html(int $page, int $totalPages, array $query = []): string
{
    if ($totalPages <= 1) {
        return '';
    }
    $query = array_filter($query, fn($v) => $v !== '');

    $button = function (int $target, string $label, bool $active = false, bool $disabled = false) use ($query): string {
        if ($disabled) {
            return '<span class="page-btn is-disabled">' . $label . '</span>';
        }
        $url = '?' . http_build_query($query + ['page' => $target]);
        return '<a class="page-btn' . ($active ? ' active' : '') . '" href="' . h($url) . '">' . $label . '</a>';
    };

    $html = $button($page - 1, '&laquo;', false, $page === 1);
    for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++) {
        $html .= $button($p, (string) $p, $p === $page);
    }
    return $html . $button($page + 1, '&raquo;', false, $page === $totalPages);
}

// ---------------------------------------------------------------
// 6. Ảnh sự kiện: lưu vào uploads/img_events/, trong database chỉ lưu "img_events/tên-file"
// ---------------------------------------------------------------

const UPLOAD_DIR = __DIR__ . '/../../uploads';

// Địa chỉ ảnh để đặt vào <img src="...">
function event_image_url(?string $path): string
{
    return $path ? BASE_URL . 'uploads/' . ltrim($path, '/') : '';
}

// Kiểm tra và lưu 1 ảnh tải lên. Trả về [đường dẫn lưu trong database, thông báo lỗi]
function save_event_image(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return [null, 'Không tải được ảnh, vui lòng thử lại.'];
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        return [null, 'Ảnh không được lớn hơn 5MB.'];
    }

    // Đọc nội dung thật của file để biết loại ảnh (không tin đuôi file do người dùng gửi)
    $mime    = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) {
        return [null, 'Ảnh phải có định dạng JPG, PNG hoặc WEBP.'];
    }

    $dir = UPLOAD_DIR . '/img_events';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime]; // tên ngẫu nhiên, không trùng
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'Không lưu được ảnh trên máy chủ.'];
    }
    return ['img_events/' . $name, null];
}

// Xóa file trong thư mục uploads (chỉ xóa file nằm trong uploads, không cho thoát ra ngoài)
function delete_upload(?string $relativePath): void
{
    if (!$relativePath) {
        return;
    }
    $root = realpath(UPLOAD_DIR);
    $full = realpath(UPLOAD_DIR . '/' . ltrim($relativePath, '/'));
    if ($root && $full && strpos($full, $root) === 0 && is_file($full)) {
        unlink($full);
    }
}

// ---------------------------------------------------------------
// 7. Dữ liệu sự kiện dùng cho việc sửa
// ---------------------------------------------------------------

// Lấy sự kiện để sửa. Chỉ được sửa sự kiện của chính mình, chưa được duyệt và chưa có ai đăng ký.
// Trả về [dòng dữ liệu, null] nếu được sửa, hoặc [null, thông báo lỗi] nếu không.
function load_editable_event(PDO $pdo, int $eventId, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT s.*, c.MoTaChiTiet, c.ThongTinLienHe
         FROM sukien s
         LEFT JOIN chitiet_sukien c ON c.ID_SuKien = s.ID
         WHERE s.ID = :id AND s.ID_NguoiTao = :uid'
    );
    $stmt->execute(['id' => $eventId, 'uid' => $userId]);
    $event = $stmt->fetch();
    if (!$event) {
        return [null, 'Không tìm thấy sự kiện.'];
    }

    // Sự kiện đã được admin duyệt thì khóa, không cho sửa nữa
    if ($event['TrangThaiDuyet'] === 'approved') {
        return [null, 'Sự kiện đã được duyệt nên không thể sửa.'];
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM dangkysukien WHERE ID_SuKien = :id');
    $stmt->execute(['id' => $eventId]);
    if ((int) $stmt->fetchColumn() > 0) {
        return [null, 'Sự kiện đã có người đăng ký nên không thể sửa.'];
    }
    return [$event, null];
}

// Đường dẫn ảnh bìa của sự kiện (null nếu chưa có ảnh)
function event_cover_path(PDO $pdo, int $eventId): ?string
{
    $stmt = $pdo->prepare('SELECT DuongDanAnh FROM hinhanh_sukien WHERE ID_SuKien = :id ORDER BY LaAnhBia DESC, ThuTu LIMIT 1');
    $stmt->execute(['id' => $eventId]);
    return $stmt->fetchColumn() ?: null;
}
