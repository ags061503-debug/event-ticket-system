<?php
// LƯU Ý: "<?php" phải nằm ở byte đầu tiên của file, không có dòng trống phía trên,
// nếu không PHP sẽ gửi output sớm và làm hỏng phản hồi JSON.

// Không in lỗi PHP ra phản hồi (sẽ làm JSON bị hỏng). Lỗi được ghi vào error.log.
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

$base_url = '/event-ticket-system/';

function respond(int $status, bool $success, string $message, array $extra = []): void
{
    http_response_code($status);
    echo json_encode(
        array_merge(['success' => $success, 'message' => $message], $extra),
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

// Chỉ nhận POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, false, 'Phương thức không được hỗ trợ.');
}

// Lấy dữ liệu dạng chuỗi (chặn trường hợp bị gửi dạng mảng: fullname[]=...)
function field(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}

$fullname = trim(field('fullname'));
$email    = strtolower(trim(field('email')));
$phone    = trim(field('phone'));
$gender   = field('gender');
$birthdate = trim(field('birthdate'));
$password = field('password');          // không trim mật khẩu
$confirm  = field('confirm_password');

// [BƯỚC 1] Kiểm tra dữ liệu đầu vào (quy tắc phải khớp với Register.js)
$errors = [];

if ($fullname === '') {
    $errors['fullname'] = 'Vui lòng nhập họ tên.';
} elseif (mb_strlen($fullname, 'UTF-8') < 2 || mb_strlen($fullname, 'UTF-8') > 100) {
    $errors['fullname'] = 'Họ tên phải từ 2 đến 100 ký tự.';
}

if ($email === '') {
    $errors['email'] = 'Vui lòng nhập email.';
} elseif (mb_strlen($email, 'UTF-8') > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Email không đúng định dạng.';
}

if ($phone !== '' && !preg_match('/^[0-9]{10}$/', $phone)) {
    $errors['phone'] = 'Số điện thoại phải gồm đúng 10 chữ số.';
}

// Giá trị phải khớp chính xác với ENUM('Nam', 'Nữ', 'Khác') trong database
$allowedGenders = ['Nam', 'Nữ', 'Khác'];
if ($gender === '') {
    $errors['gender'] = 'Vui lòng chọn giới tính.';
} elseif (!in_array($gender, $allowedGenders, true)) {
    $errors['gender'] = 'Giới tính không hợp lệ.';
}

if ($birthdate === '') {
    $errors['birthdate'] = 'Vui lòng chọn ngày sinh.';
} else {
    $tz    = new DateTimeZone('Asia/Ho_Chi_Minh');
    $today = new DateTimeImmutable('today', $tz);
    // "!" đặt giờ về 00:00; so sánh định dạng để loại ngày không tồn tại (vd: 2020-02-30)
    $dob = DateTimeImmutable::createFromFormat('!Y-m-d', $birthdate, $tz);

    if (!$dob || $dob->format('Y-m-d') !== $birthdate) {
        $errors['birthdate'] = 'Ngày sinh không hợp lệ.';
    } elseif ($dob > $today) {
        $errors['birthdate'] = 'Ngày sinh không được ở tương lai.';
    } elseif ($dob < new DateTimeImmutable('1900-01-01', $tz)) {
        $errors['birthdate'] = 'Ngày sinh không hợp lệ.';
    }
}

if ($password === '') {
    $errors['password'] = 'Vui lòng nhập mật khẩu.';
} elseif (strlen($password) < 8) {
    $errors['password'] = 'Mật khẩu phải có ít nhất 8 ký tự.';
} elseif (strlen($password) > 72) {
    // bcrypt chỉ dùng 72 byte đầu, chặn để tránh mật khẩu bị cắt âm thầm
    $errors['password'] = 'Mật khẩu không được dài quá 72 ký tự.';
} elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
    $errors['password'] = 'Mật khẩu phải có cả chữ và số.';
}

if ($confirm === '') {
    $errors['confirm_password'] = 'Vui lòng nhập lại mật khẩu.';
} elseif ($password !== $confirm) {
    $errors['confirm_password'] = 'Mật khẩu nhập lại không khớp.';
}

if ($errors) {
    respond(422, false, 'Vui lòng kiểm tra lại thông tin đã nhập.', ['errors' => $errors]);
}

// Số điện thoại để trống phải lưu NULL (cột SoDienThoai là UNIQUE, nhiều chuỗi '' sẽ bị trùng nhau)
$phoneValue = $phone === '' ? null : $phone;

require_once __DIR__ . '/../config/database.php';

try {
    // [BƯỚC 2] Kiểm tra email / số điện thoại đã tồn tại chưa
    // (với EMULATE_PREPARES = false, không được dùng lặp lại cùng một tên tham số)
    $check = $pdo->prepare(
        'SELECT Email, SoDienThoai
         FROM nguoidung
         WHERE Email = :email OR SoDienThoai = :phone'
    );
    $check->execute(['email' => $email, 'phone' => $phoneValue]);

    $duplicates = [];
    foreach ($check->fetchAll() as $row) {
        if (strtolower((string) $row['Email']) === $email) {
            $duplicates['email'] = 'Email này đã được đăng ký.';
        }
        if ($phoneValue !== null && $row['SoDienThoai'] === $phoneValue) {
            $duplicates['phone'] = 'Số điện thoại này đã được đăng ký.';
        }
    }

    if ($duplicates) {
        respond(409, false, 'Thông tin đã tồn tại trong hệ thống.', ['errors' => $duplicates]);
    }

    // [BƯỚC 3] Lưu tài khoản. Vai trò luôn là 'user', không bao giờ lấy từ client.
    $insert = $pdo->prepare(
        'INSERT INTO nguoidung
            (HoTen, Email, SoDienThoai, GioiTinh, NgaySinh, MatKhau, VaiTro)
         VALUES
            (:hoten, :email, :phone, :gioitinh, :ngaysinh, :matkhau, :vaitro)'
    );
    $insert->execute([
        'hoten'   => $fullname,
        'email'   => $email,
        'phone'   => $phoneValue,
        'gioitinh' => $gender,
        'ngaysinh' => $birthdate,
        'matkhau' => password_hash($password, PASSWORD_DEFAULT),
        'vaitro'  => 'user',
    ]);

    respond(
        201,
        true,
        'Đăng ký thành công. Bạn có thể đăng nhập ngay.',
        ['redirect' => $base_url . 'php/pages/Login.php']
    );
} catch (PDOException $e) {
    // 1062 = trùng khóa UNIQUE (hai người đăng ký cùng lúc, lọt qua bước 2)
    if (isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1062) {
        $key = stripos($e->getMessage(), 'SoDienThoai') !== false ? 'phone' : 'email';
        $msg = $key === 'phone'
            ? 'Số điện thoại này đã được đăng ký.'
            : 'Email này đã được đăng ký.';
        respond(409, false, 'Thông tin đã tồn tại trong hệ thống.', ['errors' => [$key => $msg]]);
    }

    error_log('Register database error: ' . $e->getMessage());
    respond(500, false, 'Có lỗi xảy ra khi đăng ký. Vui lòng thử lại sau.');
}