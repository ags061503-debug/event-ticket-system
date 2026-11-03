class AccountPage {
  constructor() {
    this.form = document.getElementById("account-form");
    if (!this.form) return;

    // Các ô thông tin (giới tính là nhóm 3 radio)
    this.inputs = {
      fullname: this.form.elements["fullname"],
      phone: this.form.elements["phone"],
      birthdate: this.form.elements["birthdate"],
      gender: Array.from(this.form.querySelectorAll('[name="gender"]')),
    };

    // Ảnh đại diện: ảnh lớn (nội dung chính), ảnh nhỏ (sidebar) và ảnh trên header.
    // Phần tử nào không có trên trang thì bỏ qua.
    this.avatars = [
      ["user-avatar-lg-img", "user-avatar-lg-initial"],
      ["user-avatar-sm-img", "user-avatar-sm-initial"],
      ["header-avatar-img", "header-avatar-initial"],
    ]
      .map(([imgId, initialId]) => ({
        img: document.getElementById(imgId),
        initial: document.getElementById(initialId),
      }))
      .filter(({ img, initial }) => img && initial);
    this.avatarInput = document.getElementById("avatar-input");
    this.avatarCamera = document.getElementById("avatar-camera");
    this.avatarRemoveBtn = document.getElementById("avatar-remove");
    this.removeAvatarInput = document.getElementById("remove-avatar");

    this.nameDisplay = document.getElementById("user-name-display");
    this.nameDropdown = document.getElementById("user-name-dropdown");

    this.editIcon = document.getElementById("edit-icon");
    this.editBtn = document.getElementById("btn-edit");
    this.cancelBtn = document.getElementById("btn-cancel");
    this.saveBtn = document.getElementById("btn-save");
    this.viewActions = document.getElementById("view-actions");
    this.editActions = document.getElementById("edit-actions");
    this.messageBox = document.getElementById("form-message");

    this.maxAvatarBytes = 2 * 1024 * 1024;
    this.allowedAvatarTypes = ["image/jpeg", "image/png", "image/webp"];
    this.defaultErrorMessage =
      "Không thể lưu thông tin lúc này. Vui lòng thử lại.";

    // Trạng thái
    this.isEditing = false;
    this.isSubmitting = false;
    this.snapshot = null; // giá trị trước khi sửa, dùng để khôi phục khi bấm Hủy
    this.previewUrl = null; // ảnh mới đang xem trước (chưa lưu)
    this.messageTimer = null;

    const savedImg = this.avatars[0].img;
    this.savedAvatarUrl = savedImg.hidden
      ? ""
      : savedImg.getAttribute("src") || "";
    this.savedInitial = this.avatars[0].initial.textContent.trim() || "U";

    this.init();
  }

  init() {
    this.editBtn.addEventListener("click", () => this.enterEdit());
    this.editIcon.addEventListener("click", () => this.enterEdit());
    this.cancelBtn.addEventListener("click", () => this.cancelEdit());
    this.form.addEventListener("submit", (event) => this.handleSubmit(event));

    // Đổi ảnh
    this.avatarCamera.addEventListener("click", () => this.avatarInput.click());
    this.avatarInput.addEventListener("change", () =>
      this.handleAvatarChange(),
    );
    this.avatarRemoveBtn.addEventListener("click", () =>
      this.handleAvatarRemove(),
    );

    // Kiểm tra từng ô khi đang chỉnh sửa
    ["fullname", "phone", "birthdate"].forEach((name) => {
      const input = this.inputs[name];
      input.addEventListener("blur", () => {
        if (this.isEditing) this.validateField(name);
      });
      input.addEventListener(name === "birthdate" ? "change" : "input", () => {
        if (!this.isEditing) return;
        if (input.classList.contains("invalid")) this.validateField(name);
        if (name === "fullname") this.refreshInitials();
      });
    });

    this.inputs.gender.forEach((radio) => {
      radio.addEventListener("change", () => this.validateField("gender"));
    });
  }

  // ---------- Chuyển chế độ xem / chỉnh sửa ----------

  enterEdit() {
    if (this.isEditing) return;

    this.snapshot = {
      fullname: this.inputs.fullname.value,
      phone: this.inputs.phone.value,
      birthdate: this.inputs.birthdate.value,
      gender: this.getGender(),
    };

    this.showMessage("", "");
    this.setEditing(true);
    this.inputs.fullname.focus();
  }

  cancelEdit() {
    if (!this.isEditing || this.isSubmitting) return;

    // Khôi phục giá trị cũ
    this.inputs.fullname.value = this.snapshot.fullname;
    this.inputs.phone.value = this.snapshot.phone;
    this.inputs.birthdate.value = this.snapshot.birthdate;
    this.setGender(this.snapshot.gender);

    this.resetPendingAvatar();
    this.renderAvatar(this.savedAvatarUrl, this.savedInitial);
    this.clearErrors();
    this.showMessage("", "");
    this.setEditing(false);
  }

  setEditing(editing) {
    this.isEditing = editing;
    this.form.classList.toggle("is-editing", editing);

    ["fullname", "phone", "birthdate"].forEach((name) => {
      this.inputs[name].readOnly = !editing;
    });
    this.inputs.gender.forEach((radio) => {
      radio.disabled = !editing;
    });

    this.avatarCamera.hidden = !editing;
    this.viewActions.hidden = editing;
    this.editActions.hidden = !editing;
    this.editIcon.hidden = editing;
    this.updateRemoveButton();
  }

  // ---------- Ảnh đại diện ----------

  handleAvatarChange() {
    const file = this.avatarInput.files && this.avatarInput.files[0];
    this.showFieldError("avatar", "");
    if (!file) return;

    if (!this.allowedAvatarTypes.includes(file.type)) {
      this.avatarInput.value = "";
      this.showFieldError("avatar", "Chỉ chấp nhận ảnh JPG, PNG hoặc WebP.");
      return;
    }

    if (file.size > this.maxAvatarBytes) {
      this.avatarInput.value = "";
      this.showFieldError(
        "avatar",
        "Ảnh quá lớn. Vui lòng chọn ảnh nhỏ hơn 2 MB.",
      );
      return;
    }

    // Xem trước ảnh mới (chưa lưu cho tới khi bấm "Lưu thay đổi")
    if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
    this.previewUrl = URL.createObjectURL(file);
    this.removeAvatarInput.value = "0";
    this.renderAvatar(this.previewUrl, this.currentInitial());
    this.updateRemoveButton();
  }

  handleAvatarRemove() {
    this.showFieldError("avatar", "");
    this.avatarInput.value = "";
    if (this.previewUrl) {
      URL.revokeObjectURL(this.previewUrl);
      this.previewUrl = null;
    }

    // Chỉ cần báo xóa khi đang có ảnh đã lưu trên server
    this.removeAvatarInput.value = this.savedAvatarUrl ? "1" : "0";
    this.renderAvatar("", this.currentInitial());
    this.updateRemoveButton();
  }

  resetPendingAvatar() {
    if (this.previewUrl) {
      URL.revokeObjectURL(this.previewUrl);
      this.previewUrl = null;
    }
    this.avatarInput.value = "";
    this.removeAvatarInput.value = "0";
  }

  // Nút "Xóa ảnh" chỉ hiện khi đang chỉnh sửa và đang có ảnh để xóa
  updateRemoveButton() {
    const hasAvatar =
      Boolean(this.previewUrl) ||
      (Boolean(this.savedAvatarUrl) && this.removeAvatarInput.value !== "1");
    this.avatarRemoveBtn.hidden = !(this.isEditing && hasAvatar);
  }

  // Hiện ảnh nếu có, ngược lại hiện vòng tròn chứa chữ cái đầu
  renderAvatar(url, initial) {
    this.avatars.forEach(({ img, initial: initialEl }) => {
      if (url) {
        img.src = url;
        img.hidden = false;
        initialEl.hidden = true;
      } else {
        img.removeAttribute("src");
        img.hidden = true;
        initialEl.hidden = false;
        initialEl.textContent = initial;
      }
    });
  }

  // Chữ cái đầu tiên trong tên (giống hàm avatar_initial bên PHP)
  getInitial(name) {
    const match = name.match(/\p{L}/u);
    return match ? match[0].toLocaleUpperCase("vi") : "U";
  }

  currentInitial() {
    return this.getInitial(this.inputs.fullname.value) || this.savedInitial;
  }

  // Đang gõ tên mà chưa có ảnh thì chữ cái trên vòng tròn đổi theo
  refreshInitials() {
    const initial = this.currentInitial();
    this.avatars.forEach(({ initial: initialEl }) => {
      if (!initialEl.hidden) initialEl.textContent = initial;
    });
  }

  // ---------- Giá trị ô giới tính ----------

  getGender() {
    const checked = this.inputs.gender.find((radio) => radio.checked);
    return checked ? checked.value : "";
  }

  setGender(value) {
    this.inputs.gender.forEach((radio) => {
      radio.checked = radio.value === value;
    });
  }

  // ---------- Kiểm tra dữ liệu (quy tắc khớp với Process-account.php) ----------

  getError(name) {
    switch (name) {
      case "fullname": {
        const v = this.inputs.fullname.value.trim();
        if (v === "") return "Vui lòng nhập họ tên.";
        if (v.length < 2 || v.length > 100) {
          return "Họ tên phải từ 2 đến 100 ký tự.";
        }
        return "";
      }

      case "phone": {
        const v = this.inputs.phone.value.trim();
        if (v !== "" && !/^[0-9]{10}$/.test(v)) {
          return "Số điện thoại phải gồm đúng 10 chữ số.";
        }
        return "";
      }

      case "gender": {
        const v = this.getGender();
        if (v !== "" && !["Nam", "Nữ", "Khác"].includes(v)) {
          return "Giới tính không hợp lệ.";
        }
        return "";
      }

      case "birthdate": {
        const v = this.inputs.birthdate.value.trim();
        if (v === "") return ""; // được phép để trống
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

      default:
        return "";
    }
  }

  validateField(name) {
    const message = this.getError(name);
    this.showFieldError(name, message);
    return message === "";
  }

  // Trả về tên ô lỗi đầu tiên, hoặc null nếu tất cả hợp lệ
  validateAll() {
    let firstInvalid = null;
    ["fullname", "phone", "gender", "birthdate"].forEach((name) => {
      if (!this.validateField(name) && firstInvalid === null) {
        firstInvalid = name;
      }
    });
    return firstInvalid;
  }

  // ---------- Hiển thị lỗi / thông báo ----------

  showFieldError(name, message) {
    const span = this.form.querySelector(`[data-error-for="${name}"]`);
    if (span) span.textContent = message;

    const target = this.inputs[name];
    if (target && !Array.isArray(target)) {
      target.classList.toggle("invalid", message !== "");
      target.setAttribute("aria-invalid", message !== "" ? "true" : "false");
    }
  }

  clearErrors() {
    ["fullname", "phone", "gender", "birthdate", "avatar"].forEach((name) =>
      this.showFieldError(name, ""),
    );
  }

  showMessage(message, type) {
    if (!this.messageBox) return;
    clearTimeout(this.messageTimer);

    this.messageBox.textContent = message;
    this.messageBox.className = message
      ? `form-message ${type}`
      : "form-message";

    // Thông báo thành công tự ẩn sau vài giây
    if (message && type === "success") {
      this.messageTimer = setTimeout(() => this.showMessage("", ""), 4000);
    }
  }

  setSubmitting(isSubmitting) {
    this.isSubmitting = isSubmitting;
    this.saveBtn.disabled = isSubmitting;
    this.cancelBtn.disabled = isSubmitting;
    this.saveBtn.textContent = isSubmitting ? "Đang lưu..." : "Lưu thay đổi";
  }

  // ---------- Gửi dữ liệu ----------

  handleSubmit(event) {
    event.preventDefault();

    if (!this.isEditing || this.isSubmitting) return;

    this.showMessage("", "");
    this.showFieldError("avatar", "");

    const firstInvalid = this.validateAll();
    if (firstInvalid !== null) {
      const target = this.inputs[firstInvalid];
      (Array.isArray(target) ? target[0] : target).focus();
      return;
    }

    this.save();
  }

  save() {
    const xhr = new XMLHttpRequest();
    const formData = new FormData(this.form); // gồm cả ảnh mới (nếu có) và csrf_token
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

      let response;
      try {
        response = JSON.parse(xhr.responseText);
      } catch (error) {
        handleFailure();
        return;
      }

      // Hết phiên đăng nhập -> về trang đăng nhập
      if (xhr.status === 401 && typeof response.redirect === "string") {
        handled = true;
        window.location.href = response.redirect;
        return;
      }

      if (response.success === true && response.user) {
        handled = true;
        this.applyUser(response.user);
        this.setSubmitting(false);
        this.showMessage(
          response.message || "Đã cập nhật thông tin.",
          "success",
        );
        return;
      }

      // Lỗi theo từng ô (số điện thoại trùng, ảnh sai định dạng...)
      const serverErrors = response.errors;
      if (serverErrors && typeof serverErrors === "object") {
        let firstField = null;

        Object.entries(serverErrors).forEach(([name, message]) => {
          this.showFieldError(name, String(message));
          if (firstField === null && this.inputs[name]) firstField = name;
        });

        if (firstField !== null) {
          handled = true;
          this.setSubmitting(false);
          const target = this.inputs[firstField];
          (Array.isArray(target) ? target[0] : target).focus();
          return;
        }
        if (Object.keys(serverErrors).length > 0) {
          // Lỗi ở ô không có input (vd: ảnh) -> chỉ cần mở khóa nút
          handled = true;
          this.setSubmitting(false);
          return;
        }
      }

      handleFailure(response.message);
    };

    xhr.onerror = () => handleFailure("Không thể kết nối đến máy chủ.");
    xhr.ontimeout = () =>
      handleFailure("Máy chủ phản hồi quá lâu. Vui lòng thử lại.");
    xhr.timeout = 30000; // ảnh tải lên có thể mất lâu hơn

    xhr.send(formData);
  }

  // Cập nhật giao diện bằng dữ liệu server trả về, rồi quay lại chế độ xem
  applyUser(user) {
    this.inputs.fullname.value = user.fullname;
    this.inputs.phone.value = user.phone;
    this.inputs.birthdate.value = user.birthdate;
    this.setGender(user.gender);

    this.nameDisplay.textContent = user.fullname;
    this.nameDropdown.textContent = user.fullname;

    this.savedAvatarUrl = user.avatar_url || "";
    this.savedInitial = user.initial || "U";

    this.resetPendingAvatar();
    this.renderAvatar(this.savedAvatarUrl, this.savedInitial);
    this.clearErrors();
    this.setEditing(false);
  }
}

document.addEventListener("DOMContentLoaded", () => {
  new AccountPage();
});
