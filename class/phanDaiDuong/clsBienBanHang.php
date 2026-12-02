<?php

/** UC Lập biên bản xử lý hàng lỗi / hoàn trả (Quản lý kho). Phê duyệt nằm ở clsPheDuyetBienBan.php. */
require_once __DIR__ . '/TruyVan.php';

class BienBanHang
{
    public const PHUONG_AN = [
        'SUA_CHUA' => 'Sửa chữa',
        'TAI_CHE' => 'Tái chế',
        'TRA_NCC' => 'Trả nhà cung cấp',
        'TIEU_HUY' => 'Tiêu hủy',
    ];

    public static function khoLoi(mysqli $db): array
    {
        return TruyVan::query($db, "SELECT t.maKho, t.maBienThe, t.soLuongTon,
                k.TenKho, hh.MaHang, hh.TenHang, COALESCE(dm.tenDanhMuc, hh.DanhMuc) AS DanhMuc,
                hh.DonViTinh, bt.mauSac, bt.kichThuoc,
                (SELECT CONCAT('Phiếu ', p.MaPhieu, ': ', ct.SoLuongDat, ' đạt / ', ct.SoLuongKhongDat, ' không đạt')
                 FROM chitietyeucaukiemdinh ct JOIN phieuyeucaukiemdinh p ON p.MaPhieu = ct.MaYCKD
                 WHERE ct.MaHang = hh.MaHang AND p.TrangThai = 'Hoàn tất kiểm định'
                 ORDER BY p.NgayHoanTat DESC, ct.MaCTKD DESC LIMIT 1) AS KetQuaKD,
                (SELECT GROUP_CONCAT(DISTINCT v.maViTri ORDER BY v.maViTri SEPARATOR ', ')
                 FROM vitribienthe vb JOIN vitrikho v ON v.maViTri = vb.maViTri
                 WHERE vb.maBienThe = t.maBienThe AND v.maKho = t.maKho) AS ViTri
            FROM tonkho t JOIN kho k ON k.MaKho = t.maKho
            JOIN bienthehanghoa bt ON bt.maBienThe = t.maBienThe
            JOIN hanghoa hh ON hh.MaHang = bt.maHangHoa
            LEFT JOIN danhmuchanghoa dm ON dm.maDanhMuc = hh.maDanhMuc
            WHERE k.LoaiKho = 'Hàng lỗi' AND k.TrangThai IN ('HOAT_DONG', 'Hoạt động')
              AND t.soLuongTon > 0 ORDER BY k.TenKho, hh.TenHang, t.maBienThe")->fetchAll();
    }

    /** Biên bản do mình lập + hồ sơ hoàn trả đang chờ lập biên bản (chưa gửi kiểm định). */
    public static function danhSach(mysqli $db, string $nguoiLap): array
    {
        return TruyVan::query($db, "SELECT bb.*,
            (SELECT p.TrangThai FROM phieuyeucaukiemdinh p WHERE p.MaBBHoanTra = bb.MaBienBan
             ORDER BY p.NgayLap DESC, p.MaPhieu DESC LIMIT 1) AS TrangThaiKD
            FROM bienbanhanghoantra bb
            WHERE bb.MaNguoiLap = ? OR (bb.LoaiBienBan = 'HOAN_TRA' AND bb.TrangThai = 'CHO_XU_LY'
                 AND NOT EXISTS (SELECT 1 FROM phieuyeucaukiemdinh p WHERE p.MaBBHoanTra = bb.MaBienBan))
            ORDER BY bb.NgayLap DESC, bb.MaBienBan DESC", [$nguoiLap])->fetchAll();
    }

    public static function chiTiet(mysqli $db, string $id, bool $lock = false): array
    {
        return TruyVan::query($db, 'SELECT ct.*, hh.TenHang, hh.DanhMuc, hh.DonViTinh
            FROM chitiethanghoantra ct JOIN hanghoa hh ON hh.MaHang = ct.MaHang
            WHERE ct.MaBienBan = ? ORDER BY ct.MaCTHoanTra' . ($lock ? ' FOR UPDATE' : ''), [$id])->fetchAll();
    }

    public static function nguoiDung(mysqli $db, string $id)
    {
        return TruyVan::query($db,
            "SELECT MaNguoiDung, HoTen, VaiTro FROM nguoidung
             WHERE MaNguoiDung = ? AND HoatDong = 1 AND VaiTro = 'QUAN_LY_KHO'", [$id])->fetch();
    }

    public static function kiemDinhVien(mysqli $db): array
    {
        return TruyVan::query($db, "SELECT MaNguoiDung, HoTen FROM nguoidung
            WHERE VaiTro = 'KIEM_DINH' AND HoatDong = 1 ORDER BY HoTen")->fetchAll();
    }

    private static function taoKiemDinh(mysqli $db, string $id, string $nguoiLap, string $nv, string $ghiChu): void
    {
        $assignee = TruyVan::query($db, "SELECT MaNguoiDung FROM nguoidung
            WHERE MaNguoiDung = ? AND VaiTro = 'KIEM_DINH' AND HoatDong = 1", [$nv])->fetch();
        if (!$assignee) {
            throw new DomainException('Chọn nhân viên kiểm định đang hoạt động.');
        }
        $rows = self::chiTiet($db, $id, true);
        if (!$rows) {
            throw new DomainException('Hồ sơ hoàn trả chưa có hàng hóa.');
        }
        $maPhieu = 'YCKD' . date('ymd') . strtoupper(bin2hex(random_bytes(5)));
        TruyVan::query($db, "INSERT INTO phieuyeucaukiemdinh
            (MaPhieu, NguoiGui, NguoiThucHien, MaBBHoanTra, MucDichKD, GhiChu)
            VALUES (?, ?, ?, ?, 'Kiểm tra hàng hoàn trả', ?)", [$maPhieu, $nguoiLap, $nv, $id, $ghiChu]);
        foreach ($rows as $row) {
            if ((float) $row['SoLuong'] <= 0) {
                throw new DomainException('Số lượng hoàn trả phải lớn hơn 0: ' . $row['MaHang']);
            }
            TruyVan::query($db, 'INSERT INTO chitietyeucaukiemdinh
                (MaYCKD, MaHang, MaCTHoanTra, SoLuongYeuCauKiemDinh) VALUES (?, ?, ?, ?)',
                [$maPhieu, $row['MaHang'], $row['MaCTHoanTra'], $row['SoLuong']]);
            $maCT = TruyVan::query($db, 'SELECT LAST_INSERT_ID() AS id')->fetch()['id'];
            TruyVan::query($db, 'INSERT INTO tieuchiyeucaukiemdinh
                (MaCTKD, MaTieuChi, TenTieuChi, YeuCau, ThuTu)
                SELECT ?, MaTieuChi, TenTieuChi, YeuCau, ThuTu FROM tieuchikiemdinh WHERE DanhMuc = ?',
                [$maCT, $row['DanhMuc']]);
        }
    }

    public static function luu(mysqli $db, string $nguoiLap, string $id, string $loai, string $action, array $input): string
    {
        if (!in_array($loai, ['HANG_LOI', 'HOAN_TRA'], true) || !in_array($action, ['save', 'send', 'cancel'], true)) {
            throw new DomainException('Thao tác không hợp lệ.');
        }
        $hangLoi = $loai === 'HANG_LOI';
        $xacNhan = ($input['xacNhan'] ?? '') === '1';
        $ghiChu = is_string($input['ghiChu'] ?? null) ? trim($input['ghiChu']) : '';
        if (mb_strlen($ghiChu) > 300) {
            throw new DomainException('Ghi chú tối đa 300 ký tự.');
        }
        $db->begin_transaction();
        try {
            if ($id !== '') {
                $bb = TruyVan::query($db,
                    'SELECT * FROM bienbanhanghoantra WHERE MaBienBan = ? FOR UPDATE', [$id])->fetch();
                $nhapCuaToi = $bb && $bb['TrangThai'] === 'NHAP' && $bb['MaNguoiLap'] === $nguoiLap;
                $choXuLy = !$hangLoi && $bb && $bb['TrangThai'] === 'CHO_XU_LY' && $action !== 'cancel';
                if (!$bb || $bb['LoaiBienBan'] !== $loai || (!$nhapCuaToi && !$choXuLy)) {
                    throw new DomainException('Biên bản đã được xử lý hoặc bạn không có quyền sửa.');
                }
                if (!$hangLoi && TruyVan::query($db,
                    'SELECT MaPhieu FROM phieuyeucaukiemdinh WHERE MaBBHoanTra = ? FOR UPDATE', [$id])->fetch()) {
                    throw new DomainException('Hồ sơ đã được gửi kiểm định.');
                }
            } elseif (!$hangLoi || $action === 'cancel') {
                throw new DomainException('Chọn biên bản cần xử lý.');
            } else {
                $id = 'BBHL' . date('ymd') . strtoupper(bin2hex(random_bytes(5)));
                TruyVan::query($db, "INSERT INTO bienbanhanghoantra
                    (MaBienBan, MoTa, LoaiBienBan, TrangThai, MaNguoiLap, NgayLap)
                    VALUES (?, 'Đề xuất xử lý hàng lỗi', 'HANG_LOI', 'NHAP', ?, CURRENT_TIMESTAMP)", [$id, $nguoiLap]);
            }

            if ($action === 'cancel') {
                // Hồ sơ hoàn trả trở lại hàng đợi để có thể lập biên bản khác.
                $state = $hangLoi ? 'DA_HUY' : 'CHO_XU_LY';
                if (!$hangLoi) {
                    $nguoiLap = null;
                    $ghiChu = '';
                    $xacNhan = false;
                }
            } else {
                $state = 'NHAP';
                if ($hangLoi) {
                    self::luuHangLoi($db, $id, $input['rows'] ?? [], $action === 'send');
                    if ($action === 'send') {
                        $state = 'CHO_PHE_DUYET';
                    }
                } elseif ($action === 'send') {
                    if (!$xacNhan) {
                        throw new DomainException('Vui lòng xác nhận lý do hoàn trả.');
                    }
                    if (trim($bb['MoTa']) === '') {
                        throw new DomainException('Hồ sơ thiếu lý do hoàn trả.');
                    }
                    self::taoKiemDinh($db, $id, $nguoiLap, is_string($input['kiemDinhVien'] ?? null) ? $input['kiemDinhVien'] : '', $ghiChu);
                    $state = 'CHO_KIEM_DINH';
                }
            }

            TruyVan::query($db, "UPDATE bienbanhanghoantra SET TrangThai = ?, MaNguoiLap = ?,
                NgayLap = CASE WHEN ? IS NULL THEN NULL ELSE COALESCE(NgayLap, CURRENT_TIMESTAMP) END,
                NgayGui = CASE WHEN ? = 'send' THEN CURRENT_TIMESTAMP ELSE NULL END,
                XacNhanLyDo = ?, GhiChu = ? WHERE MaBienBan = ?",
                [$state, $nguoiLap, $nguoiLap, $action, $xacNhan ? '1' : '0', $ghiChu, $id]);
            $db->commit();
            return $id;
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    private static function luuHangLoi(mysqli $db, string $id, array $rows, bool $gui): void
    {
        TruyVan::query($db, 'DELETE FROM chitiethanghoantra WHERE MaBienBan = ?', [$id]);
        ksort($rows);
        $count = 0;
        foreach ($rows as $key => $row) {
            if (!is_array($row) || ($row['chon'] ?? '') !== '1') {
                continue;
            }
            $parts = explode(':', (string) $key, 2);
            if (count($parts) !== 2) {
                throw new DomainException('Mã dòng hàng không hợp lệ.');
            }
            [$kho, $bt] = $parts;
            $qty = trim(is_string($row['sl'] ?? null) ? $row['sl'] : '');
            $pa = is_string($row['phuongAn'] ?? null) ? $row['phuongAn'] : '';
            $lyDo = trim(is_string($row['lyDo'] ?? null) ? $row['lyDo'] : '');
            $note = trim(is_string($row['ghiChu'] ?? null) ? $row['ghiChu'] : '');
            if (!preg_match('/^\d{1,9}(\.\d{1,3})?$/D', $qty) || (float) $qty <= 0
                || !isset(self::PHUONG_AN[$pa]) || $lyDo === '' || mb_strlen($lyDo) > 200 || mb_strlen($note) > 300) {
                throw new DomainException("$bt: Kiểm tra số lượng, phương án, lý do (tối đa 200 ký tự) và ghi chú (tối đa 300 ký tự).");
            }
            $stock = TruyVan::query($db, "SELECT t.soLuongTon, bt.maHangHoa, hh.DonViTinh
                FROM tonkho t JOIN kho k ON k.MaKho = t.maKho JOIN bienthehanghoa bt ON bt.maBienThe = t.maBienThe
                JOIN hanghoa hh ON hh.MaHang = bt.maHangHoa
                WHERE t.maKho = ? AND t.maBienThe = ? AND k.LoaiKho = 'Hàng lỗi'
                  AND k.TrangThai IN ('HOAT_DONG', 'Hoạt động') FOR UPDATE", [$kho, $bt])->fetch();
            if (!$stock || (float) $qty > (float) $stock['soLuongTon']) {
                throw new DomainException("$bt: Số lượng xử lý vượt tồn kho hoặc hàng không còn trong kho lỗi.");
            }
            if ($stock['DonViTinh'] === 'Cái' && floor((float) $qty) !== (float) $qty) {
                throw new DomainException("$bt: Hàng có đơn vị Cái phải nhập số nguyên.");
            }
            TruyVan::query($db, 'INSERT INTO chitiethanghoantra
                (MaBienBan, MaHang, SoLuong, MaKho, MaBienThe, PhuongAn, LyDoXuLy, GhiChu) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$id, $stock['maHangHoa'], $qty, $kho, $bt, $pa, $lyDo, $note]);
            $count++;
        }
        if ($gui && !$count) {
            throw new DomainException('Chọn ít nhất một dòng hàng cần xử lý.');
        }
    }
}
