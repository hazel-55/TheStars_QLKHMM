<?php

class DieuPhoiKho
{
    private $conn;
    private $maNguoiLap = 'QLK001';

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    /* =========================================
       HÀM HỖ TRỢ
    ========================================= */

    private function layMotDong($sql, $types = '', $params = [])
    {
        $stmt = $this->conn->prepare($sql);

        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();

        return $data;
    }

    private function layNhieuDong($sql, $types = '', $params = [])
    {
        $stmt = $this->conn->prepare($sql);

        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];

        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }

        $stmt->close();

        return $data;
    }

    private function thucThi($sql, $types = '', $params = [])
    {
        $stmt = $this->conn->prepare($sql);

        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        return $affected;
    }

    /* =========================================
       1. LẤY NGƯỜI LẬP
    ========================================= */

    public function layNguoiLap()
    {
        return $this->layMotDong(
            "SELECT MaNguoiDung, HoTen
             FROM NguoiDung
             WHERE MaNguoiDung = ?
               AND VaiTro = 'QUAN_LY_KHO'
               AND HoatDong = 1",
            's',
            [$this->maNguoiLap]
        );
    }

    /* =========================================
       2. LẤY NHÂN VIÊN THEO KHO
    ========================================= */

    public function layNhanVienTheoKho($maKho)
    {
        return $this->layMotDong(
            "SELECT
                k.MaKho,
                k.TenKho,
                k.MaNhanVienKho,
                nd.HoTen AS tenNhanVienKho
             FROM Kho k
             INNER JOIN NguoiDung nd
                ON k.MaNhanVienKho = nd.MaNguoiDung
             WHERE k.MaKho = ?
               AND k.TrangThai = 'Hoạt động'
               AND nd.VaiTro = 'NHAN_VIEN_KHO'
               AND nd.HoatDong = 1",
            's',
            [$maKho]
        );
    }

    /* =========================================
       3. LẤY DANH SÁCH NHÂN VIÊN KHO
       Giữ lại để tương thích code cũ nếu có sử dụng.
    ========================================= */

    public function layDanhSachNhanVienKho()
    {
        return $this->layNhieuDong(
            "SELECT MaNguoiDung, HoTen
             FROM NguoiDung
             WHERE VaiTro = 'NHAN_VIEN_KHO'
               AND HoatDong = 1
             ORDER BY HoTen"
        );
    }

    /* =========================================
       4. LẤY DANH SÁCH KHO
    ========================================= */

    public function layDanhSachKho($loaiNghiepVu)
    {
        if ($loaiNghiepVu === 'Xuất nguyên liệu') {
            $loaiKho = 'Nguyên liệu';
        } else {
            $loaiKho = 'Thành phẩm';
        }

        $sql = "
        SELECT
            k.MaKho,
            k.TenKho,
            k.LoaiKho,
            k.SucChua,
            k.DiaChi
        FROM Kho k
        WHERE k.LoaiKho = ?
        ORDER BY k.MaKho ASC
    ";

        return $this->layNhieuDong(
            $sql,
            's',
            [$loaiKho]
        );
    }
    /* =========================================
       5. DANH SÁCH YÊU CẦU CHỜ XỬ LÝ
    ========================================= */

    public function layDanhSachYeuCauChoXuLy()
    {
        $danhSach = [];

        // XUẤT THÀNH PHẨM
        $sqlThanhPham = "
            SELECT
                p.maPhieu AS maYeuCau,
                'Xuất thành phẩm' AS loaiNghiepVu,
                p.ngayLap,
                p.trangThai,
                p.ghiChu,
                COUNT(ct.maBienThe) AS soMatHang,
                SUM(ct.soLuongYeuCau) AS tongSoLuong
            FROM PhieuYeuCauXuatThanhPham p
            INNER JOIN ChiTietYeuCauXuatThanhPham ct
                ON p.maPhieu = ct.maPhieu
            WHERE p.trangThai = 'Chờ xử lý'
            GROUP BY
                p.maPhieu,
                p.ngayLap,
                p.trangThai,
                p.ghiChu
        ";

        $thanhPham = $this->layNhieuDong($sqlThanhPham);

        foreach ($thanhPham as $dong) {
            $danhSach[] = $dong;
        }

        // XUẤT NGUYÊN LIỆU
        $sqlNguyenLieu = "
            SELECT
                p.MaYeuCau AS maYeuCau,
                'Xuất nguyên liệu' AS loaiNghiepVu,
                p.NgayLap AS ngayLap,
                p.TrangThai AS trangThai,
                p.GhiChu AS ghiChu,
                COUNT(ct.MaChiTietYeuCau) AS soMatHang,
                SUM(ct.SoLuongYeuCau) AS tongSoLuong
            FROM PhieuYeuCauXuatNguyenLieu p
            INNER JOIN ChiTietYeuCauXuatNguyenLieu ct
                ON p.MaYeuCau = ct.MaYeuCau
            WHERE p.TrangThai = 'Chờ xử lý'
            GROUP BY
                p.MaYeuCau,
                p.NgayLap,
                p.TrangThai,
                p.GhiChu
        ";

        $nguyenLieu = $this->layNhieuDong($sqlNguyenLieu);

        foreach ($nguyenLieu as $dong) {
            $danhSach[] = $dong;
        }

        // NHẬP THÀNH PHẨM
        $sqlNhapThanhPham = "
            SELECT
                p.MaPhieu AS maYeuCau,
                'Nhập thành phẩm' AS loaiNghiepVu,
                p.NgayLap AS ngayLap,
                p.TrangThai AS trangThai,
                p.GhiChu AS ghiChu,
                COUNT(ct.MaCTYCNhapTP) AS soMatHang,
                SUM(ct.SoLuong) AS tongSoLuong
            FROM phieuyeucaunhapthanhpham p
            INNER JOIN chitietyeucaunhapthanhpham ct
                ON p.MaPhieu = ct.MaPhieu
            WHERE p.TrangThai = 'Chờ xử lý'
            GROUP BY
                p.MaPhieu,
                p.NgayLap,
                p.TrangThai,
                p.GhiChu
        ";

        $nhapThanhPham = $this->layNhieuDong($sqlNhapThanhPham);

        foreach ($nhapThanhPham as $dong) {
            $danhSach[] = $dong;
        }

        usort($danhSach, function ($a, $b) {
            return strtotime($b['ngayLap']) - strtotime($a['ngayLap']);
        });

        return $danhSach;
    }

    /* =========================================
       6. LẤY CHI TIẾT YÊU CẦU
    ========================================= */

    public function layChiTietYeuCau($maYeuCau, $loaiNghiepVu)
    {
        if ($loaiNghiepVu === 'Xuất thành phẩm') {

            $thongTin = $this->layMotDong(
                "SELECT
                    maPhieu AS maYeuCau,
                    ngayLap,
                    ngayGiaoDuKien,
                    thongTinGiaoNhan,
                    trangThai,
                    ghiChu
                 FROM PhieuYeuCauXuatThanhPham
                 WHERE maPhieu = ?",
                's',
                [$maYeuCau]
            );

            if (!$thongTin) {
                return null;
            }

            $chiTiet = $this->layNhieuDong(
                "SELECT
                    ct.maBienThe,
                    ct.maBienThe AS maHang,
                    ct.soLuongYeuCau,
                    ct.ghiChu,
                    bt.mauSac,
                    bt.kichThuoc,
                    hh.MaHang,
                    hh.TenHang,
                    hh.DanhMuc,
                    hh.DonViTinh AS donVi,
                    hh.TenHang AS tenHang
                 FROM ChiTietYeuCauXuatThanhPham ct
                 INNER JOIN BienTheHangHoa bt
                    ON ct.maBienThe = bt.maBienThe
                 INNER JOIN HangHoa hh
                    ON bt.maHangHoa = hh.MaHang
                 WHERE ct.maPhieu = ?",
                's',
                [$maYeuCau]
            );
        } elseif ($loaiNghiepVu === 'Xuất nguyên liệu') {

            $thongTin = $this->layMotDong(
                "SELECT
                    MaYeuCau AS maYeuCau,
                    NgayLap AS ngayLap,
                    TrangThai AS trangThai,
                    GhiChu AS ghiChu
                 FROM PhieuYeuCauXuatNguyenLieu
                 WHERE MaYeuCau = ?",
                's',
                [$maYeuCau]
            );

            if (!$thongTin) {
                return null;
            }

            $chiTiet = $this->layNhieuDong(
                "SELECT
                    ct.MaChiTietYeuCau,
                    ct.MaChiTietKeHoach,
                    ct.SoLuongYeuCau AS soLuongYeuCau,
                    ck.MaNguyenLieu AS maNguyenLieu,
                    ck.MaNguyenLieu AS maHang,
                    nl.TenNguyenLieu AS tenNguyenLieu,
                    nl.TenNguyenLieu AS tenHang,
                    nl.DonViTinh AS donViTinh,
                    nl.DonViTinh AS donVi
                 FROM ChiTietYeuCauXuatNguyenLieu ct
                 INNER JOIN ChiTietKeHoachSanXuat ck
                    ON ct.MaChiTietKeHoach = ck.MaChiTietKeHoach
                 INNER JOIN NguyenLieu nl
                    ON ck.MaNguyenLieu = nl.MaNguyenLieu
                 WHERE ct.MaYeuCau = ?",
                's',
                [$maYeuCau]
            );
        } elseif ($loaiNghiepVu === 'Nhập thành phẩm') {

            $thongTin = $this->layMotDong(
                "SELECT
                    MaPhieu AS maYeuCau,
                    NgayLap AS ngayLap,
                    NgayHoanThanhSanXuat AS ngayHoanThanhSanXuat,
                    TrangThai AS trangThai,
                    GhiChu AS ghiChu,
                    MoTa AS moTa
                 FROM phieuyeucaunhapthanhpham
                 WHERE MaPhieu = ?",
                's',
                [$maYeuCau]
            );

            if (!$thongTin) {
                return null;
            }

            $chiTiet = $this->layNhieuDong(
                "SELECT
                    ct.MaCTYCNhapTP,
                    ct.MaHang AS maHang,
                    ct.SoLuong AS soLuong,
                    ct.SoLuong AS soLuongYeuCau,
                    hh.TenHang AS tenHang,
                    hh.DanhMuc,
                    hh.DonViTinh AS donVi,
                    hh.MaHang
                 FROM chitietyeucaunhapthanhpham ct
                 LEFT JOIN HangHoa hh
                    ON ct.MaHang = hh.MaHang
                 WHERE ct.MaPhieu = ?
                 ORDER BY ct.MaCTYCNhapTP",
                's',
                [$maYeuCau]
            );
        } else {
            return null;
        }

        return [
            'thongTin' => $thongTin,
            'chiTiet' => $chiTiet,
            'loaiNghiepVu' => $loaiNghiepVu
        ];
    }

    /* =========================================
       7. KIỂM TRA NHÂN VIÊN KHO
    ========================================= */

    private function kiemTraNhanVienKho($maNhanVienKho)
    {
        return $this->layMotDong(
            "SELECT MaNguoiDung
             FROM NguoiDung
             WHERE MaNguoiDung = ?
               AND VaiTro = 'NHAN_VIEN_KHO'
               AND HoatDong = 1",
            's',
            [$maNhanVienKho]
        );
    }

    /* =========================================
       8. TẠO MÃ LỆNH
    ========================================= */

    private function taoMaLenh()
    {
        return 'LDP' . date('ymdHis') . random_int(100, 999);
    }

    /* =========================================
       9. LẬP LỆNH ĐIỀU PHỐI
       Không nhận mã nhân viên từ form.
       Tự lấy nhân viên theo kho.
    ========================================= */

    private function layMaBienTheNhapThanhPham($maHang)
    {
        $danhSach = $this->layNhieuDong(
            "SELECT maBienThe
         FROM BienTheHangHoa
         WHERE maHangHoa = ?
         ORDER BY maBienThe",
            's',
            [$maHang]
        );

        if (count($danhSach) === 0) {
            throw new RuntimeException(
                'Không tìm thấy biến thể cho mã hàng: ' . $maHang
            );
        }

        if (count($danhSach) > 1) {
            throw new RuntimeException(
                'Mã hàng ' . $maHang .
                    ' có nhiều biến thể. Không thể tự xác định biến thể nhập kho.'
            );
        }

        return $danhSach[0]['maBienThe'];
    }

    public function lapLenhDieuPhoi($duLieu)
    {
        try {
            $maYeuCau = trim($duLieu['maYeuCau'] ?? '');
            $loaiNghiepVu = trim($duLieu['loaiNghiepVu'] ?? '');
            $maKhoChon = trim($duLieu['maKho'] ?? '');
            $ghiChu = trim($duLieu['ghiChu'] ?? '');

            if ($maYeuCau === '') {
                throw new RuntimeException('Không tìm thấy mã yêu cầu.');
            }

            $loaiHopLe = [
                'Xuất thành phẩm',
                'Xuất nguyên liệu',
                'Nhập thành phẩm'
            ];

            if (!in_array($loaiNghiepVu, $loaiHopLe, true)) {
                throw new RuntimeException('Loại nghiệp vụ không hợp lệ.');
            }

            // Cả 3 nghiệp vụ đều phải chọn kho.
            if ($maKhoChon === '') {
                throw new RuntimeException('Vui lòng chọn kho.');
            }

            // Lấy thông tin kho được chọn từ database.
            $khoDuocChon = $this->layMotDong(
                "SELECT MaKho, TenKho, LoaiKho
             FROM Kho
             WHERE MaKho = ?
             LIMIT 1",
                's',
                [$maKhoChon]
            );

            if (!$khoDuocChon) {
                throw new RuntimeException('Kho được chọn không tồn tại.');
            }

            // Kiểm tra loại kho.
            if (
                ($loaiNghiepVu === 'Xuất thành phẩm'
                    || $loaiNghiepVu === 'Nhập thành phẩm')
                && $khoDuocChon['LoaiKho'] !== 'Thành phẩm'
            ) {
                throw new RuntimeException('Vui lòng chọn kho thành phẩm.');
            }

            if (
                $loaiNghiepVu === 'Xuất nguyên liệu'
                && $khoDuocChon['LoaiKho'] !== 'Nguyên liệu'
            ) {
                throw new RuntimeException('Vui lòng chọn kho nguyên liệu.');
            }

            // Lấy nhân viên được phân công tại kho.
            $kho = $this->layNhanVienTheoKho($maKhoChon);

            if (!$kho) {
                throw new RuntimeException(
                    'Kho chưa được phân công nhân viên kho đang hoạt động.'
                );
            }

            // Lấy thông tin yêu cầu.
            $yeuCau = $this->layChiTietYeuCau(
                $maYeuCau,
                $loaiNghiepVu
            );

            if (!$yeuCau || empty($yeuCau['thongTin'])) {
                throw new RuntimeException('Không tìm thấy yêu cầu.');
            }

            if (
                ($yeuCau['thongTin']['trangThai'] ?? '')
                !== 'Chờ xử lý'
            ) {
                throw new RuntimeException(
                    'Yêu cầu không còn ở trạng thái Chờ xử lý.'
                );
            }

            $chiTietNguon = $yeuCau['chiTiet'];

            if (empty($chiTietNguon)) {
                throw new RuntimeException('Yêu cầu không có hàng hóa.');
            }

            if (!$this->layNguoiLap()) {
                throw new RuntimeException('Không xác định được người lập lệnh.');
            }

            $maNguoiLap = $this->maNguoiLap;
            $maNhanVienKho = $kho['MaNhanVienKho'];

            $maYCXTP = null;
            $maYCXNL = null;
            $maYCNhapTP = null;

            if ($loaiNghiepVu === 'Xuất thành phẩm') {
                $loaiNghiepVuDB = 'XUAT';
                $maYCXTP = $maYeuCau;
            } elseif ($loaiNghiepVu === 'Xuất nguyên liệu') {
                $loaiNghiepVuDB = 'XUAT';
                $maYCXNL = $maYeuCau;
            } else {
                $loaiNghiepVuDB = 'NHAP';
                $maYCNhapTP = $maYeuCau;
            }

            $this->conn->begin_transaction();

            // Tạo lệnh điều phối.
            $maLenh = $this->taoMaLenh();

            $sqlLenh = "
    INSERT INTO LenhDieuPhoi (
        maLenh,
        ngayLap,
        loaiNghiepVu,
        maNguoiLap,
        maNhanVienKho,
        maYCXTP,
        maYCXNL,
        maYCNhapTP,
        trangThai,
        ghiChu
    )
    VALUES (
        ?, NOW(), ?, ?, ?, ?, ?, ?,
        'Chờ tiếp nhận', ?
    )
";

            $stmtLenh = $this->conn->prepare($sqlLenh);

            if (!$stmtLenh) {
                throw new RuntimeException(
                    'Không thể tạo lệnh: ' . $this->conn->error
                );
            }

            $stmtLenh->bind_param(
                'ssssssss',
                $maLenh,
                $loaiNghiepVuDB,
                $maNguoiLap,
                $maNhanVienKho,
                $maYCXTP,
                $maYCXNL,
                $maYCNhapTP,
                $ghiChu
            );

            $stmtLenh->execute();
            $stmtLenh->close();
            // Lưu chi tiết lệnh.
            $sqlChiTiet = "
    INSERT INTO ChiTietDieuPhoi (
        maLenh,
        sttDong,
        maBienThe,
        soLuong,
        maViTriXuat,
        maViTriNhap,
        ghiChu,
        maNguyenLieu
    )
    VALUES (?, ?, ?, ?, NULL, NULL, ?, ?)
";

            $stmtChiTiet = $this->conn->prepare($sqlChiTiet);

            if (!$stmtChiTiet) {
                throw new RuntimeException(
                    'Không thể chuẩn bị chi tiết lệnh: ' . $this->conn->error
                );
            }

            $stt = 0;

            foreach ($chiTietNguon as $dong) {
                $stt++;

                $maBienThe = null;
                $maNguyenLieu = null;
                $ghiChuDong = '';

                if ($loaiNghiepVu === 'Xuất thành phẩm') {

                    // Xuất thành phẩm: lấy mã biến thể từ phiếu yêu cầu.
                    $maBienThe = trim($dong['maBienThe'] ?? '');

                    $soLuong = (float)($dong['soLuongYeuCau'] ?? 0);

                    if ($maBienThe === '') {
                        throw new RuntimeException(
                            'Không xác định được mã biến thể thành phẩm.'
                        );
                    }
                } elseif ($loaiNghiepVu === 'Xuất nguyên liệu') {

                    // Xuất nguyên liệu: lưu mã nguyên liệu.
                    $maNguyenLieu = trim($dong['maNguyenLieu'] ?? '');

                    $soLuong = (float)($dong['soLuongYeuCau'] ?? 0);

                    if ($maNguyenLieu === '') {
                        throw new RuntimeException(
                            'Không xác định được mã nguyên liệu.'
                        );
                    }
                } else {

                    // Nhập thành phẩm: đổi mã hàng sang mã biến thể.
                    $maHang = trim($dong['maHang'] ?? '');

                    if ($maHang === '') {
                        throw new RuntimeException(
                            'Không xác định được mã hàng thành phẩm.'
                        );
                    }

                    $maBienThe = $this->layMaBienTheNhapThanhPham($maHang);

                    $soLuong = (float)(
                        $dong['soLuong'] ?? $dong['soLuongYeuCau'] ?? 0
                    );
                }

                if ($soLuong <= 0) {
                    throw new RuntimeException(
                        'Số lượng hàng hóa không hợp lệ.'
                    );
                }

                $stmtChiTiet->bind_param(
                    'sisdss',
                    $maLenh,
                    $stt,
                    $maBienThe,
                    $soLuong,
                    $ghiChuDong,
                    $maNguyenLieu
                );

                if (!$stmtChiTiet->execute()) {
                    throw new RuntimeException(
                        'Không thể lưu chi tiết lệnh: ' . $stmtChiTiet->error
                    );
                }
            }

            $stmtChiTiet->close();

            // Cập nhật trạng thái phiếu yêu cầu.
            if ($loaiNghiepVu === 'Xuất thành phẩm') {
                $sqlCapNhat = "
                UPDATE PhieuYeuCauXuatThanhPham
                SET trangThai = 'Đã xử lý'
                WHERE maPhieu = ?
                  AND trangThai = 'Chờ xử lý'
            ";
            } elseif ($loaiNghiepVu === 'Xuất nguyên liệu') {
                $sqlCapNhat = "
                UPDATE PhieuYeuCauXuatNguyenLieu
                SET TrangThai = 'Đã xử lý'
                WHERE MaYeuCau = ?
                  AND TrangThai = 'Chờ xử lý'
            ";
            } else {
                $sqlCapNhat = "
                UPDATE phieuyeucaunhapthanhpham
                SET TrangThai = 'Đã xử lý'
                WHERE MaPhieu = ?
                  AND TrangThai = 'Chờ xử lý'
            ";
            }

            $stmtCapNhat = $this->conn->prepare($sqlCapNhat);
            $stmtCapNhat->bind_param('s', $maYeuCau);
            $stmtCapNhat->execute();

            if ($stmtCapNhat->affected_rows !== 1) {
                $stmtCapNhat->close();

                throw new RuntimeException(
                    'Không thể cập nhật trạng thái yêu cầu.'
                );
            }

            $stmtCapNhat->close();

            $this->conn->commit();

            return [
                'thanhCong' => true,
                'maLenh' => $maLenh,
                'danhSachMaLenh' => [$maLenh],
                'soLenh' => 1,
                'thongBao' => 'Đã tạo thành công lệnh điều phối cho kho ' .
                    $kho['TenKho'] . '.'
            ];
        } catch (Throwable $e) {

            try {
                $this->conn->rollback();
            } catch (Throwable $rollbackError) {
            }

            return [
                'thanhCong' => false,
                'maLenh' => '',
                'danhSachMaLenh' => [],
                'soLenh' => 0,
                'thongBao' => 'Không thể lập lệnh điều phối: ' .
                    $e->getMessage()
            ];
        }
    }
    /* =========================================
       11. CHI TIẾT LỆNH ĐIỀU PHỐI
       Truy ngược kho qua nhân viên.
    ========================================= */



    public function layChiTietLenhDieuPhoi($maLenh)
    {
        $thongTin = $this->layMotDong(
            "SELECT
            ld.*,
            nd.HoTen AS tenNguoiLap,
            nv.HoTen AS tenNhanVienKho,

            (
                SELECT k.MaKho
                FROM Kho k
                WHERE k.MaNhanVienKho = ld.maNhanVienKho
                ORDER BY k.MaKho ASC
                LIMIT 1
            ) AS maKho,

            (
                SELECT k.TenKho
                FROM Kho k
                WHERE k.MaNhanVienKho = ld.maNhanVienKho
                ORDER BY k.MaKho ASC
                LIMIT 1
            ) AS tenKho,

            (
                SELECT k.LoaiKho
                FROM Kho k
                WHERE k.MaNhanVienKho = ld.maNhanVienKho
                ORDER BY k.MaKho ASC
                LIMIT 1
            ) AS loaiKho,

            (
                SELECT k.SucChua
                FROM Kho k
                WHERE k.MaNhanVienKho = ld.maNhanVienKho
                ORDER BY k.MaKho ASC
                LIMIT 1
            ) AS sucChua,

            (
                SELECT k.DiaChi
                FROM Kho k
                WHERE k.MaNhanVienKho = ld.maNhanVienKho
                ORDER BY k.MaKho ASC
                LIMIT 1
            ) AS diaChi

        FROM LenhDieuPhoi ld

        LEFT JOIN NguoiDung nd
            ON ld.maNguoiLap = nd.MaNguoiDung

        LEFT JOIN NguoiDung nv
            ON ld.maNhanVienKho = nv.MaNguoiDung

        WHERE ld.maLenh = ?
        LIMIT 1",
            's',
            [$maLenh]
        );

        if (!$thongTin) {
            return null;
        }

        $chiTiet = $this->layNhieuDong(
            "SELECT
        ct.maLenh,
        ct.sttDong,
        ct.maBienThe,
        ct.maNguyenLieu,

        CASE
            WHEN ct.maNguyenLieu IS NOT NULL
                 AND ct.maNguyenLieu <> ''
                THEN ct.maNguyenLieu
            ELSE ct.maBienThe
        END AS maHangHienThi,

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

        nl.TenNguyenLieu AS tenNguyenLieu

    FROM ChiTietDieuPhoi ct

    LEFT JOIN BienTheHangHoa bt
        ON ct.maBienThe = bt.maBienThe

    LEFT JOIN HangHoa hh
        ON bt.maHangHoa = hh.MaHang

    LEFT JOIN NguyenLieu nl
        ON ct.maNguyenLieu = nl.MaNguyenLieu

    WHERE ct.maLenh = ?

    ORDER BY ct.sttDong",
            's',
            [$maLenh]
        );

        return [
            'thongTin' => $thongTin,
            'chiTiet' => $chiTiet
        ];
    }

    /* =========================================
       12. SỬA LỆNH ĐIỀU PHỐI
       Chỉ sửa kho và ghi chú.
       Nhân viên tự lấy từ kho.
    ========================================= */

    public function suaLenhDieuPhoi($duLieu)
    {
        $maLenh = trim($duLieu['maLenh'] ?? '');
        $maKho = trim($duLieu['maKho'] ?? '');
        $ghiChu = trim($duLieu['ghiChu'] ?? '');

        if ($maLenh === '' || $maKho === '') {
            return [
                'thanhCong' => false,
                'thongBao' => 'Vui lòng chọn kho.'
            ];
        }

        $lenh = $this->layMotDong(
            "SELECT
            maLenh,
            maYCXTP,
            maYCXNL,
            maYCNhapTP,
            trangThai
         FROM LenhDieuPhoi
         WHERE maLenh = ?",
            's',
            [$maLenh]
        );

        if (!$lenh) {
            return [
                'thanhCong' => false,
                'thongBao' => 'Lệnh điều phối không tồn tại.'
            ];
        }

        if ($lenh['trangThai'] !== 'Chờ tiếp nhận') {
            return [
                'thanhCong' => false,
                'thongBao' => 'Lệnh đã được tiếp nhận, không thể chỉnh sửa.'
            ];
        }

        if (!empty($lenh['maYCXTP'])) {
            $loaiYeuCau = 'Xuất thành phẩm';
        } elseif (!empty($lenh['maYCXNL'])) {
            $loaiYeuCau = 'Xuất nguyên liệu';
        } elseif (!empty($lenh['maYCNhapTP'])) {
            $loaiYeuCau = 'Nhập thành phẩm';
        } else {
            return [
                'thanhCong' => false,
                'thongBao' => 'Không xác định được loại yêu cầu của lệnh.'
            ];
        }

        $khoDuocChon = $this->layMotDong(
            "SELECT MaKho, TenKho, LoaiKho
         FROM Kho
         WHERE MaKho = ?
         LIMIT 1",
            's',
            [$maKho]
        );

        if (!$khoDuocChon) {
            return [
                'thanhCong' => false,
                'thongBao' => 'Kho được chọn không tồn tại.'
            ];
        }

        if (
            ($loaiYeuCau === 'Xuất thành phẩm'
                || $loaiYeuCau === 'Nhập thành phẩm')
            && $khoDuocChon['LoaiKho'] !== 'Thành phẩm'
        ) {
            return [
                'thanhCong' => false,
                'thongBao' => 'Vui lòng chọn kho thành phẩm.'
            ];
        }

        if (
            $loaiYeuCau === 'Xuất nguyên liệu'
            && $khoDuocChon['LoaiKho'] !== 'Nguyên liệu'
        ) {
            return [
                'thanhCong' => false,
                'thongBao' => 'Vui lòng chọn kho nguyên liệu.'
            ];
        }

        $kho = $this->layNhanVienTheoKho($maKho);

        if (!$kho) {
            return [
                'thanhCong' => false,
                'thongBao' => 'Kho chưa có nhân viên phụ trách hoạt động.'
            ];
        }

        $maNhanVienKho = $kho['MaNhanVienKho'];

        try {
            $this->conn->begin_transaction();

            $this->thucThi(
                "UPDATE LenhDieuPhoi
             SET maNhanVienKho = ?,
                 ghiChu = ?
             WHERE maLenh = ?
               AND trangThai = 'Chờ tiếp nhận'",
                'sss',
                [$maNhanVienKho, $ghiChu, $maLenh]
            );

            $this->conn->commit();

            return [
                'thanhCong' => true,
                'thongBao' => 'Cập nhật lệnh điều phối thành công.'
            ];
        } catch (Throwable $e) {
            $this->conn->rollback();

            return [
                'thanhCong' => false,
                'thongBao' => 'Không thể sửa lệnh: ' . $e->getMessage()
            ];
        }
    }
    /* =========================================
       13. HỦY LỆNH ĐIỀU PHỐI
    ========================================= */

    public function huyLenhDieuPhoi($maLenh)
    {
        $lenh = $this->layMotDong(
            "SELECT maLenh, trangThai
             FROM LenhDieuPhoi
             WHERE maLenh = ?",
            's',
            [$maLenh]
        );

        if (!$lenh) {
            return [
                'thanhCong' => false,
                'thongBao' => 'Lệnh điều phối không tồn tại.'
            ];
        }

        if ($lenh['trangThai'] !== 'Chờ tiếp nhận') {
            return [
                'thanhCong' => false,
                'thongBao' => 'Lệnh đã được tiếp nhận, không thể hủy.'
            ];
        }

        try {
            $this->thucThi(
                "UPDATE LenhDieuPhoi
                 SET trangThai = 'Đã hủy'
                 WHERE maLenh = ?
                   AND trangThai = 'Chờ tiếp nhận'",
                's',
                [$maLenh]
            );

            return [
                'thanhCong' => true,
                'thongBao' => 'Hủy lệnh điều phối thành công.'
            ];
        } catch (Throwable $e) {
            return [
                'thanhCong' => false,
                'thongBao' => 'Không thể hủy lệnh: ' . $e->getMessage()
            ];
        }
    }
}
