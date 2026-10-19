<?php
// Khởi tạo session để lưu trạng thái đăng nhập
session_start();

// Nếu đã đăng nhập rồi thì tự động chuyển hướng vào trang chủ (Chỉnh sửa đường dẫn theo dự án của bạn)
if (isset($_SESSION['user_id'])) {
    header("Location: ../../index.php");
    exit();
}

// Định nghĩa BASE_URL giúp đường dẫn CSS/JS luôn đúng dù chạy trên Live Server hay XAMPP
$base_url = "/event-ticket-system/";
?>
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
    <!-- Sử dụng biến đường dẫn PHP động -->
    <link rel="stylesheet" href="<?php echo $base_url; ?>assets/css/Login.css" />
  </head>
  <body>
    <!-- Overlay phủ mờ nền -->
    <div class="modal-overlay">
      <!-- Hộp thoại Modal chính -->
      <div class="modal-container">
        <!-- Thanh tiêu đề màu xanh -->
        <div class="modal-header">
          <h2>Đăng nhập</h2>
          <button
            class="close-btn"
            aria-label="Đóng"
          >
            &times;
          </button>
        </div>

        <!-- Nội dung Form đăng nhập -->
        <div class="modal-body">
          <!-- Đường dẫn action trỏ trực tiếp đến file xử lý PHP -->
          <form id="login-form" action="<?php echo $base_url; ?>php/auth/login.php" method="POST">
            <!-- Ô nhập Email / Số điện thoại -->
            <div class="form-group">
              <div class="input-group">
                <input
                  type="text"
                  id="login-identifier"
                  name="identifier"
                  placeholder="Nhập email hoặc số điện thoại"
                  required
                />
              </div>
              <span
                id="identifier-error"
                class="error-message"
              ></span>
            </div>

            <!-- Ô nhập Mật khẩu -->
            <div class="form-group">
              <div class="input-group">
                <input
                  type="password"
                  id="password"
                  name="password"
                  placeholder="Nhập mật khẩu"
                  required
                />
                <i class="fa-regular fa-eye-slash input-icon toggle-password"></i>
              </div>
            </div>

            <!-- Nút Tiếp tục -->
            <button
              type="submit"
              class="submit-btn"
            >
              Tiếp tục
            </button>

            <!-- Các liên kết Quên mật khẩu & Đăng ký -->
            <div class="form-footer">
              <div class="forgot-password">
                <a href="#">Quên mật khẩu?</a>
              </div>

              <div class="register-redirect">
                <span>Chưa có tài khoản?</span>
                <a href="Register.php">Tạo tài khoản ngay</a>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
    <!-- Nhúng JS bằng đường dẫn động -->
    <script src="<?php echo $base_url; ?>assets/js/Login.js"></script>
  </body>
</html>