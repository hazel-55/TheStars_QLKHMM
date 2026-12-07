```php
<?php

require_once __DIR__ . '/../../class/common/pagination.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/leHoangYen/dieuPhoiKho/clsDieuPhoiKho.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';

$baseUrl = $menuConfig['baseUrl'];

$role = 'QUAN_LY_KHO';

$roleConfig = $menuConfig['roles'][$role] ?? [
    'roleName' => 'Quản lý kho',
    'items' => []
];

/* =====================================
   1. LẤY THÔNG TIN NGƯỜI DÙNG
===================================== */

$maNguoiLap = 'QLK001';
$userName = 'Lê Hoàng Yến';

/* =====================================
   2. KHỞI TẠO CLASS
===================================== */

$dieuPhoi = new DieuPhoiKho($conn);

$loi = '';
$danhSachYeuCau = [];
$danhSachLoc = [];

/* =====================================
   3. LẤY DANH SÁCH YÊU CẦU
===================================== */

try {

    $nguoiLap = $dieuPhoi->layNguoiLap();

    if (!$nguoiLap) {
        throw new Exception(
            'Không tìm thấy quản lý kho QLK001 đang hoạt động trong hệ thống.'
        );
    }

    $maNguoiLap = $nguoiLap['MaNguoiDung'];
    $userName = $nguoiLap['HoTen'];

    $danhSachYeuCau = $dieuPhoi->layDanhSachYeuCauChoXuLy();
} catch (Throwable $e) {

    $loi = 'Không thể tải danh sách phiếu yêu cầu: ' . $e->getMessage();
}

/* =====================================
   4. TÌM KIẾM VÀ LỌC
===================================== */

$tukhoa = isset($_GET['tukhoa'])
    ? trim($_GET['tukhoa'])
    : '';

$loaiNghiepVu = isset($_GET['loai'])
    ? trim($_GET['loai'])
    : '';

if ($loi === '') {

    foreach ($danhSachYeuCau as $yeuCau) {

        $maYeuCau = $yeuCau['maYeuCau'] ?? '';
        $loai = $yeuCau['loaiNghiepVu'] ?? '';

        $hopTuKhoa = $tukhoa === ''
            || stripos($maYeuCau, $tukhoa) !== false;

        $hopLoai = $loaiNghiepVu === ''
            || $loai === $loaiNghiepVu;

        if ($hopTuKhoa && $hopLoai) {
            $danhSachLoc[] = $yeuCau;
        }
    }
}

/* =====================================
   5. THỐNG KÊ
===================================== */

$tongSoPhieu = count($danhSachYeuCau);

$soPhieuXuatThanhPham = 0;
$soPhieuXuatNguyenLieu = 0;
$soPhieuNhapThanhPham = 0;

foreach ($danhSachYeuCau as $yeuCau) {

    if (($yeuCau['loaiNghiepVu'] ?? '') === 'Xuất thành phẩm') {
        $soPhieuXuatThanhPham++;
    }

    if (($yeuCau['loaiNghiepVu'] ?? '') === 'Xuất nguyên liệu') {
        $soPhieuXuatNguyenLieu++;
    }

    if (($yeuCau['loaiNghiepVu'] ?? '') === 'Nhập thành phẩm') {
        $soPhieuNhapThanhPham++;
    }
}

$tongLoaiNghiepVu = 0;

if ($soPhieuXuatThanhPham > 0) {
    $tongLoaiNghiepVu++;
}

if ($soPhieuXuatNguyenLieu > 0) {
    $tongLoaiNghiepVu++;
}

if ($soPhieuNhapThanhPham > 0) {
    $tongLoaiNghiepVu++;
}

foreach ($danhSachYeuCau as $yeuCau) {
    if (($yeuCau['loaiNghiepVu'] ?? '') === 'Xử lý hàng lỗi') {
        $tongLoaiNghiepVu++;
        break;
    }
}

/* =====================================
   6. THÔNG BÁO
===================================== */

$thongBao = '';
$loaiThongBao = '';

if (isset($_SESSION['thongbao_dieuphoi'])) {

    $thongBao = $_SESSION['thongbao_dieuphoi'];

    $loaiThongBao = $_SESSION['loai_thongbao_dieuphoi'] ?? 'success';

    unset($_SESSION['thongbao_dieuphoi']);
    unset($_SESSION['loai_thongbao_dieuphoi']);
}

/* =====================================
   7. HEADER VÀ SIDEBAR
===================================== */

renderHeader(
    'Điều phối kho',
    $userName,
    $roleConfig['roleName'],
    $baseUrl
);

renderSidebar(
    $roleConfig['items'],
    'dieu-phoi-kho',
    $roleConfig['roleName'],
    $menuConfig['bottomItems'] ?? []
);

?>

<link rel="stylesheet"
    href="<?= htmlspecialchars(
                rtrim($baseUrl, '/') . '/assets/css/dieu_phoi_kho.css?v=2',
                ENT_QUOTES,
                'UTF-8'
            ) ?>">

<div class="app-main">

    <main class="dpk-page">

        <div class="dpk-card">

            <!-- TIÊU ĐỀ -->
            <div class="dpk-header">

                <div>
                    <h1 class="dpk-title">
                        Điều phối kho
                    </h1>

                    <p class="dpk-description">
                        Quản lý và phân công xử lý các phiếu yêu cầu nhập, xuất kho.
                    </p>
                </div>

                <a href="danh_sach_lenh.php" class="dpk-button">
                    <i class="fas fa-list"></i>
                    Danh sách lệnh điều phối
                </a>

            </div>

            <!-- THÔNG BÁO -->
            <?php if ($thongBao !== ''): ?>

                <div class="<?= $loaiThongBao === 'error'
                                ? 'dpk-error'
                                : 'dpk-success' ?>">

                    <?= htmlspecialchars(
                        $thongBao,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </div>

            <?php endif; ?>

            <!-- LỖI -->
            <?php if ($loi !== ''): ?>

                <div class="dpk-error">
                    <?= htmlspecialchars(
                        $loi,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>

            <?php else: ?>

                <!-- THỐNG KÊ -->
                <div class="dpk-statistics">

                    <div class="dpk-stat-box">

                        <div class="dpk-stat-label">
                            Tổng phiếu chờ điều phối
                        </div>

                        <div class="dpk-stat-number">
                            <?= $tongSoPhieu ?>
                        </div>

                    </div>

                    <div class="dpk-stat-box">

                        <div class="dpk-stat-label">
                            Phiếu xuất thành phẩm
                        </div>

                        <div class="dpk-stat-number">
                            <?= $soPhieuXuatThanhPham ?>
                        </div>

                    </div>

                    <div class="dpk-stat-box">

                        <div class="dpk-stat-label">
                            Phiếu xuất nguyên liệu
                        </div>

                        <div class="dpk-stat-number">
                            <?= $soPhieuXuatNguyenLieu ?>
                        </div>

                    </div>

                    <div class="dpk-stat-box">

                        <div class="dpk-stat-label">
                            Phiếu nhập thành phẩm
                        </div>

                        <div class="dpk-stat-number">
                            <?= $soPhieuNhapThanhPham ?>
                        </div>

                    </div>

                    <div class="dpk-stat-box">

                        <div class="dpk-stat-label">
                            Tổng số loại nghiệp vụ
                        </div>

                        <div class="dpk-stat-number">
                            <?= $tongLoaiNghiepVu ?>
                        </div>

                    </div>

                </div>

                <!-- DANH SÁCH -->
                <div class="dpk-section-heading">

                    <h2>Danh sách phiếu yêu cầu</h2>

                    <p>
                        Các phiếu có trạng thái Chờ xử lý đang chờ được phân công.
                    </p>

                </div>

                <!-- TÌM KIẾM -->
                <form method="GET"
                    action="index.php"
                    class="dpk-filter">

                    <input
                        type="text"
                        name="tukhoa"
                        value="<?= htmlspecialchars(
                                    $tukhoa,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                        placeholder="Nhập mã phiếu yêu cầu">

                    <select name="loai">

                        <option value="">
                            Tất cả nghiệp vụ
                        </option>

                        <option
                            value="Xuất thành phẩm"
                            <?= $loaiNghiepVu === 'Xuất thành phẩm'
                                ? 'selected'
                                : '' ?>>

                            Xuất thành phẩm

                        </option>

                        <option
                            value="Xuất nguyên liệu"
                            <?= $loaiNghiepVu === 'Xuất nguyên liệu'
                                ? 'selected'
                                : '' ?>>

                            Xuất nguyên liệu

                        </option>

                        <option
                            value="Nhập thành phẩm"
                            <?= $loaiNghiepVu === 'Nhập thành phẩm'
                                ? 'selected'
                                : '' ?>>

                            Nhập thành phẩm

                        </option>

                        <option
                            value="Xử lý hàng lỗi"
                            <?= $loaiNghiepVu === 'Xử lý hàng lỗi'
                                ? 'selected'
                                : '' ?>>

                            Xử lý hàng lỗi

                        </option>

                    </select>

                    <button
                        type="submit"
                        class="dpk-button dpk-primary">

                        <i class="fas fa-search"></i>
                        Tìm kiếm

                    </button>

                    <a href="index.php" class="dpk-button">
                        <i class="fas fa-sync-alt"></i>
                        Làm mới
                    </a>

                </form>

                <!-- BẢNG PHIẾU -->
                <div class="dpk-table-wrapper">

                    <?php $phanTrang = phanTrang($danhSachLoc, $_GET['page'] ?? null); ?>
                    <table class="dpk-table">

                        <thead>

                            <tr>
                                <th>STT</th>
                                <th>Mã phiếu yêu cầu</th>
                                <th>Loại nghiệp vụ</th>
                                <th>Ngày lập</th>
                                <th>Số mặt hàng</th>
                                <th>Tổng số lượng</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if (empty($danhSachLoc)): ?>

                                <tr>
                                    <td colspan="8" class="dpk-empty">

                                        <?php if ($tongSoPhieu === 0): ?>

                                            Hiện chưa có phiếu yêu cầu nào đang chờ điều phối.

                                        <?php else: ?>

                                            Không tìm thấy phiếu yêu cầu phù hợp.

                                        <?php endif; ?>

                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($phanTrang['duLieu'] as $index => $yeuCau): ?>

                                    <?php
                                    $maYeuCau = $yeuCau['maYeuCau'] ?? '';
                                    $loai = $yeuCau['loaiNghiepVu'] ?? '';
                                    $ngayLap = $yeuCau['ngayLap'] ?? '';
                                    $soMatHang = $yeuCau['soMatHang'] ?? 0;
                                    $tongSoLuong = $yeuCau['tongSoLuong'] ?? 0;
                                    $trangThai = $yeuCau['trangThai'] ?? '';
                                    ?>

                                    <tr>

                                        <td>
                                            <?= $index + 1 ?>
                                        </td>

                                        <td class="dpk-code">
                                            <?= htmlspecialchars(
                                                $maYeuCau,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $loai,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= !empty($ngayLap)
                                                ? date('d/m/Y', strtotime($ngayLap))
                                                : '--' ?>
                                        </td>

                                        <td>
                                            <?= (int) $soMatHang ?>
                                        </td>

                                        <td>
                                            <?= number_format(
                                                (int) $tongSoLuong,
                                                0,
                                                ',',
                                                '.'
                                            ) ?>
                                        </td>

                                        <td>
                                            <span class="dpk-status">
                                                <?= htmlspecialchars(
                                                    $trangThai,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>
                                        </td>

                                        <td>

                                            <a
                                                href="chi_tiet_yeu_cau.php?maYeuCau=<?= urlencode($maYeuCau) ?>&loai=<?= urlencode($loai) ?>"
                                                class="dpk-button dpk-primary dpk-small">

                                                <i class="fas fa-eye"></i>
                                                Xem chi tiết

                                            </a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>
                <?php hienThiPhanTrang($phanTrang, $_GET); ?>

                <!-- GHI CHÚ -->
                <div class="dpk-note">

                    <strong>Lưu ý:</strong>

                    Chỉ những phiếu có trạng thái
                    <strong>Chờ xử lý</strong>
                    mới được hiển thị để quản lý kho thực hiện điều phối.

                    Sau khi lập lệnh, phiếu phân công sẽ có trạng thái
                    <strong>Chờ tiếp nhận</strong>.

                </div>

            <?php endif; ?>

        </div>

    </main>

</div>

<?php renderFooter(); ?>
```
