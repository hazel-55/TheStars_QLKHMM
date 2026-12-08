<?php
declare(strict_types=1);

class HangHoa
{
    private mysqli $conn;

    public function __construct(mysqli $conn, private ?string $maNhanVienKho = null)
    {
        $this->conn = $conn;
    }

    public function layDanhSachDanhMuc(): array
    {
        $sql = "SELECT maDanhMuc, tenDanhMuc, maloaihang
                FROM danhmuchanghoa
                ORDER BY tenDanhMuc";

        return $this->conn->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    public function layDanhSachKho(): array
    {
        return $this->conn->execute_query(
            'SELECT MaKho, TenKho, LoaiKho FROM kho WHERE (? IS NULL OR MaNhanVienKho = ?) ORDER BY TenKho',
            [$this->maNhanVienKho, $this->maNhanVienKho]
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function layDanhSachViTriKho(): array
    {
        return $this->conn->query(
            'SELECT maViTri, maKho, tang, day, ke FROM vitrikho ORDER BY maKho, tang, day, ke, maViTri'
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function layDanhSachHangHoa(
        string $tuKhoa = '',
        string $maDanhMuc = '',
        string $maKho = ''
    ): array {
        $sql = "SELECT h.*,
                       COALESCE(d.tenDanhMuc, h.DanhMuc) AS tenDanhMuc,
                       COALESCE((
                           SELECT SUM(t.soLuongTon)
                           FROM bienthehanghoa b
                           JOIN tonkho t ON t.maBienThe = b.maBienThe
                           JOIN kho k ON k.MaKho = t.maKho
                           WHERE b.maHangHoa = h.MaHang
                           AND (? IS NULL OR (k.MaNhanVienKho = ? AND (? = '' OR t.maKho = ?)))
                       ), 0) AS soLuongTon
                FROM hanghoa h
                LEFT JOIN danhmuchanghoa d
                    ON d.maDanhMuc = h.maDanhMuc
                WHERE (h.MaHang LIKE ? OR h.TenHang LIKE ?)
                AND (? = '' OR h.maDanhMuc = ?)
                AND (
                    (? IS NULL AND ? = '') OR EXISTS (
                        SELECT 1
                        FROM bienthehanghoa b
                        JOIN tonkho t ON t.maBienThe = b.maBienThe
                        JOIN kho k ON k.MaKho = t.maKho
                        WHERE b.maHangHoa = h.MaHang
                        AND (? IS NULL OR k.MaNhanVienKho = ?)
                        AND (? = '' OR t.maKho = ?)
                    )
                )
                ORDER BY h.MaHang";

        $timKiem = '%' . $tuKhoa . '%';

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param(
            "ssssssssssssss",
            $this->maNhanVienKho,
            $this->maNhanVienKho,
            $maKho,
            $maKho,
            $timKiem,
            $timKiem,
            $maDanhMuc,
            $maDanhMuc,
            $this->maNhanVienKho,
            $maKho,
            $this->maNhanVienKho,
            $this->maNhanVienKho,
            $maKho,
            $maKho
        );

        $stmt->execute();
        $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $data;
    }

    public function layThongTinHangHoa(string $maHang): ?array
    {
        $sql = "SELECT h.*,
                       COALESCE(d.tenDanhMuc, h.DanhMuc) AS tenDanhMuc,
                       l.tenloaihang AS tenLoaiHang
                FROM hanghoa h
                LEFT JOIN danhmuchanghoa d
                    ON d.maDanhMuc = h.maDanhMuc
                LEFT JOIN loaihang l ON l.id_loaihang = d.maloaihang
                WHERE h.MaHang = ?
                AND (? IS NULL OR EXISTS (
                    SELECT 1 FROM bienthehanghoa b
                    JOIN tonkho t ON t.maBienThe = b.maBienThe
                    JOIN kho k ON k.MaKho = t.maKho
                    WHERE b.maHangHoa = h.MaHang AND k.MaNhanVienKho = ?
                ))
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sss", $maHang, $this->maNhanVienKho, $this->maNhanVienKho);
        $stmt->execute();

        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $data ?: null;
    }

    public function layBienThe(string $maHang): array
    {
        $sql = "SELECT b.*
                FROM bienthehanghoa b
                WHERE b.maHangHoa = ?
                AND (? IS NULL OR EXISTS (
                    SELECT 1 FROM tonkho t
                    JOIN kho k ON k.MaKho = t.maKho
                    WHERE t.maBienThe = b.maBienThe AND k.MaNhanVienKho = ?
                ))
                ORDER BY b.maBienThe";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sss", $maHang, $this->maNhanVienKho, $this->maNhanVienKho);
        $stmt->execute();

        $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $data;
    }

    public function layTonKho(string $maHang): array
    {
        $sql = "SELECT k.MaKho, k.TenKho,
                       b.maBienThe, b.mauSac, b.kichThuoc,
                       t.soLuongTon, t.soLuongGiuCho,
                       (
                           SELECT GROUP_CONCAT(
                               COALESCE(NULLIF(CONCAT_WS(' · ',
                                   CONCAT('Tầng ', NULLIF(vt.tang, '')),
                                   CONCAT('Dãy ', NULLIF(vt.day, '')),
                                   CONCAT('Kệ ', NULLIF(vt.ke, ''))
                               ), ''), vt.maViTri)
                               ORDER BY vt.tang, vt.day, vt.ke, vt.maViTri SEPARATOR ', '
                           )
                           FROM vitribienthe vb
                           JOIN vitrikho vt ON vt.maViTri = vb.maViTri
                           WHERE vb.maBienThe = b.maBienThe AND vt.maKho = t.maKho
                       ) AS viTriLuuTru
                FROM tonkho t
                JOIN bienthehanghoa b
                    ON b.maBienThe = t.maBienThe
                JOIN kho k ON k.MaKho = t.maKho
                WHERE b.maHangHoa = ?
                AND (? IS NULL OR k.MaNhanVienKho = ?)
                ORDER BY k.TenKho, b.maBienThe";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sss", $maHang, $this->maNhanVienKho, $this->maNhanVienKho);
        $stmt->execute();

        $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $data;
    }

    public function chuanHoaDuLieu(array $data): array
    {
        $ketQua = [];

        $cacTruong = [
            'TenHang',
            'maDanhMuc',
            'DonViTinh',
            'kieuDang',
            'mauSac',
            'kichThuoc',
            'trangThai',
            'moTa'
        ];

        foreach ($cacTruong as $truong) {
            $giaTri = $data[$truong] ?? '';
            $ketQua[$truong] = is_string($giaTri)
                ? trim($giaTri) : '';
        }

        return $ketQua;
    }

    public function kiemTraDuLieu(array $data): array
    {
        $loi = [];

        if ($data['TenHang'] === '' ||
            mb_strlen($data['TenHang']) > 150) {
            $loi['TenHang'] = 'Tên hàng hóa không hợp lệ.';
        }

        if ($data['maDanhMuc'] === '') {
            $loi['maDanhMuc'] = 'Vui lòng chọn danh mục hàng hóa.';
        }

        if ($data['DonViTinh'] === '' ||
            mb_strlen($data['DonViTinh']) > 20) {
            $loi['DonViTinh'] = 'Đơn vị tính không hợp lệ.';
        }

        if (mb_strlen($data['kieuDang']) > 100) {
            $loi['kieuDang'] = 'Kiểu dáng không vượt quá 100 ký tự.';
        }

        if (mb_strlen($data['mauSac']) > 50) {
            $loi['mauSac'] = 'Màu sắc không vượt quá 50 ký tự.';
        }

        if (mb_strlen($data['kichThuoc']) > 50) {
            $loi['kichThuoc'] = 'Kích thước không vượt quá 50 ký tự.';
        }

        if (mb_strlen($data['moTa']) > 500) {
            $loi['moTa'] = 'Mô tả không vượt quá 500 ký tự.';
        }

        if (!in_array(
            $data['trangThai'],
            ['HOAT_DONG', 'NGUNG_HOAT_DONG'],
            true
        )) {
            $loi['trangThai'] = 'Trạng thái hàng hóa không hợp lệ.';
        }

        return $loi;
    }

    private function layTenDanhMuc(string $maDanhMuc): string
    {
        $sql = "SELECT tenDanhMuc
                FROM danhmuchanghoa
                WHERE maDanhMuc = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $maDanhMuc);
        $stmt->execute();

        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$data) {
            throw new InvalidArgumentException(
                'Danh mục hàng hóa không tồn tại.'
            );
        }

        if (mb_strlen($data['tenDanhMuc']) > 50) {
            throw new InvalidArgumentException(
                'Tên danh mục vượt quá giới hạn của bảng hàng hóa.'
            );
        }

        return $data['tenDanhMuc'];
    }

    public static function khoaCapMaBienThe(mysqli $conn): bool
    {
        return (int) $conn->query(
            "SELECT GET_LOCK(CONCAT('ma-bien-the:', LEFT(SHA2(DATABASE(), 256), 48)), 5)"
        )->fetch_row()[0] === 1;
    }

    public static function moKhoaCapMaBienThe(mysqli $conn): void
    {
        $conn->query("SELECT RELEASE_LOCK(CONCAT('ma-bien-the:', LEFT(SHA2(DATABASE(), 256), 48)))");
    }

    public static function laySoBienTheTiepTheo(mysqli $conn): int
    {
        $sql = "SELECT COALESCE(MAX(CAST(SUBSTRING(maBienThe, 3) AS UNSIGNED)), 0)
                FROM bienthehanghoa
                WHERE maBienThe REGEXP '^BT[0-9]+$' FOR UPDATE";

        return (int) $conn->query($sql)->fetch_row()[0] + 1;
    }

    public static function dinhDangMaBienThe(int $soThuTu): string
    {
        return 'BT' . str_pad((string) $soThuTu, 4, '0', STR_PAD_LEFT);
    }

    public function taoMaHangHoa(): string
    {
        $sql = "SELECT COALESCE(MAX(CAST(SUBSTRING(MaHang, 3) AS UNSIGNED)), 0)
                FROM hanghoa
                WHERE MaHang REGEXP '^HH[0-9]+$'";
        $soLonNhat = (int) $this->conn->query($sql)->fetch_row()[0];

        return 'HH' . str_pad((string) ($soLonNhat + 1), 4, '0', STR_PAD_LEFT);
    }

    public function themHangHoa(
        array $data,
        ?string $maHang = null,
        array $cacMaKho = [],
        ?array $cacBienThe = null
    ): string {
        $loi = $this->kiemTraDuLieu($data);

        if (!empty($loi)) {
            throw new InvalidArgumentException(
                implode(' ', $loi)
            );
        }

        $maHang ??= $this->taoMaHangHoa();
        $tenDanhMuc = $this->layTenDanhMuc($data['maDanhMuc']);

        $cacBienThe ??= [$data];
        foreach ($cacBienThe as $bienThe) {
            if (mb_strlen($bienThe['mauSac']) > 50 || mb_strlen($bienThe['kichThuoc']) > 50) {
                throw new InvalidArgumentException('Màu sắc và kích thước của mỗi biến thể tối đa 50 ký tự.');
            }
        }

        $khoaDaCap = false;
        $this->conn->begin_transaction();

        try {
            if ($cacBienThe) {
                $khoaDaCap = self::khoaCapMaBienThe($this->conn);
                if (!$khoaDaCap) {
                    throw new InvalidArgumentException('Hệ thống đang cấp mã biến thể. Vui lòng bấm Lưu lại.');
                }
                $soBienTheTiepTheo = self::laySoBienTheTiepTheo($this->conn);
            }

            $sql = "INSERT INTO hanghoa (
                        MaHang, TenHang, DanhMuc,
                        DonViTinh, trangThai, moTa,
                        maDanhMuc, kieuDang
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param(
                "ssssssss",
                $maHang,
                $data['TenHang'],
                $tenDanhMuc,
                $data['DonViTinh'],
                $data['trangThai'],
                $data['moTa'],
                $data['maDanhMuc'],
                $data['kieuDang']
            );

            $stmt->execute();
            $stmt->close();

            $sql = "INSERT INTO bienthehanghoa (
                        maBienThe, maHangHoa, mauSac,
                        kichThuoc, trangThai
                    ) VALUES (?, ?, ?, ?, ?)";

            $stmt = $this->conn->prepare($sql);
            foreach ($cacBienThe as $bienThe) {
                $maBienThe = self::dinhDangMaBienThe($soBienTheTiepTheo);
                $soBienTheTiepTheo++;
                $mauSac = $bienThe['mauSac'] !== '' ? $bienThe['mauSac'] : 'Không áp dụng';
                $kichThuoc = $bienThe['kichThuoc'] !== '' ? $bienThe['kichThuoc'] : 'Không áp dụng';
                $stmt->execute([$maBienThe, $maHang, $mauSac, $kichThuoc, $data['trangThai']]);

                foreach ($cacMaKho as $maKho) {
                    $this->conn->execute_query(
                        'INSERT INTO tonkho (maKho, maBienThe, soLuongTon, soLuongGiuCho) VALUES (?, ?, 0, 0)',
                        [$maKho, $maBienThe]
                    );
                }
                foreach ($bienThe['maViTri'] ?? [] as $maViTri) {
                    $this->conn->execute_query(
                        'INSERT INTO vitribienthe (maViTri, maBienThe) VALUES (?, ?)',
                        [$maViTri, $maBienThe]
                    );
                }
            }
            $stmt->close();

            $this->conn->commit();

            return $maHang;

        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        } finally {
            if ($khoaDaCap) {
                self::moKhoaCapMaBienThe($this->conn);
            }
        }
    }

