// Một menu thả xuống (dùng cho cả chọn ngôn ngữ và menu tài khoản)
class Dropdown {
  constructor(root, onOpen) {
    this.root = root;
    this.toggleBtn = root.querySelector(".dropdown__toggle");
    this.menu = root.querySelector(".dropdown__menu");
    this.onOpen = onOpen; // báo cho SiteHeader để đóng các menu khác

    this.init();
  }

  init() {
    if (!this.toggleBtn || !this.menu) return;

    this.toggleBtn.addEventListener("click", (event) => {
      event.stopPropagation();
      this.isOpen() ? this.close() : this.open();
    });
  }

  isOpen() {
    return !this.menu.hidden;
  }

  open() {
    if (this.onOpen) this.onOpen(this);
    this.menu.hidden = false;
    this.root.classList.add("is-open");
    this.toggleBtn.setAttribute("aria-expanded", "true");
  }

  close() {
    this.menu.hidden = true;
    this.root.classList.remove("is-open");
    this.toggleBtn.setAttribute("aria-expanded", "false");
  }

  contains(target) {
    return this.root.contains(target);
  }
}

// Quản lý toàn bộ header: tạo các Dropdown, đóng menu khi bấm ra ngoài hoặc nhấn Esc
class SiteHeader {
  constructor() {
    this.dropdowns = Array.from(
      document.querySelectorAll("[data-dropdown]"),
    ).map((el) => new Dropdown(el, (opened) => this.closeOthers(opened)));

    this.init();
  }

  init() {
    document.addEventListener("click", (event) => {
      this.dropdowns.forEach((dropdown) => {
        if (dropdown.isOpen() && !dropdown.contains(event.target)) {
          dropdown.close();
        }
      });
    });

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape") this.closeAll();
    });
  }

  closeOthers(except) {
    this.dropdowns.forEach((dropdown) => {
      if (dropdown !== except) dropdown.close();
    });
  }

  closeAll() {
    this.dropdowns.forEach((dropdown) => dropdown.close());
  }
}

document.addEventListener("DOMContentLoaded", () => {
  new SiteHeader();
});
