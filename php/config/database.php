<?php
// Dùng tên biến riêng ($db...) để file này KHÔNG ghi đè biến của trang gọi nó.
// (Trước đây khai báo $password/$username/$host nên process-login.php và process-register.php
//  bị mất mật khẩu người dùng vừa nhập sau khi require file này.)
$dbHost = 'localhost';
$dbName = 'event_ticket_system';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO(
        "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Khong the ket noi co so du lieu.');
}

unset($dbHost, $dbName, $dbUser, $dbPass);
