/* =====================================================
   admin.js - toàn bộ JavaScript của khu vực admin (gộp 8 file)
   Thứ tự: ApiClient, AdminUI, ListManager, Charts, rồi các trang.
   Trang nào chạy do data-page trên .admin-layout quyết định.
   ===================================================== */

// ---------- core/ApiClient ----------
/**
 * Lỗi trả về từ API: mang theo mã HTTP và lỗi theo từng ô (nếu có).
 */
class ApiError extends Error {
  constructor(message, status = 0, fieldErrors = {}) {
    super(message);
    this.name = "ApiError";
    this.status = status;
    this.fieldErrors = fieldErrors; // ví dụ { fullname: "Họ tên không hợp lệ" }
  }
}

/**
 * Gọi API admin bằng XMLHttpRequest.
 * Mọi hàm trả về Promise: resolve(dữ liệu JSON) khi success = true, reject(ApiError) khi lỗi.
 *
 *   api.get("users", "list", { page: 1 }).then(res => ...)
 *   api.post("users", "delete", { id: 5 })
 */
class ApiClient {
  constructor(endpoint, csrfToken) {
    this.endpoint = endpoint;
    this.csrfToken = csrfToken;
  }

  // Lấy địa chỉ API và CSRF token từ thuộc tính data-api-endpoint / data-csrf-token
  // của khung .admin-layout (layout_top.php). Header dùng chung không có chỗ chèn <meta>
  // nên <meta name="api-endpoint"> / <meta name="csrf-token"> chỉ còn là phương án dự phòng.
  static fromMeta() {
    const box = document.querySelector("[data-api-endpoint]");
    const meta = (name) =>
      document.querySelector(`meta[name="${name}"]`)?.getAttribute("content") ||
      "";
    return new ApiClient(
      box?.dataset.apiEndpoint || meta("api-endpoint"),
      box?.dataset.csrfToken || meta("csrf-token"),
    );
  }

  get(resource, action, params = {}) {
    return this.send("GET", resource, action, params);
  }

  post(resource, action, data = {}) {
    return this.send("POST", resource, action, data);
  }

  // Gửi FormData (multipart) - dùng khi có tệp tải lên
  postForm(resource, action, formData) {
    return this.send("POST", resource, action, formData);
  }

  send(method, resource, action, data = {}) {
    return new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      const query = new URLSearchParams({ resource, action });
      const isForm =
        typeof FormData !== "undefined" && data instanceof FormData;
      const fields = new URLSearchParams();

      if (!isForm) {
        Object.entries(data).forEach(([key, value]) => {
          if (value === null || value === undefined || value === "") return;
          (method === "GET" ? query : fields).append(key, value);
        });
      }

      xhr.open(method, `${this.endpoint}?${query.toString()}`, true);
      xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");

      if (method === "POST") {
        // FormData: để trình duyệt tự đặt Content-Type (multipart + boundary)
        if (!isForm) {
          xhr.setRequestHeader(
            "Content-Type",
            "application/x-www-form-urlencoded; charset=UTF-8",
          );
        }
        xhr.setRequestHeader("X-CSRF-Token", this.csrfToken);
      }

      xhr.onreadystatechange = () => {
        if (xhr.readyState !== XMLHttpRequest.DONE) return;

        let response = null;
        try {
          response = JSON.parse(xhr.responseText);
        } catch (error) {
          response = null; // máy chủ trả về không phải JSON (lỗi PHP, mất mạng...)
        }

        // Hết phiên đăng nhập -> về trang đăng nhập
        if (xhr.status === 401 && response && response.redirect) {
          window.location.href = response.redirect;
          return;
        }

        if (
          xhr.status >= 200 &&
          xhr.status < 300 &&
          response &&
          response.success === true
        ) {
          resolve(response);
          return;
        }

        reject(
          new ApiError(
            response && response.message
              ? response.message
              : "Không thể kết nối máy chủ. Vui lòng thử lại.",
            xhr.status,
            (response && response.errors) || {},
          ),
        );
      };

      xhr.send(method === "POST" ? (isForm ? data : fields.toString()) : null);
    });
  }
}

// ---------- core/AdminUI ----------
/**
 * Các tiện ích giao diện dùng chung: định dạng, nhãn trạng thái, thông báo (toast).
 */
class AdminUI {
  // Nhãn hiển thị + màu cho từng giá trị enum trong database
  static LABELS = {
    approval: {
      pending: ["Chờ duyệt", "warning"],
      approved: ["Đã duyệt", "success"],
      rejected: ["Từ chối", "danger"],
    },
    // Giai đoạn của sự kiện: suy ra từ thời gian mở/đóng bán và kết thúc (không lưu trong database)
    phase: {
      upcoming: ["Sắp mở bán", "info"],
      selling: ["Đang bán", "success"],
      closed: ["Đã đóng bán", "muted"],
      ended: ["Đã kết thúc", "muted"],
      cancelled: ["Đã hủy", "danger"],
    },
    registration: {
      confirmed: ["Đã xác nhận", "success"],
      checked_in: ["Đã check-in", "info"],
      cancelled: ["Đã hủy", "danger"],
    },
    role: {
      admin: ["Quản trị viên", "info"],
      user: ["Người dùng", "muted"],
    },
  };

  static escape(value) {
    return String(value ?? "").replace(
      /[&<>"']/g,
      (c) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[c],
    );
  }

  static badge(group, value) {
    const [text, color] = AdminUI.LABELS[group]?.[value] || [value, "muted"];
    return `<span class="badge badge-${color}">${AdminUI.escape(text)}</span>`;
  }

  static label(group, value) {
    return AdminUI.LABELS[group]?.[value]?.[0] || value;
  }

  static number(value) {
    return Number(value || 0).toLocaleString("vi-VN");
  }

  // 150000 -> "150.000 đ"; 0 -> "Miễn phí"
  static money(value) {
    const n = Number(value || 0);
    return n > 0 ? `${n.toLocaleString("vi-VN")} đ` : "Miễn phí";
  }

  static fileSize(bytes) {
    const n = Number(bytes || 0);
    if (n >= 1048576) return `${(n / 1048576).toFixed(1)} MB`;
    return `${Math.max(1, Math.round(n / 1024))} KB`;
  }

  // Loại sự kiện (cột DanhMuc)
  static categoryName(value) {
    return (
      {
        music: "Âm nhạc",
        event: "Sự kiện",
        sport: "Thể thao",
        workshop: "Workshop",
        other: "Khác",
      }[value] ||
      value ||
      "—"
    );
  }

  // Huy hiệu giai đoạn. Sự kiện chưa được duyệt chưa "bán" nên chỉ hiện dấu gạch (trừ khi đã hủy).
  static phaseBadge(ev) {
    if (ev.TrangThai === "cancelled" || ev.TrangThaiDuyet === "approved") {
      return AdminUI.badge("phase", ev.GiaiDoan);
    }
    return '<span class="cell-sub">—</span>';
  }

  // "2026-11-25 19:30:00" -> "25/11/2026 19:30"
  static dateTime(value) {
    const m = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/.exec(value || "");
    return m ? `${m[3]}/${m[2]}/${m[1]} ${m[4]}:${m[5]}` : "";
  }

  static date(value) {
    const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(value || "");
    return m ? `${m[3]}/${m[2]}/${m[1]}` : "";
  }

  static debounce(fn, delay = 300) {
    let timer = null;
    return (...args) => {
      clearTimeout(timer);
      timer = setTimeout(() => fn(...args), delay);
    };
  }

  // Thông báo nhỏ góc màn hình, tự biến mất
  static toast(message, type = "success") {
    const stack = document.getElementById("toast-stack");
    if (!stack) return;

    const el = document.createElement("div");
    el.className = `toast toast-${type}`;
    el.textContent = message;
    stack.appendChild(el);

    setTimeout(() => el.classList.add("toast-hide"), 3200);
    setTimeout(() => el.remove(), 3600);
  }
}

/**
 * Hộp thoại (modal): mở/đóng, bấm nền hoặc phím Esc để đóng.
 * Nút có thuộc tính data-close trong modal cũng sẽ đóng hộp thoại.
 */
class Modal {
  constructor(element) {
    this.element = element;
    this.onKeydown = (event) => {
      if (event.key === "Escape") this.close();
    };

    element.addEventListener("click", (event) => {
      if (event.target === element || event.target.closest("[data-close]")) {
        this.close();
      }
    });
  }

  open() {
    this.element.hidden = false;
    document.addEventListener("keydown", this.onKeydown);
    const first = this.element.querySelector(
      "input:not([type=hidden]):not([disabled]), select, textarea",
    );
    if (first) first.focus();
  }

  close() {
    this.element.hidden = true;
    document.removeEventListener("keydown", this.onKeydown);
  }
}

/**
 * Thanh phân trang. onChange(page) được gọi khi bấm số trang.
 */
class Pagination {
  constructor(container, onChange) {
    this.container = container;
    this.onChange = onChange;

    container.addEventListener("click", (event) => {
      const btn = event.target.closest("button[data-page]");
      if (btn && !btn.disabled) this.onChange(Number(btn.dataset.page));
    });
  }

  render(page, totalPages) {
    if (totalPages <= 1) {
      this.container.innerHTML = "";
      return;
    }

    // Hiển thị tối đa 5 số trang quanh trang hiện tại
    const start = Math.max(1, Math.min(page - 2, totalPages - 4));
    const end = Math.min(totalPages, start + 4);
    const button = (label, target, { active = false, disabled = false } = {}) =>
      `<button type="button" class="page-btn${active ? " active" : ""}" data-page="${target}"${disabled ? " disabled" : ""}>${label}</button>`;

    let html = button("&laquo;", page - 1, { disabled: page === 1 });
    for (let p = start; p <= end; p++) {
      html += button(p, p, { active: p === page });
    }
    html += button("&raquo;", page + 1, { disabled: page === totalPages });

    this.container.innerHTML = html;
  }
}

// ---------- core/ListManager ----------
/**
 * Lớp cha cho các trang dạng "bảng dữ liệu": tìm kiếm, lọc, phân trang, tải bằng XMLHttpRequest.
 * Lớp con (UserManager, EventManager) chỉ cần khai báo:
 *   - resource            : tên tài nguyên API ("users", "events")
 *   - filterElements()    : các ô lọc (select) ngoài ô tìm kiếm
 *   - renderRow(item)     : trả về HTML của một dòng
 *   - handleAction(name, id, element) : xử lý nút trong dòng (data-action / data-id)
 */
class ListManager {
  constructor(api, resource, columnCount) {
    this.api = api;
    this.resource = resource;
    this.columnCount = columnCount;

    this.body = document.getElementById("list-body");
    this.summary = document.getElementById("list-summary");
    this.searchInput = document.getElementById("search-input");
    this.pagination = new Pagination(
      document.getElementById("pagination"),
      (page) => this.load(page),
    );

    this.page = 1;
    this.perPage = 10;
    this.items = new Map(); // id -> dữ liệu dòng, dùng khi mở form sửa
    this.requestId = 0; // bỏ qua phản hồi cũ nếu người dùng gõ tìm kiếm liên tục
  }

