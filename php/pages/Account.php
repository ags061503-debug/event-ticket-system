<?php
session_start();

$base_url = '/event-ticket-system/';

// Chưa đăng nhập thì quay lại trang đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'php/pages/Login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$e = fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

// Chữ cái đầu tiên trong tên, dùng cho ảnh đại diện mặc định
function avatar_initial(string $name): string
{
    if (preg_match('/\p{L}/u', $name, $m)) {
        return mb_strtoupper($m[0], 'UTF-8');
    }
    return 'U';
}

try {
    $stmt = $pdo->prepare(
        'SELECT ID, HoTen, Email, SoDienThoai, GioiTinh, NgaySinh, AnhDaiDien
         FROM NguoiDung
         WHERE ID = :id'
    );
    $stmt->execute(['id' => (int) $_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch (PDOException $ex) {
    error_log('Account page error: ' . $ex->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Không thể tải thông tin tài khoản. Hãy kiểm tra bảng NguoiDung đã có đủ các cột GioiTinh, NgaySinh và AnhDaiDien chưa.');
}

// Tài khoản đã bị xóa khỏi database thì hủy phiên đăng nhập
if (!$user) {
    session_unset();
    session_destroy();
    header('Location: ' . $base_url . 'php/pages/Login.php');
    exit();
}

// Token chống CSRF cho form cập nhật
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$fullname  = (string) $user['HoTen'];
$initial   = avatar_initial($fullname);
$avatarUrl = !empty($user['AnhDaiDien'])
    ? $base_url . 'uploads/avatars/' . rawurlencode($user['AnhDaiDien'])
    : '';
$gender    = (string) ($user['GioiTinh'] ?? '');
$today     = (new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thông tin tài khoản</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    >
    <link rel="stylesheet" href="<?= $e($base_url) ?>assets/css/Account.css">
</head>
<body>
    <header class="top-bar"></header>

    <div class="account-container">
        <div class="breadcrumb">
            <a href="<?= $e($base_url) ?>index.php">Trang chủ</a>
            <i class="fa-solid fa-chevron-right"></i>
            <span>Thông tin tài khoản</span>
        </div>

        <div class="account-layout">
            <aside class="sidebar">
                <div class="user-dropdown">
                    <div class="avatar-sm" id="user-avatar-sm-container">
                        <img
                            <?php if ($avatarUrl !== ''): ?>src="<?= $e($avatarUrl) ?>"<?php endif; ?>
                            alt="Ảnh đại diện"
                            id="user-avatar-sm-img"
                            <?= $avatarUrl === '' ? 'hidden' : '' ?>
                        >
                        <span
                            class="avatar-initial"
                            id="user-avatar-sm-initial"
                            <?= $avatarUrl !== '' ? 'hidden' : '' ?>
                        ><?= $e($initial) ?></span>
                    </div>
                    <div class="user-info-sm">
                        <span class="label">Tài khoản của</span>
                        <span class="username" id="user-name-dropdown"><?= $e($fullname) ?></span>
                    </div>
                </div>

                <nav class="sidebar-menu">
                    <a href="<?= $e($base_url) ?>php/pages/Account.php" class="menu-item active">
                        <i class="fa-regular fa-user"></i>
                        <span>Thông tin tài khoản</span>
                        <i class="fa-solid fa-chevron-right arrow"></i>
                    </a>
                    <a href="#" class="menu-item">
                        <i class="fa-solid fa-receipt"></i>
                        <span>Đơn hàng của tôi</span>
                        <i class="fa-solid fa-chevron-right arrow"></i>
                    </a>
                    <a href="#" class="menu-item">
                        <i class="fa-regular fa-calendar-check"></i>
                        <span>Sự kiện của tôi</span>
                    </a>
                    <a href="<?= $e($base_url) ?>php/auth/logout.php" class="menu-item">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span>Đăng xuất</span>
                    </a>
                </nav>
            </aside>

            <main class="main-content">
                <h2 class="page-title">Thông tin tài khoản</h2>

                <form
                    id="account-form"
                    class="account-form"
                    action="<?= $e($base_url) ?>php/auth/process-account.php"
                    method="POST"
                    enctype="multipart/form-data"
                    novalidate
                >
                    <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="remove_avatar" id="remove-avatar" value="0">

                    <div class="profile-header">
                        <div class="avatar-wrap">
                            <div class="avatar-lg" id="user-avatar-lg-container">
                                <img
                                    <?php if ($avatarUrl !== ''): ?>src="<?= $e($avatarUrl) ?>"<?php endif; ?>
                                    alt="Ảnh đại diện"
                                    id="user-avatar-lg-img"
                                    <?= $avatarUrl === '' ? 'hidden' : '' ?>
                                >
                                <span
                                    class="avatar-initial"
                                    id="user-avatar-lg-initial"
                                    <?= $avatarUrl !== '' ? 'hidden' : '' ?>
                                ><?= $e($initial) ?></span>
                            </div>

                            <button
                                type="button"
                                class="avatar-camera"
                                id="avatar-camera"
                                aria-label="Đổi ảnh đại diện"
                                hidden
                            >
                                <i class="fa-solid fa-camera"></i>
                            </button>

                            <input
                                type="file"
                                id="avatar-input"
                                name="avatar"
                                accept="image/jpeg,image/png,image/webp"
                                hidden
                            >
                        </div>

                        <div class="profile-name">
                            <span id="user-name-display"><?= $e($fullname) ?></span>
                            <button
                                type="button"
                                class="edit-icon"
                                id="edit-icon"
                                title="Chỉnh sửa"
                                aria-label="Chỉnh sửa thông tin"
                            >
                                <i class="fa-solid fa-pen"></i>
                            </button>
                        </div>

                        <button type="button" class="avatar-remove" id="avatar-remove" hidden>
                            Xóa ảnh
                        </button>
                        <span class="error-message avatar-error" data-error-for="avatar"></span>
                    </div>

                    <p class="profile-hint">
                        Cung cấp thông tin chính xác sẽ hỗ trợ bạn trong quá trình mua vé,
                        hoặc khi cần xác thực vé
                    </p>

                    <div class="info-form">
                        <div class="info-field">
                            <label class="info-label" for="fullname">Họ và tên</label>
                            <input
                                type="text"
                                id="fullname"
                                name="fullname"
                                value="<?= $e($fullname) ?>"
                                maxlength="100"
                                autocomplete="name"
                                readonly
                            >
                            <span class="error-message" data-error-for="fullname"></span>
                        </div>

                        <div class="info-field">
                            <label class="info-label" for="phone">Số điện thoại</label>
                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                value="<?= $e($user['SoDienThoai'] ?? '') ?>"
                                placeholder="Chưa cập nhật"
                                maxlength="10"
                                inputmode="numeric"
                                autocomplete="tel"
                                readonly
                            >
                            <span class="error-message" data-error-for="phone"></span>
                        </div>

                        <div class="info-field is-locked">
                            <label class="info-label" for="email">Email</label>
                            <input
                                type="email"
                                id="email"
                                value="<?= $e($user['Email']) ?>"
                                readonly
                                tabindex="-1"
                            >
                        </div>

                        <div class="info-field">
                            <label class="info-label" for="birthdate">Ngày tháng năm sinh</label>
                            <input
                                type="date"
                                id="birthdate"
                                name="birthdate"
                                value="<?= $e($user['NgaySinh'] ?? '') ?>"
                                min="1900-01-01"
                                max="<?= $e($today) ?>"
                                autocomplete="bday"
                                readonly
                            >
                            <span class="error-message" data-error-for="birthdate"></span>
                        </div>

                        <div class="info-field">
                            <span class="info-label" id="gender-label">Giới tính</span>
                            <div class="gender-group" role="radiogroup" aria-labelledby="gender-label">
                                <?php foreach (['Nam', 'Nữ', 'Khác'] as $option): ?>
                                    <label class="gender-option">
                                        <input
                                            type="radio"
                                            name="gender"
                                            value="<?= $e($option) ?>"
                                            <?= $gender === $option ? 'checked' : '' ?>
                                            disabled
                                        >
                                        <span><?= $e($option) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <span class="error-message" data-error-for="gender"></span>
                        </div>

                        <div
                            id="form-message"
                            class="form-message"
                            role="status"
                            aria-live="polite"
                        ></div>

                        <div class="actions" id="view-actions">
                            <button type="button" class="btn-primary" id="btn-edit">
                                Chỉnh sửa thông tin
                            </button>
                        </div>

                        <div class="actions" id="edit-actions" hidden>
                            <button type="button" class="btn-secondary" id="btn-cancel">Hủy</button>
                            <button type="submit" class="btn-primary" id="btn-save">Lưu thay đổi</button>
                        </div>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script src="<?= $e($base_url) ?>assets/js/Account.js"></script>
</body>
</html>