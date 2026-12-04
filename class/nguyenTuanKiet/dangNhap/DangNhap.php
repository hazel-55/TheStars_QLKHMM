<?php

class DangNhap
{
    private $conn;

    public function __construct()
    {
        mysqli_report(
            MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
        );

        // Kết nối cơ sở dữ liệu WAMP
        $this->conn = new mysqli(
            "localhost",
            "root",
            "",
            "thestars_qlkhmm_db",
            3306
        );

        $this->conn->set_charset("utf8mb4");
    }

    // Truy xuất thông tin tài khoản
    public function getTaiKhoan($tenDangNhap)
    {
        $sql = "SELECT MaNguoiDung,
                       HoTen,
                       tenDangNhap,
                       matKhauHash,
                       VaiTro,
                       HoatDong,
                       trangThai
                FROM nguoidung
                WHERE tenDangNhap = ?
                LIMIT 1";


        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param("s", $tenDangNhap);

        $stmt->execute();

        $result = $stmt->get_result();

        $taiKhoan = $result->fetch_assoc();

        $stmt->close();

        return $taiKhoan;
    }

    // Kiểm tra thông tin đăng nhập
    public function kiemTraDangNhap($tenDangNhap, $matKhau)
    {
        if ($tenDangNhap === "" || $matKhau === "") {
            return [
                'status' => false,
                'message' => 'Vui lòng nhập đầy đủ thông tin.'
            ];
        }

        if (
            strlen($tenDangNhap) > 50 ||
            strlen($matKhau) > 72 ||
            strpos($matKhau, "\0") !== false
        ) {
            return [
                'status' => false,
                'message' => 'Thông tin đăng nhập không hợp lệ.'
            ];
        }

        $taiKhoan = $this->getTaiKhoan($tenDangNhap);

        // Kiểm tra tên đăng nhập và mật khẩu
        if (
            !$taiKhoan ||
            empty($taiKhoan['matKhauHash']) ||
            !password_verify(
                $matKhau,
                $taiKhoan['matKhauHash']
            )
        ) {
            return [
                'status' => false,
                'message' =>
                    'Tên đăng nhập hoặc mật khẩu không chính xác.'
            ];
        }

        // Kiểm tra trạng thái tài khoản
        if (
            (int)$taiKhoan['HoatDong'] !== 1 ||
            !in_array(
                $taiKhoan['trangThai'],
                [
                    null,
                    '',
                    'Hoạt động',
                    'Hoat dong',
                    'HOAT_DONG'
                ],
                true
            )
        ) {
            return [
                'status' => false,
                'message' => 'Tài khoản không còn hoạt động.'
            ];
        }

        // Kiểm tra vai trò
        $vaiTroHopLe = [
            'BGD',
            'QUAN_LY_KHO',
            'NHAN_VIEN_KHO',
            'QUAN_LY_XUONG',
            'KIEM_DINH',
            'BKK',
            'KHSX',
            'MUA_HANG',
            'BO_PHAN_BAN_HANG'
        ];

        if (!in_array(
            $taiKhoan['VaiTro'],
            $vaiTroHopLe,
            true
        )) {
            return [
                'status' => false,
                'message' => 'Tài khoản chưa được cấp quyền.'
            ];
        }

        unset($taiKhoan['matKhauHash']);

        return [
            'status' => true,
            'message' => 'Đăng nhập thành công.',
            'data' => $taiKhoan
        ];
    }

    // Đóng kết nối cơ sở dữ liệu
    public function __destruct()
    {
        if (isset($this->conn)) {
            $this->conn->close();
        }
    }
}