document.addEventListener("DOMContentLoaded", function () {
  const loginForm = document.getElementById("login-form");
  const closeButton = document.querySelector(".close-btn");
  const modalOverlay = document.querySelector(".modal-overlay");
  const passwordInput = document.getElementById("password");
  const togglePassword = document.querySelector(".toggle-password");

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

      const xhr = new XMLHttpRequest();
      const formData = new FormData(loginForm);

      xhr.open("POST", "/event-ticket-system/php/auth/login.php", true);
      xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");

      xhr.onreadystatechange = function () {
        if (xhr.readyState !== 4) {
          return;
        }

        if (xhr.status === 200) {
          try {
            const response = JSON.parse(xhr.responseText);

            alert(response.message || "Đã nhận phản hồi từ máy chủ.");

            if (response.success && response.redirect) {
              window.location.href = response.redirect;
            }
          } catch (error) {
            alert("Phản hồi từ máy chủ không đúng định dạng JSON.");
          }
        } else {
          alert("Đăng nhập thất bại ");
        }
      };

      xhr.onerror = function () {
        alert("Không thể kết nối đến máy chủ.");
      };

      xhr.send(formData);
    });
  }
});
