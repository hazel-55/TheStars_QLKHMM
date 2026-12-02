<?php
declare(strict_types=1);

final class DuyDatHang
{
    public function __construct(private mysqli $db)
    {
    }

    private function run(string $sql, array $args = []): mysqli_stmt
    {
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s;
    }

    public function rows(string $sql, array $args = []): array
    {
        $s = $this->run($sql, $args);
        $r = $s->get_result()->fetch_all(MYSQLI_ASSOC);
        $s->close();
        return $r;
    }

    private function write(string $sql, array $args = []): void
    {
        $this->run($sql, $args)->close();
    }

    // Lay danh sach ke hoach da phe duyet
    public function plans(string $id = ''): array
    {
        return $this->rows(
            "SELECT k.MaKeHoach,
                    k.NgayLap,
                    k.MaXuong,
                    t.TenThanhPham
             FROM kehoachsanxuat k
             LEFT JOIN thanhpham t
                ON t.MaThanhPham = k.MaThanhPham
             WHERE k.TrangThaiPheDuyet IN (
                'Da duyet',
                'Đã duyệt',
                'Đã phê duyệt'
             )
             AND NOT EXISTS (
                SELECT 1
                FROM dathang_kehoach d
                WHERE d.MaKeHoach = k.MaKeHoach
                AND d.MaPhieu <> ?
             )
             AND EXISTS (
                SELECT 1
                FROM chitietkehoachsanxuat c
                WHERE c.MaKeHoach = k.MaKeHoach
             )
             ORDER BY k.NgayLap DESC",
            [$id]
        );
    }

    // Tong hop nhu cau nguyen lieu
    public function aggregate(array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $marks = implode(',', array_fill(0, count($ids), '?'));

        return $this->rows(
            "SELECT n.MaNguyenLieu,
                    n.TenNguyenLieu,
                    n.DonViTinh,
                    SUM(c.SoLuongCanXuat) AS SoLuongDat
             FROM chitietkehoachsanxuat c
             JOIN nguyenlieu n
                ON n.MaNguyenLieu = c.MaNguyenLieu
             JOIN kehoachsanxuat k
                ON k.MaKeHoach = c.MaKeHoach
             WHERE c.MaKeHoach IN ($marks)
             AND k.TrangThaiPheDuyet IN (
                'Da duyet',
                'Đã duyệt',
                'Đã phê duyệt'
             )
             GROUP BY n.MaNguyenLieu,
                      n.TenNguyenLieu,
                      n.DonViTinh
             ORDER BY n.MaNguyenLieu",
            $ids
        );
    }

    // Lay bao gia nha cung cap
    public function quotes(): array
    {
        return $this->rows(
            "SELECT b.*,
                    s.TenNhaCungCap,
                    s.DiaChi,
                    s.SoDienThoai
             FROM baogia b
             JOIN nhacungcap s
                USING (MaNhaCungCap)
             ORDER BY b.MaNguyenLieu,
                      b.DonGia ASC"
        );
    }

    // Danh sach phieu dat hang
    public function listing(): array
    {
        return $this->rows(
            "SELECT *
             FROM phieudathang
             ORDER BY NgayLap DESC, MaPhieu DESC"
        );
    }

    // Xem chi tiet phieu dat hang
    public function detail(string $id): array
    {
        $h = $this->rows(
            "SELECT *
             FROM phieudathang
             WHERE MaPhieu = ?",
            [$id]
        )[0] ?? null;

        if (!$h) {
            throw new RuntimeException(
                'Không tìm thấy phiếu.'
            );
        }

        return [
            'head' => $h,

            'plans' => array_column(
                $this->rows(
                    "SELECT MaKeHoach
                     FROM dathang_kehoach
                     WHERE MaPhieu = ?",
                    [$id]
                ),
                'MaKeHoach'
            ),

            'lines' => $this->rows(
                "SELECT c.*,
                        c.SoLuong AS SoLuongDat,
                        n.TenNguyenLieu,
                        n.DonViTinh,
                        s.TenNhaCungCap
                 FROM chitietdathang c
                 JOIN nguyenlieu n
                    USING (MaNguyenLieu)
                 JOIN nhacungcap s
                    USING (MaNhaCungCap)
                 WHERE c.MaPhieu = ?",
                [$id]
            )
        ];
    }

    // Kiem tra trang thai phieu nhap
    private function draft(string $id): void
    {
        $r = $this->rows(
            "SELECT TrangThai
             FROM phieudathang
             WHERE MaPhieu = ?
             FOR UPDATE",
            [$id]
        )[0] ?? [];

        if (($r['TrangThai'] ?? '') !== 'Nháp') {
            throw new RuntimeException(
                'Chỉ được sửa hoặc xóa phiếu nháp.'
            );
        }
    }

