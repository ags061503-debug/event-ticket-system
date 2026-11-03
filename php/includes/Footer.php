<?php
/**
 * FOOTER DÙNG CHUNG
 *
 * Đóng <div class="site-main"> (mở trong Header.php), in footer, nạp JS rồi đóng </body></html>.
 * JS riêng của trang: đặt $page_scripts = ['assets/js/TenTrang.js']; trước khi require file này.
 */

$base_url     = $base_url     ?? '/event-ticket-system/';
$page_scripts = $page_scripts ?? [];
$h            = $h ?? fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

// Dữ liệu footer để ở dạng mảng, thêm/bớt liên kết chỉ cần sửa tại đây
$footer = [
    'hotline' => [
        'hours'   => 'Thứ 2 - Chủ Nhật (8:00 - 23:00)',
        'number'  => '1900.6408',
        'tel'     => '19006408',
        'email'   => 'support@ticketbox.vn',
        'address' => 'Tầng 12, Tòa nhà Viettel, 285 Cách Mạng Tháng Tám, Phường Hòa Hưng, TP. Hồ Chí Minh',
    ],
    'customer'  => [
        ['Điều khoản sử dụng cho khách hàng', '#'],
    ],
    'organizer' => [
        ['Điều khoản sử dụng cho ban tổ chức', '#'],
    ],
    'company'   => [
        ['Quy chế hoạt động', '#'],
        ['Chính sách bảo mật thông tin', '#'],
        ['Cơ chế giải quyết tranh chấp/ khiếu nại', '#'],
        ['Chính sách bảo mật thanh toán', '#'],
        ['Chính sách đổi trả và kiểm hàng', '#'],
        ['Điều kiện vận chuyển và giao nhận', '#'],
        ['Phương thức thanh toán', '#'],
    ],
];
?>
    </div><!-- /.site-main -->

    <footer class="site-footer">
        <div class="site-footer__inner">

            <!-- Cột 1: liên hệ -->
            <div class="footer-col">
                <h3 class="footer-title">Hotline</h3>
                <p class="footer-text">
                    <i class="fa-solid fa-phone"></i>
                    <?= $h($footer['hotline']['hours']) ?>
                </p>
                <a class="footer-hotline" href="tel:<?= $h($footer['hotline']['tel']) ?>">
                    <?= $h($footer['hotline']['number']) ?>
                </a>

                <h3 class="footer-title footer-title--spaced">Email</h3>
                <p class="footer-text">
                    <i class="fa-solid fa-envelope"></i>
                    <a href="mailto:<?= $h($footer['hotline']['email']) ?>">
                        <?= $h($footer['hotline']['email']) ?>
                    </a>
                </p>

                <h3 class="footer-title footer-title--spaced">Văn phòng chính</h3>
                <p class="footer-text">
                    <i class="fa-solid fa-location-dot"></i>
                    <?= $h($footer['hotline']['address']) ?>
                </p>
            </div>

            <!-- Cột 2: khách hàng / ban tổ chức -->
            <div class="footer-col">
                <h3 class="footer-title">Dành cho Khách hàng</h3>
                <ul class="footer-links">
                    <?php foreach ($footer['customer'] as [$label, $href]): ?>
                        <li><a href="<?= $h($href) ?>"><?= $h($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>

                <h3 class="footer-title footer-title--spaced">Dành cho Ban Tổ chức</h3>
                <ul class="footer-links">
                    <?php foreach ($footer['organizer'] as [$label, $href]): ?>
                        <li><a href="<?= $h($href) ?>"><?= $h($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Cột 3: về công ty -->
            <div class="footer-col">
                <h3 class="footer-title">Về công ty chúng tôi</h3>
                <ul class="footer-links">
                    <?php foreach ($footer['company'] as [$label, $href]): ?>
                        <li><a href="<?= $h($href) ?>"><?= $h($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>

        </div>
    </footer>

    <script src="<?= $h($base_url) ?>assets/js/Header.js"></script>
    <?php foreach ($page_scripts as $script): ?>
        <script src="<?= $h($base_url . ltrim($script, '/')) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
