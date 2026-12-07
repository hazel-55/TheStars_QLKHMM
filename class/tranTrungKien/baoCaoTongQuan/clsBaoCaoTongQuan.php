<?php
final class clsBaoCaoTongQuan
{
    public function __construct(private mysqli $db) {}

    public function kho(): array
    {
        return $this->db->query('SELECT MaKho, TenKho FROM kho ORDER BY TenKho, MaKho')->fetch_all(MYSQLI_ASSOC);
    }

    public function doc(string $kho, string $hang, string $nhom, string $tu, string $den): array
    {
        // Tính sức chứa trên toàn kho trước khi lọc hàng.
        $sql = <<<'SQL'
WITH suc AS (
    SELECT t.maKho,
           SUM(CASE WHEN t.soLuongTon <> 0 AND (q.sucChuaMoiDonViHang IS NULL OR q.sucChuaMoiDonViHang <= 0)
                    THEN 1 ELSE 0 END) AS thieu,
           SUM(t.soLuongTon * q.sucChuaMoiDonViHang) AS daDung
    FROM tonkho t JOIN kho k ON k.MaKho=t.maKho
    LEFT JOIN quydoisucchua q ON q.maBienThe=t.maBienThe AND q.donViSucChua=k.donViSucChua
    GROUP BY t.maKho
), ky AS (
    SELECT maKho, maBienThe,
           SUM(CASE WHEN loaiBienDong='NHAP' THEN soLuongThayDoi ELSE 0 END) AS nhap,
           SUM(CASE WHEN loaiBienDong='XUAT' THEN -soLuongThayDoi ELSE 0 END) AS xuat,
           SUM(CASE WHEN loaiBienDong='DIEU_CHINH_KIEM_KE' THEN soLuongThayDoi ELSE 0 END) AS dieuChinh
    FROM lichsubiendongtonkho WHERE thoiGian >= ? AND thoiGian < ?
    GROUP BY maKho, maBienThe
), cap AS (
    SELECT maKho, maBienThe FROM tonkho UNION SELECT maKho, maBienThe FROM ky
)
SELECT k.MaKho, k.TenKho, k.SucChua, k.donViSucChua,
       CASE WHEN k.SucChua > 0 AND NULLIF(k.donViSucChua,'') IS NOT NULL AND COALESCE(s.thieu,0)=0
            THEN 100.0 * COALESCE(s.daDung,0) / k.SucChua END AS phanTram,
       h.MaHang, h.TenHang, h.DonViTinh, COALESCE(d.tenDanhMuc,h.DanhMuc) AS nhom,
       SUM(t.soLuongTon) AS ton, COUNT(c.maBienThe) - COUNT(t.soLuongTon) AS soDongThieuTon,
       SUM(COALESCE(y.nhap,0)) AS nhap,
       SUM(COALESCE(y.xuat,0)) AS xuat, SUM(COALESCE(y.dieuChinh,0)) AS dieuChinh
FROM kho k LEFT JOIN suc s ON s.maKho=k.MaKho
LEFT JOIN cap c ON c.maKho=k.MaKho
LEFT JOIN tonkho t ON t.maKho=c.maKho AND t.maBienThe=c.maBienThe
LEFT JOIN ky y ON y.maKho=c.maKho AND y.maBienThe=c.maBienThe
LEFT JOIN bienthehanghoa b ON b.maBienThe=c.maBienThe
LEFT JOIN hanghoa h ON h.MaHang=b.maHangHoa
LEFT JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc
WHERE (?='' OR k.MaKho=?) AND (?='' OR LOCATE(?,h.TenHang)>0 OR h.MaHang=? OR c.maBienThe=?)
  AND (?='' OR LOCATE(?,COALESCE(d.tenDanhMuc,h.DanhMuc))>0)
GROUP BY k.MaKho,k.TenKho,k.SucChua,k.donViSucChua,s.thieu,s.daDung,h.MaHang,h.TenHang,h.DonViTinh,d.tenDanhMuc,h.DanhMuc
ORDER BY k.TenKho,k.MaKho,nhom,h.TenHang,h.MaHang
SQL;
        return $this->db->execute_query($sql, [$tu,$den,$kho,$kho,$hang,$hang,$hang,$hang,$nhom,$nhom])->fetch_all(MYSQLI_ASSOC);
    }
}
