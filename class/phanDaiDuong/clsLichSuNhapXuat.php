<?php

require_once __DIR__ . '/TruyVan.php';

/**
 * UC Xem lịch sử phiếu nhập/xuất (Nhân viên kho).
 * Mỗi kho có một nhân viên phụ trách (kho.MaNhanVienKho): nhân viên chỉ xem phiếu và dòng hàng thuộc kho của mình.
 */
class LichSuNhapXuat
{
    public const LOAI = ['NHAP' => 'Nhập thành phẩm', 'XUAT' => 'Xuất nguyên liệu'];

    private const NGUON = [
        'NHAP' => [
            'phieu' => 'SELECT MaPhieu AS Ma, NgayLap, TrangThai, GhiChu, MoTa, NULL AS MaKeHoach,
                            NgayHoanThanhSanXuat FROM phieuyeucaunhapthanhpham',
            // Kho nhập = kho ghi trên phiếu; phiếu cũ chưa ghi thì lấy kho của danh mục hàng.
            'hang' => 'SELECT ct.MaPhieu AS MaPhieu, ct.MaHang, ct.MaHang AS MaHangGoc, hh.TenHang, hh.DonViTinh, ct.SoLuong,
                           k.MaKho, k.TenKho
                       FROM chitietyeucaunhapthanhpham ct
                       JOIN phieuyeucaunhapthanhpham p ON p.MaPhieu = ct.MaPhieu
                       LEFT JOIN hanghoa hh ON hh.MaHang = ct.MaHang
                       LEFT JOIN danhmuchanghoa dm ON dm.maDanhMuc = hh.maDanhMuc
                       LEFT JOIN kho k ON k.MaKho = COALESCE(p.maKhoNhap, dm.maKho)',
        ],
        'XUAT' => [
            'phieu' => 'SELECT MaYeuCau AS Ma, NgayLap, TrangThai, GhiChu, NULL AS MoTa, MaKeHoach,
                            NULL AS NgayHoanThanhSanXuat FROM phieuyeucauxuatnguyenlieu',
            // Nguyên liệu nằm trong bảng hanghoa (chitietkehoachsanxuat.MaHangHoa / MaBienThe).
            // Kho xuất = kho ghi trên phiếu; phiếu chưa ghi thì lấy kho của danh mục hàng.
            // Có biến thể thì ghi kèm màu / kích thước để phân biệt các dòng cùng mã hàng.
            'hang' => "SELECT ct.MaYeuCau AS MaPhieu, COALESCE(kh.MaBienThe, hh.MaHang) AS MaHang, hh.MaHang AS MaHangGoc,
                           CONCAT(hh.TenHang, IF(bt.maBienThe IS NULL, '', CONCAT(' · ', bt.mauSac, ' / ', bt.kichThuoc))) AS TenHang,
                           hh.DonViTinh, ct.SoLuongYeuCau AS SoLuong, k.MaKho, k.TenKho
                       FROM chitietyeucauxuatnguyenlieu ct
                       JOIN phieuyeucauxuatnguyenlieu p ON p.MaYeuCau = ct.MaYeuCau
                       LEFT JOIN chitietkehoachsanxuat kh ON kh.MaChiTietKeHoach = ct.MaChiTietKeHoach
                       LEFT JOIN hanghoa hh ON hh.MaHang = kh.MaHangHoa
                       LEFT JOIN bienthehanghoa bt ON bt.maBienThe = kh.MaBienThe
                       LEFT JOIN danhmuchanghoa dm ON dm.maDanhMuc = hh.maDanhMuc
                       LEFT JOIN kho k ON k.MaKho = COALESCE(p.maKhoXuat, dm.maKho)",
        ],
    ];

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

