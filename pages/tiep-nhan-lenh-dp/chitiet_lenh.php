<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/leHoangYen/tiepnhanlenhdp/clstiepnhanlenhdp.php';

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';

$baseUrl = $menuConfig['baseUrl'];
// TẠM THỜI: Kiểm thử bằng tài khoản nhân viên Kiệt
$_SESSION['maNhanVienKho'] = 'KIET000001';
$_SESSION['tenNhanVienKho'] = 'Nguyễn Tuấn Kiệt';

// Lấy thông tin nhân viên từ session
$maNhanVien = $_SESSION['maNhanVienKho'];
$userName = $_SESSION['tenNhanVienKho'];

$maNhanVien = $_SESSION['maNhanVienKho'];
$userName = $_SESSION['tenNhanVienKho'];

$role = 'NHAN_VIEN_KHO';

$roleConfig = $menuConfig['roles'][$role] ?? [
    'roleName' => 'Nhân viên kho',
    'items' => []
];

// Khởi tạo class và truyền kết nối database
$lopTiepNhan = new TiepNhanLenhDP($conn);

// Lấy mã lệnh
$maLenh = isset($_GET['malenh']) ? trim($_GET['malenh']) : '';

if ($maLenh === '') {
    header('Location: index.php');
    exit;
}

// Xử lý tiếp nhận lệnh
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['tiepNhanLenh'])) {

        $ketQua = $lopTiepNhan->tiepNhanLenh(
            $maLenh,
            $maNhanVien
        );

        $_SESSION['thongbao_tiepnhanlenhdp'] =
            $ketQua['thongBao'] ?? 'Không thể thực hiện thao tác.';

        $_SESSION['loai_thongbao_tiepnhanlenhdp'] =
            !empty($ketQua['thanhCong']) ? 'success' : 'error';

        header('Location: chitiet_lenh.php?malenh=' . urlencode($maLenh));
        exit;
    }
}

// Lấy thông tin lệnh từ database
$lenh = $lopTiepNhan->layChiTietLenh(
    $maLenh,
    $maNhanVien
);

// Không tìm thấy lệnh hoặc lệnh không thuộc nhân viên này
if ($lenh === null || $lenh === false) {
    $_SESSION['thongbao_tiepnhanlenhdp'] =
        'Không tìm thấy lệnh hoặc bạn không được phân công thực hiện lệnh này.';

    $_SESSION['loai_thongbao_tiepnhanlenhdp'] = 'error';

    header('Location: index.php');
    exit;
}

// Nếu lệnh đã bị hủy
if (($lenh['trangThai'] ?? '') === 'Đã hủy') {

    $_SESSION['thongbao_tiepnhanlenhdp'] =
        'Lệnh điều phối đã bị hủy, không thể tiếp nhận.';

    $_SESSION['loai_thongbao_tiepnhanlenhdp'] = 'error';

    header('Location: index.php');
    exit;
}

// Danh sách chi tiết
$chiTiet = $lenh['chiTiet'] ?? [];

// Chuyển mã nghiệp vụ thành tên dễ đọc
$loaiNghiepVu = $lenh['loaiNghiepVu'] ?? '';

if ($loaiNghiepVu === 'XUAT') {
    $tenLoaiNghiepVu = 'Xuất kho';
} elseif ($loaiNghiepVu === 'NHAP') {
    $tenLoaiNghiepVu = 'Nhập kho';
} else {
    $tenLoaiNghiepVu = $loaiNghiepVu;
}

// Xác định trạng thái
$trangThai = $lenh['trangThai'] ?? '';

$classTrangThai = 'tnldp-CHO_TIEP_NHAN';

if ($trangThai === 'Đã tiếp nhận') {
    $classTrangThai = 'tnldp-DA_TIEP_NHAN';
} elseif ($trangThai === 'Đã hủy') {
    $classTrangThai = 'tnldp-DA_HUY';
}

// Thông báo
$thongBao = $_SESSION['thongbao_tiepnhanlenhdp'] ?? '';
$loaiThongBao = $_SESSION['loai_thongbao_tiepnhanlenhdp'] ?? '';

