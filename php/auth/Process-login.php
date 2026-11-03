<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

function respond($success, $message, $redirect = null)
{
    $data = [
        'success' => $success,
        'message' => $message
    ];

    if ($redirect !== null) {
        $data['redirect'] = $redirect;
    }

    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    respond(false, 'Phương thức không được hỗ trợ.');
}

$identifier = trim($_POST['identifier'] ?? '');
$password = $_POST['password'] ?? '';

if ($identifier === '' || $password === '') {
    respond(false, 'Vui lòng điền đầy đủ thông tin.');
}

require_once __DIR__ . '/../config/Database.php';

try {
    $stmt = $pdo->prepare(
        'SELECT ID, HoTen, Email, SoDienThoai, MatKhau, VaiTro, AnhDaiDien
         FROM nguoidung
         WHERE Email = :email OR SoDienThoai = :phone
         LIMIT 1'
    );

    $stmt->execute([
        'email' => $identifier,
        'phone' => $identifier
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$user ||
        empty($user['MatKhau']) ||
        !password_verify($password, $user['MatKhau'])
    ) {
        respond(false, 'Thông tin đăng nhập không chính xác.');
    }

    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['ID'];
    $_SESSION['user_name'] = $user['HoTen'];
    $_SESSION['user_email'] = $user['Email'];
    $_SESSION['user_role'] = $user['VaiTro'];
    $_SESSION['user_avatar'] = $user['AnhDaiDien']; // hiển thị trên header

    respond(
        true,
        'Đăng nhập thành công.',
        '/event-ticket-system/php/pages/Home.php'
    );

} catch (PDOException $e) {
    error_log('Login database error: ' . $e->getMessage());

    http_response_code(500);
    respond(false, 'Có lỗi xảy ra khi xử lý đăng nhập.');
}