  init() {
    this.searchInput.addEventListener(
      "input",
      AdminUI.debounce(() => this.load(1), 300),
    );
    this.filterElements().forEach((el) =>
      el.addEventListener("change", () => this.load(1)),
    );

    // Ủy quyền sự kiện: một listener cho mọi nút trong bảng
    this.body.addEventListener("click", (event) => {
      const el = event.target.closest("[data-action]");
      if (el && !el.disabled)
        this.handleAction(el.dataset.action, Number(el.dataset.id), el);
    });

    this.load(1);
  }

  // ---- Các hàm lớp con ghi đè ----
  filterElements() {
    return [];
  }
  renderRow(item) {
    throw new Error("renderRow() chưa được cài đặt");
  }
  handleAction(action, id, element) {}
  filterParams() {
    return {};
  }

  load(page = this.page) {
    const current = ++this.requestId;

    // Lần tải đầu: hiện thông báo. Các lần sau: giữ dữ liệu cũ, chỉ làm mờ để bảng không bị nhấp nháy
    if (this.items.size === 0) this.showMessage("Đang tải dữ liệu...");
    this.body.classList.add("is-loading");

    return this.api
      .get(this.resource, "list", {
        page,
        perPage: this.perPage,
        q: this.searchInput.value.trim(),
        ...this.filterParams(),
      })
      .then((res) => {
        if (current !== this.requestId) return;
        this.body.classList.remove("is-loading");

        // Xóa dòng cuối của trang cuối -> lùi về trang trước
        if (res.items.length === 0 && res.total > 0 && page > 1) {
          return this.load(res.totalPages);
        }

        this.page = res.page;
        this.items = new Map(res.items.map((item) => [Number(item.ID), item]));

        if (res.items.length === 0) {
          this.showMessage("Không có dữ liệu phù hợp.");
        } else {
          this.body.innerHTML = res.items
            .map((item) => this.renderRow(item))
            .join("");
        }

        const from = res.total === 0 ? 0 : (res.page - 1) * res.perPage + 1;
        this.summary.textContent = `${from}–${from + res.items.length - (res.total ? 1 : 0)} / ${AdminUI.number(res.total)}`;
        this.pagination.render(res.page, res.totalPages);
      })
      .catch((error) => {
        if (current !== this.requestId) return;
        this.body.classList.remove("is-loading");
        this.showMessage(error.message);
      });
  }

  showMessage(text) {
    this.body.innerHTML = `<tr><td colspan="${this.columnCount}" class="table-empty">${AdminUI.escape(text)}</td></tr>`;
  }

  // Chạy một thao tác POST, báo kết quả bằng toast rồi tải lại bảng
  runAction(resource, action, data, button) {
    if (button) button.disabled = true;

    return this.api
      .post(resource, action, data)
      .then((res) => {
        AdminUI.toast(res.message, "success");
        return this.load(this.page);
      })
      .catch((error) => {
        AdminUI.toast(error.message, "error");
        if (button) button.disabled = false;
      });
  }
}

/**
 * Lớp cha cho form trong hộp thoại: hiển thị lỗi từng ô, khóa nút khi đang gửi.
 */
class FormModal {
  constructor(modalId, formId, saveButtonId) {
    this.modal = new Modal(document.getElementById(modalId));
    this.form = document.getElementById(formId);
    this.saveButton = document.getElementById(saveButtonId);
    this.saveLabel = this.saveButton.textContent;
    this.submitting = false;
  }

  clearErrors() {
    this.form
      .querySelectorAll("[data-error]")
      .forEach((el) => (el.textContent = ""));
    this.form
      .querySelectorAll(".input.invalid")
      .forEach((el) => el.classList.remove("invalid"));
  }

  showErrors(fieldErrors) {
    Object.entries(fieldErrors).forEach(([field, message]) => {
      const slot = this.form.querySelector(`[data-error="${field}"]`);
      if (slot) slot.textContent = message;
      const input = this.form.elements[field];
      if (input && input.classList) input.classList.add("invalid");
    });
  }

  setSubmitting(state) {
    this.submitting = state;
    this.saveButton.disabled = state;
    this.saveButton.textContent = state ? "Đang lưu..." : this.saveLabel;
  }

  // Gửi form qua API; thành công -> đóng modal và gọi onSuccess
  submit(api, resource, action, onSuccess) {
    if (this.submitting) return;
    this.clearErrors();
    this.setSubmitting(true);

    const data = {};
    new FormData(this.form).forEach((value, key) => (data[key] = value));

    api
      .post(resource, action, data)
      .then((res) => {
        this.modal.close();
        AdminUI.toast(res.message, "success");
        onSuccess(res);
      })
      .catch((error) => {
        this.showErrors(error.fieldErrors || {});
        if (!Object.keys(error.fieldErrors || {}).length)
          AdminUI.toast(error.message, "error");
      })
      .finally(() => this.setSubmitting(false));
  }
}

// ---------- core/Charts ----------
/**
 * Vẽ biểu đồ bằng SVG thuần (không cần thư viện ngoài).
 * Dữ liệu: mảng { label, value }.
 */
class Charts {
  static COLORS = [
    "#e66f8a",
    "#30415c",
    "#6b8d7c",
    "#f2b85b",
    "#7c9bd1",
    "#b58fd6",
  ];

  // Làm tròn trục Y lên số "đẹp" (5, 10, 20, 50...)
  static niceMax(max) {
    if (max <= 5) return 5;
    const pow = Math.pow(10, Math.floor(Math.log10(max)));
    const n = max / pow;
    return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10) * pow;
  }

  static frame(container, width, height, inner) {
    container.innerHTML = `<svg viewBox="0 0 ${width} ${height}" preserveAspectRatio="xMidYMid meet" role="img">${inner}</svg>`;
  }

  // Lưới ngang + nhãn trục Y; trả về hàm đổi giá trị -> tọa độ y
  static grid(pad, width, height, top) {
    const plotH = height - pad.bottom - top;
    let html = "";
    for (let i = 0; i <= 4; i++) {
      const y = top + (plotH * i) / 4;
      html += `<line x1="${pad.left}" x2="${width - pad.right}" y1="${y}" y2="${y}" class="chart-grid"/>`;
      html += `<text x="${pad.left - 8}" y="${y + 4}" text-anchor="end" class="chart-text" data-yi="${i}"></text>`;
    }
    return html;
  }

  static yLabels(html, yMax) {
    return html.replace(
      /data-yi="(\d)"><\/text>/g,
      (m, i) =>
        `>${AdminUI.number(Math.round((yMax * (4 - Number(i))) / 4))}</text>`,
    );
  }

  static labelEvery(count) {
    return Math.max(1, Math.ceil(count / 8)); // tối đa ~8 nhãn trục X cho khỏi chồng chữ
  }

  static empty(container, text = "Chưa có dữ liệu") {
    container.innerHTML = `<p class="chart-empty">${AdminUI.escape(text)}</p>`;
  }

  // Biểu đồ cột
  static bar(container, data, color = Charts.COLORS[0]) {
    if (!data.length || data.every((d) => d.value === 0))
      return Charts.empty(container);

    const W = 640,
      H = 260,
      pad = { left: 44, right: 12, bottom: 30 },
      top = 12;
    const yMax = Charts.niceMax(Math.max(...data.map((d) => d.value)));
    const plotW = W - pad.left - pad.right,
      plotH = H - pad.bottom - top;
    const slot = plotW / data.length,
      barW = Math.min(36, slot * 0.6);
    const every = Charts.labelEvery(data.length);

    let svg = Charts.grid(pad, W, H, top);
    data.forEach((d, i) => {
      const h = (d.value / yMax) * plotH;
      const x = pad.left + slot * i + (slot - barW) / 2;
      svg += `<rect x="${x}" y="${top + plotH - h}" width="${barW}" height="${h}" rx="3" fill="${color}"><title>${AdminUI.escape(d.label)}: ${d.value}</title></rect>`;
      if (i % every === 0) {
        svg += `<text x="${x + barW / 2}" y="${H - 10}" text-anchor="middle" class="chart-text">${AdminUI.escape(d.label)}</text>`;
      }
    });

    Charts.frame(container, W, H, Charts.yLabels(svg, yMax));
  }

  // Biểu đồ đường (có tô vùng bên dưới)
  static line(container, data, color = Charts.COLORS[0]) {
    if (!data.length || data.every((d) => d.value === 0))
      return Charts.empty(container);

    const W = 640,
      H = 260,
      pad = { left: 44, right: 16, bottom: 30 },
      top = 12;
    const yMax = Charts.niceMax(Math.max(...data.map((d) => d.value)));
    const plotW = W - pad.left - pad.right,
      plotH = H - pad.bottom - top;
    const stepX = data.length > 1 ? plotW / (data.length - 1) : 0;
    const every = Charts.labelEvery(data.length);
    const point = (d, i) => [
      pad.left + stepX * i,
      top + plotH - (d.value / yMax) * plotH,
    ];

    const coords = data.map(point);
    const path = coords
      .map(([x, y], i) => `${i ? "L" : "M"}${x.toFixed(1)},${y.toFixed(1)}`)
      .join(" ");
    const base = top + plotH;

    let svg = Charts.grid(pad, W, H, top);
    svg += `<path d="${path} L${coords[coords.length - 1][0]},${base} L${coords[0][0]},${base} Z" fill="${color}" opacity="0.12"/>`;
    svg += `<path d="${path}" fill="none" stroke="${color}" stroke-width="2.5" stroke-linejoin="round"/>`;
    data.forEach((d, i) => {
      const [x, y] = coords[i];
      svg += `<circle cx="${x}" cy="${y}" r="3.5" fill="#fff" stroke="${color}" stroke-width="2"><title>${AdminUI.escape(d.label)}: ${d.value}</title></circle>`;
      if (i % every === 0) {
        svg += `<text x="${x}" y="${H - 10}" text-anchor="middle" class="chart-text">${AdminUI.escape(d.label)}</text>`;
      }
    });

    Charts.frame(container, W, H, Charts.yLabels(svg, yMax));
  }

