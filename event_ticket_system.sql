-- ============================================================
--  EVENT TICKET SYSTEM - Cấu trúc cơ sở dữ liệu (chỉ gồm bảng, không có dữ liệu)
--  Cách dùng: phpMyAdmin -> Import file này (hoặc: mysql -u root < event_ticket_system.sql)
--  Tạo sẵn cơ sở dữ liệu `event_ticket_system` nếu chưa có.
-- ============================================================

CREATE DATABASE IF NOT EXISTS `event_ticket_system`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `event_ticket_system`;

-- ------------------------------------------------------------
-- 1. nguoidung: tài khoản người dùng (VaiTro = 'admin' là quản trị viên)
-- ------------------------------------------------------------
CREATE TABLE `nguoidung` (
  `ID`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `HoTen`       VARCHAR(100) NOT NULL,
  `Email`       VARCHAR(150) NOT NULL,
  `SoDienThoai` VARCHAR(20)  DEFAULT NULL,
  `MatKhau`     VARCHAR(255) NOT NULL,                       -- lưu mã băm password_hash(), không lưu mật khẩu thuần
  `VaiTro`      ENUM('user','admin') NOT NULL DEFAULT 'user',
  `GioiTinh`    ENUM('Nam','Nữ','Khác') DEFAULT NULL,
  `NgaySinh`    DATE DEFAULT NULL,
  `AnhDaiDien`  VARCHAR(255) DEFAULT NULL,
  `NgayTao`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `NgayCapNhat` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID`),
  UNIQUE KEY `Email` (`Email`),
  UNIQUE KEY `SoDienThoai` (`SoDienThoai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. taikhoan_nganhang: tài khoản nhận tiền của người tạo sự kiện
-- ------------------------------------------------------------
CREATE TABLE `taikhoan_nganhang` (
  `ID`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_NguoiDung`   INT UNSIGNED NOT NULL,
  `TenNganHang`    VARCHAR(150) NOT NULL,
  `SoTaiKhoan`     VARCHAR(50)  NOT NULL,
  `TenChuTaiKhoan` VARCHAR(150) NOT NULL,
  `NgayTao`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `NgayCapNhat`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_tknh_nguoidung_stk` (`ID_NguoiDung`,`TenNganHang`,`SoTaiKhoan`),
  UNIQUE KEY `uq_tknh_id_nguoidung` (`ID`,`ID_NguoiDung`),
  CONSTRAINT `fk_tknh_nguoidung` FOREIGN KEY (`ID_NguoiDung`) REFERENCES `nguoidung` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. sukien: sự kiện (TrangThaiDuyet: chờ duyệt / đã duyệt / từ chối)
-- ------------------------------------------------------------
CREATE TABLE `sukien` (
  `ID`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `TenSuKien`           VARCHAR(255) NOT NULL,
  `DiaDiem`             VARCHAR(255) NOT NULL,
  `DanhMuc`             ENUM('music','event','sport','workshop','other') NOT NULL DEFAULT 'other',
  `ThoiGianBatDau`      DATETIME NOT NULL,
  `ThoiGianKetThuc`     DATETIME NOT NULL,
  `ThoiGianMoBan`       DATETIME DEFAULT NULL,
  `ThoiGianDongBan`     DATETIME DEFAULT NULL,
  `SoLuongToiDa`        INT UNSIGNED NOT NULL,
  `ID_NguoiTao`         INT UNSIGNED NOT NULL,
  `ID_TaiKhoanNganHang` INT UNSIGNED DEFAULT NULL,
  `TrangThaiDuyet`      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `ID_NguoiDuyet`       INT UNSIGNED DEFAULT NULL,
  `LyDoKhongDuyet`      TEXT DEFAULT NULL,
  `NgayDuyet`           DATETIME DEFAULT NULL,
  `TrangThai`           ENUM('active','cancelled') NOT NULL DEFAULT 'active',
  `NgayTao`             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `NgayCapNhat`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID`),
  KEY `fk_sukien_nguoiduyet` (`ID_NguoiDuyet`),
  KEY `fk_sukien_taikhoannganhang` (`ID_TaiKhoanNganHang`,`ID_NguoiTao`),
  KEY `idx_sukien_nguoitao` (`ID_NguoiTao`),
  KEY `idx_sukien_duyet_thoigian` (`TrangThaiDuyet`,`ThoiGianBatDau`),
  CONSTRAINT `fk_sukien_nguoiduyet` FOREIGN KEY (`ID_NguoiDuyet`) REFERENCES `nguoidung` (`ID`),
  CONSTRAINT `fk_sukien_nguoitao`   FOREIGN KEY (`ID_NguoiTao`)   REFERENCES `nguoidung` (`ID`),
  CONSTRAINT `fk_sukien_taikhoannganhang` FOREIGN KEY (`ID_TaiKhoanNganHang`,`ID_NguoiTao`)
    REFERENCES `taikhoan_nganhang` (`ID`,`ID_NguoiDung`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. chitiet_sukien: mô tả và thông tin liên hệ (1 sự kiện - 1 dòng)
-- ------------------------------------------------------------
CREATE TABLE `chitiet_sukien` (
  `ID_SuKien`      INT UNSIGNED NOT NULL,
  `MoTaChiTiet`    TEXT DEFAULT NULL,
  `ThongTinLienHe` VARCHAR(500) DEFAULT NULL,
  PRIMARY KEY (`ID_SuKien`),
  CONSTRAINT `fk_chitiet_sukien_sukien` FOREIGN KEY (`ID_SuKien`) REFERENCES `sukien` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. loaive: các loại vé của sự kiện
-- ------------------------------------------------------------
CREATE TABLE `loaive` (
  `ID`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_SuKien`       INT UNSIGNED NOT NULL,
  `TenLoaiVe`       VARCHAR(100) NOT NULL,
  `MoTa`            TEXT DEFAULT NULL,
  `GiaVe`           DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `SoLuongPhatHanh` INT UNSIGNED NOT NULL,
  `SoLuongDaBan`    INT UNSIGNED NOT NULL DEFAULT 0,
  `ThoiGianMoBan`   DATETIME DEFAULT NULL,
  `ThoiGianDongBan` DATETIME DEFAULT NULL,
  `TrangThai`       ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `NgayTao`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `NgayCapNhat`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_loaive_id_sukien` (`ID`,`ID_SuKien`),
  KEY `idx_loaive_sukien` (`ID_SuKien`),
  CONSTRAINT `fk_loaive_sukien` FOREIGN KEY (`ID_SuKien`) REFERENCES `sukien` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. hinhanh_sukien: ảnh của sự kiện (LaAnhBia = 1 là ảnh bìa)
-- ------------------------------------------------------------
CREATE TABLE `hinhanh_sukien` (
  `ID`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_SuKien`   INT UNSIGNED NOT NULL,
  `DuongDanAnh` VARCHAR(500) NOT NULL,
  `LaAnhBia`    TINYINT(1) NOT NULL DEFAULT 0,
  `ThuTu`       INT UNSIGNED NOT NULL DEFAULT 0,
  `NgayTao`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID`),
  KEY `idx_hinhanh_sukien_thutu` (`ID_SuKien`,`ThuTu`),
  CONSTRAINT `fk_hinhanh_sukien_sukien` FOREIGN KEY (`ID_SuKien`) REFERENCES `sukien` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. lichsu_duyet_sukien: lịch sử duyệt / từ chối của admin
-- ------------------------------------------------------------
CREATE TABLE `lichsu_duyet_sukien` (
  `ID`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_SuKien`      INT UNSIGNED NOT NULL,
  `ID_NguoiDuyet`  INT UNSIGNED NOT NULL,
  `TrangThaiDuyet` ENUM('approved','rejected') NOT NULL,
  `LyDoKhongDuyet` TEXT DEFAULT NULL,
  `NgayDuyet`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID`),
  KEY `fk_lichsuduyet_nguoiduyet` (`ID_NguoiDuyet`),
  KEY `idx_lichsuduyet_sukien_ngay` (`ID_SuKien`,`NgayDuyet`),
  CONSTRAINT `fk_lichsuduyet_nguoiduyet` FOREIGN KEY (`ID_NguoiDuyet`) REFERENCES `nguoidung` (`ID`),
  CONSTRAINT `fk_lichsuduyet_sukien`     FOREIGN KEY (`ID_SuKien`)     REFERENCES `sukien` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. dangkysukien: vé đã đăng ký / mua của người dùng
-- ------------------------------------------------------------
CREATE TABLE `dangkysukien` (
  `ID`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_NguoiDung`       INT UNSIGNED NOT NULL,
  `ID_SuKien`          INT UNSIGNED NOT NULL,
  `ID_LoaiVe`          INT UNSIGNED NOT NULL,
  `NgayDangKy`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `MaVe`               VARCHAR(100) NOT NULL,
  `GiaVeTaiThoiDiem`   DECIMAL(12,2) NOT NULL,
  `TrangThai`          ENUM('confirmed','cancelled','checked_in') NOT NULL DEFAULT 'confirmed',
  `TrangThaiThanhToan` ENUM('unpaid','pending','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `NgayThanhToan`      DATETIME DEFAULT NULL,
  `NgayCheckIn`        DATETIME DEFAULT NULL,
  PRIMARY KEY (`ID`),
  UNIQUE KEY `MaVe` (`MaVe`),
  KEY `idx_dangkysukien_nguoidung` (`ID_NguoiDung`),
  KEY `idx_dangkysukien_sukien` (`ID_SuKien`),
  KEY `idx_dangkysukien_loaive` (`ID_LoaiVe`,`ID_SuKien`),
  CONSTRAINT `fk_dangkysukien_loaive`    FOREIGN KEY (`ID_LoaiVe`,`ID_SuKien`) REFERENCES `loaive` (`ID`,`ID_SuKien`),
  CONSTRAINT `fk_dangkysukien_nguoidung` FOREIGN KEY (`ID_NguoiDung`) REFERENCES `nguoidung` (`ID`),
  CONSTRAINT `fk_dangkysukien_sukien`    FOREIGN KEY (`ID_SuKien`)    REFERENCES `sukien` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