    // Luu nhap hoac gui phieu dat hang
    public function save(
        string $id,
        array $ids,
        array $sup,
        bool $send
    ): string {
        $ids = array_values(array_unique($ids));

        if (!$ids) {
            throw new RuntimeException(
                'Vui lòng chọn kế hoạch sản xuất.'
            );
        }

        $this->db->begin_transaction();

        try {
            if ($id !== '') {
                $this->draft($id);
            }

            sort($ids);

            // Kiem tra ke hoach da duyet
            foreach ($ids as $kh) {
                $r = $this->rows(
                    "SELECT TrangThaiPheDuyet
                     FROM kehoachsanxuat
                     WHERE MaKeHoach = ?
                     FOR UPDATE",
                    [$kh]
                )[0] ?? [];

                if (
                    !in_array(
                        $r['TrangThaiPheDuyet'] ?? '',
                        [
                            'Da duyet',
                            'Đã duyệt',
                            'Đã phê duyệt'
                        ],
                        true
                    )
                ) {
                    throw new RuntimeException(
                        'Kế hoạch chưa được duyệt.'
                    );
                }
            }

            // Kiem tra ke hoach da duoc dat hang
            $available = array_column(
                $this->plans($id),
                'MaKeHoach'
            );

            if (array_diff($ids, $available)) {
                throw new RuntimeException(
                    'Kế hoạch đã được chọn ở phiếu khác
                     hoặc không có nguyên liệu.'
                );
            }

            $lines = $this->aggregate($ids);

            if (!$lines) {
                throw new RuntimeException(
                    'Không có nguyên liệu cần đặt.'
                );
            }

            // Lay don gia tu database
            $quotes = [];

            foreach ($this->quotes() as $q) {
                $quotes[$q['MaNguyenLieu']]
                [$q['MaNhaCungCap']] = $q['DonGia'];
            }

            // Tao phieu moi
            if ($id === '') {
                $id = 'DH'
                    . date('ymd')
                    . strtoupper(bin2hex(random_bytes(5)));

                $this->write(
                    "INSERT INTO phieudathang
                        (MaPhieu, TrangThai)
                     VALUES (?, 'Nháp')",
                    [$id]
                );
            } else {
                // Xoa chi tiet cu khi cap nhat
                $this->write(
                    "DELETE FROM chitietdathang
                     WHERE MaPhieu = ?",
                    [$id]
                );

                $this->write(
                    "DELETE FROM dathang_kehoach
                     WHERE MaPhieu = ?",
                    [$id]
                );
            }

            // Luu lien ket ke hoach san xuat
            foreach ($ids as $kh) {
                $this->write(
                    "INSERT INTO dathang_kehoach
                        (MaPhieu, MaKeHoach)
                     VALUES (?, ?)",
                    [$id, $kh]
                );
            }

            // Luu chi tiet nguyen lieu dat hang
            foreach ($lines as $l) {
                $nl = $l['MaNguyenLieu'];
                $s = $sup[$nl] ?? '';

                $price = is_string($s)
                    ? ($quotes[$nl][$s] ?? null)
                    : null;

                if (
                    $price === null
                    || (float) $price <= 0
                    || (float) $l['SoLuongDat'] <= 0
                ) {
                    throw new RuntimeException(
                        'Chọn nhà cung cấp hợp lệ cho ' . $nl
                    );
                }

                $this->write(
                    "INSERT INTO chitietdathang (
                        MaPhieu,
                        MaNguyenLieu,
                        MaNhaCungCap,
                        SoLuong,
                        DonGia
                     )
                     VALUES (?, ?, ?, ?, ?)",
                    [
                        $id,
                        $nl,
                        $s,
                        $l['SoLuongDat'],
                        $price
                    ]
                );
            }

            // Cap nhat tong gia tri va trang thai
            $this->write(
                "UPDATE phieudathang
                 SET TongGiaTri = (
                    SELECT SUM(ThanhTien)
                    FROM chitietdathang
                    WHERE MaPhieu = ?
                 ),
                 TrangThai = ?,
                 NgayGui = IF(?, NOW(), NULL)
                 WHERE MaPhieu = ?",
                [
                    $id,
                    $send ? 'Đã gửi' : 'Nháp',
                    $send ? 1 : 0,
                    $id
                ]
            );

            $this->db->commit();

            return $id;

        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    // Xoa phieu dat hang nhap
    public function delete(string $id): void
    {
        $this->db->begin_transaction();

        try {
            $this->draft($id);

            // Xoa chi tiet truoc
            $this->write(
                "DELETE FROM chitietdathang
                 WHERE MaPhieu = ?",
                [$id]
            );

            // Xoa lien ket ke hoach
            $this->write(
                "DELETE FROM dathang_kehoach
                 WHERE MaPhieu = ?",
                [$id]
            );

            // Xoa phieu dat hang
            $this->write(
                "DELETE FROM phieudathang
                 WHERE MaPhieu = ?",
                [$id]
            );

            $this->db->commit();

        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    // Danh sach don hang da gui cho nha cung cap
    public function inbox(string $supplier): array
    {
        return $this->rows(
            "SELECT p.MaPhieu,
                    p.NgayGui,
                    c.*,
                    c.SoLuong AS SoLuongDat,
                    n.TenNguyenLieu,
                    n.DonViTinh
             FROM phieudathang p
             JOIN chitietdathang c
                USING (MaPhieu)
             JOIN nguyenlieu n
                USING (MaNguyenLieu)
             WHERE p.TrangThai = 'Đã gửi'
             AND c.MaNhaCungCap = ?
             ORDER BY p.NgayGui DESC",
            [$supplier]
        );
    }
}
