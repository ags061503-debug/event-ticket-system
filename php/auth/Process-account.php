<?php
// LƯU Ý: "<?php" phải nằm ở byte đầu tiên của file, không có dòng trống phía trên.

// Không in lỗi PHP ra phản hồi (sẽ làm JSON bị hỏng). Lỗi được ghi vào error.log.
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
session_start();

$base_url = '/event-ticket-system/';

const AVATAR_MAX_BYTES = 2 * 1024 * 1024; // 2 MB

function respond(int $status, bool $success, string $message, array $extra = []): void
{
    http_response_code($status);
    echo json_encode(
        array_merge(['success' => $success, 'message' => $message], $extra),
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

// Lấy dữ liệu dạng chuỗi (chặn trường hợp bị gửi dạng mảng)
function field(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}

// Chữ cái đầu tiên trong tên, dùng cho ảnh đại diện mặc định
function avatar_initial(string $name): string
{
    if (preg_match('/\p{L}/u', $name, $m)) {
        return mb_strtoupper($m[0], 'UTF-8');
    }
    return 'U';
}

// Chỉ xóa file có tên đúng dạng do hệ thống tự sinh (tránh xóa nhầm file khác)
function delete_avatar_file(?string $filename, string $dir): void
{
    if ($filename !== null && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename)) {
        $path = $dir . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, false, 'Phương thức không được hỗ trợ.');
}

// Phải đăng nhập
if (!isset($_SESSION['user_id'])) {
    respond(
        401,
        false,
        'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.',
        ['redirect' => $base_url . 'php/pages/Login.php']
    );
}
$userId = (int) $_SESSION['user_id'];

// Dữ liệu gửi lên vượt post_max_size thì PHP bỏ trống toàn bộ $_POST và $_FILES
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    respond(413, false, 'Dữ liệu gửi lên quá lớn. Vui lòng chọn ảnh nhỏ hơn 2 MB.');
}

// Chống CSRF: token trong form phải khớp với token trong session
$token = field('csrf_token');
if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    respond(403, false, 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.');
}

$fullname  = trim(field('fullname'));
$phone     = trim(field('phone'));
$gender    = field('gender');
$birthdate = trim(field('birthdate'));
$removeAvatar = field('remove_avatar') === '1';

// [BƯỚC 1] Kiểm tra dữ liệu (email và vai trò không cho sửa nên không đọc từ client)
$errors = [];

if ($fullname === '') {
    $errors['fullname'] = 'Vui lòng nhập họ tên.';
} elseif (mb_strlen($fullname, 'UTF-8') < 2 || mb_strlen($fullname, 'UTF-8') > 100) {
    $errors['fullname'] = 'Họ tên phải từ 2 đến 100 ký tự.';
}

if ($phone !== '' && !preg_match('/^[0-9]{10}$/', $phone)) {
    $errors['phone'] = 'Số điện thoại phải gồm đúng 10 chữ số.';
}

// Giới tính và ngày sinh được phép để trống (cột trong database cho phép NULL)
if ($gender !== '' && !in_array($gender, ['Nam', 'Nữ', 'Khác'], true)) {
    $errors['gender'] = 'Giới tính không hợp lệ.';
}

if ($birthdate !== '') {
    $tz    = new DateTimeZone('Asia/Ho_Chi_Minh');
    $today = new DateTimeImmutable('today', $tz);
    $dob   = DateTimeImmutable::createFromFormat('!Y-m-d', $birthdate, $tz);

    if (!$dob || $dob->format('Y-m-d') !== $birthdate) {
        $errors['birthdate'] = 'Ngày sinh không hợp lệ.';
    } elseif ($dob > $today) {
        $errors['birthdate'] = 'Ngày sinh không được ở tương lai.';
    } elseif ($dob < new DateTimeImmutable('1900-01-01', $tz)) {
        $errors['birthdate'] = 'Ngày sinh không hợp lệ.';
    }
}

// Kiểm tra ảnh tải lên (nếu có)
$allowedImages = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$newAvatarTmp  = null;
$newAvatarExt  = null;

if (
    isset($_FILES['avatar']) &&
    is_array($_FILES['avatar']) &&
    !is_array($_FILES['avatar']['error']) &&
    $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE
) {
    $file = $_FILES['avatar'];

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        $errors['avatar'] = 'Ảnh quá lớn. Vui lòng chọn ảnh nhỏ hơn 2 MB.';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['avatar'] = 'Không tải được ảnh lên. Vui lòng thử lại.';
    } elseif (!is_uploaded_file($file['tmp_name'])) {
        $errors['avatar'] = 'Tệp ảnh không hợp lệ.';
    } elseif ($file['size'] > AVATAR_MAX_BYTES) {
        $errors['avatar'] = 'Ảnh quá lớn. Vui lòng chọn ảnh nhỏ hơn 2 MB.';
    } else {
        // Kiểm tra nội dung thật của file, không tin vào tên file hay loại file client gửi
        $info = @getimagesize($file['tmp_name']);
        if ($info === false || !isset($allowedImages[$info['mime'] ?? ''])) {
            $errors['avatar'] = 'Chỉ chấp nhận ảnh JPG, PNG hoặc WebP.';
        } else {
            $newAvatarTmp = $file['tmp_name'];
            $newAvatarExt = $allowedImages[$info['mime']];
        }
    }
}

