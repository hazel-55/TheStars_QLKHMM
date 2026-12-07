<?php

class TiepNhanLenhDP
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // =========================================
    // LẤY DANH SÁCH LỆNH THEO NHÂN VIÊN
    // =========================================

    public function layDanhSachLenhTheoNhanVien($maNhanVien, $chiDaTiepNhan = false)
    {
        $ketQua = [];

        $sql = "
            SELECT
                ld.maLenh,
                ld.ngayLap,
                ld.loaiNghiepVu,
                ld.maNguoiLap,
                ld.maNhanVienKho,
                ld.maYCXTP,
                ld.maYCXNL,
                ld.maBBHangLoi,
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

        $stmt->bind_param('sii', $maNhanVien, $chiDaTiepNhan, $chiDaTiepNhan);
        $stmt->execute();

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $ketQua[] = $row;
        }

        $stmt->close();

        return $ketQua;
    }

    // =========================================
    // LẤY CHI TIẾT LỆNH THEO NHÂN VIÊN
    // =========================================

    public function layChiTietLenh($maLenh, $maNhanVien)
    {
        // =========================================
        // 1. LẤY THÔNG TIN LỆNH VÀ NHÂN VIÊN
        // =========================================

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
                ON ld.maNhanVienKho = nv.MaNguoiDung

          WHERE ld.maLenh = ?
  AND ld.maNhanVienKho = ?
  AND TRIM(COALESCE(ld.trangThai, '')) IN ('Chờ tiếp nhận', 'Đã tiếp nhận', 'Đang thực hiện', 'Hoàn thành')

LIMIT 1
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
            return null;
        }

        // =========================================
        // 2. LẤY THÔNG TIN KHO THEO NHÂN VIÊN
        // =========================================

        $sqlKho = "
            SELECT
                k.MaKho AS maKho,
                k.TenKho AS tenKho,
                k.LoaiKho AS loaiKho,
                k.SucChua AS sucChua,
                k.donViSucChua AS donViSucChua,
                k.DiaChi AS diaChi

            FROM Kho k

            WHERE k.MaNhanVienKho = ?

            LIMIT 1
        ";

        $stmtKho = $this->conn->prepare($sqlKho);

        if (!$stmtKho) {
            throw new RuntimeException(
                'Không thể lấy thông tin kho: ' . $this->conn->error
            );
        }

        $stmtKho->bind_param('s', $maNhanVien);
        $stmtKho->execute();

        $thongTinKho = $stmtKho->get_result()->fetch_assoc();

        $stmtKho->close();

        $lenh['maKho'] = $thongTinKho['maKho'] ?? '';
        $lenh['tenKho'] = $thongTinKho['tenKho'] ?? '';
        $lenh['loaiKho'] = $thongTinKho['loaiKho'] ?? '';
        $lenh['sucChua'] = $thongTinKho['sucChua'] ?? '';
        $lenh['donViSucChua'] = $thongTinKho['donViSucChua'] ?? '';
        $lenh['diaChi'] = $thongTinKho['diaChi'] ?? '';

        // =========================================
        // 3. KHỞI TẠO THÔNG TIN PHIẾU
        // =========================================

        $lenh['nguoiLapPhieu'] = '';
        $lenh['ngayLapPhieu'] = '';
        $lenh['ghiChuPhieu'] = '';
        $lenh['danhMucHang'] = '';

        $maPhieu = '';
        $sqlPhieu = '';

        // =========================================
        // 4. LẤY THÔNG TIN PHIẾU GỐC
        // =========================================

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

        // =========================================
        // 5. LẤY CHI TIẾT HÀNG HÓA
        // =========================================

        $chiTiet = $this->layDongHangCuaLenh($maLenh, $lenh['maYCXNL'] ?? null);
        $lenh['chiTiet'] = $chiTiet;

        if (!empty($chiTiet)) {
            $lenh['danhMucHang'] = $chiTiet[0]['danhMucHang'] ?? '';
        }

        return $lenh;
    }

    public function layDongHangCuaLenh(string $maLenh, ?string $maPhieuXuatNguyenLieu): array
    {
        // Lệnh cũ có thể thiếu mã biến thể. Chỉ ghép nhóm khi số dòng cùng mã hàng và số lượng khớp phiếu nguồn.
        $sqlChiTiet = "
            WITH dongLenh AS (
                SELECT ct.*,
                    ROW_NUMBER() OVER (PARTITION BY ct.maNguyenLieu, ct.soLuong ORDER BY ct.sttDong) AS thuTu,
                    COUNT(*) OVER (PARTITION BY ct.maNguyenLieu, ct.soLuong) AS soDong,
                    COUNT(NULLIF(ct.maBienThe, '')) OVER (PARTITION BY ct.maNguyenLieu, ct.soLuong) AS soDongCoBienThe
                FROM ChiTietDieuPhoi ct
                WHERE ct.maLenh = ?
            ),
            dongNguon AS (
                SELECT ck.MaHangHoa, ck.MaBienThe, yc.SoLuongYeuCau,
                    ROW_NUMBER() OVER (
                        PARTITION BY ck.MaHangHoa, yc.SoLuongYeuCau ORDER BY yc.MaChiTietYeuCau
                    ) AS thuTu,
                    COUNT(*) OVER (PARTITION BY ck.MaHangHoa, yc.SoLuongYeuCau) AS soDong
                FROM ChiTietYeuCauXuatNguyenLieu yc
                INNER JOIN ChiTietKeHoachSanXuat ck ON ck.MaChiTietKeHoach = yc.MaChiTietKeHoach
                WHERE yc.MaYeuCau = ?
            )
            SELECT
                ct.maLenh,
                ct.sttDong,
                bt.maBienThe,
                ct.maNguyenLieu,

                COALESCE(hh.MaHang, NULLIF(ct.maNguyenLieu, ''), ct.maBienThe) AS maHang,

                ct.soLuong,
                ct.soLuong AS soLuongYeuCau,
                ct.ghiChu,

                bt.mauSac,
                bt.kichThuoc,
                bt.kieuDang,
                bt.maHangHoa,

                hh.TenHang AS tenHang,
                hh.DonViTinh AS donVi,
                hh.DanhMuc AS danhMucHang

            FROM dongLenh ct

            LEFT JOIN dongNguon nguon
                ON ct.soDongCoBienThe = 0
               AND nguon.MaHangHoa = ct.maNguyenLieu
               AND nguon.SoLuongYeuCau = ct.soLuong
               AND nguon.soDong = ct.soDong
               AND nguon.thuTu = ct.thuTu

            LEFT JOIN BienTheHangHoa bt
                ON bt.maBienThe = COALESCE(NULLIF(ct.maBienThe, ''), nguon.MaBienThe)

            LEFT JOIN HangHoa hh
                ON hh.MaHang = COALESCE(bt.maHangHoa, NULLIF(ct.maNguyenLieu, ''))

            ORDER BY ct.sttDong ASC
        ";

        $stmt = $this->conn->prepare($sqlChiTiet);

        if (!$stmt) {
            throw new RuntimeException(
                'Không thể lấy chi tiết hàng hóa: ' . $this->conn->error
            );
        }

        $stmt->bind_param('ss', $maLenh, $maPhieuXuatNguyenLieu);
        $stmt->execute();

        $result = $stmt->get_result();

        $chiTiet = [];

        while ($row = $result->fetch_assoc()) {
            $chiTiet[] = $row;
        }

        $stmt->close();
        return $chiTiet;
    }

    // =========================================
    // NHÂN VIÊN TIẾP NHẬN LỆNH ĐIỀU PHỐI
    // =========================================

    public function tiepNhanLenh($maLenh, $maNhanVien)
    {
        try {

            $this->conn->begin_transaction();

            // =========================================
            // 1. LẤY LỆNH
            // =========================================

            $sql = "
                SELECT
                    ld.maLenh,
                    ld.trangThai,
                    ld.maYCXTP,
                    ld.maYCXNL,
                    ld.maYCNhapTP,
                    ld.maDonNCC,
                    ld.maBBHangLoi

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
                    'Không tìm thấy lệnh được phân công cho bạn.'
                );
            }

            if (trim($lenh['trangThai'] ?? '') === 'Đã hủy') {
                throw new RuntimeException(
                    'Lệnh này đã bị hủy, không thể tiếp nhận.'
                );
            }

            if (trim($lenh['trangThai'] ?? '') !== 'Chờ tiếp nhận') {
                throw new RuntimeException(
                    'Lệnh đã được tiếp nhận hoặc không còn hợp lệ.'
                );
            }

            // =========================================
            // 2. XÁC ĐỊNH NGHIỆP VỤ
            // =========================================

            $laXuatThanhPham = !empty($lenh['maYCXTP']);
            $laXuatNguyenLieu = !empty($lenh['maYCXNL']);
            $laNhapKho = !empty($lenh['maYCNhapTP']) || !empty($lenh['maDonNCC']);
            $laXuLyHangLoi = !empty($lenh['maBBHangLoi']);

            if (
                !$laXuatThanhPham &&
                !$laXuatNguyenLieu &&
                !$laNhapKho &&
                !$laXuLyHangLoi
            ) {
                throw new RuntimeException(
                    'Không xác định được loại nghiệp vụ của lệnh.'
                );
            }

            // =========================================
            // 3. LẤY CHI TIẾT LỆNH
            // =========================================

            $sqlChiTiet = "
                SELECT
                    ct.maBienThe,
                    ct.maNguyenLieu,
                    COALESCE(bt.maHangHoa, NULLIF(ct.maNguyenLieu, '')) AS maHang,
                    ct.soLuong

                FROM ChiTietDieuPhoi ct
                LEFT JOIN BienTheHangHoa bt ON bt.maBienThe = ct.maBienThe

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

            // =========================================
            // 4. KIỂM TRA CHI TIẾT HÀNG HÓA
            // =========================================

            foreach ($chiTiet as $dong) {

                $maBienThe = trim($dong['maBienThe'] ?? '');
                $maNguyenLieu = trim($dong['maNguyenLieu'] ?? '');
                $maHang = trim($dong['maHang'] ?? '');

                $soLuong = (float)$dong['soLuong'];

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

                if ($laNhapKho && $maHang === '') {
                    throw new RuntimeException(
                        'Chi tiết nhập kho chưa có mã hàng.'
                    );
                }

                if ($laXuatThanhPham && $maBienThe === '') {
                    throw new RuntimeException(
                        'Chi tiết xuất thành phẩm chưa có mã biến thể.'
                    );
                }

                if ($laXuLyHangLoi && $maBienThe === '') {
                    throw new RuntimeException(
                        'Chi tiết xử lý hàng lỗi chưa có mã biến thể.'
                    );
                }
            }

            // =========================================
            // 5. CẬP NHẬT TRẠNG THÁI LỆNH
            // =========================================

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

            $stmtTrangThai->execute();

            if ($stmtTrangThai->affected_rows !== 1) {
                $stmtTrangThai->close();

                throw new RuntimeException(
                    'Không thể cập nhật trạng thái lệnh.'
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
