<?php
/**
 * NỘI DUNG CHI TIẾT SỰ KIỆN CHO ADMIN - dùng chung cho trang riêng (Admin_event_detail.php)
 * và hộp thoại nổi trên danh sách (Admin_event_detail.php?id=..&modal=1).
 * Cần các biến: $ev, $image, $tickets, $bank, $count, $joined, $registrations
 */

// Khai báo kiểu cho trình soạn thảo: các biến này do file gọi (Admin_event_detail.php) tạo ra,
// nên nếu thiếu dòng này VS Code sẽ gạch đỏ "Undefined variable". Không ảnh hưởng khi chạy.
/** @var array      $ev            Thông tin sự kiện + người tạo */
/** @var string|null $image        Đường dẫn ảnh bìa (có thể rỗng) */
/** @var array      $tickets       Danh sách loại vé */
/** @var array|null $bank          Tài khoản nhận tiền (null nếu miễn phí) */
/** @var array      $count         Đếm vé theo trạng thái: confirmed, checked_in, cancelled */
/** @var int        $joined        Số người đã đăng ký */
/** @var array      $registrations Danh sách đăng ký */
$money = fn($v): string => $v > 0 ? number_format((float) $v, 0, ',', '.') . ' đ' : 'Miễn phí';
?>
<?php if ($image): ?>
    <img class="detail-image" src="<?= h(event_image_url($image)) ?>" alt="">
<?php endif; ?>

<dl class="detail-grid">
    <div>
        <dt>Trạng thái duyệt</dt>
        <dd><?= approval_badge($ev['TrangThaiDuyet']) ?></dd>
    </div>
    <div>
        <dt>Người tạo</dt>
        <dd><?= h($ev['NguoiTao']) ?> (<?= h($ev['EmailNguoiTao']) ?>)</dd>
    </div>
    <div>
        <dt>Loại sự kiện</dt>
        <dd><?= h(EVENT_CATEGORIES[$ev['DanhMuc']] ?? $ev['DanhMuc']) ?></dd>
    </div>
    <div>
        <dt>Địa điểm</dt>
        <dd><?= h($ev['DiaDiem']) ?></dd>
    </div>
    <div>
        <dt>Bắt đầu</dt>
        <dd><?= h(format_datetime($ev['ThoiGianBatDau'])) ?></dd>
    </div>
    <div>
        <dt>Kết thúc</dt>
        <dd><?= h(format_datetime($ev['ThoiGianKetThuc'])) ?></dd>
    </div>
    <div>
        <dt>Mở bán vé</dt>
        <dd><?= $ev['ThoiGianMoBan'] ? h(format_datetime($ev['ThoiGianMoBan'])) : '—' ?></dd>
    </div>
    <div>
        <dt>Đóng bán vé</dt>
        <dd><?= $ev['ThoiGianDongBan'] ? h(format_datetime($ev['ThoiGianDongBan'])) : '—' ?></dd>
    </div>
    <div>
        <dt>Số lượng tối đa</dt>
        <dd><?= (int) $ev['SoLuongToiDa'] ?></dd>
    </div>
    <div>
        <dt>Ngày tạo</dt>
        <dd><?= h(format_datetime($ev['NgayTao'])) ?></dd>
    </div>
</dl>

<?php if ($ev['TrangThaiDuyet'] === 'rejected' && $ev['LyDoKhongDuyet']): ?>
    <div class="alert alert-error"><strong>Lý do từ chối:</strong> <?= h($ev['LyDoKhongDuyet']) ?></div>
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
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Loại vé</th>
                    <th>Giá</th>
                    <th>Đã bán / phát hành</th>
                    <th>Thời gian bán</th>
                </tr>
            </thead>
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
            <div>
                <dt>Ngân hàng</dt>
                <dd><?= h($bank['TenNganHang']) ?></dd>
            </div>
            <div>
                <dt>Số tài khoản</dt>
                <dd><?= h($bank['SoTaiKhoan']) ?></dd>
            </div>
            <div>
                <dt>Chủ tài khoản</dt>
                <dd><?= h($bank['TenChuTaiKhoan']) ?></dd>
            </div>
        </dl>
    <?php else: ?>
        <p class="detail-text">Không có (sự kiện miễn phí).</p>
    <?php endif; ?>
</div>

<div class="detail-section">
    <h4>Người tham dự và trạng thái vé</h4>
    <dl class="detail-grid">
        <div>
            <dt>Đã đăng ký / số lượng tối đa</dt>
            <dd><?= $joined ?> / <?= (int) $ev['SoLuongToiDa'] ?></dd>
        </div>
        <div>
            <dt>Còn trống</dt>
            <dd><?= max(0, (int) $ev['SoLuongToiDa'] - $joined) ?></dd>
        </div>
        <div>
            <dt>Vé đã xác nhận</dt>
            <dd><?= (int) $count['confirmed'] ?></dd>
        </div>
        <div>
            <dt>Vé đã check-in</dt>
            <dd><?= (int) $count['checked_in'] ?></dd>
        </div>
        <div>
            <dt>Vé đã hủy</dt>
            <dd><?= (int) $count['cancelled'] ?></dd>
        </div>
    </dl>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Mã vé</th>
                    <th>Người đăng ký</th>
                    <th>Loại vé</th>
                    <th>Ngày đăng ký</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$registrations): ?>
                    <tr>
                        <td colspan="5" class="table-empty">Chưa có ai đăng ký.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($registrations as $r): ?>
                    <tr>
                        <td><?= h($r['MaVe']) ?></td>
                        <td>
                            <div class="cell-title"><?= h($r['HoTen']) ?></div>
                            <div class="cell-sub"><?= h($r['Email']) ?></div>
                        </td>
                        <td><?= h($r['TenLoaiVe']) ?></td>
                        <td><?= h(format_datetime($r['NgayDangKy'])) ?></td>
                        <td><?= ticket_status_badge($r['TrangThai']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>