    public function suaHangHoa(string $maHang, array $data): void
    {
        if (!$this->layThongTinHangHoa($maHang)) {
            throw new InvalidArgumentException(
                'Không tìm thấy hàng hóa.'
            );
        }

        $loi = $this->kiemTraDuLieu($data);

        if (!empty($loi)) {
            throw new InvalidArgumentException(
                implode(' ', $loi)
            );
        }

        $tenDanhMuc = $this->layTenDanhMuc($data['maDanhMuc']);

        $sql = "UPDATE hanghoa
                SET TenHang = ?,
                    DanhMuc = ?,
                    DonViTinh = ?,
                    trangThai = ?,
                    moTa = ?,
                    maDanhMuc = ?,
                    kieuDang = ?
                WHERE MaHang = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param(
            "ssssssss",
            $data['TenHang'],
            $tenDanhMuc,
            $data['DonViTinh'],
            $data['trangThai'],
            $data['moTa'],
            $data['maDanhMuc'],
            $data['kieuDang'],
            $maHang
        );

        $stmt->execute();
        $stmt->close();
    }

    public function suaBienThe(
        string $maHang,
        string $maBienThe,
        string $mauSac,
        string $kichThuoc
    ): void {
        $mauSac = trim($mauSac);
        $kichThuoc = trim($kichThuoc);

        if (mb_strlen($mauSac) > 50 ||
            mb_strlen($kichThuoc) > 50) {
            throw new InvalidArgumentException(
                'Màu sắc hoặc kích thước không hợp lệ.'
            );
        }

        $mauSac = $mauSac !== '' ? $mauSac : 'Không áp dụng';
        $kichThuoc = $kichThuoc !== '' ? $kichThuoc : 'Không áp dụng';

        $sql = "UPDATE bienthehanghoa
                SET mauSac = ?, kichThuoc = ?
                WHERE maBienThe = ?
                AND maHangHoa = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param(
            "ssss",
            $mauSac,
            $kichThuoc,
            $maBienThe,
            $maHang
        );

        $stmt->execute();
        $stmt->close();
    }

