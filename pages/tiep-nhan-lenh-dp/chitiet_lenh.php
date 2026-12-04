<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/leHoangYen/tiepnhanlenhdp/clstiepnhanlenhdp.php';

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';
$baseUrl = $menuConfig['baseUrl'];

// TẠM THỜI: Kiểm thử bằng tài khoản nhân viên Kiệt
$_SESSION['maNhanVienKho'] = 'NVK000002';
$_SESSION['tenNhanVienKho'] = 'Nguyễn Minh Tuấn';

$maNhanVien = $_SESSION['maNhanVienKho'];
$userName = $_SESSION['tenNhanVienKho'];

$role = 'NHAN_VIEN_KHO';

$roleConfig = $menuConfig['roles'][$role] ?? [
    'roleName' => 'Nhân viên kho',
    'items' => []
];

$lopTiepNhan = new TiepNhanLenhDP($conn);

$maLenh = isset($_GET['malenh']) ? trim($_GET['malenh']) : '';

if ($maLenh === '') {
    header('Location: index.php');
    exit;
}

// =====================================
// XỬ LÝ TIẾP NHẬN LỆNH
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['tiepNhanLenh'])) {

        try {

            $ketQua = $lopTiepNhan->tiepNhanLenh(
                $maLenh,
                $maNhanVien
            );

            $_SESSION['thongbao_tiepnhanlenhdp'] =
                $ketQua['thongBao'] ?? 'Không thể thực hiện thao tác.';

            $_SESSION['loai_thongbao_tiepnhanlenhdp'] =
                !empty($ketQua['thanhCong']) ? 'success' : 'error';
        } catch (Throwable $e) {

            $_SESSION['thongbao_tiepnhanlenhdp'] =
                'Không thể tiếp nhận lệnh: ' . $e->getMessage();

            $_SESSION['loai_thongbao_tiepnhanlenhdp'] = 'error';
        }

        header('Location: chitiet_lenh.php?malenh=' . urlencode($maLenh));
        exit;
    }
}

// =====================================
// LẤY THÔNG TIN LỆNH
// =====================================

try {

    $lenh = $lopTiepNhan->layChiTietLenh(
        $maLenh,
        $maNhanVien
    );
} catch (Throwable $e) {

    die('Không thể tải chi tiết lệnh: ' . htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    ));
}

if ($lenh === null || $lenh === false) {

    $_SESSION['thongbao_tiepnhanlenhdp'] =
        'Không tìm thấy lệnh hoặc bạn không được phân công thực hiện lệnh này.';

    $_SESSION['loai_thongbao_tiepnhanlenhdp'] = 'error';

    header('Location: index.php');
    exit;
}

// =====================================
// KIỂM TRA TRẠNG THÁI LỆNH
// =====================================

if (($lenh['trangThai'] ?? '') === 'Đã hủy') {

    $_SESSION['thongbao_tiepnhanlenhdp'] =
        'Lệnh điều phối đã bị hủy, không thể tiếp nhận.';

    $_SESSION['loai_thongbao_tiepnhanlenhdp'] = 'error';

    header('Location: index.php');
    exit;
}

// =====================================
// LẤY CHI TIẾT HÀNG HÓA
// =====================================

$chiTiet = $lenh['chiTiet'] ?? [];

// =====================================
// CHUYỂN MÃ NGHIỆP VỤ THÀNH TÊN
// =====================================

$loaiNghiepVu = $lenh['loaiNghiepVu'] ?? '';

if ($loaiNghiepVu === 'XUAT') {
    $tenLoaiNghiepVu = 'Xuất kho';
} elseif ($loaiNghiepVu === 'NHAP') {
    $tenLoaiNghiepVu = 'Nhập kho';
} else {
    $tenLoaiNghiepVu = $loaiNghiepVu;
}

// =====================================
// TRẠNG THÁI
// =====================================

$trangThai = $lenh['trangThai'] ?? '';

$classTrangThai = 'tnldp-CHO_TIEP_NHAN';

if ($trangThai === 'Đã tiếp nhận') {
    $classTrangThai = 'tnldp-DA_TIEP_NHAN';
} elseif ($trangThai === 'Đã hủy') {
    $classTrangThai = 'tnldp-DA_HUY';
}

