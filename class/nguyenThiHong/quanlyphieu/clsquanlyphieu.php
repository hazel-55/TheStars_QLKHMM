<?php
declare(strict_types=1);

require_once __DIR__ . '/../phieunhapxuat/clsphieunhapxuat.php';

class QuanLyPhieu
{
    public const LOAI = ['NHAP' => 'Nhập kho', 'XUAT' => 'Xuất kho', 'CHUYEN' => 'Chuyển kho'];
    public const TRANG_THAI = [
        'NHAP' => 'Nháp',
        'DA_XAC_NHAN' => 'Đã xác nhận',
        'HOAN_THANH' => 'Hoàn thành',
        'CHO_PHE_DUYET' => 'Chờ phê duyệt',
        'DA_DUYET' => 'Đã duyệt',
        'TU_CHOI' => 'Từ chối',
        'DA_HUY' => 'Đã hủy',
    ];

    private const NGUON_PHIEU = "
        SELECT p.maPhieu, p.loaiPhieu, p.maLenhDP, p.maKho AS maKhoXuat, NULL AS maKhoNhap,
               p.ngayLap, p.trangThai, p.maNguoiLap, p.thoiGianXacNhan, p.ghiChu, NULL AS lyDo, NULL AS lyDoTuChoi
        FROM phieunhapxuatkho p
        UNION ALL
        SELECT c.maYeuCau, 'CHUYEN', NULL, c.maKhoXuat, c.maKhoNhap, c.ngayLap, c.trangThai,
               c.maNguoiLap, c.ngayXuLy, c.ghiChu, c.lyDoChuyen, c.lyDoTuChoi
        FROM yeucauchuyenkho c";

    public function __construct(private mysqli $conn)
    {
    }

    public function layDanhSachKho(): array
    {
        return $this->conn->query('SELECT MaKho, TenKho FROM kho ORDER BY TenKho, MaKho')->fetch_all(MYSQLI_ASSOC);
    }

    public static function tenTrangThai(string $loai, string $trangThai): string
    {
        $maHienThi = $loai === 'XUAT' && $trangThai === 'DA_XAC_NHAN' ? 'HOAN_THANH' : $trangThai;
        return self::TRANG_THAI[$maHienThi] ?? $trangThai;
    }

    public function layDanhSachPhieu(array $boLoc): array
    {
        $where = [];
        $params = [];
        foreach (['ma' => 'p.maPhieu LIKE ?', 'loai' => 'p.loaiPhieu = ?'] as $key => $dieuKien) {
            if (($boLoc[$key] ?? '') !== '') {
                $where[] = $dieuKien;
                $params[] = $key === 'ma' ? '%' . $boLoc[$key] . '%' : $boLoc[$key];
            }
        }
        $trangThai = $boLoc['trangThai'] ?? '';
        if ($trangThai === 'HOAN_THANH') {
            $where[] = "p.loaiPhieu = 'XUAT' AND p.trangThai = 'DA_XAC_NHAN'";
        } elseif ($trangThai !== '') {
            $where[] = 'p.trangThai = ?';
            $params[] = $trangThai;
            if ($trangThai === 'DA_XAC_NHAN') {
                $where[] = "p.loaiPhieu <> 'XUAT'";
            }
        }
        if (($boLoc['maKho'] ?? '') !== '') {
            $where[] = '(p.maKhoXuat = ? OR p.maKhoNhap = ?)';
            $params[] = $boLoc['maKho'];
            $params[] = $boLoc['maKho'];
        }

        return $this->truyVanPhieu($where, $params, 'ORDER BY p.ngayLap DESC, p.maPhieu DESC, p.loaiPhieu');
    }