  // Biểu đồ tròn dạng donut + chú thích. items: [{ label, value }]
  static donut(container, items) {
    const total = items.reduce((sum, i) => sum + i.value, 0);
    if (total === 0) return Charts.empty(container);

    const R = 52,
      C = 2 * Math.PI * R;
    let offset = 0;
    let rings = "";
    items.forEach((item, i) => {
      if (item.value === 0) return;
      const len = (item.value / total) * C;
      rings += `<circle cx="70" cy="70" r="${R}" fill="none" stroke="${Charts.COLORS[i % Charts.COLORS.length]}" stroke-width="22" stroke-dasharray="${len} ${C - len}" stroke-dashoffset="${-offset}" transform="rotate(-90 70 70)"><title>${AdminUI.escape(item.label)}: ${item.value}</title></circle>`;
      offset += len;
    });

    const legend = items
      .map(
        (item, i) =>
          `<li><span class="dot" style="background:${Charts.COLORS[i % Charts.COLORS.length]}"></span>${AdminUI.escape(item.label)}<strong>${AdminUI.number(item.value)}</strong></li>`,
      )
      .join("");

    container.innerHTML = `<div class="donut"><svg viewBox="0 0 140 140" role="img">${rings}<text x="70" y="66" text-anchor="middle" class="donut-total">${AdminUI.number(total)}</text><text x="70" y="84" text-anchor="middle" class="chart-text">tổng</text></svg><ul class="legend">${legend}</ul></div>`;
  }
}

// ---------- DashboardPage ----------
/**
 * Trang Dashboard: thẻ số liệu, biểu đồ 14 ngày, sự kiện chờ duyệt, sự kiện và đăng ký gần đây.
 */
class DashboardPage {
  constructor(api) {
    this.api = api;
    this.errorBox = document.getElementById("page-error");
    this.pendingList = document.getElementById("pending-list");
    this.recentEvents = document.getElementById("recent-events");
    this.recentRegistrations = document.getElementById("recent-registrations");
    this.chart = document.getElementById("chart-registrations");
  }

  init() {
    this.load();
  }

  load() {
    return this.api
      .get("dashboard", "summary")
      .then((data) => this.render(data))
      .catch((error) => {
        this.errorBox.textContent = error.message;
        this.errorBox.hidden = false;
      });
  }

  render(data) {
    const o = data.overview;
    const notes = {
      users: `${o.admins} quản trị viên`,
      events: `${o.upcomingEvents} sắp diễn ra`,
      registrations: `${o.checkedIn} đã check-in`,
      pendingEvents:
        o.pendingEvents > 0 ? "Cần xử lý" : "Không có việc tồn đọng",
    };

    Object.keys(notes).forEach((key) => {
      document.querySelector(`[data-stat="${key}"]`).textContent =
        AdminUI.number(o[key]);
      document.querySelector(`[data-note="${key}"]`).textContent = notes[key];
    });

    Charts.bar(this.chart, data.registrationsByDay);
    this.renderPending(data.pendingEvents);

    this.recentEvents.innerHTML = data.recentEvents.length
      ? data.recentEvents.map((ev) => this.eventRow(ev)).join("")
      : this.emptyRow(6, "Chưa có sự kiện nào.");

    this.recentRegistrations.innerHTML = data.recentRegistrations.length
      ? data.recentRegistrations.map((r) => this.registrationRow(r)).join("")
      : this.emptyRow(5, "Chưa có đăng ký nào.");
  }

  // Duyệt phải xem giấy phép trước nên Dashboard chỉ dẫn sang trang sự kiện (tự mở hộp thoại chi tiết)
  renderPending(events) {
    const e = AdminUI.escape;
    if (!events.length) {
      this.pendingList.innerHTML =
        '<p class="chart-empty">Không có sự kiện nào chờ duyệt.</p>';
      return;
    }

    this.pendingList.innerHTML = events
      .map(
        (ev) => `
        <div class="mini-item">
          <div>
            <div class="cell-title">${e(ev.TenSuKien)}</div>
            <div class="cell-sub">${e(ev.NguoiTao)} · ${AdminUI.dateTime(ev.ThoiGianBatDau)}</div>
          </div>
          <div class="mini-actions">
            <a class="btn btn-sm btn-primary" href="events_admin.php?open=${Number(ev.ID)}">Xem xét</a>
          </div>
        </div>`,
      )
      .join("");
  }

  eventRow(ev) {
    return `
      <tr>
        <td>#${ev.ID}</td>
        <td>${AdminUI.escape(ev.TenSuKien)}</td>
        <td>${AdminUI.dateTime(ev.ThoiGianBatDau)}</td>
        <td>${AdminUI.number(ev.DaDangKy)} / ${AdminUI.number(ev.SoLuongToiDa)}</td>
        <td>${AdminUI.badge("approval", ev.TrangThaiDuyet)}</td>
        <td>${AdminUI.phaseBadge(ev)}</td>
      </tr>`;
  }

  registrationRow(r) {
    return `
      <tr>
        <td>${AdminUI.escape(r.MaVe)}</td>
        <td>${AdminUI.escape(r.HoTen)}</td>
        <td>${AdminUI.escape(r.TenSuKien)}</td>
        <td>${AdminUI.dateTime(r.NgayDangKy)}</td>
        <td>${AdminUI.badge("registration", r.TrangThai)}</td>
      </tr>`;
  }

  emptyRow(columns, text) {
    return `<tr><td colspan="${columns}" class="table-empty">${text}</td></tr>`;
  }
}

// ---------- EventManager ----------
/**
 * Trang Quản lý sự kiện: bảng + tìm kiếm + lọc + xem chi tiết + duyệt/từ chối (có lý do)
 * + sửa + hủy/mở lại + xóa. Tạo mới ở trang Creat_events.php.
 */
class EventManager extends ListManager {
  constructor(api) {
    super(api, "events", 8);
    this.approvalFilter = document.getElementById("filter-approval");
    this.statusFilter = document.getElementById("filter-status");

    this.editor = new EventFormModal();
    this.rejecter = new RejectModal();
    this.detail = new EventDetailModal({
      onApprove: (ev) => this.approve(ev.ID),
      onReject: (ev) => this.reject(ev),
    });
  }

  filterElements() {
    return [this.approvalFilter, this.statusFilter];
  }

  filterParams() {
    return {
      approval: this.approvalFilter.value,
      status: this.statusFilter.value,
    };
  }

  init() {
    super.init();

    // events_admin.php?open=12 (từ Dashboard) -> mở thẳng hộp thoại chi tiết của sự kiện đó
    const openId = Number(
      new URLSearchParams(window.location.search).get("open"),
    );
    if (openId > 0) this.openDetail(openId);
  }

  renderRow(ev) {
    const e = AdminUI.escape;
    const full = Number(ev.DaDangKy) >= Number(ev.SoLuongToiDa);
    const percent = Math.min(
      100,
      Math.round((ev.DaDangKy / ev.SoLuongToiDa) * 100),
    );
    const cancelled = ev.TrangThai === "cancelled";

    const thumb = ev.AnhBiaUrl
      ? `<img class="event-thumb event-link" src="${e(ev.AnhBiaUrl)}" alt="" data-action="view" data-id="${ev.ID}" title="Xem chi tiết">`
      : `<div class="event-thumb event-thumb--empty event-link" data-action="view" data-id="${ev.ID}" title="Xem chi tiết">${e(String(ev.TenSuKien).charAt(0).toUpperCase())}</div>`;

    // Cột "Duyệt": chờ duyệt thì hiện 2 nút; đã duyệt / đã từ chối thì chỉ hiện nhãn trạng thái
    const approval =
      ev.TrangThaiDuyet === "pending"
        ? `<div class="row-actions row-actions--start">
             <button type="button" class="btn btn-sm btn-success" data-action="approve" data-id="${ev.ID}">Duyệt</button>
             <button type="button" class="btn btn-sm btn-danger" data-action="reject" data-id="${ev.ID}">Từ chối</button>
           </div>`
        : AdminUI.badge("approval", ev.TrangThaiDuyet);

    const buttons = [];
    buttons.push(
      `<button type="button" class="btn btn-sm btn-light" data-action="edit" data-id="${ev.ID}">Sửa</button>`,
    );
    buttons.push(
      cancelled
        ? `<button type="button" class="btn btn-sm btn-light" data-action="reopen" data-id="${ev.ID}">Mở lại</button>`
        : `<button type="button" class="btn btn-sm btn-light" data-action="cancel" data-id="${ev.ID}">Hủy</button>`,
    );
    buttons.push(
      `<button type="button" class="btn btn-sm btn-danger" data-action="delete" data-id="${ev.ID}">Xóa</button>`,
    );

    return `
      <tr>
        <td>#${ev.ID}</td>
        <td>
          <div class="event-cell">
            ${thumb}
            <div>
              <div class="cell-title event-link" data-action="view" data-id="${ev.ID}" title="Xem chi tiết">${e(ev.TenSuKien)}</div>
              <div class="cell-sub">${e(AdminUI.categoryName(ev.DanhMuc))} · ${e(ev.DiaDiem)}</div>
            </div>
          </div>
        </td>
        <td>
          <div>${AdminUI.dateTime(ev.ThoiGianBatDau)}</div>
          <div class="cell-sub">đến ${AdminUI.dateTime(ev.ThoiGianKetThuc)}</div>
        </td>
        <td>${e(ev.NguoiTao)}</td>
        <td>
          <div class="cell-title">${AdminUI.number(ev.DaDangKy)} / ${AdminUI.number(ev.SoLuongToiDa)}</div>
          <div class="progress"><div class="progress-bar${full ? " full" : ""}" style="width:${percent}%"></div></div>
        </td>
        <td>${approval}</td>
        <td>${AdminUI.phaseBadge(ev)}</td>
        <td class="col-actions"><div class="row-actions">${buttons.join("")}</div></td>
      </tr>`;
  }

