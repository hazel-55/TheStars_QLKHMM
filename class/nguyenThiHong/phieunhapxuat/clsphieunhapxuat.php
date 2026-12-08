<?php

require_once __DIR__ . '/../../leHoangYen/tiepnhanlenhdp/clstiepnhanlenhdp.php';
require_once __DIR__ . '/../../nguyenTuanKiet/quanLyHangHoa/HangHoa.php';

class PhieuNhapXuat
{
    public function __construct(private mysqli $conn)
    {
    }

    public function layDanhSachLenhDaTiepNhan(string $maNhanVien, string $maLenh = '', string $loai = '', string $trangThai = ''): array
    {
        try {
            $danhSach = $this->conn->execute_query(
                "SELECT ld.*, p.maPhieu AS maPhieuKho, p.trangThai AS trangThaiLuu,
                    COALESCE(k.TenKho, (
                        SELECT TenKho FROM kho WHERE MaNhanVienKho = ld.maNhanVienKho ORDER BY MaKho LIMIT 1
                    ), 'Chưa xác định') AS tenKho
                 FROM lenhdieuphoi ld
                 LEFT JOIN phieunhapxuatkho p ON p.maLenhDP = ld.maLenh
                 LEFT JOIN kho k ON k.MaKho = p.maKho
                 WHERE ld.maNhanVienKho = ?
                   AND (ld.trangThai IN ('Đã tiếp nhận', 'Đang thực hiện', 'Hoàn thành') OR p.trangThai IN ('DA_XAC_NHAN', 'DA_HUY'))
                 ORDER BY ld.ngayLap DESC, ld.maLenh DESC",
                [$maNhanVien]
            )->fetch_all(MYSQLI_ASSOC);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return ['danhSachLenh' => [], 'loi' => 'Không thể tải danh sách lệnh đã tiếp nhận.'];
        }

        $ketQua = [];
        foreach ($danhSach as $lenh) {
            $lenh['trangThaiPhieu'] = match (true) {
                $lenh['trangThaiLuu'] === 'DA_HUY' => 'Đã hủy',
                $lenh['trangThaiLuu'] === 'DA_XAC_NHAN', $lenh['trangThai'] === 'Hoàn thành' => 'Hoàn thành',
                $lenh['trangThaiLuu'] === 'NHAP' => 'Đang thực hiện',
                default => 'Đã tiếp nhận',
            };
            $lenh['loaiNghiepVuHienThi'] = self::tenNghiepVu($lenh);
            if (($maLenh === '' || stripos($lenh['maLenh'], $maLenh) !== false)
                && ($loai === '' || $lenh['loaiNghiepVuHienThi'] === $loai)
                && ($trangThai === '' || $lenh['trangThaiPhieu'] === $trangThai)) {
                $ketQua[] = $lenh;
            }
        }

        return ['danhSachLenh' => $ketQua, 'loi' => ''];
    }

    public static function tenNghiepVu(array $lenh): string
    {
        return match ($lenh['loaiNghiepVu']) {
            'NHAP' => 'Nhập kho',
            'XUAT' => !empty($lenh['maYCXTP']) ? 'Xuất thành phẩm'
                : (!empty($lenh['maYCXNL']) ? 'Xuất nguyên liệu'
                : (!empty($lenh['maBBHangLoi']) ? 'Xử lý hàng lỗi' : 'Xuất kho')),
            default => $lenh['loaiNghiepVu'],
        };
    }