// =====================================
// THÔNG BÁO
// =====================================

$thongBao = $_SESSION['thongbao_tiepnhanlenhdp'] ?? '';
$loaiThongBao = $_SESSION['loai_thongbao_tiepnhanlenhdp'] ?? '';

unset($_SESSION['thongbao_tiepnhanlenhdp']);
unset($_SESSION['loai_thongbao_tiepnhanlenhdp']);

// =====================================
// TỔNG SỐ LƯỢNG
// =====================================

$tongSoLuong = 0;

foreach ($chiTiet as $hang) {
    $tongSoLuong += (float)($hang['soLuong'] ?? 0);
}

// =====================================
// HÀM HIỂN THỊ DỮ LIỆU AN TOÀN
// =====================================

function hienThi($giaTri)
{
    if ($giaTri === null || $giaTri === '') {
        return '--';
    }

    return htmlspecialchars(
        (string)$giaTri,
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
    href="<?= hienThi($baseUrl . '/assets/css/tiepnhanlenhdp.css?v=8') ?>">

<div class="app-main">
    <main class="tnldp-page">

        <div class="tnldp-card">

            <!-- TIÊU ĐỀ -->
            <div class="tnldp-header">
                <div>
                    <h1 class="tnldp-title">
                        Chi tiết lệnh điều phối
                    </h1>

                    <p class="tnldp-muted">
                        Xem thông tin lệnh và tiếp nhận lệnh được phân công.
                    </p>
                </div>
            </div>

            <!-- THÔNG BÁO -->
            <?php if ($thongBao !== ''): ?>

                <div class="<?= $loaiThongBao === 'success'
                                ? 'tnldp-success'
                                : 'tnldp-error' ?>">
                    <?= hienThi($thongBao) ?>
                </div>

            <?php endif; ?>

            <!-- THÔNG TIN LỆNH ĐIỀU PHỐI -->
            <h2 class="tnldp-section-title">
                Thông tin lệnh điều phối
            </h2>

            <div class="tnldp-info">

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Mã lệnh điều phối</span>
                    <div class="tnldp-info-value">
                        <?= hienThi($lenh['maLenh'] ?? '') ?>
                    </div>
                </div>

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Mã yêu cầu</span>
                    <div class="tnldp-info-value">
                        <?= hienThi($lenh['maPhieu'] ?? '') ?>
                    </div>
                </div>

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Loại nghiệp vụ</span>
                    <div class="tnldp-info-value">
                        <?= hienThi($tenLoaiNghiepVu) ?>
                    </div>
                </div>

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Ngày lập lệnh</span>
                    <div class="tnldp-info-value">
                        <?= hienThi($lenh['ngayLap'] ?? '') ?>
                    </div>
                </div>

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Mã kho</span>
                    <div class="tnldp-info-value">
                        <?= hienThi($lenh['maKho'] ?? '') ?>
                    </div>
                </div>

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Tên kho</span>
                    <div class="tnldp-info-value">
                        <?= hienThi($lenh['tenKho'] ?? 'Chưa có thông tin') ?>
                    </div>
                </div>

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Loại kho</span>
                    <div class="tnldp-info-value">
                        <?= hienThi($lenh['loaiKho'] ?? '') ?>
                    </div>
                </div>

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Danh mục hàng</span>
                    <div class="tnldp-info-value">
                        <?= hienThi($lenh['danhMucHang'] ?? '') ?>
                    </div>
                </div>

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Sức chứa kho</span>
                    <div class="tnldp-info-value">
                        <?= hienThi($lenh['sucChua'] ?? 'Chưa cập nhật') ?>
                    </div>
                </div>

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Địa chỉ kho</span>
                    <div class="tnldp-info-value">
                        <?= hienThi($lenh['diaChi'] ?? 'Chưa cập nhật') ?>
                    </div>
                </div>

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Mã nhân viên kho</span>
                    <div class="tnldp-info-value">
                        <?= hienThi($lenh['maNhanVienKho'] ?? '') ?>
                    </div>
                </div>

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Nhân viên phụ trách</span>
                    <div class="tnldp-info-value">
                        <?= hienThi($lenh['tenNhanVienKho'] ?? 'Chưa có thông tin') ?>
                    </div>
                </div>

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Trạng thái lệnh</span>
                    <div class="tnldp-info-value">
                        <span class="tnldp-badge <?= hienThi($classTrangThai) ?>">
                            <?= hienThi($trangThai) ?>
                        </span>
                    </div>
                </div>

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Thời gian tiếp nhận</span>
                    <div class="tnldp-info-value">
                        <?= hienThi($lenh['thoiGianTiepNhan'] ?? 'Chưa tiếp nhận') ?>
                    </div>
                </div>

                <div class="tnldp-info-item tnldp-info-full">
                    <span class="tnldp-info-label">Ghi chú điều phối</span>
                    <div class="tnldp-info-value">
                        <?= nl2br(hienThi($lenh['ghiChu'] ?? 'Không có')) ?>
                    </div>
                </div>

            </div>

            <!-- THÔNG TIN YÊU CẦU GỐC -->
            <h2 class="tnldp-section-title">
                Thông tin yêu cầu gốc
            </h2>

            <div class="tnldp-info">

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Người lập phiếu</span>
                    <div class="tnldp-info-value">
                        <?= hienThi($lenh['nguoiLapPhieu'] ?? 'Chưa có thông tin') ?>
                    </div>
                </div>

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">Ngày lập phiếu</span>
                    <div class="tnldp-info-value">
                        <?= hienThi($lenh['ngayLapPhieu'] ?? 'Chưa có thông tin') ?>
                    </div>
                </div>

                <div class="tnldp-info-item tnldp-info-full">
                    <span class="tnldp-info-label">Ghi chú phiếu</span>
                    <div class="tnldp-info-value">
                        <?= nl2br(hienThi($lenh['ghiChuPhieu'] ?? 'Không có')) ?>
                    </div>
                </div>

            </div>

            <!-- DANH SÁCH HÀNG HÓA -->
            <h2 class="tnldp-section-title">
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

                                <?php
                                $maHangHienThi = $hang['maHang'] ?? '';

                                if ($maHangHienThi === '') {
                                    $maHangHienThi = $hang['maNguyenLieu'] ?? '';
                                }

                                if ($maHangHienThi === '') {
                                    $maHangHienThi = $hang['maBienThe'] ?? '';
                                }

                                $tenHangHienThi = $hang['tenHang'] ?? '';

                                if ($tenHangHienThi === '') {
                                    $tenHangHienThi = $hang['tenNguyenLieu'] ?? '';
                                }

                                $donViHienThi = $hang['donVi'] ?? '';

                                if ($donViHienThi === '') {
                                    $donViHienThi = $hang['donViTinh'] ?? '';
                                }
                                ?>

                                <tr>
                                    <td><?= $index + 1 ?></td>

                                    <td>
                                        <?= hienThi($maHangHienThi) ?>
                                    </td>

                                    <td>
                                        <?= hienThi($tenHangHienThi) ?>
                                    </td>

                                    <td>
                                        <?= hienThi($hang['mauSac'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= hienThi($hang['kichThuoc'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= number_format(
                                            (float)($hang['soLuong'] ?? 0),
                                            3,
                                            '.',
                                            ','
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= hienThi($donViHienThi) ?>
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

            <!-- TỔNG KẾT -->
            <h2 class="tnldp-section-title tnldp-summary-title">
                Tổng kết lệnh điều phối
            </h2>

            <div class="tnldp-info">

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">
                        Tổng số dòng hàng hóa
                    </span>

                    <div class="tnldp-info-value">
                        <?= count($chiTiet) ?>
                    </div>
                </div>

                <div class="tnldp-info-item">
                    <span class="tnldp-info-label">
                        Tổng số lượng
                    </span>

                    <div class="tnldp-info-value">
                        <?= number_format($tongSoLuong, 3, '.', ',') ?>
                    </div>
                </div>

            </div>

            <!-- TIẾP NHẬN LỆNH -->
            <h2 class="tnldp-section-title">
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

        </div>

    </main>
</div>

<?php renderFooter(); ?>