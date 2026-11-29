
<?php

class TiepNhanLenhDP
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // Lấy danh sách lệnh được phân công cho nhân viên kho
    public function layDanhSachLenhTheoNhanVien($maNhanVien)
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
                    SELECT k.TenKho
                    FROM ChiTietDieuPhoi ct
                    LEFT JOIN ViTriKho vt
                        ON vt.maViTri = COALESCE(
                            ct.maViTriXuat,
                            ct.maViTriNhap
                        )
                    LEFT JOIN Kho k
                        ON k.MaKho = vt.maKho
                    WHERE ct.maLenh = ld.maLenh
                    ORDER BY ct.sttDong ASC
                    LIMIT 1
                ) AS tenKho,

                (
                    SELECT COUNT(*)
                    FROM ChiTietDieuPhoi ct
                    WHERE ct.maLenh = ld.maLenh
                ) AS soDongChiTiet

            FROM LenhDieuPhoi ld

            LEFT JOIN NguoiDung nd
                ON ld.maNguoiLap = nd.MaNguoiDung

            WHERE ld.maNhanVienKho = ?
  AND ld.trangThai <> 'Đã hủy'

            ORDER BY ld.ngayLap DESC, ld.maLenh DESC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('s', $maNhanVien);
        $stmt->execute();

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $ketQua[] = $row;
        }

        $stmt->close();

        return $ketQua;
    }

    // Lấy thông tin chi tiết một lệnh theo mã lệnh và nhân viên được phân công
    public function layChiTietLenh($maLenh, $maNhanVien)
    {
        $sql = "
            SELECT
                ld.*,

                nd.HoTen AS tenNguoiLap,
                nv.HoTen AS tenNhanVienKho,

                k.MaKho AS maKho,
                k.TenKho AS tenKho,
                k.LoaiKho AS loaiKho,
                k.SucChua AS sucChua,
                k.DiaChi AS diaChi,

                vt.maViTri,
                vt.day,
                vt.ke,
                vt.tang,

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

            LEFT JOIN ChiTietDieuPhoi ct
                ON ld.maLenh = ct.maLenh

            LEFT JOIN ViTriKho vt
                ON vt.maViTri = COALESCE(
                    ct.maViTriXuat,
                    ct.maViTriNhap
                )

            LEFT JOIN Kho k
                ON vt.maKho = k.MaKho

            WHERE ld.maLenh = ?
              AND ld.maNhanVienKho = ?

            ORDER BY ct.sttDong ASC
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ss', $maLenh, $maNhanVien);
        $stmt->execute();

        $result = $stmt->get_result();
        $lenh = $result->fetch_assoc();

        $stmt->close();

        if (!$lenh) {
            return null;
        }

        // Khởi tạo thông tin phiếu yêu cầu gốc
        $lenh['nguoiLapPhieu'] = '';
        $lenh['ngayLapPhieu'] = '';
        $lenh['ghiChuPhieu'] = '';

        $maPhieu = '';

        // Trường hợp yêu cầu xuất thành phẩm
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

            $stmt = $this->conn->prepare($sqlPhieu);
            $stmt->bind_param('s', $maPhieu);
            $stmt->execute();

            $result = $stmt->get_result();
            $phieu = $result->fetch_assoc();

            $stmt->close();

            if ($phieu) {
                $lenh['nguoiLapPhieu'] = $phieu['nguoiLapPhieu'] ?? '';
                $lenh['ngayLapPhieu'] = $phieu['ngayLap'] ?? '';
                $lenh['ghiChuPhieu'] = $phieu['ghiChu'] ?? '';
            }
        }

        // Trường hợp yêu cầu xuất nguyên liệu
        elseif (!empty($lenh['maYCXNL'])) {

            $maPhieu = $lenh['maYCXNL'];

            $sqlPhieu = "
                SELECT
                    p.MaYeuCau AS maPhieu,
                    p.NgayLap AS ngayLap,
                    p.GhiChu AS ghiChu

                FROM PhieuYeuCauXuatNguyenLieu p

                WHERE p.MaYeuCau = ?

                LIMIT 1
            ";

            $stmt = $this->conn->prepare($sqlPhieu);
            $stmt->bind_param('s', $maPhieu);
            $stmt->execute();

            $result = $stmt->get_result();
            $phieu = $result->fetch_assoc();

            $stmt->close();

            if ($phieu) {
                $lenh['ngayLapPhieu'] = $phieu['ngayLap'] ?? '';
                $lenh['ghiChuPhieu'] = $phieu['ghiChu'] ?? '';
            }
        }

        // Khởi tạo danh mục hàng
        $lenh['danhMucHang'] = '';

        // Lấy danh mục của thành phẩm nếu là lệnh xuất thành phẩm
        if (!empty($lenh['maYCXTP'])) {

            $sqlDanhMuc = "
                SELECT hh.DanhMuc
                FROM ChiTietDieuPhoi ct

                LEFT JOIN BienTheHangHoa bt
                    ON ct.maBienThe = bt.maBienThe

                LEFT JOIN HangHoa hh
                    ON bt.maHangHoa = hh.MaHang

                WHERE ct.maLenh = ?

                ORDER BY ct.sttDong ASC
                LIMIT 1
            ";

            $stmt = $this->conn->prepare($sqlDanhMuc);
            $stmt->bind_param('s', $maLenh);
            $stmt->execute();

            $result = $stmt->get_result();
            $dongDanhMuc = $result->fetch_assoc();

            $stmt->close();

            if ($dongDanhMuc) {
                $lenh['danhMucHang'] = $dongDanhMuc['DanhMuc'] ?? '';
            }
        }

        // Lấy danh sách chi tiết hàng hóa hoặc nguyên liệu
        $chiTiet = [];

        if (!empty($lenh['maYCXTP'])) {

            // Chi tiết thành phẩm
            $sqlChiTiet = "
                SELECT
                    ct.maBienThe AS maHang,
                    hh.TenHang AS tenHang,
                    bt.mauSac,
                    bt.kichThuoc,
                    ct.soLuong,
                    hh.DonViTinh AS donVi,

                    COALESCE(
                        ct.maViTriXuat,
                        ct.maViTriNhap
                    ) AS maViTri

                FROM ChiTietDieuPhoi ct

                LEFT JOIN BienTheHangHoa bt
                    ON ct.maBienThe = bt.maBienThe

                LEFT JOIN HangHoa hh
                    ON bt.maHangHoa = hh.MaHang

                WHERE ct.maLenh = ?

                ORDER BY ct.sttDong ASC
            ";
        } else {

            // Chi tiết nguyên liệu
            $sqlChiTiet = "
                SELECT
                    ct.maNguyenLieu AS maHang,
                    nl.TenNguyenLieu AS tenHang,
                    NULL AS mauSac,
                    NULL AS kichThuoc,
                    ct.soLuong,
                    nl.DonViTinh AS donVi,

                    COALESCE(
                        ct.maViTriXuat,
                        ct.maViTriNhap
                    ) AS maViTri

                FROM ChiTietDieuPhoi ct

                LEFT JOIN NguyenLieu nl
                    ON ct.maNguyenLieu = nl.MaNguyenLieu

                WHERE ct.maLenh = ?

                ORDER BY ct.sttDong ASC
            ";
        }

        $stmt = $this->conn->prepare($sqlChiTiet);
        $stmt->bind_param('s', $maLenh);
        $stmt->execute();

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $chiTiet[] = $row;
        }

        $stmt->close();

        $lenh['chiTiet'] = $chiTiet;

        return $lenh;
    }

    // Nhân viên tiếp nhận lệnh điều phối
    public function tiepNhanLenh($maLenh, $maNhanVien)
    {
        $sql = "
            UPDATE LenhDieuPhoi
            SET
                trangThai = 'Đã tiếp nhận',
                thoiGianTiepNhan = CURRENT_TIMESTAMP

            WHERE maLenh = ?
              AND maNhanVienKho = ?
              AND trangThai = 'Chờ tiếp nhận'
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ss', $maLenh, $maNhanVien);
        $stmt->execute();

        $soDongCapNhat = $stmt->affected_rows;

        $stmt->close();

        if ($soDongCapNhat > 0) {
            return [
                'thanhCong' => true,
                'thongBao' => 'Tiếp nhận lệnh điều phối thành công.'
            ];
        }

        // Kiểm tra lý do không cập nhật được
        $sqlKiemTra = "
            SELECT
                maNhanVienKho,
                trangThai
            FROM LenhDieuPhoi
            WHERE maLenh = ?
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sqlKiemTra);
        $stmt->bind_param('s', $maLenh);
        $stmt->execute();

        $result = $stmt->get_result();
        $dong = $result->fetch_assoc();

        $stmt->close();

        if (!$dong) {
            return [
                'thanhCong' => false,
                'thongBao' => 'Không tìm thấy lệnh điều phối.'
            ];
        }

        if ($dong['maNhanVienKho'] !== $maNhanVien) {
            return [
                'thanhCong' => false,
                'thongBao' => 'Bạn không được phân công tiếp nhận lệnh này.'
            ];
        }

        if ($dong['trangThai'] === 'Đã hủy') {
            return [
                'thanhCong' => false,
                'thongBao' => 'Lệnh đã bị hủy, không thể tiếp nhận.'
            ];
        }

        if ($dong['trangThai'] === 'Đã tiếp nhận') {
            return [
                'thanhCong' => false,
                'thongBao' => 'Lệnh này đã được tiếp nhận trước đó.'
            ];
        }

        return [
            'thanhCong' => false,
            'thongBao' => 'Không thể tiếp nhận lệnh. Vui lòng kiểm tra lại trạng thái.'
        ];
    }
}
