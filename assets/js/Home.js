class HomePageManager {
    constructor() {
        this.apiUrl = "/event-ticket-system/php/auth/Process-home.php";
        // Đường dẫn trang chi tiết sự kiện: đổi MỘT chỗ này khi chuyển file
        this.detailUrl = "/event-ticket-system/php/pages/Event-detail.php";

        this.heroTrack = document.getElementById("hero-track");
        this.heroDots = document.getElementById("hero-dots");
        this.heroSlider = document.getElementById("hero-slider");
        this.btnPrev = document.getElementById("hero-prev");
        this.btnNext = document.getElementById("hero-next");
        this.sectionsContainer = document.getElementById("category-sections");

        // 5 danh mục theo đúng thứ tự hiển thị
        this.categories = [
            { key: "music",    name: "Âm nhạc"},
            { key: "event",    name: "Sự kiện"},
            { key: "sport",    name: "Thể thao"},
            { key: "workshop", name: "Workshop" },
            { key: "other",    name: "Khác", }
        ];

        this.allEvents = [];   // toàn bộ sự kiện lấy từ server
        this.heroList = [];
        this.heroIndex = 0;
        this.heroDir = 1;      // 1: chạy tới, -1: lùi lại (banner trên)
        this.timer = null;

        this.rowAutoplayMs = 4000; // tốc độ tự chạy của các mục bên dưới (đặt 0 để tắt)
        this.rowTimer = null;
        this.rowPer = this.rowPerView();
    }

    init() {
        this.bindHeroControls();
        this.bindRowControls();
        this.loadData();

        let resizeTimer = null;
        window.addEventListener("resize", () => {
            this.updateHero(true);
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                // Đổi số thẻ hiển thị khi màn hình đổi kích thước
                if (this.rowPerView() !== this.rowPer) {
                    this.rowPer = this.rowPerView();
                    this.renderSections();
                    this.startRowAutoplay();
                }
            }, 200);
        });
    }

    // ===== Gọi API bằng XMLHttpRequest =====
    loadData() {
        const xhr = new XMLHttpRequest();
        xhr.open("GET", this.apiUrl, true);

        xhr.onload = () => {
            if (xhr.status !== 200) {
                console.error("Lỗi kết nối Server. Status:", xhr.status);
                return;
            }
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.status === "success") {
                    this.allEvents = response.events || [];
                    this.refresh();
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

    // ===== Vẽ lại toàn bộ trang =====
    refresh() {
        // Banner chỉ lấy sự kiện chưa diễn ra (API đã sắp xếp mới nhất trước)
        this.heroList = this.allEvents.filter(ev => this.isUpcoming(ev)).slice(0, 6);
        this.heroIndex = 0;
        this.renderHero();
        this.renderSections();
        this.startRowAutoplay();
    }

    // ===== Hero slider =====
    perView() {
        return window.innerWidth <= 900 ? 1 : 2;
    }

    renderHero() {
    if (!this.heroTrack) return;

    if (this.heroList.length === 0) {
        this.heroTrack.innerHTML = "<p class='no-data'>Chưa có sự kiện nổi bật nào.</p>";
        this.heroTrack.style.transform = "none";
        this.updateHero(true);
        return;
    }

    this.heroTrack.innerHTML = this.heroList.map(item => `
        <div class="hero-slide">
            <div class="hero-card">
                ${this.imageHtml(item)}
                <div class="hero-overlay">
                    <h3>${this.escapeHtml(item.TenSuKien)}</h3>
                    <p><i class="fa-solid fa-location-dot"></i> ${this.escapeHtml(item.DiaDiem)}</p>
                    <a href="${this.detailUrl}?id=${item.ID}" class="btn-detail">Xem chi tiết</a>
                </div>
            </div>
        </div>
    `).join("");

    this.updateHero(true);
}

    updateHero(rebuildDots) {
        if (!this.heroTrack) return;

        const total = this.heroList.length;
        const per = this.perView();
        const maxIndex = Math.max(0, total - per);
        this.heroIndex = Math.min(this.heroIndex, maxIndex);

        this.heroTrack.style.transform = total
            ? `translateX(-${(this.heroIndex * 100) / per}%)`
            : "none";

        // Ẩn mũi tên + chấm khi không cần trượt
        const canSlide = maxIndex > 0;
        this.btnPrev.hidden = !canSlide;
        this.btnNext.hidden = !canSlide;
        this.heroDots.hidden = !canSlide;

        if (rebuildDots) {
            let dots = "";
            for (let i = 0; i <= maxIndex; i++) {
                dots += `<button type="button" class="dot" data-index="${i}" aria-label="Slide ${i + 1}"></button>`;
            }
            this.heroDots.innerHTML = canSlide ? dots : "";
        }

        this.heroDots.querySelectorAll(".dot").forEach((d, i) => {
            d.classList.toggle("active", i === this.heroIndex);
        });

        this.restartAutoplay(canSlide);
    }

    moveHero(step) {
        const maxIndex = Math.max(0, this.heroList.length - this.perView());
        if (maxIndex === 0) return;

        this.heroIndex += step;
        if (this.heroIndex > maxIndex) this.heroIndex = 0;
        if (this.heroIndex < 0) this.heroIndex = maxIndex;
        this.updateHero(false);
    }

    restartAutoplay(enabled) {
        clearInterval(this.timer);
        if (enabled) {
            this.timer = setInterval(() => this.autoHero(), 5000);
        }
    }

    // Tự chạy: tới cuối thì lùi lại, về đầu thì chạy tới
    autoHero() {
        const maxIndex = Math.max(0, this.heroList.length - this.perView());
        if (maxIndex === 0) return;

        if (this.heroIndex >= maxIndex) this.heroDir = -1;
        else if (this.heroIndex <= 0) this.heroDir = 1;

        this.heroIndex += this.heroDir;
        this.updateHero(false);
    }

    bindHeroControls() {
        if (!this.heroSlider) return;

        this.btnPrev.addEventListener("click", () => this.moveHero(-1));
        this.btnNext.addEventListener("click", () => this.moveHero(1));

        this.heroDots.addEventListener("click", (e) => {
            const dot = e.target.closest(".dot");
            if (!dot) return;
            this.heroIndex = Number(dot.dataset.index);
            this.updateHero(false);
        });

        // Rê chuột vào thì tạm dừng tự chạy
        this.heroSlider.addEventListener("mouseenter", () => clearInterval(this.timer));
        this.heroSlider.addEventListener("mouseleave", () => {
            const maxIndex = Math.max(0, this.heroList.length - this.perView());
            this.restartAutoplay(maxIndex > 0);
        });
    }

    // ===== Các mục theo danh mục (mỗi mục là một băng chuyền chạy vòng) =====
    rowPerView() {
        if (window.innerWidth <= 520) return 1;
        if (window.innerWidth <= 1000) return 2;
        return 4;
    }

    renderSections() {
        if (!this.sectionsContainer) return;

        const per = this.rowPer;

        this.sectionsContainer.innerHTML = this.categories.map(cat => {
            // Chỉ lấy sự kiện chưa diễn ra, sắp theo ngày gần nhất
            const items = this.allEvents
                .filter(ev => ev.DanhMuc === cat.key)
                .filter(ev => this.isUpcoming(ev))
                .sort((a, b) => this.toDate(a.ThoiGian) - this.toDate(b.ThoiGian));

            // Chỉ cần mũi tên khi nhiều thẻ hơn số ô hiển thị
            const canSlide = items.length > per;

            // Mũi tên nằm đè lên hai bên mép ảnh (giống banner), chỉ hiện khi cần trượt
            const body = items.length
                ? `<div class="row-wrap" style="--per:${per}">
                        <button type="button" class="row-arrow row-prev" data-dir="-1" aria-label="Trước"${canSlide ? "" : " hidden"}>&#8249;</button>
                        <div class="row-viewport" style="--per:${per}">
                            <div class="row-track">
                                ${items.map(item => `<div class="row-item">${this.cardHtml(item)}</div>`).join("")}
                            </div>
                        </div>
                        <button type="button" class="row-arrow row-next" data-dir="1" aria-label="Sau"${canSlide ? "" : " hidden"}>&#8250;</button>
                   </div>`
                : "<p class='no-data'>Chưa có sự kiện nào trong mục này.</p>";

            return `
                <section class="cat-section" id="section-${cat.key}">
                    <div class="cat-head">
                        <h2 class="cat-title">
                            <a href="/event-ticket-system/php/pages/Category.php?cate=${cat.key}">
                                ${cat.name}
                                <span class="cat-arrow">&#8250;</span>
                            </a>
                        </h2>
                    </div>
                    ${body}
                </section>
            `;
        }).join("");
    }

    // Trượt 1 thẻ rồi xoay vòng: thẻ đầu chuyển xuống cuối (hoặc ngược lại)
    rotateRow(section, dir) {
        const track = section.querySelector(".row-track");
        if (!track || track.dataset.busy === "1") return;

        const per = this.rowPer;
        if (track.children.length <= per) return;

        const step = 100 / per;
        const duration = 450;
        track.dataset.busy = "1";

        if (dir > 0) {
            track.style.transition = "transform " + duration + "ms ease";
            track.style.transform = `translateX(-${step}%)`;

            setTimeout(() => {
                track.style.transition = "none";
                track.appendChild(track.firstElementChild);
                track.style.transform = "translateX(0)";
                track.dataset.busy = "0";
            }, duration);
        } else {
            track.style.transition = "none";
            track.insertBefore(track.lastElementChild, track.firstElementChild);
            track.style.transform = `translateX(-${step}%)`;
            void track.offsetWidth; // ép trình duyệt cập nhật trước khi chạy hiệu ứng
            track.style.transition = "transform " + duration + "ms ease";
            track.style.transform = "translateX(0)";

            setTimeout(() => {
                track.dataset.busy = "0";
            }, duration);
        }
    }

    bindRowControls() {
        if (!this.sectionsContainer) return;

        // Bấm mũi tên
        this.sectionsContainer.addEventListener("click", (e) => {
            const btn = e.target.closest(".row-arrow");
            if (!btn) return;
            this.rotateRow(btn.closest(".cat-section"), Number(btn.dataset.dir));
        });

        // Rê chuột vào mục nào thì mục đó tạm dừng tự chạy
        this.sectionsContainer.addEventListener("mouseover", (e) => {
            const sec = e.target.closest(".cat-section");
            if (sec) sec.dataset.paused = "1";
        });
        this.sectionsContainer.addEventListener("mouseout", (e) => {
            const sec = e.target.closest(".cat-section");
            if (sec && !sec.contains(e.relatedTarget)) sec.dataset.paused = "0";
        });
    }

    startRowAutoplay() {
        clearInterval(this.rowTimer);
        if (!this.rowAutoplayMs || !this.sectionsContainer) return;

        this.rowTimer = setInterval(() => {
            this.sectionsContainer.querySelectorAll(".cat-section").forEach(sec => {
                if (sec.dataset.paused === "1") return;
                this.rotateRow(sec, 1);
            });
        }, this.rowAutoplayMs);
    }

    cardHtml(item) {
    const d = this.toDate(item.ThoiGian);
    const day = String(d.getDate()).padStart(2, "0");
    const month = String(d.getMonth() + 1).padStart(2, "0");

    return `
        <a class="event-card" href="${this.detailUrl}?id=${item.ID}">
            <div class="card-thumb">
                ${this.imageHtml(item)}
            </div>
            <div class="card-body">
                <h4 class="event-title">${this.escapeHtml(item.TenSuKien)}</h4>
                ${this.priceHtml(item.GiaVe)}
                <p class="event-meta">
                    <i class="fa-solid fa-location-dot"></i> ${this.escapeHtml(item.DiaDiem)} | ${day} Th ${month}
                </p>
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
    // Chỉ dùng ảnh lấy từ SQL (cột AnhBia). Không có ảnh thì không hiện ảnh.
    imageHtml(item) {
    if (!item.AnhBia) return "";
    const src = /^(https?:)?\/\//.test(item.AnhBia) || item.AnhBia.startsWith("/")
        ? item.AnhBia
        : "/event-ticket-system/uploads/" + item.AnhBia;
    return `<img src="${this.escapeHtml(src)}" alt="${this.escapeHtml(item.TenSuKien)}">`;
}

    // Sự kiện chưa diễn ra: từ đầu ngày hôm nay trở đi (cùng quy tắc với trang danh mục)
    isUpcoming(item) {
        const startOfToday = new Date();
        startOfToday.setHours(0, 0, 0, 0);
        return this.toDate(item.ThoiGian).getTime() >= startOfToday.getTime();
    }

    // "2026-11-01 19:00:00" -> Date (an toàn cho mọi trình duyệt)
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
    const homeApp = new HomePageManager();
    homeApp.init();
});