<?php

/**
 * ADMIN: THỐNG KÊ.
 *   - 3 thẻ số: tổng vé đăng ký, tổng người dùng, tổng sự kiện.
 *   - 2 biểu đồ cột: sự kiện theo tháng tổ chức, người dùng mới theo tháng (vẽ bằng SVG ngay trong PHP).
 *   - Bảng theo dõi số người tham dự của từng sự kiện đã duyệt.
 */
require_once __DIR__ . '/../includes/Event_common.php';
require_once __DIR__ . '/../config/Database.php';
require_admin();

// ---- Hàm hỗ trợ cho 2 biểu đồ cột ----

// Đếm theo tháng. $sql trả về 2 cột: tháng dạng "2026-11" và số lượng, dùng 2 tham số :from, :to.
// Kết quả luôn đủ $count tháng liên tiếp (tháng không có dữ liệu = 0): [['label' => '11/2026', 'value' => 3], ...]
function monthly_counts(PDO $pdo, string $sql, DateTime $start, int $count): array
{
    $end = (clone $start)->modify("+$count months");
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['from' => $start->format('Y-m-d H:i:s'), 'to' => $end->format('Y-m-d H:i:s')]);
    $found = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $out = [];
    $cursor = clone $start;
    for ($i = 0; $i < $count; $i++) {
        $out[] = ['label' => $cursor->format('m/Y'), 'value' => (int) ($found[$cursor->format('Y-m')] ?? 0)];
        $cursor->modify('+1 month');
    }
    return $out;
}

// Vẽ biểu đồ cột bằng SVG. $data: [['label' => ..., 'value' => ...], ...]
function bar_chart(array $data, string $color): string
{
    $max = 0;
    foreach ($data as $d) {
        $max = max($max, $d['value']);
    }
    if ($max === 0) {
        return '<p class="chart-empty">Chưa có dữ liệu</p>';
    }

    // Làm tròn trục dọc lên số "đẹp" (5, 10, 20, 50, 100...)
    if ($max <= 5) {
        $yMax = 5;
    } else {
        $pow  = 10 ** (int) floor(log10($max));
        $n    = $max / $pow;
        $yMax = ($n <= 1 ? 1 : ($n <= 2 ? 2 : ($n <= 5 ? 5 : 10))) * $pow;
    }

    $W = 640;
    $H = 260;
    $left = 44;
    $right = 12;
    $bottom = 30;
    $top = 12;
    $plotW = $W - $left - $right;
    $plotH = $H - $bottom - $top;
    $count = count($data);
    $slot  = $plotW / $count;
    $barW  = min(36, $slot * 0.6);
    $every = max(1, (int) ceil($count / 8)); // tối đa khoảng 8 nhãn tháng cho khỏi chồng chữ
    $f     = fn($v): string => number_format($v, 1, '.', ''); // số thập phân kiểu 12.5 (không phụ thuộc ngôn ngữ máy)

    $svg = '';
    for ($i = 0; $i <= 4; $i++) { // 5 đường lưới ngang + số trên trục dọc
        $y = $top + $plotH * $i / 4;
        $svg .= '<line x1="' . $left . '" x2="' . ($W - $right) . '" y1="' . $f($y) . '" y2="' . $f($y) . '" class="chart-grid"/>';
        $svg .= '<text x="' . ($left - 8) . '" y="' . $f($y + 4) . '" text-anchor="end" class="chart-text">'
            . number_format(round($yMax * (4 - $i) / 4), 0, ',', '.') . '</text>';
    }
    foreach ($data as $i => $d) {
        $height = $d['value'] / $yMax * $plotH;
        $x      = $left + $slot * $i + ($slot - $barW) / 2;
        $svg .= '<rect x="' . $f($x) . '" y="' . $f($top + $plotH - $height) . '" width="' . $f($barW)
            . '" height="' . $f($height) . '" rx="3" fill="' . $color . '"><title>' . h($d['label']) . ': ' . $d['value'] . '</title></rect>';
        if ($i % $every === 0) {
            $svg .= '<text x="' . $f($x + $barW / 2) . '" y="' . ($H - 10) . '" text-anchor="middle" class="chart-text">' . h($d['label']) . '</text>';
        }
    }

    return '<svg viewBox="0 0 ' . $W . ' ' . $H . '" preserveAspectRatio="xMidYMid meet" role="img">' . $svg . '</svg>';
}

// ---- 1. Các con số tổng (mỗi cột là một câu SELECT COUNT riêng) ----
$totals = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM nguoidung)                                      AS users,
        (SELECT COUNT(*) FROM nguoidung WHERE VaiTro = 'admin')               AS admins,
        (SELECT COUNT(*) FROM sukien)                                         AS events,
        (SELECT COUNT(*) FROM sukien WHERE TrangThaiDuyet = 'pending')        AS pending,
        (SELECT COUNT(*) FROM dangkysukien WHERE TrangThai <> 'cancelled')    AS registrations,
        (SELECT COUNT(*) FROM dangkysukien WHERE TrangThai = 'cancelled')     AS cancelled"
)->fetch();

