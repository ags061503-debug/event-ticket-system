// Bấm "Thanh toán thành công": hiện thanh thông báo, đợi một chút rồi mới gửi form
document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("co-pay-form");
    const toast = document.getElementById("co-toast");
    if (!form || !toast) return;

    let sent = false;
    form.addEventListener("submit", (e) => {
        if (sent) return;               // chặn bấm nhiều lần
        e.preventDefault();
        sent = true;
        form.querySelector("button[type=submit]").disabled = true;
        toast.classList.add("show");
        setTimeout(() => form.submit(), 1300);
    });
});