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

    public static function xuLy(mysqli $db, string $id, string $nguoiXuLy, string $ketQua, string $lyDo): void
    {
        if (!in_array($ketQua, ['DA_DUYET', 'TU_CHOI'], true)) {
            throw new DomainException('Thao tác không hợp lệ.');
        }
        if ($ketQua === 'TU_CHOI' && ($lyDo === '' || mb_strlen($lyDo) > 500)) {
            throw new DomainException('Vui lòng nhập lý do từ chối, tối đa 500 ký tự.');
        }

        $stmt = $db->prepare(
            "UPDATE yeucauchuyenkho
             SET trangThai = ?, maNguoiXuLy = ?, ngayXuLy = CURRENT_TIMESTAMP, lyDoTuChoi = ?
             WHERE maYeuCau = ? AND trangThai = 'CHO_PHE_DUYET'"
        );
        $lyDoTuChoi = $ketQua === 'TU_CHOI' ? $lyDo : null;
        try {
            $stmt->bind_param('ssss', $ketQua, $nguoiXuLy, $lyDoTuChoi, $id);
            $stmt->execute();
            if ($stmt->affected_rows !== 1) {
                throw new DomainException('Phiếu không còn ở trạng thái chờ phê duyệt.');
            }
        } finally {
            $stmt->close();
        }
    }
}