    /** Điều kiện "dòng hàng d thuộc kho của tôi" (+ kho đang lọc nếu có). */
    private static function dieuKienKho(array $khoCuaToi, string $khoLoc, array &$params): string
    {
        $dsKho = $khoLoc !== '' ? [$khoLoc] : $khoCuaToi;
        array_push($params, ...$dsKho);
        return 'd.MaKho IN (' . implode(',', array_fill(0, count($dsKho), '?')) . ')';
    }

    public static function danhSach(mysqli $db, array $loc, array $khoCuaToi): array
    {
        if (!$khoCuaToi) {
            return [];
        }
        $selects = [];
        $params = [];
        foreach (self::NGUON as $loai => $nguon) {
            if ($loc['loai'] !== '' && $loc['loai'] !== $loai) {
                continue;
            }

            // Cột "Kho": chỉ hiện kho của tôi.
            $paramsKho = [];
            $khoCot = self::dieuKienKho($khoCuaToi, '', $paramsKho);
            $select = "SELECT p.*, '$loai' AS Loai,
                (SELECT GROUP_CONCAT(DISTINCT d.TenKho ORDER BY d.TenKho SEPARATOR ', ')
                 FROM ({$nguon['hang']}) d WHERE d.MaPhieu = p.Ma AND $khoCot) AS Kho
                FROM ({$nguon['phieu']}) p WHERE ";
            array_push($params, ...$paramsKho);

            $where = ['1 = 1'];
            foreach (['ma' => 'p.Ma LIKE ?', 'tu' => 'p.NgayLap >= ?', 'den' => 'DATE(p.NgayLap) <= ?'] as $key => $clause) {
                if ($loc[$key] !== '') {
                    $where[] = $clause;
                    $params[] = $key === 'ma' ? '%' . $loc[$key] . '%' : $loc[$key];
                }
            }

            // Phiếu phải có ít nhất một dòng hàng thuộc kho của tôi.
            $hangWhere = ['d.MaPhieu = p.Ma', self::dieuKienKho($khoCuaToi, $loc['kho'], $params)];
            if ($loc['hang'] !== '') {
                $hangWhere[] = '(d.MaHang LIKE ? OR d.MaHangGoc LIKE ? OR d.TenHang LIKE ?)';
                array_push($params, '%' . $loc['hang'] . '%', '%' . $loc['hang'] . '%', '%' . $loc['hang'] . '%');
            }
            $where[] = "EXISTS (SELECT 1 FROM ({$nguon['hang']}) d WHERE " . implode(' AND ', $hangWhere) . ')';

            $selects[] = $select . implode(' AND ', $where);
        }
        return TruyVan::query($db, implode(' UNION ALL ', $selects)
            . ' ORDER BY NgayLap DESC, Ma DESC, Loai', $params)->fetchAll();
    }

    /** Thông tin phiếu - chỉ khi phiếu có hàng thuộc kho của tôi. */
    public static function phieu(mysqli $db, string $loai, string $id, array $khoCuaToi)
    {
        if (!$khoCuaToi) {
            return null;
        }
        $nguon = self::NGUON[$loai];
        $params = [$id];
        $kho = self::dieuKienKho($khoCuaToi, '', $params);
        return TruyVan::query($db, "SELECT p.* FROM ({$nguon['phieu']}) p WHERE p.Ma = ?
            AND EXISTS (SELECT 1 FROM ({$nguon['hang']}) d WHERE d.MaPhieu = p.Ma AND $kho)", $params)->fetch();
    }

    /** Dòng hàng của phiếu thuộc kho của tôi. */
    public static function hangHoa(mysqli $db, string $loai, string $id, array $khoCuaToi): array
    {
        if (!$khoCuaToi) {
            return [];
        }
        $params = [$id];
        $kho = self::dieuKienKho($khoCuaToi, '', $params);
        return TruyVan::query($db, 'SELECT d.* FROM (' . self::NGUON[$loai]['hang'] . ") d
            WHERE d.MaPhieu = ? AND $kho ORDER BY d.MaHang, d.MaKho", $params)->fetchAll();
    }
}
