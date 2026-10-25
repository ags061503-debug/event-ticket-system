-- =====================================================================
-- event_ticket_system  (bản đã chỉnh sửa)
-- Chạy file này sẽ XÓA và TẠO LẠI toàn bộ bảng -> hãy sao lưu dữ liệu cũ nếu cần.
-- Cách tạo tài khoản admin: đăng ký bình thường rồi chạy
--   UPDATE nguoidung SET VaiTro = 'admin' WHERE Email = 'email-cua-ban@example.com';
-- =====================================================================
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS event_ticket_system
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE event_ticket_system;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS dangkysukien;
DROP TABLE IF EXISTS lichsu_duyet_sukien;
DROP TABLE IF EXISTS loaive;
DROP TABLE IF EXISTS giay_phep_su_kien;
DROP TABLE IF EXISTS hinhanh_sukien;
DROP TABLE IF EXISTS chitiet_sukien;
DROP TABLE IF EXISTS sukien;
DROP TABLE IF EXISTS taikhoan_nganhang;
DROP TABLE IF EXISTS nguoidung;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. NGUOI DUNG
CREATE TABLE nguoidung (
    ID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    HoTen VARCHAR(100) NOT NULL,
    Email VARCHAR(150) NOT NULL UNIQUE,
    -- Cho phép NULL: form đăng ký/tài khoản cho để trống SĐT (UNIQUE vẫn cho nhiều NULL)
    SoDienThoai VARCHAR(20) NULL UNIQUE,
    MatKhau VARCHAR(255) NOT NULL,
    VaiTro ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    -- Giữ ENUM như bản cũ để database tự chặn giá trị sai
    GioiTinh ENUM('Nam', 'Nữ', 'Khác') NULL,
    NgaySinh DATE NULL,
    AnhDaiDien VARCHAR(255) NULL,
    NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 2. TAI KHOAN NGAN HANG (của người tổ chức, để nhận tiền bán vé)
CREATE TABLE taikhoan_nganhang (
    ID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ID_NguoiDung INT UNSIGNED NOT NULL,
    TenNganHang VARCHAR(150) NOT NULL,
    SoTaiKhoan VARCHAR(50) NOT NULL,
    TenChuTaiKhoan VARCHAR(150) NOT NULL,
    NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_tknh_nguoidung
        FOREIGN KEY (ID_NguoiDung) REFERENCES nguoidung(ID),

    -- Không lưu trùng một tài khoản của cùng một người
    UNIQUE KEY uq_tknh_nguoidung_stk (ID_NguoiDung, TenNganHang, SoTaiKhoan),
    -- Cần cho khóa ngoại kép ở bảng sukien (đảm bảo tài khoản thuộc đúng người tạo)
    UNIQUE KEY uq_tknh_id_nguoidung (ID, ID_NguoiDung)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 3. SU KIEN
CREATE TABLE sukien (
    ID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    TenSuKien VARCHAR(255) NOT NULL,
    DiaDiem VARCHAR(255) NOT NULL,
    ThoiGianBatDau DATETIME NOT NULL,
    ThoiGianKetThuc DATETIME NOT NULL,
    ThoiGianMoBan DATETIME NULL,
    ThoiGianDongBan DATETIME NULL,
    SoLuongToiDa INT UNSIGNED NOT NULL,

    ID_NguoiTao INT UNSIGNED NOT NULL,
    ID_TaiKhoanNganHang INT UNSIGNED NULL,

    -- Trạng thái duyệt hiện tại (lịch sử đầy đủ nằm ở lichsu_duyet_sukien)
    TrangThaiDuyet ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    ID_NguoiDuyet INT UNSIGNED NULL,
    LyDoKhongDuyet TEXT NULL,
    NgayDuyet DATETIME NULL,

    -- Trạng thái hoạt động do người tổ chức/admin quyết định.
    -- "Sắp mở bán / Đang bán / Đã đóng / Đã kết thúc" suy ra từ các mốc thời gian, không lưu.
    TrangThai ENUM('active', 'cancelled') NOT NULL DEFAULT 'active',

    NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_sukien_nguoitao
        FOREIGN KEY (ID_NguoiTao) REFERENCES nguoidung(ID),

    CONSTRAINT fk_sukien_nguoiduyet
        FOREIGN KEY (ID_NguoiDuyet) REFERENCES nguoidung(ID),

    -- Khóa kép: tài khoản ngân hàng phải thuộc chính người tạo sự kiện
    CONSTRAINT fk_sukien_taikhoannganhang
        FOREIGN KEY (ID_TaiKhoanNganHang, ID_NguoiTao)
        REFERENCES taikhoan_nganhang(ID, ID_NguoiDung),

    CONSTRAINT chk_sukien_thoigian CHECK (ThoiGianKetThuc > ThoiGianBatDau),
    CONSTRAINT chk_sukien_soluong  CHECK (SoLuongToiDa > 0),
    CONSTRAINT chk_sukien_thoigianban
        CHECK (ThoiGianMoBan IS NULL OR ThoiGianDongBan IS NULL OR ThoiGianDongBan > ThoiGianMoBan),

    -- pending: chưa có người duyệt. approved/rejected: phải có người duyệt + ngày duyệt.
    -- rejected: bắt buộc có lý do.
    CONSTRAINT chk_sukien_duyet CHECK (
        (TrangThaiDuyet = 'pending'
            AND ID_NguoiDuyet IS NULL AND NgayDuyet IS NULL)
        OR (TrangThaiDuyet = 'approved'
            AND ID_NguoiDuyet IS NOT NULL AND NgayDuyet IS NOT NULL)
        OR (TrangThaiDuyet = 'rejected'
            AND ID_NguoiDuyet IS NOT NULL AND NgayDuyet IS NOT NULL
            AND LyDoKhongDuyet IS NOT NULL AND LyDoKhongDuyet <> '')
    ),

    INDEX idx_sukien_nguoitao (ID_NguoiTao),
    -- Phục vụ trang chủ (approved + sắp diễn ra) và trang admin (pending)
    INDEX idx_sukien_duyet_thoigian (TrangThaiDuyet, ThoiGianBatDau)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 4. CHI TIET SU KIEN
CREATE TABLE chitiet_sukien (
    ID_SuKien INT UNSIGNED PRIMARY KEY,
    MoTaChiTiet TEXT NULL,
    ThongTinLienHe VARCHAR(500) NULL,

    CONSTRAINT fk_chitiet_sukien_sukien
        FOREIGN KEY (ID_SuKien) REFERENCES sukien(ID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 5. HINH ANH SU KIEN (chỉ lưu tên file/đường dẫn tương đối trong thư mục uploads/)
CREATE TABLE hinhanh_sukien (
    ID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ID_SuKien INT UNSIGNED NOT NULL,
    DuongDanAnh VARCHAR(500) NOT NULL,
    LaAnhBia TINYINT(1) NOT NULL DEFAULT 0,
    ThuTu INT UNSIGNED NOT NULL DEFAULT 0,
    NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_hinhanh_sukien_sukien
        FOREIGN KEY (ID_SuKien) REFERENCES sukien(ID) ON DELETE CASCADE,

    INDEX idx_hinhanh_sukien_thutu (ID_SuKien, ThuTu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 6. GIAY PHEP SU KIEN (tài liệu admin xem để duyệt)
CREATE TABLE giay_phep_su_kien (
    ID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ID_SuKien INT UNSIGNED NOT NULL,
    TenTaiLieu VARCHAR(255) NOT NULL,
    DuongDanTep VARCHAR(500) NOT NULL,
    LoaiTep VARCHAR(100) NOT NULL,
    KichThuocTep BIGINT UNSIGNED NOT NULL,
    NgayTaiLen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_giayphep_sukien_sukien
        FOREIGN KEY (ID_SuKien) REFERENCES sukien(ID) ON DELETE CASCADE,

    INDEX idx_giayphep_sukien (ID_SuKien)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 7. LOAI VE
CREATE TABLE loaive (
    ID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ID_SuKien INT UNSIGNED NOT NULL,
    TenLoaiVe VARCHAR(100) NOT NULL,
    MoTa TEXT NULL,
    GiaVe DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    SoLuongPhatHanh INT UNSIGNED NOT NULL,
    SoLuongDaBan INT UNSIGNED NOT NULL DEFAULT 0,
    ThoiGianMoBan DATETIME NULL,
    ThoiGianDongBan DATETIME NULL,
    TrangThai ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_loaive_sukien
        FOREIGN KEY (ID_SuKien) REFERENCES sukien(ID) ON DELETE CASCADE,

    CONSTRAINT chk_loaive_gia      CHECK (GiaVe >= 0),
    CONSTRAINT chk_loaive_phathanh CHECK (SoLuongPhatHanh > 0),
    CONSTRAINT chk_loaive_soluong  CHECK (SoLuongDaBan <= SoLuongPhatHanh),
    CONSTRAINT chk_loaive_thoigian
        CHECK (ThoiGianMoBan IS NULL OR ThoiGianDongBan IS NULL OR ThoiGianDongBan > ThoiGianMoBan),

    -- Cần cho khóa ngoại kép ở bảng dangkysukien
    UNIQUE KEY uq_loaive_id_sukien (ID, ID_SuKien),
    INDEX idx_loaive_sukien (ID_SuKien)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 8. LICH SU DUYET SU KIEN
CREATE TABLE lichsu_duyet_sukien (
    ID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ID_SuKien INT UNSIGNED NOT NULL,
    ID_NguoiDuyet INT UNSIGNED NOT NULL,
    TrangThaiDuyet ENUM('approved', 'rejected') NOT NULL,
    LyDoKhongDuyet TEXT NULL,
    NgayDuyet DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_lichsuduyet_sukien
        FOREIGN KEY (ID_SuKien) REFERENCES sukien(ID) ON DELETE CASCADE,

    CONSTRAINT fk_lichsuduyet_nguoiduyet
        FOREIGN KEY (ID_NguoiDuyet) REFERENCES nguoidung(ID),

    INDEX idx_lichsuduyet_sukien_ngay (ID_SuKien, NgayDuyet)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 9. DANG KY SU KIEN / VE
CREATE TABLE dangkysukien (
    ID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ID_NguoiDung INT UNSIGNED NOT NULL,
    ID_SuKien INT UNSIGNED NOT NULL,
    ID_LoaiVe INT UNSIGNED NOT NULL,
    NgayDangKy DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    MaVe VARCHAR(100) NOT NULL UNIQUE,
    GiaVeTaiThoiDiem DECIMAL(12,2) NOT NULL,
    TrangThai ENUM('confirmed', 'cancelled', 'checked_in') NOT NULL DEFAULT 'confirmed',
    TrangThaiThanhToan ENUM('unpaid', 'pending', 'paid', 'refunded') NOT NULL DEFAULT 'unpaid',
    NgayThanhToan DATETIME NULL,
    NgayCheckIn DATETIME NULL,

    CONSTRAINT fk_dangkysukien_nguoidung
        FOREIGN KEY (ID_NguoiDung) REFERENCES nguoidung(ID),

    CONSTRAINT fk_dangkysukien_sukien
        FOREIGN KEY (ID_SuKien) REFERENCES sukien(ID),

    -- Khóa kép: loại vé phải thuộc đúng sự kiện được đăng ký
    -- (không thể có vé của sự kiện A mang loại vé của sự kiện B)
    CONSTRAINT fk_dangkysukien_loaive
        FOREIGN KEY (ID_LoaiVe, ID_SuKien) REFERENCES loaive(ID, ID_SuKien),

    CONSTRAINT chk_dangkysukien_gia CHECK (GiaVeTaiThoiDiem >= 0),

    INDEX idx_dangkysukien_nguoidung (ID_NguoiDung),
    INDEX idx_dangkysukien_sukien (ID_SuKien),
    INDEX idx_dangkysukien_loaive (ID_LoaiVe, ID_SuKien)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;