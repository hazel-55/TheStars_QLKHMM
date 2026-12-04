
<?php

class YeuCauXuatThanhPham
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // ==========================================
    // HÀM HỖ TRỢ TRUY VẤN
    // ==========================================

    private function chayTruyVan($sql, $types = '', $params = [])
    {
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            throw new Exception('Lỗi chuẩn bị SQL: ' . $this->conn->error);
        }

        if ($types !== '' && !empty($params)) {
            $thamSo = [];
            $thamSo[] = &$types;

            foreach ($params as $key => $value) {
                $thamSo[] = &$params[$key];
            }

            call_user_func_array([$stmt, 'bind_param'], $thamSo);
        }

        if (!$stmt->execute()) {
            $loi = $stmt->error;
            $stmt->close();
            throw new Exception('Lỗi thực thi SQL: ' . $loi);
        }

        return $stmt;
    }

    private function layMotDong($sql, $types = '', $params = [])
    {
        $stmt = $this->chayTruyVan($sql, $types, $params);

        $result = $stmt->get_result();
        $dong = $result->fetch_assoc();

        $stmt->close();

        return $dong;
    }

    private function layNhieuDong($sql, $types = '', $params = [])
    {
        $stmt = $this->chayTruyVan($sql, $types, $params);

        $result = $stmt->get_result();
        $danhSach = [];

        while ($dong = $result->fetch_assoc()) {
            $danhSach[] = $dong;
        }

        $stmt->close();

        return $danhSach;
    }

    // ==========================================
    // 1. DANH SÁCH ĐƠN HÀNG CẦN LẬP YÊU CẦU
    // ==========================================
    public function layDanhSachDonHangCanLap($tuKhoa = '')
    {
        $sql = "
            SELECT
                d.maDon,
                d.ngayDat,
                d.ngayGiao,
                d.thongTinKhachHang,
                d.thongTinGiaoHang,
                d.trangThai,
                d.ghiChu
            FROM DonHangKhachHang d
            WHERE d.trangThai NOT IN ('Hoàn thành', 'Đã hủy')
            AND NOT EXISTS (
                SELECT 1
                FROM PhieuYeuCauXuatThanhPham p
                WHERE p.maDon = d.maDon
                AND p.trangThai <> 'Đã hủy'
            )
        ";

        $params = [];
        $types = '';

        if ($tuKhoa !== '') {
            $sql .= "
                AND (
                    d.maDon LIKE ?
                    OR d.thongTinKhachHang LIKE ?
                )
            ";

            $tuKhoaTim = '%' . $tuKhoa . '%';

            $params[] = $tuKhoaTim;
            $params[] = $tuKhoaTim;
            $types = 'ss';
        }

        $sql .= " ORDER BY d.ngayDat DESC";

        return $this->layNhieuDong($sql, $types, $params);
    }

    // ==========================================
    // 2. THÔNG TIN ĐƠN HÀNG
    // ==========================================

    public function layThongTinDonHang($maDon)
    {
        $sql = "
            SELECT
                maDon,
                ngayDat,
                ngayGiao,
                thongTinKhachHang,
                thongTinGiaoHang,
                trangThai,
                ghiChu
            FROM DonHangKhachHang
            WHERE maDon = ?
        ";

        return $this->layMotDong($sql, 's', [$maDon]);
    }

    // ==========================================
    // 3. CHI TIẾT ĐƠN HÀNG
    // ==========================================

    public function layChiTietDonHang($maDon)
    {
        $sql = "
            SELECT
                ct.maDon,
                ct.maBienThe,
                bt.maHangHoa,
                h.MaHang,
                h.TenHang,
                h.DanhMuc,
                h.maDanhMuc,
                dm.tenDanhMuc,
                bt.mauSac,
                bt.kichThuoc,
                ct.soLuong,
                ct.donGia,
                ct.thanhTien,
                ct.ghiChu,
                h.DonViTinh
            FROM ChiTietDonHangKhachHang ct
            INNER JOIN BienTheHangHoa bt
                ON ct.maBienThe = bt.maBienThe
            INNER JOIN HangHoa h
                ON bt.maHangHoa = h.MaHang
            LEFT JOIN DanhMucHangHoa dm
                ON h.maDanhMuc = dm.maDanhMuc
            WHERE ct.maDon = ?
            ORDER BY h.TenHang, bt.mauSac, bt.kichThuoc
        ";

        return $this->layNhieuDong($sql, 's', [$maDon]);
    }

    // ==========================================
    // 4. KIỂM TRA CHI TIẾT YÊU CẦU
    // ==========================================

    private function kiemTraChiTiet($maDon, $chiTiet)
    {
        $danhSachDonHang = $this->layChiTietDonHang($maDon);

        if (count($danhSachDonHang) === 0) {
            throw new Exception(
                'Đơn hàng này chưa có sản phẩm trong chi tiết đơn hàng.'
            );
        }

        if (!is_array($chiTiet) || count($chiTiet) === 0) {
            throw new Exception(
                'Vui lòng chọn ít nhất một sản phẩm để xuất.'
            );
        }

        $sanPhamDonHang = [];

        foreach ($danhSachDonHang as $sanPham) {
            $sanPhamDonHang[$sanPham['maBienThe']] = $sanPham;
        }

        $daChon = [];

        foreach ($chiTiet as $dong) {
            $maBienThe = trim($dong['maBienThe'] ?? '');
            $soLuong = $dong['soLuongYeuCau'] ?? 0;

            if ($maBienThe === '') {
                throw new Exception('Thiếu mã biến thể hàng hóa.');
            }

            if (!is_numeric($soLuong) || (float)$soLuong <= 0) {
                throw new Exception('Số lượng yêu cầu phải lớn hơn 0.');
            }

            if (isset($daChon[$maBienThe])) {
                throw new Exception('Không được chọn trùng biến thể hàng hóa.');
            }

            if (!isset($sanPhamDonHang[$maBienThe])) {
                throw new Exception(
                    'Biến thể ' . $maBienThe . ' không thuộc đơn hàng.'
                );
            }

            $soLuongDat = (float)$sanPhamDonHang[$maBienThe]['soLuong'];

            if ((float)$soLuong > $soLuongDat) {
                throw new Exception(
                    'Số lượng yêu cầu của biến thể ' .
                        $maBienThe .
                        ' vượt quá số lượng đặt hàng.'
                );
            }

            $ghiChuDong = $dong['ghiChu'] ?? '';

            if (mb_strlen($ghiChuDong, 'UTF-8') > 255) {
                throw new Exception('Ghi chú chi tiết không được vượt quá 255 ký tự.');
            }

            $daChon[$maBienThe] = true;
        }

        return true;
    }

    // ==========================================
    // 5. TẠO MÃ PHIẾU
    // ==========================================

    private function taoMaPhieu()
    {
        $sql = "
            SELECT maPhieu
            FROM PhieuYeuCauXuatThanhPham
            WHERE maPhieu LIKE 'YCXTP%'
            ORDER BY maPhieu DESC
            LIMIT 1
        ";

        $dong = $this->layMotDong($sql);

        if (!$dong) {
            return 'YCXTP001';
        }

        $soThuTu = (int)substr($dong['maPhieu'], 5);
        $soThuTu++;

        return 'YCXTP' . str_pad($soThuTu, 3, '0', STR_PAD_LEFT);
    }

    // ==========================================
    // 6. LẬP YÊU CẦU XUẤT THÀNH PHẨM
    // ==========================================

    public function lapYeuCauXuatThanhPham($duLieu)
    {
        $daBatDauGiaoDich = false;
        $daLayKhoa = false;

        try {
            $maDon = trim($duLieu['maDon'] ?? '');
            $ngayGiaoDuKien = trim($duLieu['ngayGiaoDuKien'] ?? '');
            $thongTinGiaoNhan = trim($duLieu['thongTinGiaoNhan'] ?? '');
            $maNguoiLap = trim($duLieu['maNguoiLap'] ?? '');
            $maNguoiTiepNhan = trim($duLieu['maNguoiTiepNhan'] ?? '');
            $ghiChu = trim($duLieu['ghiChu'] ?? '');
            $chiTiet = $duLieu['chiTiet'] ?? [];

            if (
                $maDon === '' ||
                $maNguoiLap === '' ||
                $maNguoiTiepNhan === ''
            ) {
                throw new Exception(
                    'Thiếu thông tin đơn hàng, người lập hoặc người tiếp nhận.'
                );
            }

            // Kiểm tra người lập phải thuộc Bộ phận bán hàng
            $nguoiLap = $this->layMotDong(
                "
                SELECT MaNguoiDung, HoTen
                FROM NguoiDung
                WHERE MaNguoiDung = ?
                AND VaiTro = 'BO_PHAN_BAN_HANG'
                AND HoatDong = 1
                LIMIT 1
                ",
                's',
                [$maNguoiLap]
            );

            if (!$nguoiLap) {
                throw new Exception(
                    'Người lập không tồn tại, không hoạt động hoặc không thuộc Bộ phận bán hàng.'
                );
            }

            // Kiểm tra người tiếp nhận phải là Quản lý kho
            $nguoiTiepNhan = $this->layMotDong(
                "
                SELECT MaNguoiDung, HoTen
                FROM NguoiDung
                WHERE MaNguoiDung = ?
                AND VaiTro = 'QUAN_LY_KHO'
                AND HoatDong = 1
                LIMIT 1
                ",
                's',
                [$maNguoiTiepNhan]
            );

            if (!$nguoiTiepNhan) {
                throw new Exception(
                    'Người tiếp nhận không tồn tại, không hoạt động hoặc không phải Quản lý kho.'
                );
            }

            if ($ngayGiaoDuKien === '') {
                throw new Exception('Vui lòng chọn ngày giao dự kiến.');
            }

            $ngayHopLe = DateTime::createFromFormat(
                'Y-m-d',
                $ngayGiaoDuKien
            );

            if (
                !$ngayHopLe ||
                $ngayHopLe->format('Y-m-d') !== $ngayGiaoDuKien
            ) {
                throw new Exception('Ngày giao dự kiến không hợp lệ.');
            }

            if ($thongTinGiaoNhan === '') {
                throw new Exception('Vui lòng nhập thông tin giao nhận.');
            }

            if (mb_strlen($ghiChu, 'UTF-8') > 500) {
                throw new Exception('Ghi chú không được vượt quá 500 ký tự.');
            }

            if (mb_strlen($thongTinGiaoNhan, 'UTF-8') > 500) {
                throw new Exception(
                    'Thông tin giao nhận không được vượt quá 500 ký tự.'
                );
            }

            $this->conn->begin_transaction();
            $daBatDauGiaoDich = true;

            // Khóa đơn hàng để tránh lập trùng yêu cầu
            $donHang = $this->layMotDong(
                "
                SELECT maDon, ngayDat, trangThai
                FROM DonHangKhachHang
                WHERE maDon = ?
                FOR UPDATE
                ",
                's',
                [$maDon]
            );

            if (!$donHang) {
                throw new Exception('Không tìm thấy đơn hàng.');
            }

            if (
                $donHang['trangThai'] === 'Hoàn thành' ||
                $donHang['trangThai'] === 'Đã hủy'
            ) {
                throw new Exception(
                    'Đơn hàng không còn đủ điều kiện lập yêu cầu.'
                );
            }

            // Kiểm tra ngày giao dự kiến
            $ngayDat = date('Y-m-d', strtotime($donHang['ngayDat']));

            if ($ngayGiaoDuKien < $ngayDat) {
                throw new Exception(
                    'Ngày giao dự kiến không được trước ngày đặt hàng.'
                );
            }

            // Kiểm tra đơn hàng đã có phiếu còn hiệu lực chưa
            $phieuTonTai = $this->layMotDong(
                "
                SELECT maPhieu
                FROM PhieuYeuCauXuatThanhPham
                WHERE maDon = ?
                AND trangThai <> 'Đã hủy'
                LIMIT 1
                ",
                's',
                [$maDon]
            );

            if ($phieuTonTai) {
                throw new Exception(
                    'Đơn hàng đã có yêu cầu xuất thành phẩm còn hiệu lực.'
                );
            }

            // Kiểm tra sản phẩm
            $this->kiemTraChiTiet($maDon, $chiTiet);

            // Khóa tạo mã phiếu
            $lock = $this->layMotDong(
                "SELECT GET_LOCK('lock_ma_ycxtp', 10) AS ketQua"
            );

            if (!$lock || (int)$lock['ketQua'] !== 1) {
                throw new Exception(
                    'Không thể tạo mã phiếu. Vui lòng thử lại.'
                );
            }

            $daLayKhoa = true;

            $maPhieu = $this->taoMaPhieu();

            // Lưu phiếu yêu cầu
            // Người lập: Bộ phận bán hàng
            // Người tiếp nhận: Quản lý kho
            $sqlPhieu = "
                INSERT INTO PhieuYeuCauXuatThanhPham (
                    maPhieu,
                    maDon,
                    ngayGiaoDuKien,
                    thongTinGiaoNhan,
                    maNguoiLap,
                    maNguoiTiepNhan,
                    trangThai,
                    ghiChu
                )
                VALUES (?, ?, ?, ?, ?, ?, 'Chờ xử lý', ?)
            ";

            $this->chayTruyVan(
                $sqlPhieu,
                'sssssss',
                [
                    $maPhieu,
                    $maDon,
                    $ngayGiaoDuKien,
                    $thongTinGiaoNhan,
                    $maNguoiLap,
                    $maNguoiTiepNhan,
                    $ghiChu
                ]
            )->close();

            // Lưu chi tiết phiếu
            foreach ($chiTiet as $dong) {
                $maBienThe = $dong['maBienThe'];
                $soLuong = $dong['soLuongYeuCau'];
                $ghiChuDong = $dong['ghiChu'] ?? null;

                $sqlChiTiet = "
                    INSERT INTO ChiTietYeuCauXuatThanhPham (
                        maPhieu,
                        maBienThe,
                        soLuongYeuCau,
                        ghiChu
                    )
                    VALUES (?, ?, ?, ?)
                ";

                $this->chayTruyVan(
                    $sqlChiTiet,
                    'ssds',
                    [
                        $maPhieu,
                        $maBienThe,
                        $soLuong,
                        $ghiChuDong
                    ]
                )->close();
            }

            $this->conn->commit();
            $daBatDauGiaoDich = false;

            return [
                'thanhCong' => true,
                'maPhieu' => $maPhieu,
                'thongBao' => 'Lập yêu cầu xuất thành phẩm thành công.'
            ];
        } catch (Throwable $e) {

            if ($daBatDauGiaoDich) {
                $this->conn->rollback();
            }

            return [
                'thanhCong' => false,
                'maPhieu' => '',
                'thongBao' => $e->getMessage()
            ];
        } finally {

            if ($daLayKhoa) {
                try {
                    $this->layMotDong(
                        "SELECT RELEASE_LOCK('lock_ma_ycxtp') AS ketQua"
                    );
                } catch (Throwable $e) {
                    // Không làm thay đổi kết quả xử lý phiếu
                }
            }
        }
    }

    // ==========================================
    // 7. DANH SÁCH PHIẾU YÊU CẦU
    // ==========================================

    public function layDanhSachPhieu($tuKhoa = '')
    {
        $sql = "
            SELECT
                p.maPhieu,
                p.maDon,
                p.ngayLap,
                p.ngayGiaoDuKien,
                p.thongTinGiaoNhan,

                p.maNguoiLap,
                nd1.HoTen AS tenNguoiLap,

                p.maNguoiTiepNhan,
                nd2.HoTen AS tenNguoiTiepNhan,

                p.trangThai,
                p.ghiChu,
                d.thongTinKhachHang

            FROM PhieuYeuCauXuatThanhPham p

            INNER JOIN DonHangKhachHang d
                ON p.maDon = d.maDon

            LEFT JOIN NguoiDung nd1
                ON p.maNguoiLap = nd1.MaNguoiDung

            LEFT JOIN NguoiDung nd2
                ON p.maNguoiTiepNhan = nd2.MaNguoiDung

            WHERE 1 = 1
        ";

        $params = [];
        $types = '';

        if ($tuKhoa !== '') {
            $sql .= "
                AND (
                    p.maPhieu LIKE ?
                    OR p.maDon LIKE ?
                    OR nd1.HoTen LIKE ?
                    OR nd2.HoTen LIKE ?
                )
            ";

            $tuKhoaTim = '%' . $tuKhoa . '%';

            $params[] = $tuKhoaTim;
            $params[] = $tuKhoaTim;
            $params[] = $tuKhoaTim;
            $params[] = $tuKhoaTim;

            $types = 'ssss';
        }

        $sql .= " ORDER BY p.ngayLap DESC";

        return $this->layNhieuDong($sql, $types, $params);
    }

    // ==========================================
    // 8. CHI TIẾT PHIẾU YÊU CẦU
    // ==========================================

    public function layChiTietYeuCau($maPhieu)
    {
        $phieu = $this->layMotDong(
            "
            SELECT
                p.*,
                nd1.HoTen AS tenNguoiLap,
                nd2.HoTen AS tenNguoiTiepNhan,
                d.thongTinKhachHang,
                d.ngayDat,
                d.thongTinGiaoHang

            FROM PhieuYeuCauXuatThanhPham p

            INNER JOIN DonHangKhachHang d
                ON p.maDon = d.maDon

            LEFT JOIN NguoiDung nd1
                ON p.maNguoiLap = nd1.MaNguoiDung

            LEFT JOIN NguoiDung nd2
                ON p.maNguoiTiepNhan = nd2.MaNguoiDung

            WHERE p.maPhieu = ?
            ",
            's',
            [$maPhieu]
        );

        if (!$phieu) {
            return null;
        }

        $phieu['chiTiet'] = $this->layNhieuDong(
            "
            SELECT
                ct.maPhieu,
                ct.maBienThe,
                ct.soLuongYeuCau,
                ct.ghiChu,
                bt.maHangHoa,
                bt.mauSac,
                bt.kichThuoc,
                h.MaHang,
                h.TenHang,
                h.DanhMuc,
                dm.tenDanhMuc,
                h.DonViTinh

            FROM ChiTietYeuCauXuatThanhPham ct

            INNER JOIN BienTheHangHoa bt
                ON ct.maBienThe = bt.maBienThe

            INNER JOIN HangHoa h
                ON bt.maHangHoa = h.MaHang

            LEFT JOIN DanhMucHangHoa dm
                ON h.maDanhMuc = dm.maDanhMuc

            WHERE ct.maPhieu = ?
            ",
            's',
            [$maPhieu]
        );

        return $phieu;
    }

    // ==========================================
    // 9. SỬA YÊU CẦU XUẤT THÀNH PHẨM
    // ==========================================

    public function suaYeuCauXuatThanhPham($maPhieu, $duLieu)
    {
        $daBatDauGiaoDich = false;

        try {
            $ngayGiaoDuKien = trim($duLieu['ngayGiaoDuKien'] ?? '');
            $thongTinGiaoNhan = trim($duLieu['thongTinGiaoNhan'] ?? '');
            $ghiChu = trim($duLieu['ghiChu'] ?? '');
            $chiTiet = $duLieu['chiTiet'] ?? [];

            $this->conn->begin_transaction();
            $daBatDauGiaoDich = true;

            $phieu = $this->layMotDong(
                "
                SELECT maPhieu, maDon, trangThai, ngayLap
                FROM PhieuYeuCauXuatThanhPham
                WHERE maPhieu = ?
                FOR UPDATE
                ",
                's',
                [$maPhieu]
            );

            if (!$phieu) {
                throw new Exception('Không tìm thấy phiếu yêu cầu.');
            }

            if ($phieu['trangThai'] !== 'Chờ xử lý') {
                throw new Exception(
                    'Yêu cầu đã được tiếp nhận, không thể chỉnh sửa hoặc hủy.'
                );
            }

            if ($ngayGiaoDuKien === '' || $thongTinGiaoNhan === '') {
                throw new Exception(
                    'Vui lòng nhập đầy đủ thông tin giao nhận.'
                );
            }

            $ngayHopLe = DateTime::createFromFormat(
                'Y-m-d',
                $ngayGiaoDuKien
            );

            if (
                !$ngayHopLe ||
                $ngayHopLe->format('Y-m-d') !== $ngayGiaoDuKien
            ) {
                throw new Exception('Ngày giao dự kiến không hợp lệ.');
            }

            if (mb_strlen($thongTinGiaoNhan, 'UTF-8') > 500) {
                throw new Exception(
                    'Thông tin giao nhận không được vượt quá 500 ký tự.'
                );
            }

            if (mb_strlen($ghiChu, 'UTF-8') > 500) {
                throw new Exception('Ghi chú không được vượt quá 500 ký tự.');
            }

            $ngayLap = date('Y-m-d', strtotime($phieu['ngayLap']));

            if ($ngayGiaoDuKien < $ngayLap) {
                throw new Exception(
                    'Ngày giao dự kiến không được trước ngày lập phiếu.'
                );
            }

            $this->kiemTraChiTiet($phieu['maDon'], $chiTiet);

            $this->chayTruyVan(
                "
                UPDATE PhieuYeuCauXuatThanhPham
                SET
                    ngayGiaoDuKien = ?,
                    thongTinGiaoNhan = ?,
                    ghiChu = ?
                WHERE maPhieu = ?
                AND trangThai = 'Chờ xử lý'
                ",
                'ssss',
                [
                    $ngayGiaoDuKien,
                    $thongTinGiaoNhan,
                    $ghiChu,
                    $maPhieu
                ]
            )->close();

            $this->chayTruyVan(
                "
                DELETE FROM ChiTietYeuCauXuatThanhPham
                WHERE maPhieu = ?
                ",
                's',
                [$maPhieu]
            )->close();

            foreach ($chiTiet as $dong) {
                $this->chayTruyVan(
                    "
                    INSERT INTO ChiTietYeuCauXuatThanhPham (
                        maPhieu,
                        maBienThe,
                        soLuongYeuCau,
                        ghiChu
                    )
                    VALUES (?, ?, ?, ?)
                    ",
                    'ssds',
                    [
                        $maPhieu,
                        $dong['maBienThe'],
                        $dong['soLuongYeuCau'],
                        $dong['ghiChu'] ?? null
                    ]
                )->close();
            }

            $this->conn->commit();
            $daBatDauGiaoDich = false;

            return [
                'thanhCong' => true,
                'thongBao' => 'Cập nhật yêu cầu xuất thành phẩm thành công.'
            ];
        } catch (Throwable $e) {

            if ($daBatDauGiaoDich) {
                $this->conn->rollback();
            }

            return [
                'thanhCong' => false,
                'thongBao' => $e->getMessage()
            ];
        }
    }

    // ==========================================
    // 10. HỦY YÊU CẦU XUẤT THÀNH PHẨM
    // ==========================================

    public function huyYeuCauXuatThanhPham($maPhieu)
    {
        $daBatDauGiaoDich = false;

        try {
            $this->conn->begin_transaction();
            $daBatDauGiaoDich = true;

            $phieu = $this->layMotDong(
                "
                SELECT maPhieu, trangThai
                FROM PhieuYeuCauXuatThanhPham
                WHERE maPhieu = ?
                FOR UPDATE
                ",
                's',
                [$maPhieu]
            );

            if (!$phieu) {
                throw new Exception('Không tìm thấy phiếu yêu cầu.');
            }

            if ($phieu['trangThai'] !== 'Chờ xử lý') {
                throw new Exception(
                    'Yêu cầu đã được tiếp nhận, không thể chỉnh sửa hoặc hủy.'
                );
            }

            $this->chayTruyVan(
                "
                UPDATE PhieuYeuCauXuatThanhPham
                SET trangThai = 'Đã hủy'
                WHERE maPhieu = ?
                AND trangThai = 'Chờ xử lý'
                ",
                's',
                [$maPhieu]
            )->close();

            $this->conn->commit();
            $daBatDauGiaoDich = false;

            return [
                'thanhCong' => true,
                'thongBao' => 'Hủy yêu cầu xuất thành phẩm thành công.'
            ];
        } catch (Throwable $e) {

            if ($daBatDauGiaoDich) {
                $this->conn->rollback();
            }

            return [
                'thanhCong' => false,
                'thongBao' => $e->getMessage()
            ];
        }
    }
}
