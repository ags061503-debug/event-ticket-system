class LoginForm {
  constructor() {
    // 1. Lấy các phần tử HTML từ DOM theo ID và Class
    this.loginForm = document.getElementById("login-form");
    this.closeButton = document.querySelector(".close-btn");
    this.modalOverlay = document.querySelector(".modal-overlay");
    this.passwordInput = document.getElementById("password");
    this.togglePassword = document.querySelector(".toggle-password");
    this.identifierInput = document.getElementById("login-identifier");
    this.identifierError = document.getElementById("identifier-error");

    // Lấy nút submit bên trong form (nếu form tồn tại)
    this.submitButton = this.loginForm
      ? this.loginForm.querySelector("button[type='submit']")
      : null;

    // Biến lưu thông báo lỗi mặc định và cờ chặn gửi trùng
    this.defaultErrorMessage = "Mật khẩu không đúng. Vui lòng thử lại.";
    this.isSubmitting = false;

    this.init(); // Chạy hàm lắng nghe sự kiện
  }

  init() {
    // Khi gõ vào ô email/SĐT -> Gọi hàm kiểm tra dữ liệu real-time
    if (this.identifierInput) {
      this.identifierInput.addEventListener("input", () => {
        this.validateIdentifier();
      });
    }

    // Khi click icon mắt -> Bật/tắt ẩn hiện mật khẩu
    if (this.togglePassword && this.passwordInput) {
      this.togglePassword.addEventListener("click", () => {
        this.togglePasswordVisibility();
      });
    }

    // Khi click nút 'X' -> Đóng Modal
    if (this.closeButton && this.modalOverlay) {
      this.closeButton.addEventListener("click", () => {
        this.closeModal();
      });
    }

    // Khi bấm nút Đăng nhập -> Chặn reload trang và gọi handleSubmit
    if (this.loginForm) {
      this.loginForm.addEventListener("submit", (event) => {
        this.handleSubmit(event);
      });
    }
  }

  validateIdentifier() {
    if (!this.identifierInput || !this.identifierError) return false;

    const value = this.identifierInput.value.trim();

    // Lỗi: Ô trống
    if (value === "") {
      this.identifierError.textContent =
        "Vui lòng nhập email hoặc số điện thoại.";
      return false;
    }

    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/; // Regex kiểm tra Email
    const phonePattern = /^[0-9]{10}$/; // Regex kiểm tra SĐT (đúng 10 số)

    // Nếu có ký tự '@' -> Bắt buộc đúng định dạng Email
    if (value.includes("@")) {
      if (!emailPattern.test(value)) {
        this.identifierError.textContent = "Email không đúng định dạng.";
        return false;
      }
      // Nếu không có '@' -> Bắt buộc đúng 10 chữ số
    } else if (!phonePattern.test(value)) {
      this.identifierError.textContent =
        "Vui lòng nhập email hợp lệ hoặc số điện thoại gồm 10 chữ số.";
      return false;
    }

    // Hợp lệ -> Xóa chữ báo lỗi
    this.identifierError.textContent = "";
    return true;
  }

  togglePasswordVisibility() {
    const isPassword = this.passwordInput.type === "password";

    // Đổi type qua lại giữa "password" và "text"
    this.passwordInput.type = isPassword ? "text" : "password";

    // Đổi icon FontAwesome tương ứng (mắt mở / mắt gạch chéo)
    this.togglePassword.classList.toggle("fa-eye", isPassword);
    this.togglePassword.classList.toggle("fa-eye-slash", !isPassword);
  }

  closeModal() {
    // Ẩn bảng modal bằng CSS display
    this.modalOverlay.style.display = "none";
  }

  clearPassword() {
    // Xóa nội dung ô password và con trỏ chuột nhảy vào lại ô này
    if (this.passwordInput) {
      this.passwordInput.value = "";
      this.passwordInput.focus();
    }
  }

  setSubmitting(isSubmitting) {
    this.isSubmitting = isSubmitting;
    if (!this.submitButton) return;

    if (isSubmitting) {
      // Đang gửi: Khóa nút + đổi chữ thành "Đang xử lý..."
      this.submitButton.dataset.originalText = this.submitButton.textContent;
      this.submitButton.disabled = true;
      this.submitButton.textContent = "Đang xử lý...";
    } else {
      // Xử lý xong: Mở khóa nút + trả lại chữ ban đầu
      this.submitButton.disabled = false;
      this.submitButton.textContent =
        this.submitButton.dataset.originalText || "Đăng nhập";
    }
  }

  handleSubmit(event) {
    event.preventDefault(); // Chặn hành vi submit mặc định của HTML (gây reload)

    if (this.isSubmitting) return; // Nếu đang xử lý API thì không cho submit tiếp

    // Kiểm tra Email/SĐT -> Lỗi thì con trỏ nhảy vào ô đó và dừng
    if (!this.validateIdentifier()) {
      this.identifierInput.focus();
      return;
    }

    // Kiểm tra Password trống -> Báo lỗi và dừng
    if (this.passwordInput && this.passwordInput.value === "") {
      this.identifierError.textContent = "Vui lòng nhập mật khẩu.";
      this.passwordInput.focus();
      return;
    }

    // Dữ liệu hợp lệ -> Bắt đầu gửi AJAX
    this.login();
  }

  login() {
    const xhr = new XMLHttpRequest();
    const formData = new FormData(this.loginForm); // Gom dữ liệu trong form
    let handled = false;

    // Hàm dùng chung khi xảy ra sự cố/đăng nhập thất bại
    const handleFailure = () => {
      if (handled) return;
      handled = true;
      this.identifierError.textContent = this.defaultErrorMessage;
      this.clearPassword(); // Xóa pass
      this.setSubmitting(false); // Mở lại nút submit
    };

    this.setSubmitting(true); // Khóa nút submit

    // Cấu hình request HTTP POST đến file PHP
    xhr.open("POST", this.loginForm.action, true);
    xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");

    // Lắng nghe phản hồi từ Server
    xhr.onreadystatechange = () => {
      if (xhr.readyState !== XMLHttpRequest.DONE || handled) return;

      // Nếu lỗi Server (HTTP Status khác 200)
      if (xhr.status !== 200) {
        handleFailure();
        return;
      }

      try {
        const response = JSON.parse(xhr.responseText);

        // Đăng nhập thành công -> Chuyển hướng trang
        if (
          response.success === true &&
          typeof response.redirect === "string" &&
          response.redirect !== ""
        ) {
          handled = true;
          window.location.href = response.redirect;
          return;
        }

        handleFailure();
      } catch (error) {
        handleFailure(); // Lỗi ép kiểu JSON
      }
    };

    // Xử lý sự cố mạng / quá thời gian (Timeout 15 giây)
    xhr.onerror = handleFailure;
    xhr.ontimeout = handleFailure;
    xhr.timeout = 15000;

    xhr.send(formData); // Gửi dữ liệu đi
  }
}

// Chờ HTML tải xong hoàn toàn mới chạy Class LoginForm
document.addEventListener("DOMContentLoaded", () => {
  new LoginForm();
});