    // Kiểm tra các bảng có khóa ngoại tham chiếu.
    private function coThamChieu(
        string $bangCha,
        string $cotCha,
        string $ma,
        array $boQua = []
    ): bool {
        $sql = "SELECT TABLE_NAME, COLUMN_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                AND REFERENCED_TABLE_SCHEMA = DATABASE()
                AND REFERENCED_TABLE_NAME = ?
                AND REFERENCED_COLUMN_NAME = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $bangCha, $cotCha);
        $stmt->execute();

        $cacBang = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        if ($bangCha === 'bienthehanghoa' && $cotCha === 'maBienThe') {
            // Các chứng từ này lưu mã biến thể mà chưa có khóa ngoại.
            $cacBang = array_merge($cacBang, [
                ['TABLE_NAME' => 'chitietdieuphoi', 'COLUMN_NAME' => 'maBienThe'],
                ['TABLE_NAME' => 'chitietdonhangkhachhang', 'COLUMN_NAME' => 'maBienThe'],
                ['TABLE_NAME' => 'chitiethanghoantra', 'COLUMN_NAME' => 'MaBienThe'],
                ['TABLE_NAME' => 'chitietyeucauxuatthanhpham', 'COLUMN_NAME' => 'maBienThe'],
            ]);
        }

        foreach ($cacBang as $bang) {
            $tenBang = $bang['TABLE_NAME'];
            $tenCot = $bang['COLUMN_NAME'];

            if (in_array($tenBang, $boQua, true)) {
                continue;
            }

            if (!preg_match('/^[a-zA-Z0-9_]+$/D', $tenBang) ||
                !preg_match('/^[a-zA-Z0-9_]+$/D', $tenCot)) {
                throw new RuntimeException(
                    'Không thể kiểm tra dữ liệu liên quan.'
                );
            }

            $sql = "SELECT 1 FROM `$tenBang`
                    WHERE `$tenCot` = ? LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $ma);
            $stmt->execute();

