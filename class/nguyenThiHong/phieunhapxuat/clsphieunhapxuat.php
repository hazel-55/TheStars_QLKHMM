<?php

require_once __DIR__ . '/../../leHoangYen/tiepnhanlenhdp/clstiepnhanlenhdp.php';

class PhieuNhapXuat
{
    private TiepNhanLenhDP $lenhDieuPhoi;
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
        $this->lenhDieuPhoi = new TiepNhanLenhDP($conn);
    }

    public function layDanhSachLenhDaTiepNhan(string $maNhanVien, string $maLenh = '', string $loai = '', string $trangThai = ''): array
    {
        try {
            $danhSach = $this->lenhDieuPhoi->layDanhSachLenhTheoNhanVien($maNhanVien, true);
            $stmt = $this->conn->prepare('SELECT TenKho FROM Kho WHERE MaNhanVienKho = ? ORDER BY MaKho LIMIT 1');
            $stmt->bind_param('s', $maNhanVien);
            $stmt->execute();
            $tenKho = $stmt->get_result()->fetch_assoc()['TenKho'] ?? 'Chưa xác định';
            $stmt->close();
        } catch (Throwable $e) {
            error_log($e->getMessage());

            return [
                'danhSachLenh' => [],
                'loi' => 'Không thể tải danh sách lệnh đã tiếp nhận.',
            ];
        }

        $ketQua = [];
        foreach ($danhSach as $lenh) {
            $phieu = $_SESSION['phieuNhapXuat'][$maNhanVien][$lenh['maLenh']] ?? [];
            $lenh['trangThaiPhieu'] = match (true) {
                trim($lenh['trangThai']) === 'Hoàn thành', isset($phieu['ngayTao']) => 'Hoàn thành',
                isset($phieu['ghiChu']) => 'Đang thực hiện',
                default => 'Đã tiếp nhận',
            };
            $lenh['loaiNghiepVuHienThi'] = match ($lenh['loaiNghiepVu']) {
                'NHAP' => 'Nhập kho',
                'XUAT' => !empty($lenh['maYCXTP']) ? 'Xuất thành phẩm'
                    : (!empty($lenh['maYCXNL']) ? 'Xuất nguyên liệu' : 'Xuất kho'),
                default => $lenh['loaiNghiepVu'],
            };
            $lenh['tenKho'] = $tenKho;
            if (($maLenh === '' || stripos($lenh['maLenh'], $maLenh) !== false)
                && ($loai === '' || $lenh['loaiNghiepVuHienThi'] === $loai)
                && ($trangThai === '' || $lenh['trangThaiPhieu'] === $trangThai)) {
                $ketQua[] = $lenh;
            }
        }

        return ['danhSachLenh' => $ketQua, 'loi' => ''];
    }

    public function layThongTinLapPhieu(string $maNhanVien, string $maLenh): ?array
    {
        $lenh = $this->lenhDieuPhoi->layChiTietLenh($maLenh, $maNhanVien);
        if (!$lenh || trim($lenh['trangThai']) !== 'Đã tiếp nhận'
            || !in_array($lenh['loaiNghiepVu'], ['NHAP', 'XUAT'], true)) {
            return null;
        }

        return [
            'lenh' => $lenh,
            'phieu' => $_SESSION['phieuNhapXuat'][$maNhanVien][$maLenh] ?? [],
        ];
    }

    public function luuPhieuTrongPhien(string $maNhanVien, string $maLenh, string $ghiChu, bool $taoPhieu): bool
    {
        $thongTin = $this->layThongTinLapPhieu($maNhanVien, $maLenh);
        if (!$thongTin || isset($thongTin['phieu']['ngayTao'])) {
            return false;
        }

        $phieu = ['ghiChu' => mb_substr(trim($ghiChu), 0, 500)];
        if ($taoPhieu) {
            $phieu['ngayTao'] = date('d/m/Y H:i');
        }
        $_SESSION['phieuNhapXuat'][$maNhanVien][$maLenh] = $phieu;
        return true;
    }
}
