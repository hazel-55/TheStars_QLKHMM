<?php
require_once __DIR__ . '/../../class/common/pagination.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Cache-Control: no-store');

// Kiểm tra đăng nhập
if (
    empty($_SESSION['daDangNhap']) ||
    empty($_SESSION['maNguoiDung'])
) {
    header('Location: ../../index.php');
    exit();
}

// Kiểm tra thời gian hết hạn phiên
$thoiGianHoatDong =
    $_SESSION['thoiGianHoatDong']
    ?? $_SESSION['thoiGianDangNhap']
    ?? time();

if (time() - $thoiGianHoatDong >= 1800) {

    $_SESSION = [];

    session_regenerate_id(true);

    header(
        'Location: ../../index.php?phienHetHan=1'
    );

    exit();
}

// Kiểm tra quyền truy cập
if (($_SESSION['vaiTro'] ?? '') !== 'BGD') {

    http_response_code(403);

    exit('Bạn không có quyền truy cập chức năng này.');
}

$_SESSION['thoiGianHoatDong'] = time();

// ========================================
// LIÊN KẾT CÁC FILE DÙNG CHUNG
// ========================================

require_once __DIR__
    . '/../../class/common/connect.php';

require_once __DIR__
    . '/../../class/nguyenTuanKiet/quanLyDanhMuc/DanhMuc.php';

require_once __DIR__
    . '/../../components/layout/header.php';

require_once __DIR__
    . '/../../components/layout/sidebar.php';

require_once __DIR__
    . '/../../components/layout/footer.php';

$menuConfig = require __DIR__
    . '/../../class/common/menuconfig.php';

// Lấy thông tin người dùng đang đăng nhập
$maNhanVien = $_SESSION['maNguoiDung'];

$userName = $_SESSION['hoTen'];

$role = $_SESSION['vaiTro'];

$roleConfig = $menuConfig['roles'][$role] ?? [
    'roleName' => 'Chưa xác định vai trò',
    'items' => [],
];

$baseUrl = rtrim($menuConfig['baseUrl'], '/');

// Khởi tạo class quản lý danh mục
$danhMuc = new DanhMuc($conn);

// Hàm hiển thị dữ liệu an toàn
function h($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Lấy dữ liệu từ biểu mẫu
function layDuLieu($key)
{
    return is_string($_POST[$key] ?? null)
        ? trim($_POST[$key])
        : '';
}

// Khởi tạo CSRF Token
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));

}

// Xác định loại danh mục
$loai = $_GET['loai'] ?? 'kho';

if (!in_array($loai, ['kho', 'hanghoa'], true)) {
    $loai = 'kho';
}

// Xác định chế độ hiển thị
$mode = $_GET['mode'] ?? 'list';

if (!in_array(
    $mode,
    ['list', 'add', 'edit'],
    true
)) {
    $mode = 'list';
}

$ma = is_string($_GET['ma'] ?? null)
    ? $_GET['ma']
    : '';

$loi = '';

$thongBao = '';

$danhSach = [];
$cacLoaiHang = [];

$cacLoaiKho = ['Nguyên liệu', 'Thành phẩm', 'Hàng lỗi'];
$loaiKhoCu = [
    'Nguyen lieu' => 'Nguyên liệu',
    'Thanh pham' => 'Thành phẩm',
    'Hang loi' => 'Hàng lỗi',
    'Phu lieu' => 'Nguyên liệu',
];

// Dữ liệu mặc định của biểu mẫu
$form = [
    'TenKho' => '',
    'LoaiKho' => 'Nguyên liệu',
    'SucChua' => '',
    'DiaChi' => '',
    'TrangThai' => 'Hoạt động',
    'tenDanhMuc' => '',
    'moTa' => ''
];

// Nhận thông báo sau khi thêm, sửa, xóa
if (isset($_SESSION['thongBaoDanhMuc'])) {

    $thongBao = $_SESSION['thongBaoDanhMuc'];

    unset($_SESSION['thongBaoDanhMuc']);
}

// ========================================
// XỬ LÝ NGHIỆP VỤ
// ========================================

