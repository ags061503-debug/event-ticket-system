document.addEventListener("DOMContentLoaded", function () {
  const loginForm = document.getElementById("login-form");
  const closeButton = document.querySelector(".close-btn");
  const modalOverlay = document.querySelector(".modal-overlay");
  const passwordInput = document.getElementById("password");
  const togglePassword = document.querySelector(".toggle-password");
  const identifierInput = document.getElementById("login-identifier");
  const identifierError = document.getElementById("identifier-error");

  const submitButton = loginForm
    ? loginForm.querySelector("button[type='submit']")
    : null;

  function validateIdentifier() {
    const value = identifierInput.value.trim();

    if (value === "") {
      identifierError.textContent = "Vui lòng nhập email hoặc số điện thoại.";
      return false;
    }

    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const phonePattern = /^[0-9]{10}$/;

    if (value.includes("@")) {
      if (!emailPattern.test(value)) {
        identifierError.textContent = "Email không đúng định dạng.";
        return false;
      }
    } else if (!phonePattern.test(value)) {
      identifierError.textContent =
        "Vui lòng nhập email hợp lệ hoặc số điện thoại gồm 10 chữ số.";
      return false;
    }

    identifierError.textContent = "";
    return true;
  }

  // Chỉ xóa dữ liệu trong ô Mật khẩu và focus vào ô mật khẩu
  function clearPasswordOnly() {
    if (passwordInput) {
      passwordInput.value = "";
      passwordInput.focus();
    }
  }

  if (identifierInput) {
    identifierInput.addEventListener("input", function () {
      validateIdentifier();
    });
  }

  if (togglePassword && passwordInput) {
    togglePassword.addEventListener("click", function () {
      const isPassword = passwordInput.type === "password";

      passwordInput.type = isPassword ? "text" : "password";

      togglePassword.classList.toggle("fa-eye", isPassword);
      togglePassword.classList.toggle("fa-eye-slash", !isPassword);
    });
  }

  if (closeButton && modalOverlay) {
    closeButton.addEventListener("click", function () {
      modalOverlay.style.display = "none";
    });
  }

  if (loginForm) {
    loginForm.addEventListener("submit", function (event) {
      event.preventDefault();

      // Kiểm tra ô tài khoản
      if (!validateIdentifier()) {
        identifierInput.focus();
        return;
      }

      // Kiểm tra ô mật khẩu
      if (passwordInput && passwordInput.value.trim() === "") {
        identifierError.textContent = "Vui lòng nhập mật khẩu.";
        passwordInput.focus();
        return;
      }

      const defaultErrorMessage = "Đăng nhập thất bại. Vui lòng thử lại.";

      // Khóa nút gửi để tránh bấm nhiều lần
      if (submitButton) {
        submitButton.disabled = true;
        submitButton.dataset.originalText = submitButton.textContent;
        submitButton.textContent = "Đang xử lý...";
      }

      function resetSubmitButton() {
        if (submitButton) {
          submitButton.disabled = false;
          submitButton.textContent =
            submitButton.dataset.originalText || "Đăng nhập";
        }
      }

      // Hàm tập trung xử lý khi đăng nhập không thành công
      function handleLoginFailure() {
        identifierError.textContent = defaultErrorMessage;
        clearPasswordOnly(); // Chỉ xóa mật khẩu
        resetSubmitButton();
      }

      // Dùng XMLHttpRequest thuần (không dùng fetch)
      const xhr = new XMLHttpRequest();
      const formData = new FormData(loginForm);

      xhr.open("POST", "/event-ticket-system/php/auth/login.php", true);
      xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");

      xhr.onreadystatechange = function () {
        // Kiểm tra khi yêu cầu đã hoàn tất
        if (xhr.readyState !== 3 + 1) {
          return;
        }

        if (xhr.status === 200) {
          try {
            const response = JSON.parse(xhr.responseText);

            if (response.success && response.redirect) {
              window.location.href = response.redirect;
            } else {
              handleLoginFailure();
            }
          } catch (error) {
            handleLoginFailure();
          }
        } else {
          handleLoginFailure();
        }
      };

      xhr.onerror = function () {
        handleLoginFailure();
      };

      xhr.send(formData);
    });
  }
});
