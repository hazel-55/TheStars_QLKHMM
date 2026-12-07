CREATE TABLE IF NOT EXISTS yeucaudathang (
    MaYeuCau VARCHAR(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
    MaKeHoach VARCHAR(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
    MaNguoiLap VARCHAR(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
    NgayGui DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    TrangThai VARCHAR(30) NOT NULL DEFAULT 'Chờ lập phiếu',
    PRIMARY KEY (MaYeuCau),
    KEY idx_yeucaudathang_kehoach (MaKeHoach)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chitietyeucaudathang (
    MaChiTiet INT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaYeuCau VARCHAR(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
    MaHang VARCHAR(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
    MaBienThe VARCHAR(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
    MaDanhMuc VARCHAR(20) NOT NULL,
    MaKho VARCHAR(20) NOT NULL,
    TenHang VARCHAR(255) NOT NULL,
    DonViTinh VARCHAR(50) DEFAULT NULL,
    SoLuongCan INT UNSIGNED NOT NULL,
    SoLuongDaXuat INT UNSIGNED NOT NULL,
    SoLuongTonKhaDung BIGINT UNSIGNED NOT NULL,
    SoLuongDapUng INT UNSIGNED NOT NULL,
    SoLuongThieu INT UNSIGNED NOT NULL,
    SoLuongDat INT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (MaChiTiet),
    KEY idx_chitietyeucaudathang_yeucau (MaYeuCau),
    CONSTRAINT fk_chitietyeucaudathang_yeucau FOREIGN KEY (MaYeuCau) REFERENCES yeucaudathang (MaYeuCau)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
