<?php
/**
 * CÁC NÚT THAO TÁC (Duyệt / Từ chối / Xóa) trong chi tiết sự kiện của admin.
 * Cần: $ev, $actionUrl, $inModal (true = đang nằm trong hộp thoại nổi).
 * Trong hộp thoại, thao tác xong sẽ quay về danh sách; ở trang riêng thì quay lại trang chi tiết.
 */

// Khai báo kiểu cho trình soạn thảo: các biến này do file gọi tạo ra (xem ghi chú ở Admin_event_detail_body.php).
/** @var array  $ev        Thông tin sự kiện */
/** @var string $actionUrl Địa chỉ xử lý thao tác (đã escape) */
/** @var bool   $inModal   true = đang nằm trong hộp thoại nổi */
?>
<div class="row-actions row-actions--start">
    <?php if ($inModal): ?>
        <button type="button" class="btn btn-light" data-modal-close>Đóng</button>
    <?php else: ?>
        <a class="btn btn-light" href="<?= h(BASE_URL) ?>php/pages/Admin_events.php">&laquo; Quay lại danh sách</a>
    <?php endif; ?>

    <?php if ($ev['TrangThaiDuyet'] !== 'approved'): ?>
        <form method="post" action="<?= $actionUrl ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="approve">
            <input type="hidden" name="id" value="<?= (int) $ev['ID'] ?>">
            <?php if (!$inModal): ?><input type="hidden" name="from" value="view"><?php endif; ?>
            <button type="submit" class="btn btn-success">Duyệt sự kiện</button>
        </form>
    <?php endif; ?>

    <form method="post" action="<?= $actionUrl ?>" onsubmit="return confirm('Xóa sự kiện này? Không thể hoàn tác.')">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int) $ev['ID'] ?>">
        <button type="submit" class="btn btn-danger">Xóa sự kiện</button>
    </form>
</div>

<?php if ($ev['TrangThaiDuyet'] === 'pending'): ?>
    <form method="post" action="<?= $actionUrl ?>" class="reject-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reject">
        <input type="hidden" name="id" value="<?= (int) $ev['ID'] ?>">
        <div class="form-group">
            <label for="reason<?= $inModal ? '-modal' : '' ?>">Từ chối sự kiện: nhập lý do (người tạo sẽ nhìn thấy)</label>
            <textarea id="reason<?= $inModal ? '-modal' : '' ?>" name="reason" class="input" rows="3" maxlength="1000" required
                      placeholder="Ví dụ: Thông tin địa điểm chưa rõ ràng..."></textarea>
        </div>
        <button type="submit" class="btn btn-danger">Từ chối sự kiện</button>
    </form>
<?php endif; ?>
