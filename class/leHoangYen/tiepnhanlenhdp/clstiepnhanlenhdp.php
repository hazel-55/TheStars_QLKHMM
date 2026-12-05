<?php

class TiepNhanLenhDP
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    public function layKhoPhuTrach($maNhanVien)
    {
        $sql = "
            SELECT
                k.MaKho AS maKho,
                k.TenKho AS tenKho,
                k.LoaiKho AS loaiKho,
                k.SucChua AS sucChua,
                k.donViSucChua AS donViSucChua,
                k.DiaChi AS diaChi,
                k.MaNhanVienKho AS maNhanVienKho
            FROM Kho k
            WHERE k.MaNhanVienKho = ?
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            throw new RuntimeException('Không thể lấy thông tin kho phụ trách: ' . $this->conn->error);
        }

        $stmt->bind_param('s', $maNhanVien);
        $stmt->execute();
        $kho = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $kho ?: null;
    }

  
public function layDanhSachLenhTheoNhanVien($maNhanVien, $chiDaTiepNhan = false)
{
    $kho = $this->layKhoPhuTrach($maNhanVien);

    if (!$kho) {
        throw new RuntimeException('Tài khoản này chưa được phân công phụ trách kho nào.');
    }

    $maKho = $kho['maKho'];
    $ketQua = [];
    $flagDaTiepNhan = $chiDaTiepNhan ? 1 : 0;

    $sql = "
        SELECT
            ld.maLenh,
            ld.ngayLap,
            ld.loaiNghiepVu,
            ld.maNguoiLap,
            ld.maNhanVienKho,
            ld.maYCXTP,
            ld.maYCXNL,
            ld.trangThai,
            ld.thoiGianTiepNhan,
            ld.ghiChu,
            nd.HoTen AS tenNguoiLap,
            COALESCE(
                ld.maYCXTP,
                ld.maYCXNL,
                ld.maYCCK,
                ld.maBBHangLoi,
                ld.maBBHoanTra,
                ld.maYCNhapTP,
                ld.maDonNCC
            ) AS maPhieu,
            (
                SELECT COUNT(*)
                FROM ChiTietDieuPhoi ct
                WHERE ct.maLenh = ld.maLenh
            ) AS soDongChiTiet
        FROM LenhDieuPhoi ld
        LEFT JOIN NguoiDung nd
            ON ld.maNguoiLap = nd.MaNguoiDung
        WHERE ld.maNhanVienKho = ?
          AND (
              TRIM(ld.trangThai) = 'Đã tiếp nhận'
              OR (? = 0 AND TRIM(ld.trangThai) = 'Chờ tiếp nhận')
              OR (? = 1 AND TRIM(ld.trangThai) = 'Hoàn thành')
          )
        ORDER BY ld.ngayLap DESC, ld.maLenh DESC
    ";

    $stmt = $this->conn->prepare($sql);

    if (!$stmt) {
        throw new RuntimeException(
            'Không thể chuẩn bị truy vấn danh sách lệnh: ' . $this->conn->error
        );
    }

    $stmt->bind_param(
        'sii',
        $maNhanVien,
        $flagDaTiepNhan,
        $flagDaTiepNhan
    );

    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $row['maKho'] = $maKho;
        $row['tenKho'] = $kho['tenKho'];
        $ketQua[] = $row;
    }

    $stmt->close();

    return $ketQua;
}

   
public function layChiTietLenh($maLenh, $maNhanVien)
{
    $thongTinKho = $this->layKhoPhuTrach($maNhanVien);

    if (!$thongTinKho) {
        return null;
    }

    $maKho = $thongTinKho['maKho'];

    $sql = "
        SELECT
            ld.*,
            nd.HoTen AS tenNguoiLap,
            nv.HoTen AS tenNhanVienKho,
            COALESCE(
                ld.maYCXTP,
                ld.maYCXNL,
                ld.maYCCK,
                ld.maBBHangLoi,
                ld.maBBHoanTra,
                ld.maYCNhapTP,
                ld.maDonNCC
            ) AS maPhieu
        FROM LenhDieuPhoi ld
        LEFT JOIN NguoiDung nd
            ON ld.maNguoiLap = nd.MaNguoiDung
        LEFT JOIN NguoiDung nv
            ON nv.MaNguoiDung = ?
        WHERE ld.maLenh = ?
          AND ld.maNhanVienKho = ?
          AND TRIM(COALESCE(ld.trangThai, '')) IN (
              'Chờ tiếp nhận',
              'Đã tiếp nhận',
              'Hoàn thành'
          )
        LIMIT 1
    ";

    $stmt = $this->conn->prepare($sql);

    if (!$stmt) {
        throw new RuntimeException(
            'Không thể lấy thông tin lệnh: ' . $this->conn->error
        );
    }

    $stmt->bind_param('sss', $maNhanVien, $maLenh, $maNhanVien);
    $stmt->execute();

    $lenh = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$lenh) {
        return null;
    }

    $lenh['maKho'] = $thongTinKho['maKho'] ?? '';
    $lenh['tenKho'] = $thongTinKho['tenKho'] ?? '';
    $lenh['loaiKho'] = $thongTinKho['loaiKho'] ?? '';
    $lenh['sucChua'] = $thongTinKho['sucChua'] ?? '';
    $lenh['donViSucChua'] = $thongTinKho['donViSucChua'] ?? '';
    $lenh['diaChi'] = $thongTinKho['diaChi'] ?? '';
    $lenh['nguoiLapPhieu'] = '';
    $lenh['ngayLapPhieu'] = '';
    $lenh['ghiChuPhieu'] = '';
    $lenh['danhMucHang'] = '';

    $maPhieu = '';
    $sqlPhieu = '';

    if (!empty($lenh['maYCXTP'])) {
        $maPhieu = $lenh['maYCXTP'];

        $sqlPhieu = "
            SELECT
                p.maPhieu,
                p.ngayLap,
                p.ghiChu,
                nd.HoTen AS nguoiLapPhieu
            FROM PhieuYeuCauXuatThanhPham p
            LEFT JOIN NguoiDung nd
                ON p.maNguoiLap = nd.MaNguoiDung
            WHERE p.maPhieu = ?
            LIMIT 1
        ";
    } elseif (!empty($lenh['maYCXNL'])) {
        $maPhieu = $lenh['maYCXNL'];

        $sqlPhieu = "
            SELECT
                MaYeuCau AS maPhieu,
                NgayLap AS ngayLap,
                GhiChu AS ghiChu,
                NULL AS nguoiLapPhieu
            FROM PhieuYeuCauXuatNguyenLieu
            WHERE MaYeuCau = ?
            LIMIT 1
        ";
    } elseif (!empty($lenh['maYCNhapTP'])) {
        $maPhieu = $lenh['maYCNhapTP'];

        $sqlPhieu = "
            SELECT
                MaPhieu AS maPhieu,
                NgayLap AS ngayLap,
                GhiChu AS ghiChu,
                NULL AS nguoiLapPhieu
            FROM phieuyeucaunhapthanhpham
            WHERE MaPhieu = ?
            LIMIT 1
        ";
    }

    if ($maPhieu !== '' && $sqlPhieu !== '') {
        $stmt = $this->conn->prepare($sqlPhieu);

        if (!$stmt) {
            throw new RuntimeException(
                'Không thể lấy thông tin phiếu: ' . $this->conn->error
            );
        }

        $stmt->bind_param('s', $maPhieu);
        $stmt->execute();

        $phieu = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($phieu) {
            $lenh['nguoiLapPhieu'] = $phieu['nguoiLapPhieu'] ?? '';
            $lenh['ngayLapPhieu'] = $phieu['ngayLap'] ?? '';
            $lenh['ghiChuPhieu'] = $phieu['ghiChu'] ?? '';
        }
    }

    $sqlChiTiet = "
        SELECT
            ct.maLenh,
            ct.sttDong,
            ct.maBienThe,
            ct.maNguyenLieu,
            COALESCE(
                NULLIF(ct.maNguyenLieu, ''),
                ct.maBienThe
            ) AS maHang,
            ct.soLuong,
            ct.soLuong AS soLuongYeuCau,
            ct.ghiChu,
            bt.mauSac,
            bt.kichThuoc,
            bt.maHangHoa,
            CASE
                WHEN ct.maNguyenLieu IS NOT NULL
                     AND ct.maNguyenLieu <> ''
                THEN nl.TenNguyenLieu
                ELSE hh.TenHang
            END AS tenHang,
            CASE
                WHEN ct.maNguyenLieu IS NOT NULL
                     AND ct.maNguyenLieu <> ''
                THEN nl.DonViTinh
                ELSE hh.DonViTinh
            END AS donVi,
            CASE
                WHEN ct.maNguyenLieu IS NOT NULL
                     AND ct.maNguyenLieu <> ''
                THEN nl.DonViTinh
                ELSE hh.DonViTinh
            END AS donViTinh,
            nl.TenNguyenLieu AS tenNguyenLieu,
            nl.DonViTinh AS donViNguyenLieu,
            CASE
                WHEN ct.maNguyenLieu IS NOT NULL
                     AND ct.maNguyenLieu <> ''
                THEN NULL
                ELSE hh.DanhMuc
            END AS danhMucHang
        FROM ChiTietDieuPhoi ct
        LEFT JOIN BienTheHangHoa bt
            ON ct.maBienThe = bt.maBienThe
        LEFT JOIN HangHoa hh
            ON bt.maHangHoa = hh.MaHang
        LEFT JOIN NguyenLieu nl
            ON ct.maNguyenLieu = nl.MaNguyenLieu
        WHERE ct.maLenh = ?
        ORDER BY ct.sttDong ASC
    ";

    $stmt = $this->conn->prepare($sqlChiTiet);

    if (!$stmt) {
        throw new RuntimeException(
            'Không thể lấy chi tiết hàng hóa: ' . $this->conn->error
        );
    }

    $stmt->bind_param('s', $maLenh);
    $stmt->execute();

    $result = $stmt->get_result();
    $chiTiet = [];

    while ($row = $result->fetch_assoc()) {
        $chiTiet[] = $row;
    }

    $stmt->close();

    $lenh['chiTiet'] = $chiTiet;

    if (!empty($chiTiet)) {
        $lenh['danhMucHang'] = $chiTiet[0]['danhMucHang'] ?? '';
    }

    return $lenh;
}


   