  handleAction(action, id, element) {
    const ev = this.items.get(id);
    if (!ev) return;

    switch (action) {
      case "view":
        this.openDetail(id);
        break;
      case "approve":
        this.approve(id, element);
        break;
      case "reject":
        this.reject(ev);
        break;
      case "edit":
        this.api
          .get("events", "detail", { id })
          .then((res) =>
            this.editor.open(res.event, this.api, () => this.load(this.page)),
          )
          .catch((error) => AdminUI.toast(error.message, "error"));
        break;
      case "cancel":
        if (
          window.confirm(
            `Hủy sự kiện "${ev.TenSuKien}"?\nVé đã bán không bị xóa; bạn có thể mở lại sau.`,
          )
        ) {
          this.runAction(
            "events",
            "status",
            { id, status: "cancelled" },
            element,
          );
        }
        break;
      case "reopen":
        this.runAction("events", "status", { id, status: "active" }, element);
        break;
      case "delete":
        if (
          window.confirm(
            `Xóa sự kiện "${ev.TenSuKien}"?\nẢnh, giấy phép và loại vé của sự kiện cũng bị xóa. Không thể hoàn tác.`,
          )
        ) {
          this.runAction("events", "delete", { id }, element);
        }
        break;
    }
  }

  openDetail(id) {
    return this.api
      .get("events", "detail", { id })
      .then((res) => this.detail.open(res.event))
      .catch((error) => AdminUI.toast(error.message, "error"));
  }

  approve(id, button) {
    return this.runAction(
      "events",
      "review",
      { id, decision: "approved" },
      button,
    ).then(() => this.detail.close());
  }

  reject(ev) {
    this.rejecter.open(ev, this.api, () => {
      this.detail.close();
      this.load(this.page);
    });
  }
}

/** Hộp thoại xem chi tiết: ảnh, thông tin, vé, tài khoản nhận tiền, giấy phép, lịch sử duyệt. */
class EventDetailModal {
  constructor({ onApprove, onReject }) {
    this.modal = new Modal(document.getElementById("detail-modal"));
    this.title = document.getElementById("detail-title");
    this.body = document.getElementById("detail-body");
    this.actions = document.getElementById("detail-actions");
    this.onApprove = onApprove;
    this.onReject = onReject;
    this.current = null;

    this.actions.addEventListener("click", (event) => {
      const btn = event.target.closest("[data-detail]");
      if (!btn || !this.current) return;
      if (btn.dataset.detail === "approve") this.onApprove(this.current);
      if (btn.dataset.detail === "reject") this.onReject(this.current);
    });
  }

  close() {
    this.modal.close();
  }

  open(ev) {
    this.current = ev;
    this.title.textContent = `#${ev.ID} · ${ev.TenSuKien}`;
    this.body.innerHTML = this.render(ev);

    const approve =
      ev.TrangThaiDuyet !== "approved"
        ? '<button type="button" class="btn btn-success" data-detail="approve">Duyệt sự kiện</button>'
        : "";
    const reject =
      ev.TrangThaiDuyet === "pending"
        ? '<button type="button" class="btn btn-danger" data-detail="reject">Từ chối</button>'
        : "";
    this.actions.innerHTML = `${reject}${approve}<button type="button" class="btn btn-light" data-close>Đóng</button>`;

    this.modal.open();
  }

  section(title, html) {
    return `<section class="detail-section"><h4>${title}</h4>${html}</section>`;
  }

  render(ev) {
    const e = AdminUI.escape;
    const row = (label, value) =>
      `<div><dt>${label}</dt><dd>${value}</dd></div>`;
    const fmt = (v) => (v ? AdminUI.dateTime(v) : "—");

    const gallery = ev.Images.length
      ? `<div class="detail-gallery">${ev.Images.map(
          (img) =>
            `<a href="${e(img.Url)}" target="_blank" rel="noopener"><img src="${e(img.Url)}" alt="">${
              Number(img.LaAnhBia)
                ? '<span class="detail-cover">Ảnh bìa</span>'
                : ""
            }</a>`,
        ).join("")}</div>`
      : '<p class="form-hint">Chưa có ảnh.</p>';

    const info = `<dl class="detail-grid">
      ${row("Trạng thái duyệt", AdminUI.badge("approval", ev.TrangThaiDuyet))}
      ${row("Giai đoạn", AdminUI.phaseBadge(ev))}
      ${row("Người tạo", e(ev.NguoiTao))}
      ${row("Ngày tạo", fmt(ev.NgayTao))}
      ${row("Loại sự kiện", e(AdminUI.categoryName(ev.DanhMuc)))}
      ${row("Địa điểm", e(ev.DiaDiem))}
      ${row("Đã đăng ký / sức chứa", `${AdminUI.number(ev.DaDangKy)} / ${AdminUI.number(ev.SoLuongToiDa)}`)}
      ${row("Bắt đầu", fmt(ev.ThoiGianBatDau))}
      ${row("Kết thúc", fmt(ev.ThoiGianKetThuc))}
      ${row("Mở bán", ev.ThoiGianMoBan ? fmt(ev.ThoiGianMoBan) : "Ngay khi được duyệt")}
      ${row("Đóng bán", ev.ThoiGianDongBan ? fmt(ev.ThoiGianDongBan) : "Đến khi sự kiện kết thúc")}
    </dl>`;

    const desc = ev.MoTaChiTiet
      ? `<p class="detail-text">${e(ev.MoTaChiTiet)}</p>`
      : '<p class="form-hint">Không có mô tả.</p>';
    const contact = ev.ThongTinLienHe
      ? `<p class="detail-text"><strong>Liên hệ:</strong> ${e(ev.ThongTinLienHe)}</p>`
      : "";

    const tickets = ev.Tickets.length
      ? `<div class="table-wrapper"><table>
          <thead><tr><th>Loại vé</th><th>Giá</th><th>Đã bán / phát hành</th><th>Thời gian bán</th></tr></thead>
          <tbody>${ev.Tickets.map(
            (t) => `<tr>
              <td><div class="cell-title">${e(t.TenLoaiVe)}</div>${t.MoTa ? `<div class="cell-sub">${e(t.MoTa)}</div>` : ""}</td>
              <td>${AdminUI.money(t.GiaVe)}</td>
              <td>${AdminUI.number(t.SoLuongDaBan)} / ${AdminUI.number(t.SoLuongPhatHanh)}</td>
              <td>${t.ThoiGianMoBan || t.ThoiGianDongBan ? `${fmt(t.ThoiGianMoBan)} → ${fmt(t.ThoiGianDongBan)}` : "Theo sự kiện"}</td>
            </tr>`,
          ).join("")}</tbody></table></div>`
      : '<p class="form-hint">Chưa có loại vé.</p>';

    const bank = ev.Bank
      ? `<dl class="detail-grid">
          ${row("Ngân hàng", e(ev.Bank.TenNganHang))}
          ${row("Số tài khoản", e(ev.Bank.SoTaiKhoan))}
          ${row("Chủ tài khoản", e(ev.Bank.TenChuTaiKhoan))}
        </dl>`
      : '<p class="form-hint">Chưa có tài khoản nhận tiền (sự kiện miễn phí).</p>';

    const licenses = ev.Licenses.length
      ? `<ul class="detail-files">${ev.Licenses.map(
          (
            l,
          ) => `<li><a href="${e(l.Url)}" target="_blank" rel="noopener">${e(l.TenTaiLieu)}</a>
            <span class="cell-sub">${AdminUI.fileSize(l.KichThuocTep)} · ${AdminUI.dateTime(l.NgayTaiLen)}</span></li>`,
        ).join("")}</ul>`
      : '<p class="form-hint">Người tạo chưa tải lên giấy phép.</p>';

    let review = "";
    if (ev.TrangThaiDuyet === "rejected" && ev.LyDoKhongDuyet) {
      review += `<div class="alert alert-error"><strong>Lý do từ chối:</strong> ${e(ev.LyDoKhongDuyet)}</div>`;
    }
    if (ev.History.length) {
      review += `<ul class="detail-history">${ev.History.map(
        (
          h,
        ) => `<li>${AdminUI.badge("approval", h.TrangThaiDuyet)} bởi <strong>${e(h.NguoiDuyet)}</strong>
          · ${AdminUI.dateTime(h.NgayDuyet)}${h.LyDoKhongDuyet ? `<div class="cell-sub">${e(h.LyDoKhongDuyet)}</div>` : ""}</li>`,
      ).join("")}</ul>`;
    } else {
      review += '<p class="form-hint">Chưa có lượt duyệt nào.</p>';
    }

    return [
      review && ev.TrangThaiDuyet === "rejected" ? review : "",
      gallery,
      info,
      this.section("Mô tả", desc + contact),
      this.section("Loại vé", tickets),
      this.section("Tài khoản nhận tiền", bank),
      this.section("Giấy phép / tài liệu", licenses),
      ev.TrangThaiDuyet === "rejected"
        ? ""
        : this.section("Lịch sử duyệt", review),
    ].join("");
  }
}

/** Form từ chối sự kiện (bắt buộc nhập lý do). */
class RejectModal extends FormModal {
  constructor() {
    super("reject-modal", "reject-form", "reject-save");
    this.api = null;
    this.onSaved = () => {};
    this.name = document.getElementById("reject-name");

    this.form.addEventListener("submit", (event) => {
      event.preventDefault();
      this.submit(this.api, "events", "review", () => this.onSaved());
    });
  }

  open(ev, api, onSaved) {
    this.api = api;
    this.onSaved = onSaved;
    this.clearErrors();
    this.form.reset();
    this.form.elements["id"].value = ev.ID;
    this.name.textContent = `Sự kiện: ${ev.TenSuKien}. Lý do này sẽ hiển thị cho người tổ chức.`;
    this.modal.open();
  }
}

/** Form sửa thông tin sự kiện trong hộp thoại (ảnh, giấy phép, loại vé không sửa ở đây). */
class EventFormModal extends FormModal {
  constructor() {
    super("event-modal", "event-form", "event-save");
    this.api = null;
    this.onSaved = () => {};
    this.title = document.getElementById("event-modal-title");
    this.hint = document.getElementById("event-hint");

    this.form.addEventListener("submit", (event) => {
      event.preventDefault();
      this.submit(this.api, "events", "update", () => this.onSaved());
    });
  }

  // "2026-11-25 19:30:00" -> "2026-11-25T19:30" (giá trị của ô datetime-local)
  static toInput(value) {
    return value ? String(value).replace(" ", "T").slice(0, 16) : "";
  }

