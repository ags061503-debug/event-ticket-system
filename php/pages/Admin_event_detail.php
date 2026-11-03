<?php
/**
 * ADMIN: CHI TIẾT MỘT SỰ KIỆN (Admin_event_detail.php?id=...).
 * Xem thông tin, loại vé, số người đăng ký theo từng trạng thái vé, danh sách người đăng ký;
 * và các nút Duyệt / Từ chối (có lý do) / Xóa.
 */
require_once __DIR__ . '/../includes/Event_common.php';
require_once __DIR__ . '/../config/Database.php';
require_admin();

$id      = (int) ($_GET['id'] ?? 0);
$inModal = isset($_GET['modal']); // true = chỉ trả về phần ruột để hiện trong hộp thoại nổi

// ---- 1. Thông tin sự kiện + người tạo + mô tả ----
$stmt = $pdo->prepare(
    'SELECT s.*, u.HoTen AS NguoiTao, u.Email AS EmailNguoiTao, c.MoTaChiTiet, c.ThongTinLienHe
     FROM sukien s
     JOIN nguoidung u ON u.ID = s.ID_NguoiTao
     LEFT JOIN chitiet_sukien c ON c.ID_SuKien = s.ID
     WHERE s.ID = :id'
);
$stmt->execute(['id' => $id]);
$ev = $stmt->fetch();

if (!$ev && $inModal) {
    http_response_code(404);
    exit('Không tìm thấy sự kiện.');
}
if (!$ev) {
    flash('error', 'Không tìm thấy sự kiện.');
    redirect_to('php/pages/Admin_events.php');
}

// ---- 2. Ảnh, loại vé ----
$stmt = $pdo->prepare('SELECT DuongDanAnh FROM hinhanh_sukien WHERE ID_SuKien = :id ORDER BY LaAnhBia DESC, ThuTu LIMIT 1');
$stmt->execute(['id' => $id]);
$image = $stmt->fetchColumn() ?: null;

$stmt = $pdo->prepare('SELECT TenLoaiVe, GiaVe, SoLuongPhatHanh, SoLuongDaBan, ThoiGianMoBan, ThoiGianDongBan FROM loaive WHERE ID_SuKien = :id ORDER BY ID');
$stmt->execute(['id' => $id]);
$tickets = $stmt->fetchAll();

// Tài khoản nhận tiền (có thể không có nếu sự kiện miễn phí)
$bank = null;
if (!empty($ev['ID_TaiKhoanNganHang'])) {
    $stmt = $pdo->prepare('SELECT TenNganHang, SoTaiKhoan, TenChuTaiKhoan FROM taikhoan_nganhang WHERE ID = :id');
    $stmt->execute(['id' => $ev['ID_TaiKhoanNganHang']]);
    $bank = $stmt->fetch() ?: null;
}

// ---- 3. Số vé theo từng trạng thái: confirmed / checked_in / cancelled ----
$stmt = $pdo->prepare('SELECT TrangThai, COUNT(*) FROM dangkysukien WHERE ID_SuKien = :id GROUP BY TrangThai');
$stmt->execute(['id' => $id]);
// Phép + giữ giá trị của mảng bên TRÁI, nên đặt kết quả truy vấn bên trái, giá trị 0 mặc định bên phải
$count = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) + ['confirmed' => 0, 'checked_in' => 0, 'cancelled' => 0];
$joined = $count['confirmed'] + $count['checked_in']; // số người đang giữ chỗ (không tính vé đã hủy)

// ---- 4. Danh sách người đăng ký (50 lượt mới nhất) ----
$stmt = $pdo->prepare(
    'SELECT d.MaVe, d.TrangThai, d.NgayDangKy, u.HoTen, u.Email, v.TenLoaiVe
     FROM dangkysukien d
     JOIN nguoidung u ON u.ID = d.ID_NguoiDung
     JOIN loaive v ON v.ID = d.ID_LoaiVe
     WHERE d.ID_SuKien = :id
     ORDER BY d.ID DESC
     LIMIT 50'
);
$stmt->execute(['id' => $id]);
$registrations = $stmt->fetchAll();

// ---- 5. Hiển thị ----
$actionUrl = h(BASE_URL . 'php/auth/Process-event-actions.php');

// Hộp thoại nổi: chỉ in phần ruột (không có header/menu), trang danh sách sẽ nhét vào hộp thoại
if ($inModal) {
    ?>
    <div class="modal-head">
        <h3>#<?= (int) $ev['ID'] ?> · <?= h($ev['TenSuKien']) ?></h3>
        <button type="button" class="modal-x" data-modal-close aria-label="Đóng">&times;</button>
    </div>
    <div class="modal-body">
        <?php require __DIR__ . '/../includes/Admin_event_detail_body.php'; ?>
        <div class="detail-section">
            <?php require __DIR__ . '/../includes/Admin_event_detail_actions.php'; ?>
        </div>
    </div>
    <?php
    exit;
}

// Trang riêng (dùng khi mở link trực tiếp)
require_once __DIR__ . '/../includes/Admin_layout.php';admin_layout_top('Chi tiết sự kiện #' . $ev['ID'], $ev['TenSuKien'], 'events');
?>
<section class="content-card">
    <?php require __DIR__ . '/../includes/Admin_event_detail_body.php'; ?>
</section>

<section class="content-card" id="reject">
    <h4 class="section-title">Thao tác</h4>
    <?php require __DIR__ . '/../includes/Admin_event_detail_actions.php'; ?>
</section>
<?php
admin_layout_bottom();
