<?php

final class clsTheoDoiKetQuaKiemKe
{
    public function __construct(private mysqli $db)
    {
    }

    public function quanLyKho(string $maNguoiDung): ?array
    {
        $sql = "SELECT MaNguoiDung, HoTen
                FROM nguoidung
                WHERE MaNguoiDung = ?
                  AND VaiTro = 'QUAN_LY_KHO'
                  AND HoatDong = 1";

        return $this->db->execute_query($sql, [$maNguoiDung])->fetch_assoc();
    }

    public function khoPhuTrach(string $maNguoiDung): array
    {
        $sql = "SELECT k.MaKho, k.TenKho
                FROM phancongquanlykho pc
                JOIN kho k ON k.MaKho = pc.maKho
                WHERE pc.maNguoiDung = ?
                ORDER BY k.TenKho, k.MaKho";

        return $this->db->execute_query($sql, [$maNguoiDung])
            ->fetch_all(MYSQLI_ASSOC);
    }

    public function danhSach(
        string $maNguoiDung,
        string $maKho,
        string $trangThai
    ): array {
        $sql = "SELECT p.maPhieuKiemKe, k.TenKho, p.trangThai,
                       p.thoiGianXuLy, xl.HoTen AS nguoiXuLy
                FROM phieukiemke p
                JOIN phancongquanlykho pc ON pc.maKho = p.maKho
                JOIN kho k ON k.MaKho = p.maKho
                LEFT JOIN nguoidung xl ON xl.MaNguoiDung = p.maNguoiXuLy
                WHERE pc.maNguoiDung = ?
                  AND p.trangThai IN ('Đã phê duyệt', 'Từ chối')";

        $thamSo = [$maNguoiDung];

        if ($maKho !== '') {
            $sql .= ' AND p.maKho = ?';
            $thamSo[] = $maKho;
        }

        if ($trangThai !== '') {
            $sql .= ' AND p.trangThai = ?';
            $thamSo[] = $trangThai;
        }

        $sql .= ' ORDER BY p.thoiGianXuLy DESC, p.maPhieuKiemKe DESC';

        return $this->db->execute_query($sql, $thamSo)
            ->fetch_all(MYSQLI_ASSOC);
    }

    public function phieu(string $maNguoiDung, string $maPhieu): ?array
    {
        $sql = "SELECT p.maPhieuKiemKe, k.TenKho, p.trangThai,
                       p.thoiGianLap, p.thoiGianXuLy, p.lyDoTuChoi,
                       lap.HoTen AS nguoiLap, xl.HoTen AS nguoiXuLy
                FROM phieukiemke p
                JOIN phancongquanlykho pc ON pc.maKho = p.maKho
                JOIN kho k ON k.MaKho = p.maKho
                LEFT JOIN nguoidung lap ON lap.MaNguoiDung = p.maNguoiLap
                LEFT JOIN nguoidung xl ON xl.MaNguoiDung = p.maNguoiXuLy
                WHERE pc.maNguoiDung = ?
                  AND p.maPhieuKiemKe = ?
                  AND p.trangThai IN ('Đã phê duyệt', 'Từ chối')";

        return $this->db->execute_query($sql, [$maNguoiDung, $maPhieu])
            ->fetch_assoc();
    }

    public function chiTiet(string $maNguoiDung, string $maPhieu): array
    {
        $sql = "SELECT c.maBienThe, h.TenHang,
                       c.soLuongTonHeThong, c.soLuongThucTe,
                       c.soLuongHangLoiTieuHuy, c.soLuongThucTeConLai,
                       c.soLuongChenhLech, c.tinhTrangHangHoa,
                       c.lyDoChenhLech, c.lyDoTieuHuy,
                       c.hinhThucTieuHuy, c.noiDungGiaiTrinh,
                       ls.soLuongSau AS tonSauDieuChinh
                FROM chitietphieukiemke c
                JOIN phieukiemke p ON p.maPhieuKiemKe = c.maPhieuKiemKe
                JOIN phancongquanlykho pc ON pc.maKho = p.maKho
                JOIN bienthehanghoa b ON b.maBienThe = c.maBienThe
                JOIN hanghoa h ON h.MaHang = b.maHangHoa
                LEFT JOIN lichsubiendongtonkho ls
                       ON ls.maPhieuKiemKe = p.maPhieuKiemKe
                      AND ls.maKho = p.maKho
                      AND ls.maBienThe = c.maBienThe
                      AND ls.loaiBienDong = 'DIEU_CHINH_KIEM_KE'
                WHERE pc.maNguoiDung = ?
                  AND p.maPhieuKiemKe = ?
                  AND p.trangThai IN ('Đã phê duyệt', 'Từ chối')
                ORDER BY c.maChiTiet";

        return $this->db->execute_query($sql, [$maNguoiDung, $maPhieu])
            ->fetch_all(MYSQLI_ASSOC);
    }

    public function giaiTrinhChung(string $maNguoiDung, string $maPhieu): array
    {
        $sql = "SELECT g.noiDungGiaiTrinh
                FROM bienbangiaitrinh g
                JOIN phieukiemke p ON p.maPhieuKiemKe = g.maPhieuKiemKe
                JOIN phancongquanlykho pc ON pc.maKho = p.maKho
                WHERE pc.maNguoiDung = ?
                  AND p.maPhieuKiemKe = ?
                  AND p.trangThai IN ('Đã phê duyệt', 'Từ chối')";

        return $this->db->execute_query($sql, [$maNguoiDung, $maPhieu])
            ->fetch_all(MYSQLI_ASSOC);
    }
}