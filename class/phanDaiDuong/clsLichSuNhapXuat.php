<?php

require_once __DIR__ . '/TruyVan.php';

/**
 * UC Xem lịch sử phiếu nhập/xuất (Nhân viên kho).
 * Nguồn: phiếu nhập/xuất kho thực tế (phieunhapxuatkho + chitietnhapxuat), nối lệnh điều phối
 * (lenhdieuphoi) để biết nghiệp vụ và chứng từ gốc.
 * Mỗi kho có một nhân viên phụ trách (kho.MaNhanVienKho): nhân viên chỉ xem phiếu của kho mình.
 */
class LichSuNhapXuat
{
    public const LOAI = ['NHAP' => 'Phiếu nhập kho', 'XUAT' => 'Phiếu xuất kho'];

    public const TRANG_THAI = [
        'NHAP' => 'Đang lập',
        'DA_XAC_NHAN' => 'Đã xác nhận',
        'DA_HUY' => 'Đã hủy',
    ];

    private const PHIEU = "SELECT p.maPhieu AS Ma, p.loaiPhieu AS Loai, p.maLenhDP, p.maKho, k.TenKho AS Kho,
            p.ngayLap AS NgayLap, p.trangThai AS TrangThai, p.thoiGianXacNhan, p.ghiChu AS GhiChu,
            nd.HoTen AS NguoiLap, ld.loaiNghiepVu,
            COALESCE(ld.maYCXTP, ld.maYCXNL, ld.maYCCK, ld.maBBHangLoi, ld.maBBHoanTra, ld.maYCNhapTP, ld.maDonNCC) AS ChungTuGoc,
            CASE
                WHEN ld.maYCXTP IS NOT NULL THEN 'Xuất thành phẩm'
                WHEN ld.maYCXNL IS NOT NULL THEN 'Xuất nguyên liệu'
                WHEN ld.maYCCK IS NOT NULL THEN 'Chuyển kho'
                WHEN ld.maBBHangLoi IS NOT NULL THEN 'Xử lý hàng lỗi'
                WHEN ld.maBBHoanTra IS NOT NULL THEN 'Hàng hoàn trả'
                WHEN ld.maYCNhapTP IS NOT NULL THEN 'Nhập thành phẩm'
                WHEN ld.maDonNCC IS NOT NULL THEN 'Nhập từ nhà cung cấp'
                ELSE IF(p.loaiPhieu = 'NHAP', 'Nhập kho', 'Xuất kho')
            END AS NghiepVu
        FROM phieunhapxuatkho p
        JOIN kho k ON k.MaKho = p.maKho
        LEFT JOIN lenhdieuphoi ld ON ld.maLenh = p.maLenhDP
        LEFT JOIN nguoidung nd ON nd.MaNguoiDung = p.maNguoiLap";

    private const HANG = "SELECT ct.maPhieu AS MaPhieu, ct.sttDong, ct.maBienThe, hh.MaHang, hh.TenHang,
            bt.mauSac, bt.kichThuoc, hh.DonViTinh, ct.maViTri, ct.soLuongTheoLenh, ct.soLuongThucTe, ct.ghiChu
        FROM chitietnhapxuat ct
        LEFT JOIN bienthehanghoa bt ON bt.maBienThe = ct.maBienThe
        LEFT JOIN hanghoa hh ON hh.MaHang = bt.maHangHoa";

