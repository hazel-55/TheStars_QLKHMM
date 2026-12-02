<?php

class DangXuat
{
    // Kiểm tra phiên đăng nhập
    public function kiemTraPhienDangNhap()
    {
        return session_status() === PHP_SESSION_ACTIVE
            && !empty($_SESSION['daDangNhap']);
    }

    // Kết thúc phiên đăng nhập
    public function ketThucPhienDangNhap()
    {
        if (!$this->kiemTraPhienDangNhap()) {
            return [
                'status' => false,
                'hetHan' => true,
                'message' => 'Phiên đăng nhập đã hết hạn.'
            ];
        }

        try {
            // Lấy thông tin cookie
            $params = session_get_cookie_params();

            // Hủy phiên đăng nhập
            if (!session_destroy()) {
                throw new RuntimeException(
                    'Không thể kết thúc phiên đăng nhập.'
                );
            }

            // Xóa thông tin người dùng
            $_SESSION = [];

            // Xóa cookie phiên đăng nhập
            if (ini_get('session.use_cookies')) {

                setcookie(
                    session_name(),
                    '',
                    [
                        'expires' => time() - 3600,
                        'path' => $params['path'],
                        'domain' => $params['domain'],
                        'secure' => $params['secure'],
                        'httponly' => $params['httponly'],
                        'samesite' => $params['samesite'] ?? 'Lax'
                    ]
                );

                unset($_COOKIE[session_name()]);
            }

            return [
                'status' => true,
                'hetHan' => false,
                'message' => 'Đăng xuất thành công.'
            ];

        } catch (Throwable $e) {

            error_log($e->getMessage());

            return [
                'status' => false,
                'hetHan' => false,
                'message' => 'Không thể đăng xuất. Vui lòng thử lại.'
            ];
        }
    }
}