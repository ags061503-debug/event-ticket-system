<?php
/**
 * ADMIN: DANH SÁCH SỰ KIỆN.
 * Tìm kiếm + lọc theo trạng thái duyệt + phân trang. Sự kiện mới nhất nằm trên đầu.
 * Các nút Duyệt / Từ chối (nằm trong cột Trạng thái duyệt) và Xóa là form POST gửi tới php/auth/Process-event-actions.php.
 */
require_once __DIR__ . '/../includes/Event_common.php';
require_once __DIR__ . '/../config/Database.php';
require_admin();

// ---- 1. Đọc điều kiện tìm kiếm / lọc từ địa chỉ (GET) ----
$q        = trim((string) ($_GET['q'] ?? ''));
$approval = (string) ($_GET['approval'] ?? '');
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 10;

$where  = [];
$params = [];
if ($q !== '') {
    // Mỗi tham số chỉ được dùng 1 lần nên phải đặt tên khác nhau (:q1, :q2, :q3)
    $where[]      = '(s.TenSuKien LIKE :q1 OR s.DiaDiem LIKE :q2 OR u.HoTen LIKE :q3)';
    $params['q1'] = $params['q2'] = $params['q3'] = '%' . $q . '%';
}
if (in_array($approval, ['pending', 'approved', 'rejected'], true)) {
    $where[]            = 's.TrangThaiDuyet = :approval';
    $params['approval'] = $approval;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// ---- 2. Đếm tổng số dòng để chia trang ----
$stmt = $pdo->prepare("SELECT COUNT(*) FROM sukien s JOIN nguoidung u ON u.ID = s.ID_NguoiTao $whereSql");
$stmt->execute($params);
$total      = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

// ---- 3. Lấy các dòng của trang hiện tại (ID giảm dần = mới nhất lên đầu) ----
$stmt = $pdo->prepare(
    "SELECT s.ID, s.TenSuKien, s.DanhMuc, s.DiaDiem, s.ThoiGianBatDau, s.ThoiGianKetThuc,
            s.SoLuongToiDa, s.TrangThaiDuyet, u.HoTen AS NguoiTao,
            (SELECT COUNT(*) FROM dangkysukien d
              WHERE d.ID_SuKien = s.ID AND d.TrangThai <> 'cancelled') AS DaDangKy,
            (SELECT h.DuongDanAnh FROM hinhanh_sukien h
              WHERE h.ID_SuKien = s.ID ORDER BY h.LaAnhBia DESC, h.ThuTu LIMIT 1) AS Anh
     FROM sukien s
     JOIN nguoidung u ON u.ID = s.ID_NguoiTao
     $whereSql
     ORDER BY s.ID DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$events = $stmt->fetchAll();

// ---- 4. Hiển thị ----
require_once __DIR__ . '/../includes/Admin_layout.php';admin_layout_top('Quản lý sự kiện', 'Duyệt và theo dõi sự kiện do người dùng tạo', 'events');

$actionUrl = h(BASE_URL . 'php/auth/Process-event-actions.php');
?>
<section class="content-card">
    <form class="toolbar" method="get">
        <input type="search" name="q" class="input" placeholder="Tìm theo tên, địa điểm, người tạo..."
               value="<?= h($q) ?>" autocomplete="off">
        <select name="approval" class="input">
            <option value="">Tất cả trạng thái duyệt</option>
            <option value="pending" <?= $approval === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
            <option value="approved" <?= $approval === 'approved' ? 'selected' : '' ?>>Đã duyệt</option>
            <option value="rejected" <?= $approval === 'rejected' ? 'selected' : '' ?>>Từ chối</option>
        </select>
        <button type="submit" class="btn btn-primary">Tìm kiếm</button>
        <span class="toolbar-info">Tổng: <?= number_format($total, 0, ',', '.') ?> sự kiện</span>
    </form>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Mã</th>
                    <th>Sự kiện</th>
                    <th>Thời gian</th>
                    <th>Người tạo</th>
                    <th>Đã đăng ký</th>
                    <th>Trạng thái duyệt</th>
                    <th class="col-actions">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$events): ?>
                <tr><td colspan="7" class="table-empty">Không có sự kiện phù hợp.</td></tr>
            <?php endif; ?>

            <?php foreach ($events as $ev): ?>
                <?php
                $percent  = $ev['SoLuongToiDa'] > 0 ? min(100, round($ev['DaDangKy'] / $ev['SoLuongToiDa'] * 100)) : 0;
                $viewLink = h(BASE_URL . 'php/pages/Admin_event_detail.php?id=' . $ev['ID']);
                ?>
                <tr>
                    <td>#<?= (int) $ev['ID'] ?></td>
                    <td>
                        <div class="event-cell">
                            <?php if ($ev['Anh']): ?>
                                <img class="event-thumb" src="<?= h(event_image_url($ev['Anh'])) ?>" alt="">
                            <?php else: ?>
                                <div class="event-thumb event-thumb--empty"><?= h(mb_strtoupper(mb_substr($ev['TenSuKien'], 0, 1, 'UTF-8'), 'UTF-8')) ?></div>
                            <?php endif; ?>
                            <div>
                                <a class="cell-title" href="<?= $viewLink ?>" data-view-event><?= h($ev['TenSuKien']) ?></a>
                                <div class="cell-sub"><?= h(EVENT_CATEGORIES[$ev['DanhMuc']] ?? $ev['DanhMuc']) ?> · <?= h($ev['DiaDiem']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div><?= h(format_datetime($ev['ThoiGianBatDau'])) ?></div>
                        <div class="cell-sub">đến <?= h(format_datetime($ev['ThoiGianKetThuc'])) ?></div>
                    </td>
                    <td><?= h($ev['NguoiTao']) ?></td>
                    <td>
                        <div class="cell-title"><?= (int) $ev['DaDangKy'] ?> / <?= (int) $ev['SoLuongToiDa'] ?></div>
                        <div class="progress"><div class="progress-bar" style="width:<?= $percent ?>%"></div></div>
                    </td>
                    <td>
                        <?php if ($ev['TrangThaiDuyet'] === 'pending'): ?>
                            <?php /* Chờ duyệt: hiện 2 nút. Bấm xong trang tải lại và ô này chuyển thành nhãn "Đã duyệt" / "Từ chối" */ ?>
                            <div class="row-actions row-actions--start">
                                <form method="post" action="<?= $actionUrl ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="id" value="<?= (int) $ev['ID'] ?>">
                                    <button type="submit" class="btn btn-sm btn-success">Duyệt</button>
                                </form>
                                <?php /* Từ chối bắt buộc có lý do: hỏi nhanh bằng hộp thoại, bỏ trống hoặc bấm Hủy thì không gửi */ ?>
                                <form method="post" action="<?= $actionUrl ?>"
                                      onsubmit="var r = prompt('Nhập lý do từ chối sự kiện này:'); if (!r || !r.trim()) { return false; } this.reason.value = r.trim(); return true;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="id" value="<?= (int) $ev['ID'] ?>">
                                    <input type="hidden" name="reason" value="">
                                    <button type="submit" class="btn btn-sm btn-danger">Từ chối</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <?= approval_badge($ev['TrangThaiDuyet']) ?>
                        <?php endif; ?>
                    </td>
                    <td class="col-actions">
                        <div class="row-actions">
                            <a class="btn btn-sm btn-light" href="<?= $viewLink ?>" data-view-event>Xem</a>

                            <form method="post" action="<?= $actionUrl ?>"
                                  onsubmit="return confirm('Xóa sự kiện này? Không thể hoàn tác.')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $ev['ID'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="pagination"><?= pagination_html($page, $totalPages, ['q' => $q, 'approval' => $approval]) ?></div>
</section>

<!-- Hộp thoại chi tiết sự kiện: nổi lên trên danh sách -->
<div class="modal-overlay" id="event-modal" hidden>
    <div class="modal-box" role="dialog" aria-modal="true" id="event-modal-box"></div>
</div>

<script>
(function () {
    var overlay = document.getElementById('event-modal');
    var box = document.getElementById('event-modal-box');

    function closeModal() {
        overlay.hidden = true;
        box.innerHTML = '';
        document.body.style.overflow = '';
    }

    function openModal(url) {
        box.innerHTML = '<p class="modal-loading">Đang tải...</p>';
        overlay.hidden = false;
        document.body.style.overflow = 'hidden';

        fetch(url + '&modal=1', { credentials: 'same-origin' })
            .then(function (res) {
                if (!res.ok || res.redirected) { throw new Error('http ' + res.status); }
                return res.text();
            })
            .then(function (html) { box.innerHTML = html; box.scrollTop = 0; })
            .catch(function () {
                // Không tải được (hết phiên đăng nhập...) thì mở trang chi tiết bình thường
                window.location.href = url;
            });
    }

    // Bấm "Xem" hoặc tên sự kiện: mở hộp thoại (giữ Ctrl / chuột giữa thì vẫn mở tab mới như thường)
    document.addEventListener('click', function (e) {
        var link = e.target.closest('[data-view-event]');
        if (link && !e.ctrlKey && !e.metaKey && !e.shiftKey && e.button === 0) {
            e.preventDefault();
            openModal(link.getAttribute('href'));
            return;
        }
        if (e.target === overlay || e.target.closest('[data-modal-close]')) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !overlay.hidden) { closeModal(); }
    });
})();
</script>
<?php
admin_layout_bottom();
