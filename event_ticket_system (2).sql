-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 26, 2026 at 06:47 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `event_ticket_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(80) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chitiet_sukien`
--

CREATE TABLE `chitiet_sukien` (
  `ID_SuKien` int(10) UNSIGNED NOT NULL,
  `MoTaChiTiet` text DEFAULT NULL,
  `ThongTinLienHe` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chitiet_sukien`
--

INSERT INTO `chitiet_sukien` (`ID_SuKien`, `MoTaChiTiet`, `ThongTinLienHe`) VALUES
(6, 'Giao lưu nhạc trẻ Bùi Công Nam', 'eventDL'),
(7, 'Đêm nhạc nhớ lại tuổi thơ', 'Trung tâm văn hóa Sài Gòn'),
(8, 'Hòa nhạc lãng mạn', 'Trung Tâm Nghệ Thuật Vĩnh Long'),
(9, 'Đêm nhạc của những con người thất tình', 'Trung Tâm Nghệ Thuật Hà Nội'),
(10, 'Âm nhạc trong trái tim', 'Sky Tam Đảo'),
(11, 'Trải nghiệm xem trình diễn đua xe kịch tính', 'Vincom Mega Mall Thảo Điền'),
(12, 'Chiêm ngưỡng thao tác thần sầu của các ái nữ game thủ', 'Trung tâm văn hóa Sài Gòn');

-- --------------------------------------------------------

--
-- Table structure for table `dangkysukien`
--

CREATE TABLE `dangkysukien` (
  `ID` int(10) UNSIGNED NOT NULL,
  `ID_NguoiDung` int(10) UNSIGNED NOT NULL,
  `ID_SuKien` int(10) UNSIGNED NOT NULL,
  `ID_LoaiVe` int(10) UNSIGNED NOT NULL,
  `NgayDangKy` datetime NOT NULL DEFAULT current_timestamp(),
  `MaVe` varchar(100) NOT NULL,
  `GiaVeTaiThoiDiem` decimal(12,2) NOT NULL,
  `TrangThai` enum('confirmed','cancelled','checked_in') NOT NULL DEFAULT 'confirmed',
  `TrangThaiThanhToan` enum('unpaid','pending','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `NgayThanhToan` datetime DEFAULT NULL,
  `NgayCheckIn` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `giay_phep_su_kien`
--

CREATE TABLE `giay_phep_su_kien` (
  `ID` int(10) UNSIGNED NOT NULL,
  `ID_SuKien` int(10) UNSIGNED NOT NULL,
  `TenTaiLieu` varchar(255) NOT NULL,
  `DuongDanTep` varchar(500) NOT NULL,
  `LoaiTep` varchar(100) NOT NULL,
  `KichThuocTep` bigint(20) UNSIGNED NOT NULL,
  `NgayTaiLen` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `giay_phep_su_kien`
--

INSERT INTO `giay_phep_su_kien` (`ID`, `ID_SuKien`, `TenTaiLieu`, `DuongDanTep`, `LoaiTep`, `KichThuocTep`, `NgayTaiLen`) VALUES
(7, 6, '1779263667389_2606940418471594645_2606940418471594645_3db9b3aebbda8d36ef5c36ddc94c5f72.jpg', 'licenses/042fd2a6df8453a3f97cc7b72cd0996f.jpg', 'image/jpeg', 154484, '2026-10-26 22:56:12'),
(8, 7, 'UMLLLL.jpg', 'licenses/5186f2073ed6ed407c821948322ae6ad.jpg', 'image/jpeg', 288186, '2026-10-26 23:01:34'),
(9, 8, '1785425640022_2269974602164182072_9065450758808776822_59b875f4143c9e87d4772be13fbf6cd3.jpg', 'licenses/9feff03ecee1fd63be1ba50773a9307e.jpg', 'image/jpeg', 194507, '2026-10-26 23:09:38'),
(10, 9, '1785425639754_2269974602164182072_9065450758808776822_ed51a448e5808b16187e127b07a8e3d8.jpg', 'licenses/cb0c71ff219dcc0bdc8b85412e7cec73.jpg', 'image/jpeg', 136124, '2026-10-26 23:17:56'),
(11, 10, '1785425640800_2269974602164182072_9065450758808776822_81a213afa77a693ddb35b76519ed3947.jpg', 'licenses/eeb4570c62df07261c105ed60840428d.jpg', 'image/jpeg', 108930, '2026-10-26 23:22:29'),
(12, 11, '1785425641307_2269974602164182072_9065450758808776822_13622bc899303e0a13d8e1f40028e9a7.jpg', 'licenses/be6a70e5f706d7e48888badb81406724.jpg', 'image/jpeg', 103228, '2026-10-26 23:56:08'),
(13, 12, '1785425640022_2269974602164182072_9065450758808776822_59b875f4143c9e87d4772be13fbf6cd3.jpg', 'licenses/dcf272ca867a5884d84d39779fbe174b.jpg', 'image/jpeg', 194507, '2026-10-27 00:00:19');

-- --------------------------------------------------------

--
-- Table structure for table `hinhanh_sukien`
--

CREATE TABLE `hinhanh_sukien` (
  `ID` int(10) UNSIGNED NOT NULL,
  `ID_SuKien` int(10) UNSIGNED NOT NULL,
  `DuongDanAnh` varchar(500) NOT NULL,
  `LaAnhBia` tinyint(1) NOT NULL DEFAULT 0,
  `ThuTu` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hinhanh_sukien`
--

INSERT INTO `hinhanh_sukien` (`ID`, `ID_SuKien`, `DuongDanAnh`, `LaAnhBia`, `ThuTu`, `NgayTao`) VALUES
(9, 6, 'img_events/238cc0b4905a5d42afa258e935ad64ea.jpg', 1, 0, '2026-10-26 22:56:12'),
(10, 7, 'img_events/70285bebb1a2d4bb60cc6c62d7ac5045.jpg', 1, 0, '2026-10-26 23:01:34'),
(11, 8, 'img_events/483b6db60a1cec2ba742dd3ff38a0ad9.jpg', 1, 0, '2026-10-26 23:09:38'),
(12, 9, 'img_events/47f16947d430c40e933def08d2a45bbc.jpg', 1, 0, '2026-10-26 23:17:56'),
(13, 10, 'img_events/9e64bf5ec6058decb1506e599feeaefc.jpg', 1, 0, '2026-10-26 23:22:29'),
(14, 11, 'img_events/a674f0218d50c03c56b81817faf56698.jpg', 1, 0, '2026-10-26 23:56:08'),
(15, 12, 'img_events/3958fa6173b72fb755e6f73406f18ff1.jpg', 1, 0, '2026-10-27 00:00:19');

-- --------------------------------------------------------

--
-- Table structure for table `lichsu_duyet_sukien`
--

CREATE TABLE `lichsu_duyet_sukien` (
  `ID` int(10) UNSIGNED NOT NULL,
  `ID_SuKien` int(10) UNSIGNED NOT NULL,
  `ID_NguoiDuyet` int(10) UNSIGNED NOT NULL,
  `TrangThaiDuyet` enum('approved','rejected') NOT NULL,
  `LyDoKhongDuyet` text DEFAULT NULL,
  `NgayDuyet` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lichsu_duyet_sukien`
--

INSERT INTO `lichsu_duyet_sukien` (`ID`, `ID_SuKien`, `ID_NguoiDuyet`, `TrangThaiDuyet`, `LyDoKhongDuyet`, `NgayDuyet`) VALUES
(7, 6, 1, 'approved', NULL, '2026-10-26 23:22:48'),
(8, 7, 1, 'approved', NULL, '2026-10-26 23:22:49'),
(9, 8, 1, 'approved', NULL, '2026-10-26 23:22:49'),
(10, 9, 1, 'approved', NULL, '2026-10-26 23:22:50'),
(11, 10, 1, 'approved', NULL, '2026-10-26 23:22:51'),
(12, 11, 1, 'approved', NULL, '2026-10-27 00:00:38'),
(13, 12, 1, 'approved', NULL, '2026-10-27 00:00:38');

-- --------------------------------------------------------

--
-- Table structure for table `loaive`
--

CREATE TABLE `loaive` (
  `ID` int(10) UNSIGNED NOT NULL,
  `ID_SuKien` int(10) UNSIGNED NOT NULL,
  `TenLoaiVe` varchar(100) NOT NULL,
  `MoTa` text DEFAULT NULL,
  `GiaVe` decimal(12,2) NOT NULL DEFAULT 0.00,
  `SoLuongPhatHanh` int(10) UNSIGNED NOT NULL,
  `SoLuongDaBan` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `ThoiGianMoBan` datetime DEFAULT NULL,
  `ThoiGianDongBan` datetime DEFAULT NULL,
  `TrangThai` enum('active','inactive') NOT NULL DEFAULT 'active',
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp(),
  `NgayCapNhat` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loaive`
--

INSERT INTO `loaive` (`ID`, `ID_SuKien`, `TenLoaiVe`, `MoTa`, `GiaVe`, `SoLuongPhatHanh`, `SoLuongDaBan`, `ThoiGianMoBan`, `ThoiGianDongBan`, `TrangThai`, `NgayTao`, `NgayCapNhat`) VALUES
(8, 6, 'VIP0', 'Không', 100000.00, 100, 0, NULL, NULL, 'active', '2026-10-26 22:56:12', '2026-10-26 22:56:12'),
(9, 6, 'VIP1', 'Tặng nước suối', 150000.00, 80, 0, NULL, NULL, 'active', '2026-10-26 22:56:12', '2026-10-26 22:56:12'),
(10, 6, 'VIP2', 'Chụp chung với Bùi Công Nam', 220000.00, 20, 0, NULL, NULL, 'active', '2026-10-26 22:56:12', '2026-10-26 22:56:12'),
(11, 7, 'VIP0', 'Nhận chữ ký Hồ Văn Cường', 300000.00, 50, 0, NULL, NULL, 'active', '2026-10-26 23:01:34', '2026-10-26 23:01:34'),
(12, 8, 'VIP0', NULL, 200000.00, 50, 0, NULL, NULL, 'active', '2026-10-26 23:09:38', '2026-10-26 23:09:38'),
(13, 8, 'VIP1', 'Nhận móc khóa', 250000.00, 20, 0, NULL, NULL, 'active', '2026-10-26 23:09:38', '2026-10-26 23:09:38'),
(14, 9, 'VIP0', 'Khăn giấy', 400000.00, 300, 0, NULL, NULL, 'active', '2026-10-26 23:17:56', '2026-10-26 23:17:56'),
(15, 9, 'VIP1', 'Khăn giấy & Nước suối', 500000.00, 100, 0, NULL, NULL, 'active', '2026-10-26 23:17:56', '2026-10-26 23:17:56'),
(16, 9, 'VIP2', 'Có cơ hội song ca cùng Mr.Siro', 700000.00, 100, 0, NULL, NULL, 'active', '2026-10-26 23:17:56', '2026-10-26 23:17:56'),
(17, 10, 'VIP0', 'Không', 180000.00, 60, 0, NULL, NULL, 'active', '2026-10-26 23:22:29', '2026-10-26 23:22:29'),
(18, 11, 'VIP0', NULL, 50000.00, 20, 0, NULL, NULL, 'active', '2026-10-26 23:56:08', '2026-10-26 23:56:08'),
(19, 12, 'VIP0', NULL, 300000.00, 200, 0, NULL, NULL, 'active', '2026-10-27 00:00:19', '2026-10-27 00:00:19');

-- --------------------------------------------------------

--
-- Table structure for table `nguoidung`
--

CREATE TABLE `nguoidung` (
  `ID` int(10) UNSIGNED NOT NULL,
  `HoTen` varchar(100) NOT NULL,
  `Email` varchar(150) NOT NULL,
  `SoDienThoai` varchar(20) DEFAULT NULL,
  `MatKhau` varchar(255) NOT NULL,
  `VaiTro` enum('user','admin') NOT NULL DEFAULT 'user',
  `GioiTinh` enum('Nam','Nữ','Khác') DEFAULT NULL,
  `NgaySinh` date DEFAULT NULL,
  `AnhDaiDien` varchar(255) DEFAULT NULL,
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp(),
  `NgayCapNhat` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nguoidung`
--

INSERT INTO `nguoidung` (`ID`, `HoTen`, `Email`, `SoDienThoai`, `MatKhau`, `VaiTro`, `GioiTinh`, `NgaySinh`, `AnhDaiDien`, `NgayTao`, `NgayCapNhat`) VALUES
(1, 'quyen1122', 'admin@gmail.com', '0896469707', '$2y$10$DJEk/DG0e9ct3aTGfTbFDuk6spLY97jSVxyhRF8DLZv8DGN/DqHPi', 'admin', 'Nữ', NULL, 'b5f3c491733354043e06d0e0c1967032.jpg', '2026-10-25 20:18:10', '2026-10-25 20:20:16'),
(2, 'qu', 'qu@gmail.com', NULL, '$2y$10$CYkhZ7y64kD57q4HazzrgOjqr5e3wGnMgaPuMgselxKhFaOwTqWvK', 'user', 'Nữ', '2023-02-25', NULL, '2026-10-25 20:21:52', '2026-10-25 20:42:24'),
(3, 'ngan', 'ngan123@gmail.com', '0212135645', '$2y$10$S/9.Chu2npIXjPnq1w74SeW1Ayf9IC8cLfNDwsHqgx9WZdRRAHr0K', 'user', 'Nam', '2000-02-09', NULL, '2026-10-25 22:46:42', '2026-10-25 22:46:42'),
(4, 'Anh Thư', 'thu@gmail.com', '0909876543', '$2y$10$IYs.1iTHHOLP2T5iiJ3QTuTaRXCajMyj/YOmJvblVDmQgZHiPq.UK', 'user', 'Nữ', '2000-12-08', NULL, '2026-10-26 22:43:00', '2026-10-26 22:43:00'),
(5, 'Ngọc Hân', 'han@gmail.com', '0908765432', '$2y$10$U6JrKu94cxKBqxCmIYz0WObAui5PShbjAMQ4c.vTNYZeD5Y3kwCQq', 'user', 'Nữ', '1999-09-08', NULL, '2026-10-26 23:03:10', '2026-10-26 23:03:10'),
(6, 'Hiển', 'hien@gmail.com', NULL, '$2y$10$6eQ/vsQIZmq4vlp0AhIQRujjISnG8iFQuKmXpc1GKQmeHdt46wz3e', 'user', 'Nam', '1988-07-08', NULL, '2026-10-26 23:44:35', '2026-10-26 23:44:35');

-- --------------------------------------------------------

--
-- Table structure for table `sukien`
--

CREATE TABLE `sukien` (
  `ID` int(10) UNSIGNED NOT NULL,
  `TenSuKien` varchar(255) NOT NULL,
  `DiaDiem` varchar(255) NOT NULL,
  `DanhMuc` enum('music','event','sport','workshop','other') NOT NULL DEFAULT 'other',
  `ThoiGianBatDau` datetime NOT NULL,
  `ThoiGianKetThuc` datetime NOT NULL,
  `ThoiGianMoBan` datetime DEFAULT NULL,
  `ThoiGianDongBan` datetime DEFAULT NULL,
  `SoLuongToiDa` int(10) UNSIGNED NOT NULL,
  `ID_NguoiTao` int(10) UNSIGNED NOT NULL,
  `ID_TaiKhoanNganHang` int(10) UNSIGNED DEFAULT NULL,
  `TrangThaiDuyet` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `ID_NguoiDuyet` int(10) UNSIGNED DEFAULT NULL,
  `LyDoKhongDuyet` text DEFAULT NULL,
  `NgayDuyet` datetime DEFAULT NULL,
  `TrangThai` enum('active','cancelled') NOT NULL DEFAULT 'active',
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp(),
  `NgayCapNhat` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sukien`
--

INSERT INTO `sukien` (`ID`, `TenSuKien`, `DiaDiem`, `DanhMuc`, `ThoiGianBatDau`, `ThoiGianKetThuc`, `ThoiGianMoBan`, `ThoiGianDongBan`, `SoLuongToiDa`, `ID_NguoiTao`, `ID_TaiKhoanNganHang`, `TrangThaiDuyet`, `ID_NguoiDuyet`, `LyDoKhongDuyet`, `NgayDuyet`, `TrangThai`, `NgayTao`, `NgayCapNhat`) VALUES
(6, 'The Story', 'Đà Lạt', 'music', '2026-11-01 18:00:00', '2026-11-02 22:46:00', '2026-10-29 22:48:00', '2026-10-31 22:49:00', 200, 4, 3, 'approved', 1, NULL, '2026-10-26 23:22:48', 'active', '2026-10-26 22:56:12', '2026-10-26 23:22:48'),
(7, 'BƯỚC', 'TP.Hồ Chí Minh', 'music', '2026-11-28 01:00:00', '2026-11-29 22:57:00', '2026-10-26 22:59:00', '2026-11-26 23:00:00', 50, 4, 3, 'approved', 1, NULL, '2026-10-26 23:22:49', 'active', '2026-10-26 23:01:34', '2026-10-26 23:22:49'),
(8, 'PHUOCIUOI', 'Vĩnh Long', 'music', '2026-11-01 23:04:00', '2026-11-02 23:05:00', '2026-10-27 23:06:00', '2026-10-31 23:06:00', 70, 5, 4, 'approved', 1, NULL, '2026-10-26 23:22:49', 'active', '2026-10-26 23:09:38', '2026-10-26 23:22:49'),
(9, 'AI CŨNG GIẤU TRONG LÒNG TẢNG BĂNG', 'Hà Nội', 'music', '2026-11-01 00:11:00', '2026-11-02 01:13:00', '2026-10-27 13:16:00', '2026-10-31 02:17:00', 500, 5, 4, 'approved', 1, NULL, '2026-10-26 23:22:50', 'active', '2026-10-26 23:17:56', '2026-10-26 23:22:50'),
(10, 'Hẹn Mây', 'Phú Thọ', 'music', '2026-11-30 23:19:00', '2026-12-01 23:19:00', '2026-10-29 23:21:00', '2026-11-07 23:21:00', 60, 5, 4, 'approved', 1, NULL, '2026-10-26 23:22:51', 'active', '2026-10-26 23:22:29', '2026-10-26 23:22:51'),
(11, 'Đường đua GO - KART', 'TP.Hồ Chí Minh', 'sport', '2026-11-26 23:47:00', '2026-11-27 23:48:00', '2026-10-26 23:51:00', '2026-10-27 23:51:00', 20, 6, 5, 'approved', 1, NULL, '2026-10-27 00:00:38', 'active', '2026-10-26 23:56:08', '2026-10-27 00:00:38'),
(12, 'QUEENS OF GLORY', 'TP.Hồ Chí Minh', 'sport', '2026-10-27 23:57:00', '2026-11-05 23:57:00', '2026-10-27 23:59:00', '2026-10-29 23:59:00', 200, 6, 5, 'approved', 1, NULL, '2026-10-27 00:00:38', 'active', '2026-10-27 00:00:19', '2026-10-27 00:00:38');

-- --------------------------------------------------------

--
-- Table structure for table `taikhoan_nganhang`
--

CREATE TABLE `taikhoan_nganhang` (
  `ID` int(10) UNSIGNED NOT NULL,
  `ID_NguoiDung` int(10) UNSIGNED NOT NULL,
  `TenNganHang` varchar(150) NOT NULL,
  `SoTaiKhoan` varchar(50) NOT NULL,
  `TenChuTaiKhoan` varchar(150) NOT NULL,
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp(),
  `NgayCapNhat` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `taikhoan_nganhang`
--

INSERT INTO `taikhoan_nganhang` (`ID`, `ID_NguoiDung`, `TenNganHang`, `SoTaiKhoan`, `TenChuTaiKhoan`, `NgayTao`, `NgayCapNhat`) VALUES
(1, 2, 'abc', '0896469809', 'AAAAAAAAAAAAA', '2026-10-25 20:32:59', '2026-10-25 20:32:59'),
(2, 3, 'vietcombank', '090987654432', 'KIM NGAN', '2026-10-25 22:52:25', '2026-10-25 22:52:25'),
(3, 4, 'MB Bank', '0987654321', 'NGUYEN ANH THU', '2026-10-26 22:56:12', '2026-10-26 22:56:12'),
(4, 5, 'vietcombank', '098765434390', 'TRAN NGUYEN NGOC HAN', '2026-10-26 23:09:38', '2026-10-26 23:09:38'),
(5, 6, 'Agribank', '0123457881', 'THAI NGOC HIEN', '2026-10-26 23:56:08', '2026-10-26 23:56:08');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `chitiet_sukien`
--
ALTER TABLE `chitiet_sukien`
  ADD PRIMARY KEY (`ID_SuKien`);

--
-- Indexes for table `dangkysukien`
--
ALTER TABLE `dangkysukien`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `MaVe` (`MaVe`),
  ADD KEY `idx_dangkysukien_nguoidung` (`ID_NguoiDung`),
  ADD KEY `idx_dangkysukien_sukien` (`ID_SuKien`),
  ADD KEY `idx_dangkysukien_loaive` (`ID_LoaiVe`,`ID_SuKien`);

--
-- Indexes for table `giay_phep_su_kien`
--
ALTER TABLE `giay_phep_su_kien`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `idx_giayphep_sukien` (`ID_SuKien`);

--
-- Indexes for table `hinhanh_sukien`
--
ALTER TABLE `hinhanh_sukien`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `idx_hinhanh_sukien_thutu` (`ID_SuKien`,`ThuTu`);

--
-- Indexes for table `lichsu_duyet_sukien`
--
ALTER TABLE `lichsu_duyet_sukien`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `fk_lichsuduyet_nguoiduyet` (`ID_NguoiDuyet`),
  ADD KEY `idx_lichsuduyet_sukien_ngay` (`ID_SuKien`,`NgayDuyet`);

--
-- Indexes for table `loaive`
--
ALTER TABLE `loaive`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `uq_loaive_id_sukien` (`ID`,`ID_SuKien`),
  ADD KEY `idx_loaive_sukien` (`ID_SuKien`);

--
-- Indexes for table `nguoidung`
--
ALTER TABLE `nguoidung`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `Email` (`Email`),
  ADD UNIQUE KEY `SoDienThoai` (`SoDienThoai`);

--
-- Indexes for table `sukien`
--
ALTER TABLE `sukien`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `fk_sukien_nguoiduyet` (`ID_NguoiDuyet`),
  ADD KEY `fk_sukien_taikhoannganhang` (`ID_TaiKhoanNganHang`,`ID_NguoiTao`),
  ADD KEY `idx_sukien_nguoitao` (`ID_NguoiTao`),
  ADD KEY `idx_sukien_duyet_thoigian` (`TrangThaiDuyet`,`ThoiGianBatDau`);

--
-- Indexes for table `taikhoan_nganhang`
--
ALTER TABLE `taikhoan_nganhang`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `uq_tknh_nguoidung_stk` (`ID_NguoiDung`,`TenNganHang`,`SoTaiKhoan`),
  ADD UNIQUE KEY `uq_tknh_id_nguoidung` (`ID`,`ID_NguoiDung`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dangkysukien`
--
ALTER TABLE `dangkysukien`
  MODIFY `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `giay_phep_su_kien`
--
ALTER TABLE `giay_phep_su_kien`
  MODIFY `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `hinhanh_sukien`
--
ALTER TABLE `hinhanh_sukien`
  MODIFY `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `lichsu_duyet_sukien`
--
ALTER TABLE `lichsu_duyet_sukien`
  MODIFY `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `loaive`
--
ALTER TABLE `loaive`
  MODIFY `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `nguoidung`
--
ALTER TABLE `nguoidung`
  MODIFY `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `sukien`
--
ALTER TABLE `sukien`
  MODIFY `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `taikhoan_nganhang`
--
ALTER TABLE `taikhoan_nganhang`
  MODIFY `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `chitiet_sukien`
--
ALTER TABLE `chitiet_sukien`
  ADD CONSTRAINT `fk_chitiet_sukien_sukien` FOREIGN KEY (`ID_SuKien`) REFERENCES `sukien` (`ID`) ON DELETE CASCADE;

--
-- Constraints for table `dangkysukien`
--
ALTER TABLE `dangkysukien`
  ADD CONSTRAINT `fk_dangkysukien_loaive` FOREIGN KEY (`ID_LoaiVe`,`ID_SuKien`) REFERENCES `loaive` (`ID`, `ID_SuKien`),
  ADD CONSTRAINT `fk_dangkysukien_nguoidung` FOREIGN KEY (`ID_NguoiDung`) REFERENCES `nguoidung` (`ID`),
  ADD CONSTRAINT `fk_dangkysukien_sukien` FOREIGN KEY (`ID_SuKien`) REFERENCES `sukien` (`ID`);

--
-- Constraints for table `giay_phep_su_kien`
--
ALTER TABLE `giay_phep_su_kien`
  ADD CONSTRAINT `fk_giayphep_sukien_sukien` FOREIGN KEY (`ID_SuKien`) REFERENCES `sukien` (`ID`) ON DELETE CASCADE;

--
-- Constraints for table `hinhanh_sukien`
--
ALTER TABLE `hinhanh_sukien`
  ADD CONSTRAINT `fk_hinhanh_sukien_sukien` FOREIGN KEY (`ID_SuKien`) REFERENCES `sukien` (`ID`) ON DELETE CASCADE;

--
-- Constraints for table `lichsu_duyet_sukien`
--
ALTER TABLE `lichsu_duyet_sukien`
  ADD CONSTRAINT `fk_lichsuduyet_nguoiduyet` FOREIGN KEY (`ID_NguoiDuyet`) REFERENCES `nguoidung` (`ID`),
  ADD CONSTRAINT `fk_lichsuduyet_sukien` FOREIGN KEY (`ID_SuKien`) REFERENCES `sukien` (`ID`) ON DELETE CASCADE;

--
-- Constraints for table `loaive`
--
ALTER TABLE `loaive`
  ADD CONSTRAINT `fk_loaive_sukien` FOREIGN KEY (`ID_SuKien`) REFERENCES `sukien` (`ID`) ON DELETE CASCADE;

--
-- Constraints for table `sukien`
--
ALTER TABLE `sukien`
  ADD CONSTRAINT `fk_sukien_nguoiduyet` FOREIGN KEY (`ID_NguoiDuyet`) REFERENCES `nguoidung` (`ID`),
  ADD CONSTRAINT `fk_sukien_nguoitao` FOREIGN KEY (`ID_NguoiTao`) REFERENCES `nguoidung` (`ID`),
  ADD CONSTRAINT `fk_sukien_taikhoannganhang` FOREIGN KEY (`ID_TaiKhoanNganHang`,`ID_NguoiTao`) REFERENCES `taikhoan_nganhang` (`ID`, `ID_NguoiDung`);

--
-- Constraints for table `taikhoan_nganhang`
--
ALTER TABLE `taikhoan_nganhang`
  ADD CONSTRAINT `fk_tknh_nguoidung` FOREIGN KEY (`ID_NguoiDung`) REFERENCES `nguoidung` (`ID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
