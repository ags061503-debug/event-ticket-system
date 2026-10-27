// Phần giới thiệu: nếu dài thì thu gọn và hiện nút "Xem thêm" / "Thu gọn"
document.addEventListener("DOMContentLoaded", () => {
    const intro = document.getElementById("ed-intro");
    const btn = document.getElementById("ed-more");
    if (!intro || !btn) return;

    // Nội dung cao hơn khung thu gọn thì mới cần nút
    if (intro.scrollHeight > intro.clientHeight + 4) {
        intro.classList.add("is-clamped");
        btn.hidden = false;
    }

    btn.addEventListener("click", () => {
        const open = intro.classList.toggle("is-open");
        btn.setAttribute("aria-expanded", String(open));
        btn.querySelector("span").textContent = open ? "Thu gọn" : "Xem thêm";
    });
});
