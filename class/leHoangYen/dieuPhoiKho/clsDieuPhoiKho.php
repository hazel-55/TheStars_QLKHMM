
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

    public function layDanhSachKho($loaiNghiepVu = '')
    {
        $sql = "
            SELECT
                k.MaKho,
                k.TenKho,
                k.LoaiKho,
                k.SucChua,
                k.TrangThai,
                k.DiaChi,
                k.MaNhanVienKho,
                nd.HoTen AS tenNhanVienKho
            FROM Kho k
            LEFT JOIN NguoiDung nd
                ON k.MaNhanVienKho = nd.MaNguoiDung
            WHERE k.TrangThai = 'Hoạt động'
        ";

        if (
            $loaiNghiepVu === 'Xuất thành phẩm'
            || $loaiNghiepVu === 'Nhập thành phẩm'
        ) {
            $sql .= "
                AND k.MaKho IN (
                    'K006', 'K007', 'K008', 'K009', 'K010'
                )
            ";
        } elseif (
            $loaiNghiepVu === 'Xuất nguyên liệu'
            || $loaiNghiepVu === 'Nhập nguyên liệu'
        ) {
            $sql .= "
                AND k.MaKho IN (
                    'K001', 'K002', 'K003', 'K004', 'K005'
                )
            ";
        }

        $sql .= " ORDER BY k.MaKho";

        return $this->layNhieuDong($sql);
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

            if (
                $loaiNghiepVu !== 'Xuất thành phẩm'
                && $maKhoChon === ''
            ) {
                throw new RuntimeException('Vui lòng chọn kho.');
            }

            $yeuCau = $this->layChiTietYeuCau(
                $maYeuCau,
                $loaiNghiepVu
            );

            if (!$yeuCau || empty($yeuCau['thongTin'])) {
                throw new RuntimeException('Không tìm thấy yêu cầu.');
            }

            if (($yeuCau['thongTin']['trangThai'] ?? '') !== 'Chờ xử lý') {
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

            /*
         * BƯỚC 1: CHIA CHI TIẾT THEO KHO
         */

            $nhomTheoKho = [];

            if ($loaiNghiepVu === 'Xuất thành phẩm') {

                foreach ($chiTietNguon as $dong) {

                    $maBienThe = trim($dong['maBienThe'] ?? '');

                    $soLuongCanXuat = (float)(
                        $dong['soLuongYeuCau'] ?? 0
                    );

                    if ($maBienThe === '' || $soLuongCanXuat <= 0) {
                        throw new RuntimeException(
                            'Chi tiết thành phẩm không hợp lệ.'
                        );
                    }

                    /*
                 * Tìm kho đang lưu biến thể.
                 * Ưu tiên kho có số lượng khả dụng.
                 */
                    $danhSachKhoCoHang = $this->layNhieuDong(
                        "SELECT
                        tk.maKho,
                        tk.maBienThe,
                        (tk.soLuongTon - tk.soLuongGiuCho) AS soLuongKhaDung,
                        k.TenKho,
                        k.MaNhanVienKho
                     FROM tonkho tk
                     INNER JOIN Kho k
                        ON tk.maKho = k.MaKho
                     INNER JOIN NguoiDung nd
                        ON k.MaNhanVienKho = nd.MaNguoiDung
                     WHERE tk.maBienThe = ?
                       AND tk.soLuongTon > tk.soLuongGiuCho
                       AND k.TrangThai = 'Hoạt động'
                       AND k.MaKho IN (
                            'K006', 'K007', 'K008', 'K009', 'K010'
                       )
                       AND nd.VaiTro = 'NHAN_VIEN_KHO'
                       AND nd.HoatDong = 1
                     ORDER BY tk.maKho
                     FOR UPDATE",
                        's',
                        [$maBienThe]
                    );

                    if (empty($danhSachKhoCoHang)) {
                        throw new RuntimeException(
                            'Không tìm thấy kho có thành phẩm ' .
                                $maBienThe . ' khả dụng.'
                        );
                    }

                    $soLuongConLai = $soLuongCanXuat;

                    foreach ($danhSachKhoCoHang as $kho) {

                        if ($soLuongConLai <= 0) {
                            break;
                        }

                        $soLuongKhaDung = (float)$kho['soLuongKhaDung'];

                        if ($soLuongKhaDung <= 0) {
                            continue;
                        }

                        $soLuongPhanBo = min(
                            $soLuongConLai,
                            $soLuongKhaDung
                        );

                        $maKho = $kho['maKho'];

                        if (!isset($nhomTheoKho[$maKho])) {
                            $nhomTheoKho[$maKho] = [
                                'maNhanVienKho' => $kho['MaNhanVienKho'],
                                'tenKho' => $kho['TenKho'],
                                'chiTiet' => []
                            ];
                        }

                        $nhomTheoKho[$maKho]['chiTiet'][] = [
                            'maBienThe' => $maBienThe,
                            'maNguyenLieu' => null,
                            'soLuong' => $soLuongPhanBo
                        ];

                        $soLuongConLai -= $soLuongPhanBo;
                    }

                    if ($soLuongConLai > 0) {
                        throw new RuntimeException(
                            'Thành phẩm ' . $maBienThe .
                                ' không đủ số lượng khả dụng. Còn thiếu ' .
                                $soLuongConLai . '.'
                        );
                    }
                }
            } else {

                /*
             * Các nghiệp vụ khác vẫn dùng kho được chọn.
             */
                $kho = $this->layNhanVienTheoKho($maKhoChon);

                if (!$kho) {
                    throw new RuntimeException(
                        'Kho chưa được phân công nhân viên hoạt động.'
                    );
                }

                if (
                    ($loaiNghiepVu === 'Xuất nguyên liệu'
                        && !in_array($maKhoChon, [
                            'K001',
                            'K002',
                            'K003',
                            'K004',
                            'K005'
                        ]))
                    ||
                    ($loaiNghiepVu === 'Nhập thành phẩm'
                        && !in_array($maKhoChon, [
                            'K006',
                            'K007',
                            'K008',
                            'K009',
                            'K010'
                        ]))
                ) {
                    throw new RuntimeException('Kho không đúng loại nghiệp vụ.');
                }

                $nhomTheoKho[$maKhoChon] = [
                    'maNhanVienKho' => $kho['MaNhanVienKho'],
                    'tenKho' => $kho['TenKho'],
                    'chiTiet' => []
                ];

                foreach ($chiTietNguon as $dong) {

                    $maHang = trim(
                        $dong['maNguyenLieu']
                            ?? $dong['maHang']
                            ?? ''
                    );

                    $soLuong = (float)(
                        $dong['soLuong']
                        ?? $dong['soLuongYeuCau']
                        ?? 0
                    );

                    if ($maHang === '' || $soLuong <= 0) {
                        throw new RuntimeException(
                            'Chi tiết điều phối không hợp lệ.'
                        );
                    }

                    $maBienThe = null;
                    $maNguyenLieu = null;

                    if ($loaiNghiepVu === 'Xuất nguyên liệu') {
                        $maNguyenLieu = $maHang;
                    }

                    if ($loaiNghiepVu === 'Nhập thành phẩm') {
                        throw new RuntimeException(
                            'Nghiệp vụ nhập thành phẩm cần bổ sung cách lưu mã hàng ' .
                                'vào ChiTietDieuPhoi trước khi sử dụng.'
                        );
                    }

                    $nhomTheoKho[$maKhoChon]['chiTiet'][] = [
                        'maBienThe' => $maBienThe,
                        'maNguyenLieu' => $maNguyenLieu,
                        'soLuong' => $soLuong
                    ];
                }
            }

            if (empty($nhomTheoKho)) {
                throw new RuntimeException(
                    'Không tìm được kho để tạo lệnh điều phối.'
                );
            }

            /*
         * BƯỚC 2: TẠO MỘT LỆNH CHO MỖI KHO
         */

            $danhSachMaLenh = [];

            foreach ($nhomTheoKho as $maKho => $nhom) {

                $maNhanVienKho = $nhom['maNhanVienKho'];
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
                VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, 'Chờ tiếp nhận', ?)
            ";

                $stmtLenh = $this->conn->prepare($sqlLenh);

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

                $stt = 0;

                foreach ($nhom['chiTiet'] as $dong) {

                    $stt++;

                    $maBienThe = $dong['maBienThe'];
                    $maNguyenLieu = $dong['maNguyenLieu'];
                    $soLuong = (float)$dong['soLuong'];
                    $ghiChuDong = '';

                    $stmtChiTiet->bind_param(
                        'sisdss',
                        $maLenh,
                        $stt,
                        $maBienThe,
                        $soLuong,
                        $ghiChuDong,
                        $maNguyenLieu
                    );

                    $stmtChiTiet->execute();
                }

                $stmtChiTiet->close();

                $danhSachMaLenh[] = $maLenh;
            }

            /*
         * BƯỚC 3: CẬP NHẬT PHIẾU NGUỒN
         */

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
                'maLenh' => $danhSachMaLenh[0],
                'danhSachMaLenh' => $danhSachMaLenh,
                'soLenh' => count($danhSachMaLenh),
                'thongBao' => 'Đã tạo thành công ' .
                    count($danhSachMaLenh) . ' lệnh điều phối.'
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
       10. DANH SÁCH LỆNH ĐIỀU PHỐI
       Truy ngược kho qua nhân viên.
    ========================================= */

    public function layDanhSachLenhDieuPhoi()
    {
        return $this->layNhieuDong(
            "SELECT
            ld.maLenh,
            ld.ngayLap,
            ld.loaiNghiepVu,
            ld.maNguoiLap,
            nd.HoTen AS tenNguoiLap,
            ld.maNhanVienKho,
            nv.HoTen AS tenNhanVienKho,
            k.MaKho AS maKho,
            k.TenKho AS tenKho,
            k.LoaiKho AS loaiKho,
            ld.maYCXTP,
            ld.maYCXNL,
            ld.maYCNhapTP,
            ld.trangThai,
            ld.ghiChu
         FROM LenhDieuPhoi ld
         LEFT JOIN NguoiDung nd
            ON ld.maNguoiLap = nd.MaNguoiDung
         LEFT JOIN NguoiDung nv
            ON ld.maNhanVienKho = nv.MaNguoiDung
         LEFT JOIN Kho k
            ON k.MaNhanVienKho = ld.maNhanVienKho
         ORDER BY ld.ngayLap DESC"
        );
    }
    /* =========================================
       11. CHI TIẾT LỆNH ĐIỀU PHỐI
       Truy ngược kho qua nhân viên.
    ========================================= */



    public function layChiTietLenhDieuPhoi($maLenh)
    {
        // =========================================
        // 1. LẤY THÔNG TIN LỆNH VÀ KHO
        // =========================================

        $thongTin = $this->layMotDong(
            "SELECT
            ld.*,
            nd.HoTen AS tenNguoiLap,
            nv.HoTen AS tenNhanVienKho,

            k.MaKho AS maKho,
            k.TenKho AS tenKho,
            k.LoaiKho AS loaiKho,
            k.SucChua AS sucChua,
            k.DiaChi AS diaChi

        FROM LenhDieuPhoi ld

        LEFT JOIN NguoiDung nd
            ON ld.maNguoiLap = nd.MaNguoiDung

        LEFT JOIN NguoiDung nv
            ON ld.maNhanVienKho = nv.MaNguoiDung

        LEFT JOIN Kho k
            ON k.MaNhanVienKho = ld.maNhanVienKho

        WHERE ld.maLenh = ?
        LIMIT 1",
            's',
            [$maLenh]
        );

        if (!$thongTin) {
            return null;
        }

        // =========================================
        // 2. LẤY CHI TIẾT HÀNG HÓA
        // =========================================

        $chiTiet = $this->layNhieuDong(
            "SELECT
            ct.maLenh,
            ct.sttDong,
            ct.maBienThe,
            ct.maNguyenLieu,
            ct.soLuong,
            ct.ghiChu,

            CASE
                WHEN ct.maNguyenLieu IS NOT NULL
                    THEN ct.maNguyenLieu
                ELSE ct.maBienThe
            END AS maHang,

            bt.mauSac,
            bt.kichThuoc,
            bt.maHangHoa,

            CASE
                WHEN ct.maNguyenLieu IS NOT NULL
                    THEN nl.TenNguyenLieu
                ELSE hh.TenHang
            END AS tenHang,

            CASE
                WHEN ct.maNguyenLieu IS NOT NULL
                    THEN nl.DonViTinh
                ELSE hh.DonViTinh
            END AS donVi,

            nl.TenNguyenLieu AS tenNguyenLieu,
            nl.DonViTinh AS donViNguyenLieu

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
                loaiNghiepVu,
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

        // Xác định loại yêu cầu của lệnh.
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

        // Kiểm tra loại kho.
        if (
            ($loaiYeuCau === 'Xuất thành phẩm'
                || $loaiYeuCau === 'Nhập thành phẩm')
            && !in_array($maKho, ['K006', 'K007', 'K008', 'K009', 'K010'])
        ) {
            return [
                'thanhCong' => false,
                'thongBao' => 'Vui lòng chọn kho thành phẩm.'
            ];
        }

        if (
            ($loaiYeuCau === 'Xuất nguyên liệu'
                || $loaiYeuCau === 'Nhập nguyên liệu')
            && !in_array($maKho, ['K001', 'K002', 'K003', 'K004', 'K005'])
        ) {
            return [
                'thanhCong' => false,
                'thongBao' => 'Vui lòng chọn kho nguyên liệu.'
            ];
        }

        // Tự lấy nhân viên theo kho mới.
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