    public function layChiTietPhieu(string $loai, string $maPhieu): ?array
    {
        if (!isset(self::LOAI[$loai])) {
            return null;
        }
        $phieu = $this->truyVanPhieu(
            ['p.loaiPhieu = ?', 'p.maPhieu = ?'], [$loai, $maPhieu], 'LIMIT 1'
        )[0] ?? null;
        if (!$phieu) {
            return null;
        }

        if ($loai === 'CHUYEN') {
            $sql = "SELECT h.MaHang, h.TenHang, h.DonViTinh, b.mauSac, b.kichThuoc, b.kieuDang,
                           d.maBienThe, d.soLuongChuyen AS soLuong, d.ghiChu
                    FROM chitietyeucauchuyenkho d
                    LEFT JOIN bienthehanghoa b ON b.maBienThe = d.maBienThe
                    LEFT JOIN hanghoa h ON h.MaHang = b.maHangHoa
                    WHERE d.maYeuCau = ? ORDER BY d.maBienThe";
        } else {
            $sql = "SELECT COALESCE(h.MaHang, l.maNguyenLieu) AS MaHang, h.TenHang, h.DonViTinh,
                           b.mauSac, b.kichThuoc, b.kieuDang, d.maBienThe, d.maViTri,
                           d.soLuongTheoLenh AS soLuong, d.soLuongThucTe, d.ghiChu
                    FROM chitietnhapxuat d
                    JOIN chitietdieuphoi l ON l.maLenh = d.maLenhDP AND l.sttDong = d.sttDong
                    LEFT JOIN bienthehanghoa b ON b.maBienThe = d.maBienThe
                    LEFT JOIN hanghoa h ON h.MaHang = COALESCE(b.maHangHoa, NULLIF(l.maNguyenLieu, ''))
                    WHERE d.maPhieu = ? ORDER BY d.sttDong";
        }
        $phieu['chiTiet'] = $this->conn->execute_query($sql, [$maPhieu])->fetch_all(MYSQLI_ASSOC);
        if ($phieu['trangThai'] === 'DA_HUY') {
            $phieu['huy'] = $this->conn->execute_query(
                'SELECT h.lyDoHuy, h.thoiGianHuy, n.HoTen AS tenNguoiHuy FROM huyphieukho h
                 JOIN nguoidung n ON n.MaNguoiDung = h.maNguoiHuy WHERE h.loaiPhieu = ? AND h.maPhieu = ?',
                [$loai, $maPhieu]
            )->fetch_assoc();
        }
        if ($loai === 'XUAT') {
            $maBienThe = array_values(array_unique(array_filter(array_column($phieu['chiTiet'], 'maBienThe'))));
            $phieu['viTriHienTai'] = (new PhieuNhapXuat($this->conn))->layViTriBienThe($phieu['maKhoXuat'], $maBienThe);
        }
        return $phieu;
    }

    public static function coTheHuy(string $loai, string $trangThai): bool
    {
        return match ($loai) {
            'NHAP', 'XUAT' => in_array($trangThai, ['NHAP', 'DA_XAC_NHAN'], true),
            'CHUYEN' => in_array($trangThai, ['NHAP', 'CHO_PHE_DUYET', 'DA_DUYET'], true),
            default => false,
        };
    }

