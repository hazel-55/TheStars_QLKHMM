CREATE TABLE IF NOT EXISTS huyphieukho (
    loaiPhieu VARCHAR(6) NOT NULL,
    maPhieu VARCHAR(30) NOT NULL,
    maNguoiHuy VARCHAR(20) NOT NULL,
    thoiGianHuy DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    lyDoHuy VARCHAR(500) NOT NULL,
    PRIMARY KEY (loaiPhieu, maPhieu),
    CONSTRAINT fk_huyphieukho_nguoidung FOREIGN KEY (maNguoiHuy) REFERENCES nguoidung (MaNguoiDung)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

ALTER TABLE phieunhapxuatkho
    DROP CHECK chk_pnxk_trang_thai_xac_nhan,
    ADD CONSTRAINT chk_pnxk_trang_thai CHECK (
        (trangThai = 'NHAP' AND thoiGianXacNhan IS NULL)
        OR (trangThai = 'DA_XAC_NHAN' AND thoiGianXacNhan IS NOT NULL AND thoiGianXacNhan >= ngayLap)
        OR (trangThai = 'DA_HUY' AND (thoiGianXacNhan IS NULL OR thoiGianXacNhan >= ngayLap))
    );
