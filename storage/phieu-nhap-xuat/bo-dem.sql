CREATE TABLE IF NOT EXISTS bodemphieunhapxuat (
    loaiPhieu VARCHAR(4) NOT NULL,
    nam SMALLINT UNSIGNED NOT NULL,
    soCuoi SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (loaiPhieu, nam),
    CHECK (loaiPhieu IN ('NHAP', 'XUAT')),
    CHECK (soCuoi <= 9999)
) ENGINE=InnoDB;
