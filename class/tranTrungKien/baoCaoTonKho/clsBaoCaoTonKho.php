<?php

final class clsBaoCaoTonKho
{
    public function __construct(private mysqli $db) {}

    public function nguoiQuanLy(string $id): ?array
    {
        return $this->db->execute_query(
            "SELECT HoTen FROM nguoidung
             WHERE MaNguoiDung = ? AND VaiTro = 'QUAN_LY_KHO' AND HoatDong = 1",
            [$id]
        )->fetch_assoc();
    }

    public function khoPhuTrach(string $id): array
    {
        return $this->db->execute_query(
            'SELECT k.MaKho, k.TenKho FROM phancongquanlykho pc
             JOIN kho k ON k.MaKho = pc.maKho
             WHERE pc.maNguoiDung = ? ORDER BY k.TenKho, k.MaKho', [$id]
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function baoCao(string $id, string $kho, string $hang, string $nhom,
                           string $tu, string $sauNgayCuoi): array
    {
        // Tồn và phát sinh có thể tồn tại độc lập. Ghép theo đúng cặp kho + biến thể.
        $sql = <<<'SQL'
WITH kho_xem AS (
    SELECT k.MaKho, k.TenKho
    FROM phancongquanlykho pc JOIN kho k ON k.MaKho = pc.maKho
    WHERE pc.maNguoiDung = ? AND (? = '' OR k.MaKho = ?)
),
phat_sinh AS (
    SELECT l.maKho, l.maBienThe,
           SUM(CASE WHEN l.loaiBienDong = 'NHAP' THEN l.soLuongThayDoi ELSE 0 END) AS nhap,
           SUM(CASE WHEN l.loaiBienDong = 'XUAT' THEN -l.soLuongThayDoi ELSE 0 END) AS xuat,
           SUM(CASE WHEN l.loaiBienDong = 'DIEU_CHINH_KIEM_KE' THEN l.soLuongThayDoi ELSE 0 END) AS dieuChinh,
           COUNT(CASE WHEN l.loaiBienDong IN ('NHAP','XUAT') THEN 1 END) AS soDongNhapXuat
    FROM lichsubiendongtonkho l JOIN kho_xem k ON k.MaKho = l.maKho
    WHERE l.thoiGian >= ? AND l.thoiGian < ?
    GROUP BY l.maKho, l.maBienThe
),
cap_hang AS (
    SELECT t.maKho, t.maBienThe FROM tonkho t JOIN kho_xem k ON k.MaKho = t.maKho
    UNION
    SELECT maKho, maBienThe FROM phat_sinh
),
ket_qua AS (
    SELECT k.MaKho, k.TenKho, b.maBienThe, h.MaHang, h.TenHang, h.DonViTinh,
           b.mauSac, b.kichThuoc, COALESCE(dm.tenDanhMuc, h.DanhMuc) AS nhomHang,
           t.soLuongTon AS ton, COALESCE(p.nhap, 0) AS nhap,
           COALESCE(p.xuat, 0) AS xuat, COALESCE(p.dieuChinh, 0) AS dieuChinh,
           COALESCE(p.soDongNhapXuat, 0) AS soDongNhapXuat
    FROM cap_hang c
    JOIN kho_xem k ON k.MaKho = c.maKho
    JOIN bienthehanghoa b ON b.maBienThe = c.maBienThe
    JOIN hanghoa h ON h.MaHang = b.maHangHoa
    LEFT JOIN danhmuchanghoa dm ON dm.maDanhMuc = h.maDanhMuc
    LEFT JOIN tonkho t ON t.maKho = c.maKho AND t.maBienThe = c.maBienThe
    LEFT JOIN phat_sinh p ON p.maKho = c.maKho AND p.maBienThe = c.maBienThe
    WHERE (h.MaHang LIKE ? ESCAPE '!' OR h.TenHang LIKE ? ESCAPE '!' OR b.maBienThe LIKE ? ESCAPE '!')
      AND (COALESCE(dm.tenDanhMuc,h.DanhMuc) LIKE ? ESCAPE '!' OR h.DanhMuc LIKE ? ESCAPE '!')
)
SELECT ket_qua.*,
       CASE WHEN COUNT(ton) OVER u = COUNT(*) OVER u THEN SUM(ton) OVER u END AS tongTon,
       SUM(nhap) OVER u AS tongNhap, SUM(xuat) OVER u AS tongXuat,
       SUM(dieuChinh) OVER u AS tongDieuChinh
FROM ket_qua
WINDOW u AS (PARTITION BY DonViTinh)
ORDER BY DonViTinh, TenKho, MaKho, TenHang, maBienThe
SQL;
        $mau = static fn(string $v): string => '%' . strtr($v, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $h = $mau($hang);
        $n = $mau($nhom);
        return $this->db->execute_query($sql, [$id, $kho, $kho, $tu, $sauNgayCuoi, $h, $h, $h, $n, $n])
            ->fetch_all(MYSQLI_ASSOC);
    }
}