            $tonTai = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if ($tonTai) {
                return true;
            }
        }

        return false;
    }

    public function kiemTraDieuKienXoa(string $maHang): bool
    {
        if (!$this->layThongTinHangHoa($maHang)) {
            return false;
        }

        $sql = "SELECT 1
                FROM tonkho t
                JOIN bienthehanghoa b
                    ON b.maBienThe = t.maBienThe
                WHERE b.maHangHoa = ?
                AND (
                    t.soLuongTon <> 0
                    OR t.soLuongGiuCho <> 0
                )
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $maHang);
        $stmt->execute();

        $coTonKho = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($coTonKho) {
            return false;
        }

        if ($this->coThamChieu(
            'hanghoa',
            'MaHang',
            $maHang,
            ['bienthehanghoa']
        )) {
            return false;
        }

        foreach ($this->layBienThe($maHang) as $bienThe) {
            if ($this->coThamChieu(
                'bienthehanghoa',
                'maBienThe',
                $bienThe['maBienThe'],
                ['tonkho', 'vitribienthe']
            )) {
                return false;
            }
        }

        return true;
    }

    public function xoaHangHoa(string $maHang): void
    {
        $this->conn->begin_transaction();

        try {
            $stmt = $this->conn->prepare(
                "SELECT MaHang FROM hanghoa
                 WHERE MaHang = ? FOR UPDATE"
            );

            $stmt->bind_param("s", $maHang);
            $stmt->execute();

            $tonTai = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if (!$tonTai) {
                throw new InvalidArgumentException(
                    'Không tìm thấy hàng hóa.'
                );
            }

            if (!$this->kiemTraDieuKienXoa($maHang)) {
                throw new InvalidArgumentException(
                    'Không thể xóa hàng hóa đang được sử dụng hoặc còn số lượng tồn.'
                );
            }

            // Xóa bản ghi tồn kho bằng 0 và không giữ chỗ.
            $sql = "DELETE t FROM tonkho t
                    JOIN bienthehanghoa b
                        ON b.maBienThe = t.maBienThe
                    WHERE b.maHangHoa = ?
                    AND t.soLuongTon = 0
                    AND t.soLuongGiuCho = 0";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $maHang);
            $stmt->execute();
            $stmt->close();

            $this->conn->execute_query(
                'DELETE vb FROM vitribienthe vb
                 JOIN bienthehanghoa b ON b.maBienThe = vb.maBienThe
                 WHERE b.maHangHoa = ?',
                [$maHang]
            );

            // Xóa biến thể hàng hóa.
            $stmt = $this->conn->prepare(
                "DELETE FROM bienthehanghoa WHERE maHangHoa = ?"
            );

            $stmt->bind_param("s", $maHang);
            $stmt->execute();
            $stmt->close();

            // Xóa thông tin hàng hóa.
            $stmt = $this->conn->prepare(
                "DELETE FROM hanghoa WHERE MaHang = ?"
            );

            $stmt->bind_param("s", $maHang);
            $stmt->execute();
            $stmt->close();

            $this->conn->commit();

        } catch (Throwable $e) {
            $this->conn->rollback();

            if ($e instanceof mysqli_sql_exception &&
                (int)$e->getCode() === 1451) {
                throw new InvalidArgumentException(
                    'Hàng hóa đã phát sinh nghiệp vụ liên quan.'
                );
            }

            throw $e;
        }
    }
}