    public function huyPhieu(string $loai, string $maPhieu, string $maNguoiHuy, string $lyDo): void
    {
        $lyDo = trim($lyDo);
        if ($lyDo === '' || mb_strlen($lyDo, 'UTF-8') > 500) {
            throw new DomainException('Nhập lý do hủy từ 1 đến 500 ký tự.');
        }
        $this->conn->begin_transaction();
        try {
            $maLenh = null;
            if ($loai === 'CHUYEN') {
                $phieu = $this->conn->execute_query(
                    'SELECT * FROM yeucauchuyenkho WHERE maYeuCau = ? FOR UPDATE', [$maPhieu]
                )->fetch_assoc();
            } else {
                $maLenh = $this->conn->execute_query(
                    'SELECT maLenhDP FROM phieunhapxuatkho WHERE maPhieu = ? AND loaiPhieu = ?', [$maPhieu, $loai]
                )->fetch_column();
                if (!$maLenh) {
                    throw new DomainException('Không tìm thấy phiếu kho.');
                }
                // Cùng thứ tự khóa với luồng xác nhận phiếu.
                $this->conn->execute_query('SELECT maLenh FROM lenhdieuphoi WHERE maLenh = ? FOR UPDATE', [$maLenh]);
                $phieu = $this->conn->execute_query(
                    'SELECT * FROM phieunhapxuatkho WHERE maPhieu = ? AND loaiPhieu = ? FOR UPDATE', [$maPhieu, $loai]
                )->fetch_assoc();
            }
            if (!$phieu || !self::coTheHuy($loai, $phieu['trangThai'])) {
                throw new DomainException('Phiếu không còn ở trạng thái có thể hủy.');
            }

            if ($phieu['trangThai'] === 'DA_XAC_NHAN') {
                $bienDong = $this->conn->execute_query(
                    'SELECT maKho, maBienThe, -soLuongThayDoi AS delta FROM lichsubiendongtonkho
                     WHERE khoaSuKien = ? AND maChungTu = ? AND maKho = ? AND loaiBienDong = ?
                     ORDER BY maKho, maBienThe',
                    ['PNX:' . $maPhieu, $maPhieu, $phieu['maKho'], $loai]
                )->fetch_all(MYSQLI_ASSOC);
                $soLuongThucTe = array_column($this->conn->execute_query(
                    'SELECT maBienThe, SUM(soLuongThucTe) AS soLuong FROM chitietnhapxuat
                     WHERE maPhieu = ? GROUP BY maBienThe',
                    [$maPhieu]
                )->fetch_all(MYSQLI_ASSOC), 'soLuong', 'maBienThe');
                if (!$bienDong || count($bienDong) !== count($soLuongThucTe)) {
                    throw new DomainException('Lịch sử tồn kho gốc chưa đủ để hoàn tác toàn bộ phiếu.');
                }
                foreach ($bienDong as $dong) {
                    $soLuong = (int) ($soLuongThucTe[$dong['maBienThe']] ?? 0);
                    if ($soLuong <= 0 || (int) $dong['delta'] !== ($loai === 'XUAT' ? $soLuong : -$soLuong)) {
                        throw new DomainException('Lịch sử tồn kho gốc không khớp số lượng trên phiếu.');
                    }
                }
                $this->hoanTacTonKho($loai, $maPhieu, $maNguoiHuy, $bienDong);
            } elseif ($loai === 'CHUYEN' && $phieu['trangThai'] === 'DA_DUYET') {
                // Duyệt yêu cầu chuyển kho hiện chỉ đổi trạng thái. Chỉ đảo các biến động đã thực sự ghi.
                $bienDong = $this->conn->execute_query(
                    "SELECT maKho, maBienThe, -SUM(soLuongThayDoi) AS delta
                     FROM lichsubiendongtonkho
                     WHERE maChungTu = ? AND ((maKho = ? AND loaiBienDong = 'XUAT') OR (maKho = ? AND loaiBienDong = 'NHAP'))
                     GROUP BY maKho, maBienThe ORDER BY maKho, maBienThe",
                    [$maPhieu, $phieu['maKhoXuat'], $phieu['maKhoNhap']]
                )->fetch_all(MYSQLI_ASSOC);
                $this->hoanTacTonKho($loai, $maPhieu, $maNguoiHuy, $bienDong);
            }

            $this->conn->execute_query(
                'INSERT INTO huyphieukho (loaiPhieu, maPhieu, maNguoiHuy, lyDoHuy) VALUES (?, ?, ?, ?)',
                [$loai, $maPhieu, $maNguoiHuy, $lyDo]
            );
            if ($loai === 'CHUYEN') {
                $this->conn->execute_query("UPDATE yeucauchuyenkho SET trangThai = 'DA_HUY' WHERE maYeuCau = ?", [$maPhieu]);
            } else {
                $this->conn->execute_query("UPDATE phieunhapxuatkho SET trangThai = 'DA_HUY' WHERE maPhieu = ?", [$maPhieu]);
                $this->conn->execute_query("UPDATE lenhdieuphoi SET trangThai = 'Đã hủy' WHERE maLenh = ?", [$maLenh]);
            }
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    private function hoanTacTonKho(string $loai, string $maPhieu, string $maNguoiHuy, array $bienDong): void
    {
        foreach ($bienDong as $dong) {
            $maKho = $dong['maKho'];
            $maBienThe = $dong['maBienThe'];
            $delta = (int) $dong['delta'];
            if ($delta === 0) {
                continue;
            }
            if ($delta > 0) {
                $this->conn->execute_query(
                    'INSERT INTO tonkho (maKho, maBienThe) VALUES (?, ?) ON DUPLICATE KEY UPDATE soLuongTon = soLuongTon',
                    [$maKho, $maBienThe]
                );
            }
            $ton = $this->conn->execute_query(
                'SELECT soLuongTon, soLuongGiuCho FROM tonkho WHERE maKho = ? AND maBienThe = ? FOR UPDATE',
                [$maKho, $maBienThe]
            )->fetch_assoc();
            $truoc = (int) ($ton['soLuongTon'] ?? 0);
            $sau = $truoc + $delta;
            if ($delta < 0 && $sau < max(0, (int) ($ton['soLuongGiuCho'] ?? 0))) {
                throw new DomainException('Kho ' . $maKho . ' không đủ tồn khả dụng để hoàn tác biến thể ' . $maBienThe . '.');
            }
            if ($sau > 2147483647) {
                throw new DomainException('Tồn kho sau hoàn tác vượt giới hạn cho biến thể ' . $maBienThe . '.');
            }
            $this->conn->execute_query(
                'UPDATE tonkho SET soLuongTon = ?, ngayCapNhat = NOW(), phienBan = COALESCE(phienBan, 0) + 1
                 WHERE maKho = ? AND maBienThe = ?', [$sau, $maKho, $maBienThe]
            );
            $this->conn->execute_query(
                'INSERT INTO lichsubiendongtonkho
                 (maKho, maBienThe, loaiBienDong, khoaSuKien, maChungTu, soLuongTruoc, soLuongSau, maNguoiThucHien)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$maKho, $maBienThe, $delta > 0 ? 'NHAP' : 'XUAT', 'HUY:' . $loai . ':' . $maPhieu,
                    $maPhieu, $truoc, $sau, $maNguoiHuy]
            );
        }
    }

    private function truyVanPhieu(array $where, array $params, string $cuoiCau): array
    {
        $dieuKien = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        return $this->conn->execute_query(
            'SELECT p.*, kx.TenKho AS tenKhoXuat, kn.TenKho AS tenKhoNhap, n.HoTen AS tenNguoiLap
             FROM (' . self::NGUON_PHIEU . ") p
             LEFT JOIN kho kx ON kx.MaKho = p.maKhoXuat
             LEFT JOIN kho kn ON kn.MaKho = p.maKhoNhap
             LEFT JOIN nguoidung n ON n.MaNguoiDung = p.maNguoiLap
             $dieuKien $cuoiCau",
            $params
        )->fetch_all(MYSQLI_ASSOC);
    }
}