  open(ev, api, onSaved) {
    this.api = api;
    this.onSaved = onSaved;
    this.clearErrors();
    this.form.reset();

    const tickets = ev.Tickets.reduce(
      (sum, t) => sum + Number(t.SoLuongPhatHanh),
      0,
    );
    this.title.textContent = `Sửa sự kiện #${ev.ID}`;
    this.hint.textContent =
      `Hiện có ${AdminUI.number(ev.DaDangKy)} người đăng ký và ${AdminUI.number(tickets)} vé đã phát hành ` +
      "— số lượng tối đa không được nhỏ hơn các con số này. Ảnh, giấy phép và loại vé không sửa tại đây.";

    const f = this.form.elements;
    f["id"].value = ev.ID;
    f["name"].value = ev.TenSuKien;
    f["category"].value = ev.DanhMuc || "other";
    f["location"].value = ev.DiaDiem;
    f["start_time"].value = EventFormModal.toInput(ev.ThoiGianBatDau);
    f["end_time"].value = EventFormModal.toInput(ev.ThoiGianKetThuc);
    f["sale_open"].value = EventFormModal.toInput(ev.ThoiGianMoBan);
    f["sale_close"].value = EventFormModal.toInput(ev.ThoiGianDongBan);
    f["capacity"].value = ev.SoLuongToiDa;
    f["description"].value = ev.MoTaChiTiet || "";
    f["contact"].value = ev.ThongTinLienHe || "";

    this.modal.open();
  }
}

// ---------- EventCreatePage ----------
/**
 * Trang "Tạo sự kiện mới" (chỉ người dùng thường): form 4 bước.
 *   1. Thông tin (tên, địa điểm, thời gian, ảnh, mô tả, liên hệ)
 *   2. Vé & mở bán (sức chứa, thời gian bán, các loại vé)
 *   3. Thanh toán & giấy phép (tài khoản ngân hàng, tệp giấy phép)
 *   4. Xác nhận
 * Dữ liệu (kèm ảnh/giấy phép) được gửi dạng multipart tới API events/create.
 */
class EventCreatePage {
  static MAX_IMAGES = 8;
  static MAX_LICENSES = 5;
  static MAX_IMAGE_BYTES = 5 * 1024 * 1024;
  static MAX_LICENSE_BYTES = 10 * 1024 * 1024;

  constructor(api) {
    this.api = api;
    this.step = 1;
    this.total = 4;
    this.submitting = false;

    this.layout = document.querySelector(".wz-layout");

    this.form = document.getElementById("wz-form");
    this.panels = [...this.form.querySelectorAll("[data-panel]")];
    this.steps = [...document.querySelectorAll("#wz-stepper .wz-step")];
    this.prevBtn = document.getElementById("wz-prev");
    this.nextBtn = document.getElementById("wz-next");
    this.agree = document.getElementById("wz-agree");
    this.agreeError = document.getElementById("wz-agree-error");
    this.startInput = document.getElementById("wz-start");

    this.ticketBox = document.getElementById("wz-tickets");
    this.bankSelect = document.getElementById("wz-bank");
    this.bankNew = document.getElementById("wz-bank-new");

    this.images = []; // [{ file, url }] - url là địa chỉ xem trước tạm thời
    this.cover = 0; // chỉ số ảnh bìa
    this.licenses = []; // [File]

    // Ô nào nằm ở bước nào (để nhảy về đúng bước khi server báo lỗi)
    this.fieldStep = {
      name: 1,
      category: 1,
      location: 1,
      start_time: 1,
      end_time: 1,
      images: 1,
      description: 1,
      contact: 1,
      capacity: 2,
      sale_open: 2,
      sale_close: 2,
      tickets: 2,
      bank: 3,
      bank_name: 3,
      bank_number: 3,
      bank_holder: 3,
      licenses: 3,
      approval: 3,
    };
  }

  init() {
    this.startInput.min = this.localNow();

    this.form.addEventListener("input", () => this.updatePreview());
    this.form.addEventListener("change", () => this.updatePreview());
    this.form.addEventListener("submit", (e) => e.preventDefault());

    this.steps.forEach((el) =>
      el.addEventListener("click", () => {
        const target = Number(el.dataset.step);
        // Chỉ cho nhảy tới bước sau khi các bước trước hợp lệ
        if (target <= this.step || this.validateUpTo(target - 1))
          this.go(target);
      }),
    );

    document.getElementById("wz-chips").addEventListener("click", (e) => {
      const chip = e.target.closest(".wz-chip");
      if (!chip) return;
      this.form.elements["capacity"].value = chip.dataset.value;
      this.updatePreview();
    });

    // Loại vé
    document
      .getElementById("wz-add-ticket")
      .addEventListener("click", () => this.addTicket());
    this.ticketBox.addEventListener("click", (e) => {
      const btn = e.target.closest("[data-ticket-remove]");
      if (btn) this.removeTicket(btn.closest("[data-ticket]"));
    });
    this.addTicket();

    // Ảnh + giấy phép
    this.bindDrop("wz-images", "wz-images-drop", (files) =>
      this.addImages(files),
    );
    this.bindDrop("wz-licenses", "wz-licenses-drop", (files) =>
      this.addLicenses(files),
    );
    document.getElementById("wz-images-list").addEventListener("click", (e) => {
      const cover = e.target.closest("[data-cover]");
      const remove = e.target.closest("[data-remove]");
      if (cover) this.setCover(Number(cover.dataset.cover));
      if (remove) this.removeImage(Number(remove.dataset.remove));
    });
    document
      .getElementById("wz-licenses-list")
      .addEventListener("click", (e) => {
        const remove = e.target.closest("[data-remove]");
        if (remove) this.removeLicense(Number(remove.dataset.remove));
      });

    this.bankSelect.addEventListener("change", () => this.syncBank());
    this.syncBank();

    this.prevBtn.addEventListener("click", () => this.go(this.step - 1));
    this.nextBtn.addEventListener("click", () => this.onNext());

    this.go(1);
    this.updatePreview();
  }

  // "2026-11-25T19:30" theo giờ máy người dùng
  localNow() {
    const d = new Date();
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
    return d.toISOString().slice(0, 16);
  }

  // Ô ẩn luôn là "pending": sự kiện mới luôn chờ admin duyệt
  get approval() {
    const el =
      this.form.querySelector('input[name="approval"]:checked') ||
      this.form.querySelector('input[name="approval"][type="hidden"]');
    return el ? el.value : "pending";
  }

