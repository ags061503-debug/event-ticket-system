<?php
session_start();

$base_url = '/event-ticket-system/';

// Đã đăng nhập thì không cần đăng ký nữa
if (isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'php/pages/Home.php');
    exit();
}

$e = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký tài khoản</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    >
    <link rel="stylesheet" href="<?= $e($base_url) ?>assets/css/Register.css">
</head>
<body>
    <div class="modal-overlay">
        <div class="modal-container">
            <div class="modal-header">
                <h2>Đăng ký tài khoản</h2>
                <button type="button" class="close-btn" aria-label="Đóng">&times;</button>
            </div>

            <div class="modal-body">
                <form
                    id="register-form"
                    action="<?= $e($base_url) ?>php/auth/Process-register.php"
                    method="POST"
                    novalidate
                >
                    <div class="form-group">
                        <input
                            type="text"
                            name="fullname"
                            placeholder="Nhập họ tên"
                            autocomplete="name"
                            maxlength="100"
                            required
                        >
                        <span class="error-message" data-error-for="fullname"></span>
                    </div>

                    <div class="form-group">
                        <input
                            type="email"
                            name="email"
                            placeholder="Nhập email của bạn"
                            autocomplete="email"
                            maxlength="150"
                            required
                        >
                        <span class="error-message" data-error-for="email"></span>
                    </div>

                    <div class="form-group">
                        <input
                            type="tel"
                            name="phone"
                            placeholder="Số điện thoại (không bắt buộc)"
                            autocomplete="tel"
                            inputmode="numeric"
                            maxlength="10"
                        >
                        <span class="error-message" data-error-for="phone"></span>
                    </div>

                    <div class="form-group">
                        <div class="password-group">
                            <input
                                type="password"
                                name="password"
                                placeholder="Nhập mật khẩu (ít nhất 8 ký tự, có chữ và số)"
                                autocomplete="new-password"
                                required
                            >
                            <i class="fa-regular fa-eye-slash toggle-password"></i>
                        </div>
                        <span class="error-message" data-error-for="password"></span>
                    </div>

                    <div class="form-group">
                        <div class="password-group">
                            <input
                                type="password"
                                name="confirm_password"
                                placeholder="Nhập lại mật khẩu"
                                autocomplete="new-password"
                                required
                            >
                            <i class="fa-regular fa-eye-slash toggle-password"></i>
                        </div>
                        <span class="error-message" data-error-for="confirm_password"></span>
                    </div>
                    <div class="form-group">
                        <span class="field-label" id="gender-label">Giới tính</span>
                        <div class="gender-group" role="radiogroup" aria-labelledby="gender-label">
                            <label class="gender-option">
                                <input type="radio" name="gender" value="Nam" required>
                                <span>Nam</span>
                            </label>
                            <label class="gender-option">
                                <input type="radio" name="gender" value="Nữ">
                                <span>Nữ</span>
                            </label>
                            <label class="gender-option">
                                <input type="radio" name="gender" value="Khác">
                                <span>Khác</span>
                            </label>
                        </div>
                        <span class="error-message" data-error-for="gender"></span>
                    </div>

                    <div class="form-group">
                        <label class="field-label" for="birthdate">Ngày sinh</label>
                        <input
                            type="date"
                            id="birthdate"
                            name="birthdate"
                            min="1900-01-01"
                            max="<?= $e(date('Y-m-d')) ?>"
                            autocomplete="bday"
                            required
                        >
                        <span class="error-message" data-error-for="birthdate"></span>
                    </div>
                    <div
                        id="form-message"
                        class="form-message"
                        role="alert"
                        aria-live="polite"
                    ></div>

                    <div class="login-redirect">
                        <span>Đã có tài khoản?</span>
                        <a href="<?= $e($base_url) ?>php/pages/Login.php">Đăng nhập ngay</a>
                    </div>

                    <button type="submit" class="submit-btn">Tiếp tục</button>
                </form>
            </div>
        </div>
    </div>

    <script src="<?= $e($base_url) ?>assets/js/Register.js"></script>
</body>
</html>