try {

    // Lấy dữ liệu khi chỉnh sửa
    if (
        $mode === 'edit' &&
        $_SERVER['REQUEST_METHOD'] !== 'POST'
    ) {

        $data = $loai === 'kho'
            ? $danhMuc->layKho($ma)
            : $danhMuc->layDanhMucHangHoa($ma);

        if (!$data) {

            $loi = 'Không tìm thấy danh mục.';

            $mode = 'list';

        } else {

            $form = array_merge($form, $data);

            if ($loai === 'kho') {

                // Chuẩn hóa dữ liệu loại kho cũ
                $form['LoaiKho'] = $loaiKhoCu[$form['LoaiKho']] ?? $form['LoaiKho'];

                // Chuẩn hóa trạng thái kho
                $form['TrangThai'] = [
                    'HOAT_DONG' => 'Hoạt động',
                    'Hoat dong' => 'Hoạt động',
                    'NGUNG_HOAT_DONG' => 'Ngừng hoạt động'
                ][$form['TrangThai']] ?? $form['TrangThai'];
            }
        }
    }

    // Xử lý yêu cầu POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $token = $_POST['csrf_token'] ?? '';

        // Kiểm tra CSRF
        if (
            !is_string($token) ||
            !hash_equals(
                $_SESSION['csrf_token'],
                $token
            )
        ) {
            throw new InvalidArgumentException(
                'Yêu cầu không hợp lệ.'
            );
        }

        $hanhDong = layDuLieu('hanhDong');

        $loai = layDuLieu('loai');

        $ma = layDuLieu('ma');

        // Kiểm tra loại danh mục
        if (!in_array(
            $loai,
            ['kho', 'hanghoa'],
            true
        )) {

            $loai = 'kho';

            throw new InvalidArgumentException(
                'Loại danh mục không hợp lệ.'
            );
        }

        // Kiểm tra thao tác
        if (!in_array(
            $hanhDong,
            ['them', 'sua', 'xoa'],
            true
        )) {
            throw new InvalidArgumentException(
                'Thao tác không hợp lệ.'
            );
        }

        // ====================================
        // THÊM HOẶC SỬA DANH MỤC
        // ====================================

        if (
            $hanhDong === 'them' ||
            $hanhDong === 'sua'
        ) {

            $mode = $hanhDong === 'them'
                ? 'add'
                : 'edit';

            $form = [
                'TenKho' => layDuLieu('TenKho'),

                'LoaiKho' => layDuLieu('LoaiKho'),

                'SucChua' => layDuLieu('SucChua'),

                'DiaChi' => layDuLieu('DiaChi'),

                'TrangThai' => layDuLieu('TrangThai'),

                'tenDanhMuc' => layDuLieu('tenDanhMuc'),

                'moTa' => layDuLieu('moTa')
            ];

            // Xử lý danh mục kho
            if ($loai === 'kho') {

                if ($hanhDong === 'them') {

                    $danhMuc->themKho($form);

                } else {

                    $danhMuc->suaKho(
                        $ma,
                        $form
                    );

                }

            } else {

                // Xử lý danh mục hàng hóa
                if ($hanhDong === 'them') {

                    $danhMuc->themDanhMucHangHoa(
                        $form
                    );

                } else {

                    $danhMuc->suaDanhMucHangHoa(
                        $ma,
                        $form
                    );

                }
            }

            $_SESSION['thongBaoDanhMuc'] =
                $hanhDong === 'them'
                ? 'Thêm danh mục thành công.'
                : 'Cập nhật danh mục thành công.';
        }

        // ====================================
        // XÓA DANH MỤC
        // ====================================

        elseif ($hanhDong === 'xoa') {

            $mode = 'list';

            if ($loai === 'kho') {

                $danhMuc->xoaKho($ma);

            } else {

                $danhMuc->xoaDanhMucHangHoa($ma);

            }

            $_SESSION['thongBaoDanhMuc'] =
                'Xóa danh mục thành công.';
        }

        // Quay về danh sách
        header(
            'Location: index.php?loai=' . $loai,
            true,
            303
        );

        exit();
    }

} catch (InvalidArgumentException $e) {

    $loi = $e->getMessage();

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    $loi =
        'Không thể thực hiện thao tác. Vui lòng thử lại.';

} catch (Throwable $e) {

    error_log($e->getMessage());

    $loi =
        'Hệ thống xảy ra lỗi. Vui lòng thử lại.';
}

