<?php
// Các hàm dùng chung cho nhiều trang. Nạp bằng require_once.

if (!function_exists('avatar_initial')) {
    // Chữ cái đầu tiên trong tên, dùng cho ảnh đại diện mặc định
    function avatar_initial(string $name): string
    {
        if (preg_match('/\p{L}/u', $name, $m)) {
            return mb_strtoupper($m[0], 'UTF-8');
        }
        return 'U';
    }
}

if (!function_exists('avatar_url')) {
    // Đường dẫn ảnh đại diện; trả về chuỗi rỗng nếu người dùng chưa có ảnh
    function avatar_url(string $base_url, ?string $filename): string
    {
        return ($filename !== null && $filename !== '')
            ? $base_url . 'uploads/avatars/' . rawurlencode($filename)
            : '';
    }
}