unset($_SESSION['thongbao_tiepnhanlenhdp']);
unset($_SESSION['loai_thongbao_tiepnhanlenhdp']);

// Hàm hiển thị dữ liệu an toàn
function hienThi($giaTri)
{
    return htmlspecialchars(
        (string)($giaTri ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

renderHeader(
    'Chi tiết lệnh điều phối',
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
    href="<?= hienThi($baseUrl . '/assets/css/tiepnhanlenhdp.css?v=4') ?>">

<div class="app-main">
    <main class="tnldp-page">

        <!-- TIÊU ĐỀ -->
        <div class="tnldp-heading">
            <div>
                <h1>Chi tiết lệnh điều phối</h1>
                <p class="tnldp-muted">
                    Xem thông tin và tiếp nhận lệnh được phân công.
                </p>
            </div>

            <a href="index.php" class="tnldp-button">
                Quay lại danh sách
            </a>
        </div>

        <!-- THÔNG BÁO -->
        <?php if ($thongBao !== ''): ?>
            <div class="<?= $loaiThongBao === 'success'
                            ? 'tnldp-success'
                            : 'tnldp-error' ?>">
                <?= hienThi($thongBao) ?>
            </div>
        <?php endif; ?>

        <!-- THÔNG TIN LỆNH -->
        <section class="tnldp-card">

            <h2 class="tnldp-card-title">
                Thông tin lệnh điều phối
            </h2>

            <div class="tnldp-detail-grid">

                <div class="tnldp-detail-box">
                    <span>Mã lệnh điều phối</span>
                    <strong><?= hienThi($lenh['maLenh'] ?? '') ?></strong>
                </div>

                <div class="tnldp-detail-box">
                    <span>Mã yêu cầu</span>
                    <strong><?= hienThi($lenh['maPhieu'] ?? '') ?></strong>
                </div>

                <div class="tnldp-detail-box">
                    <span>Loại nghiệp vụ</span>
                    <strong><?= hienThi($tenLoaiNghiepVu) ?></strong>
                </div>

                <div class="tnldp-detail-box">
                    <span>Ngày lập lệnh</span>
                    <strong><?= hienThi($lenh['ngayLap'] ?? '') ?></strong>
                </div>

                <div class="tnldp-detail-box">
                    <span>Mã kho</span>
                    <strong><?= hienThi($lenh['maKho'] ?? 'Chưa có thông tin') ?></strong>
                </div>

                <div class="tnldp-detail-box">
                    <span>Tên kho</span>
                    <strong><?= hienThi($lenh['tenKho'] ?? 'Chưa có thông tin') ?></strong>
                </div>

                <div class="tnldp-detail-box">
                    <span>Loại kho</span>
                    <strong><?= hienThi($lenh['loaiKho'] ?? 'Chưa có thông tin') ?></strong>
                </div>

                <div class="tnldp-detail-box">
                    <span>Danh mục hàng</span>
                    <strong><?= hienThi($lenh['danhMucHang'] ?? 'Chưa có thông tin') ?></strong>
                </div>

                <div class="tnldp-detail-box">
                    <span>Sức chứa kho</span>
                    <strong><?= hienThi($lenh['sucChua'] ?? 'Chưa cập nhật') ?></strong>
                </div>

                <div class="tnldp-detail-box">
                    <span>Địa chỉ kho</span>
                    <strong><?= hienThi($lenh['diaChi'] ?? 'Chưa cập nhật') ?></strong>
                </div>

                <div class="tnldp-detail-box">
                    <span>Mã nhân viên kho</span>
                    <strong><?= hienThi($lenh['maNhanVienKho'] ?? '') ?></strong>
                </div>

                <div class="tnldp-detail-box">
                    <span>Nhân viên phụ trách</span>
                    <strong><?= hienThi($lenh['tenNhanVienKho'] ?? 'Chưa có thông tin') ?></strong>
                </div>

                <div class="tnldp-detail-box">
                    <span>Trạng thái lệnh</span>
                    <strong>
                        <span class="tnldp-badge <?= hienThi($classTrangThai) ?>">
                            <?= hienThi($trangThai) ?>
                        </span>
                    </strong>
                </div>

                <div class="tnldp-detail-box">
                    <span>Thời gian tiếp nhận</span>
                    <strong>
                        <?= hienThi($lenh['thoiGianTiepNhan'] ?? 'Chưa tiếp nhận') ?>
                    </strong>
                </div>

            </div>

            <div class="tnldp-info" style="margin-top: 16px;">
                <div class="tnldp-info-item">
                    <strong>Ghi chú điều phối:</strong>
                    <?= hienThi($lenh['ghiChu'] ?? 'Không có') ?>
                </div>
            </div>

        </section>

        <!-- THÔNG TIN YÊU CẦU GỐC -->
        <section class="tnldp-card">

            <h2 class="tnldp-card-title">
                Thông tin yêu cầu gốc
            </h2>

            <div class="tnldp-detail-grid">

                <div class="tnldp-detail-box">
                    <span>Người lập phiếu</span>
                    <strong>
                        <?= hienThi($lenh['nguoiLapPhieu'] ?? 'Chưa có thông tin') ?>
                    </strong>
                </div>

                <div class="tnldp-detail-box">
                    <span>Ngày lập phiếu</span>
                    <strong>
                        <?= hienThi($lenh['ngayLapPhieu'] ?? 'Chưa có thông tin') ?>
                    </strong>
                </div>

                <div class="tnldp-detail-box">
                    <span>Ghi chú phiếu</span>
                    <strong>
                        <?= hienThi($lenh['ghiChuPhieu'] ?? 'Không có') ?>
                    </strong>
                </div>

            </div>

        </section>

        <!-- DANH SÁCH HÀNG HÓA -->
        <section class="tnldp-card">

            <h2 class="tnldp-card-title">
                Danh sách hàng hóa cần thực hiện
            </h2>

            <?php if (!empty($chiTiet)): ?>

                <div class="tnldp-scroll">

                    <table class="tnldp-item-table">

                        <thead>
                            <tr>
                                <th>STT</th>
                                <th>Mã hàng / nguyên liệu</th>
                                <th>Tên hàng / nguyên liệu</th>
                                <th>Màu sắc</th>
                                <th>Kích thước</th>
                                <th>Số lượng</th>
                                <th>Đơn vị</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($chiTiet as $index => $hang): ?>

                                <tr>
                                    <td><?= $index + 1 ?></td>

                                    <td>
                                        <?= hienThi($hang['maHang'] ?? $hang['maNguyenLieu'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= hienThi($hang['tenHang'] ?? $hang['tenNguyenLieu'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= hienThi($hang['mauSac'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= hienThi($hang['kichThuoc'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= hienThi($hang['soLuong'] ?? 0) ?>
                                    </td>

                                    <td>
                                        <?= hienThi($hang['donVi'] ?? $hang['donViTinh'] ?? '') ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="tnldp-empty">
                    Lệnh điều phối chưa có thông tin chi tiết hàng hóa.
                </div>

            <?php endif; ?>

        </section>

        <!-- TIẾP NHẬN LỆNH -->
        <section class="tnldp-card">

            <h2 class="tnldp-card-title">
                Cập nhật trạng thái lệnh
            </h2>

            <div class="tnldp-actions">

                <?php if ($trangThai === 'Chờ tiếp nhận'): ?>

                    <form method="POST"
                        onsubmit="return confirm('Bạn có chắc chắn muốn tiếp nhận lệnh điều phối này không?');">

                        <button type="submit"
                            name="tiepNhanLenh"
                            value="1"
                            class="tnldp-button tnldp-primary">
                            Tiếp nhận lệnh
                        </button>

                    </form>

                <?php elseif ($trangThai === 'Đã tiếp nhận'): ?>

                    <span class="tnldp-badge tnldp-DA_TIEP_NHAN">
                        Lệnh đã được tiếp nhận
                    </span>

                <?php else: ?>

                    <span class="tnldp-muted">
                        Lệnh hiện không thể tiếp nhận.
                    </span>

                <?php endif; ?>

                <a href="index.php" class="tnldp-button">
                    Quay lại danh sách
                </a>

            </div>

        </section>

    </main>
</div>

<?php renderFooter(); ?>