  go(step) {
    this.step = Math.max(1, Math.min(this.total, step));
    this.panels.forEach(
      (p) => (p.hidden = Number(p.dataset.panel) !== this.step),
    );
    this.steps.forEach((el) => {
      const n = Number(el.dataset.step);
      el.classList.toggle("active", n === this.step);
      el.classList.toggle("done", n < this.step);
    });

    this.prevBtn.disabled = this.step === 1;
    this.nextBtn.textContent =
      this.step === this.total ? this.finalLabel() : "Tiếp theo";
    this.updatePreview();
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  finalLabel() {
    return this.approval === "approved" ? "Tạo sự kiện" : "Gửi chờ duyệt";
  }

  onNext() {
    if (this.step < this.total) {
      if (this.validateStep(this.step)) this.go(this.step + 1);
    } else {
      this.submit();
    }
  }

  // ---------- Loại vé ----------
  addTicket() {
    if (this.ticketBox.children.length >= 20) {
      AdminUI.toast("Tối đa 20 loại vé.", "error");
      return;
    }

    const row = document.createElement("div");
    row.className = "wz-ticket";
    row.dataset.ticket = "";
    row.innerHTML = `
      <div class="wz-ticket-head">
        <strong>Loại vé <span data-ticket-no></span></strong>
        <button type="button" class="btn btn-sm btn-light" data-ticket-remove>Xóa</button>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Tên loại vé <span class="wz-req">*</span></label>
          <input type="text" class="input" data-t="name" maxlength="100" placeholder="Ví dụ: Vé thường"></div>
        <div class="form-group"><label>Giá vé (đ) <span class="wz-req">*</span></label>
          <input type="number" class="input" data-t="price" min="0" step="1000" placeholder="0 = miễn phí"></div>
        <div class="form-group"><label>Số lượng <span class="wz-req">*</span></label>
          <input type="number" class="input" data-t="quantity" min="1" step="1" placeholder="100"></div>
      </div>
      <div class="form-group"><label>Mô tả quyền lợi</label>
        <input type="text" class="input" data-t="description" maxlength="500" placeholder="Ví dụ: Khu đứng, tặng 1 nước"></div>
      <details class="wz-ticket-time">
        <summary>Thời gian bán riêng cho loại vé này (không bắt buộc)</summary>
        <div class="form-row">
          <div class="form-group"><label>Mở bán</label><input type="datetime-local" class="input" data-t="sale_open"></div>
          <div class="form-group"><label>Đóng bán</label><input type="datetime-local" class="input" data-t="sale_close"></div>
        </div>
      </details>`;
    this.ticketBox.appendChild(row);
    this.renumberTickets();
  }

  removeTicket(row) {
    if (!row) return;
    if (this.ticketBox.children.length <= 1) {
      AdminUI.toast("Cần có ít nhất 1 loại vé.", "error");
      return;
    }
    row.remove();
    this.renumberTickets();
    this.updatePreview();
  }

  renumberTickets() {
    [...this.ticketBox.children].forEach((row, i) => {
      row.querySelector("[data-ticket-no]").textContent = i + 1;
    });
  }

  ticketData() {
    return [...this.ticketBox.querySelectorAll("[data-ticket]")].map((row) => {
      const v = (key) => row.querySelector(`[data-t="${key}"]`).value.trim();
      return {
        name: v("name"),
        description: v("description"),
        price: v("price"),
        quantity: v("quantity"),
        sale_open: v("sale_open"),
        sale_close: v("sale_close"),
      };
    });
  }

  // ---------- Ảnh & giấy phép ----------
  // Cho phép chọn bằng hộp thoại hoặc kéo thả; luôn dùng mảng riêng (không phụ thuộc <input type=file>)
  bindDrop(inputId, dropId, onFiles) {
    const input = document.getElementById(inputId);
    const drop = document.getElementById(dropId);

    input.addEventListener("change", () => {
      onFiles([...input.files]);
      input.value = ""; // cho phép chọn lại cùng một tệp sau khi xóa
    });

    ["dragenter", "dragover"].forEach((name) =>
      drop.addEventListener(name, (e) => {
        e.preventDefault();
        drop.classList.add("dragging");
      }),
    );
    ["dragleave", "drop"].forEach((name) =>
      drop.addEventListener(name, (e) => {
        e.preventDefault();
        drop.classList.remove("dragging");
      }),
    );
    drop.addEventListener("drop", (e) => onFiles([...e.dataTransfer.files]));
  }

  // Ảnh lớn (thường là ảnh chụp từ điện thoại) được thu nhỏ về tối đa 1920px và nén JPEG
  // trước khi tải lên, nên không bị chặn vì vượt 5 MB. Nếu trình duyệt không nén được thì giữ nguyên ảnh gốc.
  static async shrinkImage(file) {
    const limit = 1.5 * 1024 * 1024;
    if (
      file.type === "image/gif" ||
      file.size <= limit ||
      !window.createImageBitmap
    )
      return file;

    try {
      const bitmap = await createImageBitmap(file);
      const scale = Math.min(1, 1920 / Math.max(bitmap.width, bitmap.height));
      const canvas = document.createElement("canvas");
      canvas.width = Math.round(bitmap.width * scale);
      canvas.height = Math.round(bitmap.height * scale);
      const ctx = canvas.getContext("2d");
      ctx.fillStyle = "#fff"; // ảnh PNG trong suốt -> nền trắng khi đổi sang JPEG
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      const blob = await new Promise((resolve) =>
        canvas.toBlob(resolve, "image/jpeg", 0.85),
      );
      if (!blob || blob.size >= file.size) return file;
      return new File([blob], file.name.replace(/\.[^.]+$/, "") + ".jpg", {
        type: "image/jpeg",
      });
    } catch (error) {
      return file;
    }
  }

  async addImages(files) {
    const types = ["image/jpeg", "image/png", "image/webp", "image/gif"];
    const problems = [];

    for (let file of files) {
      if (this.images.length >= EventCreatePage.MAX_IMAGES) {
        problems.push(`Chỉ được tải tối đa ${EventCreatePage.MAX_IMAGES} ảnh.`);
        break;
      }
      if (!types.includes(file.type)) {
        problems.push(
          `"${file.name}" không được hỗ trợ (chỉ nhận JPG, PNG, WEBP, GIF; ảnh HEIC/AVIF cần đổi sang JPG).`,
        );
        continue;
      }
      file = await EventCreatePage.shrinkImage(file);
      if (file.size > EventCreatePage.MAX_IMAGE_BYTES) {
        problems.push(`"${file.name}" lớn hơn 5 MB.`);
        continue;
      }
      this.images.push({ file, url: URL.createObjectURL(file) });
    }

    const message = [...new Set(problems)].join(" ");
    this.setFieldError("images", message);
    if (message) AdminUI.toast(message, "error"); // báo nổi bật để không bị bỏ sót
    this.renderImages();
    this.updatePreview();
  }

  removeImage(index) {
    const [removed] = this.images.splice(index, 1);
    if (removed) URL.revokeObjectURL(removed.url);
    if (this.cover === index) this.cover = 0;
    else if (this.cover > index) this.cover -= 1;
    this.renderImages();
    this.updatePreview();
  }

  setCover(index) {
    this.cover = index;
    this.renderImages();
    this.updatePreview();
  }

  renderImages() {
    document.getElementById("wz-images-list").innerHTML = this.images
      .map(
        (img, i) => `
        <div class="wz-thumb${i === this.cover ? " is-cover" : ""}">
          <img src="${img.url}" alt="">
          <button type="button" class="wz-thumb-x" data-remove="${i}" aria-label="Xóa ảnh">&times;</button>
          ${
            i === this.cover
              ? '<span class="wz-thumb-tag">Ảnh bìa</span>'
              : `<button type="button" class="wz-thumb-tag wz-thumb-pick" data-cover="${i}">Đặt làm bìa</button>`
          }
        </div>`,
      )
      .join("");
  }

  addLicenses(files) {
    const types = ["application/pdf", "image/jpeg", "image/png", "image/webp"];
    const problems = [];

    files.forEach((file) => {
      if (this.licenses.length >= EventCreatePage.MAX_LICENSES) {
        problems.push(
          `Chỉ được tải tối đa ${EventCreatePage.MAX_LICENSES} tệp.`,
        );
      } else if (!types.includes(file.type)) {
        problems.push(`"${file.name}" không phải PDF, JPG, PNG hoặc WEBP.`);
      } else if (file.size > EventCreatePage.MAX_LICENSE_BYTES) {
        problems.push(`"${file.name}" lớn hơn 10 MB.`);
      } else {
        this.licenses.push(file);
      }
    });

    const licenseMessage = [...new Set(problems)].join(" ");
    this.setFieldError("licenses", licenseMessage);
    if (licenseMessage) AdminUI.toast(licenseMessage, "error");
    this.renderLicenses();
    this.updatePreview();
  }

  removeLicense(index) {
    this.licenses.splice(index, 1);
    this.renderLicenses();
    this.updatePreview();
  }

  renderLicenses() {
    document.getElementById("wz-licenses-list").innerHTML = this.licenses
      .map(
        (file, i) => `
        <li><span class="wz-file-name">${AdminUI.escape(file.name)}</span>
          <span class="cell-sub">${AdminUI.fileSize(file.size)}</span>
          <button type="button" class="btn btn-sm btn-light" data-remove="${i}">Xóa</button></li>`,
      )
      .join("");
  }

  // ---------- Tài khoản ngân hàng ----------
  hasPaidTicket() {
    return this.ticketData().some((t) => Number(t.price) > 0);
  }

  syncBank() {
    this.bankNew.hidden = this.bankSelect.value !== "new";
    document.getElementById("wz-bank-req").hidden = !this.hasPaidTicket();
  }

  // ---------- Kiểm tra nhanh phía trình duyệt (server vẫn kiểm tra lại đầy đủ) ----------
  validateUpTo(last) {
    for (let s = 1; s <= last; s++) {
      if (!this.validateStep(s)) {
        this.go(s);
        return false;
      }
    }
    return true;
  }

  validateStep(step) {
    const f = this.form.elements;
    const errors = {};

    if (step === 1) {
      const name = f["name"].value.trim();
      if (name.length < 3 || name.length > 200)
        errors.name = "Tên sự kiện phải từ 3 đến 200 ký tự.";

      if (!f["category"].value) errors.category = "Vui lòng chọn loại sự kiện.";

      const loc = f["location"].value.trim();
      if (loc.length < 2 || loc.length > 255)
        errors.location = "Địa điểm phải từ 2 đến 255 ký tự.";

      const start = f["start_time"].value;
      const end = f["end_time"].value;
      if (!start) errors.start_time = "Vui lòng chọn thời gian bắt đầu.";
      else if (new Date(start) <= new Date())
        errors.start_time = "Thời gian bắt đầu phải ở tương lai.";

      if (!end) errors.end_time = "Vui lòng chọn thời gian kết thúc.";
      else if (start && new Date(end) <= new Date(start))
        errors.end_time = "Thời gian kết thúc phải sau thời gian bắt đầu.";

      if (this.images.length === 0)
        errors.images = "Vui lòng tải lên ít nhất 1 ảnh sự kiện.";
    }

    if (step === 2) {
      const cap = Number(f["capacity"].value);
      if (
        !f["capacity"].value ||
        !Number.isInteger(cap) ||
        cap < 1 ||
        cap > 1000000
      ) {
        errors.capacity =
          "Số lượng tối đa phải là số nguyên từ 1 đến 1.000.000.";
      }

      const end = f["end_time"].value ? new Date(f["end_time"].value) : null;
      const open = f["sale_open"].value ? new Date(f["sale_open"].value) : null;
      const close = f["sale_close"].value
        ? new Date(f["sale_close"].value)
        : null;
      if (open && close && close <= open)
        errors.sale_close = "Thời gian đóng bán phải sau thời gian mở bán.";
      else if (end && close && close > end)
        errors.sale_close = "Không thể đóng bán sau khi sự kiện đã kết thúc.";
      if (end && open && open >= end)
        errors.sale_open = "Thời gian mở bán phải trước khi sự kiện kết thúc.";

      const ticketError = this.validateTickets(cap);
      if (ticketError) errors.tickets = ticketError;
    }

    if (step === 3) {
      if (this.bankSelect.value === "new") {
        if (f["bank_name"].value.trim().length < 2)
          errors.bank_name = "Vui lòng nhập tên ngân hàng.";
        if (!/^[0-9]{6,20}$/.test(f["bank_number"].value.replace(/\s+/g, ""))) {
          errors.bank_number = "Số tài khoản phải gồm 6 đến 20 chữ số.";
        }
        if (f["bank_holder"].value.trim().length < 2)
          errors.bank_holder = "Vui lòng nhập tên chủ tài khoản.";
      } else if (!this.bankSelect.value && this.hasPaidTicket()) {
        errors.bank =
          "Sự kiện có vé thu phí nên cần tài khoản ngân hàng để nhận tiền bán vé.";
      }

      if (this.licenses.length === 0) {
        errors.licenses =
          "Vui lòng tải lên giấy phép / tài liệu chứng minh để quản trị viên xét duyệt.";
      }
    }

    this.clearErrors(step);
    this.showErrors(errors);
    return Object.keys(errors).length === 0;
  }

  validateTickets(capacity) {
    const rows = this.ticketData();
    const names = new Set();
    let total = 0;

    for (let i = 0; i < rows.length; i++) {
      const t = rows[i];
      const n = i + 1;
      if (t.name.length < 1) return `Loại vé #${n}: vui lòng nhập tên.`;
      if (names.has(t.name.toLowerCase()))
        return `Loại vé #${n}: tên "${t.name}" bị trùng.`;
      names.add(t.name.toLowerCase());

      const price = Number(t.price === "" ? NaN : t.price);
      if (!Number.isFinite(price) || price < 0)
        return `Loại vé #${n}: nhập giá vé (0 nếu miễn phí).`;
      const qty = Number(t.quantity);
      if (!Number.isInteger(qty) || qty < 1)
        return `Loại vé #${n}: số lượng phải là số nguyên từ 1 trở lên.`;

      if (
        t.sale_open &&
        t.sale_close &&
        new Date(t.sale_close) <= new Date(t.sale_open)
      ) {
        return `Loại vé #${n}: thời gian đóng bán phải sau thời gian mở bán.`;
      }
      total += qty;
    }

    if (Number.isFinite(capacity) && capacity > 0 && total > capacity) {
      return `Tổng số vé phát hành (${AdminUI.number(total)}) vượt quá số lượng tối đa (${AdminUI.number(capacity)}).`;
    }
    return "";
  }

  setFieldError(field, message) {
    const slot = this.form.querySelector(`[data-error="${field}"]`);
    if (slot) slot.textContent = message;
  }

  clearErrors(step = null) {
    this.form.querySelectorAll("[data-error]").forEach((el) => {
      if (step === null || this.fieldStep[el.dataset.error] === step)
        el.textContent = "";
    });
    this.form.querySelectorAll(".input.invalid").forEach((el) => {
      if (step === null || this.fieldStep[el.name] === step)
        el.classList.remove("invalid");
    });
  }

  showErrors(errors) {
    Object.entries(errors).forEach(([field, message]) => {
      this.setFieldError(field, message);
      const input = this.form.elements[field];
      if (input && input.classList) input.classList.add("invalid");
    });
  }

  // ---------- Cập nhật số liệu hiển thị + trang xác nhận ----------
  updatePreview() {
    const f = this.form.elements;
    const name = f["name"].value.trim();
    const loc = f["location"].value.trim();
    const start = f["start_time"].value;
    const end = f["end_time"].value;
    const cap = Number(f["capacity"].value);
    const text = (id, value) =>
      (document.getElementById(id).textContent = value);

    const tickets = this.ticketData();
    const total = tickets.reduce(
      (sum, t) => sum + (Number(t.quantity) || 0),
      0,
    );

    text("wz-desc-count", AdminUI.number(f["description"].value.length));

    const alloc = document.getElementById("wz-alloc");
    alloc.textContent =
      cap > 0
        ? `Đã phân bổ ${AdminUI.number(total)} / ${AdminUI.number(cap)} vé`
        : `Đã phân bổ ${AdminUI.number(total)} vé`;
    alloc.classList.toggle("is-over", cap > 0 && total > cap);

    // Trang xác nhận
    const dt = (v) =>
      /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/.test(v) ? AdminUI.dateTime(v) : "";
    text("rv-name", name || "—");
    text(
      "rv-category",
      f["category"].value ? AdminUI.categoryName(f["category"].value) : "—",
    );
    text("rv-location", loc || "—");
    text("rv-time", start && end ? `${dt(start)} → ${dt(end)}` : "—");
    const open = f["sale_open"].value;
    const close = f["sale_close"].value;
    text(
      "rv-sale",
      `${open ? dt(open) : "Ngay khi được duyệt"} → ${close ? dt(close) : "đến khi sự kiện kết thúc"}`,
    );
    text("rv-capacity", cap > 0 ? AdminUI.number(cap) : "—");
    text(
      "rv-tickets",
      tickets
        .filter((t) => t.name)
        .map(
          (t) =>
            `${t.name}: ${Number(t.price) > 0 ? AdminUI.money(t.price) : "Miễn phí"} × ${AdminUI.number(t.quantity || 0)}`,
        )
        .join(" · ") || "—",
    );
    text("rv-images", this.images.length ? `${this.images.length} ảnh` : "—");
    text("rv-bank", this.bankLabel());
    text(
      "rv-licenses",
      this.licenses.length
        ? this.licenses.map((l) => l.name).join(", ")
        : "Chưa tải lên",
    );
    text(
      "rv-approval",
      this.approval === "approved"
        ? "Duyệt & mở bán ngay"
        : "Đưa vào hàng chờ duyệt",
    );

    // Đánh dấu lựa chọn đang chọn + nút nhanh sức chứa + nhãn nút cuối + dấu * của tài khoản
    this.form.querySelectorAll(".wz-option").forEach((el) => {
      el.classList.toggle("selected", el.querySelector("input").checked);
    });
    this.form.querySelectorAll(".wz-chip").forEach((el) => {
      el.classList.toggle("active", Number(el.dataset.value) === cap);
    });
    this.syncBank();
    this.markValid();
    if (this.step === this.total) this.nextBtn.textContent = this.finalLabel();
  }

  // Ô đã nhập và đáp ứng điều kiện thì chuyển xanh lá (chỉ đổi màu, không hiện lỗi).
  // Dùng đúng các quy tắc của validateStep; ô chưa nhập hoặc chưa đủ điều kiện giữ màu mặc định.
  markValid() {
    const f = this.form.elements;
    const len = (name) => f[name].value.trim().length;
    const time = (name) => (f[name].value ? new Date(f[name].value) : null);

    const start = time("start_time");
    const end = time("end_time");
    const open = time("sale_open");
    const close = time("sale_close");
    const cap = Number(f["capacity"].value);
    const bankMode = this.bankSelect.value;

    const bankNew = {
      bank_name: len("bank_name") >= 2,
      bank_number: /^[0-9]{6,20}$/.test(
        f["bank_number"].value.replace(/\s+/g, ""),
      ),
      bank_holder: len("bank_holder") >= 2,
    };

    const checks = {
      name: len("name") >= 3 && len("name") <= 200,
      category: Boolean(f["category"].value),
      location: len("location") >= 2 && len("location") <= 255,
      start_time: Boolean(start) && start > new Date(),
      end_time: Boolean(start && end) && end > start,
      description: len("description") > 0 && len("description") <= 5000,
      contact: len("contact") > 0 && len("contact") <= 500,
      capacity:
        Boolean(f["capacity"].value) &&
        Number.isInteger(cap) &&
        cap >= 1 &&
        cap <= 1000000,
      sale_open: Boolean(open) && (!end || open < end),
      sale_close:
        Boolean(close) && (!open || close > open) && (!end || close <= end),
      bank:
        bankMode === "new"
          ? Object.values(bankNew).every(Boolean)
          : bankMode !== "",
      ...bankNew,
    };

    const paint = (el, ok) => {
      if (!el || !el.classList) return;
      el.classList.toggle("valid", Boolean(ok));
      if (ok) el.classList.remove("invalid");
    };

    Object.entries(checks).forEach(([name, ok]) => {
      paint(f[name], ok);
      if (ok) this.setFieldError(name, ""); // đã sửa đúng thì xóa dòng báo lỗi cũ
    });

    // Các dòng loại vé
    const names = new Set();
    this.ticketBox.querySelectorAll("[data-ticket]").forEach((row) => {
      const input = (key) => row.querySelector(`[data-t="${key}"]`);
      const text = (key) => input(key).value.trim();
      const tName = text("name").toLowerCase();
      const dup = tName !== "" && names.has(tName);
      if (tName) names.add(tName);

      const qty = Number(text("quantity"));
      const tOpen = text("sale_open") ? new Date(text("sale_open")) : null;
      const tClose = text("sale_close") ? new Date(text("sale_close")) : null;

      paint(input("name"), tName !== "" && !dup);
      paint(input("price"), text("price") !== "" && Number(text("price")) >= 0);
      paint(
        input("quantity"),
        text("quantity") !== "" && Number.isInteger(qty) && qty >= 1,
      );
      paint(input("description"), text("description") !== "");
      paint(input("sale_open"), Boolean(tOpen));
      paint(input("sale_close"), Boolean(tClose) && (!tOpen || tClose > tOpen));
    });

    // Vùng tải ảnh / giấy phép
    document
      .getElementById("wz-images-drop")
      ?.classList.toggle("valid", this.images.length > 0);
    document
      .getElementById("wz-licenses-drop")
      ?.classList.toggle("valid", this.licenses.length > 0);
  }

  bankLabel() {
    const value = this.bankSelect.value;
    if (value === "new") {
      const f = this.form.elements;
      return `${f["bank_name"].value.trim() || "…"} · ${f["bank_number"].value.trim() || "…"} · ${f["bank_holder"].value.trim().toUpperCase() || "…"}`;
    }
    if (value === "") return "Không có (sự kiện miễn phí)";
    return this.bankSelect.options[this.bankSelect.selectedIndex].textContent
      .replace(/\s+/g, " ")
      .trim();
  }

  // ---------- Gửi lên server ----------
  buildFormData() {
    const f = this.form.elements;
    const fd = new FormData();

    [
      "name",
      "category",
      "location",
      "start_time",
      "end_time",
      "description",
      "contact",
      "capacity",
      "sale_open",
      "sale_close",
    ].forEach((key) => fd.append(key, f[key].value.trim()));
    fd.append("tickets", JSON.stringify(this.ticketData()));
    fd.append("approval", this.approval);
    fd.append("bank_id", this.bankSelect.value);
    if (this.bankSelect.value === "new") {
      fd.append("bank_name", f["bank_name"].value.trim());
      fd.append("bank_number", f["bank_number"].value.trim());
      fd.append("bank_holder", f["bank_holder"].value.trim());
    }

    this.images.forEach((img) =>
      fd.append("images[]", img.file, img.file.name),
    );
    fd.append("cover", String(this.cover));
    this.licenses.forEach((file) => fd.append("licenses[]", file, file.name));
    return fd;
  }

  submit() {
    if (this.submitting) return;

    if (!this.validateUpTo(3)) return;
    if (!this.agree.checked) {
      this.agreeError.textContent =
        "Vui lòng tích xác nhận trước khi tạo sự kiện.";
      return;
    }
    this.agreeError.textContent = "";

    this.submitting = true;
    this.prevBtn.disabled = true;
    this.nextBtn.disabled = true;
    this.nextBtn.textContent = "Đang tải lên...";

    this.api
      .postForm("events", "create", this.buildFormData())
      .then((res) => {
        AdminUI.toast(res.message, "success");
        const after = this.layout?.dataset.afterUrl || "events_admin.php";
        setTimeout(() => (window.location.href = after), 900);
      })
      .catch((error) => {
        this.submitting = false;
        this.prevBtn.disabled = false;
        this.nextBtn.disabled = false;
        this.nextBtn.textContent = this.finalLabel();

        const fieldErrors = error.fieldErrors || {};
        this.clearErrors();
        this.showErrors(fieldErrors);

        // Nhảy về bước có lỗi sớm nhất
        const steps = Object.keys(fieldErrors)
          .map((k) => this.fieldStep[k])
          .filter(Boolean);
        if (steps.length) this.go(Math.min(...steps));
        AdminUI.toast(error.message, "error");
      });
  }
}

// ---------- StatisticsPage ----------
/**
 * Trang Thống kê: thẻ số liệu + các biểu đồ. Đổi khoảng ngày sẽ tải lại dữ liệu.
 */
class StatisticsPage {
  constructor(api) {
    this.api = api;
    this.errorBox = document.getElementById("page-error");
    this.rangeSelect = document.getElementById("range-select");
  }

