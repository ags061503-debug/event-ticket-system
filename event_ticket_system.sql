
CREATE DATABASE IF NOT EXISTS `event_ticket_system`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `event_ticket_system`;

SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET time_zone = '+00:00';
SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS
  `dangkysukien`,
  `lichsu_duyet_sukien`,
  `giay_phep_su_kien`,
  `hinhanh_sukien`,
  `chitiet_sukien`,
  `loaive`,
  `sukien`,
  `taikhoan_nganhang`,
  `nguoidung`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Bảng người dùng
CREATE TABLE `nguoidung` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `HoTen` varchar(100) NOT NULL,
  `Email` varchar(150) NOT NULL,
  `SoDienThoai` varchar(20) DEFAULT NULL,
  `MatKhau` varchar(255) NOT NULL,
  `VaiTro` enum('user','admin') NOT NULL DEFAULT 'user',
  `GioiTinh` enum('Nam','Nữ','Khác') DEFAULT NULL,
  `NgaySinh` date DEFAULT NULL,
  `AnhDaiDien` varchar(255) DEFAULT NULL,
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp(),
  `NgayCapNhat` datetime NOT NULL DEFAULT current_timestamp()
    ON UPDATE current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `Email` (`Email`),
  UNIQUE KEY `SoDienThoai` (`SoDienThoai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- 2. Bảng tài khoản ngân hàng
CREATE TABLE `taikhoan_nganhang` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_NguoiDung` int(10) UNSIGNED NOT NULL,
  `TenNganHang` varchar(150) NOT NULL,
  `SoTaiKhoan` varchar(50) NOT NULL,
  `TenChuTaiKhoan` varchar(150) NOT NULL,
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp(),
  `NgayCapNhat` datetime NOT NULL DEFAULT current_timestamp()
    ON UPDATE current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_tknh_nguoidung_stk`
    (`ID_NguoiDung`, `TenNganHang`, `SoTaiKhoan`),
  UNIQUE KEY `uq_tknh_id_nguoidung` (`ID`, `ID_NguoiDung`),
  CONSTRAINT `fk_tknh_nguoidung`
    FOREIGN KEY (`ID_NguoiDung`)
    REFERENCES `nguoidung` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- 3. Bảng sự kiện
CREATE TABLE `sukien` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `TenSuKien` varchar(255) NOT NULL,
  `DiaDiem` varchar(255) NOT NULL,
  `DanhMuc` enum('music','event','sport','workshop','other')
    NOT NULL DEFAULT 'other',
  `ThoiGianBatDau` datetime NOT NULL,
  `ThoiGianKetThuc` datetime NOT NULL,
  `ThoiGianMoBan` datetime DEFAULT NULL,
  `ThoiGianDongBan` datetime DEFAULT NULL,
  `SoLuongToiDa` int(10) UNSIGNED NOT NULL,
  `ID_NguoiTao` int(10) UNSIGNED NOT NULL,
  `ID_TaiKhoanNganHang` int(10) UNSIGNED DEFAULT NULL,
  `TrangThaiDuyet` enum('pending','approved','rejected')
    NOT NULL DEFAULT 'pending',
  `ID_NguoiDuyet` int(10) UNSIGNED DEFAULT NULL,
  `LyDoKhongDuyet` text DEFAULT NULL,
  `NgayDuyet` datetime DEFAULT NULL,
  `TrangThai` enum('active','cancelled')
    NOT NULL DEFAULT 'active',
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp(),
  `NgayCapNhat` datetime NOT NULL DEFAULT current_timestamp()
    ON UPDATE current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `fk_sukien_nguoiduyet` (`ID_NguoiDuyet`),
  KEY `fk_sukien_taikhoannganhang`
    (`ID_TaiKhoanNganHang`, `ID_NguoiTao`),
  KEY `idx_sukien_nguoitao` (`ID_NguoiTao`),
  KEY `idx_sukien_duyet_thoigian`
    (`TrangThaiDuyet`, `ThoiGianBatDau`),
  CONSTRAINT `fk_sukien_nguoiduyet`
    FOREIGN KEY (`ID_NguoiDuyet`)
    REFERENCES `nguoidung` (`ID`),
  CONSTRAINT `fk_sukien_nguoitao`
    FOREIGN KEY (`ID_NguoiTao`)
    REFERENCES `nguoidung` (`ID`),
  CONSTRAINT `fk_sukien_taikhoannganhang`
    FOREIGN KEY (`ID_TaiKhoanNganHang`, `ID_NguoiTao`)
    REFERENCES `taikhoan_nganhang` (`ID`, `ID_NguoiDung`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- 4. Bảng chi tiết sự kiện
CREATE TABLE `chitiet_sukien` (
  `ID_SuKien` int(10) UNSIGNED NOT NULL,
  `MoTaChiTiet` text DEFAULT NULL,
  `ThongTinLienHe` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`ID_SuKien`),
  CONSTRAINT `fk_chitiet_sukien_sukien`
    FOREIGN KEY (`ID_SuKien`)
    REFERENCES `sukien` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- 5. Bảng hình ảnh sự kiện
CREATE TABLE `hinhanh_sukien` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_SuKien` int(10) UNSIGNED NOT NULL,
  `DuongDanAnh` varchar(500) NOT NULL,
  `LaAnhBia` tinyint(1) NOT NULL DEFAULT 0,
  `ThuTu` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `idx_hinhanh_sukien_thutu` (`ID_SuKien`, `ThuTu`),
  CONSTRAINT `fk_hinhanh_sukien_sukien`
    FOREIGN KEY (`ID_SuKien`)
    REFERENCES `sukien` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- 6. Bảng giấy phép sự kiện
CREATE TABLE `giay_phep_su_kien` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_SuKien` int(10) UNSIGNED NOT NULL,
  `TenTaiLieu` varchar(255) NOT NULL,
  `DuongDanTep` varchar(500) NOT NULL,
  `LoaiTep` varchar(100) NOT NULL,
  `KichThuocTep` bigint(20) UNSIGNED NOT NULL,
  `NgayTaiLen` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `idx_giayphep_sukien` (`ID_SuKien`),
  CONSTRAINT `fk_giayphep_sukien_sukien`
    FOREIGN KEY (`ID_SuKien`)
    REFERENCES `sukien` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- 7. Bảng lịch sử duyệt sự kiện
CREATE TABLE `lichsu_duyet_sukien` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_SuKien` int(10) UNSIGNED NOT NULL,
  `ID_NguoiDuyet` int(10) UNSIGNED NOT NULL,
  `TrangThaiDuyet` enum('approved','rejected') NOT NULL,
  `LyDoKhongDuyet` text DEFAULT NULL,
  `NgayDuyet` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `fk_lichsuduyet_nguoiduyet` (`ID_NguoiDuyet`),
  KEY `idx_lichsuduyet_sukien_ngay` (`ID_SuKien`, `NgayDuyet`),
  CONSTRAINT `fk_lichsuduyet_nguoiduyet`
    FOREIGN KEY (`ID_NguoiDuyet`)
    REFERENCES `nguoidung` (`ID`),
  CONSTRAINT `fk_lichsuduyet_sukien`
    FOREIGN KEY (`ID_SuKien`)
    REFERENCES `sukien` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- 8. Bảng loại vé
CREATE TABLE `loaive` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_SuKien` int(10) UNSIGNED NOT NULL,
  `TenLoaiVe` varchar(100) NOT NULL,
  `MoTa` text DEFAULT NULL,
  `GiaVe` decimal(12,2) NOT NULL DEFAULT 0.00,
  `SoLuongPhatHanh` int(10) UNSIGNED NOT NULL,
  `SoLuongDaBan` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `ThoiGianMoBan` datetime DEFAULT NULL,
  `ThoiGianDongBan` datetime DEFAULT NULL,
  `TrangThai` enum('active','inactive')
    NOT NULL DEFAULT 'active',
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp(),
  `NgayCapNhat` datetime NOT NULL DEFAULT current_timestamp()
    ON UPDATE current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_loaive_id_sukien` (`ID`, `ID_SuKien`),
  KEY `idx_loaive_sukien` (`ID_SuKien`),
  CONSTRAINT `fk_loaive_sukien`
    FOREIGN KEY (`ID_SuKien`)
    REFERENCES `sukien` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- 9. Bảng đăng ký sự kiện / vé
CREATE TABLE `dangkysukien` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_NguoiDung` int(10) UNSIGNED NOT NULL,
  `ID_SuKien` int(10) UNSIGNED NOT NULL,
  `ID_LoaiVe` int(10) UNSIGNED NOT NULL,
  `NgayDangKy` datetime NOT NULL DEFAULT current_timestamp(),
  `MaVe` varchar(100) NOT NULL,
  `GiaVeTaiThoiDiem` decimal(12,2) NOT NULL,
  `TrangThai` enum('confirmed','cancelled','checked_in')
    NOT NULL DEFAULT 'confirmed',
  `TrangThaiThanhToan` enum('unpaid','pending','paid','refunded')
    NOT NULL DEFAULT 'unpaid',
  `NgayThanhToan` datetime DEFAULT NULL,
  `NgayCheckIn` datetime DEFAULT NULL,
  PRIMARY KEY (`ID`),
  UNIQUE KEY `MaVe` (`MaVe`),
  KEY `idx_dangkysukien_nguoidung` (`ID_NguoiDung`),
  KEY `idx_dangkysukien_sukien` (`ID_SuKien`),
  KEY `idx_dangkysukien_loaive` (`ID_LoaiVe`, `ID_SuKien`),
  CONSTRAINT `fk_dangkysukien_loaive`
    FOREIGN KEY (`ID_LoaiVe`, `ID_SuKien`)
    REFERENCES `loaive` (`ID`, `ID_SuKien`),
  CONSTRAINT `fk_dangkysukien_nguoidung`
    FOREIGN KEY (`ID_NguoiDung`)
    REFERENCES `nguoidung` (`ID`),
  CONSTRAINT `fk_dangkysukien_sukien`
    FOREIGN KEY (`ID_SuKien`)
    REFERENCES `sukien` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
