<?php
// Bắt buộc khai báo header trả về kết quả dạng JSON
header('Content-Type: application/json; charset=utf-8');
session_start();

// Chỉ tiếp nhận yêu cầu gửi bằng phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Phương thức không được hỗ trợ.'
    ]);
    exit();
}

// Lấy dữ liệu từ FormData gửi lên qua $loginForm
$identifier = isset($_POST['identifier']) ? trim($_POST['identifier']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';

// 1. Kiểm tra dữ liệu đầu vào (Backend validation)
if (empty($identifier) || empty($password)) {
    echo json_encode([
        'success' => false,
        'message' => 'Vui lòng điền đầy đủ thông tin.'
    ]);
    exit();
}

/* 
===================================================================
 [CẦN CƠ SỞ DỮ LIỆU - DATABASE SECTION]
 Đoạn mã dưới đây là nơi bạn sẽ kết nối MySQL khi tạo Database xong.
===================================================================

// --- BƯỚC A: Kết nối Database ---
// require_once '../../config/db.php'; 

// --- BƯỚC B: Truy vấn tài khoản theo Email hoặc SĐT ---
// $stmt = $conn->prepare("SELECT id, name, email, phone, password FROM users WHERE email = ? OR phone = ?");
// $stmt->bind_param("ss", $identifier, $identifier);
// $stmt->execute();
// $result = $stmt->get_result();

// if ($result->num_rows === 1) {
//     $user = $result->fetch_assoc();
//     
//     // --- BƯỚC C: Kiểm tra mật khẩu mã hóa (dùng password_verify) ---
//     if (password_verify($password, $user['password'])) {
//         // Đăng nhập thành công -> Lưu session
//         $_SESSION['user_id'] = $user['id'];
//         $_SESSION['user_name'] = $user['name'];
//         
//         echo json_encode([
//             'success' => true,
//             'redirect' => '/event-ticket-system/index.php'
//         ]);
//         exit();
//     }
// }
===================================================================
*/


// ===================================================================
// DỮ LIỆU GIẢ LẬP (TEST KHI CHƯA CÓ DATABASE)
// ===================================================================
$mock_user = [
    'identifier' => 'admin@gmail.com', // Hoặc số điện thoại: '0123456789'
    'password'   => '123456'
];

if (($identifier === $mock_user['identifier'] || $identifier === '0123456789') && $password === $mock_user['password']) {
    // Đăng nhập thành công
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = "Người dùng Test";

    echo json_encode([
        'success' => true,
        'redirect' => '/event-ticket-system/index.php' // Đường dẫn chuyển hướng sau khi đăng nhập thành công
    ]);
} else {
    // Đăng nhập thất bại
    echo json_encode([
        'success' => false,
        'message' => 'Thông tin đăng nhập không chính xác.'
    ]);
}
exit();