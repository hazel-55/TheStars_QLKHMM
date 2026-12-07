<?php

require_once __DIR__ . '/ChuyenKhoRepository.php';

class PheDuyetChuyenKho
{
    private const PHIEU = "SELECT yc.*, kx.TenKho AS khoXuat, kn.TenKho AS khoNhap,
            nl.HoTen AS nguoiLap, nd.HoTen AS nguoiXuLy
        FROM yeucauchuyenkho yc
        JOIN kho kx ON kx.MaKho = yc.maKhoXuat
        JOIN kho kn ON kn.MaKho = yc.maKhoNhap
        JOIN nguoidung nl ON nl.MaNguoiDung = yc.maNguoiLap
        LEFT JOIN nguoidung nd ON nd.MaNguoiDung = yc.maNguoiXuLy
        WHERE yc.trangThai IN ('CHO_PHE_DUYET', 'DA_DUYET', 'TU_CHOI')";

    public static function nguoiDuyet(mysqli $db, string $id)
    {
        return ChuyenKhoRepository::query($db,
            "SELECT MaNguoiDung, HoTen FROM nguoidung WHERE MaNguoiDung = ? AND VaiTro = 'BGD' AND HoatDong = 1",
            [$id])->fetch();
    }

    public static function danhSach(mysqli $db, string $trangThai): array
    {
        return ChuyenKhoRepository::query($db,
            self::PHIEU . ' AND yc.trangThai = ? ORDER BY yc.ngayGui DESC, yc.maYeuCau DESC',
            [$trangThai])->fetchAll();
    }

    public static function phieu(mysqli $db, string $id)
    {
        return ChuyenKhoRepository::query($db, self::PHIEU . ' AND yc.maYeuCau = ?', [$id])->fetch();
    }

