<?php
require_once __DIR__ . '/../../class/common/pagination.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/leHoangYen/yeuCauXuatThanhPham/clsxuatthanhpham.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';

$baseUrl = $menuConfig['baseUrl'];

// Thông tin người dùng
$userName = 'Lê Hoàng Yến';
$role = 'BO_PHAN_BAN_HANG';

$roleConfig = $menuConfig['roles'][$role] ?? [
    'roleName' => 'Bộ phận bán hàng',
    'items' => []
];

// Lấy danh sách chức năng của vai trò
$danhSachChucNang = $roleConfig['items'];

// Khởi tạo lớp xử lý
$yeuCauXuat = new YeuCauXuatThanhPham($conn);

// Từ khóa tìm kiếm
$tukhoa = isset($_GET['tukhoa'])
    ? trim($_GET['tukhoa'])
    : '';

$danhSachDonHang = [];
$loi = '';

try {
    $danhSachDonHang = $yeuCauXuat->layDanhSachDonHangCanLap($tukhoa);

    if (!is_array($danhSachDonHang)) {
        $danhSachDonHang = [];
    }
} catch (Throwable $e) {
    $loi = 'Không thể tải danh sách đơn hàng. Vui lòng kiểm tra kết nối cơ sở dữ liệu.';
}

// Thông báo từ session
$thongBao = '';
$loaiThongBao = '';

if (isset($_SESSION['thongbao_xuat_thanh_pham'])) {
    $thongBao = $_SESSION['thongbao_xuat_thanh_pham'];
    $loaiThongBao = $_SESSION['loai_thongbao_xuat_thanh_pham'] ?? 'success';

    unset($_SESSION['thongbao_xuat_thanh_pham']);
    unset($_SESSION['loai_thongbao_xuat_thanh_pham']);
}

renderHeader(
    'Lập yêu cầu xuất thành phẩm',
    $userName,
    $roleConfig['roleName'],
    $baseUrl
);

renderSidebar(
    $danhSachChucNang,
    'xuat-thanh-pham',
    $roleConfig['roleName'],
    []
);
?>

<link rel="stylesheet"
    href="<?= htmlspecialchars(
                rtrim($baseUrl, '/') . '/assets/css/xuat_thanh_pham.css?v=2',
                ENT_QUOTES,
                'UTF-8'
            ) ?>">

<div class="app-main">
    <main class="xtp-page">

        <div class="xtp-card">

            <!-- Tiêu đề -->
            <div class="xtp-header">
                <div>
                    <h1 class="xtp-title">
                        Lập yêu cầu xuất thành phẩm
                    </h1>

                    <p class="xtp-muted">
                        Chọn đơn hàng khách hàng để lập yêu cầu xuất thành phẩm gửi đến quản lý kho.
                    </p>
                </div>

                <a class="xtp-button"
                    href="danh_sach_phieu.php">
                    <i class="fas fa-list"></i>
                    Danh sách phiếu yêu cầu
                </a>
            </div>

            <!-- Thông báo -->
            <?php if ($thongBao !== ''): ?>
                <div class="<?= $loaiThongBao === 'error' ? 'xtp-error' : 'xtp-success' ?>">
                    <?= htmlspecialchars($thongBao, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <!-- Thông tin lỗi -->
            <?php if ($loi !== ''): ?>

                <div class="xtp-error">
                    <?= htmlspecialchars($loi, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php else: ?>

                <!-- Tìm kiếm -->
                <form method="GET" action="index.php" class="xtp-search">

                    <div class="xtp-search-input">
                        <i class="fas fa-search"></i>

                        <input
                            type="text"
                            name="tukhoa"
                            value="<?= htmlspecialchars($tukhoa, ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="Nhập mã đơn hàng hoặc thông tin khách hàng">
                    </div>

                    <button type="submit" class="xtp-button xtp-primary">
                        <i class="fas fa-search"></i>
                        Tìm kiếm
                    </button>

                    <a href="index.php" class="xtp-button">
                        <i class="fas fa-redo"></i>
                        Làm mới
                    </a>

                </form>

                <!-- Thống kê -->
                <div class="xtp-summary">
                    <div class="xtp-summary-icon">
                        <i class="fas fa-file-invoice"></i>
                    </div>

                    <div>
                        <span>Tổng số đơn hàng đủ điều kiện</span>
                        <strong><?= count($danhSachDonHang) ?></strong>
                    </div>
                </div>

                <!-- Bảng danh sách -->
                <div class="xtp-scroll">

                    <?php $phanTrang = phanTrang($danhSachDonHang, $_GET['page'] ?? null); ?>
                    <table class="xtp-list-table">

                        <thead>
                            <tr>
                                <th>STT</th>
                                <th>Mã đơn hàng</th>
                                <th>Ngày đặt</th>
                                <th>Ngày giao</th>
                                <th>Thông tin khách hàng</th>
                                <th>Trạng thái đơn hàng</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($danhSachDonHang)): ?>

                                <tr>
                                    <td colspan="7" class="xtp-empty">
                                        <i class="fas fa-inbox"></i>
                                        <p>Không tìm thấy đơn hàng phù hợp.</p>
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php
                                $stt = 1;

                                foreach ($phanTrang['duLieu'] as $donHang):

                                    // Hỗ trợ cả tên cột thường và camelCase
                                    $maDon = $donHang['madon'] ?? $donHang['maDon'] ?? '';
                                    $ngayDat = $donHang['ngaydat'] ?? $donHang['ngayDat'] ?? '';
                                    $ngayGiao = $donHang['ngaygiao'] ?? $donHang['ngayGiao'] ?? '';
                                    $thongTinKhachHang = $donHang['thongtinkhachhang']
                                        ?? $donHang['thongTinKhachHang']
                                        ?? '';
                                    $trangThai = $donHang['trangthai']
                                        ?? $donHang['trangThai']
                                        ?? '';
                                ?>

                                    <tr>

                                        <td><?= $stt++ ?></td>

                                        <td>
                                            <span class="xtp-code">
                                                <?= htmlspecialchars((string)$maDon, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?php
                                            echo !empty($ngayDat)
                                                ? date('d/m/Y', strtotime($ngayDat))
                                                : '--';
                                            ?>
                                        </td>

                                        <td>
                                            <?php
                                            echo !empty($ngayGiao)
                                                ? date('d/m/Y', strtotime($ngayGiao))
                                                : '--';
                                            ?>
                                        </td>

                                        <td class="xtp-customer">
                                            <?= htmlspecialchars(
                                                (string)$thongTinKhachHang,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <span class="xtp-badge">
                                                <?= htmlspecialchars(
                                                    (string)$trangThai,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <a
                                                class="xtp-button xtp-primary xtp-action"
                                                href="lap_yeu_cau.php?madon=<?= urlencode((string)$maDon) ?>">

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

            <?php endif; ?>

        </div>

    </main>
</div>

<?php renderFooter(); ?>