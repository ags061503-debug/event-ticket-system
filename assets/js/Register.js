class RegisterForm {
  constructor() {
    this.form = document.getElementById("register-form");
    if (!this.form) return;

    // Các ô nhập, lấy theo thuộc tính name (giới tính là nhóm 3 radio nên mỗi mục là một mảng)
    this.fieldNames = [
      "fullname",
      "email",
      "phone",
      "gender",
      "birthdate",
      "password",
      "confirm_password",
    ];
    this.inputs = {};
    this.fieldNames.forEach((name) => {
      this.inputs[name] = Array.from(
        this.form.querySelectorAll(`[name="${name}"]`),
      );
    });

    this.messageBox = document.getElementById("form-message");
    this.submitButton = this.form.querySelector("button[type='submit']");
    this.closeButton = document.querySelector(".close-btn");
    this.modalOverlay = document.querySelector(".modal-overlay");
    this.togglePasswordIcons = this.form.querySelectorAll(".toggle-password");

    this.defaultErrorMessage = "Không thể đăng ký lúc này. Vui lòng thử lại.";
    this.isSubmitting = false;
    this.touched = new Set(); // các ô người dùng đã rời khỏi (để không báo lỗi quá sớm)

    this.init();
  }

  init() {
    // Kiểm tra từng ô: khi rời ô lần đầu, sau đó kiểm tra ngay khi gõ
    this.fieldNames.forEach((name) => {
      this.inputs[name].forEach((input) => {
        if (name === "gender") {
          // Radio: kiểm tra khi người dùng chọn
          input.addEventListener("change", () => {
            this.touched.add(name);
            this.validateField(name);
          });
          return;
        }

        input.addEventListener("blur", () => {
          this.touched.add(name);
          this.validateField(name);
        });

        // Ô ngày: "change" mới ổn định khi chọn từ lịch, "input" khi gõ tay
        const eventName = name === "birthdate" ? "change" : "input";
        input.addEventListener(eventName, () => {
          if (this.touched.has(name)) this.validateField(name);

          // Đổi mật khẩu thì ô nhập lại cũng phải được so khớp lại
          if (name === "password" && this.touched.has("confirm_password")) {
            this.validateField("confirm_password");
          }
        });
      });
    });

    // Ẩn/hiện mật khẩu
    this.togglePasswordIcons.forEach((icon) => {
      icon.addEventListener("click", () => this.togglePasswordVisibility(icon));
    });

    // Đóng modal
    if (this.closeButton && this.modalOverlay) {
      this.closeButton.addEventListener("click", () => {
        this.modalOverlay.style.display = "none";
      });
    }

    // Gửi form
    this.form.addEventListener("submit", (event) => this.handleSubmit(event));
  }

  // ---------- Kiểm tra dữ liệu (quy tắc khớp với process-register.php) ----------

  getValue(name) {
    if (name === "gender") {
      const checked = this.inputs.gender.find((radio) => radio.checked);
      return checked ? checked.value : "";
    }
    return this.inputs[name][0].value;
  }

  getError(name) {
    const value = this.getValue(name);

    switch (name) {
      case "fullname": {
        const v = value.trim();
        if (v === "") return "Vui lòng nhập họ tên.";
        if (v.length < 2 || v.length > 100) {
          return "Họ tên phải từ 2 đến 100 ký tự.";
        }
        return "";
      }

      case "email": {
        const v = value.trim();
        if (v === "") return "Vui lòng nhập email.";
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || v.length > 150) {
          return "Email không đúng định dạng.";
        }
        return "";
      }

      case "phone": {
        const v = value.trim();
        if (v !== "" && !/^[0-9]{10}$/.test(v)) {
          return "Số điện thoại phải gồm đúng 10 chữ số.";
        }
        return "";
      }

      case "gender": {
        if (value === "") return "Vui lòng chọn giới tính.";
        if (!["Nam", "Nữ", "Khác"].includes(value)) {
          return "Giới tính không hợp lệ.";
        }
        return "";
      }

      case "birthdate": {
        const v = value.trim();
        if (v === "") return "Vui lòng chọn ngày sinh.";
        if (!/^\d{4}-\d{2}-\d{2}$/.test(v)) return "Ngày sinh không hợp lệ.";

        const [y, m, d] = v.split("-").map(Number);
        const date = new Date(y, m - 1, d);
        // Loại ngày không tồn tại (vd: 30/02), vì JS tự cuộn sang tháng sau
        if (
          date.getFullYear() !== y ||
          date.getMonth() !== m - 1 ||
          date.getDate() !== d ||
          y < 1900
        ) {
          return "Ngày sinh không hợp lệ.";
        }

        const today = new Date();
        today.setHours(0, 0, 0, 0);
        if (date > today) return "Ngày sinh không được ở tương lai.";
        return "";
      }

      case "password": {
        if (value === "") return "Vui lòng nhập mật khẩu.";
        if (value.length < 8) return "Mật khẩu phải có ít nhất 8 ký tự.";
        if (value.length > 72) return "Mật khẩu không được dài quá 72 ký tự.";
        if (!/[A-Za-z]/.test(value) || !/[0-9]/.test(value)) {
          return "Mật khẩu phải có cả chữ và số.";
        }
        return "";
      }

      case "confirm_password": {
        if (value === "") return "Vui lòng nhập lại mật khẩu.";
        if (value !== this.getValue("password")) {
          return "Mật khẩu nhập lại không khớp.";
        }
        return "";
      }

      default:
        return "";
    }
  }

  validateField(name) {
    const message = this.getError(name);
    this.showFieldError(name, message);
    return message === "";
  }

  // Kiểm tra toàn bộ form, trả về tên ô lỗi đầu tiên (hoặc null nếu hợp lệ)
  validateAll() {
    let firstInvalid = null;

    this.fieldNames.forEach((name) => {
      this.touched.add(name);
      if (!this.validateField(name) && firstInvalid === null) {
        firstInvalid = name;
      }
    });

    return firstInvalid;
  }

  // ---------- Hiển thị ----------

  showFieldError(name, message) {
    const errorSpan = this.form.querySelector(`[data-error-for="${name}"]`);
    if (errorSpan) errorSpan.textContent = message;

    const invalid = message !== "";
    this.inputs[name].forEach((input) => {
      input.classList.toggle("invalid", invalid);
      input.setAttribute("aria-invalid", invalid ? "true" : "false");
    });
  }

  showMessage(message, type) {
    if (!this.messageBox) return;
    this.messageBox.textContent = message;
    this.messageBox.className = message
      ? `form-message ${type}`
      : "form-message";
  }

  setSubmitting(isSubmitting) {
    this.isSubmitting = isSubmitting;
    if (!this.submitButton) return;

    if (isSubmitting) {
      this.submitButton.dataset.originalText = this.submitButton.textContent;
      this.submitButton.disabled = true;
      this.submitButton.textContent = "Đang xử lý...";
    } else {
      this.submitButton.disabled = false;
      this.submitButton.textContent =
        this.submitButton.dataset.originalText || "Tiếp tục";
    }
  }

  togglePasswordVisibility(icon) {
    const input = icon.parentElement.querySelector("input");
    const isPassword = input.type === "password";

    input.type = isPassword ? "text" : "password";
    icon.classList.toggle("fa-eye", isPassword);
    icon.classList.toggle("fa-eye-slash", !isPassword);
  }

  // ---------- Gửi dữ liệu ----------

  handleSubmit(event) {
    event.preventDefault();

    if (this.isSubmitting) return;

    this.showMessage("", "");

    const firstInvalid = this.validateAll();
    if (firstInvalid !== null) {
      this.inputs[firstInvalid][0].focus();
      return;
    }

    this.register();
  }

  register() {
    const xhr = new XMLHttpRequest();
    const formData = new FormData(this.form);
    let handled = false;

    const handleFailure = (message) => {
      if (handled) return;
      handled = true;
      this.showMessage(message || this.defaultErrorMessage, "error");
      this.setSubmitting(false);
    };

    this.setSubmitting(true);

    xhr.open("POST", this.form.action, true);
    xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");

    xhr.onreadystatechange = () => {
      if (xhr.readyState !== XMLHttpRequest.DONE || handled) return;

      // Phản hồi phải là JSON; nếu không thì coi là lỗi hệ thống
      let response;
      try {
        response = JSON.parse(xhr.responseText);
      } catch (error) {
        handleFailure();
        return;
      }

      // Đăng ký thành công -> báo và chuyển sang trang đăng nhập
      if (response.success === true) {
        handled = true;
        this.showMessage(response.message || "Đăng ký thành công.", "success");

        const redirect =
          typeof response.redirect === "string" && response.redirect !== ""
            ? response.redirect
            : null;

        if (redirect) {
          setTimeout(() => {
            window.location.href = redirect;
          }, 1200);
        } else {
          this.setSubmitting(false);
        }
        return;
      }

      // Server báo lỗi theo từng ô (email trùng, dữ liệu sai...)
      const serverErrors = response.errors;
      if (serverErrors && typeof serverErrors === "object") {
        let firstField = null;

        Object.entries(serverErrors).forEach(([name, message]) => {
          if (this.inputs[name]) {
            this.touched.add(name);
            this.showFieldError(name, String(message));
            if (firstField === null) firstField = name;
          }
        });

        if (firstField !== null) {
          handled = true;
          this.setSubmitting(false);
          this.inputs[firstField][0].focus();
          return;
        }
      }

      handleFailure(response.message);
    };

    xhr.onerror = () => handleFailure("Không thể kết nối đến máy chủ.");
    xhr.ontimeout = () =>
      handleFailure("Máy chủ phản hồi quá lâu. Vui lòng thử lại.");
    xhr.timeout = 15000;

    xhr.send(formData);
  }
}

document.addEventListener("DOMContentLoaded", () => {
  new RegisterForm();
});
