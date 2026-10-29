<?php
/**
 * LÕI CỦA KHU VỰC ADMIN (gộp thành 1 file, không cần autoload).
 * Gồm: tiện ích (Request, Response, Csrf, Database, Avatar, AdminGuard, ApiRouter, EventUploads),
 *       Model (EventModel, StatisticsModel, UserModel) và Controller (Dashboard, Event, Statistics, User).
 * Thứ tự khai báo: lớp cha luôn nằm trước lớp con.
 */

date_default_timezone_set('Asia/Ho_Chi_Minh');

// ============================================================
// NGOẠI LỆ API
// ============================================================
/**
 * Lỗi "có chủ đích" trả về cho client (sai dữ liệu, không đủ quyền, không tìm thấy...).
 * Router sẽ bắt lỗi này và đổi thành JSON có mã HTTP tương ứng.
 */
class ApiException extends RuntimeException
{
    private int $status;
    private array $errors;

    public function __construct(string $message, int $status = 400, array $errors = [])
    {
        parent::__construct($message);
        $this->status = $status;
        $this->errors = $errors; // lỗi theo từng ô: ['fullname' => '...']
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}

// ============================================================
// ĐỌC DỮ LIỆU REQUEST
// ============================================================
/** Đọc dữ liệu gửi lên một cách an toàn (luôn trả về chuỗi/số, chặn trường hợp bị gửi dạng mảng). */
final class Request
{
    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function get(string $key, string $default = ''): string
    {
        $v = $_GET[$key] ?? $default;
        return is_string($v) ? trim($v) : $default;
    }

    public static function post(string $key, string $default = ''): string
    {
        $v = $_POST[$key] ?? $default;
        return is_string($v) ? trim($v) : $default;
    }

    public static function getInt(string $key, int $default, int $min, int $max): int
    {
        $v = filter_var(self::get($key), FILTER_VALIDATE_INT);
        return $v === false ? $default : max($min, min($max, $v));
    }

    public static function postInt(string $key, int $default = 0): int
    {
        $v = filter_var(self::post($key), FILTER_VALIDATE_INT);
        return $v === false ? $default : $v;
    }
}

// ============================================================
// TRẢ JSON
// ============================================================
/** Trả JSON thống nhất: { success, message, ...extra } rồi kết thúc request. */
final class Response
{
    public static function json(int $status, bool $success, string $message, array $extra = []): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(
            array_merge(['success' => $success, 'message' => $message], $extra),
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }

    public static function success(string $message = 'OK', array $extra = []): void
    {
        self::json(200, true, $message, $extra);
    }

    public static function error(string $message, int $status = 400, array $extra = []): void
    {
        self::json($status, false, $message, $extra);
    }
}

// ============================================================
// CHỐNG CSRF
// ============================================================
/** Token chống CSRF. Dùng chung khóa $_SESSION['csrf_token'] với trang Account của nhóm. */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // Token được gửi trong header X-CSRF-Token (do ApiClient.js tự thêm) hoặc ô csrf_token
    public static function validate(): bool
    {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? Request::post('csrf_token');

        return !empty($_SESSION['csrf_token'])
            && is_string($sent)
            && hash_equals($_SESSION['csrf_token'], $sent);
    }
}

// ============================================================
// KẾT NỐI DATABASE
// ============================================================
/**
 * Giữ MỘT kết nối PDO duy nhất cho cả request.
 * Dùng lại file config của nhóm (php/config/database.php) nên không phải sửa thông tin kết nối ở 2 nơi.
 */
final class Database
{
    private static ?PDO $connection = null;

    private function __construct()
    {
    }

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            require __DIR__ . '/../config/database.php'; // tạo biến $pdo
            // Đồng bộ múi giờ với PHP (Asia/Ho_Chi_Minh) để NOW() trong SQL khớp với giờ ghi vào database
            $pdo->exec("SET time_zone = '+07:00'");
            self::$connection = $pdo;
        }

        return self::$connection;
    }
}

// ============================================================
// ẢNH ĐẠI DIỆN
// ============================================================
/**
 * Ảnh đại diện cho khu vực admin. Tự chứa, không phụ thuộc php/includes/helpers.php
 * (file đó do thành viên khác quản lý và có thể thay đổi).
 */
final class Avatar
{
    // Chữ cái đầu tiên trong tên, dùng khi người dùng chưa có ảnh
    public static function initial(string $name): string
    {
        if (preg_match('/\p{L}/u', $name, $m)) {
            return function_exists('mb_strtoupper') ? mb_strtoupper($m[0], 'UTF-8') : strtoupper($m[0]);
        }
        return 'U';
    }

    // Đường dẫn ảnh; chuỗi rỗng nếu chưa có ảnh
    public static function url(?string $filename): string
    {
        return ($filename !== null && $filename !== '')
            ? AdminGuard::BASE_URL . 'uploads/avatars/' . rawurlencode($filename)
            : '';
    }
}

// ============================================================
// KIỂM TRA QUYỀN ADMIN
// ============================================================
/**
 * Kiểm tra quyền admin. Vai trò được đọc lại từ database ở mỗi request
 * (không tin hoàn toàn vào session) nên khi bị hạ quyền / xóa tài khoản sẽ mất quyền ngay.
 */
final class AdminGuard
{
    public const BASE_URL = '/event-ticket-system/';

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // Dùng cho TRANG: chưa đăng nhập -> về Login, không phải admin -> báo 403
    public static function requirePage(): array
    {
        self::startSession();
        $user = self::fetchUser();

        if ($user === null) {
            header('Location: ' . self::BASE_URL . 'php/pages/Login.php');
            exit;
        }

        if ($user['VaiTro'] !== 'admin') {
            http_response_code(403);
            header('Content-Type: text/html; charset=utf-8');
            echo '<!doctype html><meta charset="utf-8"><title>403</title>'
                . '<p>Bạn không có quyền truy cập khu vực quản trị.</p>'
                . '<p><a href="' . self::BASE_URL . 'index.php">Về trang chủ</a></p>';
            exit;
        }

        return $user;
    }

    // Dùng cho trang mà user thường cũng vào được (ví dụ trang tạo sự kiện): chỉ cần đăng nhập
    public static function requireLoginPage(): array
    {
        self::startSession();
        $user = self::fetchUser();

        if ($user === null) {
            header('Location: ' . self::BASE_URL . 'php/pages/Login.php');
            exit;
        }

        return $user;
    }

    // Dùng cho API (XMLHttpRequest): ném ApiException để router trả JSON.
    // Chỉ kiểm tra đăng nhập; quyền admin được ApiRouter kiểm tra theo từng action.
    public static function requireApi(): array
    {
        self::startSession();
        $user = self::fetchUser();

        if ($user === null) {
            throw new ApiException(
                'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.',
                401,
                ['redirect' => self::BASE_URL . 'php/pages/Login.php']
            );
        }

        return $user;
    }

    public static function isAdmin(array $user): bool
    {
        return ($user['VaiTro'] ?? '') === 'admin';
    }

    private static function fetchUser(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        $stmt = Database::getConnection()->prepare(
            'SELECT ID, HoTen, Email, VaiTro, AnhDaiDien FROM nguoidung WHERE ID = :id'
        );
        $stmt->execute(['id' => (int) $_SESSION['user_id']]);
        $user = $stmt->fetch();

        return $user ?: null;
    }
}

// ============================================================
// ROUTER API
// ============================================================
/**
 * Điều phối request: api.php?resource=users&action=list
 * -> kiểm tra quyền admin -> tạo controller tương ứng -> gọi action.
 * Mọi lỗi đều được đổi thành JSON để JavaScript xử lý.
 */
final class ApiRouter
{
    private const CONTROLLERS = [
        'dashboard'  => DashboardController::class,
        'users'      => UserController::class,
        'events'     => EventController::class,
        'statistics' => StatisticsController::class,
    ];

    // Các cặp resource/action mà user thường (không phải admin) được gọi.
    // detail/update: EventController kiểm tra thêm sự kiện phải do chính người đó tạo.
    private static function userMayCall(string $resource, string $action): bool
    {
        return $resource === 'events' && in_array($action, ['create', 'detail', 'update'], true);
    }
    // Ngược lại, admin KHÔNG được tạo sự kiện (kiểm tra trong EventController::createEvent)

