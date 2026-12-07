<?php

/** UC Lập biên bản xử lý hàng lỗi / hoàn trả (Quản lý kho). Phê duyệt nằm ở clsPheDuyetBienBan.php. */
require_once __DIR__ . '/TruyVan.php';

class BienBanHang
{
    public const PHUONG_AN = [
        'SUA_CHUA' => 'Sửa chữa',
        'TAI_CHE' => 'Tái chế',
        'TRA_NCC' => 'Trả nhà cung cấp',
        'THANH_LY' => 'Thanh lý',
        'TIEU_HUY' => 'Tiêu hủy',
    ];

    public static function khoLoi(mysqli $db): array
    {
        return TruyVan::query($db, "SELECT t.maKho, t.maBienThe, t.soLuongTon,
                k.TenKho, hh.MaHang, hh.TenHang, COALESCE(dm.tenDanhMuc, hh.DanhMuc) AS DanhMuc,
                hh.DonViTinh, bt.mauSac, bt.kichThuoc,
                CASE WHEN lh.tenloaihang = 'Thành phẩm' THEN 'Thành phẩm' ELSE 'Nguyên phụ liệu' END AS LoaiHang,
                (SELECT ct.tinhTrangHangHoa FROM chitietphieukiemke ct
                 JOIN phieukiemke pk ON pk.maPhieuKiemKe = ct.maPhieuKiemKe
                 WHERE ct.maBienThe = t.maBienThe AND pk.maKho = t.maKho
                   AND ct.tinhTrangHangHoa IS NOT NULL AND ct.tinhTrangHangHoa <> ''
                 ORDER BY ct.thoiDiemChotTon DESC LIMIT 1) AS TinhTrang,
                (SELECT CONCAT('Phiếu ', p.MaPhieu, ': ', ct.SoLuongDat, ' đạt / ', ct.SoLuongKhongDat, ' không đạt')
                 FROM chitietyeucaukiemdinh ct JOIN phieuyeucaukiemdinh p ON p.MaPhieu = ct.MaYCKD
                 WHERE ct.MaHang = hh.MaHang AND p.TrangThai = 'Hoàn tất kiểm định'
                 ORDER BY p.NgayHoanTat DESC, ct.MaCTKD DESC LIMIT 1) AS KetQuaKD,
                (SELECT GROUP_CONCAT(DISTINCT v.maViTri ORDER BY v.maViTri SEPARATOR ', ')
                 FROM vitribienthe vb JOIN vitrikho v ON v.maViTri = vb.maViTri
                 WHERE vb.maBienThe = t.maBienThe AND v.maKho = t.maKho) AS ViTri
            FROM tonkho t JOIN kho k ON k.MaKho = t.maKho
            JOIN bienthehanghoa bt ON bt.maBienThe = t.maBienThe
            JOIN hanghoa hh ON hh.MaHang = bt.maHangHoa
            LEFT JOIN danhmuchanghoa dm ON dm.maDanhMuc = hh.maDanhMuc
            LEFT JOIN loaihang lh ON lh.id_loaihang = dm.maloaihang
            WHERE k.LoaiKho = 'Hàng lỗi' AND k.TrangThai IN ('HOAT_DONG', 'Hoạt động')
              AND t.soLuongTon > 0 ORDER BY k.TenKho, hh.TenHang, t.maBienThe")->fetchAll();
    }

    /** Biên bản do mình lập + hồ sơ hoàn trả đang chờ lập biên bản (chưa gửi kiểm định). */
    public static function danhSach(mysqli $db, string $nguoiLap): array
    {
        return TruyVan::query($db, "SELECT bb.*, kd.MaPhieu AS MaPhieuKD, kd.TrangThai AS TrangThaiKD,
            (SELECT SUM(ct.SoLuongDat) FROM chitietyeucaukiemdinh ct
             WHERE ct.MaYCKD = kd.MaPhieu AND kd.TrangThai = 'Hoàn tất kiểm định') AS SoLuongDatKD,
            (SELECT SUM(ct.SoLuongKhongDat) FROM chitietyeucaukiemdinh ct
             WHERE ct.MaYCKD = kd.MaPhieu AND kd.TrangThai = 'Hoàn tất kiểm định') AS SoLuongKhongDatKD
            FROM bienbanhanghoantra bb
            LEFT JOIN phieuyeucaukiemdinh kd ON kd.MaPhieu = (
                SELECT p.MaPhieu FROM phieuyeucaukiemdinh p WHERE p.MaBBHoanTra = bb.MaBienBan
                ORDER BY p.NgayLap DESC, p.MaPhieu DESC LIMIT 1
            )
            WHERE bb.MaNguoiLap = ? OR (bb.LoaiBienBan = 'HOAN_TRA' AND bb.TrangThai = 'CHO_XU_LY'
                 AND NOT EXISTS (SELECT 1 FROM phieuyeucaukiemdinh p WHERE p.MaBBHoanTra = bb.MaBienBan))
            ORDER BY bb.NgayLap DESC, bb.MaBienBan DESC", [$nguoiLap])->fetchAll();
    }

    public static function ketQuaKiemDinh(mysqli $db, string $id, string $maPhieu): array
    {
        $rows = TruyVan::query($db, "SELECT ct.MaCTHoanTra, ct.SoLuongDat, ct.SoLuongKhongDat
            FROM chitietyeucaukiemdinh ct
            JOIN phieuyeucaukiemdinh p ON p.MaPhieu = ct.MaYCKD
            WHERE p.MaBBHoanTra = ? AND p.MaPhieu = ? AND p.TrangThai = 'Hoàn tất kiểm định'",
            [$id, $maPhieu])->fetchAll();
        return array_column($rows, null, 'MaCTHoanTra');
    }

    public static function chiTiet(mysqli $db, string $id, bool $lock = false): array
    {
        return TruyVan::query($db, 'SELECT ct.*, hh.TenHang, hh.DanhMuc, hh.DonViTinh,
                COALESCE(hh.MaBoTieuChi, dm.MaBoTieuChi) AS MaBoTieuChi
            FROM chitiethanghoantra ct JOIN hanghoa hh ON hh.MaHang = ct.MaHang
            LEFT JOIN danhmuchanghoa dm ON dm.maDanhMuc = hh.maDanhMuc
            WHERE ct.MaBienBan = ? ORDER BY ct.MaCTHoanTra' . ($lock ? ' FOR UPDATE' : ''), [$id])->fetchAll();
    }

    public static function nguoiDung(mysqli $db, string $id)
    {
        return TruyVan::query($db,
            "SELECT MaNguoiDung, HoTen, VaiTro FROM nguoidung
             WHERE MaNguoiDung = ? AND HoatDong = 1 AND VaiTro = 'QUAN_LY_KHO'", [$id])->fetch();
    }

    public static function kiemDinhVien(mysqli $db): array
    {
        return TruyVan::query($db, "SELECT MaNguoiDung, HoTen FROM nguoidung
            WHERE VaiTro = 'KIEM_DINH' AND HoatDong = 1 ORDER BY HoTen")->fetchAll();
    }

    private static function taoKiemDinh(mysqli $db, string $id, string $nguoiLap, string $nv, string $ghiChu): void
    {
        $assignee = TruyVan::query($db, "SELECT MaNguoiDung FROM nguoidung
            WHERE MaNguoiDung = ? AND VaiTro = 'KIEM_DINH' AND HoatDong = 1", [$nv])->fetch();
        if (!$assignee) {
            throw new DomainException('Chọn nhân viên kiểm định đang hoạt động.');
        }
        $rows = self::chiTiet($db, $id, true);
        if (!$rows) {
            throw new DomainException('Hồ sơ hoàn trả chưa có hàng hóa.');
        }
        $maPhieu = TruyVan::maTiepTheo($db, 'phieuyeucaukiemdinh', 'MaPhieu', 'YCKD');
        TruyVan::query($db, "INSERT INTO phieuyeucaukiemdinh
            (MaPhieu, NguoiGui, NguoiThucHien, MaBBHoanTra, MucDichKD, GhiChu)
            VALUES (?, ?, ?, ?, 'Kiểm tra hàng hoàn trả', ?)", [$maPhieu, $nguoiLap, $nv, $id, $ghiChu]);
        foreach ($rows as $row) {
            if ((int) $row['SoLuong'] <= 0) {
                throw new DomainException('Số lượng hoàn trả phải lớn hơn 0: ' . $row['MaHang']);
            }
            TruyVan::query($db, 'INSERT INTO chitietyeucaukiemdinh
                (MaYCKD, MaHang, MaCTHoanTra, SoLuongYeuCauKiemDinh) VALUES (?, ?, ?, ?)',
                [$maPhieu, $row['MaHang'], $row['MaCTHoanTra'], (int) $row['SoLuong']]);
            $maCT = TruyVan::query($db, 'SELECT LAST_INSERT_ID() AS id')->fetch()['id'];
            // Tiêu chí lấy theo bộ tiêu chí của hàng/danh mục; nếu bộ chưa có tiêu chí thì theo tên danh mục.
            $bo = (string) ($row['MaBoTieuChi'] ?? '');
            TruyVan::query($db, 'INSERT INTO tieuchiyeucaukiemdinh
                (MaCTKD, MaTieuChi, TenTieuChi, YeuCau, ThuTu)
                SELECT ?, MaTieuChi, TenTieuChi, YeuCau, ThuTu FROM tieuchikiemdinh
                WHERE MaBoTieuChi = ?
                   OR (DanhMuc = ? AND NOT EXISTS (SELECT 1 FROM tieuchikiemdinh t2 WHERE t2.MaBoTieuChi = ?))',
                [$maCT, $bo, $row['DanhMuc'], $bo]);
        }
    }

    public static function luu(mysqli $db, string $nguoiLap, string $id, string $loai, string $action, array $input): string
    {
        if (!in_array($loai, ['HANG_LOI', 'HOAN_TRA'], true) || !in_array($action, ['save', 'send', 'cancel'], true)) {
            throw new DomainException('Thao tác không hợp lệ.');
        }
        $hangLoi = $loai === 'HANG_LOI';
        $xacNhan = ($input['xacNhan'] ?? '') === '1';
        $ghiChu = is_string($input['ghiChu'] ?? null) ? trim($input['ghiChu']) : '';
        if (mb_strlen($ghiChu) > 300) {
            throw new DomainException('Ghi chú tối đa 300 ký tự.');
        }
        $db->begin_transaction();
        try {
            if ($id !== '') {
                $bb = TruyVan::query($db,
                    'SELECT * FROM bienbanhanghoantra WHERE MaBienBan = ? FOR UPDATE', [$id])->fetch();
                $nhapCuaToi = $bb && $bb['TrangThai'] === 'NHAP' && $bb['MaNguoiLap'] === $nguoiLap;
                $choXuLy = !$hangLoi && $bb && $bb['TrangThai'] === 'CHO_XU_LY' && $action !== 'cancel';
                if (!$bb || $bb['LoaiBienBan'] !== $loai || (!$nhapCuaToi && !$choXuLy)) {
                    throw new DomainException('Biên bản đã được xử lý hoặc bạn không có quyền sửa.');
                }
                if (!$hangLoi && TruyVan::query($db,
                    'SELECT MaPhieu FROM phieuyeucaukiemdinh WHERE MaBBHoanTra = ? FOR UPDATE', [$id])->fetch()) {
                    throw new DomainException('Hồ sơ đã được gửi kiểm định.');
                }
            } elseif ($action === 'cancel') {
                throw new DomainException('Chọn biên bản cần hủy.');
            } else {
                // Lập mới: BBHL... (hàng lỗi) hoặc BBHT... (hoàn trả).
                $id = TruyVan::maTiepTheo($db, 'bienbanhanghoantra', 'MaBienBan', $hangLoi ? 'BBHL' : 'BBHT');
                TruyVan::query($db, "INSERT INTO bienbanhanghoantra
                    (MaBienBan, MoTa, LoaiBienBan, TrangThai, MaNguoiLap, NgayLap, NgayHoanTra)
                    VALUES (?, ?, ?, 'NHAP', ?, CURRENT_TIMESTAMP, IF(? = 'HOAN_TRA', CURDATE(), NULL))",
                    [$id, $hangLoi ? 'Đề xuất xử lý hàng lỗi' : '', $loai, $nguoiLap, $loai]);
            }

            if ($action === 'cancel') {
                // Chỉ hủy được bản nháp -> trạng thái Đã hủy (cả hàng lỗi và hoàn trả).
                $state = 'DA_HUY';
            } else {
                $state = 'NHAP';
                if ($hangLoi) {
                    self::luuHangLoi($db, $id, $input['rows'] ?? [], $action === 'send');
                    if ($action === 'send') {
                        $state = 'CHO_PHE_DUYET';
                    }
                } else {
                    // Hoàn trả: lưu thông tin hồ sơ + danh sách hàng hoàn trả.
                    self::luuHoanTra($db, $id, $input, $action === 'send');
                }
                if (!$hangLoi && $action === 'send') {
                    if (!$xacNhan) {
                        throw new DomainException('Vui lòng xác nhận lý do hoàn trả.');
                    }
                    self::taoKiemDinh($db, $id, $nguoiLap, is_string($input['kiemDinhVien'] ?? null) ? $input['kiemDinhVien'] : '', $ghiChu);
                    $state = 'CHO_KIEM_DINH';
                }
            }

            TruyVan::query($db, "UPDATE bienbanhanghoantra SET TrangThai = ?, MaNguoiLap = ?,
                NgayLap = CASE WHEN ? IS NULL THEN NULL ELSE COALESCE(NgayLap, CURRENT_TIMESTAMP) END,
                NgayGui = CASE WHEN ? = 'send' THEN CURRENT_TIMESTAMP ELSE NULL END,
                XacNhanLyDo = ?, GhiChu = ? WHERE MaBienBan = ?",
                [$state, $nguoiLap, $nguoiLap, $action, $xacNhan ? '1' : '0', $ghiChu, $id]);
            $db->commit();
            return $id;
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /** Biến thể hàng thành phẩm đang hoạt động (gợi ý khi nhập hàng hoàn trả). */
    public static function bienTheThanhPham(mysqli $db): array
    {
        return TruyVan::query($db, "SELECT bt.maBienThe, hh.MaHang, hh.TenHang, hh.DonViTinh, bt.mauSac, bt.kichThuoc
            FROM bienthehanghoa bt
            JOIN hanghoa hh ON hh.MaHang = bt.maHangHoa
            JOIN danhmuchanghoa dm ON dm.maDanhMuc = hh.maDanhMuc
            JOIN loaihang lh ON lh.id_loaihang = dm.maloaihang
            WHERE bt.trangThai IN ('HOAT_DONG', 'Hoạt động')
              AND (hh.trangThai IS NULL OR hh.trangThai IN ('HOAT_DONG', 'Hoạt động'))
              AND lh.tenloaihang = 'Thành phẩm'
            ORDER BY hh.TenHang, bt.maBienThe")->fetchAll();
    }

    /**
     * Đơn hàng của khách (bảng donhangkhachhang) kèm các dòng hàng đã mua (chitietdonhangkhachhang).
     * @return array maDon => ['maDon','ngayDat','khachHang','trangThai','hang' => [maBienThe => [...]]]
     */
    public static function donHang(mysqli $db, ?string $maDon = null): array
    {
        $where = $maDon === null ? '' : ' WHERE d.maDon = ?';
        $params = $maDon === null ? [] : [$maDon];
        $don = [];
        foreach (TruyVan::query($db, 'SELECT d.maDon, d.ngayDat, d.thongTinKhachHang AS khachHang, d.trangThai
                FROM donhangkhachhang d' . $where . ' ORDER BY d.ngayDat DESC, d.maDon DESC', $params)->fetchAll() as $r) {
            $don[$r['maDon']] = $r + ['hang' => []];
        }
        if (!$don) {
            return [];
        }
        $in = implode(',', array_fill(0, count($don), '?'));
        foreach (TruyVan::query($db, "SELECT ct.maDon, ct.maBienThe, ct.soLuong, hh.MaHang, hh.TenHang, hh.DonViTinh,
                    bt.mauSac, bt.kichThuoc
                FROM chitietdonhangkhachhang ct
                JOIN bienthehanghoa bt ON bt.maBienThe = ct.maBienThe
                JOIN hanghoa hh ON hh.MaHang = bt.maHangHoa
                WHERE ct.maDon IN ($in) ORDER BY hh.TenHang, ct.maBienThe", array_keys($don))->fetchAll() as $r) {
            $don[$r['maDon']]['hang'][$r['maBienThe']] = $r;
        }
        return $don;
    }

    /**
     * Lưu thông tin hồ sơ hoàn trả (đơn hàng, khách hàng, lý do) và các dòng hàng.
     * Ngày hoàn trả không nhập tay: tự lấy ngày lập biên bản (giữ nguyên nếu đã có).
     * Khi gửi kiểm định ($gui) thì mọi thông tin là bắt buộc.
     */
    private static function luuHoanTra(mysqli $db, string $id, array $input, bool $gui): void
    {
        $text = static fn($key) => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        $maDon = $text('maDonHang');
        $lyDo = $text('lyDoHoanTra');
        if (mb_strlen($lyDo) > 200) {
            throw new DomainException('Lý do hoàn trả tối đa 200 ký tự.');
        }
        // Đơn hàng phải chọn từ bảng donhangkhachhang; khách hàng lấy theo đơn (không nhập tay).
        $don = null;
        $khach = '';
        if ($maDon !== '') {
            $don = self::donHang($db, $maDon)[$maDon] ?? null;
            if (!$don) {
                throw new DomainException("Không tìm thấy đơn hàng \"$maDon\". Chọn đơn hàng trong danh sách.");
            }
            $khach = mb_substr($don['khachHang'], 0, 100);
        }
        if ($gui && ($maDon === '' || $lyDo === '')) {
            throw new DomainException('Chọn đơn hàng và nhập lý do hoàn trả trước khi gửi kiểm định.');
        }
        TruyVan::query($db, 'UPDATE bienbanhanghoantra SET MaDonHang = ?, KhachHang = ?,
            NgayHoanTra = COALESCE(NgayHoanTra, CURDATE()), MoTa = ?
            WHERE MaBienBan = ?', [$maDon ?: null, $khach ?: null, $lyDo, $id]);

        TruyVan::query($db, 'DELETE FROM chitiethanghoantra WHERE MaBienBan = ?', [$id]);
        $seen = [];
        $rows = is_array($input['ht'] ?? null) ? $input['ht'] : [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $ma = trim(is_string($row['bienThe'] ?? null) ? $row['bienThe'] : '');
            $qty = trim(is_string($row['sl'] ?? null) ? $row['sl'] : '');
            $note = trim(is_string($row['ghiChu'] ?? null) ? $row['ghiChu'] : '');
            if ($ma === '' && $qty === '') {
                continue; // dòng trống
            }
            // Nhận mã biến thể; hồ sơ cũ chưa có biến thể thì nhận mã hàng.
            $hang = TruyVan::query($db, 'SELECT bt.maBienThe, hh.MaHang, hh.DonViTinh FROM bienthehanghoa bt
                JOIN hanghoa hh ON hh.MaHang = bt.maHangHoa WHERE bt.maBienThe = ?', [$ma])->fetch()
                ?: TruyVan::query($db, 'SELECT NULL AS maBienThe, MaHang, DonViTinh FROM hanghoa WHERE MaHang = ?', [$ma])->fetch();
            if (!$hang) {
                throw new DomainException("Không tìm thấy hàng hóa \"$ma\". Chọn hàng trong danh sách gợi ý.");
            }
            $key = $hang['maBienThe'] ?? $hang['MaHang'];
            if (isset($seen[$key])) {
                throw new DomainException("$key bị chọn trùng.");
            }
            $seen[$key] = true;
            // Số lượng hàng hóa là số nguyên (CSDL chung dùng kiểu INT).
            if (!preg_match('/^\d{1,9}$/D', $qty) || (int) $qty <= 0) {
                throw new DomainException("$key: Số lượng hoàn trả phải là số nguyên lớn hơn 0.");
            }
            $qty = (string) (int) $qty;
            // Hàng hoàn trả phải thuộc đơn hàng đã chọn và không vượt số lượng khách đã mua.
            if ($don) {
                $daMua = $don['hang'][$hang['maBienThe'] ?? ''] ?? null;
                if (!$daMua) {
                    throw new DomainException("$key không có trong đơn hàng $maDon.");
                }
                if ((int) $qty > (int) $daMua['soLuong']) {
                    throw new DomainException("$key: Số lượng hoàn trả vượt số lượng đã mua trong đơn ({$daMua['soLuong']}).");
                }
            }
            if (mb_strlen($note) > 300) {
                throw new DomainException("$key: Ghi chú tối đa 300 ký tự.");
            }
            TruyVan::query($db, 'INSERT INTO chitiethanghoantra (MaBienBan, MaHang, SoLuong, MaBienThe, GhiChu)
                VALUES (?, ?, ?, ?, ?)', [$id, $hang['MaHang'], $qty, $hang['maBienThe'], $note]);
        }
        if ($gui && !$seen) {
            throw new DomainException('Đơn hàng chưa có hàng hóa để hoàn trả.');
        }
    }

    private static function luuHangLoi(mysqli $db, string $id, array $rows, bool $gui): void
    {
        TruyVan::query($db, 'DELETE FROM chitiethanghoantra WHERE MaBienBan = ?', [$id]);
        ksort($rows);
        $count = 0;
        foreach ($rows as $key => $row) {
            if (!is_array($row) || ($row['chon'] ?? '') !== '1') {
                continue;
            }
            $parts = explode(':', (string) $key, 2);
            if (count($parts) !== 2) {
                throw new DomainException('Mã dòng hàng không hợp lệ.');
            }
            [$kho, $bt] = $parts;
            $qty = trim(is_string($row['sl'] ?? null) ? $row['sl'] : '');
            $pa = is_string($row['phuongAn'] ?? null) ? $row['phuongAn'] : '';
            $lyDo = trim(is_string($row['lyDo'] ?? null) ? $row['lyDo'] : '');
            $note = trim(is_string($row['ghiChu'] ?? null) ? $row['ghiChu'] : '');
            if (!preg_match('/^\d{1,9}$/D', $qty) || (int) $qty <= 0
                || !isset(self::PHUONG_AN[$pa]) || $lyDo === '' || mb_strlen($lyDo) > 200 || mb_strlen($note) > 300) {
                throw new DomainException("$bt: Kiểm tra số lượng (số nguyên lớn hơn 0), phương án, lý do (tối đa 200 ký tự) và ghi chú (tối đa 300 ký tự).");
            }
            $stock = TruyVan::query($db, "SELECT t.soLuongTon, bt.maHangHoa, hh.DonViTinh
                FROM tonkho t JOIN kho k ON k.MaKho = t.maKho JOIN bienthehanghoa bt ON bt.maBienThe = t.maBienThe
                JOIN hanghoa hh ON hh.MaHang = bt.maHangHoa
                WHERE t.maKho = ? AND t.maBienThe = ? AND k.LoaiKho = 'Hàng lỗi'
                  AND k.TrangThai IN ('HOAT_DONG', 'Hoạt động') FOR UPDATE", [$kho, $bt])->fetch();
            $qty = (string) (int) $qty;
            if (!$stock || (int) $qty > (int) $stock['soLuongTon']) {
                throw new DomainException("$bt: Số lượng xử lý vượt tồn kho hoặc hàng không còn trong kho lỗi.");
            }
            TruyVan::query($db, 'INSERT INTO chitiethanghoantra
                (MaBienBan, MaHang, SoLuong, MaKho, MaBienThe, PhuongAn, LyDoXuLy, GhiChu) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$id, $stock['maHangHoa'], $qty, $kho, $bt, $pa, $lyDo, $note]);
            $count++;
        }
        if ($gui && !$count) {
            throw new DomainException('Chọn ít nhất một dòng hàng cần xử lý.');
        }
    }
}