// ========================================
// LẤY DANH SÁCH DANH MỤC
// ========================================

try {

    $danhSach = $loai === 'kho'
        ? $danhMuc->layDanhSachKho()
        : $danhMuc->layDanhSachHangHoa();

    if ($loai === 'hanghoa' && $mode === 'list') {
        $cacLoaiHang = $danhMuc->layDanhSachLoaiHang();
    }

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    $loi = 'Không thể tải danh sách danh mục.';
}

// ========================================
// HIỂN THỊ GIAO DIỆN DÙNG CHUNG
// ========================================

renderHeader(
    'Quản lý danh mục kho và hàng hóa',
    $userName,
    $roleConfig['roleName'],
    $menuConfig['baseUrl']
);

renderSidebar(
    $roleConfig['items'],
    'quan-ly-danh-muc',
    $roleConfig['roleName'],
    $menuConfig['bottomItems'] ?? []
);

?>

<link
    rel="stylesheet"
    href="<?= h(
        $baseUrl . '/assets/css/quan-ly-danh-muc.css?v=3'
    ) ?>"
>

<main class="app-main">

    <div class="dm-page">

        <h1>Quản lý danh mục kho và hàng hóa</h1>

        <p class="dm-muted">
            Quản lý thông tin danh mục kho và danh mục
            hàng hóa trong hệ thống.
        </p>

        <!-- Chọn loại danh mục -->

        <div class="dm-tabs">

            <a
                href="index.php?loai=kho"
                class="<?= $loai === 'kho'
                    ? 'active'
                    : '' ?>"
            >
                Danh mục kho
            </a>

            <a
                href="index.php?loai=hanghoa"
                class="<?= $loai === 'hanghoa'
                    ? 'active'
                    : '' ?>"
            >
                Danh mục hàng hóa
            </a>

        </div>

        <!-- Thông báo lỗi -->

        <?php if ($loi !== ''): ?>

            <div class="dm-error" role="alert">

                <?= h($loi) ?>

            </div>

        <?php endif; ?>

        <!-- Thông báo thành công -->

        <?php if ($thongBao !== ''): ?>

            <div class="dm-success" role="status">

                <?= h($thongBao) ?>

            </div>

        <?php endif; ?>

        <section class="dm-card">

            <?php if ($mode === 'list'): ?>

                <!-- ================================= -->
                <!-- DANH SÁCH DANH MỤC -->
                <!-- ================================= -->

                <div class="dm-toolbar">

                    <h2>

                        <?= $loai === 'kho'
                            ? 'Danh sách kho'
                            : 'Danh sách danh mục hàng hóa' ?>

                    </h2>

                    <a
                        class="dm-button dm-primary"
                        href="index.php?loai=<?= h($loai) ?>&mode=add"
                    >
                        + Thêm danh mục
                    </a>

                </div>

                <!-- Tìm kiếm -->

                <div class="dm-filters">

                    <input
                        type="search"
                        id="timKiemDanhMuc"
                        placeholder="Tìm kiếm theo mã hoặc tên..."
                    >

                    <?php if ($loai === 'kho'): ?>
                        <select id="locLoaiDanhMuc" aria-label="Lọc theo loại kho">
                            <option value="">Tất cả loại kho</option>
                            <?php foreach ($cacLoaiKho as $value): ?>
                                <option value="<?= h($value) ?>"><?= h($value) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <select id="locLoaiDanhMuc" aria-label="Lọc theo loại hàng hóa">
                            <option value="">Tất cả loại hàng hóa</option>
                            <?php foreach ($cacLoaiHang as $loaiHang): ?>
                                <option value="<?= h($loaiHang['id_loaihang']) ?>">
                                    <?= h($loaiHang['tenloaihang']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>

                </div>

                <div class="dm-scroll">

                    <table class="dm-table">

                        <thead>

                            <?php if ($loai === 'kho'): ?>

                                <tr>
                                    <th>Mã kho</th>
                                    <th>Tên kho</th>
                                    <th>Loại kho</th>
                                    <th>Sức chứa</th>
                                    <th>Địa chỉ</th>
                                    <th>Trạng thái</th>
                                    <th>Thao tác</th>
                                </tr>

                            <?php else: ?>

                                <tr>
                                    <th>Mã danh mục</th>
                                    <th>Tên danh mục</th>
                                    <th>Mô tả</th>
                                    <th>Thao tác</th>
                                </tr>

                            <?php endif; ?>

                        </thead>

                        <tbody id="danhSachDanhMuc">

                            <?php foreach ($danhSach as $dong): ?>

                                <?php

                                $maItem = $loai === 'kho'
                                    ? $dong['MaKho']
                                    : $dong['maDanhMuc'];

                                $tenItem = $loai === 'kho'
                                    ? $dong['TenKho']
                                    : $dong['tenDanhMuc'];

                                $editUrl = 'index.php?'
                                    . http_build_query([
                                        'loai' => $loai,
                                        'mode' => 'edit',
                                        'ma' => $maItem
                                    ]);

                                ?>

                                <tr data-loai-danh-muc="<?= h($loai === 'kho'
                                    ? ($loaiKhoCu[$dong['LoaiKho']] ?? $dong['LoaiKho'])
                                    : $dong['maloaihang']) ?>">

                                    <?php if ($loai === 'kho'): ?>

                                        <td>
                                            <strong>
                                                <?= h($dong['MaKho']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= h($dong['TenKho']) ?>
                                        </td>

                                        <td>
                                            <?= h($dong['LoaiKho']) ?>
                                        </td>

                                        <td>
                                            <?= h($dong['SucChua']) ?>
                                        </td>

                                        <td>
                                            <?= h($dong['DiaChi']) ?>
                                        </td>

                                        <td>

                                            <span class="dm-badge">

                                                <?= h($dong['TrangThai']) ?>

                                            </span>

                                        </td>

                                    <?php else: ?>

                                        <td>
                                            <strong>
                                                <?= h($dong['maDanhMuc']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= h($dong['tenDanhMuc']) ?>
                                        </td>

                                        <td>
                                            <?= h($dong['moTa']) ?>
                                        </td>

                                    <?php endif; ?>

                                    <td class="dm-actions">

                                        <!-- Nút sửa -->

                                        <a
                                            class="dm-button dm-edit"
                                            href="<?= h($editUrl) ?>"
                                        >
                                            Sửa
                                        </a>

                                        <!-- Nút xóa -->

                                        <form
                                            method="POST"
                                            action="index.php?loai=<?= h($loai) ?>"
                                            class="form-xoa"
                                            data-ten="<?= h($tenItem) ?>"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= h(
                                                    $_SESSION['csrf_token']
                                                ) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="hanhDong"
                                                value="xoa"
                                            >

                                            <input
                                                type="hidden"
                                                name="loai"
                                                value="<?= h($loai) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="ma"
                                                value="<?= h($maItem) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="dm-button dm-danger"
                                            >
                                                Xóa
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            <?php if (empty($danhSach)): ?>

                                <tr>

                                    <td colspan="<?= $loai === 'kho'
                                        ? 7
                                        : 4 ?>">

                                        Chưa có dữ liệu danh mục.

                                    </td>

                                </tr>

                            <?php else: ?>
                                <tr id="khongCoDanhMucPhuHop" hidden>
                                    <td colspan="<?= $loai === 'kho' ? 7 : 4 ?>">
                                        <?= $loai === 'kho'
                                            ? 'Không tìm thấy kho phù hợp.'
                                            : 'Không tìm thấy danh mục hàng hóa phù hợp.' ?>
                                    </td>
                                </tr>
                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>
                <?php hienThiPhanTrangDong('dm-pagination', $baseUrl); ?>

            <?php else: ?>

                <!-- ================================= -->
                <!-- BIỂU MẪU THÊM VÀ SỬA DANH MỤC -->
                <!-- ================================= -->

                <h2>

                    <?= $mode === 'add'
                        ? 'Thêm danh mục'
                        : 'Chỉnh sửa danh mục' ?>

                </h2>

                <form
                    method="POST"
                    action="index.php?loai=<?= h($loai) ?>"
                    id="formDanhMuc"
                    class="dm-form"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= h(
                            $_SESSION['csrf_token']
                        ) ?>"
                    >

                    <input
                        type="hidden"
                        name="hanhDong"
                        value="<?= $mode === 'add'
                            ? 'them'
                            : 'sua' ?>"
                    >

                    <input
                        type="hidden"
                        name="loai"
                        value="<?= h($loai) ?>"
                    >

                    <input
                        type="hidden"
                        name="ma"
                        value="<?= h($ma) ?>"
                    >

                    <!-- Hiển thị mã khi chỉnh sửa -->

                    <?php if ($mode === 'edit'): ?>

                        <div class="dm-field">

                            <label>Mã danh mục</label>

                            <input
                                type="text"
                                value="<?= h($ma) ?>"
                                readonly
                            >

                        </div>

                    <?php endif; ?>

                    <?php if ($loai === 'kho'): ?>

                        <!-- BIỂU MẪU DANH MỤC KHO -->

                        <div class="dm-field">

                            <label for="TenKho">

                                Tên kho *

                            </label>

                            <input
                                type="text"
                                id="TenKho"
                                name="TenKho"
                                maxlength="100"
                                value="<?= h($form['TenKho']) ?>"
                                required
                            >

                        </div>

                        <div class="dm-field">

                            <label for="LoaiKho">

                                Loại kho *

                            </label>

                            <select
                                id="LoaiKho"
                                name="LoaiKho"
                                required
                            >

                                <?php foreach ($cacLoaiKho as $value): ?>

                                    <option
                                        value="<?= h($value) ?>"
                                        <?= $form['LoaiKho'] === $value
                                            ? 'selected'
                                            : '' ?>
                                    >

                                        <?= h($value) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="dm-field">

                            <label for="SucChua">

                                Sức chứa *

                            </label>

                            <input
                                type="number"
                                id="SucChua"
                                name="SucChua"
                                min="0.01"
                                step="0.01"
                                value="<?= h($form['SucChua']) ?>"
                                required
                            >

                        </div>

                        <div class="dm-field">

                            <label for="DiaChi">

                                Địa chỉ kho *

                            </label>

                            <input
                                type="text"
                                id="DiaChi"
                                name="DiaChi"
                                maxlength="255"
                                value="<?= h($form['DiaChi']) ?>"
                                required
                            >

                        </div>

                        <div class="dm-field">

                            <label for="TrangThai">

                                Trạng thái hoạt động

                            </label>

                            <select
                                id="TrangThai"
                                name="TrangThai"
                            >

                                <?php foreach ([
                                    'Hoạt động',
                                    'Ngừng hoạt động'
                                ] as $value): ?>

                                    <option
                                        value="<?= h($value) ?>"
                                        <?= $form['TrangThai'] === $value
                                            ? 'selected'
                                            : '' ?>
                                    >

                                        <?= h($value) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                    <?php else: ?>

                        <!-- BIỂU MẪU DANH MỤC HÀNG HÓA -->

                        <div class="dm-field">

                            <label for="tenDanhMuc">

                                Tên danh mục *

                            </label>

                            <input
                                type="text"
                                id="tenDanhMuc"
                                name="tenDanhMuc"
                                maxlength="100"
                                value="<?= h($form['tenDanhMuc']) ?>"
                                required
                            >

                        </div>

                        <div class="dm-field">

                            <label for="moTa">

                                Mô tả

                            </label>

                            <textarea
                                id="moTa"
                                name="moTa"
                                rows="5"
                                maxlength="500"
                            ><?= h($form['moTa']) ?></textarea>

                        </div>

                    <?php endif; ?>

                    <div class="dm-form-actions">

                        <button
                            type="submit"
                            id="btnLuuDanhMuc"
                            class="dm-button dm-primary"
                        >
                            Lưu
                        </button>

                        <a
                            class="dm-button"
                            href="index.php?loai=<?= h($loai) ?>"
                        >
                            Hủy
                        </a>

                    </div>

                </form>

            <?php endif; ?>

        </section>

    </div>

</main>

<!-- Liên kết JavaScript -->

<script
    src="<?= h(
        $baseUrl . '/assets/js/quan-ly-danh-muc.js?v=5'
    ) ?>"
></script>

<?php renderFooter(); ?>