    public static function dispatch(): void
    {
        try {
            $admin = AdminGuard::requireApi(); // mọi người dùng đã đăng nhập

            $resource = Request::get('resource');
            if (!isset(self::CONTROLLERS[$resource])) {
                throw new ApiException('Tài nguyên không tồn tại.', 404);
            }

            // Mặc định chặn: user thường chỉ được phép tạo sự kiện, mọi thứ khác cần quyền admin
            if (!AdminGuard::isAdmin($admin) && !self::userMayCall($resource, Request::get('action'))) {
                throw new ApiException('Bạn không có quyền thực hiện thao tác này.', 403);
            }

            $class = self::CONTROLLERS[$resource];
            (new $class($admin))->handle(Request::get('action'));
        } catch (ApiException $e) {
            Response::error($e->getMessage(), $e->getStatus(), $e->getErrors());
        } catch (PDOException $e) {
            error_log('Admin API database error: ' . $e->getMessage());
            Response::error('Lỗi cơ sở dữ liệu. Vui lòng thử lại sau.', 500);
        } catch (Throwable $e) {
            error_log('Admin API error: ' . $e->getMessage());
            Response::error('Có lỗi xảy ra. Vui lòng thử lại sau.', 500);
        }
    }
}

// ============================================================
// MODEL: LỚP CHA
// ============================================================
/** Lớp cha của mọi Model: giữ kết nối PDO và các hàm dùng chung. */
abstract class BaseModel
{
    protected PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    // Thoát ký tự đặc biệt của LIKE (dùng cùng "ESCAPE '|'") để người dùng gõ % hay _ không bị hiểu sai
    protected static function escapeLike(string $text): string
    {
        return str_replace(['|', '%', '_'], ['||', '|%', '|_'], $text);
    }

    // Gói kết quả phân trang trả về cho client
    protected function pageResult(array $items, int $total, int $page, int $perPage): array
    {
        return [
            'items'      => $items,
            'total'      => $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    protected function scalar(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}

// ============================================================
// TỆP TẢI LÊN CỦA SỰ KIỆN (ảnh + giấy phép)
// ============================================================
/**
 * Kiểm tra và lưu ảnh / giấy phép tải lên.
 *  - Kiểm tra định dạng THẬT của tệp (finfo), không tin vào đuôi tên tệp do client gửi.
 *  - Tên tệp lưu trên đĩa là chuỗi ngẫu nhiên nên không thể đoán hay ghi đè.
 *  - Ảnh: uploads/img_events/ (công khai). Giấy phép: uploads/licenses/ (chặn truy cập trực tiếp,
 *    chỉ admin xem được qua api.php?resource=events&action=license).
 * Đường dẫn lưu trong database là đường dẫn tương đối so với thư mục uploads/.
 */
final class EventUploads
{
    public const MAX_IMAGES   = 8;
    public const MAX_LICENSES = 5;

    private const MAX_IMAGE_BYTES   = 5 * 1024 * 1024;
    private const MAX_LICENSE_BYTES = 10 * 1024 * 1024;

    private const IMAGE_TYPES   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    private const LICENSE_TYPES = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private static function root(): string
    {
        return dirname(__DIR__, 2) . '/uploads/';
    }

    private static function fail(string $field, string $message): ApiException
    {
        return new ApiException('Vui lòng kiểm tra lại thông tin.', 422, ['errors' => [$field => $message]]);
    }

    public static function isLicenseMime(string $mime): bool
    {
        return isset(self::LICENSE_TYPES[$mime]);
    }

    /**
     * Đọc và kiểm tra các tệp của một ô <input name="field[]">.
     * @return array<int, array{name:string, tmp:string, size:int, mime:string, ext:string}>
     */
    public static function collect(string $field, bool $images): array
    {
        $input = $_FILES[$field] ?? null;
        if (!is_array($input) || !is_array($input['name'] ?? null)) {
            return [];
        }

        $types    = $images ? self::IMAGE_TYPES : self::LICENSE_TYPES;
        $maxBytes = $images ? self::MAX_IMAGE_BYTES : self::MAX_LICENSE_BYTES;
        $maxFiles = $images ? self::MAX_IMAGES : self::MAX_LICENSES;
        $accepted = $images ? 'JPG, PNG, WEBP, GIF' : 'PDF, JPG, PNG, WEBP';
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $files    = [];

        foreach ($input['name'] as $i => $name) {
            $error = (int) ($input['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $name = (string) $name;
            $tmp  = (string) ($input['tmp_name'][$i] ?? '');

            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                throw self::fail($field, "Tệp \"$name\" vượt quá dung lượng máy chủ cho phép.");
            }
            if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
                throw self::fail($field, "Không tải lên được tệp \"$name\". Vui lòng thử lại.");
            }

            $size = (int) ($input['size'][$i] ?? 0);
            if ($size <= 0 || $size > $maxBytes) {
                throw self::fail($field, "Tệp \"$name\" phải nhỏ hơn " . ($maxBytes / 1048576) . ' MB.');
            }

            $mime = (string) $finfo->file($tmp);
            if (!isset($types[$mime])) {
                throw self::fail($field, "Tệp \"$name\" không đúng định dạng ($accepted).");
            }
            if ($images && @getimagesize($tmp) === false) {
                throw self::fail($field, "Tệp \"$name\" không phải ảnh hợp lệ.");
            }

            $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', basename($name)) ?? '';
            $files[] = [
                'name' => mb_substr($clean !== '' ? $clean : 'tai-lieu', 0, 255, 'UTF-8'),
                'tmp'  => $tmp,
                'size' => $size,
                'mime' => $mime,
                'ext'  => $types[$mime],
            ];
        }

        if (count($files) > $maxFiles) {
            throw self::fail($field, "Chỉ được tải lên tối đa $maxFiles tệp.");
        }

        return $files;
    }

    /**
     * Lưu các tệp đã kiểm tra vào uploads/$subdir/. Trả về đường dẫn tương đối ("img_events/ab12.jpg").
     * Nếu một tệp lỗi, các tệp đã lưu trước đó được xóa lại.
     */
    public static function save(array $files, string $subdir): array
    {
        $dir = self::root() . $subdir . '/';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException("Không tạo được thư mục $dir");
        }
        if ($subdir === 'licenses') {
            self::protectDirectory($dir);
        }

        $saved = [];
        try {
            foreach ($files as $f) {
                $filename = bin2hex(random_bytes(16)) . '.' . $f['ext'];
                if (!move_uploaded_file($f['tmp'], $dir . $filename)) {
                    throw new RuntimeException('Không lưu được tệp tải lên.');
                }
                $saved[] = $subdir . '/' . $filename;
            }
        } catch (Throwable $e) {
            self::remove($saved);
            throw $e;
        }

        return $saved;
    }

    // Chặn truy cập trực tiếp bằng URL (Apache). Admin vẫn xem được qua API.
    private static function protectDirectory(string $dir): void
    {
        $file = $dir . '.htaccess';
        if (!is_file($file)) {
            @file_put_contents(
                $file,
                "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
                . "<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n"
            );
        }
    }

    // Đường dẫn tuyệt đối trên đĩa; null nếu đường dẫn không hợp lệ (chống ../)
    public static function absolute(string $relative): ?string
    {
        if (!preg_match('#^(img_events|licenses)/[A-Za-z0-9_.-]+$#', $relative) || str_contains($relative, '..')) {
            return null;
        }
        return self::root() . $relative;
    }

    public static function remove(array $relativePaths): void
    {
        foreach ($relativePaths as $relative) {
            $absolute = self::absolute((string) $relative);
            if ($absolute !== null && is_file($absolute)) {
                @unlink($absolute);
            }
        }
    }

    public static function url(string $relative): string
    {
        return AdminGuard::BASE_URL . 'uploads/'
            . implode('/', array_map('rawurlencode', explode('/', $relative)));
    }
}

// ============================================================
// MODEL: SỰ KIỆN
// ============================================================
/**
 * Truy vấn và cập nhật bảng sukien cùng các bảng liên quan
 * (chitiet_sukien, hinhanh_sukien, giay_phep_su_kien, loaive, taikhoan_nganhang, lichsu_duyet_sukien).
 *
 * Hai loại trạng thái:
 *  - TrangThaiDuyet (pending / approved / rejected): kết quả duyệt của admin.
 *  - TrangThai (active / cancelled): do người tổ chức/admin quyết định.
 * "Giai đoạn" (Sắp mở bán / Đang bán / Đã đóng bán / Đã kết thúc) KHÔNG lưu mà suy ra từ các mốc thời gian
 * bằng PHASE_SQL, đúng như ghi chú trong file .sql.
 */
class EventModel extends BaseModel
{
    public const APPROVALS = ['pending', 'approved', 'rejected'];
    public const STATUSES  = ['active', 'cancelled'];
    public const PHASES    = ['upcoming', 'selling', 'closed', 'ended', 'cancelled'];

    // Loại sự kiện (cột DanhMuc)
    public const CATEGORIES = [
        'music'    => 'Âm nhạc',
        'event'    => 'Sự kiện',
        'sport'    => 'Thể thao',
        'workshop' => 'Workshop',
        'other'    => 'Khác',
    ];

    public const PHASE_SQL = "CASE
            WHEN s.TrangThai = 'cancelled' THEN 'cancelled'
            WHEN s.ThoiGianKetThuc < NOW() THEN 'ended'
            WHEN s.ThoiGianDongBan IS NOT NULL AND s.ThoiGianDongBan < NOW() THEN 'closed'
            WHEN s.ThoiGianMoBan IS NOT NULL AND s.ThoiGianMoBan > NOW() THEN 'upcoming'
            ELSE 'selling'
        END";

    // Số vé đang giữ chỗ = đăng ký chưa bị hủy
    private const SELECT = "SELECT s.ID, s.TenSuKien, s.DiaDiem, s.DanhMuc, s.ThoiGianBatDau, s.ThoiGianKetThuc,
            s.ThoiGianMoBan, s.ThoiGianDongBan, s.SoLuongToiDa, s.ID_NguoiTao, s.TrangThaiDuyet,
            s.TrangThai, s.LyDoKhongDuyet, s.NgayDuyet, s.NgayTao, u.HoTen AS NguoiTao,
            (" . self::PHASE_SQL . ") AS GiaiDoan,
            (SELECT COUNT(*) FROM dangkysukien d
              WHERE d.ID_SuKien = s.ID AND d.TrangThai <> 'cancelled') AS DaDangKy,
            (SELECT h.DuongDanAnh FROM hinhanh_sukien h WHERE h.ID_SuKien = s.ID
              ORDER BY h.LaAnhBia DESC, h.ThuTu, h.ID LIMIT 1) AS AnhBia
        FROM sukien s
        JOIN nguoidung u ON u.ID = s.ID_NguoiTao";

    // Thêm đường dẫn ảnh bìa cho giao diện
    private function decorate(array $event): array
    {
        $event['AnhBiaUrl'] = !empty($event['AnhBia']) ? EventUploads::url($event['AnhBia']) : '';
        return $event;
    }

    public function paginate(string $search, string $approval, string $status, int $page, int $perPage): array
    {
        $where = [];
        $params = [];

        if ($search !== '') {
            $like = '%' . self::escapeLike($search) . '%';
            $where[] = "(s.TenSuKien LIKE :q1 ESCAPE '|' OR s.DiaDiem LIKE :q2 ESCAPE '|'
                         OR u.HoTen LIKE :q3 ESCAPE '|')";
            $params['q1'] = $params['q2'] = $params['q3'] = $like;
        }

        if (in_array($approval, self::APPROVALS, true)) {
            $where[] = 's.TrangThaiDuyet = :approval';
            $params['approval'] = $approval;
        }

        // Bộ lọc "trạng thái" là giai đoạn suy ra từ thời gian (hoặc đã hủy)
        if (in_array($status, self::PHASES, true)) {
            $where[] = '(' . self::PHASE_SQL . ') = :phase';
            $params['phase'] = $status;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $total = $this->scalar(
            "SELECT COUNT(*) FROM sukien s JOIN nguoidung u ON u.ID = s.ID_NguoiTao $whereSql",
            $params
        );

        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            self::SELECT . " $whereSql ORDER BY s.ID ASC LIMIT " . (int) $perPage . ' OFFSET ' . (int) $offset
        );
        $stmt->execute($params);

        return $this->pageResult(array_map([$this, 'decorate'], $stmt->fetchAll()), $total, $page, $perPage);
    }

    // Các sự kiện do một người dùng tạo (xếp mã tăng dần)
    public function byCreator(int $userId): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE s.ID_NguoiTao = :id ORDER BY s.ID ASC');
        $stmt->execute(['id' => $userId]);
        return array_map([$this, 'decorate'], $stmt->fetchAll());
    }

