<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Cache-Control: no-store');

// Liên kết class đăng nhập và đăng xuất
require_once __DIR__
    . '/class/nguyenTuanKiet/dangNhap/DangNhap.php';

require_once __DIR__
    . '/class/nguyenTuanKiet/dangXuat/DangXuat.php';

$thongBao = "";
$thongBaoThanhCong = "";
$tenDangNhap = "";

// Danh sách vai trò người dùng
$danhSachVaiTro = [
    'BGD' => 'Ban Giám đốc',
    'QUAN_LY_KHO' => 'Quản lý kho',
    'NHAN_VIEN_KHO' => 'Nhân viên kho',
    'QUAN_LY_XUONG' => 'Quản lý xưởng',
    'KIEM_DINH' => 'Nhân viên kiểm định',
    'BKK' => 'Ban kiểm kê',
    'KHSX' => 'Bộ phận kế hoạch sản xuất',
    'MUA_HANG' => 'Bộ phận mua hàng',
    'BAN_HANG' => 'Bộ phận bán hàng'
];

// Danh sách chức năng theo vai trò
$danhSachChucNang = [

    'BGD' => [

    'Quản lý danh mục kho và hàng hóa' =>
        'pages/quan-ly-danh-muc/index.php',

    'Phê duyệt kế hoạch sản xuất' => '',

    'Phê duyệt kết quả kiểm kê' => '',

    'Phê duyệt xử lý hàng lỗi' => '',

],

    'QUAN_LY_KHO' => [
        'Quản lý hàng hóa' => 'pages/quan-ly-hang-hoa/index.php',
        'Điều phối nhập kho' => '',
        'Điều phối xuất kho' => '',
        'Xử lý hàng hoàn trả' => '',
        'Xử lý hàng lỗi' => '',
        'Chuyển kho' => 'pages/chuyen-kho/index.php'
],

    'NHAN_VIEN_KHO' => [
        'Xem thông tin hàng hóa' => 'pages/quan-ly-hang-hoa/index.php',
        'Lập phiếu nhập kho' => '',
        'Lập phiếu xuất kho' => ''
],

    'QUAN_LY_XUONG' => [
        'Yêu cầu xuất nguyên liệu' =>
            'pages/xuat_nguyenlieu/index.php',

        'Yêu cầu nhập thành phẩm' =>
            'pages/nhap-thanh-pham/index.php'
    ],

    'KIEM_DINH' => [
        'Chức năng kiểm định' =>
            'pages/kiem-dinh/index.php'
    ],

    'BKK' => [
        'Lập phiếu kiểm kê' =>
            'pages/lap-phieu-kiem-ke/index.php'
    ],

    'KHSX' => [
        'Lập kế hoạch sản xuất' => ''
    ],

    'MUA_HANG' => [
        'Lập phiếu đặt hàng' => ''
    ],

    'BAN_HANG' => [
        'Quản lý đơn hàng' => ''
    ]
];

// Hàm hiển thị dữ liệu an toàn
function hienThi($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Kiểm tra đường dẫn chức năng
function kiemTraLienKet($url)
{
    if ($url === '') {
        return false;
    }

    $path = parse_url($url, PHP_URL_PATH);

    return is_string($path)
        && is_file(__DIR__ . '/' . $path);
}

// Hàm chuyển trang
function chuyenTrang($url)
{
    header("Location: " . $url, true, 303);
    exit();
}

// ========================================
// KIỂM TRA PHIÊN ĐĂNG NHẬP
// ========================================

// Thời gian hết hạn phiên: 30 phút
$thoiGianHetHan = 1800;

if (!empty($_SESSION['daDangNhap'])) {

    $thoiGianHoatDong =
        $_SESSION['thoiGianHoatDong']
        ?? $_SESSION['thoiGianDangNhap']
        ?? time();

    if (
        time() - $thoiGianHoatDong
        >= $thoiGianHetHan
    ) {

        $_SESSION = [];

        session_regenerate_id(true);

        $_SESSION['csrf_token'] =
            bin2hex(random_bytes(32));

        chuyenTrang("index.php?phienHetHan=1");
    }
}

// Thông báo phiên đăng nhập hết hạn
if (
    isset($_GET['phienHetHan']) &&
    empty($_SESSION['daDangNhap'])
) {

    $thongBao =
        "Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.";

}

// Thông báo đăng xuất thành công
if (
    isset($_GET['dangXuatThanhCong']) &&
    empty($_SESSION['daDangNhap'])
) {

    $thongBaoThanhCong =
        "Đăng xuất thành công.";

}

// Khởi tạo CSRF Token
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));

}