  init() {
    this.rangeSelect.addEventListener("change", () => this.load());
    this.load();
  }

  load() {
    this.rangeSelect.disabled = true;

    return this.api
      .get("statistics", "overview", { days: this.rangeSelect.value })
      .then((data) => {
        this.errorBox.hidden = true;
        this.render(data);
      })
      .catch((error) => {
        this.errorBox.textContent = error.message;
        this.errorBox.hidden = false;
      })
      .finally(() => (this.rangeSelect.disabled = false));
  }

  render(data) {
    const o = data.overview;
    const values = {
      registrations: AdminUI.number(o.registrations),
      checkInRate: `${o.checkInRate}%`,
      fillRate: `${o.fillRate}%`,
      upcomingEvents: AdminUI.number(o.upcomingEvents),
    };
    const notes = {
      registrations: `${AdminUI.number(o.cancelled)} vé đã hủy`,
      checkInRate: `${AdminUI.number(o.checkedIn)} / ${AdminUI.number(o.registrations)} vé`,
      fillRate: `Trên tổng ${AdminUI.number(o.capacity)} chỗ`,
      upcomingEvents: `${AdminUI.number(o.pendingEvents)} sự kiện chờ duyệt`,
    };

    Object.keys(values).forEach((key) => {
      document.querySelector(`[data-stat="${key}"]`).textContent = values[key];
      document.querySelector(`[data-note="${key}"]`).textContent = notes[key];
    });

    Charts.line(
      document.getElementById("chart-registrations"),
      data.registrationsByDay,
    );
    Charts.bar(
      document.getElementById("chart-events"),
      data.eventsByMonth,
      Charts.COLORS[1],
    );
    Charts.bar(
      document.getElementById("chart-users"),
      data.usersByMonth,
      Charts.COLORS[2],
    );

    this.donut("chart-event-status", data.eventsByStatus, "phase");
    this.donut("chart-event-approval", data.eventsByApproval, "approval");
    this.donut("chart-reg-status", data.registrationsByStatus, "registration");

    this.renderTopEvents(data.topEvents);
  }

