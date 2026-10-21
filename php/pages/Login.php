<?php
session_start();

$base_url = '/event-ticket-system/';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'index.php');
    exit();
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    >

    <link
        rel="stylesheet"
        href="<?= htmlspecialchars($base_url, ENT_QUOTES, 'UTF-8') ?>assets/css/Login.css"
    >
</head>
<body>
    <div class="modal-overlay">
        <div class="modal-container">
            <div class="modal-header">
                <h2>Đăng nhập</h2>
                <button type="button" class="close-btn" aria-label="Đóng">
                    &times;
                </button>
            </div>

            <div class="modal-body">
                <form
                    id="login-form"
                    action="<?= htmlspecialchars($base_url, ENT_QUOTES, 'UTF-8') ?>php/auth/process-login.php"
                    method="POST"
                >
                    <div class="form-group">
                        <div class="input-group">
                            <input
                                type="text"
                                id="login-identifier"
                                name="identifier"
                                placeholder="Nhập email hoặc số điện thoại"
                                autocomplete="username"
                                required
                            >
                        </div>
                        <span id="identifier-error" class="error-message"></span>
                    </div>

                    <div class="form-group">
                        <div class="input-group">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Nhập mật khẩu"
                                autocomplete="current-password"
                                required
                            >
                            <i class="fa-regular fa-eye-slash input-icon toggle-password"></i>
                        </div>
                    </div>

                    <button type="submit" class="submit-btn">
                        Tiếp tục
                    </button>

                    <div class="form-footer">
                        <div class="forgot-password">
                            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES, 'UTF-8') ?>php/pages/forgot-password.php">
                                Quên mật khẩu?
                            </a>
                        </div>

                        <div class="register-redirect">
                            <span>Chưa có tài khoản?</span>
                            <a href="<?= htmlspecialchars($base_url, ENT_QUOTES, 'UTF-8') ?>php/pages/Register.php">
                                Tạo tài khoản ngay
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="<?= htmlspecialchars($base_url, ENT_QUOTES, 'UTF-8') ?>assets/js/Login.js"></script>
</body>
</html>
