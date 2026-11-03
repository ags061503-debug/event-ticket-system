class CategoryPageManager {
    constructor() {
        this.apiUrl = "/event-ticket-system/php/auth/Process-home.php";
        // Đường dẫn trang chi tiết sự kiện: đổi MỘT chỗ này khi chuyển file (giống Home.js)
        this.detailUrl = "/event-ticket-system/php/pages/Event-detail.php";

        this.names = {
            music: "Âm nhạc",
            event: "Sự kiện",
            sport: "Thể thao",
            workshop: "Workshop",
            other: "Khác"
        };

        // Lấy danh mục từ địa chỉ: Category.php?cate=music
        const cate = new URLSearchParams(window.location.search).get("cate");
        this.category = this.names[cate] ? cate : "music";

        this.grid = document.getElementById("cate-grid");
        this.nameEl = document.getElementById("cate-name");
        this.chips = document.querySelectorAll("#cate-chips .chip");
        this.dateFilter = document.getElementById("date-filter");

        this.moreBtn = document.getElementById("cate-more");

        this.events = [];
        this.pageSize = 8;            // mỗi lần hiện 8 sự kiện (2 hàng x 4 cột)
        this.visible = this.pageSize; // số sự kiện đang hiển thị
    }

    init() {
        const label = this.names[this.category];
        if (this.nameEl) this.nameEl.textContent = label;
        document.title = label + " - Sự kiện";

        this.chips.forEach(chip => {
            chip.classList.toggle("active", chip.dataset.category === this.category);
        });

        if (this.dateFilter) {
            this.dateFilter.addEventListener("change", () => {
                this.visible = this.pageSize; // lọc lại thì bắt đầu từ 8 thẻ đầu
                this.render();
            });
        }

        if (this.moreBtn) {
            this.moreBtn.addEventListener("click", () => {
                this.visible += this.pageSize;
                this.render();
            });
        }

        this.loadData();
    }

    // ===== Gọi API bằng XMLHttpRequest =====
    loadData() {
        const xhr = new XMLHttpRequest();
        xhr.open("GET", this.apiUrl + "?cate=" + encodeURIComponent(this.category), true);

        xhr.onload = () => {
            if (xhr.status !== 200) {
                console.error("Lỗi kết nối Server. Status:", xhr.status);
                return;
            }
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.status === "success") {
                    this.events = response.events || [];
                    this.render();
                } else {
                    console.error("Lỗi dữ liệu server trả về.");
                }
            } catch (e) {
                console.error("Lỗi Parse JSON:", e);
            }
        };

        xhr.onerror = () => console.error("Lỗi mạng khi gọi AJAX.");
        xhr.send();
    }

    // ===== Lọc theo ngày rồi vẽ danh sách =====
    render() {
        if (!this.grid) return;

        const now = new Date();
        const startOfToday = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        const endOfToday = new Date(startOfToday.getTime() + 24 * 60 * 60 * 1000);
        const mode = this.dateFilter ? this.dateFilter.value : "all";

        let limit = null;
        if (mode === "today") limit = endOfToday;
        if (mode === "week") limit = new Date(startOfToday.getTime() + 7 * 24 * 60 * 60 * 1000);
        if (mode === "month") limit = new Date(startOfToday.getTime() + 30 * 24 * 60 * 60 * 1000);

        const items = this.events
            .filter(ev => this.toDate(ev.ThoiGian) >= startOfToday)
            .filter(ev => !limit || this.toDate(ev.ThoiGian) < limit)
            .sort((a, b) => this.toDate(a.ThoiGian) - this.toDate(b.ThoiGian));

        if (items.length === 0) {
            this.grid.innerHTML = "<p class='no-data'>Chưa có sự kiện nào phù hợp.</p>";
            if (this.moreBtn) this.moreBtn.hidden = true;
            return;
        }

        this.grid.innerHTML = items
            .slice(0, this.visible)
            .map(item => this.cardHtml(item))
            .join("");

        // Còn sự kiện chưa hiện thì mới hiện nút "Xem thêm"
        if (this.moreBtn) this.moreBtn.hidden = this.visible >= items.length;
    }

    cardHtml(item) {
        const d = this.toDate(item.ThoiGian);
        const day = String(d.getDate()).padStart(2, "0");
        const month = String(d.getMonth() + 1).padStart(2, "0");

        return `
            <a class="event-card" href="${this.detailUrl}?id=${item.ID}">
                <div class="card-thumb">
                    <img src="${this.imageOf(item, 600, 340)}" alt="${this.escapeHtml(item.TenSuKien)}">
                </div>
                <div class="card-body">
                    <h4 class="event-title">${this.escapeHtml(item.TenSuKien)}</h4>
                    ${this.priceHtml(item.GiaVe)}
<p class="event-meta"><i class="fa-solid fa-location-dot"></i> ${this.escapeHtml(item.DiaDiem)} • ${day} Th ${month}</p>
                </div>
            </a>
        `;
    }

    priceHtml(price) {
        if (price === null || price === undefined || price === "") return "";
        const n = Number(price);
        if (n === 0) return "<p class='event-price'>Miễn phí</p>";
        return `<p class='event-price'>Từ ${n.toLocaleString("vi-VN")}đ</p>`;
    }

    // ===== Tiện ích =====
    // AnhBia lưu dạng "img_events/xxx.png" (tương đối so với thư mục uploads/)
    imageOf(item, w, h) {
        if (item.AnhBia) {
            const p = item.AnhBia;
            const src = /^(https?:)?\/\//.test(p) || p.startsWith("/")
                ? p
                : "/event-ticket-system/uploads/" + p;
            return this.escapeHtml(src);
        }
        return `https://picsum.photos/seed/event${item.ID}/${w}/${h}`;
    }

    toDate(value) {
        return new Date(String(value).replace(" ", "T"));
    }

    escapeHtml(str) {
        if (str === null || str === undefined) return "";
        return String(str)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
}

document.addEventListener("DOMContentLoaded", () => {
    new CategoryPageManager().init();
});