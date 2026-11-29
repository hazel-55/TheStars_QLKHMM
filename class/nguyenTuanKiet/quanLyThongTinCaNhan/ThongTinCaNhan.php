<?php
declare(strict_types=1);

class ThongTinCaNhan
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    // Lấy thông tin theo MaNguoiDung
    public function layThongTin(string $maNguoiDung): ?array
    {
        $stmt = $this->conn->prepare(
            'SELECT MaNguoiDung, HoTen, Email, NgaySinh,
                    SoDienThoai, VaiTro, BoPhan, tenDangNhap,
                    HoatDong, trangThai
             FROM nguoidung
             WHERE MaNguoiDung = ?
             LIMIT 1'
        );

        $stmt->bind_param('s', $maNguoiDung);
        $stmt->execute();

        $nguoiDung = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $nguoiDung ?: null;
    }

    // Chuẩn hóa dữ liệu
    public function chuanHoaDuLieu(array $duLieu): array
    {
        $ketQua = [];

        foreach (
            ['HoTen', 'Email', 'NgaySinh', 'SoDienThoai'] as $ten
        ) {
            $giaTri = $duLieu[$ten] ?? '';

            $ketQua[$ten] = is_string($giaTri)
                ? trim($giaTri)
                : '';
        }

        return $ketQua;
    }

    // Kiểm tra dữ liệu
    public function kiemTraDuLieu(array $duLieu): array
    {
        $loi = [];

        $doDaiTen = preg_match_all('/./us', $duLieu['HoTen']);

        if (
            $duLieu['HoTen'] === '' ||
            $doDaiTen === false ||
            $doDaiTen > 100
        ) {
            $loi['HoTen'] = 'Họ tên phải có từ 1 đến 100 ký tự hợp lệ.';
        }

        if (
            strlen($duLieu['Email']) > 254 ||
            !filter_var($duLieu['Email'], FILTER_VALIDATE_EMAIL)
        ) {
            $loi['Email'] = 'Vui lòng nhập email hợp lệ.';
        }

        if (
            $duLieu['SoDienThoai'] !== '' &&
            !preg_match('/^\+?[0-9]{9,15}$/D', $duLieu['SoDienThoai'])
        ) {
            $loi['SoDienThoai'] =
                'Nhập 9–15 chữ số, có thể bắt đầu bằng +.';
        }

        if (strpos($duLieu['NgaySinh'], "\0") !== false) {
            $loi['NgaySinh'] = 'Ngày sinh không hợp lệ.';
        } elseif ($duLieu['NgaySinh'] !== '') {
            $ngaySinh = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $duLieu['NgaySinh']
            );

            $homNay = new DateTimeImmutable(
                'today',
                new DateTimeZone('Asia/Ho_Chi_Minh')
            );

            if (
                !$ngaySinh ||
                $ngaySinh->format('Y-m-d') !== $duLieu['NgaySinh'] ||
                $duLieu['NgaySinh'] < '1000-01-01' ||
                $duLieu['NgaySinh'] > $homNay->format('Y-m-d')
            ) {
                $loi['NgaySinh'] = 'Ngày sinh không hợp lệ.';
            }
        }

        return $loi;
    }

    // Kiểm tra trạng thái tài khoản.
    public function taiKhoanHoatDong(array $nguoiDung): bool
    {
        return (int) $nguoiDung['HoatDong'] === 1 && in_array(
            $nguoiDung['trangThai'],
            [null, '', 'Hoạt động', 'Hoat dong', 'HOAT_DONG'],
            true
        );
    }

    // Cập nhật thông tin theo MaNguoiDung
    public function capNhat(
        string $maNguoiDung,
        array $duLieu
    ): void {
        $hoTen = $duLieu['HoTen'];
        $email = $duLieu['Email'];
        $soDienThoai = $duLieu['SoDienThoai'];

        $ngaySinh = $duLieu['NgaySinh'] === ''
            ? null
            : $duLieu['NgaySinh'];

        $stmt = $this->conn->prepare(
            'UPDATE nguoidung
             SET HoTen = ?,
                 Email = ?,
                 NgaySinh = ?,
                 SoDienThoai = ?
             WHERE MaNguoiDung = ?
               AND HoatDong = 1
               AND (trangThai IS NULL OR trangThai IN (\'\', \'Hoạt động\', \'Hoat dong\', \'HOAT_DONG\'))'
        );

        $stmt->bind_param(
            'sssss',
            $hoTen,
            $email,
            $ngaySinh,
            $soDienThoai,
            $maNguoiDung
        );

        $stmt->execute();
        $stmt->close();
    }

    // Định dạng ngày sinh
    public function dinhDangNgay(?string $ngay): string
    {
        if (!$ngay) {
            return 'Chưa cập nhật';
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $ngay);

        if (!$date || $date->format('Y-m-d') !== $ngay) {
            return 'Chưa cập nhật';
        }

        return $date->format('d/m/Y');
    }
}
