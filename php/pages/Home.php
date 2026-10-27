<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php'; // tạo biến $pdo

$cats = ['music', 'event', 'sport', 'workshop', 'other'];
$cate = $_GET['cate'] ?? '';

try {
    $sql = "SELECT s.ID, s.TenSuKien, s.DiaDiem, s.DanhMuc, s.TrangThai,
                   s.ThoiGianBatDau AS ThoiGian,
                   (SELECT h.DuongDanAnh FROM hinhanh_sukien h
                     WHERE h.ID_SuKien = s.ID
                     ORDER BY h.LaAnhBia DESC, h.ThuTu LIMIT 1) AS AnhBia,
                   (SELECT MIN(l.GiaVe) FROM loaive l
                     WHERE l.ID_SuKien = s.ID AND l.TrangThai = 'active') AS GiaVe
            FROM sukien s
            WHERE s.TrangThaiDuyet = 'approved' AND s.TrangThai = 'active'";
    $params = [];
    if (in_array($cate, $cats, true)) {          // trang Category gửi ?cate=...
        $sql .= " AND s.DanhMuc = :cate";
        $params['cate'] = $cate;
    }
    $sql .= " ORDER BY s.ID DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    echo json_encode(['status' => 'success', 'events' => $stmt->fetchAll()], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Không thể lấy dữ liệu sự kiện.', 'events' => []], JSON_UNESCAPED_UNICODE);
}