    public function recent(int $limit): array
    {
        $stmt = $this->db->query(self::SELECT . ' ORDER BY s.ID DESC LIMIT ' . (int) $limit);
        return array_map([$this, 'decorate'], $stmt->fetchAll());
    }

    public function pending(int $limit): array
    {
        $stmt = $this->db->query(
            self::SELECT . " WHERE s.TrangThaiDuyet = 'pending' ORDER BY s.ID DESC LIMIT " . (int) $limit
        );
        return array_map([$this, 'decorate'], $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE s.ID = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->decorate($row) : null;
    }

    /** Toàn bộ thông tin một sự kiện (cho hộp thoại xem chi tiết / sửa). */
    public function detail(int $id): ?array
    {
        $event = $this->find($id);
        if ($event === null) {
            return null;
        }

        $extra = $this->db->prepare(
            'SELECT s.ID_TaiKhoanNganHang, r.HoTen AS NguoiDuyet, c.MoTaChiTiet, c.ThongTinLienHe
             FROM sukien s
             LEFT JOIN nguoidung r ON r.ID = s.ID_NguoiDuyet
             LEFT JOIN chitiet_sukien c ON c.ID_SuKien = s.ID
             WHERE s.ID = :id'
        );
        $extra->execute(['id' => $id]);
        $row = $extra->fetch() ?: [];

        $event['NguoiDuyet']     = $row['NguoiDuyet'] ?? null;
        $event['MoTaChiTiet']    = $row['MoTaChiTiet'] ?? null;
        $event['ThongTinLienHe'] = $row['ThongTinLienHe'] ?? null;

        $images = $this->rows(
            'SELECT ID, DuongDanAnh, LaAnhBia FROM hinhanh_sukien WHERE ID_SuKien = :id
             ORDER BY LaAnhBia DESC, ThuTu, ID',
            $id
        );
        $event['Images'] = array_map(static function (array $img): array {
            $img['Url'] = EventUploads::url($img['DuongDanAnh']);
            return $img;
        }, $images);

        $licenses = $this->rows(
            'SELECT ID, TenTaiLieu, LoaiTep, KichThuocTep, NgayTaiLen FROM giay_phep_su_kien
             WHERE ID_SuKien = :id ORDER BY ID',
            $id
        );
        $event['Licenses'] = array_map(static function (array $lic): array {
            // Tệp giấy phép được phát qua API (có kiểm tra quyền), không có đường dẫn trực tiếp
            $lic['Url'] = AdminGuard::BASE_URL . 'php/auth/api.php?resource=events&action=license&id=' . (int) $lic['ID'];
            return $lic;
        }, $licenses);

        $event['Tickets'] = $this->rows(
            'SELECT ID, TenLoaiVe, MoTa, GiaVe, SoLuongPhatHanh, SoLuongDaBan, ThoiGianMoBan, ThoiGianDongBan, TrangThai
             FROM loaive WHERE ID_SuKien = :id ORDER BY ID',
            $id
        );

        $event['Bank'] = null;
        if (!empty($row['ID_TaiKhoanNganHang'])) {
            $stmt = $this->db->prepare(
                'SELECT TenNganHang, SoTaiKhoan, TenChuTaiKhoan FROM taikhoan_nganhang WHERE ID = :id'
            );
            $stmt->execute(['id' => (int) $row['ID_TaiKhoanNganHang']]);
            $event['Bank'] = $stmt->fetch() ?: null;
        }

        $event['History'] = $this->rows(
            'SELECT l.TrangThaiDuyet, l.LyDoKhongDuyet, l.NgayDuyet, u.HoTen AS NguoiDuyet
             FROM lichsu_duyet_sukien l JOIN nguoidung u ON u.ID = l.ID_NguoiDuyet
             WHERE l.ID_SuKien = :id ORDER BY l.ID DESC',
            $id
        );

        return $event;
    }

    private function rows(string $sql, int $eventId): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $eventId]);
        return $stmt->fetchAll();
    }

    // Tổng số vé đã phát hành của các loại vé (không được vượt quá SoLuongToiDa)
    public function ticketTotal(int $id): int
    {
        return $this->scalar('SELECT COALESCE(SUM(SoLuongPhatHanh), 0) FROM loaive WHERE ID_SuKien = :id', ['id' => $id]);
    }

    public function bankBelongsTo(int $bankId, int $userId): bool
    {
        return $this->scalar(
            'SELECT COUNT(*) FROM taikhoan_nganhang WHERE ID = :id AND ID_NguoiDung = :u',
            ['id' => $bankId, 'u' => $userId]
        ) > 0;
    }

    /**
     * Tạo sự kiện cùng chi tiết, ảnh, giấy phép, loại vé trong MỘT giao dịch:
     * lỗi ở bất kỳ bước nào thì không có gì được lưu.
     *
     * $d: name, location, start, end, saleOpen, saleClose (Y-m-d H:i:s hoặc null), capacity,
     *     description, contact, tickets[], images[] (đường dẫn), cover (chỉ số ảnh bìa),
     *     licenses[] (title, path, mime, size), bank ['id' => ?int, 'new' => ?array]
     * $approval: 'approved' (admin duyệt sẵn) hoặc 'pending' (chờ duyệt)
     */
    public function create(array $d, int $creatorId, string $approval): int
    {
        if (!in_array($approval, ['approved', 'pending'], true)) {
            $approval = 'pending';
        }
        $approved = $approval === 'approved';
        $now = date('Y-m-d H:i:s');

        $this->db->beginTransaction();
        try {
            $bankId = $this->resolveBank($creatorId, $d['bank']);

            $stmt = $this->db->prepare(
                "INSERT INTO sukien
                    (TenSuKien, DiaDiem, DanhMuc, ThoiGianBatDau, ThoiGianKetThuc, ThoiGianMoBan, ThoiGianDongBan,
                     SoLuongToiDa, ID_NguoiTao, ID_TaiKhoanNganHang,
                     TrangThaiDuyet, ID_NguoiDuyet, NgayDuyet, TrangThai)
                 VALUES
                    (:name, :location, :category, :start, :end, :open, :close,
                     :capacity, :creator, :bank,
                     :approval, :reviewer, :reviewed_at, 'active')"
            );
            $stmt->execute([
                'name'        => $d['name'],
                'location'    => $d['location'],
                'category'    => $d['category'],
                'start'       => $d['start'],
                'end'         => $d['end'],
                'open'        => $d['saleOpen'],
                'close'       => $d['saleClose'],
                'capacity'    => $d['capacity'],
                'creator'     => $creatorId,
                'bank'        => $bankId,
                'approval'    => $approval,
                'reviewer'    => $approved ? $creatorId : null,
                'reviewed_at' => $approved ? $now : null,
            ]);
            $eventId = (int) $this->db->lastInsertId();

            $this->saveDetail($eventId, $d['description'], $d['contact']);

            $img = $this->db->prepare(
                'INSERT INTO hinhanh_sukien (ID_SuKien, DuongDanAnh, LaAnhBia, ThuTu) VALUES (:e, :p, :cover, :o)'
            );
            foreach ($d['images'] as $i => $path) {
                $img->execute(['e' => $eventId, 'p' => $path, 'cover' => $i === $d['cover'] ? 1 : 0, 'o' => $i]);
            }

            $lic = $this->db->prepare(
                'INSERT INTO giay_phep_su_kien (ID_SuKien, TenTaiLieu, DuongDanTep, LoaiTep, KichThuocTep)
                 VALUES (:e, :title, :path, :mime, :size)'
            );
            foreach ($d['licenses'] as $l) {
                $lic->execute([
                    'e' => $eventId, 'title' => $l['title'], 'path' => $l['path'],
                    'mime' => $l['mime'], 'size' => $l['size'],
                ]);
            }

            $ticket = $this->db->prepare(
                "INSERT INTO loaive
                    (ID_SuKien, TenLoaiVe, MoTa, GiaVe, SoLuongPhatHanh, ThoiGianMoBan, ThoiGianDongBan, TrangThai)
                 VALUES (:e, :name, :description, :price, :quantity, :open, :close, 'active')"
            );
            foreach ($d['tickets'] as $t) {
                $ticket->execute([
                    'e' => $eventId, 'name' => $t['name'], 'description' => $t['description'],
                    'price' => $t['price'], 'quantity' => $t['quantity'],
                    'open' => $t['open'], 'close' => $t['close'],
                ]);
            }

            if ($approved) {
                $this->writeHistory($eventId, $creatorId, 'approved', null, $now);
            }

            $this->db->commit();
            return $eventId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // Dùng tài khoản đã chọn, hoặc tạo mới (tái sử dụng nếu người này đã lưu đúng tài khoản đó)
    private function resolveBank(int $userId, array $bank): ?int
    {
        if (!empty($bank['id'])) {
            return (int) $bank['id'];
        }
        if (empty($bank['new'])) {
            return null;
        }

        $new = $bank['new'];
        $find = $this->db->prepare(
            'SELECT ID FROM taikhoan_nganhang
             WHERE ID_NguoiDung = :u AND TenNganHang = :b AND SoTaiKhoan = :n LIMIT 1'
        );
        $find->execute(['u' => $userId, 'b' => $new['bank'], 'n' => $new['number']]);
        $existing = $find->fetchColumn();
        if ($existing !== false) {
            return (int) $existing;
        }

        $insert = $this->db->prepare(
            'INSERT INTO taikhoan_nganhang (ID_NguoiDung, TenNganHang, SoTaiKhoan, TenChuTaiKhoan)
             VALUES (:u, :b, :n, :h)'
        );
        $insert->execute(['u' => $userId, 'b' => $new['bank'], 'n' => $new['number'], 'h' => $new['holder']]);
        return (int) $this->db->lastInsertId();
    }

    private function saveDetail(int $eventId, ?string $description, ?string $contact): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO chitiet_sukien (ID_SuKien, MoTaChiTiet, ThongTinLienHe) VALUES (:id, :d, :c)
             ON DUPLICATE KEY UPDATE MoTaChiTiet = VALUES(MoTaChiTiet), ThongTinLienHe = VALUES(ThongTinLienHe)'
        );
        $stmt->execute(['id' => $eventId, 'd' => $description, 'c' => $contact]);
    }

    /** Sửa thông tin cơ bản + chi tiết. Ảnh, giấy phép và loại vé không sửa ở đây. */
    public function update(int $id, array $d): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE sukien SET TenSuKien = :name, DiaDiem = :location, DanhMuc = :category, ThoiGianBatDau = :start,
                        ThoiGianKetThuc = :end, ThoiGianMoBan = :open, ThoiGianDongBan = :close,
                        SoLuongToiDa = :capacity
                 WHERE ID = :id'
            );
            $stmt->execute([
                'name' => $d['name'], 'location' => $d['location'], 'category' => $d['category'], 'start' => $d['start'],
                'end' => $d['end'], 'open' => $d['saleOpen'], 'close' => $d['saleClose'],
                'capacity' => $d['capacity'], 'id' => $id,
            ]);
            $this->saveDetail($id, $d['description'], $d['contact']);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Duyệt / từ chối. Cập nhật trạng thái hiện tại trong sukien và ghi thêm một dòng lịch sử.
     * Ràng buộc chk_sukien_duyet: đã duyệt/từ chối thì phải có người duyệt + ngày duyệt; từ chối phải có lý do.
     */
    public function review(int $id, int $adminId, string $decision, ?string $reason): void
    {
        $now = date('Y-m-d H:i:s');
        $reason = $decision === 'rejected' ? $reason : null;

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE sukien SET TrangThaiDuyet = :d, ID_NguoiDuyet = :a, NgayDuyet = :t, LyDoKhongDuyet = :r
                 WHERE ID = :id'
            );
            $stmt->execute(['d' => $decision, 'a' => $adminId, 't' => $now, 'r' => $reason, 'id' => $id]);
            $this->writeHistory($id, $adminId, $decision, $reason, $now);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function writeHistory(int $eventId, int $adminId, string $decision, ?string $reason, string $time): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO lichsu_duyet_sukien (ID_SuKien, ID_NguoiDuyet, TrangThaiDuyet, LyDoKhongDuyet, NgayDuyet)
             VALUES (:e, :a, :d, :r, :t)'
        );
        $stmt->execute(['e' => $eventId, 'a' => $adminId, 'd' => $decision, 'r' => $reason, 't' => $time]);
    }

    public function setStatus(int $id, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE sukien SET TrangThai = :v WHERE ID = :id');
        $stmt->execute(['v' => $status, 'id' => $id]);
    }

    public function hasRegistrations(int $id): bool
    {
        return $this->scalar('SELECT COUNT(*) FROM dangkysukien WHERE ID_SuKien = :id', ['id' => $id]) > 0;
    }

    // Xóa sự kiện (các bảng con tự xóa theo ON DELETE CASCADE) rồi xóa tệp trên đĩa
    public function delete(int $id): void
    {
        $paths = array_merge(
            array_column($this->rows('SELECT DuongDanAnh FROM hinhanh_sukien WHERE ID_SuKien = :id', $id), 'DuongDanAnh'),
            array_column($this->rows('SELECT DuongDanTep FROM giay_phep_su_kien WHERE ID_SuKien = :id', $id), 'DuongDanTep')
        );

        $stmt = $this->db->prepare('DELETE FROM sukien WHERE ID = :id');
        $stmt->execute(['id' => $id]);

        EventUploads::remove($paths);
    }

    public function licenseFile(int $licenseId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT TenTaiLieu, DuongDanTep, LoaiTep FROM giay_phep_su_kien WHERE ID = :id'
        );
        $stmt->execute(['id' => $licenseId]);
        return $stmt->fetch() ?: null;
    }
}

