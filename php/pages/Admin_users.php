<?php
/**
 * ADMIN: DANH SÁCH NGƯỜI DÙNG (chỉ xem). Tìm kiếm + lọc vai trò + phân trang.
 */
require_once __DIR__ . '/../includes/Event_common.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../includes/Helpers.php'; // avatar_initial(), avatar_url()
require_admin();

// ---- 1. Điều kiện tìm kiếm / lọc ----
$q       = trim((string) ($_GET['q'] ?? ''));
$role    = (string) ($_GET['role'] ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where  = [];
$params = [];
if ($q !== '') {
    $where[]      = '(HoTen LIKE :q1 OR Email LIKE :q2 OR SoDienThoai LIKE :q3)';
    $params['q1'] = $params['q2'] = $params['q3'] = '%' . $q . '%';
}
if (in_array($role, ['admin', 'user'], true)) {
    $where[]        = 'VaiTro = :role';
    $params['role'] = $role;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// ---- 2. Đếm + lấy dữ liệu trang hiện tại ----
$stmt = $pdo->prepare("SELECT COUNT(*) FROM nguoidung $whereSql");
$stmt->execute($params);
$total      = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT ID, HoTen, Email, SoDienThoai, VaiTro, AnhDaiDien, NgayTao,
            (SELECT COUNT(*) FROM sukien s WHERE s.ID_NguoiTao = nguoidung.ID) AS SoSuKienTao,
            (SELECT COUNT(*) FROM dangkysukien d
              WHERE d.ID_NguoiDung = nguoidung.ID AND d.TrangThai <> 'cancelled') AS SoVe
     FROM nguoidung
     $whereSql
     ORDER BY ID DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$users = $stmt->fetchAll();

// ---- 3. Hiển thị ----
require_once __DIR__ . '/../includes/Admin_layout.php';admin_layout_top('Quản lý người dùng', 'Xem và tìm kiếm tài khoản', 'users');
?>
<section class="content-card">
    <form class="toolbar" method="get">
        <input type="search" name="q" class="input" placeholder="Tìm theo tên, email, số điện thoại..."
               value="<?= h($q) ?>" autocomplete="off">
        <select name="role" class="input">
            <option value="">Tất cả vai trò</option>
            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Quản trị viên</option>
            <option value="user" <?= $role === 'user' ? 'selected' : '' ?>>Người dùng</option>
        </select>
        <button type="submit" class="btn btn-primary">Tìm kiếm</button>
        <span class="toolbar-info">Tổng: <?= number_format($total, 0, ',', '.') ?> người dùng</span>
    </form>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>ID</th><th>Người dùng</th><th>Số điện thoại</th><th>Vai trò</th>
                    <th>Sự kiện đã tạo</th><th>Vé đã đăng ký</th><th>Ngày tạo</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$users): ?>
                <tr><td colspan="7" class="table-empty">Không có người dùng phù hợp.</td></tr>
            <?php endif; ?>

            <?php foreach ($users as $u): ?>
                <?php $avatar = avatar_url(BASE_URL, $u['AnhDaiDien']); ?>
                <tr>
                    <td><?= (int) $u['ID'] ?></td>
                    <td>
                        <div class="user-cell">
                            <span class="avatar avatar-sm">
                                <?php if ($avatar): ?>
                                    <img src="<?= h($avatar) ?>" alt="">
                                <?php else: ?>
                                    <?= h(avatar_initial($u['HoTen'])) ?>
                                <?php endif; ?>
                            </span>
                            <div>
                                <div class="cell-title"><?= h($u['HoTen']) ?></div>
                                <div class="cell-sub"><?= h($u['Email']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= h($u['SoDienThoai'] ?: '—') ?></td>
                    <td><span class="badge badge-<?= $u['VaiTro'] === 'admin' ? 'info' : 'muted' ?>"><?= $u['VaiTro'] === 'admin' ? 'Quản trị viên' : 'Người dùng' ?></span></td>
                    <td><?= (int) $u['SoSuKienTao'] ?></td>
                    <td><?= (int) $u['SoVe'] ?></td>
                    <td><?= h(date('d/m/Y', strtotime($u['NgayTao']))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="pagination"><?= pagination_html($page, $totalPages, ['q' => $q, 'role' => $role]) ?></div>
</section>
<?php
admin_layout_bottom();