    public static function nhanVien(mysqli $db, string $id)
    {
        return TruyVan::query($db, "SELECT MaNguoiDung, HoTen FROM nguoidung
            WHERE MaNguoiDung = ? AND VaiTro = 'NHAN_VIEN_KHO' AND HoatDong = 1", [$id])->fetch();
    }

    /** Các kho nhân viên đang phụ trách. */
    public static function kho(mysqli $db, string $maNhanVien): array
    {
        return TruyVan::query($db, 'SELECT MaKho, TenKho, LoaiKho FROM kho
            WHERE MaNhanVienKho = ? ORDER BY TenKho, MaKho', [$maNhanVien])->fetchAll();
    }

    public static function tenTrangThai(?string $trangThai): string
    {
        return self::TRANG_THAI[$trangThai ?? ''] ?? ($trangThai ?: 'Chưa ghi nhận');
    }

    /** Điều kiện "phiếu thuộc kho của tôi" (+ kho đang lọc nếu có). */
    private static function dieuKienKho(array $khoCuaToi, string $khoLoc, array &$params): string
    {
        $dsKho = $khoLoc !== '' ? [$khoLoc] : $khoCuaToi;
        array_push($params, ...$dsKho);
        return 'p.maKho IN (' . implode(',', array_fill(0, count($dsKho), '?')) . ')';
    }

    public static function danhSach(mysqli $db, array $loc, array $khoCuaToi): array
    {
        if (!$khoCuaToi) {
            return [];
        }
        $params = [];
        $where = [self::dieuKienKho($khoCuaToi, $loc['kho'], $params)];
        if ($loc['loai'] !== '') {
            $where[] = 'p.loaiPhieu = ?';
            $params[] = $loc['loai'];
        }
        if (($loc['trangThai'] ?? '') !== '') {
            $where[] = 'p.trangThai = ?';
            $params[] = $loc['trangThai'];
        }
        if ($loc['ma'] !== '') {
            // Tìm theo mã phiếu, mã lệnh điều phối hoặc mã chứng từ gốc (VD: YCXNL005).
            $where[] = '(p.maPhieu LIKE ? OR p.maLenhDP LIKE ? OR COALESCE(ld.maYCXTP, ld.maYCXNL, ld.maYCCK,
                ld.maBBHangLoi, ld.maBBHoanTra, ld.maYCNhapTP, ld.maDonNCC) LIKE ?)';
            array_push($params, '%' . $loc['ma'] . '%', '%' . $loc['ma'] . '%', '%' . $loc['ma'] . '%');
        }
        if ($loc['tu'] !== '') {
            $where[] = 'p.ngayLap >= ?';
            $params[] = $loc['tu'];
        }
        if ($loc['den'] !== '') {
            $where[] = 'DATE(p.ngayLap) <= ?';
            $params[] = $loc['den'];
        }
        if ($loc['hang'] !== '') {
            $where[] = "EXISTS (SELECT 1 FROM chitietnhapxuat c
                LEFT JOIN bienthehanghoa b ON b.maBienThe = c.maBienThe
                LEFT JOIN hanghoa h ON h.MaHang = b.maHangHoa
                WHERE c.maPhieu = p.maPhieu AND (c.maBienThe LIKE ? OR h.MaHang LIKE ? OR h.TenHang LIKE ?))";
            array_push($params, '%' . $loc['hang'] . '%', '%' . $loc['hang'] . '%', '%' . $loc['hang'] . '%');
        }
        return TruyVan::query($db, self::PHIEU . ' WHERE ' . implode(' AND ', $where)
            . ' ORDER BY p.ngayLap DESC, p.maPhieu DESC', $params)->fetchAll();
    }

    /** Thông tin phiếu - chỉ khi phiếu thuộc kho của tôi. */
    public static function phieu(mysqli $db, string $id, array $khoCuaToi)
    {
        if (!$khoCuaToi) {
            return null;
        }
        $params = [$id];
        $kho = self::dieuKienKho($khoCuaToi, '', $params);
        return TruyVan::query($db, self::PHIEU . " WHERE p.maPhieu = ? AND $kho", $params)->fetch();
    }

    /** Dòng hàng của phiếu (gọi sau khi đã kiểm tra phiếu thuộc kho của tôi). */
    public static function hangHoa(mysqli $db, string $id): array
    {
        return TruyVan::query($db, self::HANG . ' WHERE ct.maPhieu = ? ORDER BY ct.sttDong', [$id])->fetchAll();
    }
}