    public static function hangHoa(mysqli $db, string $id): array
    {
        return ChuyenKhoRepository::query($db,
            'SELECT ct.*, bt.mauSac, bt.kichThuoc, hh.TenHang, hh.DonViTinh
             FROM chitietyeucauchuyenkho ct
             JOIN bienthehanghoa bt ON bt.maBienThe = ct.maBienThe
             JOIN hanghoa hh ON hh.MaHang = bt.maHangHoa
             WHERE ct.maYeuCau = ? ORDER BY ct.maBienThe', [$id])->fetchAll();
    }

    public static function ketQuaCuaNguoiLap(mysqli $db, string $nguoiLap, string $id = ''): array
    {
        $sql = 'SELECT yc.maYeuCau, yc.trangThai AS ketQua, yc.ngayXuLy,
                       yc.lyDoTuChoi, nd.HoTen AS nguoiXuLy
                FROM yeucauchuyenkho yc
                LEFT JOIN nguoidung nd ON nd.MaNguoiDung = yc.maNguoiXuLy
                WHERE yc.maNguoiLap = ? AND yc.ngayXuLy IS NOT NULL';
        $params = [$nguoiLap];
        if ($id !== '') {
            $sql .= ' AND yc.maYeuCau = ?';
            $params[] = $id;
        }
        return ChuyenKhoRepository::query($db, $sql . ' ORDER BY yc.ngayXuLy DESC, yc.maYeuCau DESC', $params)
            ->fetchAll();
    }

    /**
     * Ban Giám đốc phê duyệt / từ chối phiếu đang chờ.
     * Phê duyệt: trừ tồn kho xuất, cộng tồn kho nhập (chưa có biến thể thì tạo dòng tồn mới)
     * và ghi lichsubiendongtonkho (XUAT tại kho xuất, NHAP tại kho nhập, mã chứng từ = mã yêu cầu)
     * để chức năng hủy phiếu của Quản lý phiếu kho hoàn tác được. Tất cả trong một transaction.
     */
    public static function xuLy(mysqli $db, string $id, string $nguoiXuLy, string $ketQua, string $lyDo): void
    {
        if (!in_array($ketQua, ['DA_DUYET', 'TU_CHOI'], true)) {
            throw new DomainException('Thao tác không hợp lệ.');
        }
        if ($ketQua === 'TU_CHOI' && ($lyDo === '' || mb_strlen($lyDo) > 500)) {
            throw new DomainException('Vui lòng nhập lý do từ chối, tối đa 500 ký tự.');
        }

        $db->begin_transaction();
        try {
            $phieu = ChuyenKhoRepository::query($db,
                'SELECT * FROM yeucauchuyenkho WHERE maYeuCau = ? FOR UPDATE', [$id])->fetch();
            if (!$phieu || $phieu['trangThai'] !== 'CHO_PHE_DUYET') {
                throw new DomainException('Phiếu không còn ở trạng thái chờ phê duyệt.');
            }

            if ($ketQua === 'DA_DUYET') {
                self::chuyenTon($db, $phieu, $nguoiXuLy);
            }

            ChuyenKhoRepository::query($db,
                "UPDATE yeucauchuyenkho
                 SET trangThai = ?, maNguoiXuLy = ?, ngayXuLy = CURRENT_TIMESTAMP, lyDoTuChoi = ?
                 WHERE maYeuCau = ? AND trangThai = 'CHO_PHE_DUYET'",
                [$ketQua, $nguoiXuLy, $ketQua === 'TU_CHOI' ? $lyDo : null, $id]);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /** Trừ kho xuất, cộng kho nhập cho từng dòng hàng của phiếu. */
    private static function chuyenTon(mysqli $db, array $phieu, string $nguoiXuLy): void
    {
        $id = $phieu['maYeuCau'];
        $khoXuat = $phieu['maKhoXuat'];
        $khoNhap = $phieu['maKhoNhap'];
        $dong = ChuyenKhoRepository::query($db,
            'SELECT maBienThe, soLuongChuyen FROM chitietyeucauchuyenkho WHERE maYeuCau = ? ORDER BY maBienThe',
            [$id])->fetchAll();
        if (!$dong) {
            throw new DomainException('Phiếu không có dòng hàng để chuyển.');
        }

        foreach ($dong as $d) {
            $bt = $d['maBienThe'];
            $sl = (int) $d['soLuongChuyen'];
            if ($sl <= 0) {
                throw new DomainException("$bt: số lượng chuyển không hợp lệ.");
            }

            // Kho xuất: phải còn đủ tồn khả dụng (tồn - giữ chỗ) tại thời điểm duyệt.
            $ton = ChuyenKhoRepository::query($db,
                'SELECT soLuongTon, soLuongGiuCho FROM tonkho WHERE maKho = ? AND maBienThe = ? FOR UPDATE',
                [$khoXuat, $bt])->fetch();
            $truoc = (int) ($ton['soLuongTon'] ?? 0);
            $khaDung = $truoc - (int) ($ton['soLuongGiuCho'] ?? 0);
            if (!$ton || $khaDung < $sl) {
                throw new DomainException("Không thể phê duyệt: kho xuất chỉ còn $khaDung $bt, phiếu cần chuyển $sl.");
            }
            self::ghiTon($db, $khoXuat, $bt, $truoc, $truoc - $sl, 'XUAT', $id, $nguoiXuLy);

            // Kho nhập: chưa có biến thể này thì tạo dòng tồn mới bằng 0 rồi cộng vào.
            ChuyenKhoRepository::query($db,
                'INSERT INTO tonkho (maKho, maBienThe, soLuongTon, soLuongGiuCho, ngayCapNhat, phienBan)
                 VALUES (?, ?, 0, 0, NOW(), 0) ON DUPLICATE KEY UPDATE soLuongTon = soLuongTon',
                [$khoNhap, $bt]);
            $tonNhap = ChuyenKhoRepository::query($db,
                'SELECT soLuongTon FROM tonkho WHERE maKho = ? AND maBienThe = ? FOR UPDATE',
                [$khoNhap, $bt])->fetch();
            $truocNhap = (int) ($tonNhap['soLuongTon'] ?? 0);
            if ($truocNhap + $sl > 2147483647) {
                throw new DomainException("$bt: tồn kho nhập sau khi cộng vượt giới hạn.");
            }
            self::ghiTon($db, $khoNhap, $bt, $truocNhap, $truocNhap + $sl, 'NHAP', $id, $nguoiXuLy);
        }
    }

    private static function ghiTon(mysqli $db, string $kho, string $bt, int $truoc, int $sau,
                                   string $loai, string $maPhieu, string $nguoi): void
    {
        ChuyenKhoRepository::query($db,
            'UPDATE tonkho SET soLuongTon = ?, ngayCapNhat = NOW(), phienBan = COALESCE(phienBan, 0) + 1
             WHERE maKho = ? AND maBienThe = ?', [$sau, $kho, $bt]);
        ChuyenKhoRepository::query($db,
            'INSERT INTO lichsubiendongtonkho
             (maKho, maBienThe, loaiBienDong, khoaSuKien, maChungTu, soLuongTruoc, soLuongSau, maNguoiThucHien)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$kho, $bt, $loai, 'YCCK:' . $maPhieu, $maPhieu, $truoc, $sau, $nguoi]);
    }
}