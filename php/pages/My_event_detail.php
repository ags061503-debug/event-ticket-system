<?php
/**
 * CHI TIẾT MỘT SỰ KIỆN CỦA TÔI (My_event_detail.php?id=...).
 * Chỉ trả về phần ruột HTML để trang "Sự kiện của tôi" hiện trong hộp thoại nổi.
 * Chỉ chủ sự kiện mới xem được; mở trực tiếp bằng trình duyệt thì chuyển về trang danh sách.
 */
require_once __DIR__ . '/../includes/Event_common.php';
require_once __DIR__ . '/../config/Database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Vui lòng đăng nhập.');
}
// Người dùng mở link trực tiếp (không qua hộp thoại) -> về trang danh sách
if (!isset($_GET['modal'])) {
    redirect_to('php/pages/Myevents.php');
}

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT s.*, c.MoTaChiTiet, c.ThongTinLienHe
     FROM sukien s
     LEFT JOIN chitiet_sukien c ON c.ID_SuKien = s.ID
     WHERE s.ID = :id AND s.ID_NguoiTao = :uid'
);
$stmt->execute(['id' => $id, 'uid' => (int) $_SESSION['user_id']]);
$ev = $stmt->fetch();
if (!$ev) {
    http_response_code(404);
    exit('Không tìm thấy sự kiện.');
}

$image = event_cover_path($pdo, $id);

$stmt = $pdo->prepare('SELECT TenLoaiVe, GiaVe, SoLuongPhatHanh, SoLuongDaBan, ThoiGianMoBan, ThoiGianDongBan FROM loaive WHERE ID_SuKien = :id ORDER BY ID');
$stmt->execute(['id' => $id]);
$tickets = $stmt->fetchAll();

$bank = null;
if (!empty($ev['ID_TaiKhoanNganHang'])) {
    $stmt = $pdo->prepare('SELECT TenNganHang, SoTaiKhoan, TenChuTaiKhoan FROM taikhoan_nganhang WHERE ID = :id');
    $stmt->execute(['id' => $ev['ID_TaiKhoanNganHang']]);
    $bank = $stmt->fetch() ?: null;
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM dangkysukien WHERE ID_SuKien = :id AND TrangThai IN ('confirmed', 'checked_in')");
$stmt->execute(['id' => $id]);
$joined = (int) $stmt->fetchColumn();

$money = fn($v): string => $v > 0 ? number_format((float) $v, 0, ',', '.') . ' đ' : 'Miễn phí';
$stateLabel = $ev['TrangThai'] === 'cancelled' ? 'Đã hủy' : 'Đang hoạt động';
?>
<div class="modal-head">
    <h3><?= h($ev['TenSuKien']) ?></h3>
    <button type="button" class="modal-x" data-modal-close aria-label="Đóng">&times;</button>
</div>
<div class="modal-body">
    <?php if ($image): ?>
        <img class="detail-image" src="<?= h(event_image_url($image)) ?>" alt="">
    <?php endif; ?>

    <dl class="detail-grid">
        <div><dt>Trạng thái duyệt</dt><dd><?= h(['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Bị từ chối'][$ev['TrangThaiDuyet']] ?? $ev['TrangThaiDuyet']) ?></dd></div>
        <div><dt>Trạng thái</dt><dd><?= h($stateLabel) ?></dd></div>
        <div><dt>Loại sự kiện</dt><dd><?= h(EVENT_CATEGORIES[$ev['DanhMuc']] ?? $ev['DanhMuc']) ?></dd></div>
        <div><dt>Địa điểm</dt><dd><?= h($ev['DiaDiem']) ?></dd></div>
        <div><dt>Bắt đầu</dt><dd><?= h(format_datetime($ev['ThoiGianBatDau'])) ?></dd></div>
        <div><dt>Kết thúc</dt><dd><?= h(format_datetime($ev['ThoiGianKetThuc'])) ?></dd></div>
        <div><dt>Mở bán vé</dt><dd><?= $ev['ThoiGianMoBan'] ? h(format_datetime($ev['ThoiGianMoBan'])) : '—' ?></dd></div>
        <div><dt>Đóng bán vé</dt><dd><?= $ev['ThoiGianDongBan'] ? h(format_datetime($ev['ThoiGianDongBan'])) : '—' ?></dd></div>
        <div><dt>Đã đăng ký / sức chứa</dt><dd><?= $joined ?> / <?= (int) $ev['SoLuongToiDa'] ?></dd></div>
        <div><dt>Ngày tạo</dt><dd><?= h(format_datetime($ev['NgayTao'])) ?></dd></div>
    </dl>

    <?php if ($ev['TrangThaiDuyet'] === 'rejected' && $ev['LyDoKhongDuyet']): ?>
        <div class="detail-reject"><strong>Lý do từ chối:</strong> <?= h($ev['LyDoKhongDuyet']) ?></div>
    <?php endif; ?>

    <div class="detail-section">
        <h4>Mô tả</h4>
        <p class="detail-text"><?= $ev['MoTaChiTiet'] ? h($ev['MoTaChiTiet']) : 'Không có mô tả.' ?></p>
        <?php if ($ev['ThongTinLienHe']): ?>
            <p class="detail-text"><strong>Liên hệ:</strong> <?= h($ev['ThongTinLienHe']) ?></p>
        <?php endif; ?>
    </div>

    <div class="detail-section">
        <h4>Loại vé</h4>
        <div class="detail-table-wrap">
            <table class="detail-table">
                <thead><tr><th>Loại vé</th><th>Giá</th><th>Đã bán / phát hành</th><th>Thời gian bán</th></tr></thead>
                <tbody>
                <?php foreach ($tickets as $t): ?>
                    <tr>
                        <td><?= h($t['TenLoaiVe']) ?></td>
                        <td><?= $money($t['GiaVe']) ?></td>
                        <td><?= (int) $t['SoLuongDaBan'] ?> / <?= (int) $t['SoLuongPhatHanh'] ?></td>
                        <td><?= ($t['ThoiGianMoBan'] || $t['ThoiGianDongBan'])
                                ? h(format_datetime($t['ThoiGianMoBan'])) . ' → ' . h(format_datetime($t['ThoiGianDongBan']))
                                : 'Theo sự kiện' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="detail-section">
        <h4>Tài khoản nhận tiền</h4>
        <?php if ($bank): ?>
            <dl class="detail-grid">
                <div><dt>Ngân hàng</dt><dd><?= h($bank['TenNganHang']) ?></dd></div>
                <div><dt>Số tài khoản</dt><dd><?= h($bank['SoTaiKhoan']) ?></dd></div>
                <div><dt>Chủ tài khoản</dt><dd><?= h($bank['TenChuTaiKhoan']) ?></dd></div>
            </dl>
        <?php else: ?>
            <p class="detail-text">Không có (sự kiện miễn phí).</p>
        <?php endif; ?>
    </div>
</div>