// ========================================
// XỬ LÝ YÊU CẦU TỪ NGƯỜI DÙNG
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $hanhDong = $_POST['hanhDong'] ?? '';

    $token = $_POST['csrf_token'] ?? '';

    // Kiểm tra phiên đăng nhập khi đăng xuất
    if (
        $hanhDong === 'dangXuat' &&
        empty($_SESSION['daDangNhap'])
    ) {

        chuyenTrang("index.php?phienHetHan=1");

    }

    // Kiểm tra CSRF Token
    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {

        $thongBao =
            "Yêu cầu không hợp lệ. Vui lòng thử lại.";

    }

    // ========================================
    // XỬ LÝ ĐĂNG NHẬP
    // ========================================

    elseif (
        $hanhDong === 'dangNhap' &&
        empty($_SESSION['daDangNhap'])
    ) {

        $tenDangNhap =
            is_string($_POST['tenDangNhap'] ?? null)
            ? trim($_POST['tenDangNhap'])
            : '';

        $matKhau =
            is_string($_POST['matKhau'] ?? null)
            ? $_POST['matKhau']
            : '';

        // Kiểm tra thông tin đăng nhập
        if ($tenDangNhap === '' || $matKhau === '') {

            $thongBao =
                "Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.";

        } else {

            try {

                $dangNhap = new DangNhap();

                $ketQua = $dangNhap->kiemTraDangNhap(
                    $tenDangNhap,
                    $matKhau
                );

                // Đăng nhập thành công
                if ($ketQua['status']) {

                    $taiKhoan = $ketQua['data'];

                    // Tạo phiên đăng nhập mới
                    if (!session_regenerate_id(true)) {
                        throw new RuntimeException(
                            'Không thể tạo phiên đăng nhập.'
                        );
                    }

                    // Xóa thông tin phiên cũ
                    $_SESSION = [];

                    // Lưu thông tin đăng nhập
                    $_SESSION['daDangNhap'] = true;

                    $_SESSION['maNguoiDung'] =
                        $taiKhoan['MaNguoiDung'];

                    $_SESSION['MaNguoiDung'] =
                        $taiKhoan['MaNguoiDung'];

                    $_SESSION['hoTen'] =
                        $taiKhoan['HoTen'];

                    $_SESSION['tenDangNhap'] =
                        $taiKhoan['tenDangNhap'];

                    $_SESSION['vaiTro'] =
                        $taiKhoan['VaiTro'];

                    $_SESSION['VaiTro'] =
                        $taiKhoan['VaiTro'];

                    $_SESSION['thoiGianDangNhap'] =
                        time();

                    $_SESSION['thoiGianHoatDong'] =
                        time();

                    $_SESSION['csrf_token'] =
                        bin2hex(random_bytes(32));

                    // Hiển thị trang chủ theo vai trò
                    chuyenTrang("index.php");

                } else {

                    $thongBao = $ketQua['message'];

                }

            } catch (Throwable $e) {

                error_log($e->getMessage());

                $thongBao =
                    "Hệ thống xảy ra lỗi khi xác thực. Vui lòng thử lại.";

            }
        }
    }

    // ========================================
    // XỬ LÝ ĐĂNG XUẤT
    // ========================================

    elseif ($hanhDong === 'dangXuat') {

        try {

            $dangXuat = new DangXuat();

            $ketQua =
                $dangXuat->ketThucPhienDangNhap();

            // Đăng xuất thành công
            if ($ketQua['status']) {

                chuyenTrang(
                    "index.php?dangXuatThanhCong=1"
                );

            }

            // Phiên đăng nhập đã hết hạn
            elseif (
                !empty($ketQua['hetHan']) ||
                empty($_SESSION['daDangNhap'])
            ) {

                chuyenTrang(
                    "index.php?phienHetHan=1"
                );

            }

            // Không thể đăng xuất
            else {

                $thongBao =
                    $ketQua['message']
                    ?? "Không thể đăng xuất. Vui lòng thử lại.";

            }

        } catch (Throwable $e) {

            error_log($e->getMessage());

            // Nếu phiên đã bị xóa thì quay về đăng nhập
            if (empty($_SESSION['daDangNhap'])) {

                chuyenTrang("index.php");

            }

            $thongBao =
                "Không thể đăng xuất. Vui lòng thử lại.";

        }
    }
}

