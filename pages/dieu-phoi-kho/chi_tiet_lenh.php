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

// Lấy vai trò từ session
$role = $_SESSION['vaiTro'] ?? '';

$roleConfig = $menuConfig['roles'][$role];

// Lấy thông tin người dùng từ session
$maNguoiLap = $_SESSION['maNguoiDung'] ?? '';
$userName = $_SESSION['hoTen'] ?? '';
function dpkEscapeChiTiet($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$dieuPhoi = new DieuPhoiKho($conn);

// =========================================
// LẤY MÃ LỆNH
// =========================================

$maLenh = trim($_GET['maLenh'] ?? '');

if ($maLenh === '') {
    $_SESSION['thongbao_dieuphoi'] = 'Vui lòng chọn lệnh điều phối.';
    $_SESSION['loai_thongbao_dieuphoi'] = 'error';

    header('Location: danh_sach_lenh.php');
    exit;
}

// =========================================
// LẤY THÔNG TIN LỆNH
// =========================================

try {

    $duLieuLenh = $dieuPhoi->layChiTietLenhDieuPhoi($maLenh);

    if (!$duLieuLenh || empty($duLieuLenh['thongTin'])) {
        throw new Exception('Không tìm thấy lệnh điều phối.');
    }

    $lenh = $duLieuLenh['thongTin'];
    $danhSachChiTiet = $duLieuLenh['chiTiet'] ?? [];
} catch (Throwable $e) {

    error_log('Chi tiết lệnh điều phối: ' . $e->getMessage());

    $_SESSION['thongbao_dieuphoi'] = $e->getMessage();
    $_SESSION['loai_thongbao_dieuphoi'] = 'error';

    header('Location: danh_sach_lenh.php');
    exit;
}

// =========================================
// XÁC ĐỊNH MÃ PHIẾU VÀ LOẠI NGHIỆP VỤ
// =========================================

$maPhieu = $lenh['maYCXTP']
    ?? $lenh['maYCXNL']
    ?? $lenh['maYCNhapTP']
    ?? $lenh['maYCCK']
    ?? $lenh['maBBHangLoi']
    ?? $lenh['maBBHoanTra']
    ?? $lenh['maDonNCC']
    ?? '';

$laNguyenLieu = !empty($lenh['maYCXNL']);
$laXuatThanhPham = !empty($lenh['maYCXTP']);
$laNhapThanhPham = !empty($lenh['maYCNhapTP']);
$laXuLyHangLoi = !empty($lenh['maBBHangLoi']);

if ($laNguyenLieu) {
    $loaiNghiepVu = 'Xuất nguyên liệu';
    $tenLoaiPhieu = 'Yêu cầu xuất nguyên liệu';
} elseif ($laXuatThanhPham) {
    $loaiNghiepVu = 'Xuất thành phẩm';
    $tenLoaiPhieu = 'Yêu cầu xuất thành phẩm';
} elseif ($laNhapThanhPham) {
    $loaiNghiepVu = 'Nhập thành phẩm';
    $tenLoaiPhieu = 'Yêu cầu nhập thành phẩm';
} elseif (!empty($lenh['maDonNCC'])) {
    $loaiNghiepVu = DieuPhoiKho::NHAP_NCC;
    $tenLoaiPhieu = 'Đơn hàng nhà cung cấp';
} elseif ($laXuLyHangLoi) {
    $loaiNghiepVu = 'Xử lý hàng lỗi';
    $tenLoaiPhieu = 'Biên bản xử lý hàng lỗi';
} else {
    $loaiNghiepVu = $lenh['loaiNghiepVu'] ?? '';
    $tenLoaiPhieu = $loaiNghiepVu;
}

// =========================================
// TỔNG SỐ LƯỢNG
// =========================================

$tongSoLuong = 0;

foreach ($danhSachChiTiet as $item) {
    $tongSoLuong += (int) ($item['soLuong'] ?? 0);
}

renderHeader(
    'Chi tiết lệnh điều phối',
    $userName,
    $roleConfig['roleName'],
    $baseUrl
);

renderSidebar(
    $roleConfig['items'],
    'dieu-phoi-kho',
    $roleConfig['roleName'],
    []
);
?>

<link rel="stylesheet"
    href="<?= dpkEscapeChiTiet($baseUrl . '/assets/css/dieu_phoi_kho.css?v=2') ?>">

<div class="app-main">
    <main class="dpk-page">

        <div class="dpk-card">

            <div class="dpk-header">
                <div>
                    <h1 class="dpk-title">Chi tiết lệnh điều phối</h1>
                    <p class="dpk-description">
                        Xem thông tin lệnh, phiếu yêu cầu, hàng hóa,
                        kho và nhân viên được phân công.
                    </p>
                </div>

                <a href="danh_sach_lenh.php" class="dpk-button">
                    Quay lại
                </a>
            </div>

            <!-- 1. THÔNG TIN LỆNH -->
            <div class="dpk-section-heading">
                <h2>1. Thông tin lệnh điều phối</h2>
            </div>

            <div class="dpk-detail-grid">

                <div class="dpk-detail-item">
                    <label>Mã lệnh điều phối</label>
                    <strong><?= dpkEscapeChiTiet($lenh['maLenh'] ?? '') ?></strong>
                </div>

                <div class="dpk-detail-item">
                    <label>Ngày lập lệnh</label>
                    <strong><?= dpkEscapeChiTiet($lenh['ngayLap'] ?? '') ?></strong>
                </div>

                <div class="dpk-detail-item">
                    <label>Loại nghiệp vụ</label>
                    <strong><?= dpkEscapeChiTiet($loaiNghiepVu) ?></strong>
                </div>

                <div class="dpk-detail-item">
                    <label>Trạng thái</label>
                    <span class="dpk-status">
                        <?= dpkEscapeChiTiet($lenh['trangThai'] ?? '') ?>
                    </span>
                </div>

                <div class="dpk-detail-item">
                    <label>Người lập lệnh</label>
                    <strong>
                        <?= dpkEscapeChiTiet(
                            $lenh['tenNguoiLap'] ?? $lenh['maNguoiLap'] ?? ''
                        ) ?>
                    </strong>
                </div>

            </div>

            <!-- 2. PHIẾU YÊU CẦU -->
            <div class="dpk-section-heading">
                <h2>2. Thông tin phiếu yêu cầu</h2>
            </div>

            <div class="dpk-detail-grid">

                <div class="dpk-detail-item">
                    <label>Mã phiếu yêu cầu</label>
                    <strong><?= dpkEscapeChiTiet($maPhieu) ?></strong>
                </div>

                <div class="dpk-detail-item">
                    <label>Loại phiếu</label>
                    <strong><?= dpkEscapeChiTiet($tenLoaiPhieu) ?></strong>
                </div>

            </div>

            <!-- 3. CHI TIẾT HÀNG HÓA -->
            <div class="dpk-section-heading">
                <h2>3. Danh sách hàng hóa điều phối</h2>
                <p>Danh sách hàng hóa được lưu trong lệnh điều phối.</p>
            </div>

            <div class="dpk-table-wrapper">
                <?php $phanTrang = phanTrang($danhSachChiTiet, $_GET['page'] ?? null); ?>
                <table class="dpk-table">

                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Mã hàng</th>
                            <th>Tên hàng</th>

                            <?php if ($laXuatThanhPham): ?>
                                <th>Màu sắc</th>
                                <th>Kích thước</th>
                            <?php endif; ?>

                            <th>Số lượng</th>
                            <th>Đơn vị</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!empty($danhSachChiTiet)): ?>

                            <?php foreach ($phanTrang['duLieu'] as $index => $item): ?>

                                <?php

                                if ($laNguyenLieu) {
                                    $maHang = $item['maNguyenLieu'] ?? '';
                                    $tenHang = $item['tenNguyenLieu'] ?? '';
                                    $donVi = $item['donViNguyenLieu'] ?? '';
                                } else {
                                    $maHang = $item['maHangHienThi'] ?? '';
                                    $tenHang = $item['tenHang'] ?? '';
                                    $donVi = $item['donVi'] ?? '';
                                }

                                $soLuong = (int) ($item['soLuong'] ?? 0);

                                ?>

                                <tr>
                                    <td><?= $index + 1 ?></td>

                                    <td><?= dpkEscapeChiTiet($maHang) ?></td>

                                    <td><?= dpkEscapeChiTiet($tenHang) ?></td>

                                    <?php if ($laXuatThanhPham): ?>
                                        <td><?= dpkEscapeChiTiet($item['mauSac'] ?? '-') ?></td>
                                        <td><?= dpkEscapeChiTiet($item['kichThuoc'] ?? '-') ?></td>
                                    <?php endif; ?>

                                    <td>
                                        <?= number_format($soLuong, 0, '.', ',') ?>
                                    </td>

                                    <td><?= dpkEscapeChiTiet($donVi) ?></td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="<?= $laXuatThanhPham ? 7 : 5 ?>"
                                    style="text-align:center;">
                                    Lệnh chưa có thông tin chi tiết hàng hóa.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>
                </table>
            </div>
            <?php hienThiPhanTrang($phanTrang, $_GET); ?>

            <div class="dpk-note">
                <strong>Tổng số dòng hàng:</strong>
                <?= count($danhSachChiTiet) ?>

                <br>

                <strong>Tổng số lượng:</strong>
                <?= number_format($tongSoLuong, 0, '.', ',') ?>
            </div>

            <!-- 4. THÔNG TIN KHO -->
            <div class="dpk-section-heading">
                <h2>4. Thông tin kho được phân công</h2>
            </div>

            <div class="dpk-detail-grid">

                <div class="dpk-detail-item">
                    <label>Mã kho</label>
                    <strong><?= dpkEscapeChiTiet($lenh['maKho'] ?? '') ?></strong>
                </div>

                <div class="dpk-detail-item">
                    <label>Tên kho</label>
                    <strong><?= dpkEscapeChiTiet($lenh['tenKho'] ?? '') ?></strong>
                </div>

                <div class="dpk-detail-item">
                    <label>Loại kho</label>
                    <strong><?= dpkEscapeChiTiet($lenh['loaiKho'] ?? '') ?></strong>
                </div>

                <div class="dpk-detail-item">
                    <label>Sức chứa</label>
                    <strong><?= dpkEscapeChiTiet($lenh['sucChua'] ?? 'Chưa cập nhật') ?></strong>
                </div>

                <div class="dpk-detail-item">
                    <label>Địa chỉ kho</label>
                    <strong><?= dpkEscapeChiTiet($lenh['diaChi'] ?? '') ?></strong>
                </div>

            </div>

            <!-- 5. NHÂN VIÊN -->
            <div class="dpk-section-heading">
                <h2>5. Nhân viên phụ trách kho</h2>
            </div>

            <div class="dpk-detail-grid">

                <div class="dpk-detail-item">
                    <label>Mã nhân viên</label>
                    <strong>
                        <?= dpkEscapeChiTiet($lenh['maNhanVienKho'] ?? '') ?>
                    </strong>
                </div>

                <div class="dpk-detail-item">
                    <label>Họ tên nhân viên</label>
                    <strong>
                        <?= dpkEscapeChiTiet($lenh['tenNhanVienKho'] ?? '') ?>
                    </strong>
                </div>

            </div>

            <!-- 6. GHI CHÚ -->
            <div class="dpk-section-heading">
                <h2>6. Ghi chú điều phối</h2>
            </div>

            <div class="dpk-note">
                <?= !empty($lenh['ghiChu'])
                    ? nl2br(dpkEscapeChiTiet($lenh['ghiChu']))
                    : 'Không có ghi chú điều phối.' ?>
            </div>

            <!-- 7. THAO TÁC -->
            <?php if (($lenh['trangThai'] ?? '') === 'Chờ tiếp nhận'): ?>

                <div class="dpk-form-actions">

                    <a
                        href="sua_lenh.php?maLenh=<?= urlencode($lenh['maLenh']) ?>"
                        class="dpk-button dpk-primary">
                        Chỉnh sửa
                    </a>

                    <form
                        action="huy_lenh.php"
                        method="post"
                        onsubmit="return confirm('Bạn có chắc chắn muốn hủy lệnh điều phối này không?');">

                        <input
                            type="hidden"
                            name="maLenh"
                            value="<?= dpkEscapeChiTiet($lenh['maLenh']) ?>">

                        <button type="submit" class="dpk-button">
                            Hủy lệnh
                        </button>

                    </form>

                </div>

            <?php else: ?>

                <div class="dpk-note">
                    Lệnh đã được tiếp nhận hoặc đã xử lý nên không thể chỉnh sửa hay hủy.
                </div>

            <?php endif; ?>

        </div>

    </main>
</div>

<?php renderFooter(); ?>