public function tiepNhanLenh($maLenh, $maNhanVien)
{
    try {
        $this->conn->begin_transaction();

        $kho = $this->layKhoPhuTrach($maNhanVien);

        if (!$kho) {
            throw new RuntimeException(
                'Tài khoản này chưa được phân công phụ trách kho nào.'
            );
        }

        $maKho = $kho['maKho'];

        // Kiểm tra lệnh có được phân công cho nhân viên không
        $sql = "
            SELECT
                ld.maLenh,
                ld.trangThai,
                ld.maYCXTP,
                ld.maYCXNL,
                ld.maYCNhapTP
            FROM LenhDieuPhoi ld
            WHERE ld.maLenh = ?
              AND ld.maNhanVienKho = ?
            LIMIT 1
            FOR UPDATE
        ";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            throw new RuntimeException(
                'Không thể lấy thông tin lệnh: ' . $this->conn->error
            );
        }

        $stmt->bind_param('ss', $maLenh, $maNhanVien);
        $stmt->execute();

        $lenh = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$lenh) {
            throw new RuntimeException(
                'Lệnh không thuộc nhân viên được phân công.'
            );
        }

        $trangThaiHienTai = trim($lenh['trangThai'] ?? '');

        if ($trangThaiHienTai === 'Đã hủy') {
            throw new RuntimeException(
                'Lệnh này đã bị hủy, không thể tiếp nhận.'
            );
        }

        if ($trangThaiHienTai !== 'Chờ tiếp nhận') {
            throw new RuntimeException(
                'Lệnh đã được tiếp nhận hoặc không còn hợp lệ.'
            );
        }

        $laXuatThanhPham = !empty($lenh['maYCXTP']);
        $laXuatNguyenLieu = !empty($lenh['maYCXNL']);
        $laNhapThanhPham = !empty($lenh['maYCNhapTP']);

        if (!$laXuatThanhPham && !$laXuatNguyenLieu && !$laNhapThanhPham) {
            throw new RuntimeException(
                'Không xác định được loại nghiệp vụ của lệnh.'
            );
        }

        // Lấy toàn bộ chi tiết hàng hóa của lệnh
        $sqlChiTiet = "
            SELECT
                ct.maBienThe,
                ct.maNguyenLieu,
                bt.maHangHoa AS maHang,
                ct.soLuong
            FROM ChiTietDieuPhoi ct
            LEFT JOIN BienTheHangHoa bt
                ON bt.maBienThe = ct.maBienThe
            WHERE ct.maLenh = ?
            ORDER BY ct.sttDong ASC
            FOR UPDATE
        ";

        $stmt = $this->conn->prepare($sqlChiTiet);

        if (!$stmt) {
            throw new RuntimeException(
                'Không thể lấy chi tiết lệnh: ' . $this->conn->error
            );
        }

        $stmt->bind_param('s', $maLenh);
        $stmt->execute();

        $result = $stmt->get_result();
        $chiTiet = [];

        while ($row = $result->fetch_assoc()) {
            $chiTiet[] = $row;
        }

        $stmt->close();

        if (empty($chiTiet)) {
            throw new RuntimeException(
                'Lệnh chưa có thông tin chi tiết hàng hóa.'
            );
        }

        // Kiểm tra dữ liệu chi tiết
        foreach ($chiTiet as $dong) {
            $maBienThe = trim($dong['maBienThe'] ?? '');
            $maNguyenLieu = trim($dong['maNguyenLieu'] ?? '');
            $soLuong = (float)($dong['soLuong'] ?? 0);

            if ($soLuong <= 0) {
                throw new RuntimeException(
                    'Số lượng chi tiết không hợp lệ.'
                );
            }

            if ($laXuatNguyenLieu && $maNguyenLieu === '') {
                throw new RuntimeException(
                    'Chi tiết xuất nguyên liệu chưa có mã nguyên liệu.'
                );
            }

            if ($laXuatThanhPham && $maBienThe === '') {
                throw new RuntimeException(
                    'Chi tiết xuất thành phẩm chưa có mã biến thể.'
                );
            }

            if ($laNhapThanhPham && $maBienThe === '') {
                throw new RuntimeException(
                    'Chi tiết nhập thành phẩm chưa có mã biến thể.'
                );
            }
        }

        // Cập nhật trạng thái tiếp nhận
        $sqlTrangThai = "
            UPDATE LenhDieuPhoi
            SET
                trangThai = 'Đã tiếp nhận',
                thoiGianTiepNhan = NOW()
            WHERE maLenh = ?
              AND maNhanVienKho = ?
              AND trangThai = 'Chờ tiếp nhận'
        ";

        $stmtTrangThai = $this->conn->prepare($sqlTrangThai);

        if (!$stmtTrangThai) {
            throw new RuntimeException(
                'Không thể chuẩn bị cập nhật trạng thái: ' . $this->conn->error
            );
        }

        $stmtTrangThai->bind_param(
            'ss',
            $maLenh,
            $maNhanVien
        );

        if (!$stmtTrangThai->execute()) {
            $stmtTrangThai->close();

            throw new RuntimeException(
                'Không thể cập nhật trạng thái lệnh.'
            );
        }

        if ($stmtTrangThai->affected_rows !== 1) {
            $stmtTrangThai->close();

            throw new RuntimeException(
                'Lệnh không thuộc nhân viên của bạn hoặc đã được tiếp nhận.'
            );
        }

        $stmtTrangThai->close();

        $this->conn->commit();

        return [
            'thanhCong' => true,
            'thongBao' => 'Tiếp nhận lệnh thành công.'
        ];

    } catch (Throwable $e) {
        $this->conn->rollback();

        return [
            'thanhCong' => false,
            'thongBao' => 'Không thể tiếp nhận lệnh: ' . $e->getMessage()
        ];
    }
}



}