  // Đổi { selling: 3, ended: 1 } thành [{ label: "Đang mở", value: 3 }, ...]
  donut(containerId, counts, group) {
    const items = Object.entries(counts).map(([key, value]) => ({
      label: AdminUI.label(group, key),
      value: Number(value),
    }));
    Charts.donut(document.getElementById(containerId), items);
  }

  renderTopEvents(events) {
    const box = document.getElementById("top-events");
    if (!events.length) {
      box.innerHTML = '<p class="chart-empty">Chưa có sự kiện nào.</p>';
      return;
    }

    box.innerHTML = events
      .map((ev, index) => {
        const percent = Math.min(
          100,
          Math.round((ev.DaDangKy / ev.SoLuongToiDa) * 100),
        );
        return `
          <div class="rank-item">
            <span class="rank-no">${index + 1}</span>
            <div class="rank-body">
              <div class="rank-top">
                <span class="cell-title">${AdminUI.escape(ev.TenSuKien)}</span>
                <span class="cell-sub">${AdminUI.number(ev.DaDangKy)} / ${AdminUI.number(ev.SoLuongToiDa)} (${percent}%)</span>
              </div>
              <div class="progress"><div class="progress-bar${percent >= 100 ? " full" : ""}" style="width:${percent}%"></div></div>
            </div>
          </div>`;
      })
      .join("");
  }
}

// ---------- UserManager ----------
/**
 * Trang Quản lý người dùng: bảng + tìm kiếm + lọc vai trò + xóa.
 */
class UserManager extends ListManager {
  constructor(api) {
    super(api, "users", 8);
    this.roleFilter = document.getElementById("filter-role");
    this.eventsModal = new Modal(document.getElementById("user-events-modal"));
    this.eventsTitle = document.getElementById("user-events-title");
    this.eventsBody = document.getElementById("user-events-body");
  }

  filterElements() {
    return [this.roleFilter];
  }

  filterParams() {
    return { role: this.roleFilter.value };
  }

  renderRow(user) {
    const e = AdminUI.escape;
    const avatar = user.AvatarUrl
      ? `<img src="${e(user.AvatarUrl)}" alt="">`
      : e(user.Initial);
    const self = user.IsSelf
      ? ' <span class="badge badge-muted">Bạn</span>'
      : "";

    // Có sự kiện thì số là nút bấm để xem danh sách; chưa có thì chỉ hiện số 0
    const created =
      Number(user.SoSuKienTao) > 0
        ? `<button type="button" class="count-link" data-action="events" data-id="${user.ID}" title="Xem các sự kiện đã tạo">${AdminUI.number(user.SoSuKienTao)}</button>`
        : "0";

    return `
      <tr>
        <td>#${user.ID}</td>
        <td>
          <div class="user-cell">
            <div class="avatar avatar-sm">${avatar}</div>
            <div>
              <div class="cell-title">${e(user.HoTen)}${self}</div>
              <div class="cell-sub">${e(user.Email)}</div>
            </div>
          </div>
        </td>
        <td>${e(user.SoDienThoai || "—")}</td>
        <td>${AdminUI.badge("role", user.VaiTro)}</td>
        <td>${created}</td>
        <td>${AdminUI.number(user.SoVeDangKy)}</td>
        <td>${AdminUI.date(user.NgayTao)}</td>
        <td class="col-actions">
          <button type="button" class="btn btn-sm btn-danger" data-action="delete" data-id="${user.ID}"${user.IsSelf ? " disabled" : ""}>Xóa</button>
        </td>
      </tr>`;
  }

  handleAction(action, id, element) {
    const user = this.items.get(id);
    if (!user) return;

    if (action === "events") {
      this.openEvents(user);
      return;
    }

    if (action === "delete") {
      if (
        !window.confirm(
          `Xóa người dùng "${user.HoTen}"?\nThao tác này không thể hoàn tác.`,
        )
      )
        return;
      this.runAction("users", "delete", { id }, element);
    }
  }

  // Hộp thoại các sự kiện đã tạo; bấm tên sự kiện để mở chi tiết ở trang Quản lý sự kiện
  openEvents(user) {
    this.eventsTitle.textContent = `Sự kiện đã tạo của ${user.HoTen}`;
    this.eventsBody.innerHTML = '<p class="chart-empty">Đang tải...</p>';
    this.eventsModal.open();

    this.api
      .get("users", "events", { id: user.ID })
      .then((res) => {
        const e = AdminUI.escape;
        this.eventsBody.innerHTML = `<div class="table-wrapper"><table>
          <thead><tr><th>Mã</th><th>Sự kiện</th><th>Thời gian</th><th>Đã đăng ký</th><th>Duyệt</th><th>Giai đoạn</th></tr></thead>
          <tbody>${res.items
            .map((ev) => {
              const thumb = ev.AnhBiaUrl
                ? `<img class="event-thumb" src="${e(ev.AnhBiaUrl)}" alt="">`
                : `<div class="event-thumb event-thumb--empty">${e(String(ev.TenSuKien).charAt(0).toUpperCase())}</div>`;
              return `<tr>
                <td>#${ev.ID}</td>
                <td><div class="event-cell">${thumb}<div>
                  <a class="cell-title event-link" href="events_admin.php?open=${ev.ID}">${e(ev.TenSuKien)}</a>
                  <div class="cell-sub">${e(AdminUI.categoryName(ev.DanhMuc))} · ${e(ev.DiaDiem)}</div>
                </div></div></td>
                <td>${AdminUI.dateTime(ev.ThoiGianBatDau)}<div class="cell-sub">đến ${AdminUI.dateTime(ev.ThoiGianKetThuc)}</div></td>
                <td>${AdminUI.number(ev.DaDangKy)} / ${AdminUI.number(ev.SoLuongToiDa)}</td>
                <td>${AdminUI.badge("approval", ev.TrangThaiDuyet)}</td>
                <td>${AdminUI.phaseBadge(ev)}</td>
              </tr>`;
            })
            .join("")}</tbody></table></div>`;
      })
      .catch((error) => {
        this.eventsBody.innerHTML = `<p class="chart-empty">${AdminUI.escape(error.message)}</p>`;
      });
  }
}

// ---------- MyEventsPage ----------
/**
 * Hộp thoại chi tiết dành cho NGƯỜI TỔ CHỨC (trang "Sự kiện của tôi"):
 * dùng lại phần hiển thị của EventDetailModal nhưng thay nút Duyệt/Từ chối bằng nút "Chỉnh sửa".
 */
class OwnerEventDetailModal extends EventDetailModal {
  constructor(onEdit) {
    super({ onApprove: () => {}, onReject: () => {} });
    this.onEdit = onEdit;

    this.actions.addEventListener("click", (event) => {
      if (event.target.closest("[data-owner-edit]") && this.current) {
        this.onEdit(this.current);
      }
    });
  }

  open(ev) {
    super.open(ev);

    // Giấy phép chỉ quản trị viên mở được -> người tổ chức chỉ thấy tên tệp, không có liên kết
    this.body.querySelectorAll(".detail-files a").forEach((a) => {
      const name = document.createElement("strong");
      name.textContent = a.textContent;
      a.replaceWith(name);
    });

    const edit =
      ev.TrangThai !== "cancelled"
        ? '<button type="button" class="btn btn-primary" data-owner-edit>Chỉnh sửa</button>'
        : "";
    this.actions.innerHTML = `${edit}<button type="button" class="btn btn-light" data-close>Đóng</button>`;
  }
}

/**
 * Trang "Sự kiện của tôi": bấm vào một sự kiện -> xem chi tiết (API events/detail),
 * bấm "Chỉnh sửa" -> form sửa (API events/update). Lưu xong tải lại trang để danh sách cập nhật.
 */
class MyEventsPage {
  constructor(api) {
    this.api = api;
    this.loading = false;
  }

  init() {
    this.form = new EventFormModal();
    this.detail = new OwnerEventDetailModal((ev) => {
      this.detail.close();
      this.form.open(ev, this.api, () =>
        setTimeout(() => window.location.reload(), 700),
      );
    });

    document.querySelectorAll(".order-card--clickable").forEach((card) => {
      const id = Number(card.dataset.eventId);
      card.addEventListener("click", () => this.open(id));
      card.addEventListener("keydown", (event) => {
        if (event.key === "Enter" || event.key === " ") {
          event.preventDefault();
          this.open(id);
        }
      });
    });
  }

  open(id) {
    if (this.loading) return;
    this.loading = true;

    this.api
      .get("events", "detail", { id })
      .then((res) => this.detail.open(res.event))
      .catch((error) => AdminUI.toast(error.message, "error"))
      .finally(() => (this.loading = false));
  }
}

// ---------- Khởi chạy ----------
document.addEventListener("DOMContentLoaded", () => {
  // Trang admin: .admin-layout[data-page]. Trang tạo sự kiện (bố cục trang cá nhân): [data-admin-page]
  const root =
    document.querySelector(".admin-layout") ||
    document.querySelector("[data-admin-page]");
  const page = root?.dataset.page || root?.dataset.adminPage;
  const pages = {
    dashboard: DashboardPage,
    events: EventManager,
    "event-create": EventCreatePage,
    "my-events": MyEventsPage,
    users: UserManager,
    statistics: StatisticsPage,
  };

  if (pages[page]) new pages[page](ApiClient.fromMeta()).init();
});
