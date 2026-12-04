<?php
/**
 * UC Phê duyệt biên bản xử lý hàng lỗi (Ban Giám đốc).
 * Tách riêng khỏi UC Lập biên bản (clsBienBanHang.php).
 * Dùng các cột MaNguoiXuLy, NgayXuLy, LyDoTuChoi của bienbanhanghoantra (đã có trong CSDL chung).
 */
require_once __DIR__ . '/TruyVan.php';

class PheDuyetBienBan
{
    public const PHUONG_AN = [
        'SUA_CHUA' => 'Sửa chữa',
        'TAI_CHE' => 'Tái chế',
        'TRA_NCC' => 'Trả nhà cung cấp',
        'THANH_LY' => 'Thanh lý',
        'TIEU_HUY' => 'Tiêu hủy',
    ];

    private const BIEN_BAN = "SELECT bb.*, nl.HoTen AS nguoiLap, nd.HoTen AS nguoiXuLy,
            (SELECT COUNT(*) FROM chitiethanghoantra ct WHERE ct.MaBienBan = bb.MaBienBan) AS soDong,
            (SELECT GROUP_CONCAT(DISTINCT CASE WHEN l.tenloaihang = 'Thành phẩm'
                    THEN 'Thành phẩm' ELSE 'Nguyên phụ liệu' END SEPARATOR ', ')
             FROM chitiethanghoantra ct JOIN hanghoa h ON h.MaHang = ct.MaHang
             LEFT JOIN danhmuchanghoa d ON d.maDanhMuc = h.maDanhMuc
             LEFT JOIN loaihang l ON l.id_loaihang = d.maloaihang
             WHERE ct.MaBienBan = bb.MaBienBan) AS loaiHang
        FROM bienbanhanghoantra bb
        LEFT JOIN nguoidung nl ON nl.MaNguoiDung = bb.MaNguoiLap
        LEFT JOIN nguoidung nd ON nd.MaNguoiDung = bb.MaNguoiXuLy
        WHERE bb.LoaiBienBan = 'HANG_LOI' AND bb.TrangThai IN ('CHO_PHE_DUYET', 'DA_DUYET', 'TU_CHOI')";

    public static function nguoiDuyet(mysqli $db, string $id)
    {
        return TruyVan::query($db,
            "SELECT MaNguoiDung, HoTen FROM nguoidung WHERE MaNguoiDung = ? AND VaiTro = 'BGD' AND HoatDong = 1",
            [$id])->fetch();
    }

    public static function danhSach(mysqli $db, string $trangThai): array
    {
        $order = $trangThai === 'CHO_PHE_DUYET' ? 'bb.NgayGui DESC' : 'bb.NgayXuLy DESC';
        return TruyVan::query($db,
            self::BIEN_BAN . " AND bb.TrangThai = ? ORDER BY $order, bb.MaBienBan DESC",
            [$trangThai])->fetchAll();
    }

    public static function bienBan(mysqli $db, string $id)
    {
        return TruyVan::query($db, self::BIEN_BAN . ' AND bb.MaBienBan = ?', [$id])->fetch();
    }

    public static function hangHoa(mysqli $db, string $id): array
    {
        return TruyVan::query($db,
            "SELECT ct.*, hh.TenHang, hh.DonViTinh, bt.mauSac, bt.kichThuoc, k.TenKho,
                    t.soLuongTon AS tonHienTai, COALESCE(dm.tenDanhMuc, hh.DanhMuc) AS DanhMuc,
                    (SELECT ck.tinhTrangHangHoa FROM chitietphieukiemke ck
                     JOIN phieukiemke pk ON pk.maPhieuKiemKe = ck.maPhieuKiemKe
                     WHERE ck.maBienThe = ct.MaBienThe AND pk.maKho = ct.MaKho
                       AND ck.tinhTrangHangHoa IS NOT NULL AND ck.tinhTrangHangHoa <> ''
                     ORDER BY ck.thoiDiemChotTon DESC LIMIT 1) AS TinhTrang,
                    (SELECT CONCAT('Phiếu ', p.MaPhieu, ': ', c.SoLuongDat, ' đạt / ', c.SoLuongKhongDat, ' không đạt')
                     FROM chitietyeucaukiemdinh c JOIN phieuyeucaukiemdinh p ON p.MaPhieu = c.MaYCKD
                     WHERE c.MaHang = ct.MaHang AND p.TrangThai = 'Hoàn tất kiểm định'
                     ORDER BY p.NgayHoanTat DESC, c.MaCTKD DESC LIMIT 1) AS KetQuaKD,
                    (SELECT GROUP_CONCAT(DISTINCT v.maViTri ORDER BY v.maViTri SEPARATOR ', ')
                     FROM vitribienthe vb JOIN vitrikho v ON v.maViTri = vb.maViTri
                     WHERE vb.maBienThe = ct.MaBienThe AND v.maKho = ct.MaKho) AS ViTri
             FROM chitiethanghoantra ct
             JOIN hanghoa hh ON hh.MaHang = ct.MaHang
             LEFT JOIN danhmuchanghoa dm ON dm.maDanhMuc = hh.maDanhMuc
             LEFT JOIN bienthehanghoa bt ON bt.maBienThe = ct.MaBienThe
             LEFT JOIN kho k ON k.MaKho = ct.MaKho
             LEFT JOIN tonkho t ON t.maKho = ct.MaKho AND t.maBienThe = ct.MaBienThe
             WHERE ct.MaBienBan = ? ORDER BY ct.MaCTHoanTra", [$id])->fetchAll();
    }

    /** Duyệt / từ chối. Lý do bắt buộc khi từ chối. */
    public static function xuLy(mysqli $db, string $id, string $nguoiXuLy, string $ketQua, string $lyDo): void
    {
        if ($id === '' || !in_array($ketQua, ['DA_DUYET', 'TU_CHOI'], true)) {
            throw new DomainException('Thao tác không hợp lệ.');
        }
        $lyDo = trim($lyDo);
        if ($ketQua === 'TU_CHOI' && $lyDo === '') {
            throw new DomainException('Vui lòng nhập lý do từ chối.');
        }
        if (mb_strlen($lyDo) > 500) {
            throw new DomainException('Lý do từ chối tối đa 500 ký tự.');
        }
        if (!self::nguoiDuyet($db, $nguoiXuLy)) {
            throw new DomainException('Chức năng này dành cho Ban Giám đốc.');
        }

        $db->begin_transaction();
        try {
            $bb = TruyVan::query($db,
                'SELECT LoaiBienBan, TrangThai FROM bienbanhanghoantra WHERE MaBienBan = ? FOR UPDATE',
                [$id])->fetch();
            if (!$bb || $bb['LoaiBienBan'] !== 'HANG_LOI' || $bb['TrangThai'] !== 'CHO_PHE_DUYET') {
                throw new DomainException('Biên bản không còn ở trạng thái chờ phê duyệt.');
            }
            TruyVan::query($db,
                'UPDATE bienbanhanghoantra
                 SET TrangThai = ?, MaNguoiXuLy = ?, NgayXuLy = CURRENT_TIMESTAMP, LyDoTuChoi = ?
                 WHERE MaBienBan = ?',
                [$ketQua, $nguoiXuLy, $ketQua === 'TU_CHOI' ? $lyDo : null, $id]);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }
}
