<?php
require_once __DIR__ . '/../../class/common/pagination.php';
require_once __DIR__ . '/_init.php';

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/leHoangYen/tiepnhanlenhdp/clstiepnhanlenhdp.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';

$baseUrl = $menuConfig['baseUrl'];

$roleConfig = $menuConfig['roles'][$role] ?? [
    'roleName' => 'Nhân viên kho',
    'items' => []
];

// Khởi tạo class với kết nối database
$tiepNhanLenh = new TiepNhanLenhDP($conn);

// Từ khóa tìm kiếm
$tukhoa = trim($_GET['tukhoa'] ?? '');

// Danh sách lệnh
$danhSachLenh = [];
$loi = '';

try {

    $danhSachLenh = $tiepNhanLenh->layDanhSachLenhTheoNhanVien($maNhanVien);
} catch (Throwable $e) {

    $loi = 'Không thể tải danh sách lệnh điều phối: ' . $e->getMessage();
}

// =====================================
// LỌC THEO TỪ KHÓA
// =====================================
if ($tukhoa !== '' && $loi === '') {

    $danhSachLoc = [];

    foreach ($danhSachLenh as $lenh) {

        $maLenh = $lenh['maLenh'] ?? '';
        $maPhieu = $lenh['maPhieu'] ?? '';
        $tenKho = $lenh['tenKho'] ?? '';
        $loaiNghiepVu = $lenh['loaiNghiepVu'] ?? '';

        if (
            stripos($maLenh, $tukhoa) !== false ||
            stripos($maPhieu, $tukhoa) !== false ||
            stripos($tenKho, $tukhoa) !== false ||
            stripos($loaiNghiepVu, $tukhoa) !== false
        ) {
            $danhSachLoc[] = $lenh;
        }
    }

    $danhSachLenh = $danhSachLoc;
}

// =====================================
// THỐNG KÊ TRẠNG THÁI
// =====================================
$tongSoLenh = count($danhSachLenh);
$choTiepNhan = 0;
$daTiepNhan = 0;
$daHuy = 0;

foreach ($danhSachLenh as $lenh) {

    $trangThai = $lenh['trangThai'] ?? '';

    if ($trangThai === 'Chờ tiếp nhận') {
        $choTiepNhan++;
    } elseif ($trangThai === 'Đã tiếp nhận') {
        $daTiepNhan++;
    } elseif ($trangThai === 'Đã hủy') {
        $daHuy++;
    }
}

// =====================================
// THÔNG BÁO
// =====================================
$thongBao = $_SESSION['thongbao_tiepnhanlenhdp'] ?? '';
$loaiThongBao = $_SESSION['loai_thongbao_tiepnhanlenhdp'] ?? 'success';

unset($_SESSION['thongbao_tiepnhanlenhdp']);
unset($_SESSION['loai_thongbao_tiepnhanlenhdp']);

renderHeader(
    'Tiếp nhận lệnh điều phối',
    $userName,
    $roleConfig['roleName'],
    $baseUrl
);

renderSidebar(
    $roleConfig['items'],
    'tiep-nhan-lenh-dp',
    $roleConfig['roleName'],
    []
);
?>

<link rel="stylesheet"
    href="<?= htmlspecialchars(
                rtrim($baseUrl, '/') . '/assets/css/tiepnhanlenhdp.css?v=5',
                ENT_QUOTES,
                'UTF-8'
            ) ?>">