// ---- 2. Dữ liệu 2 biểu đồ cột ----
$thisMonth = new DateTime('first day of this month 00:00:00');

// Sự kiện đã duyệt theo tháng diễn ra: 5 tháng trước, tháng này và 3 tháng tới (9 cột)
$eventsByMonth = monthly_counts(
    $pdo,
    "SELECT DATE_FORMAT(ThoiGianBatDau, '%Y-%m') AS m, COUNT(*) AS c FROM sukien
     WHERE TrangThaiDuyet = 'approved' AND ThoiGianBatDau >= :from AND ThoiGianBatDau < :to GROUP BY m",
    (clone $thisMonth)->modify('-5 months'),
    9
);

// Người dùng mới theo tháng đăng ký: 6 tháng gần nhất
$usersByMonth = monthly_counts(
    $pdo,
    "SELECT DATE_FORMAT(NgayTao, '%Y-%m') AS m, COUNT(*) AS c FROM nguoidung
     WHERE NgayTao >= :from AND NgayTao < :to GROUP BY m",
    (clone $thisMonth)->modify('-5 months'),
    6
);

// ---- 3. Số vé của từng sự kiện đã duyệt ----
// SUM(điều kiện) đếm số dòng thỏa điều kiện; LEFT JOIN để sự kiện chưa có ai đăng ký vẫn hiện (số 0)
$rows = $pdo->query(
    "SELECT s.ID, s.TenSuKien, s.SoLuongToiDa,
            COALESCE(SUM(d.TrangThai = 'confirmed'), 0)  AS confirmed,
            COALESCE(SUM(d.TrangThai = 'checked_in'), 0) AS checked_in
     FROM sukien s
     LEFT JOIN dangkysukien d ON d.ID_SuKien = s.ID
     WHERE s.TrangThaiDuyet = 'approved'
     GROUP BY s.ID, s.TenSuKien, s.SoLuongToiDa
     ORDER BY s.ID DESC"
)->fetchAll();

// ---- 4. Hiển thị ----
require_once __DIR__ . '/../includes/Admin_layout.php';admin_layout_top('Thống kê', 'Sự kiện, vé đăng ký và người dùng', 'statistics');
?>
<section class="stats-grid stats-grid--3">
    <div class="stat-card">
        <p>Tổng vé đăng ký</p>
        <h2><?= number_format((int) $totals['registrations'], 0, ',', '.') ?></h2>
    </div>
    <div class="stat-card">
        <p>Tổng số người dùng</p>
        <h2><?= number_format((int) $totals['users'], 0, ',', '.') ?></h2><span><?= (int) $totals['admins'] ?> quản trị viên</span>
    </div>
    <div class="stat-card">
        <p>Tổng số sự kiện</p>
        <h2><?= number_format((int) $totals['events'], 0, ',', '.') ?></h2><span><?= (int) $totals['pending'] ?> sự kiện chờ duyệt</span>
    </div>
</section>

<section class="grid-2">
    <div class="content-card">
        <div class="section-heading">
            <h2>Sự kiện theo tháng tổ chức</h2>
        </div>
        <div class="chart"><?= bar_chart($eventsByMonth, '#30415c') ?></div>
    </div>
    <div class="content-card">
        <div class="section-heading">
            <h2>Người dùng mới theo tháng</h2>
        </div>
        <div class="chart"><?= bar_chart($usersByMonth, '#6b8d7c') ?></div>
    </div>
</section>

<section class="content-card">
    <div class="section-heading">
        <h2>Thống kê vé theo sự kiện</h2>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Sự kiện</th>
                    <th>Đã đăng ký / tối đa</th>
                    <th>Còn trống</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="3" class="table-empty">Chưa có sự kiện nào được duyệt.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <?php
                    $joined  = (int) $r['confirmed'] + (int) $r['checked_in']; // vé đã hủy không giữ chỗ
                    $percent = $r['SoLuongToiDa'] > 0 ? min(100, round($joined / $r['SoLuongToiDa'] * 100)) : 0;
                    ?>
                    <tr>
                        <td><a class="cell-title" href="<?= h(BASE_URL . 'php/pages/Admin_event_detail.php?id=' . $r['ID']) ?>"><?= h($r['TenSuKien']) ?></a></td>
                        <td>
                            <div class="cell-title"><?= $joined ?> / <?= (int) $r['SoLuongToiDa'] ?></div>
                            <div class="progress">
                                <div class="progress-bar" style="width:<?= $percent ?>%"></div>
                            </div>
                        </td>
                        <td><?= max(0, (int) $r['SoLuongToiDa'] - $joined) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
admin_layout_bottom();
