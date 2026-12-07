CREATE TABLE `nguoidung` (
  `MaNguoiDung` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `HoTen` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `VaiTro` varchar(30) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `HoatDong` tinyint NOT NULL DEFAULT '1',
  `tenDangNhap` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `matKhauHash` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `trangThai` varchar(30) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `Email` varchar(254) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `NgaySinh` date DEFAULT NULL,
  `SoDienThoai` varchar(16) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `BoPhan` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`MaNguoiDung`),
  UNIQUE KEY `uq_merge_tenDangNhap` (`tenDangNhap`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
CREATE TABLE `kho` (
  `MaKho` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `TenKho` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `LoaiKho` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `SucChua` decimal(18,2) DEFAULT NULL,
  `TrangThai` varchar(30) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `DiaChi` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `MaNguyenLieu` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `ghiChu` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `moTa` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `donViSucChua` varchar(30) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`MaKho`),
  UNIQUE KEY `UQ_Kho_MaNguyenLieu` (`MaNguyenLieu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
CREATE TABLE `hanghoa` (
  `MaHang` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `TenHang` varchar(150) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `DanhMuc` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `QuyCach` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `DonViTinh` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `trangThai` varchar(30) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `moTa` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `maDanhMuc` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `kieuDang` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`MaHang`),
  KEY `fk_kk_hanghoa_danhmuc` (`maDanhMuc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
CREATE TABLE `bienthehanghoa` (
  `maBienThe` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `maHangHoa` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `mauSac` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `kichThuoc` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `trangThai` varchar(30) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'HOAT_DONG',
  PRIMARY KEY (`maBienThe`),
  UNIQUE KEY `uq_bienthe` (`maHangHoa`,`mauSac`,`kichThuoc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
CREATE TABLE `danhmuchanghoa` (
  `maDanhMuc` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `tenDanhMuc` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `moTa` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`maDanhMuc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
CREATE TABLE `phancongquanlykho` (
  `maNguoiDung` varchar(20) COLLATE utf8mb3_unicode_ci NOT NULL,
  `maKho` varchar(20) COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`maNguoiDung`,`maKho`),
  KEY `maKho` (`maKho`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
CREATE TABLE `quydoisucchua` (
  `maBienThe` varchar(20) COLLATE utf8mb3_unicode_ci NOT NULL,
  `donViSucChua` varchar(30) COLLATE utf8mb3_unicode_ci NOT NULL,
  `sucChuaMoiDonViHang` decimal(18,6) NOT NULL,
  PRIMARY KEY (`maBienThe`,`donViSucChua`)
) ENGINE=InnoDB;
CREATE TABLE `tonkho` (
  `maKho` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `maBienThe` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `soLuongTon` decimal(18,3) NOT NULL DEFAULT '0.000',
  `soLuongGiuCho` decimal(18,3) NOT NULL DEFAULT '0.000',
  `ngayCapNhat` datetime NOT NULL DEFAULT '2026-10-27 00:00:00',
  `phienBan` int UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`maKho`,`maBienThe`),
  KEY `fk_tonkho_bt` (`maBienThe`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
CREATE TABLE `lichsubiendongtonkho` (
  `maLichSu` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `maKho` varchar(20) COLLATE utf8mb3_unicode_ci NOT NULL,
  `maBienThe` varchar(20) COLLATE utf8mb3_unicode_ci NOT NULL,
  `loaiBienDong` enum('CHOT_DAU','NHAP','XUAT','DIEU_CHINH_KIEM_KE') COLLATE utf8mb3_unicode_ci NOT NULL,
  `khoaSuKien` varchar(150) COLLATE utf8mb3_unicode_ci NOT NULL,
  `maChungTu` varchar(100) COLLATE utf8mb3_unicode_ci NOT NULL,
  `maPhieuKiemKe` varchar(30) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `soLuongTruoc` decimal(18,3) NOT NULL,
  `soLuongSau` decimal(18,3) NOT NULL,
  `soLuongThayDoi` decimal(18,3) GENERATED ALWAYS AS ((`soLuongSau` - `soLuongTruoc`)) STORED,
  `thoiGian` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `maNguoiThucHien` varchar(20) COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`maLichSu`),
  UNIQUE KEY `khoaSuKien` (`khoaSuKien`,`maKho`,`maBienThe`),
  UNIQUE KEY `maPhieuKiemKe` (`maPhieuKiemKe`,`maBienThe`),
  KEY `ix_kk_kho_ngay` (`maKho`,`thoiGian`),
  KEY `maBienThe` (`maBienThe`),
  KEY `maNguoiThucHien` (`maNguoiThucHien`)
) ENGINE=InnoDB;
CREATE TABLE `kiemkesothutu` (
  `nam` smallint NOT NULL,
  `soCuoi` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`nam`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
CREATE TABLE `phieukiemke` (
  `maPhieuKiemKe` varchar(30) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `maKho` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `maNguoiLap` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `thoiGianLap` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `maNguoiGui` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `thoiGianGui` datetime DEFAULT NULL,
  `trangThai` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'Nháp',
  `ghiChu` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `phienBan` int UNSIGNED NOT NULL DEFAULT '1',
  `maNguoiXuLy` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `thoiGianXuLy` datetime DEFAULT NULL,
  `lyDoTuChoi` varchar(500) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`maPhieuKiemKe`),
  KEY `maKho` (`maKho`),
  KEY `maNguoiLap` (`maNguoiLap`),
  KEY `maNguoiGui` (`maNguoiGui`),
  KEY `fk_kk_nguoi_xu_ly` (`maNguoiXuLy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
CREATE TABLE `chitietphieukiemke` (
  `maChiTiet` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `maPhieuKiemKe` varchar(30) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `maBienThe` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `soLuongTonHeThong` decimal(18,3) NOT NULL,
  `thoiDiemChotTon` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `phienBanTonLucChot` int UNSIGNED NOT NULL,
  `soLuongThucTe` decimal(18,3) DEFAULT NULL,
  `tinhTrangHangHoa` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `soLuongHangLoiTieuHuy` decimal(18,3) NOT NULL DEFAULT '0.000',
  `soLuongThucTeConLai` decimal(18,3) GENERATED ALWAYS AS ((`soLuongThucTe` - `soLuongHangLoiTieuHuy`)) STORED,
  `soLuongChenhLech` decimal(18,3) GENERATED ALWAYS AS (((`soLuongThucTe` - `soLuongHangLoiTieuHuy`) - `soLuongTonHeThong`)) STORED,
  `lyDoChenhLech` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `lyDoTieuHuy` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `hinhThucTieuHuy` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `noiDungGiaiTrinh` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  PRIMARY KEY (`maChiTiet`),
  UNIQUE KEY `uq_chitiet_bienthe` (`maPhieuKiemKe`,`maBienThe`),
  KEY `maBienThe` (`maBienThe`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `bienbangiaitrinh` (
  `maBienBan` varchar(30) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `maPhieuKiemKe` varchar(30) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `ngayLap` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `maNguoiLap` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `noiDungGiaiTrinh` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `tepDinhKem` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  PRIMARY KEY (`maBienBan`),
  UNIQUE KEY `maPhieuKiemKe` (`maPhieuKiemKe`),
  KEY `maNguoiLap` (`maNguoiLap`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;
CREATE TABLE `minhchungkiemke` (
  `maMinhChung` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `maChiTiet` bigint UNSIGNED NOT NULL,
  `tenMinhChung` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `loaiMinhChung` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `duongDanTep` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `kichThuocTep` bigint NOT NULL,
  `maNguoiDinhKem` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `thoiGianDinhKem` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`maMinhChung`),
  KEY `maChiTiet` (`maChiTiet`),
  KEY `maNguoiDinhKem` (`maNguoiDinhKem`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `thongbaokiemke` (
  `maThongBao` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `maPhieuKiemKe` varchar(30) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `maNguoiNhan` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `noiDung` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `thoiGianTao` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `daDoc` tinyint(1) NOT NULL DEFAULT '0',
  `thoiGianDoc` datetime DEFAULT NULL,
  PRIMARY KEY (`maThongBao`),
  KEY `maPhieuKiemKe` (`maPhieuKiemKe`),
  KEY `maNguoiNhan` (`maNguoiNhan`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;