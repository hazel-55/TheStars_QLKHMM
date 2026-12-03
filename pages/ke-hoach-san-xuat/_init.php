<?php
declare(strict_types=1);

// Khởi tạo session để sử dụng CSRF và thông báo
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Thiết lập múi giờ
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Kết nối database
require_once __DIR__ . '/../../class/common/connect.php';

// Kết nối Controller
require_once __DIR__ . '/../../class/leKhanhDuy/lapKeHoachSanXuat/ctrlKeHoachSanXuat.php';

// Sử dụng giao diện chung của nhóm
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

// Lấy cấu hình menu chung
$khMenu = require __DIR__ . '/../../class/common/menuconfig.php';

// Khởi tạo Controller
$khController = new CtrlKeHoachSanXuat($conn);


// Chuyển đổi dữ liệu an toàn khi hiển thị HTML
function khHtml(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}


// Thông tin giả lập phục vụ kiểm thử localhost
// Không thực hiện chức năng đăng nhập
function khTaiKhoan(): array
{
    return [
        'TenDangNhap' => 'Nhân viên KHSX',
        'VaiTro' => 'KHSX'
    ];
}


// Tạo CSRF Token
function khCsrf(): string
{
    if (!isset($_SESSION['thestars_ke_hoach_csrf'])) {
        $_SESSION['thestars_ke_hoach_csrf'] =
            bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['thestars_ke_hoach_csrf'];
}


// Kiểm tra CSRF Token
function khCheckCsrf(): void
{
    $token = $_POST['csrf'] ?? null;

    if (
        !is_string($token)
        || !hash_equals(khCsrf(), $token)
    ) {

        throw new RuntimeException(
            'Phiên thao tác không hợp lệ. Hãy tải lại trang.'
        );
    }
}


// Lưu thông báo
function khThongBao(
    string $message,
    string $type = 'ok'
): void {
    $_SESSION['thestars_ke_hoach_flash'] = [
        $type,
        $message
    ];
}


// Lấy thông báo
function khLayThongBao(): ?array
{
    $flash = $_SESSION['thestars_ke_hoach_flash'] ?? null;

    unset($_SESSION['thestars_ke_hoach_flash']);

    return is_array($flash) ? $flash : null;
}


// Chuyển hướng trang
function khDiChuyen(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}


// Hiển thị Header và Sidebar
function khMoTrang(
    string $tieuDe,
    string $active = 'ke-hoach-san-xuat'
): void {
    global $khMenu;

    $user = khTaiKhoan();

    $role = $user['VaiTro'];

    $config = $khMenu['roles'][$role] ?? [
        'roleName' => 'Bộ phận Kế hoạch sản xuất',
        'items' => []
    ];

    $items = $config['items'];

    // Bổ sung menu riêng cho chức năng của Duy
    // $items[] = [
    //     'key' => 'ke-hoach-san-xuat',
    //     'label' => 'Kế hoạch sản xuất',
    //     'url' => $khMenu['baseUrl']
    //         . '/pages/ke-hoach-san-xuat/index.php',
    //     'icon' => '▤'
    // ];

    // Hiển thị Header chung
    renderHeader(
        $tieuDe,
        $user['TenDangNhap'],
        $config['roleName'],
        $khMenu['baseUrl']
    );

    // Hiển thị Sidebar chung
    renderSidebar(
        $items,
        $active,
        $config['roleName'],
        $khMenu['bottomItems'] ?? []
    );

    // Sử dụng lại CSS của module nhập thành phẩm
    echo '<link rel="stylesheet" href="'
        . khHtml(
            rtrim($khMenu['baseUrl'], '/')
            . '/assets/css/nhap-thanh-pham.css?v=1'
        )
        . '">';
}


// Hiển thị Footer chung
function khDongTrang(): void
{
    renderFooter();
}


// Kiểm tra mã kế hoạch từ URL
function khMaDuongDan(mixed $raw): string
{
    if (!is_string($raw)) {
        http_response_code(400);
        exit('Mã kế hoạch không hợp lệ.');
    }

    $ma = trim($raw);

    if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/D', $ma)) {
        http_response_code(400);
        exit('Mã kế hoạch không hợp lệ.');
    }

    return $ma;
}
