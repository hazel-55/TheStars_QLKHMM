<?php

require_once __DIR__ . '/ChuyenKhoRepository.php';

class LichSuNhapXuat
{
    public const LOAI = ['NHAP' => 'Nhập thành phẩm', 'XUAT' => 'Xuất nguyên liệu'];

    private const NGUON = [
        'NHAP' => [
            'phieu' => 'SELECT MaPhieu AS Ma, NgayLap, TrangThai, GhiChu, MoTa, NULL AS MaKeHoach,
                            NgayHoanThanhSanXuat FROM phieuyeucaunhapthanhpham',
            'hang' => 'SELECT ct.MaPhieu AS MaPhieu, ct.MaHang, hh.TenHang, hh.DonViTinh, ct.SoLuong,
                           NULL AS MaKho, NULL AS TenKho
                       FROM chitietyeucaunhapthanhpham ct LEFT JOIN hanghoa hh ON hh.MaHang = ct.MaHang',
        ],
        'XUAT' => [
            'phieu' => 'SELECT MaYeuCau AS Ma, NgayLap, TrangThai, GhiChu, NULL AS MoTa, MaKeHoach,
                            NULL AS NgayHoanThanhSanXuat FROM phieuyeucauxuatnguyenlieu',
            'hang' => 'SELECT ct.MaYeuCau AS MaPhieu, kh.MaNguyenLieu AS MaHang, nl.TenNguyenLieu AS TenHang,
                           nl.DonViTinh, ct.SoLuongYeuCau AS SoLuong, k.MaKho, k.TenKho
                       FROM chitietyeucauxuatnguyenlieu ct
                       LEFT JOIN chitietkehoachsanxuat kh ON kh.MaChiTietKeHoach = ct.MaChiTietKeHoach
                       LEFT JOIN nguyenlieu nl ON nl.MaNguyenLieu = kh.MaNguyenLieu
                       LEFT JOIN kho k ON k.MaNguyenLieu = kh.MaNguyenLieu',
        ],
    ];

    public static function nhanVien(mysqli $db, string $id)
    {
        return ChuyenKhoRepository::query($db, "SELECT HoTen FROM nguoidung
            WHERE MaNguoiDung = ? AND VaiTro = 'NHAN_VIEN_KHO' AND HoatDong = 1", [$id])->fetch();
    }

    public static function kho(mysqli $db): array
    {
        return ChuyenKhoRepository::query($db, 'SELECT MaKho, TenKho FROM kho
            WHERE MaNguyenLieu IS NOT NULL ORDER BY TenKho, MaKho')->fetchAll();
    }

    public static function danhSach(mysqli $db, array $loc): array
    {
        $selects = [];
        $params = [];
        foreach (self::NGUON as $loai => $nguon) {
            if ($loc['loai'] !== '' && $loc['loai'] !== $loai) {
                continue;
            }

            $where = ['1 = 1'];
            foreach (['ma' => 'p.Ma LIKE ?', 'tu' => 'p.NgayLap >= ?', 'den' => 'DATE(p.NgayLap) <= ?'] as $key => $clause) {
                if ($loc[$key] !== '') {
                    $where[] = $clause;
                    $params[] = $key === 'ma' ? '%' . $loc[$key] . '%' : $loc[$key];
                }
            }

            $hangWhere = ['d.MaPhieu = p.Ma'];
            if ($loc['kho'] !== '') {
                $hangWhere[] = 'd.MaKho = ?';
                $params[] = $loc['kho'];
            }
            if ($loc['hang'] !== '') {
                $hangWhere[] = '(d.MaHang LIKE ? OR d.TenHang LIKE ?)';
                $params[] = '%' . $loc['hang'] . '%';
                $params[] = '%' . $loc['hang'] . '%';
            }
            if (count($hangWhere) > 1) {
                $where[] = "EXISTS (SELECT 1 FROM ({$nguon['hang']}) d WHERE " . implode(' AND ', $hangWhere) . ')';
            }

            $selects[] = "SELECT p.*, '$loai' AS Loai,
                (SELECT GROUP_CONCAT(DISTINCT d.TenKho ORDER BY d.TenKho SEPARATOR ', ')
                 FROM ({$nguon['hang']}) d WHERE d.MaPhieu = p.Ma) AS Kho
                FROM ({$nguon['phieu']}) p WHERE " . implode(' AND ', $where);
        }
        return ChuyenKhoRepository::query($db, implode(' UNION ALL ', $selects)
            . ' ORDER BY NgayLap DESC, Ma DESC, Loai', $params)->fetchAll();
    }

    public static function phieu(mysqli $db, string $loai, string $id)
    {
        $sql = self::NGUON[$loai]['phieu'];
        return ChuyenKhoRepository::query($db, "SELECT p.* FROM ($sql) p WHERE p.Ma = ?", [$id])->fetch();
    }

    public static function hangHoa(mysqli $db, string $loai, string $id): array
    {
        $sql = self::NGUON[$loai]['hang'];
        return ChuyenKhoRepository::query($db,
            "SELECT d.* FROM ($sql) d WHERE d.MaPhieu = ? ORDER BY d.MaHang, d.MaKho", [$id])->fetchAll();
    }
}
