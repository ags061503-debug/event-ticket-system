// Create-event.js - thêm / xóa dòng "loại vé" trên trang Tạo sự kiện.
// (Các việc còn lại như kiểm tra dữ liệu và lưu database do Creat_events.php xử lý.)

const ticketList = document.getElementById("tickets");

// Bấm "+ Thêm loại vé": nhân bản dòng đầu tiên rồi xóa chữ trong các ô
document.getElementById("add-ticket").addEventListener("click", function () {
  const row = ticketList.firstElementChild.cloneNode(true);
  row.querySelectorAll("input").forEach(function (input) {
    input.value = "";
  });
  ticketList.appendChild(row);
});

// Bấm nút "×": xóa dòng vé đó (luôn giữ lại ít nhất 1 dòng)
ticketList.addEventListener("click", function (event) {
  if (!event.target.classList.contains("remove-ticket")) return;
  if (ticketList.children.length > 1) {
    event.target.closest(".ticket-row").remove();
  }
});

// Bảng lịch: giới hạn lựa chọn cho hợp lý (server vẫn kiểm tra lại)
//  - Kết thúc sự kiện không sớm hơn lúc bắt đầu
//  - Kết thúc bán vé không sớm hơn lúc mở bán và không muộn hơn lúc sự kiện kết thúc
const startTime = document.getElementById("start_time");
const endTime = document.getElementById("end_time");
const saleStart = document.getElementById("sale_start");
const saleEnd = document.getElementById("sale_end");

// Ô ngày giờ hiển thị dạng dd/mm/yyyy hh:mm (ngày/tháng/năm), có thể gõ tay hoặc chọn trên bảng lịch.
// Bảng lịch dùng thư viện flatpickr; nếu thư viện không tải được thì vẫn gõ tay bình thường.
const pickers = {};
if (window.flatpickr) {
  if (flatpickr.l10ns && flatpickr.l10ns.vn) flatpickr.localize(flatpickr.l10ns.vn);
  [startTime, endTime, saleStart, saleEnd].forEach(function (input) {
    pickers[input.id] = flatpickr(input, {
      enableTime: true,
      time_24hr: true,
      dateFormat: "d/m/Y H:i",
      allowInput: true,
      locale: { firstDayOfWeek: 1 },
      onChange: function () { syncDateLimits(); },
      onClose: function () { syncDateLimits(); },
    });
  });
}

function selectedDate(id) {
  return pickers[id] && pickers[id].selectedDates[0] ? pickers[id].selectedDates[0] : null;
}

function syncDateLimits() {
  if (!window.flatpickr) return;
  pickers.end_time.set("minDate", selectedDate("start_time"));
  pickers.sale_end.set("minDate", selectedDate("sale_start"));
  pickers.sale_end.set("maxDate", selectedDate("end_time"));
}
syncDateLimits();
