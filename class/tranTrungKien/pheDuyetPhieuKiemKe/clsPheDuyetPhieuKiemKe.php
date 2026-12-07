<?php
require_once __DIR__ . '/../lapPhieuKiemKe/tinhToan.php';

final class clsPheDuyetPhieuKiemKe
{
    public function __construct(private mysqli $db)
    {
    }

    public function giamDoc(string $id): ?array
    {
        return $this->db->execute_query("SELECT HoTen FROM nguoidung WHERE MaNguoiDung=? AND VaiTro='BGD' AND HoatDong=1", [$id])->fetch_assoc();
    }

    public function minhChung(int $maMinhChung): ?array
    {
        return $this->db->execute_query("SELECT m.* FROM minhchungkiemke m JOIN chitietphieukiemke c USING(maChiTiet) JOIN phieukiemke p USING(maPhieuKiemKe) WHERE m.maMinhChung=? AND p.trangThai <> 'Nháp'",[$maMinhChung])->fetch_assoc();
    }

    public function phieu(string $ma): ?array
    {
        return $this->db->execute_query("SELECT p.*,k.TenKho,n.HoTen FROM phieukiemke p JOIN kho k ON k.MaKho=p.maKho JOIN nguoidung n ON n.MaNguoiDung=p.maNguoiLap WHERE p.maPhieuKiemKe=? AND p.trangThai <> 'Nháp'",[$ma])->fetch_assoc();
    }

    public function chiTiet(string $ma): array
    {
        return $this->db->execute_query('SELECT c.*, h.TenHang FROM chitietphieukiemke c JOIN bienthehanghoa b USING(maBienThe) JOIN hanghoa h ON h.MaHang=b.maHangHoa WHERE c.maPhieuKiemKe=? ORDER BY c.maChiTiet',[$ma])->fetch_all(MYSQLI_ASSOC);
    }

    public function danhSachMinhChung(string $ma): array
    {
        return $this->db->execute_query('SELECT m.maMinhChung,m.tenMinhChung,c.maBienThe FROM minhchungkiemke m JOIN chitietphieukiemke c USING(maChiTiet) WHERE c.maPhieuKiemKe=?',[$ma])->fetch_all(MYSQLI_ASSOC);
    }

    public function giaiTrinh(string $ma): ?string
    {
        return ($this->db->execute_query('SELECT noiDungGiaiTrinh FROM bienbangiaitrinh WHERE maPhieuKiemKe=?',[$ma])->fetch_column() ?: null);
    }

    public function danhSach(string $search, string $status, string $from, string $to): array
    {
        $sql = "SELECT p.maPhieuKiemKe, k.TenKho, n.HoTen, p.thoiGianGui, p.trangThai
                FROM phieukiemke p
                JOIN kho k ON k.MaKho = p.maKho
                JOIN nguoidung n ON n.MaNguoiDung = p.maNguoiLap
                WHERE p.trangThai IN ('Chờ phê duyệt', 'Đã phê duyệt', 'Từ chối')";
        $params = [];
        if ($status !== '') {
            $sql .= ' AND p.trangThai = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $sql .= ' AND (p.maPhieuKiemKe LIKE ? OR k.TenKho LIKE ? OR p.maKho LIKE ?
                      OR EXISTS (SELECT 1 FROM chitietphieukiemke c
                                 JOIN bienthehanghoa b ON b.maBienThe = c.maBienThe
                                 JOIN hanghoa h ON h.MaHang = b.maHangHoa
                                 WHERE c.maPhieuKiemKe = p.maPhieuKiemKe
                                 AND (h.TenHang LIKE ? OR h.MaHang LIKE ? OR c.maBienThe LIKE ?)))';
            array_push($params, ...array_fill(0, 6, '%' . $search . '%'));
        }
        if ($from !== '') {
            $sql .= ' AND p.thoiGianGui >= ?';
            $params[] = $from;
        }
        if ($to !== '') {
            $sql .= ' AND p.thoiGianGui < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $to;
        }
        $sql .= ' ORDER BY p.thoiGianGui DESC, p.maPhieuKiemKe';
        return $this->db->execute_query($sql, $params)->fetch_all(MYSQLI_ASSOC);
    }