if ($errors) {
    respond(422, false, 'Vui lòng kiểm tra lại thông tin đã nhập.', ['errors' => $errors]);
}

$phoneValue     = $phone === '' ? null : $phone;
$genderValue    = $gender === '' ? null : $gender;
$birthdateValue = $birthdate === '' ? null : $birthdate;

require_once __DIR__ . '/../config/Database.php';

$avatarDir     = dirname(__DIR__, 2) . '/uploads/avatars/';
$newAvatarName = null;

try {
    // [BƯỚC 2] Lấy ảnh hiện tại của tài khoản
    $stmt = $pdo->prepare('SELECT AnhDaiDien FROM nguoidung WHERE ID = :id');
    $stmt->execute(['id' => $userId]);
    $current = $stmt->fetch();

    if (!$current) {
        respond(
            401,
            false,
            'Tài khoản không còn tồn tại. Vui lòng đăng nhập lại.',
            ['redirect' => $base_url . 'php/pages/Login.php']
        );
    }
    $oldAvatar = $current['AnhDaiDien'];

    // [BƯỚC 3] Số điện thoại không được trùng với tài khoản khác
    if ($phoneValue !== null) {
        $dup = $pdo->prepare(
            'SELECT ID FROM nguoidung WHERE SoDienThoai = :phone AND ID <> :id LIMIT 1'
        );
        $dup->execute(['phone' => $phoneValue, 'id' => $userId]);
        if ($dup->fetch()) {
            respond(409, false, 'Số điện thoại đã được sử dụng.', [
                'errors' => ['phone' => 'Số điện thoại này đã được tài khoản khác sử dụng.'],
            ]);
        }
    }

    // [BƯỚC 4] Lưu ảnh mới (tên ngẫu nhiên, đuôi file do server quyết định)
    $avatarValue = $oldAvatar;

    if ($newAvatarTmp !== null) {
        if (!is_dir($avatarDir) && !mkdir($avatarDir, 0755, true) && !is_dir($avatarDir)) {
            error_log('Account: không tạo được thư mục ' . $avatarDir);
            respond(500, false, 'Không lưu được ảnh. Vui lòng thử lại sau.');
        }

        $newAvatarName = bin2hex(random_bytes(16)) . '.' . $newAvatarExt;

        if (!move_uploaded_file($newAvatarTmp, $avatarDir . $newAvatarName)) {
            error_log('Account: không lưu được file ảnh vào ' . $avatarDir);
            respond(500, false, 'Không lưu được ảnh. Vui lòng thử lại sau.');
        }
        $avatarValue = $newAvatarName;
    } elseif ($removeAvatar) {
        $avatarValue = null;
    }

    // [BƯỚC 5] Cập nhật database (NgayCapNhat tự cập nhật nhờ ON UPDATE CURRENT_TIMESTAMP)
    $update = $pdo->prepare(
        'UPDATE nguoidung
         SET HoTen = :hoten,
             SoDienThoai = :phone,
             GioiTinh = :gioitinh,
             NgaySinh = :ngaysinh,
             AnhDaiDien = :anh
         WHERE ID = :id'
    );
    $update->execute([
        'hoten'    => $fullname,
        'phone'    => $phoneValue,
        'gioitinh' => $genderValue,
        'ngaysinh' => $birthdateValue,
        'anh'      => $avatarValue,
        'id'       => $userId,
    ]);

    // Đã lưu thành công thì mới xóa ảnh cũ
    if ($avatarValue !== $oldAvatar) {
        delete_avatar_file($oldAvatar, $avatarDir);
    }

    $_SESSION['user_name'] = $fullname;
    $_SESSION['user_avatar'] = $avatarValue; // header đọc ảnh từ session

    respond(200, true, 'Đã cập nhật thông tin tài khoản.', [
        'user' => [
            'fullname'   => $fullname,
            'phone'      => $phoneValue ?? '',
            'gender'     => $genderValue ?? '',
            'birthdate'  => $birthdateValue ?? '',
            'avatar_url' => $avatarValue !== null
                ? $base_url . 'uploads/avatars/' . $avatarValue
                : '',
            'initial'    => avatar_initial($fullname),
        ],
    ]);
} catch (PDOException $e) {
    // Lưu database lỗi thì xóa ảnh mới vừa ghi để không bị rác
    delete_avatar_file($newAvatarName, $avatarDir);

    // 1062 = trùng khóa UNIQUE (hai người cùng lấy một số điện thoại cùng lúc)
    if (isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1062) {
        respond(409, false, 'Số điện thoại đã được sử dụng.', [
            'errors' => ['phone' => 'Số điện thoại này đã được tài khoản khác sử dụng.'],
        ]);
    }

    error_log('Account update error: ' . $e->getMessage());
    respond(500, false, 'Có lỗi xảy ra khi lưu thông tin. Vui lòng thử lại sau.');
}