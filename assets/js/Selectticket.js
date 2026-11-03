// Trang chọn vé: tăng/giảm số lượng, tính tổng tiền, bật nút "Tiếp tục"
class TicketSelector {
    constructor(form) {
        this.form = form;
        this.maxOrder = Number(form.dataset.maxOrder) || 10;
        this.rows = Array.from(form.querySelectorAll(".st-row"));
        this.totalBox = document.getElementById("st-total");
        this.countEl = document.getElementById("st-count");
        this.sumEl = document.getElementById("st-sum");
        this.submit = document.getElementById("st-submit");
        this.submitText = document.getElementById("st-submit-text");
        this.idleText = this.submitText.textContent.trim();

        this.form.addEventListener("click", (e) => {
            const btn = e.target.closest(".st-step");
            if (!btn || btn.disabled) return;
            this.change(btn.closest(".st-row"), Number(btn.dataset.dir));
        });

        // Chặn gửi form khi chưa chọn vé (phòng khi nút bị bật nhầm)
        this.form.addEventListener("submit", (e) => {
            if (this.totalQty() === 0) e.preventDefault();
        });

        this.render();
    }

    qty(row) {
        return Number(row.querySelector(".st-num").value) || 0;
    }

    totalQty() {
        return this.rows.reduce((sum, r) => sum + this.qty(r), 0);
    }

    change(row, dir) {
        const max = Number(row.dataset.max) || 0;
        let next = this.qty(row) + dir;
        next = Math.max(0, Math.min(next, max));
        // Không vượt quá số vé tối đa cho cả đơn
        if (dir > 0 && this.totalQty() >= this.maxOrder) return;
        row.querySelector(".st-num").value = String(next);
        this.render();
    }

    money(n) {
        return Number(n).toLocaleString("vi-VN") + " đ";
    }

    render() {
        const total = this.totalQty();
        let sum = 0;

        this.rows.forEach((row) => {
            const q = this.qty(row);
            const max = Number(row.dataset.max) || 0;
            sum += q * Number(row.dataset.price);

            const minus = row.querySelector('[data-dir="-1"]');
            const plus = row.querySelector('[data-dir="1"]');
            minus.disabled = q <= 0;
            plus.disabled = max === 0 || q >= max || total >= this.maxOrder;

            // Chỉ gửi lên các loại vé có số lượng > 0
            const input = row.querySelector(".st-num");
            if (q > 0) input.setAttribute("name", input.dataset.name);
            else input.removeAttribute("name");
        });

        this.totalBox.hidden = total === 0;
        this.countEl.textContent = String(total);
        this.sumEl.textContent = this.money(sum);

        this.submit.disabled = total === 0;
        this.submitText.textContent = total === 0 ? this.idleText : "Tiếp tục";
    }
}

document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("st-form");
    if (form) new TicketSelector(form);
});
