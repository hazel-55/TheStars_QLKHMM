<?php
declare(strict_types=1);

final class KeHoachSanXuat
{
    private mysqli $db;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    private function truyVan(
        string $sql,
        string $types = '',
        array $params = []
    ): mysqli_stmt {
        $stmt = $this->db->prepare($sql);

        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        return $stmt;
    }

    private function danhSach(
        string $sql,
        string $types = '',
        array $params = []
    ): array {
        $stmt = $this->truyVan($sql, $types, $params);
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    // Lấy danh sách xưởng sản xuất
    public function layXuongSanXuat(): array
    {
        return $this->danhSach(
            "SELECT MaXuong, TenXuong
             FROM xuongsanxuat
             ORDER BY MaXuong"
        );
    }

    // Lấy danh sách thành phẩm
    public function layThanhPham(): array
    {
        return $this->danhSach(
            "SELECT MaThanhPham, TenThanhPham, DonViTinh
             FROM thanhpham
             ORDER BY TenThanhPham"
        );
    }

    // Lấy danh sách nguyên liệu
    public function layNguyenLieu(): array
    {
        return $this->danhSach(
            "SELECT MaNguyenLieu, TenNguyenLieu, DonViTinh
             FROM nguyenlieu
             ORDER BY TenNguyenLieu"
        );
    }

    // Lấy danh sách kế hoạch sản xuất
    public function layDanhSachKeHoach(): array
    {
        return $this->danhSach(
            "SELECT kh.*, x.TenXuong, tp.TenThanhPham
             FROM kehoachsanxuat kh
             LEFT JOIN xuongsanxuat x
                ON kh.MaXuong = x.MaXuong
             LEFT JOIN thanhpham tp
                ON kh.MaThanhPham = tp.MaThanhPham
             ORDER BY kh.NgayLap DESC, kh.MaKeHoach DESC"
        );
    }

    // Lấy thông tin một kế hoạch
    public function layKeHoach(string $maKeHoach): ?array
    {
        $rows = $this->danhSach(
            "SELECT kh.*, x.TenXuong, tp.TenThanhPham
             FROM kehoachsanxuat kh
             LEFT JOIN xuongsanxuat x
                ON kh.MaXuong = x.MaXuong
             LEFT JOIN thanhpham tp
                ON kh.MaThanhPham = tp.MaThanhPham
             WHERE kh.MaKeHoach = ?",
            's',
            [$maKeHoach]
        );

        return $rows[0] ?? null;
    }

    // Lấy chi tiết nguyên liệu của kế hoạch
    public function layChiTiet(string $maKeHoach): array
    {
        return $this->danhSach(
            "SELECT ct.*, nl.TenNguyenLieu, nl.DonViTinh
             FROM chitietkehoachsanxuat ct
             LEFT JOIN nguyenlieu nl
                ON ct.MaNguyenLieu = nl.MaNguyenLieu
             WHERE ct.MaKeHoach = ?",
            's',
            [$maKeHoach]
        );
    }

    // Thống kê số lượng kế hoạch
    public function layThongKe(): array
    {
        $rows = $this->danhSach(
            "SELECT COUNT(*) AS Tong,
                COALESCE(SUM(
                    TrangThaiPheDuyet = 'Bản nháp'
                ), 0) AS Nhap,
                COALESCE(SUM(
                    TrangThaiPheDuyet IN (
                        'Chờ phê duyệt', 'Cho duyet'
                    )
                ), 0) AS ChoDuyet,
                COALESCE(SUM(
                    TrangThaiPheDuyet IN (
                        'Đã phê duyệt', 'Da duyet'
                    )
                ), 0) AS DaDuyet
             FROM kehoachsanxuat"
        );

        return $rows[0];
    }
    private function thucThi(
        string $sql,
        string $types = '',
        array $params = []
    ): void {
        $stmt = $this->truyVan($sql, $types, $params);
        $stmt->close();
    }

    // Tạo mã kế hoạch sản xuất
    private function taoMaKeHoach(): string
    {
        return 'KH' . date('ymd')
            . strtoupper(bin2hex(random_bytes(5)));
    }

    // Tạo mã chi tiết kế hoạch
    private function taoMaChiTiet(): string
    {
        return 'CTKH'
            . strtoupper(bin2hex(random_bytes(8)));
    }
    public function luuKeHoach(
        array $duLieu,
        array $nguyenLieu,
        string $trangThai = 'Bản nháp'
    ): string {
        if (
            !in_array($trangThai, [
                'Bản nháp',
                'Chờ phê duyệt'
            ], true)
        ) {
            throw new InvalidArgumentException(
                'Trạng thái không hợp lệ.'
            );
        }

        $maKeHoach = $this->taoMaKeHoach();

        $this->db->begin_transaction();

        try {
            $this->thucThi(
                "INSERT INTO kehoachsanxuat
            (
                MaKeHoach,
                MaXuong,
                NgayLap,
                TrangThaiPheDuyet,
                MaThanhPham,
                SoLuongThanhPham,
                NgayBatDau,
                NgayKetThuc,
                GhiChu
            )
            VALUES (?, ?, CURDATE(), ?, ?, ?, ?, ?, ?)",
                'sssidsss',
                [
                    $maKeHoach,
                    $duLieu['MaXuong'],
                    $trangThai,
                    $duLieu['MaThanhPham'],
                    $duLieu['SoLuongThanhPham'],
                    $duLieu['NgayBatDau'],
                    $duLieu['NgayKetThuc'],
                    $duLieu['GhiChu']
                ]
            );

            foreach ($nguyenLieu as $nl) {
                $this->thucThi(
                    "INSERT INTO chitietkehoachsanxuat
                (
                    MaChiTietKeHoach,
                    MaKeHoach,
                    MaNguyenLieu,
                    SoLuongCanXuat
                )
                VALUES (?, ?, ?, ?)",
                    'sssd',
                    [
                        $this->taoMaChiTiet(),
                        $maKeHoach,
                        $nl['MaNguyenLieu'],
                        $nl['SoLuongCanXuat']
                    ]
                );
            }

            $this->db->commit();

            return $maKeHoach;

        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    private function kiemTraBanNhap(
        string $maKeHoach
    ): void {
        $rows = $this->danhSach(
            "SELECT TrangThaiPheDuyet
         FROM kehoachsanxuat
         WHERE MaKeHoach = ?
         FOR UPDATE",
            's',
            [$maKeHoach]
        );

        $keHoach = $rows[0] ?? null;

        if (!$keHoach) {
            throw new RuntimeException(
                'Không tìm thấy kế hoạch sản xuất.'
            );
        }

        if ($keHoach['TrangThaiPheDuyet'] !== 'Bản nháp') {
            throw new RuntimeException(
                'Chỉ được thao tác với kế hoạch bản nháp.'
            );
        }
    }
    public function capNhatKeHoach(
        string $maKeHoach,
        array $duLieu,
        array $nguyenLieu
    ): void {
        $this->db->begin_transaction();

        try {
            $this->kiemTraBanNhap($maKeHoach);

            $this->thucThi(
                "UPDATE kehoachsanxuat
             SET MaXuong = ?,
                 MaThanhPham = ?,
                 SoLuongThanhPham = ?,
                 NgayBatDau = ?,
                 NgayKetThuc = ?,
                 GhiChu = ?
             WHERE MaKeHoach = ?",
                'sidssss',
                [
                    $duLieu['MaXuong'],
                    $duLieu['MaThanhPham'],
                    $duLieu['SoLuongThanhPham'],
                    $duLieu['NgayBatDau'],
                    $duLieu['NgayKetThuc'],
                    $duLieu['GhiChu'],
                    $maKeHoach
                ]
            );

            $this->thucThi(
                "DELETE FROM chitietkehoachsanxuat
             WHERE MaKeHoach = ?",
                's',
                [$maKeHoach]
            );

            foreach ($nguyenLieu as $nl) {
                $this->thucThi(
                    "INSERT INTO chitietkehoachsanxuat
                (
                    MaChiTietKeHoach,
                    MaKeHoach,
                    MaNguyenLieu,
                    SoLuongCanXuat
                )
                VALUES (?, ?, ?, ?)",
                    'sssd',
                    [
                        $this->taoMaChiTiet(),
                        $maKeHoach,
                        $nl['MaNguyenLieu'],
                        $nl['SoLuongCanXuat']
                    ]
                );
            }

            $this->db->commit();

        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    public function xoaBanNhap(
        string $maKeHoach
    ): void {
        $this->db->begin_transaction();

        try {
            $this->kiemTraBanNhap($maKeHoach);

            $this->thucThi(
                "DELETE FROM chitietkehoachsanxuat
             WHERE MaKeHoach = ?",
                's',
                [$maKeHoach]
            );

            $this->thucThi(
                "DELETE FROM kehoachsanxuat
             WHERE MaKeHoach = ?",
                's',
                [$maKeHoach]
            );

            $this->db->commit();

        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    public function guiPheDuyet(
        string $maKeHoach
    ): void {
        $this->db->begin_transaction();

        try {
            $this->kiemTraBanNhap($maKeHoach);

            $this->thucThi(
                "UPDATE kehoachsanxuat
             SET TrangThaiPheDuyet = 'Chờ phê duyệt',
                 NgayPheDuyet = NULL
             WHERE MaKeHoach = ?",
                's',
                [$maKeHoach]
            );

            $this->db->commit();

        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}