// ============================================================
// MODEL: THỐNG KÊ
// ============================================================
/** Các truy vấn tổng hợp cho Dashboard và trang Thống kê. */
class StatisticsModel extends BaseModel
{
    // Các con số tổng quan
    public function overview(): array
    {
        $row = $this->db->query(
            "SELECT
                (SELECT COUNT(*) FROM nguoidung)                                   AS users,
                (SELECT COUNT(*) FROM nguoidung WHERE VaiTro = 'admin')            AS admins,
                (SELECT COUNT(*) FROM sukien)                                      AS events,
                (SELECT COUNT(*) FROM sukien WHERE TrangThaiDuyet = 'pending')     AS pendingEvents,
                (SELECT COUNT(*) FROM sukien WHERE TrangThaiDuyet = 'approved'
                    AND TrangThai = 'active' AND ThoiGianBatDau >= NOW())          AS upcomingEvents,
                (SELECT COUNT(*) FROM dangkysukien WHERE TrangThai <> 'cancelled') AS registrations,
                (SELECT COUNT(*) FROM dangkysukien WHERE TrangThai = 'checked_in') AS checkedIn,
                (SELECT COUNT(*) FROM dangkysukien WHERE TrangThai = 'cancelled')  AS cancelled,
                (SELECT COALESCE(SUM(SoLuongToiDa), 0) FROM sukien
                    WHERE TrangThaiDuyet = 'approved')                             AS capacity"
        )->fetch();

        $row = array_map('intval', $row);
        $row['checkInRate'] = $row['registrations'] > 0
            ? round($row['checkedIn'] * 100 / $row['registrations'], 1) : 0;
        $row['fillRate'] = $row['capacity'] > 0
            ? round($row['registrations'] * 100 / $row['capacity'], 1) : 0;

        return $row;
    }