// ========================================
// KHỞI TẠO LẠI SESSION VÀ CSRF TOKEN
// ========================================

// Khắc phục lỗi Session bị hủy sau đăng xuất
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Đảm bảo CSRF Token luôn tồn tại
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));

}

// ========================================
// KIỂM TRA TRẠNG THÁI ĐĂNG NHẬP
// ========================================

$daDangNhap = !empty($_SESSION['daDangNhap']);

$vaiTro = $_SESSION['vaiTro'] ?? '';

$hoTen = $_SESSION['hoTen'] ?? '';

$maNguoiDung = $_SESSION['maNguoiDung'] ?? '';

$tenVaiTro = $danhSachVaiTro[$vaiTro] ?? '';

$chucNang = $danhSachChucNang[$vaiTro] ?? [];

$csrfToken = $_SESSION['csrf_token'];

// Cập nhật thời gian hoạt động
if ($daDangNhap) {

    $_SESSION['thoiGianHoatDong'] = time();

    // Chức năng chung của người dùng
    $chucNang['Thông tin cá nhân'] =
        'pages/thong-tin-ca-nhan/thong-tin-ca-nhan.php?mode=view';

}

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Hệ thống quản lý kho may mặc</title>

    <!-- Liên kết CSS -->

    <link rel="stylesheet"
          href="assets/css/dang-nhap.css">

    <link rel="stylesheet"
          href="assets/css/dang-xuat.css">

</head>

