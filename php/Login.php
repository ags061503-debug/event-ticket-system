<!doctype html>
<html lang="vi">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Đăng nhập</title>
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    />
    <link rel="stylesheet" href="../assets/css/Login.css" />
  </head>
  <body>
    <!-- Overlay phủ mờ nền -->
    <div class="modal-overlay">
      <!-- Hộp thoại Modal chính -->
      <div class="modal-container">
        <!-- Thanh tiêu đề màu xanh -->
        <div class="modal-header">
          <h2>Đăng nhập</h2>
          <button class="close-btn" aria-label="Đóng">&times;</button>
        </div>

        <!-- Nội dung Form đăng nhập -->
        <div class="modal-body">
          <form id="login-form">
            <!-- Ô nhập Email / Số điện thoại -->
            <div class="form-group input-group">
              <input
                type="text"
                placeholder="Nhập email hoặc số điện thoại"
                required
              />
              <i class="fa-regular fa-circle-question input-icon"></i>
            </div>

            <!-- Ô nhập Mật khẩu -->
            <div class="form-group input-group">
              <input type="password" placeholder="Nhập mật khẩu" required />
              <i class="fa-regular fa-eye-slash input-icon toggle-password"></i>
            </div>

            <!-- Nút Tiếp tục -->
            <button type="submit" class="submit-btn">Tiếp tục</button>

            <!-- Các liên kết Quên mật khẩu & Đăng ký -->
            <div class="form-footer">
              <div class="forgot-password">
                <a href="#">Quên mật khẩu?</a>
              </div>

              <div class="register-redirect">
                <span>Chưa có tài khoản?</span>
                <a href="../Register.php">Tạo tài khoản ngay</a>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
    <script src="../assets/js/Login.js"></script>
  </body>
</html>