    // Số lượt đăng ký mỗi ngày trong $days ngày gần nhất (ngày không có dữ liệu = 0)
    public function registrationsByDay(int $days): array
    {
        $from = new DateTime('today');
        $from->modify('-' . ($days - 1) . ' days');

        $stmt = $this->db->prepare(
            "SELECT DATE(NgayDangKy) AS d, COUNT(*) AS c FROM dangkysukien
             WHERE NgayDangKy >= :from AND TrangThai <> 'cancelled' GROUP BY DATE(NgayDangKy)"
        );
        $stmt->execute(['from' => $from->format('Y-m-d 00:00:00')]);
        $found = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $key = $from->format('Y-m-d');
            $out[] = ['label' => $from->format('d/m'), 'value' => (int) ($found[$key] ?? 0)];
            $from->modify('+1 day');
        }
        return $out;
    }

    // Sự kiện đã duyệt theo tháng tổ chức: $before tháng trước, tháng này và $after tháng sau
    public function eventsByMonth(int $before, int $after): array
    {
        $start = new DateTime('first day of this month 00:00:00');
        $start->modify("-$before months");
        $end = new DateTime('first day of this month 00:00:00');
        $end->modify('+' . ($after + 1) . ' months');

        $stmt = $this->db->prepare(
            "SELECT DATE_FORMAT(ThoiGianBatDau, '%Y-%m') AS m, COUNT(*) AS c FROM sukien
             WHERE TrangThaiDuyet = 'approved' AND ThoiGianBatDau >= :from AND ThoiGianBatDau < :to GROUP BY m"
        );
        $stmt->execute(['from' => $start->format('Y-m-d H:i:s'), 'to' => $end->format('Y-m-d H:i:s')]);

        return $this->fillMonths($stmt->fetchAll(PDO::FETCH_KEY_PAIR), $start, $before + $after + 1);
    }

    // Người dùng mới mỗi tháng trong $months tháng gần nhất
    public function usersByMonth(int $months): array
    {
        $start = new DateTime('first day of this month 00:00:00');
        $start->modify('-' . ($months - 1) . ' months');

        $stmt = $this->db->prepare(
            "SELECT DATE_FORMAT(NgayTao, '%Y-%m') AS m, COUNT(*) AS c FROM nguoidung
             WHERE NgayTao >= :from GROUP BY m"
        );
        $stmt->execute(['from' => $start->format('Y-m-d H:i:s')]);

        return $this->fillMonths($stmt->fetchAll(PDO::FETCH_KEY_PAIR), $start, $months);
    }

    // Top sự kiện đã duyệt có nhiều lượt đăng ký nhất
    public function topEvents(int $limit): array
    {
        $stmt = $this->db->query(
            "SELECT s.ID, s.TenSuKien, s.SoLuongToiDa,
                    (SELECT COUNT(*) FROM dangkysukien d
                      WHERE d.ID_SuKien = s.ID AND d.TrangThai <> 'cancelled') AS DaDangKy
             FROM sukien s WHERE s.TrangThaiDuyet = 'approved'
             ORDER BY DaDangKy DESC, s.ID DESC LIMIT " . (int) $limit
        );
        return $stmt->fetchAll();
    }

    // Giai đoạn của các sự kiện đã duyệt (Sắp mở bán / Đang bán / Đã đóng bán / Đã kết thúc / Đã hủy)
    public function eventsByStatus(): array
    {
        return $this->db->query(
            "SELECT (" . EventModel::PHASE_SQL . ") AS k, COUNT(*) AS c FROM sukien s
             WHERE s.TrangThaiDuyet = 'approved' GROUP BY k"
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function eventsByApproval(): array
    {
        return $this->db->query('SELECT TrangThaiDuyet AS k, COUNT(*) AS c FROM sukien GROUP BY TrangThaiDuyet')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function registrationsByStatus(): array
    {
        return $this->db->query('SELECT TrangThai AS k, COUNT(*) AS c FROM dangkysukien GROUP BY TrangThai')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function recentRegistrations(int $limit): array
    {
        $stmt = $this->db->query(
            'SELECT d.ID, d.MaVe, d.TrangThai, d.NgayDangKy, u.HoTen, s.TenSuKien
             FROM dangkysukien d
             JOIN nguoidung u ON u.ID = d.ID_NguoiDung
             JOIN sukien s ON s.ID = d.ID_SuKien
             ORDER BY d.ID DESC LIMIT ' . (int) $limit
        );
        return $stmt->fetchAll();
    }

    // Tạo đủ $count tháng liên tiếp từ $start, tháng không có dữ liệu = 0
    private function fillMonths(array $found, DateTime $start, int $count): array
    {
        $cursor = clone $start;
        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $out[] = [
                'label' => $cursor->format('m/Y'),
                'value' => (int) ($found[$cursor->format('Y-m')] ?? 0),
            ];
            $cursor->modify('+1 month');
        }
        return $out;
    }
}

// ============================================================
// MODEL: NGƯỜI DÙNG
// ============================================================
/** Truy vấn và cập nhật bảng nguoidung. Không bao giờ trả về cột MatKhau. */
class UserModel extends BaseModel
{
    public const ROLES = ['user', 'admin'];

    private const COLUMNS = 'u.ID, u.HoTen, u.Email, u.SoDienThoai, u.VaiTro, u.GioiTinh,
        u.NgaySinh, u.AnhDaiDien, u.NgayTao,
        (SELECT COUNT(*) FROM sukien s WHERE s.ID_NguoiTao = u.ID) AS SoSuKienTao,
        (SELECT COUNT(*) FROM dangkysukien d
          WHERE d.ID_NguoiDung = u.ID AND d.TrangThai <> \'cancelled\') AS SoVeDangKy';

    public function paginate(string $search, string $role, int $page, int $perPage): array
    {
        $where = [];
        $params = [];

        if ($search !== '') {
            $like = '%' . self::escapeLike($search) . '%';
            $where[] = "(u.HoTen LIKE :q1 ESCAPE '|' OR u.Email LIKE :q2 ESCAPE '|'
                         OR u.SoDienThoai LIKE :q3 ESCAPE '|')";
            $params['q1'] = $params['q2'] = $params['q3'] = $like;
        }

        if (in_array($role, self::ROLES, true)) {
            $where[] = 'u.VaiTro = :role';
            $params['role'] = $role;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $total = $this->scalar("SELECT COUNT(*) FROM nguoidung u $whereSql", $params);

        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNS . " FROM nguoidung u $whereSql
             ORDER BY u.ID DESC LIMIT " . (int) $perPage . ' OFFSET ' . (int) $offset
        );
        $stmt->execute($params);

        return $this->pageResult($stmt->fetchAll(), $total, $page, $perPage);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNS . ' FROM nguoidung u WHERE u.ID = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function countAdmins(): int
    {
        return $this->scalar("SELECT COUNT(*) FROM nguoidung WHERE VaiTro = 'admin'");
    }

    // Đã tạo sự kiện, đăng ký vé hoặc từng duyệt sự kiện thì không được xóa (ràng buộc khóa ngoại + giữ lịch sử)
    public function hasRelatedData(int $id): bool
    {
        $events  = $this->scalar('SELECT COUNT(*) FROM sukien WHERE ID_NguoiTao = :id OR ID_NguoiDuyet = :id2', ['id' => $id, 'id2' => $id]);
        $regs    = $this->scalar('SELECT COUNT(*) FROM dangkysukien WHERE ID_NguoiDung = :id', ['id' => $id]);
        $reviews = $this->scalar('SELECT COUNT(*) FROM lichsu_duyet_sukien WHERE ID_NguoiDuyet = :id', ['id' => $id]);
        return ($events + $regs + $reviews) > 0;
    }

    // Tài khoản ngân hàng đã lưu của người này cũng bị xóa theo (nếu không, khóa ngoại sẽ chặn việc xóa)
    public function delete(int $id): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare('DELETE FROM taikhoan_nganhang WHERE ID_NguoiDung = :id')->execute(['id' => $id]);
            $this->db->prepare('DELETE FROM nguoidung WHERE ID = :id')->execute(['id' => $id]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}

// ============================================================
// CONTROLLER: LỚP CHA
// ============================================================
/**
 * Lớp cha của mọi controller admin.
 * Mỗi controller khai báo bảng routes(): tên action => [phương thức HTTP, tên hàm xử lý].
 * handle() kiểm tra phương thức HTTP và CSRF (với POST) trước khi gọi hàm xử lý.
 */
abstract class BaseController
{
    protected array $admin; // người dùng admin đang đăng nhập

    public function __construct(array $admin)
    {
        $this->admin = $admin;
    }

    abstract protected function routes(): array;

    public function handle(string $action): void
    {
        $routes = $this->routes();

        if (!isset($routes[$action])) {
            throw new ApiException('Hành động không tồn tại.', 404);
        }

        [$verb, $method] = $routes[$action];

        if (Request::method() !== $verb) {
            header('Allow: ' . $verb);
            throw new ApiException('Phương thức không được hỗ trợ.', 405);
        }

        if ($verb === 'POST' && !Csrf::validate()) {
            throw new ApiException('Phiên làm việc không hợp lệ. Vui lòng tải lại trang.', 403);
        }

        $this->$method();
    }

    protected function adminId(): int
    {
        return (int) $this->admin['ID'];
    }
}

// ============================================================
// CONTROLLER: DASHBOARD
// ============================================================
/** Dữ liệu cho trang Dashboard: số liệu tổng quan, sự kiện, đăng ký gần đây, biểu đồ 14 ngày. */
class DashboardController extends BaseController
{
    protected function routes(): array
    {
        return [
            'summary' => ['GET', 'summary'],
        ];
    }

    protected function summary(): void
    {
        $stats = new StatisticsModel();
        $events = new EventModel();

        Response::success('OK', [
            'overview'            => $stats->overview(),
            'recentEvents'        => $events->recent(5),
            'pendingEvents'       => $events->pending(5),
            'recentRegistrations' => $stats->recentRegistrations(8),
            'registrationsByDay'  => $stats->registrationsByDay(14),
        ]);
    }
}

// ============================================================
// CONTROLLER: SỰ KIỆN
// ============================================================
/** Quản lý sự kiện: danh sách, chi tiết, tạo, sửa, duyệt/từ chối, hủy/mở lại, xóa, xem giấy phép. */
class EventController extends BaseController
{
    private EventModel $events;

    public function __construct(array $admin)
    {
        parent::__construct($admin);
        $this->events = new EventModel();
    }

    protected function routes(): array
    {
        return [
            'list'    => ['GET', 'listEvents'],
            'detail'  => ['GET', 'showEvent'],
            'license' => ['GET', 'showLicense'],
            'create'  => ['POST', 'createEvent'],
            'update'  => ['POST', 'updateEvent'],
            'review'  => ['POST', 'reviewEvent'],
            'status'  => ['POST', 'changeStatus'],
            'delete'  => ['POST', 'deleteEvent'],
        ];
    }

    protected function listEvents(): void
    {
        $result = $this->events->paginate(
            Request::get('q'),
            Request::get('approval'),
            Request::get('status'),
            Request::getInt('page', 1, 1, 100000),
            Request::getInt('perPage', 10, 1, 50)
        );

        Response::success('OK', $result);
    }

    protected function showEvent(): void
    {
        $event = $this->events->detail(Request::getInt('id', 0, 0, PHP_INT_MAX));
        // Người dùng thường chỉ xem được sự kiện của mình (trả 404 để không lộ sự kiện của người khác)
        if ($event === null || !$this->mayManage($event)) {
            throw new ApiException('Không tìm thấy sự kiện.', 404);
        }
        Response::success('OK', ['event' => $event]);
    }

    // Phát tệp giấy phép cho admin xem (thư mục licenses/ bị chặn truy cập trực tiếp)
    protected function showLicense(): void
    {
        $license = $this->events->licenseFile(Request::getInt('id', 0, 0, PHP_INT_MAX));
        $path = $license ? EventUploads::absolute((string) $license['DuongDanTep']) : null;

        if ($license === null || $path === null || !is_file($path)) {
            throw new ApiException('Không tìm thấy tệp giấy phép.', 404);
        }

        $mime = EventUploads::isLicenseMime((string) $license['LoaiTep'])
            ? $license['LoaiTep']
            : 'application/octet-stream';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename*=UTF-8\'\'' . rawurlencode((string) $license['TenTaiLieu']));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }

    protected function createEvent(): void
    {
        $this->guardPostSize();

        // Chỉ người dùng thường mới được tạo sự kiện; quản trị viên chỉ duyệt/quản lý
        if (AdminGuard::isAdmin($this->admin)) {
            throw new ApiException('Quản trị viên không thể tạo sự kiện. Vui lòng dùng tài khoản người dùng.', 403);
        }
        $approval = 'pending'; // luôn chờ admin duyệt

        $errors = [];
        $data = $this->validateBasics(true, 0, 0, $errors);

        $data['tickets'] = $this->validateTickets($data['end'], $data['capacity'], $errors);
        $hasPaidTicket = (bool) array_filter($data['tickets'], static fn(array $t): bool => (float) $t['price'] > 0);
        $data['bank'] = $this->validateBank($hasPaidTicket, $errors);

        // Tệp tải lên: gom lỗi của từng nhóm để người dùng thấy hết một lượt
        $images = $licenses = [];
        try {
            $images = EventUploads::collect('images', true);
        } catch (ApiException $e) {
            $errors += $e->getErrors()['errors'] ?? [];
        }
        try {
            $licenses = EventUploads::collect('licenses', false);
        } catch (ApiException $e) {
            $errors += $e->getErrors()['errors'] ?? [];
        }

        if (!isset($errors['images']) && !$images) {
            $errors['images'] = 'Vui lòng tải lên ít nhất 1 ảnh sự kiện.';
        }
        if (!isset($errors['licenses']) && !$licenses) {
            $errors['licenses'] = 'Vui lòng tải lên giấy phép / tài liệu chứng minh để quản trị viên xét duyệt.';
        }

        if ($errors) {
            throw new ApiException('Vui lòng kiểm tra lại thông tin.', 422, ['errors' => $errors]);
        }

        $imagePaths = $licensePaths = [];
        try {
            $imagePaths   = EventUploads::save($images, 'img_events');
            $licensePaths = EventUploads::save($licenses, 'licenses');

            $data['images'] = $imagePaths;
            $data['cover']  = max(0, min(count($imagePaths) - 1, Request::postInt('cover', 0)));
            $data['licenses'] = [];
            foreach ($licenses as $i => $file) {
                $data['licenses'][] = [
                    'title' => $file['name'], 'path' => $licensePaths[$i],
                    'mime'  => $file['mime'], 'size' => $file['size'],
                ];
            }

            $id = $this->events->create($data, $this->adminId(), $approval);
        } catch (Throwable $e) {
            // Không để lại tệp "mồ côi" nếu việc lưu database thất bại
            EventUploads::remove(array_merge($imagePaths, $licensePaths));
            throw $e;
        }

        Response::success(
            $approval === 'approved' ? 'Đã tạo sự kiện mới.' : 'Đã gửi sự kiện vào hàng chờ duyệt.',
            ['id' => $id]
        );
    }

    protected function updateEvent(): void
    {
        $event = $this->findOrFail(Request::postInt('id'));
        if (!$this->mayManage($event)) {
            throw new ApiException('Không tìm thấy sự kiện.', 404);
        }

        $errors = [];
        $data = $this->validateBasics(
            false,
            $this->events->ticketTotal((int) $event['ID']),
            (int) $event['DaDangKy'],
            $errors
        );
        if ($errors) {
            throw new ApiException('Vui lòng kiểm tra lại thông tin.', 422, ['errors' => $errors]);
        }

        $this->events->update((int) $event['ID'], $data);
        Response::success('Đã cập nhật sự kiện.');
    }

    // Duyệt hoặc từ chối sự kiện (decision = approved | rejected). Từ chối bắt buộc có lý do.
    protected function reviewEvent(): void
    {
        $event = $this->findOrFail(Request::postInt('id'));
        $decision = Request::post('decision');

        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new ApiException('Quyết định không hợp lệ.', 422);
        }

        $current = $event['TrangThaiDuyet'];
        if ($decision === 'approved' && $current === 'approved') {
            throw new ApiException('Sự kiện này đã được duyệt rồi.', 409);
        }
        if ($decision === 'rejected' && $current !== 'pending') {
            throw new ApiException('Chỉ có thể từ chối sự kiện đang chờ duyệt.', 409);
        }

        $reason = null;
        if ($decision === 'rejected') {
            $reason = Request::post('reason');
            $len = mb_strlen($reason, 'UTF-8');
            if ($len < 3 || $len > 1000) {
                throw new ApiException(
                    'Vui lòng kiểm tra lại thông tin.',
                    422,
                    ['errors' => ['reason' => 'Lý do từ chối phải từ 3 đến 1000 ký tự.']]
                );
            }
        }

        $this->events->review((int) $event['ID'], $this->adminId(), $decision, $reason);
        Response::success($decision === 'approved' ? 'Đã duyệt sự kiện.' : 'Đã từ chối sự kiện.');
    }

    // Hủy sự kiện hoặc mở lại (active | cancelled)
    protected function changeStatus(): void
    {
        $event = $this->findOrFail(Request::postInt('id'));
        $status = Request::post('status');

        if (!in_array($status, EventModel::STATUSES, true)) {
            throw new ApiException('Trạng thái không hợp lệ.', 422);
        }

        $this->events->setStatus((int) $event['ID'], $status);
        Response::success($status === 'cancelled' ? 'Đã hủy sự kiện.' : 'Đã mở lại sự kiện.');
    }

    protected function deleteEvent(): void
    {
        $event = $this->findOrFail(Request::postInt('id'));

        if ($this->events->hasRegistrations((int) $event['ID'])) {
            throw new ApiException(
                'Sự kiện đã có người đăng ký nên không thể xóa. Hãy chuyển sang trạng thái "Đã hủy".',
                409
            );
        }

        $this->events->delete((int) $event['ID']);
        Response::success('Đã xóa sự kiện.');
    }

    // Admin quản lý mọi sự kiện; người dùng thường chỉ quản lý sự kiện do mình tạo
    private function mayManage(array $event): bool
    {
        return AdminGuard::isAdmin($this->admin)
            || (int) $event['ID_NguoiTao'] === $this->adminId();
    }

    private function findOrFail(int $id): array
    {
        $event = $this->events->find($id);
        if ($event === null) {
            throw new ApiException('Không tìm thấy sự kiện.', 404);
        }
        return $event;
    }

    // Khi tổng dung lượng vượt post_max_size, PHP bỏ trống cả $_POST lẫn $_FILES -> báo lỗi dễ hiểu
    private function guardPostSize(): void
    {
        $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($length > 0 && !$_POST && !$_FILES) {
            throw new ApiException(
                'Tổng dung lượng tệp tải lên vượt giới hạn của máy chủ (post_max_size = '
                . ini_get('post_max_size') . '). Hãy giảm số lượng hoặc dung lượng tệp.',
                413
            );
        }
    }

    // "2026-11-25T19:30" (ô datetime-local) hoặc "2026-11-25 19:30:00" -> DateTime; không hợp lệ -> null
    private static function parseTime(string $raw): ?DateTime
    {
        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            $time = DateTime::createFromFormat($format, $raw);
            if ($time && $time->format($format) === $raw) {
                return $time;
            }
        }
        return null;
    }

    /**
     * Kiểm tra phần thông tin cơ bản (dùng cho cả tạo và sửa). Lỗi được cộng dồn vào $errors.
     * Khi sửa: $minCapacity = tổng số vé đã phát hành, $registered = số người đã đăng ký.
     */
    private function validateBasics(bool $isCreate, int $minCapacity, int $registered, array &$errors): array
    {
        $name     = Request::post('name');
        $desc     = Request::post('description');
        $contact  = Request::post('contact');
        $location = Request::post('location');

        $nameLen = mb_strlen($name, 'UTF-8');
        if ($nameLen < 3 || $nameLen > 200) {
            $errors['name'] = 'Tên sự kiện phải từ 3 đến 200 ký tự.';
        }

        $category = Request::post('category');
        if (!array_key_exists($category, EventModel::CATEGORIES)) {
            $errors['category'] = 'Vui lòng chọn loại sự kiện.';
        }

        $locLen = mb_strlen($location, 'UTF-8');
        if ($locLen < 2 || $locLen > 255) {
            $errors['location'] = 'Địa điểm phải từ 2 đến 255 ký tự.';
        }

        if (mb_strlen($desc, 'UTF-8') > 5000) {
            $errors['description'] = 'Mô tả tối đa 5000 ký tự.';
        }
        if (mb_strlen($contact, 'UTF-8') > 500) {
            $errors['contact'] = 'Thông tin liên hệ tối đa 500 ký tự.';
        }

        $start = self::parseTime(Request::post('start_time'));
        $end   = self::parseTime(Request::post('end_time'));

        if (!$start) {
            $errors['start_time'] = 'Thời gian bắt đầu không hợp lệ.';
        } elseif ($isCreate && $start <= new DateTime()) {
            $errors['start_time'] = 'Thời gian bắt đầu phải ở tương lai.';
        }

        if (!$end) {
            $errors['end_time'] = 'Thời gian kết thúc không hợp lệ.';
        } elseif ($start && $end <= $start) {
            $errors['end_time'] = 'Thời gian kết thúc phải sau thời gian bắt đầu.';
        }

        // Thời gian mở / đóng bán vé của cả sự kiện: không bắt buộc
        $saleOpen  = $this->optionalTime('sale_open', 'sale_open', $errors);
        $saleClose = $this->optionalTime('sale_close', 'sale_close', $errors);
        if ($saleOpen && $saleClose && $saleClose <= $saleOpen) {
            $errors['sale_close'] = 'Thời gian đóng bán phải sau thời gian mở bán.';
        }
        if ($end && $saleOpen && $saleOpen >= $end && !isset($errors['sale_open'])) {
            $errors['sale_open'] = 'Thời gian mở bán phải trước khi sự kiện kết thúc.';
        }
        if ($end && $saleClose && $saleClose > $end && !isset($errors['sale_close'])) {
            $errors['sale_close'] = 'Không thể đóng bán sau khi sự kiện đã kết thúc.';
        }

        $cap = filter_var(Request::post('capacity'), FILTER_VALIDATE_INT);
        if ($cap === false || $cap < 1 || $cap > 1000000) {
            $errors['capacity'] = 'Số lượng tối đa phải là số nguyên từ 1 đến 1.000.000.';
        } elseif (!$isCreate && $cap < $registered) {
            $errors['capacity'] = "Đã có $registered người đăng ký, số lượng tối đa không được nhỏ hơn.";
        } elseif (!$isCreate && $cap < $minCapacity) {
            $errors['capacity'] = "Các loại vé đã phát hành tổng cộng $minCapacity vé, số lượng tối đa không được nhỏ hơn.";
        }

        $fmt = static fn(?DateTime $t): ?string => $t ? $t->format('Y-m-d H:i:s') : null;

        return [
            'name'        => $name,
            'location'    => $location,
            'category'    => $category,
            'description' => $desc === '' ? null : $desc,
            'contact'     => $contact === '' ? null : $contact,
            'start'       => $fmt($start),
            'end'         => $fmt($end),
            'saleOpen'    => $fmt($saleOpen),
            'saleClose'   => $fmt($saleClose),
            'capacity'    => $cap === false ? 0 : $cap,
        ];
    }

    // Ô thời gian tùy chọn: để trống -> null; có nhập mà sai định dạng -> ghi lỗi
    private function optionalTime(string $key, string $errorKey, array &$errors): ?DateTime
    {
        $raw = Request::post($key);
        if ($raw === '') {
            return null;
        }
        $time = self::parseTime($raw);
        if (!$time) {
            $errors[$errorKey] = 'Thời gian không hợp lệ.';
        }
        return $time;
    }

    /**
     * Kiểm tra danh sách loại vé (JSON do trình duyệt gửi trong ô "tickets").
     * Mỗi loại vé: name, description, price, quantity, sale_open, sale_close.
     */
    private function validateTickets(?string $eventEnd, int $capacity, array &$errors): array
    {
        $raw = json_decode(Request::post('tickets'), true);
        if (!is_array($raw) || count($raw) < 1 || count($raw) > 20) {
            $errors['tickets'] = 'Cần có từ 1 đến 20 loại vé.';
            return [];
        }

        $tickets = [];
        $names   = [];
        $total   = 0;
        $end     = $eventEnd ? new DateTime($eventEnd) : null;

        foreach (array_values($raw) as $i => $t) {
            $n = $i + 1;
            $t = is_array($t) ? $t : [];
            $text = static fn(string $k): string => isset($t[$k]) && is_scalar($t[$k]) ? trim((string) $t[$k]) : '';

            $name  = $text('name');
            $desc  = $text('description');
            $price = filter_var($text('price'), FILTER_VALIDATE_FLOAT);
            $qty   = filter_var($text('quantity'), FILTER_VALIDATE_INT);

            $len = mb_strlen($name, 'UTF-8');
            if ($len < 1 || $len > 100) {
                $errors['tickets'] = "Loại vé #$n: tên phải từ 1 đến 100 ký tự.";
                return [];
            }
            $key = mb_strtolower($name, 'UTF-8');
            if (isset($names[$key])) {
                $errors['tickets'] = "Loại vé #$n: tên \"$name\" bị trùng.";
                return [];
            }
            $names[$key] = true;

            if (mb_strlen($desc, 'UTF-8') > 1000) {
                $errors['tickets'] = "Loại vé #$n: mô tả tối đa 1000 ký tự.";
                return [];
            }
            if ($price === false || $price < 0 || $price > 1000000000) {
                $errors['tickets'] = "Loại vé #$n: giá vé phải từ 0 đến 1.000.000.000 đ (0 = miễn phí).";
                return [];
            }
            if ($qty === false || $qty < 1 || $qty > 1000000) {
                $errors['tickets'] = "Loại vé #$n: số lượng phải là số nguyên từ 1 trở lên.";
                return [];
            }

            $open  = $text('sale_open') === '' ? null : self::parseTime($text('sale_open'));
            $close = $text('sale_close') === '' ? null : self::parseTime($text('sale_close'));
            if (($text('sale_open') !== '' && !$open) || ($text('sale_close') !== '' && !$close)) {
                $errors['tickets'] = "Loại vé #$n: thời gian bán không hợp lệ.";
                return [];
            }
            if ($open && $close && $close <= $open) {
                $errors['tickets'] = "Loại vé #$n: thời gian đóng bán phải sau thời gian mở bán.";
                return [];
            }
            if ($end && (($open && $open >= $end) || ($close && $close > $end))) {
                $errors['tickets'] = "Loại vé #$n: thời gian bán phải nằm trước khi sự kiện kết thúc.";
                return [];
            }

            $total += $qty;
            $tickets[] = [
                'name'        => $name,
                'description' => $desc === '' ? null : $desc,
                'price'       => number_format((float) $price, 2, '.', ''),
                'quantity'    => $qty,
                'open'        => $open ? $open->format('Y-m-d H:i:s') : null,
                'close'       => $close ? $close->format('Y-m-d H:i:s') : null,
            ];
        }

        if ($capacity > 0 && $total > $capacity) {
            $errors['tickets'] = 'Tổng số vé phát hành (' . number_format($total, 0, ',', '.')
                . ') vượt quá số lượng tối đa của sự kiện (' . number_format($capacity, 0, ',', '.') . ').';
            return [];
        }

        return $tickets;
    }

    /**
     * Tài khoản nhận tiền: chọn tài khoản đã lưu (bank_id) hoặc nhập mới (bank_id = new).
     * Bắt buộc khi có loại vé có thu phí. Trả về ['id' => ?int, 'new' => ?array].
     */
    private function validateBank(bool $required, array &$errors): array
    {
        $choice = Request::post('bank_id');
        $result = ['id' => null, 'new' => null];

        if ($choice === '' ) {
            if ($required) {
                $errors['bank'] = 'Sự kiện có vé thu phí nên cần tài khoản ngân hàng để nhận tiền bán vé.';
            }
            return $result;
        }

        if ($choice !== 'new') {
            $id = filter_var($choice, FILTER_VALIDATE_INT);
            if ($id === false || !$this->events->bankBelongsTo($id, $this->adminId())) {
                $errors['bank'] = 'Tài khoản ngân hàng không hợp lệ.';
                return $result;
            }
            $result['id'] = $id;
            return $result;
        }

        $bank   = Request::post('bank_name');
        $number = preg_replace('/\s+/', '', Request::post('bank_number')) ?? '';
        $holder = mb_strtoupper(Request::post('bank_holder'), 'UTF-8');

        $bankLen = mb_strlen($bank, 'UTF-8');
        if ($bankLen < 2 || $bankLen > 150) {
            $errors['bank_name'] = 'Tên ngân hàng phải từ 2 đến 150 ký tự.';
        }
        if (!preg_match('/^[0-9]{6,20}$/', $number)) {
            $errors['bank_number'] = 'Số tài khoản phải gồm 6 đến 20 chữ số.';
        }
        $holderLen = mb_strlen($holder, 'UTF-8');
        if ($holderLen < 2 || $holderLen > 150) {
            $errors['bank_holder'] = 'Tên chủ tài khoản phải từ 2 đến 150 ký tự.';
        }

        if (!isset($errors['bank_name']) && !isset($errors['bank_number']) && !isset($errors['bank_holder'])) {
            $result['new'] = ['bank' => $bank, 'number' => $number, 'holder' => $holder];
        }
        return $result;
    }
}

// ============================================================
// CONTROLLER: THỐNG KÊ
// ============================================================
/** Dữ liệu cho trang Thống kê. */
class StatisticsController extends BaseController
{
    protected function routes(): array
    {
        return [
            'overview' => ['GET', 'overview'],
        ];
    }

    protected function overview(): void
    {
        $days = Request::getInt('days', 30, 7, 90);
        $stats = new StatisticsModel();

        Response::success('OK', [
            'days'                 => $days,
            'overview'             => $stats->overview(),
            'registrationsByDay'   => $stats->registrationsByDay($days),
            'eventsByMonth'        => $stats->eventsByMonth(5, 3),
            'usersByMonth'         => $stats->usersByMonth(6),
            'topEvents'            => $stats->topEvents(5),
            'eventsByStatus'       => $stats->eventsByStatus(),
            'eventsByApproval'     => $stats->eventsByApproval(),
            'registrationsByStatus' => $stats->registrationsByStatus(),
        ]);
    }
}

// ============================================================
// CONTROLLER: NGƯỜI DÙNG
// ============================================================
/** Quản lý người dùng: danh sách và xóa. */
class UserController extends BaseController
{
    private UserModel $users;

    public function __construct(array $admin)
    {
        parent::__construct($admin);
        $this->users = new UserModel();
    }

    protected function routes(): array
    {
        return [
            'list'   => ['GET', 'listUsers'],
            'events' => ['GET', 'userEvents'],
            'delete' => ['POST', 'deleteUser'],
        ];
    }

    protected function listUsers(): void
    {
        $result = $this->users->paginate(
            Request::get('q'),
            Request::get('role'),
            Request::getInt('page', 1, 1, 100000),
            Request::getInt('perPage', 10, 1, 50)
        );

        $result['items'] = array_map(fn(array $u): array => $this->present($u), $result['items']);
        Response::success('OK', $result);
    }

    // Danh sách sự kiện đã tạo của một người dùng (hộp thoại mở từ cột "Sự kiện đã tạo")
    protected function userEvents(): void
    {
        $id = Request::getInt('id', 0, 0, PHP_INT_MAX);
        $user = $this->users->find($id);
        if ($user === null) {
            throw new ApiException('Không tìm thấy người dùng.', 404);
        }

        Response::success('OK', [
            'user'  => ['ID' => (int) $user['ID'], 'HoTen' => $user['HoTen']],
            'items' => (new EventModel())->byCreator($id),
        ]);
    }

    protected function deleteUser(): void
    {
        $id = Request::postInt('id');
        $user = $this->users->find($id);
        if ($user === null) {
            throw new ApiException('Không tìm thấy người dùng.', 404);
        }

        if ($id === $this->adminId()) {
            throw new ApiException('Bạn không thể xóa chính tài khoản đang đăng nhập.', 409);
        }

        if ($user['VaiTro'] === 'admin' && $this->users->countAdmins() <= 1) {
            throw new ApiException('Hệ thống phải còn ít nhất một quản trị viên.', 409);
        }

        if ($this->users->hasRelatedData($id)) {
            throw new ApiException(
                'Người dùng này đã tạo sự kiện hoặc có vé đăng ký nên không thể xóa.',
                409
            );
        }

        $this->users->delete($id);
        Response::success('Đã xóa người dùng.');
    }

    // Thêm các trường phục vụ giao diện
    private function present(array $u): array
    {
        $u['AvatarUrl'] = Avatar::url($u['AnhDaiDien']);
        $u['Initial']   = Avatar::initial((string) $u['HoTen']);
        $u['IsSelf']    = (int) $u['ID'] === $this->adminId();
        return $u;
    }
}