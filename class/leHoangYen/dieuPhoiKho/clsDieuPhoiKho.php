
<?php

class DieuPhoiKho
{
    private $conn;
    private $maNguoiLap = 'QLK001';

    /* Nghiệp vụ "Xử lý hàng lỗi": biên bản hàng lỗi đã được BGĐ duyệt (bienbanhanghoantra
       LoaiBienBan = 'HANG_LOI', TrangThai = 'DA_DUYET') chờ quản lý kho điều phối xuất khỏi kho lỗi.
       Biên bản được coi là "Chờ xử lý" khi chưa có lệnh điều phối nào (trừ lệnh đã hủy). */
    public const XU_LY_HANG_LOI = 'Xử lý hàng lỗi';
    public const NHAP_NCC = 'Nhập hàng nhà cung cấp';

    private const PHIEU_KIEM_DINH_NHAP_TP = "SELECT kd.MaPhieu FROM phieuyeucaukiemdinh kd
        WHERE kd.MaYCNhapTP = p.MaPhieu ORDER BY kd.NgayLap DESC, kd.MaPhieu DESC LIMIT 1";

    private const TRANG_THAI_CHO_NHAP_TP = "(p.TrangThai IS NULL
        OR p.TrangThai IN ('Chờ kiểm định', 'Chờ xử lý'))";

    private const DONG_NHAP_TP_DAT = "FROM phieuyeucaunhapthanhpham p
        JOIN chitietyeucaunhapthanhpham ct ON ct.MaPhieu = p.MaPhieu
        JOIN phieuyeucaukiemdinh kd ON kd.MaPhieu = (" . self::PHIEU_KIEM_DINH_NHAP_TP . ")
        JOIN chitietyeucaukiemdinh k ON k.MaYCKD = kd.MaPhieu
            AND k.MaCTYCNhapTP = ct.MaCTYCNhapTP AND k.MaHang = ct.MaHang
        LEFT JOIN hanghoa hh ON hh.MaHang = ct.MaHang
        WHERE kd.TrangThai = 'Hoàn tất kiểm định' AND k.SoLuongDat > 0";

    private const DON_NCC_CHO_DIEU_PHOI = "EXISTS (
        SELECT 1 FROM phieuyeucaukiemdinh kd
        WHERE kd.MaDonNCC = n.MaDon AND kd.TrangThai = 'Hoàn tất kiểm định'
          AND NOT EXISTS (
              SELECT 1 FROM chitietdonhangncc ct
              WHERE ct.MaDon = n.MaDon AND NOT EXISTS (
                  SELECT 1 FROM chitietyeucaukiemdinh k
                  WHERE k.MaYCKD = kd.MaPhieu AND k.MaCTDon = ct.MaCTDon
                    AND k.MaHang = ct.MaHang AND k.SoLuongYeuCauKiemDinh = ct.SoLuong
                    AND k.SoLuongDat = ct.SoLuong AND k.SoLuongKhongDat = 0
              )
          )
          AND NOT EXISTS (
              SELECT 1 FROM chitietyeucaukiemdinh k WHERE k.MaYCKD = kd.MaPhieu
                AND (k.SoLuongDat <> k.SoLuongYeuCauKiemDinh OR k.SoLuongKhongDat <> 0)
          )
    ) AND NOT EXISTS (
        SELECT 1 FROM lenhdieuphoi ld WHERE ld.maDonNCC = n.MaDon AND ld.trangThai <> 'Đã hủy'
    )";

    private const BB_CHO_DIEU_PHOI = "bb.LoaiBienBan = 'HANG_LOI' AND bb.TrangThai = 'DA_DUYET'
        AND NOT EXISTS (SELECT 1 FROM LenhDieuPhoi l
                        WHERE l.maBBHangLoi = bb.MaBienBan AND l.trangThai <> 'Đã hủy')";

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
        if (in_array($loaiNghiepVu, ['Xuất nguyên liệu', self::NHAP_NCC], true)) {
            $loaiKho = 'Nguyên liệu';
        } elseif ($loaiNghiepVu === self::XU_LY_HANG_LOI) {
            $loaiKho = 'Hàng lỗi';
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

    public function layViTriNhapNCC(): array
    {
        return $this->layNhieuDong("SELECT v.maViTri, v.maKho, v.day, v.ke, v.tang
            FROM vitrikho v JOIN kho k ON k.MaKho = v.maKho
            WHERE k.LoaiKho = 'Nguyên liệu' AND v.trangThai IN ('Hoạt động', 'HOAT_DONG')
            ORDER BY v.maKho, v.tang, v.day, v.ke, v.maViTri");
    }

    public function layBienTheNhapNCC(array $maHang): array
    {
        if (!$maHang) {
            return [];
        }
        $thamSo = implode(',', array_fill(0, count($maHang), '?'));
        $luaChon = [];
        foreach ($this->layNhieuDong("SELECT maHangHoa, maBienThe, mauSac, kichThuoc
            FROM bienthehanghoa WHERE maHangHoa IN ($thamSo) AND trangThai IN ('HOAT_DONG', 'Hoạt động')
            ORDER BY maBienThe", str_repeat('s', count($maHang)), $maHang) as $dong) {
            $luaChon[$dong['maHangHoa']][$dong['maBienThe']] = $dong;
        }
        return $luaChon;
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
                COALESCE(p.NgayLap, MAX(kd.NgayHoanTat), MAX(kd.NgayLap)) AS ngayLap,
                'Chờ xử lý' AS trangThai,
                p.GhiChu AS ghiChu,
                COUNT(DISTINCT ct.MaCTYCNhapTP) AS soMatHang,
                SUM(k.SoLuongDat) AS tongSoLuong
            " . self::DONG_NHAP_TP_DAT . "
              AND " . self::TRANG_THAI_CHO_NHAP_TP . "
            GROUP BY p.MaPhieu, p.NgayLap, p.GhiChu
        ";

        $nhapThanhPham = $this->layNhieuDong($sqlNhapThanhPham);

        foreach ($nhapThanhPham as $dong) {
            $danhSach[] = $dong;
        }

        // XỬ LÝ HÀNG LỖI (biên bản đã duyệt, chưa điều phối)
        $sqlHangLoi = "
            SELECT
                bb.MaBienBan AS maYeuCau,
                '" . self::XU_LY_HANG_LOI . "' AS loaiNghiepVu,
                COALESCE(bb.NgayXuLy, bb.NgayLap) AS ngayLap,
                'Chờ xử lý' AS trangThai,
                bb.GhiChu AS ghiChu,
                COUNT(ct.MaCTHoanTra) AS soMatHang,
                SUM(ct.SoLuong) AS tongSoLuong
            FROM bienbanhanghoantra bb
            INNER JOIN chitiethanghoantra ct
                ON ct.MaBienBan = bb.MaBienBan
            WHERE " . self::BB_CHO_DIEU_PHOI . "
            GROUP BY
                bb.MaBienBan,
                bb.NgayXuLy,
                bb.NgayLap,
                bb.GhiChu
        ";

        foreach ($this->layNhieuDong($sqlHangLoi) as $dong) {
            $danhSach[] = $dong;
        }

        foreach ($this->layNhieuDong("
            SELECT n.MaDon AS maYeuCau, '" . self::NHAP_NCC . "' AS loaiNghiepVu,
                   p.NgayGui AS ngayLap, 'Chờ xử lý' AS trangThai, n.MoTa AS ghiChu,
                   COUNT(*) AS soMatHang, SUM(c.SoLuong) AS tongSoLuong
            FROM donhangncc n JOIN phieudathang p ON p.MaPhieu = n.MaDon
            JOIN chitietdonhangncc c ON c.MaDon = n.MaDon
            WHERE p.TrangThai = 'Đã nhận hàng' AND " . self::DON_NCC_CHO_DIEU_PHOI . "
            GROUP BY n.MaDon, p.NgayGui, n.MoTa
        ") as $dong) {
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

    public function layTonKhoTheoMatHang(array $maKho, array $maHang): array
    {
        if (!$maKho || !$maHang) {
            return [];
        }

        $thamSoKho = implode(', ', array_fill(0, count($maKho), '?'));
        $thamSoHang = implode(', ', array_fill(0, count($maHang), '?'));
        $thamSo = array_merge($maKho, $maHang);

        return $this->layNhieuDong(
            "SELECT tk.maKho, bt.maHangHoa, tk.maBienThe, SUM(tk.soLuongTon) AS soLuongTon
             FROM TonKho tk
             INNER JOIN BienTheHangHoa bt ON bt.maBienThe = tk.maBienThe
             WHERE tk.maKho IN ($thamSoKho) AND bt.maHangHoa IN ($thamSoHang)
             GROUP BY tk.maKho, bt.maHangHoa, tk.maBienThe",
            str_repeat('s', count($thamSo)),
            $thamSo
        );
    }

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
                    bt.chatLieu,
                    bt.kieuDang,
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
                    hh.MaHang AS maNguyenLieu,
                    hh.MaHang AS maHang,
                    ck.MaBienThe AS maBienThe,
                    hh.TenHang AS tenNguyenLieu,
                    hh.TenHang AS tenHang,
                    bt.mauSac,
                    bt.kichThuoc,
                    bt.chatLieu,
                    bt.kieuDang,
                    hh.DonViTinh AS donViTinh,
                    hh.DonViTinh AS donVi
                 FROM ChiTietYeuCauXuatNguyenLieu ct
                 INNER JOIN ChiTietKeHoachSanXuat ck
                    ON ct.MaChiTietKeHoach = ck.MaChiTietKeHoach
                 INNER JOIN HangHoa hh
                    ON hh.MaHang = ck.MaHangHoa
                 LEFT JOIN BienTheHangHoa bt
                    ON bt.maBienThe = ck.MaBienThe
                   AND bt.maHangHoa = hh.MaHang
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
                    CASE WHEN " . self::TRANG_THAI_CHO_NHAP_TP . " THEN NULL
                         ELSE p.TrangThai END AS trangThai,
                    GhiChu AS ghiChu,
                    MoTa AS moTa
                 FROM phieuyeucaunhapthanhpham p
                 WHERE p.MaPhieu = ?",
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
                    SUM(k.SoLuongDat) AS soLuong,
                    SUM(k.SoLuongDat) AS soLuongYeuCau,
                    hh.TenHang AS tenHang,
                    hh.DanhMuc,
                    hh.DonViTinh AS donVi,
                    hh.MaHang
                 " . self::DONG_NHAP_TP_DAT . "
                   AND p.MaPhieu = ?
                 GROUP BY ct.MaCTYCNhapTP, ct.MaHang, hh.TenHang, hh.DanhMuc, hh.DonViTinh, hh.MaHang
                 ORDER BY ct.MaCTYCNhapTP",
                's',
                [$maYeuCau]
            );
            if ($thongTin['trangThai'] === null) {
                $thongTin['trangThai'] = $chiTiet ? 'Chờ xử lý' : 'Chưa đủ điều kiện';
            }
        } elseif ($loaiNghiepVu === self::NHAP_NCC) {
            $thongTin = $this->layMotDong("
                SELECT n.MaDon AS maYeuCau, p.NgayGui AS ngayLap, n.MoTa AS ghiChu,
                       'Hoàn tất kiểm định, toàn bộ hàng đạt' AS thongTinGiaoNhan,
                       IF(p.TrangThai = 'Đã nhận hàng' AND " . self::DON_NCC_CHO_DIEU_PHOI . ",
                          'Chờ xử lý', 'Chưa đủ điều kiện') AS trangThai
                FROM donhangncc n JOIN phieudathang p ON p.MaPhieu = n.MaDon
                WHERE n.MaDon = ?", 's', [$maYeuCau]);
            if (!$thongTin || $thongTin['trangThai'] !== 'Chờ xử lý') {
                return null;
            }
            $chiTiet = $this->layNhieuDong("
                SELECT c.MaCTDon, c.MaHang AS maHang, h.TenHang AS tenHang, c.SoLuong AS soLuongYeuCau,
                       h.DonViTinh AS donVi
                FROM chitietdonhangncc c JOIN hanghoa h ON h.MaHang = c.MaHang
                WHERE c.MaDon = ? ORDER BY c.MaCTDon", 's', [$maYeuCau]);
        } elseif ($loaiNghiepVu === self::XU_LY_HANG_LOI) {

            $thongTin = $this->layMotDong(
                "SELECT
                    bb.MaBienBan AS maYeuCau,
                    COALESCE(bb.NgayXuLy, bb.NgayLap) AS ngayLap,
                    CONCAT('Biên bản hàng lỗi đã được Ban Giám đốc duyệt ngày ',
                           DATE_FORMAT(bb.NgayXuLy, '%d/%m/%Y')) AS thongTinGiaoNhan,
                    IF(" . self::BB_CHO_DIEU_PHOI . ", 'Chờ xử lý', 'Đã xử lý') AS trangThai,
                    bb.GhiChu AS ghiChu
                 FROM bienbanhanghoantra bb
                 WHERE bb.MaBienBan = ? AND bb.LoaiBienBan = 'HANG_LOI'",
                's',
                [$maYeuCau]
            );

            if (!$thongTin) {
                return null;
            }

            $chiTiet = $this->layNhieuDong(
                "SELECT
                    ct.MaCTHoanTra,
                    ct.MaKho AS maKhoNguon,
                    ct.maBienThe AS maBienThe,
                    ct.maBienThe AS maNguyenLieu,
                    ct.SoLuong AS soLuongYeuCau,
                    CONCAT_WS(' - ', ct.PhuongAn, ct.LyDoXuLy) AS ghiChu,
                    bt.mauSac,
                    bt.kichThuoc,
                    bt.chatLieu,
                    bt.kieuDang,
                    hh.MaHang,
                    hh.MaHang AS maHang,
                    hh.TenHang AS tenHang,
                    hh.TenHang AS tenNguyenLieu,
                    hh.DonViTinh AS donVi
                 FROM chitiethanghoantra ct
                 LEFT JOIN BienTheHangHoa bt
                    ON bt.maBienThe = ct.MaBienThe
                 LEFT JOIN HangHoa hh
                    ON hh.MaHang = COALESCE(bt.maHangHoa, ct.MaHang)
                 WHERE ct.MaBienBan = ?
                 ORDER BY ct.MaCTHoanTra",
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
                'Nhập thành phẩm',
                self::NHAP_NCC,
                self::XU_LY_HANG_LOI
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
                in_array($loaiNghiepVu, ['Xuất nguyên liệu', self::NHAP_NCC], true)
                && $khoDuocChon['LoaiKho'] !== 'Nguyên liệu'
            ) {
                throw new RuntimeException('Vui lòng chọn kho nguyên liệu.');
            }

            if (
                $loaiNghiepVu === self::XU_LY_HANG_LOI
                && $khoDuocChon['LoaiKho'] !== 'Hàng lỗi'
            ) {
                throw new RuntimeException('Vui lòng chọn kho hàng lỗi.');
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
            $maBBHangLoi = null;
            $maDonNCC = null;
            $maKhoNhapNCC = null;
            $maViTriNhap = null;

            if ($loaiNghiepVu === 'Xuất thành phẩm') {
                $loaiNghiepVuDB = 'XUAT';
                $maYCXTP = $maYeuCau;
            } elseif ($loaiNghiepVu === 'Xuất nguyên liệu') {
                $loaiNghiepVuDB = 'XUAT';
                $maYCXNL = $maYeuCau;
            } elseif ($loaiNghiepVu === self::XU_LY_HANG_LOI) {
                // Hàng lỗi xuất khỏi kho lỗi để đem đi xử lý.
                $loaiNghiepVuDB = 'XUAT';
                $maBBHangLoi = $maYeuCau;
            } elseif ($loaiNghiepVu === self::NHAP_NCC) {
                $loaiNghiepVuDB = 'NHAP';
                $maDonNCC = $maYeuCau;
                $maKhoNhapNCC = $maKhoChon;
            } else {
                $loaiNghiepVuDB = 'NHAP';
                $maYCNhapTP = $maYeuCau;
            }

            $this->conn->begin_transaction();

            if ($maYCNhapTP !== null) {
                $this->layMotDong(
                    'SELECT MaPhieu FROM phieuyeucaunhapthanhpham WHERE MaPhieu = ? FOR UPDATE',
                    's',
                    [$maYCNhapTP]
                );
                $this->layMotDong(
                    'SELECT MaPhieu FROM phieuyeucaukiemdinh WHERE MaYCNhapTP = ?
                     ORDER BY NgayLap DESC, MaPhieu DESC LIMIT 1 FOR UPDATE',
                    's',
                    [$maYCNhapTP]
                );
                $yeuCau = $this->layChiTietYeuCau($maYCNhapTP, 'Nhập thành phẩm');
                if (($yeuCau['thongTin']['trangThai'] ?? '') !== 'Chờ xử lý' || empty($yeuCau['chiTiet'])) {
                    throw new RuntimeException('Phiếu đã được điều phối hoặc kết quả kiểm định không còn hợp lệ.');
                }
                $chiTietNguon = $yeuCau['chiTiet'];
            }

            if ($maDonNCC !== null) {
                $this->layMotDong('SELECT MaDon FROM donhangncc WHERE MaDon = ? FOR UPDATE', 's', [$maDonNCC]);
                $this->layNhieuDong('SELECT MaPhieu FROM phieuyeucaukiemdinh WHERE MaDonNCC = ? FOR UPDATE', 's', [$maDonNCC]);
                $yeuCau = $this->layChiTietYeuCau($maDonNCC, self::NHAP_NCC);
                if (empty($yeuCau['chiTiet'])) {
                    throw new RuntimeException('Đơn đã được điều phối hoặc kết quả kiểm định không còn hợp lệ.');
                }
                $chiTietNguon = $yeuCau['chiTiet'];
                $maViTriNhap = is_string($duLieu['maViTriNhap'] ?? null) ? trim($duLieu['maViTriNhap']) : '';
                if (!$this->layMotDong("SELECT maViTri FROM vitrikho WHERE maViTri = ? AND maKho = ?
                    AND trangThai IN ('Hoạt động', 'HOAT_DONG') FOR UPDATE", 'ss', [$maViTriNhap, $maKhoNhapNCC])) {
                    throw new RuntimeException('Chọn vị trí nhập đang hoạt động trong kho đã chọn.');
                }
                $bienTheNhap = $this->layBienTheNhapNCC(array_values(array_unique(array_column($chiTietNguon, 'maHang'))));
                $bienTheChon = is_array($duLieu['bienTheNhap'] ?? null) ? $duLieu['bienTheNhap'] : [];
            }

            if ($maBBHangLoi !== null) {
                // Khóa biên bản và kiểm tra lại để không lập 2 lệnh cho cùng một biên bản.
                $conLai = $this->layMotDong(
                    "SELECT bb.MaBienBan FROM bienbanhanghoantra bb
                     WHERE bb.MaBienBan = ? AND " . self::BB_CHO_DIEU_PHOI . "
                     FOR UPDATE",
                    's',
                    [$maBBHangLoi]
                );
                if (!$conLai) {
                    throw new RuntimeException('Biên bản đã được điều phối hoặc không còn ở trạng thái đã duyệt.');
                }
            }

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
        maBBHangLoi,
        maDonNCC,
        maKhoNhapNCC,
        trangThai,
        ghiChu
    )
    VALUES (
        ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?,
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
                'sssssssssss',
                $maLenh,
                $loaiNghiepVuDB,
                $maNguoiLap,
                $maNhanVienKho,
                $maYCXTP,
                $maYCXNL,
                $maYCNhapTP,
                $maBBHangLoi,
                $maDonNCC,
                $maKhoNhapNCC,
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
            VALUES (?, ?, ?, ?, NULL, ?, ?, ?)
        ";

            $stmtChiTiet = $this->conn->prepare($sqlChiTiet);

            $stt = 0;

            foreach ($chiTietNguon as $dong) {
                $stt++;

                $maBienThe = null;
                $maNguyenLieu = null;
                $ghiChuDong = '';

                if ($loaiNghiepVu === 'Xuất thành phẩm' || $loaiNghiepVu === self::XU_LY_HANG_LOI) {
                    $maBienThe = trim($dong['maBienThe'] ?? '');
                    if ($loaiNghiepVu === self::XU_LY_HANG_LOI) {
                        $ghiChuDong = (string) ($dong['ghiChu'] ?? '');
                    }

                    $soLuong = (float)(
                        $dong['soLuongYeuCau'] ?? 0
                    );
                } elseif ($loaiNghiepVu === 'Xuất nguyên liệu') {
                    $maNguyenLieu = trim($dong['maNguyenLieu'] ?? '');
                    $maBienThe = $dong['maBienThe'] ?? null;

                    $soLuong = (float)(
                        $dong['soLuongYeuCau'] ?? 0
                    );
                } else {
                    // Chi tiết điều phối lưu mã hàng trực tiếp trong maNguyenLieu.
                    $maNguyenLieu = trim($dong['maHang'] ?? '');

                    $soLuong = (float)(
                        $dong['soLuong'] ?? $dong['soLuongYeuCau'] ?? 0
                    );
                    if ($maDonNCC !== null) {
                        $luaChon = $bienTheNhap[$maNguyenLieu] ?? [];
                        $maBienThe = $bienTheChon[$dong['MaCTDon']] ?? (count($luaChon) === 1 ? array_key_first($luaChon) : '');
                        if (!is_string($maBienThe) || !isset($luaChon[$maBienThe])) {
                            throw new RuntimeException('Chọn biến thể đang hoạt động của hàng ' . $maNguyenLieu . '.');
                        }
                    }
                }

                if ($soLuong <= 0) {
                    throw new RuntimeException(
                        'Số lượng hàng hóa không hợp lệ.'
                    );
                }

                if (
                    ($loaiNghiepVu === 'Xuất thành phẩm' || $loaiNghiepVu === self::XU_LY_HANG_LOI)
                    && $maBienThe === ''
                ) {
                    throw new RuntimeException(
                        'Không xác định được mã biến thể của hàng hóa.'
                    );
                }

                if (
                    $loaiNghiepVu === 'Xuất nguyên liệu'
                    && $maNguyenLieu === ''
                ) {
                    throw new RuntimeException(
                        'Không xác định được mã nguyên liệu.'
                    );
                }

                if (
                    in_array($loaiNghiepVu, ['Nhập thành phẩm', self::NHAP_NCC], true)
                    && $maNguyenLieu === ''
                ) {
                    throw new RuntimeException(
                        'Không xác định được mã hàng thành phẩm.'
                    );
                }

                $stmtChiTiet->bind_param(
                    'sisdsss',
                    $maLenh,
                    $stt,
                    $maBienThe,
                    $soLuong,
                    $maViTriNhap,
                    $ghiChuDong,
                    $maNguyenLieu
                );

                $stmtChiTiet->execute();
            }

            $stmtChiTiet->close();

            // Cập nhật trạng thái phiếu yêu cầu.
            // Biên bản hàng lỗi giữ trạng thái DA_DUYET (của UC Phê duyệt); việc đã điều phối
            // được xác định qua lenhdieuphoi.maBBHangLoi nên không cần cập nhật.
            if (in_array($loaiNghiepVu, [self::XU_LY_HANG_LOI, self::NHAP_NCC], true)) {
                $this->conn->commit();

                return [
                    'thanhCong' => true,
                    'maLenh' => $maLenh,
                    'danhSachMaLenh' => [$maLenh],
                    'soLenh' => 1,
                    'thongBao' => 'Đã tạo thành công lệnh điều phối cho kho ' .
                        $kho['TenKho'] . '.'
                ];
            }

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
                UPDATE phieuyeucaunhapthanhpham p
                SET TrangThai = 'Đã xử lý', maKhoNhap = ?
                WHERE MaPhieu = ?
                  AND " . self::TRANG_THAI_CHO_NHAP_TP;
            }

            $stmtCapNhat = $this->conn->prepare($sqlCapNhat);
            if ($maYCNhapTP !== null) {
                $stmtCapNhat->bind_param('ss', $maKhoChon, $maYeuCau);
            } else {
                $stmtCapNhat->bind_param('s', $maYeuCau);
            }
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
                  AND k.MaKho = COALESCE(ld.maKhoNhapNCC, k.MaKho)
                ORDER BY k.MaKho ASC
                LIMIT 1
            ) AS maKho,

            (
                SELECT k.TenKho
                FROM Kho k
                WHERE k.MaNhanVienKho = ld.maNhanVienKho
                  AND k.MaKho = COALESCE(ld.maKhoNhapNCC, k.MaKho)
                ORDER BY k.MaKho ASC
                LIMIT 1
            ) AS tenKho,

            (
                SELECT k.LoaiKho
                FROM Kho k
                WHERE k.MaNhanVienKho = ld.maNhanVienKho
                  AND k.MaKho = COALESCE(ld.maKhoNhapNCC, k.MaKho)
                ORDER BY k.MaKho ASC
                LIMIT 1
            ) AS loaiKho,

            (
                SELECT k.SucChua
                FROM Kho k
                WHERE k.MaNhanVienKho = ld.maNhanVienKho
                  AND k.MaKho = COALESCE(ld.maKhoNhapNCC, k.MaKho)
                ORDER BY k.MaKho ASC
                LIMIT 1
            ) AS sucChua,

            (
                SELECT k.DiaChi
                FROM Kho k
                WHERE k.MaNhanVienKho = ld.maNhanVienKho
                  AND k.MaKho = COALESCE(ld.maKhoNhapNCC, k.MaKho)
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
            COALESCE(NULLIF(ct.maNguyenLieu, ''), ct.maBienThe) AS maHangHienThi,

            ct.soLuong,
            ct.soLuong AS soLuongYeuCau,
            ct.ghiChu,

            bt.mauSac,
            bt.kichThuoc,
            bt.maHangHoa,

            COALESCE(hh2.TenHang, nl.TenNguyenLieu, hh.TenHang) AS tenHang,
            COALESCE(hh2.DonViTinh, nl.DonViTinh, hh.DonViTinh) AS donVi,
            COALESCE(hh2.TenHang, nl.TenNguyenLieu) AS tenNguyenLieu,
            COALESCE(hh2.DonViTinh, nl.DonViTinh) AS donViNguyenLieu

        FROM ChiTietDieuPhoi ct

        LEFT JOIN BienTheHangHoa bt
            ON ct.maBienThe = bt.maBienThe

        LEFT JOIN HangHoa hh
            ON bt.maHangHoa = hh.MaHang

        LEFT JOIN HangHoa hh2
            ON ct.maNguyenLieu = hh2.MaHang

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
            maBBHangLoi,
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
    } elseif (!empty($lenh['maBBHangLoi'])) {
        $loaiYeuCau = self::XU_LY_HANG_LOI;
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

    if (
        $loaiYeuCau === self::XU_LY_HANG_LOI
        && $khoDuocChon['LoaiKho'] !== 'Hàng lỗi'
    ) {
        return [
            'thanhCong' => false,
            'thongBao' => 'Vui lòng chọn kho hàng lỗi.'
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