<body>

    <header class="main-header">

        <h1>Hệ thống quản lý kho may mặc</h1>

    </header>

    <?php if (!$daDangNhap): ?>

        <!-- ================================= -->
        <!-- GIAO DIỆN ĐĂNG NHẬP -->
        <!-- ================================= -->

        <div class="login-container">

            <h2>ĐĂNG NHẬP</h2>

            <!-- Thông báo lỗi -->

            <?php if ($thongBao !== ""): ?>

                <div class="error" role="alert">

                    <?= hienThi($thongBao) ?>

                </div>

            <?php endif; ?>

            <!-- Thông báo đăng xuất thành công -->

            <?php if ($thongBaoThanhCong !== ""): ?>

                <div class="success-message">

                    <?= hienThi($thongBaoThanhCong) ?>

                </div>

            <?php endif; ?>

            <!-- Biểu mẫu đăng nhập -->

            <form action="index.php" method="POST">

                <input type="hidden"
                       name="hanhDong"
                       value="dangNhap">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= hienThi($csrfToken) ?>">

                <div class="form-group">

                    <label for="tenDangNhap">
                        Tên đăng nhập
                    </label>

                    <input type="text"
                           id="tenDangNhap"
                           name="tenDangNhap"
                           placeholder="Nhập tên đăng nhập"
                           value="<?= hienThi($tenDangNhap) ?>"
                           autocomplete="username"
                           maxlength="50"
                           required>

                </div>

                <div class="form-group">

                    <label for="matKhau">
                        Mật khẩu
                    </label>

                    <input type="password"
                           id="matKhau"
                           name="matKhau"
                           placeholder="Nhập mật khẩu"
                           autocomplete="current-password"
                           required>

                </div>

                <!-- Hiện và ẩn mật khẩu -->

                <div class="show-password">

                    <input type="checkbox"
                           id="hienMatKhau">

                    <label for="hienMatKhau">
                        Hiện mật khẩu
                    </label>

                </div>

                <button type="submit"
                        class="btn-login">

                    Đăng nhập

                </button>

            </form>

            <div class="footer-login">

                Hệ thống quản lý kho may mặc - TheStars

            </div>

        </div>

    <?php else: ?>

        <!-- ================================= -->
        <!-- GIAO DIỆN TRANG CHỦ -->
        <!-- ================================= -->

        <div class="dashboard">

            <!-- Thanh menu bên trái -->

            <aside class="sidebar">

                <h3><?= hienThi($tenVaiTro) ?></h3>

                <a href="index.php">

                    Trang chủ

                </a>

                <!-- Hiển thị chức năng theo vai trò -->

                <?php foreach ($chucNang as $ten => $url): ?>

                    <?php if (kiemTraLienKet($url)): ?>

                        <a href="<?= hienThi($url) ?>">

                            <?= hienThi($ten) ?>

                        </a>

                    <?php else: ?>

                        <span class="disabled-link">

                            <?= hienThi($ten) ?>

                        </span>

                    <?php endif; ?>

                <?php endforeach; ?>

                <!-- Nút đăng xuất -->

                <button type="button"
                        id="btnDangXuat"
                        class="btn-logout">

                    Đăng xuất

                </button>

            </aside>

            <!-- Nội dung trang chủ -->

            <main class="content">

                <div class="welcome">

                    <h2>

                        Trang chủ - <?= hienThi($tenVaiTro) ?>

                    </h2>

                    <p>

                        Xin chào:

                        <strong>

                            <?= hienThi($hoTen) ?>

                        </strong>

                    </p>

                    <p>

                        Mã người dùng:

                        <?= hienThi($maNguoiDung) ?>

                    </p>

                    <p>

                        Vai trò:

                        <?= hienThi($tenVaiTro) ?>

                    </p>

                    <p class="success">

                        Đăng nhập thành công.

                    </p>

                    <!-- Thông báo lỗi đăng xuất -->

                    <?php if ($thongBao !== ""): ?>

                        <div class="error">

                            <?= hienThi($thongBao) ?>

                        </div>

                    <?php endif; ?>

                </div>

                <h3>Danh sách chức năng</h3>

                <div class="function-list">

                    <?php foreach ($chucNang as $ten => $url): ?>

                        <?php if (kiemTraLienKet($url)): ?>

                            <a class="function-card"
                               href="<?= hienThi($url) ?>">

                                <h4>

                                    <?= hienThi($ten) ?>

                                </h4>

                                <p>Truy cập chức năng</p>

                            </a>

                        <?php else: ?>

                            <div class="function-card">

                                <h4>

                                    <?= hienThi($ten) ?>

                                </h4>

                                <p>Chưa tích hợp chức năng</p>

                            </div>

                        <?php endif; ?>

                    <?php endforeach; ?>

                </div>

            </main>

        </div>

        <!-- ================================= -->
        <!-- HỘP THOẠI XÁC NHẬN ĐĂNG XUẤT -->
        <!-- ================================= -->

        <div id="modalDangXuat"
             class="modal-dang-xuat">

            <div class="modal-content-dang-xuat"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="tieuDeDangXuat">

                <h2 id="tieuDeDangXuat">

                    Xác nhận đăng xuất

                </h2>

                <p>

                    Bạn có chắc chắn muốn đăng xuất
                    khỏi hệ thống không?

                </p>

                <form action="index.php" method="POST">

                    <input type="hidden"
                           name="hanhDong"
                           value="dangXuat">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= hienThi($csrfToken) ?>">

                    <div class="modal-buttons">

                        <!-- Hủy đăng xuất -->

                        <button type="button"
                                id="btnHuyDangXuat"
                                class="btn-huy-dang-xuat">

                            Hủy

                        </button>

                        <!-- Xác nhận đăng xuất -->

                        <button type="submit"
                                class="btn-xac-nhan-dang-xuat">

                            Xác nhận

                        </button>

                    </div>

                </form>

            </div>

        </div>

    <?php endif; ?>

    <!-- Liên kết JavaScript -->

    <script src="assets/js/dang-nhap.js"></script>

    <script src="assets/js/dang-xuat.js"></script>

</body>

</html>