    public function moPhieu(string $maNhanVien, string $maLenh): void
    {
        $this->conn->begin_transaction();
        try {
            $lenh = $this->khoaLenh($maNhanVien, $maLenh);
            if ($this->khoaPhieu($maLenh)) {
                $this->conn->commit();
                return;
            }

            if (!in_array(trim($lenh['trangThai']), ['Đã tiếp nhận', 'Đang thực hiện'], true)) {
                throw new DomainException('Lệnh chưa được tiếp nhận hoặc đã kết thúc.');
            }

            $loai = $lenh['loaiNghiepVu'];
            $dong = $this->conn->execute_query(
                'SELECT * FROM chitietdieuphoi WHERE maLenh = ? ORDER BY sttDong FOR UPDATE',
                [$maLenh]
            )->fetch_all(MYSQLI_ASSOC);
            if (!$dong) {
                throw new DomainException('Lệnh chưa có dòng hàng hóa.');
            }

            $maKho = $this->xacDinhKho($lenh, $dong);
            $ngayLap = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
            $maPhieu = $this->capMaPhieu($loai, $ngayLap);
            $this->conn->execute_query(
                "INSERT INTO phieunhapxuatkho (maPhieu, loaiPhieu, maLenhDP, maKho, maNguoiLap, ngayLap, trangThai)
                 VALUES (?, ?, ?, ?, ?, ?, 'NHAP')",
                [$maPhieu, $loai, $maLenh, $maKho, $maNhanVien, $ngayLap->format('Y-m-d H:i:s')]
            );

            $cotViTri = $loai === 'NHAP' ? 'maViTriNhap' : 'maViTriXuat';
            $dongNguon = $this->layBienTheTuLenh($maLenh, $lenh['maYCXNL']);
            foreach ($dong as $chiTiet) {
                $maBienThe = $chiTiet['maBienThe'] ?: ($dongNguon[$chiTiet['sttDong']]['maBienThe'] ?? null);
                $this->conn->execute_query(
                    'INSERT INTO chitietnhapxuat (maPhieu, maLenhDP, sttDong, maBienThe, maViTri, soLuongTheoLenh, ghiChu)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$maPhieu, $maLenh, $chiTiet['sttDong'], $maBienThe,
                        $chiTiet[$cotViTri] ?: null, $chiTiet['soLuong'], $chiTiet['ghiChu']]
                );
            }
            $this->conn->execute_query("UPDATE lenhdieuphoi SET trangThai = 'Đang thực hiện' WHERE maLenh = ?", [$maLenh]);
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    private function khoaLenh(string $maNhanVien, string $maLenh): array
    {
        $lenh = $this->conn->execute_query(
            'SELECT * FROM lenhdieuphoi WHERE maLenh = ? AND maNhanVienKho = ? FOR UPDATE',
            [$maLenh, $maNhanVien]
        )->fetch_assoc();
        if (!$lenh || !in_array($lenh['loaiNghiepVu'], ['NHAP', 'XUAT'], true)) {
            throw new DomainException('Không tìm thấy lệnh nhập/xuất được phân công cho bạn.');
        }

        return $lenh;
    }

    private function khoaPhieu(string $maLenh): ?array
    {
        return $this->conn->execute_query(
            'SELECT * FROM phieunhapxuatkho WHERE maLenhDP = ? FOR UPDATE',
            [$maLenh]
        )->fetch_assoc();
    }

    private function xacDinhKho(array $lenh, array $dong): string
    {
        $cotViTri = $lenh['loaiNghiepVu'] === 'NHAP' ? 'maViTriNhap' : 'maViTriXuat';
        $maKho = [];
        foreach (array_unique(array_filter(array_column($dong, $cotViTri))) as $maViTri) {
            $kho = $this->conn->execute_query('SELECT maKho FROM vitrikho WHERE maViTri = ?', [$maViTri])->fetch_column();
            if (!$kho) {
                throw new DomainException('Không tìm thấy vị trí kho ' . $maViTri . ' trên lệnh.');
            }
            $maKho[$kho] = true;
        }
        if (!empty($lenh['maKhoNhapNCC'])) {
            $khoNguon = $lenh['maKhoNhapNCC'];
        } elseif (!empty($lenh['maYCXNL'])) {
            $khoNguon = $this->conn->execute_query(
                'SELECT maKhoXuat FROM phieuyeucauxuatnguyenlieu WHERE MaYeuCau = ?', [$lenh['maYCXNL']]
            )->fetch_column();
        } elseif (!empty($lenh['maYCNhapTP'])) {
            $khoNguon = $this->conn->execute_query(
                'SELECT maKhoNhap FROM phieuyeucaunhapthanhpham WHERE MaPhieu = ?', [$lenh['maYCNhapTP']]
            )->fetch_column();
        }
        if (!empty($khoNguon)) {
            $maKho[$khoNguon] = true;
        }

        if (!$maKho) {
            $khoPhuTrach = $this->conn->execute_query(
                'SELECT MaKho FROM kho WHERE MaNhanVienKho = ?', [$lenh['maNhanVienKho']]
            )->fetch_all(MYSQLI_NUM);
            $maKho = array_fill_keys(array_column($khoPhuTrach, 0), true);
        }
        if (count($maKho) !== 1) {
            throw new DomainException('Không xác định được duy nhất kho thực hiện của lệnh.');
        }
        return (string) array_key_first($maKho);
    }

    private function capMaPhieu(string $loai, DateTimeImmutable $ngay): string
    {
        $nam = (int) $ngay->format('Y');
        $tienTo = ($loai === 'NHAP' ? 'PN' : 'PX') . $ngay->format('y');
        $this->conn->execute_query(
            'INSERT INTO bodemphieunhapxuat (loaiPhieu, nam) VALUES (?, ?) ON DUPLICATE KEY UPDATE soCuoi = soCuoi',
            [$loai, $nam]
        );
        $soCuoi = (int) $this->conn->execute_query(
            'SELECT soCuoi FROM bodemphieunhapxuat WHERE loaiPhieu = ? AND nam = ? FOR UPDATE', [$loai, $nam]
        )->fetch_column();
        if ($soCuoi === 0) {
            $soCuoi = (int) $this->conn->execute_query(
                "SELECT MAX(CAST(RIGHT(maPhieu, 4) AS UNSIGNED))
                 FROM phieunhapxuatkho WHERE loaiPhieu = ? AND maPhieu REGEXP ?",
                [$loai, '^' . $tienTo . '[0-9]{4}$']
            )->fetch_column();
        }
        if ($soCuoi >= 9999) {
            throw new DomainException('Dãy mã ' . $tienTo . ' đã hết số 9999.');
        }
        $this->conn->execute_query(
            'UPDATE bodemphieunhapxuat SET soCuoi = ? WHERE loaiPhieu = ? AND nam = ?', [$soCuoi + 1, $loai, $nam]
        );
        return sprintf('%s%04d', $tienTo, $soCuoi + 1);
    }

    public function layThongTinLapPhieu(string $maNhanVien, string $maLenh): ?array
    {
        $phieu = $this->conn->execute_query(
            'SELECT p.*, ld.loaiNghiepVu, ld.maYCXTP, ld.maYCXNL,
                COALESCE(ld.maYCXTP, ld.maYCXNL, ld.maYCNhapTP, ld.maYCCK, ld.maBBHangLoi, ld.maBBHoanTra, ld.maDonNCC) AS maNguon,
                k.TenKho AS tenKho, nd.HoTen AS tenNguoiLap
             FROM phieunhapxuatkho p JOIN lenhdieuphoi ld ON ld.maLenh = p.maLenhDP
             JOIN kho k ON k.MaKho = p.maKho
             JOIN nguoidung nd ON nd.MaNguoiDung = p.maNguoiLap
             WHERE p.maLenhDP = ? AND ld.maNhanVienKho = ?',
            [$maLenh, $maNhanVien]
        )->fetch_assoc();
        if (!$phieu) {
            return null;
        }

        $dong = $this->layDong($phieu, $phieu['maYCXNL']);
        if ($phieu['trangThai'] === 'NHAP') {
            $luaChon = $this->layLuaChonBienThe($dong, $phieu['maYCXNL'])['theoDong'];
            $dong = $this->ganBienTheChoDong($dong, $luaChon, $phieu['loaiPhieu'] === 'NHAP');
        }
        $maBienThe = array_values(array_unique(array_filter(array_column($dong, 'maBienThe'))));
        $viTriLayHang = $phieu['loaiPhieu'] === 'XUAT' ? $this->layViTriBienThe($phieu['maKho'], $maBienThe) : [];
        $tonKho = [];
        if ($maBienThe) {
            $thamSo = implode(', ', array_fill(0, count($maBienThe), '?'));
            $tonKho = array_column($this->conn->execute_query(
                "SELECT maBienThe, soLuongTon FROM tonkho WHERE maKho = ? AND maBienThe IN ($thamSo)",
                array_merge([$phieu['maKho']], $maBienThe)
            )->fetch_all(MYSQLI_ASSOC), 'soLuongTon', 'maBienThe');
        }

        return ['phieu' => $phieu, 'dong' => $dong, 'viTriLayHang' => $viTriLayHang, 'tonKho' => $tonKho];
    }

    public function layViTriBienThe(string $maKho, array $maBienThe): array
    {
        if (!$maBienThe) {
            return [];
        }

        $thamSo = implode(', ', array_fill(0, count($maBienThe), '?'));
        $cacViTri = $this->conn->execute_query(
            "SELECT vbt.maBienThe, vt.day, vt.ke, vt.tang
             FROM vitribienthe vbt
             JOIN vitrikho vt ON vt.maViTri = vbt.maViTri
             WHERE vt.maKho = ? AND vbt.maBienThe IN ($thamSo)
             ORDER BY vbt.maBienThe, vt.tang, vt.day, vt.ke, vt.maViTri",
            array_merge([$maKho], $maBienThe)
        );
        $theoBienThe = [];
        foreach ($cacViTri as $viTri) {
            $chiTiet = [];
            foreach (['tang' => 'Tầng', 'day' => 'Dãy', 'ke' => 'Kệ'] as $cot => $nhan) {
                if ($viTri[$cot] !== null && $viTri[$cot] !== '') {
                    $chiTiet[] = $nhan . ' ' . $viTri[$cot];
                }
            }
            if ($chiTiet) {
                $theoBienThe[$viTri['maBienThe']][] = implode(' · ', $chiTiet);
            }
        }
        return $theoBienThe;
    }

    private function layBienTheTuLenh(string $maLenh, ?string $maYCXNL): array
    {
        if (!$maYCXNL) {
            return [];
        }

        $dong = (new TiepNhanLenhDP($this->conn))->layDongHangCuaLenh($maLenh, $maYCXNL);
        return array_column($dong, null, 'sttDong');
    }

    private function layDong(array $phieu, ?string $maYCXNL): array
    {
        $cotBienThe = $phieu['trangThai'] === 'NHAP'
            ? 'COALESCE(NULLIF(ct.maBienThe, \'\'), d.maBienThe)'
            : 'd.maBienThe';
        $dong = $this->conn->execute_query(
            "SELECT d.*, ct.maBienThe AS maBienTheDuocGiao,
                ct.maViTriNhap, ct.maViTriXuat,
                COALESCE(hh.MaHang, NULLIF(ct.maNguyenLieu, '')) AS maHang,
                hh.TenHang AS tenHang, hh.DonViTinh AS donVi,
                bt.mauSac, bt.kichThuoc, bt.kieuDang
             FROM chitietnhapxuat d
             JOIN chitietdieuphoi ct ON ct.maLenh = d.maLenhDP AND ct.sttDong = d.sttDong
             LEFT JOIN bienthehanghoa bt ON bt.maBienThe = $cotBienThe
             LEFT JOIN hanghoa hh ON hh.MaHang = COALESCE(bt.maHangHoa, NULLIF(ct.maNguyenLieu, ''))
             WHERE d.maPhieu = ? ORDER BY d.sttDong",
            [$phieu['maPhieu']]
        )->fetch_all(MYSQLI_ASSOC);

        if ($phieu['trangThai'] !== 'NHAP') {
            return $dong;
        }

        $dongNguon = $this->layBienTheTuLenh($phieu['maLenhDP'], $maYCXNL);
        $cotViTri = $phieu['loaiPhieu'] === 'NHAP' ? 'maViTriNhap' : 'maViTriXuat';
        foreach ($dong as &$hang) {
            $nguon = $dongNguon[$hang['sttDong']] ?? [];
            $hang['maViTri'] = $hang['maViTri'] ?: ($hang[$cotViTri] ?: null);
            if (!$hang['maBienTheDuocGiao'] && !empty($nguon['maBienThe'])) {
                $hang['maBienTheDuocGiao'] = $nguon['maBienThe'];
                $hang['maBienThe'] = $nguon['maBienThe'];
                foreach (['maHang', 'tenHang', 'donVi', 'mauSac', 'kichThuoc', 'kieuDang'] as $truong) {
                    $hang[$truong] = $nguon[$truong];
                }
            }
        }
        unset($hang);

        return $dong;
    }

    private function layLuaChonBienThe(array $dong, ?string $maYCXNL): array
    {
        $danhMuc = [];
        $theoDong = [];
        $gioiHan = [];
        if ($maYCXNL) {
            $nguon = $this->conn->execute_query(
                "SELECT ck.MaHangHoa, yc.SoLuongYeuCau, ck.MaBienThe, COUNT(*) AS soDong
                 FROM chitietyeucauxuatnguyenlieu yc
                 JOIN chitietkehoachsanxuat ck ON ck.MaChiTietKeHoach = yc.MaChiTietKeHoach
                 WHERE yc.MaYeuCau = ?
                 GROUP BY ck.MaHangHoa, yc.SoLuongYeuCau, ck.MaBienThe",
                [$maYCXNL]
            )->fetch_all(MYSQLI_ASSOC);
            foreach ($nguon as $hang) {
                $gioiHan[$hang['MaHangHoa']][$hang['SoLuongYeuCau']][$hang['MaBienThe'] ?? ''] = (int) $hang['soDong'];
            }
        }
        foreach ($dong as $hang) {
            $maHang = $hang['maHang'];
            if ($hang['maBienTheDuocGiao'] || !$maHang) {
                continue;
            }
            if (!array_key_exists($maHang, $danhMuc)) {
                $danhMuc[$maHang] = $this->conn->execute_query(
                    'SELECT maBienThe, mauSac, kichThuoc, kieuDang FROM bienthehanghoa WHERE maHangHoa = ? ORDER BY maBienThe',
                    [$maHang]
                )->fetch_all(MYSQLI_ASSOC);
            }
            $nhom = $gioiHan[$maHang][$hang['soLuongTheoLenh']] ?? [];
            $theoDong[$hang['sttDong']] = !$nhom || isset($nhom['']) ? $danhMuc[$maHang]
                : array_filter($danhMuc[$maHang], static fn ($bt) => isset($nhom[$bt['maBienThe']]));
        }
        return ['theoDong' => $theoDong, 'gioiHan' => $gioiHan];
    }

    private function layBienTheTieuChuan(string $maHang, bool $luu): ?array
    {
        $sql = "SELECT maBienThe, mauSac, kichThuoc, kieuDang FROM bienthehanghoa
                WHERE maHangHoa = ? AND mauSac = '' AND kichThuoc = 'Tiêu chuẩn'";
        if (!$luu) {
            return $this->conn->execute_query($sql, [$maHang])->fetch_assoc();
        }

        $bienThe = $this->conn->execute_query($sql . ' FOR UPDATE', [$maHang])->fetch_assoc();
        if ($bienThe) {
            return $bienThe;
        }

        $maBienThe = HangHoa::dinhDangMaBienThe(HangHoa::laySoBienTheTiepTheo($this->conn));
        $this->conn->execute_query(
            "INSERT INTO bienthehanghoa (maBienThe, maHangHoa, mauSac, kichThuoc)
             VALUES (?, ?, '', 'Tiêu chuẩn')
             ON DUPLICATE KEY UPDATE maBienThe = bienthehanghoa.maBienThe",
            [$maBienThe, $maHang]
        );
        $bienThe = $this->conn->execute_query($sql . ' FOR UPDATE', [$maHang])->fetch_assoc();
        if (!$bienThe) {
            throw new DomainException('Không thể tạo biến thể Tiêu chuẩn cho mặt hàng ' . $maHang . '.');
        }
        return $bienThe;
    }

    private function ganBienTheChoDong(array $dong, array $luaChon, bool $laNhap, bool $luu = false): array
    {
        $tieuChuan = [];
        foreach ($dong as &$hang) {
            if ($hang['maBienTheDuocGiao']) {
                $hang['maBienThe'] = $hang['maBienTheDuocGiao'];
                continue;
            }

            if ($laNhap && $hang['maHang']) {
                $maHang = $hang['maHang'];
                if (!array_key_exists($maHang, $tieuChuan)) {
                    $tieuChuan[$maHang] = $this->layBienTheTieuChuan($maHang, $luu);
                }
                $bienThe = $tieuChuan[$maHang];
                $hang['dungBienTheTieuChuan'] = true;
            } else {
                $cacBienThe = array_column($luaChon[$hang['sttDong']] ?? [], null, 'maBienThe');
                $bienThe = $cacBienThe[$hang['maBienThe'] ?? '']
                    ?? (count($cacBienThe) === 1 ? reset($cacBienThe) : null);
            }
            $hang['maBienThe'] = $bienThe['maBienThe'] ?? null;
            foreach (['mauSac', 'kichThuoc', 'kieuDang'] as $truong) {
                $hang[$truong] = $bienThe[$truong] ?? null;
            }
        }
        unset($hang);
        return $dong;
    }

    public function luuPhieu(string $maNhanVien, string $maLenh, array $soLuong, string $ghiChu, bool $xacNhan): array
    {
        $khoaDaCap = false;
        $this->conn->begin_transaction();
        try {
            $lenh = $this->khoaLenh($maNhanVien, $maLenh);
            $phieu = $this->khoaPhieu($maLenh);
            if ($phieu && $phieu['trangThai'] === 'DA_XAC_NHAN') {
                $this->conn->commit();
                return [];
            }
            if (!$phieu || $lenh['trangThai'] !== 'Đang thực hiện') {
                throw new DomainException('Phiếu không còn khả dụng để cập nhật.');
            }

            $dong = $this->layDong($phieu, $lenh['maYCXNL']);
            if (!$dong) {
                throw new DomainException('Phiếu chưa có dòng hàng hóa.');
            }
            $laNhap = $phieu['loaiPhieu'] === 'NHAP';
            if ($laNhap && array_filter($dong, static fn ($hang) => !$hang['maBienTheDuocGiao'] && $hang['maHang'])) {
                $khoaDaCap = HangHoa::khoaCapMaBienThe($this->conn);
                if (!$khoaDaCap) {
                    throw new DomainException('Hệ thống đang cấp mã biến thể. Vui lòng lưu lại.');
                }
            }
            ['theoDong' => $luaChon, 'gioiHan' => $gioiHan] = $this->layLuaChonBienThe($dong, $lenh['maYCXNL']);
            $dong = $this->ganBienTheChoDong($dong, $luaChon, $laNhap, true);
            $loi = [];
            $duLieu = [];
            $tong = [];
            foreach ($dong as $hang) {
                $stt = $hang['sttDong'];
                $giaTri = $soLuong[$stt] ?? ($xacNhan ? '' : (string) ($hang['soLuongThucTe'] ?? ''));
                $maBienThe = $hang['maBienThe'] ?? '';
                if (!is_string($giaTri) || ($giaTri !== '' && !preg_match('/^[0-9]{1,10}$/D', $giaTri))
                    || ($giaTri !== '' && ((int) $giaTri < 1 || (int) $giaTri > 2147483647))
                    || ($xacNhan && $giaTri === '')) {
                    $loi[$stt][] = 'Nhập số lượng thực tế là số nguyên dương tối đa 2147483647.';
                }
                if ($xacNhan && $maBienThe === '') {
                    $loi[$stt][] = 'Dòng này cần xác định biến thể trên lệnh điều phối hoặc phiếu nguồn trước khi xác nhận.';
                }
                if (isset($loi[$stt])) {
                    continue;
                }
                $sl = $giaTri === '' ? null : (int) $giaTri;
                $duLieu[$stt] = [$maBienThe ?: null, $sl, $hang['maViTri']];
                if ($xacNhan) {
                    $tong[$maBienThe] = ($tong[$maBienThe] ?? 0) + $sl;
                    $nhom = &$gioiHan[$hang['maHang']][$hang['soLuongTheoLenh']];
                    if ($nhom && !isset($nhom[''])) {
                        $nhom[$maBienThe] = ($nhom[$maBienThe] ?? 0) - 1;
                        if ($nhom[$maBienThe] < 0) {
                            $loi[$stt][] = 'Biến thể này đã được dùng hết số dòng được giao trên phiếu nguồn.';
                        }
                    }
                    unset($nhom);
                }
            }
            if ($loi) {
                $this->conn->rollback();
                return $loi;
            }
            if ($xacNhan) {
                $loi = $this->capNhatTonKho($phieu, $maNhanVien, $tong, $duLieu);
                if ($loi) {
                    $this->conn->rollback();
                    return $loi;
                }
            }
            foreach ($duLieu as $stt => [$maBienThe, $sl, $maViTri]) {
                if ($xacNhan && !empty($lenh['maDonNCC']) && $phieu['loaiPhieu'] === 'NHAP' && $maViTri) {
                    $viTriHopLe = $this->conn->execute_query("SELECT maViTri FROM vitrikho
                        WHERE maViTri = ? AND maKho = ? AND trangThai IN ('Hoạt động', 'HOAT_DONG') FOR UPDATE",
                        [$maViTri, $phieu['maKho']])->fetch_column();
                    if (!$viTriHopLe) {
                        throw new DomainException('Vị trí nhập không còn hoạt động trong kho đã chọn.');
                    }
                    $this->conn->execute_query('INSERT INTO vitribienthe (maViTri, maBienThe) VALUES (?, ?)
                        ON DUPLICATE KEY UPDATE maBienThe = vitribienthe.maBienThe', [$maViTri, $maBienThe]);
                }
                $this->conn->execute_query(
                    'UPDATE chitietnhapxuat SET maBienThe = ?, soLuongThucTe = ?, maViTri = ? WHERE maPhieu = ? AND sttDong = ?',
                    [$maBienThe, $sl, $maViTri, $phieu['maPhieu'], $stt]
                );
            }
            if ($xacNhan) {
                $ngay = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
                $this->conn->execute_query(
                    "UPDATE phieunhapxuatkho SET ghiChu = ?, trangThai = 'DA_XAC_NHAN', thoiGianXacNhan = ? WHERE maPhieu = ?",
                    [$ghiChu, $ngay->format('Y-m-d H:i:s'), $phieu['maPhieu']]
                );
                $this->conn->execute_query("UPDATE lenhdieuphoi SET trangThai = 'Hoàn thành' WHERE maLenh = ?", [$maLenh]);
            } else {
                $this->conn->execute_query('UPDATE phieunhapxuatkho SET ghiChu = ? WHERE maPhieu = ?', [$ghiChu, $phieu['maPhieu']]);
            }
            $this->conn->commit();
            return [];
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        } finally {
            if ($khoaDaCap) {
                HangHoa::moKhoaCapMaBienThe($this->conn);
            }
        }
    }

    private function capNhatTonKho(array $phieu, string $maNhanVien, array $tong, array $duLieu): array
    {
        $maKho = $phieu['maKho'];
        $loai = $phieu['loaiPhieu'];
        $laNhap = $loai === 'NHAP';
        ksort($tong, SORT_STRING);
        $loi = [];
        foreach ($tong as $maBienThe => $sl) {
            if ($laNhap) {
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
            $khaDung = $truoc - (int) ($ton['soLuongGiuCho'] ?? 0);
            $sau = $truoc + ($laNhap ? $sl : -$sl);
            if ((!$laNhap && $sl > $khaDung) || $sau > 2147483647) {
                foreach ($duLieu as $stt => [$maDong]) {
                    if ((string) $maDong === (string) $maBienThe) {
                        $loi[$stt][] = $laNhap ? 'Số lượng tồn sau nhập vượt giới hạn.'
                            : 'Tổng cần xuất ' . $sl . ', tồn khả dụng ' . max(0, $khaDung) . '.';
                    }
                }
                continue;
            }
            $this->conn->execute_query(
                'UPDATE tonkho SET soLuongTon = ?, ngayCapNhat = NOW(), phienBan = COALESCE(phienBan, 0) + 1
                 WHERE maKho = ? AND maBienThe = ?', [$sau, $maKho, $maBienThe]
            );
            $this->conn->execute_query(
                'INSERT INTO lichsubiendongtonkho
                 (maKho, maBienThe, loaiBienDong, khoaSuKien, maChungTu, soLuongTruoc, soLuongSau, maNguoiThucHien)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$maKho, $maBienThe, $loai, 'PNX:' . $phieu['maPhieu'], $phieu['maPhieu'], $truoc, $sau, $maNhanVien]
            );
        }
        return $loi;
    }
}
