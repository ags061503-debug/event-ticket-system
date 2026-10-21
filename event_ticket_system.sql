
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `event_ticket_system`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `event_ticket_system`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `dangkysukien`;
DROP TABLE IF EXISTS `sukien`;
DROP TABLE IF EXISTS `nguoidung`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `nguoidung` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `HoTen` varchar(100) NOT NULL,
  `Email` varchar(150) NOT NULL,
  `SoDienThoai` varchar(15) DEFAULT NULL,
  `MatKhau` varchar(255) NOT NULL,
  `VaiTro` enum('user','admin') NOT NULL DEFAULT 'user',
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp(),
  `NgayCapNhat` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `GioiTinh` enum('Nam','Nữ','Khác') DEFAULT NULL,
  `NgaySinh` date DEFAULT NULL,
  `AnhDaiDien` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`ID`),
  UNIQUE KEY `Email` (`Email`),
  UNIQUE KEY `SoDienThoai` (`SoDienThoai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sukien` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `TenSuKien` varchar(200) NOT NULL,
  `MoTa` text DEFAULT NULL,
  `DiaDiem` varchar(255) NOT NULL,
  `ThoiGian` datetime NOT NULL,
  `SoLuongToiDa` int(11) NOT NULL,
  `ID_NguoiTao` int(11) NOT NULL,
  `TrangThaiDuyet` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `TrangThai` enum('open','closed','cancelled','completed') NOT NULL DEFAULT 'open',
  `NgayTao` datetime NOT NULL DEFAULT current_timestamp(),
  `NgayCapNhat` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `fk_sukien_nguoitao` (`ID_NguoiTao`),
  CONSTRAINT `fk_sukien_nguoitao`
    FOREIGN KEY (`ID_NguoiTao`)
    REFERENCES `nguoidung` (`ID`)
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `dangkysukien` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_NguoiDung` int(11) NOT NULL,
  `ID_SuKien` int(11) NOT NULL,
  `NgayDangKy` datetime NOT NULL DEFAULT current_timestamp(),
  `TrangThai` enum('confirmed','cancelled','checked_in') NOT NULL DEFAULT 'confirmed',
  `MaVe` varchar(50) NOT NULL,
  `NgayCheckIn` datetime DEFAULT NULL,
  PRIMARY KEY (`ID`),
  UNIQUE KEY `MaVe` (`MaVe`),
  UNIQUE KEY `uq_nguoidung_sukien` (`ID_NguoiDung`,`ID_SuKien`),
  KEY `fk_dangky_sukien` (`ID_SuKien`),
  CONSTRAINT `fk_dangky_nguoidung`
    FOREIGN KEY (`ID_NguoiDung`)
    REFERENCES `nguoidung` (`ID`)
    ON UPDATE CASCADE,
  CONSTRAINT `fk_dangky_sukien`
    FOREIGN KEY (`ID_SuKien`)
    REFERENCES `sukien` (`ID`)
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