<div class="app-main">

    <main class="tnldp-page">

        <div class="tnldp-heading">
            <div>
                <h1>Tiếp nhận lệnh điều phối</h1>

                <p class="tnldp-muted">
                    Theo dõi và tiếp nhận các lệnh điều phối được Quản lý kho phân công.
                </p>
            </div>
        </div>

        <?php if ($thongBao !== ''): ?>

            <div class="<?= $loaiThongBao === 'error' ? 'tnldp-error' : 'tnldp-success' ?>">
                <?= htmlspecialchars($thongBao, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>

        <?php if ($loi !== ''): ?>

            <div class="tnldp-error">
                <?= htmlspecialchars($loi, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php else: ?>

            <!-- THỐNG KÊ -->
            <div class="tnldp-summary">

                <div class="tnldp-summary-item">
                    Tổng số lệnh
                    <strong><?= $tongSoLenh ?></strong>
                </div>

                <div class="tnldp-summary-item">
                    Chờ tiếp nhận
                    <strong><?= $choTiepNhan ?></strong>
                </div>

                <div class="tnldp-summary-item">
                    Đã tiếp nhận
                    <strong><?= $daTiepNhan ?></strong>
                </div>

            </div>

            <!-- DANH SÁCH LỆNH -->
            <section class="tnldp-card">

                <div class="tnldp-card-title">
                    <div>
                        <h2>Danh sách lệnh điều phối</h2>

                        <p>
                            Các lệnh được phân công cho nhân viên kho.
                        </p>
                    </div>
                </div>

                <!-- TÌM KIẾM -->
                <form method="GET" action="index.php" class="tnldp-filters">

                    <input
                        type="text"
                        name="tukhoa"
                        value="<?= htmlspecialchars($tukhoa, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Nhập mã lệnh, mã yêu cầu hoặc tên kho">

                    <button type="submit" class="tnldp-button tnldp-primary">
                        Tìm kiếm
                    </button>

                    <a href="index.php" class="tnldp-button">
                        Làm mới
                    </a>

                </form>

                <!-- BẢNG DANH SÁCH -->
                <div class="tnldp-orders">

                    <?php $phanTrang = phanTrang($danhSachLenh, $_GET['page'] ?? null); ?>
                    <table class="tnldp-list-table">

                        <thead>
                            <tr>
                                <th>STT</th>
                                <th>Mã lệnh</th>
                                <th>Mã yêu cầu</th>
                                <th>Loại nghiệp vụ</th>
                                <th>Kho thực hiện</th>
                                <th>Ngày lập</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($danhSachLenh)): ?>

                                <tr>
                                    <td colspan="8" class="tnldp-empty">
                                        Không có lệnh điều phối nào được phân công.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($phanTrang['duLieu'] as $index => $lenh): ?>

                                    <?php
                                    $maLenh = $lenh['maLenh'] ?? '';
                                    $maPhieu = $lenh['maPhieu'] ?? '';
                                    $loaiNghiepVu = $lenh['loaiNghiepVu'] ?? '';
                                    $tenKho = $lenh['tenKho'] ?? '';
                                    $ngayLap = $lenh['ngayLap'] ?? '';
                                    $trangThai = $lenh['trangThai'] ?? '';

                                    // Hiển thị loại nghiệp vụ
                                    if ($loaiNghiepVu === 'XUAT') {
                                        if (!empty($lenh['maYCXTP'])) {
                                            $loaiHienThi = 'Xuất thành phẩm';
                                        } elseif (!empty($lenh['maYCXNL'])) {
                                            $loaiHienThi = 'Xuất nguyên liệu';
                                        } elseif (!empty($lenh['maBBHangLoi'])) {
                                            $loaiHienThi = 'Xử lý hàng lỗi';
                                        } else {
                                            $loaiHienThi = 'Xuất kho';
                                        }
                                    } elseif ($loaiNghiepVu === 'NHAP') {
                                        $loaiHienThi = 'Nhập kho';
                                    } else {
                                        $loaiHienThi = $loaiNghiepVu;
                                    }
                                    $classTrangThai = 'tnldp-default';

                                    if ($trangThai === 'Chờ tiếp nhận') {
                                        $classTrangThai = 'tnldp-CHO_TIEP_NHAN';
                                    } elseif ($trangThai === 'Đã tiếp nhận') {
                                        $classTrangThai = 'tnldp-DA_TIEP_NHAN';
                                    } elseif ($trangThai === 'Đang xử lý') {
                                        $classTrangThai = 'tnldp-DANG_XU_LY';
                                    } elseif ($trangThai === 'Hoàn thành') {
                                        $classTrangThai = 'tnldp-HOAN_THANH';
                                    } elseif ($trangThai === 'Đã hủy') {
                                        $classTrangThai = 'tnldp-DA_HUY';
                                    }
                                    ?>

                                    <tr>

                                        <td data-label="STT"><?= $index + 1 ?></td>

                                        <td data-label="Mã lệnh">
                                            <strong>
                                                <?= htmlspecialchars($maLenh, ENT_QUOTES, 'UTF-8') ?>
                                            </strong>
                                        </td>

                                        <td data-label="Mã yêu cầu">
                                            <?= htmlspecialchars($maPhieu, ENT_QUOTES, 'UTF-8') ?>
                                        </td>

                                        <td data-label="Loại nghiệp vụ">
                                            <?= htmlspecialchars($loaiHienThi, ENT_QUOTES, 'UTF-8') ?>
                                        </td>

                                        <td data-label="Kho thực hiện">
                                            <?= htmlspecialchars($tenKho ?: 'Chưa xác định', ENT_QUOTES, 'UTF-8') ?>
                                        </td>

                                        <td data-label="Ngày lập">
                                            <?= !empty($ngayLap)
                                                ? htmlspecialchars(date('d/m/Y H:i', strtotime($ngayLap)), ENT_QUOTES, 'UTF-8')
                                                : '--' ?>
                                        </td>

                                        <td data-label="Trạng thái">
                                            <span class="tnldp-badge <?= $classTrangThai ?>">
                                                <?= htmlspecialchars($trangThai, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>

                                        <td data-label="Thao tác">
                                            <a
                                                class="tnldp-button tnldp-primary"
                                                href="chitiet_lenh.php?malenh=<?= urlencode($maLenh) ?>">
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

            </section>

        <?php endif; ?>

    </main>

</div>

<?php renderFooter(); ?>