    public function xuLy(string $ma, string $id, string $action, string $reason): string
    {
        if (!in_array($action, ['approve', 'reject'], true)) {
            throw new DomainException('Thao tác không hợp lệ.');
        }
        if ($action === 'reject' && ($reason === '' || mb_strlen($reason) > 500)) {
            throw new DomainException('Nhập lý do từ chối từ 1 đến 500 ký tự.');
        }
        $status = $action === 'approve' ? 'Đã phê duyệt' : 'Từ chối';
        $this->db->begin_transaction();
        try {
            $phieu = $this->db->execute_query(
                'SELECT maKho, maNguoiLap, trangThai FROM phieukiemke WHERE maPhieuKiemKe = ? FOR UPDATE',
                [$ma]
            )->fetch_assoc();
            if (!$phieu || $phieu['trangThai'] !== 'Chờ phê duyệt') {
                throw new DomainException('Phiếu không còn chờ phê duyệt.');
            }
            if ($action === 'approve') {
                $this->capNhatTon($ma, $phieu['maKho'], $id);
            }
            $this->db->execute_query(
                'UPDATE phieukiemke SET trangThai = ?, maNguoiXuLy = ?, thoiGianXuLy = NOW(),
                 lyDoTuChoi = ?, phienBan = phienBan + 1 WHERE maPhieuKiemKe = ?',
                [$status, $id, $action === 'reject' ? $reason : null, $ma]
            );
            $message = "Phiếu $ma: $status.";
            $this->db->execute_query(
                'INSERT INTO thongbaokiemke (maPhieuKiemKe, maNguoiNhan, noiDung) VALUES (?, ?, ?)',
                [$ma, $phieu['maNguoiLap'], $message]
            );
            $this->db->commit();
            return $message;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    private function capNhatTon(string $ma, string $kho, string $id): void
    {
        $details = $this->db->execute_query(
            'SELECT maBienThe, soLuongTonHeThong, phienBanTonLucChot, soLuongThucTeConLai
             FROM chitietphieukiemke WHERE maPhieuKiemKe = ? ORDER BY maBienThe FOR UPDATE',
            [$ma]
        )->fetch_all(MYSQLI_ASSOC);
        if (!$details) {
            throw new DomainException('Phiếu chưa có chi tiết.');
        }
        foreach ($details as $detail) {
            $sku = $detail['maBienThe'];
            $stock = $this->db->execute_query(
                'SELECT soLuongTon, COALESCE(phienBan, 0) AS phienBan FROM tonkho
                 WHERE maKho = ? AND maBienThe = ? FOR UPDATE', [$kho, $sku]
            )->fetch_assoc();
            if (!$stock || kienDocSoLuong($stock['soLuongTon']) !== kienDocSoLuong($detail['soLuongTonHeThong'])
                || (int)$stock['phienBan'] !== (int)$detail['phienBanTonLucChot']) {
                throw new DomainException("Tồn kho của $sku đã thay đổi. Cần đối chiếu lại phiếu.");
            }
            try {
                $after = kienDocSoLuongNguyen($detail['soLuongThucTeConLai']);
            } catch (InvalidArgumentException $e) {
                throw new DomainException("Số lượng thực tế còn lại của $sku phải là số nguyên hợp lệ.", 0, $e);
            }
            $this->db->execute_query(
                'UPDATE tonkho SET soLuongTon = ?, phienBan = COALESCE(phienBan, 0) + 1,
                 ngayCapNhat = NOW() WHERE maKho = ? AND maBienThe = ?', [$after, $kho, $sku]
            );
            $this->db->execute_query(
                "INSERT INTO lichsubiendongtonkho (maKho, maBienThe, loaiBienDong, khoaSuKien,
                 maChungTu, maPhieuKiemKe, soLuongTruoc, soLuongSau, maNguoiThucHien)
                 VALUES (?, ?, 'DIEU_CHINH_KIEM_KE', ?, ?, ?, ?, ?, ?)",
                [$kho, $sku, 'KK:' . $ma, $ma, $ma, $stock['soLuongTon'], $after, $id]
            );
        }
    }
}
