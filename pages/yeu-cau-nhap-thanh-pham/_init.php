<?php
$mode='receive';
$root=dirname(__DIR__,2);
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
require_once $root.'/class/common/connect.php';
require_once $root.'/class/leKhanhDuy/yeuCauNhapThanhPham/ctrlYeuCauNhapThanhPham.php';
foreach(['header','sidebar','footer'] as $f)require_once $root.'/components/layout/'.$f.'.php';
$menu=require $root.'/class/common/menuconfig.php';
$db=new YeuCauNhapThanhPham($conn); $controller=new CtrlYeuCauNhapThanhPham($db); $e=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$roles=['plan'=>'KHSX','approve'=>'BGD','order'=>'MUA_HANG','receive'=>'QUAN_LY_XUONG'];
$titles=['plan'=>'Lập kế hoạch sản xuất','approve'=>'Phê duyệt kế hoạch sản xuất','order'=>'Lập phiếu đặt hàng','receive'=>'Lập phiếu yêu cầu nhập thành phẩm'];
$paths=['plan'=>'ke-hoach-san-xuat','approve'=>'phe-duyet-ke-hoach-san-xuat','order'=>'dat-hang','receive'=>'yeu-cau-nhap-thanh-pham'];
$_SESSION['duy_csrf']??=bin2hex(random_bytes(32)); $token=$_SESSION['duy_csrf']; $err='';

$u = null;

// Su dung session dang nhap chung cua nhom
if (
    ($_SESSION['daDangNhap'] ?? false) !== true
    || empty($_SESSION['tenDangNhap'])
) {
    header('Location: ' . rtrim($menu['baseUrl'], '/') . '/index.php');
    exit;
}

// Lay thong tin tai khoan tu database
try {
    $u = $db->one(
        'SELECT * FROM nguoidung
         WHERE tenDangNhap = ?
         AND HoatDong = 1',
        [$_SESSION['tenDangNhap']]
    );
} catch (Throwable $ex) {
    error_log($ex->getMessage());
    http_response_code(500);
    exit('Không thể kiểm tra tài khoản.');
}

// Kiem tra tai khoan con hoat dong
if (!$u) {
    http_response_code(403);
    exit('Tài khoản không tồn tại hoặc đã ngừng hoạt động.');
}

// Kiem tra danh tinh trong session
if (
    !isset($_SESSION['maNguoiDung'])
    || (string)$u['MaNguoiDung'] !== (string)$_SESSION['maNguoiDung']
) {
    http_response_code(403);
    exit('Phiên đăng nhập không hợp lệ.');
}

// Kiem tra quyen quan ly xuong
if ($u['VaiTro'] !== 'QUAN_LY_XUONG') {
    http_response_code(403);
    exit('Bạn không có quyền truy cập chức năng này.');
}

// Xu ly nghiep vu
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if (
            !is_string($_POST['csrf'] ?? null)
            || !hash_equals($token, $_POST['csrf'])
        ) {
            throw new InvalidArgumentException(
                'Phiên biểu mẫu không hợp lệ.'
            );
        }

        if (isset($_POST['logout'])) {
            $_SESSION = [];

            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();

                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $p['path'],
                    $p['domain'],
                    $p['secure'],
                    $p['httponly']
                );
            }

            session_destroy();

            header('Location: ' . rtrim($menu['baseUrl'], '/') . '/index.php');
            exit;
        }

        if (isset($_POST['action'])) {

            $id = $controller->xuLy($u, $_POST);

            if ($_POST['action'] === 'send') {
                $_SESSION['duy_flash'] = 'Đã gửi yêu cầu kiểm định cho phiếu nhập thành phẩm ' . $id . '.';
                header('Location: chi-tiet.php?id=' . rawurlencode($id), true, 303);
                exit;
            }

            $_SESSION['duy_flash'] =
                'Đã lưu thao tác: ' . $id;

            header('Location: index.php');
            exit;
        }
    }

} catch (Throwable $ex) {

    $err = $ex instanceof InvalidArgumentException
        ? $ex->getMessage()
        : 'Không thể thực hiện. Vui lòng thử lại.';

    error_log($ex->getMessage());
}

$u=$u??null;$role=$u['VaiTro']??'';$rc=$menu['roles'][$role]??['roleName'=>$role,'items'=>[]];
