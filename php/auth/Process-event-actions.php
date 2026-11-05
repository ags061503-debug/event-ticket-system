<?php
/**
 * XỬ LÝ CÁC NÚT THAO TÁC TRÊN SỰ KIỆN (chỉ nhận POST từ các form):
 *   - approve : admin duyệt sự kiện
 *   - reject  : admin từ chối sự kiện (bắt buộc ghi lý do)
 *   - delete  : admin xóa sự kiện bất kỳ, hoặc người tạo xóa sự kiện của chính mình
 * Xong thì lưu thông báo (flash) rồi chuyển về trang trước đó.
 */
require_once __DIR__ . '/../includes/Event_common.php';
require_once __DIR__ . '/../config/Database.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('php/pages/Home.php');
}
csrf_check();

$action  = (string) ($_POST['action'] ?? '');
$eventId = (int) ($_POST['id'] ?? 0);
$adminId = (int) $_SESSION['user_id'];

// Trang quay về sau khi xử lý xong
$backList = is_admin() ? 'php/pages/Admin_events.php' : 'php/pages/Myevents.php';
$backView = 'php/pages/Admin_event_detail.php?id=' . $eventId;

// Lấy sự kiện cần xử lý
$stmt = $pdo->prepare('SELECT ID, TenSuKien, ID_NguoiTao, TrangThaiDuyet FROM sukien WHERE ID = :id');
$stmt->execute(['id' => $eventId]);
$event = $stmt->fetch();

if (!$event) {
    flash('error', 'Không tìm thấy sự kiện.');
    redirect_to($backList);
}

switch ($action) {
    // ---------------- Duyệt ----------------
    case 'approve':
        if (!is_admin()) {
            redirect_to('php/pages/Home.php'); // người dùng thường không có quyền duyệt
        }
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE sukien SET TrangThaiDuyet = 'approved' WHERE ID = :id")
            ->execute(['id' => $eventId]);
        $pdo->prepare('UPDATE chitiet_sukien SET LyDoKhongDuyet = NULL WHERE ID_SuKien = :id')
            ->execute(['id' => $eventId]);
        $pdo->commit();
        flash('success', 'Đã duyệt sự kiện "' . $event['TenSuKien'] . '".');
        redirect_to(($_POST['from'] ?? '') === 'view' ? $backView : $backList);
        break;

    // ---------------- Từ chối ----------------
    case 'reject':
        if (!is_admin()) {
            redirect_to('php/pages/Home.php');
        }
        $reason = is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '';
        if ($reason === '' || mb_strlen($reason, 'UTF-8') > 1000) {
            flash('error', 'Vui lòng nhập lý do từ chối (tối đa 1000 ký tự).');
            redirect_to($backView);
        }
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE sukien SET TrangThaiDuyet = 'rejected' WHERE ID = :id")
            ->execute(['id' => $eventId]);
        $pdo->prepare('UPDATE chitiet_sukien SET LyDoKhongDuyet = :reason WHERE ID_SuKien = :id')
            ->execute(['reason' => $reason, 'id' => $eventId]);
        $pdo->commit();
        flash('success', 'Đã từ chối sự kiện "' . $event['TenSuKien'] . '".');
        redirect_to($backList);
        break;

    // ---------------- Xóa ----------------
    case 'delete':
        // Admin xóa được mọi sự kiện; người dùng chỉ xóa được sự kiện do mình tạo
        if (!is_admin() && (int) $event['ID_NguoiTao'] !== $adminId) {
            flash('error', 'Bạn không có quyền xóa sự kiện này.');
            redirect_to($backList);
        }

        // Đã có người đăng ký thì không được xóa (sẽ mất dữ liệu vé của họ)
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM dangkysukien WHERE ID_SuKien = :id');
        $stmt->execute(['id' => $eventId]);
        if ((int) $stmt->fetchColumn() > 0) {
            flash('error', 'Sự kiện đã có người đăng ký nên không thể xóa.');
            redirect_to($backList);
        }

        // Ghi nhớ các file ảnh để xóa khỏi ổ đĩa sau khi xóa database
        $files = $pdo->prepare('SELECT DuongDanAnh FROM hinhanh_sukien WHERE ID_SuKien = :id');
        $files->execute(['id' => $eventId]);
        $paths = $files->fetchAll(PDO::FETCH_COLUMN);

        // Các bảng con (loaive, hinhanh_sukien, chitiet_sukien...) tự bị xóa theo (ON DELETE CASCADE)
        $pdo->prepare('DELETE FROM sukien WHERE ID = :id')->execute(['id' => $eventId]);
        foreach ($paths as $path) {
            delete_upload($path);
        }

        flash('success', 'Đã xóa sự kiện "' . $event['TenSuKien'] . '".');
        redirect_to($backList);
        break;

    default:
        redirect_to($backList);
}
