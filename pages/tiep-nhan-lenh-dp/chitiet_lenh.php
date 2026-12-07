<?php

require_once __DIR__ . '/../../class/common/pagination.php';
require_once __DIR__ . '/_init.php';

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/leHoangYen/tiepnhanlenhdp/clstiepnhanlenhdp.php';

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';
$baseUrl = $menuConfig['baseUrl'];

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
    $tenLoaiNghiepVu = !empty($lenh['maYCXNL']) ? 'Xuất nguyên liệu'
        : (!empty($lenh['maYCXTP']) ? 'Xuất thành phẩm'
        : (!empty($lenh['maBBHangLoi']) ? 'Xử lý hàng lỗi' : 'Xuất kho'));
} elseif ($loaiNghiepVu === 'NHAP') {
    $tenLoaiNghiepVu = 'Nhập kho';
} else {
    $tenLoaiNghiepVu = $loaiNghiepVu;
}

// =====================================
// TRẠNG THÁI
// =====================================

$trangThai = $lenh['trangThai'] ?? '';
$tuDanhSachLapPhieu = ($_GET['nguon'] ?? '') === 'lap-phieu';
$urlDanhSach = $tuDanhSachLapPhieu
    ? '../lap-phieu-nhap-xuat/index.php'
    : 'index.php';
$coTheMoPhieu = $tuDanhSachLapPhieu && in_array($loaiNghiepVu, ['NHAP', 'XUAT'], true);
$trangThaiPhieu = null;
if ($coTheMoPhieu) {
    $trangThaiPhieu = $conn->execute_query(
        'SELECT trangThai FROM phieunhapxuatkho WHERE maLenhDP = ?', [$maLenh]
    )->fetch_column();
}
$csrfPhieu = $_SESSION['csrfPhieuNhapXuat'] ??= bin2hex(random_bytes(32));
$urlTaoPhieu = '../lap-phieu-nhap-xuat/tao-phieu.php?malenh=' . rawurlencode($maLenh);
$tenNutPhieu = $loaiNghiepVu === 'NHAP' ? 'Tạo phiếu nhập' : 'Tạo phiếu xuất';

$classTrangThai = match ($trangThai) {
    'Đã tiếp nhận', 'Hoàn thành' => 'tnldp-DA_TIEP_NHAN',
    'Đã hủy' => 'tnldp-DA_HUY',
    default => 'tnldp-CHO_TIEP_NHAN',
};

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
    $tongSoLuong += (int)($hang['soLuong'] ?? 0);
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
    href="<?= hienThi($baseUrl . '/assets/css/tiepnhanlenhdp.css?v=9') ?>">

<div class="app-main">
    <main class="tnldp-page">

        <div class="tnldp-card">

            <div class="tnldp-header tnldp-order-header">
                <h1 class="tnldp-title">Thông tin lệnh điều phối</h1>
                <span class="tnldp-badge <?= hienThi($classTrangThai) ?>">
                    <?= hienThi($trangThai) ?>
                </span>
            </div>

            <?php if ($thongBao !== ''): ?>
                <div class="<?= $loaiThongBao === 'success' ? 'tnldp-success' : 'tnldp-error' ?>">
                    <?= hienThi($thongBao) ?>
                </div>
            <?php endif; ?>

            <?php
            $dinhDangNgayGio = static function ($giaTri): string {
                $thoiGian = strtotime((string) $giaTri);
                return $thoiGian === false ? '' : date('d/m/Y H:i', $thoiGian);
            };
            ?>
            <div class="tnldp-order-overview">
                <dl class="tnldp-order-fields" aria-label="Thông tin lệnh">
                    <div class="tnldp-info-item tnldp-order-operation">
                        <dt class="tnldp-info-label">Loại nghiệp vụ</dt>
                        <dd class="tnldp-info-value"><?= hienThi($tenLoaiNghiepVu) ?></dd>
                    </div>
                    <div class="tnldp-info-item">
                        <dt class="tnldp-info-label">Mã lệnh điều phối</dt>
                        <dd class="tnldp-info-value"><?= hienThi($lenh['maLenh'] ?? '') ?></dd>
                    </div>
                    <div class="tnldp-info-item">
                        <dt class="tnldp-info-label">Mã yêu cầu nguồn</dt>
                        <dd class="tnldp-info-value"><?= hienThi($lenh['maPhieu'] ?? '') ?></dd>
                    </div>
                    <div class="tnldp-info-item">
                        <dt class="tnldp-info-label">Ngày giờ lập lệnh</dt>
                        <dd class="tnldp-info-value"><?= hienThi($dinhDangNgayGio($lenh['ngayLap'] ?? '')) ?></dd>
                    </div>
                </dl>

                <section class="tnldp-order-assignment" aria-labelledby="tnldp-assignment-title">
                    <h2 id="tnldp-assignment-title">Phân công thực hiện</h2>
                    <dl>
                        <div>
                            <dt class="tnldp-info-label">Kho thực hiện</dt>
                            <dd>
                                <strong class="tnldp-info-value"><?= hienThi($lenh['tenKho'] ?? '') ?></strong>
                                <span class="tnldp-order-secondary">
                                    <?= hienThi(implode(' · ', array_filter([$lenh['maKho'] ?? '', $lenh['diaChi'] ?? '']))) ?>
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="tnldp-info-label">Nhân viên phụ trách</dt>
                            <dd>
                                <strong class="tnldp-info-value"><?= hienThi($lenh['tenNhanVienKho'] ?? '') ?></strong>
                                <span class="tnldp-order-secondary"><?= hienThi($lenh['maNhanVienKho'] ?? '') ?></span>
                            </dd>
                        </div>
                        <div>
                            <dt class="tnldp-info-label">Thời gian tiếp nhận</dt>
                            <dd class="tnldp-info-value">
                                <?= hienThi($dinhDangNgayGio($lenh['thoiGianTiepNhan'] ?? '') ?: 'Chưa tiếp nhận') ?>
                            </dd>
                        </div>
                    </dl>
                </section>
            </div>

            <!-- DANH SÁCH HÀNG HÓA -->
            <h2 class="tnldp-section-title">
                Danh sách hàng hóa cần thực hiện
            </h2>

            <?php if (!empty($chiTiet)): ?>

                <div class="tnldp-scroll">

                    <?php $phanTrang = phanTrang($chiTiet, $_GET['page'] ?? null); ?>
                    <table class="tnldp-item-table">

                        <thead>
                            <tr>
                                <th>STT</th>
                                <th>Mã hàng / nguyên liệu</th>
                                <th>Tên hàng / nguyên liệu</th>
                                <th>
                                    Biến thể<br>
                                    <small>Màu sắc / Kích thước / Kiểu dáng</small>
                                </th>
                                <th>Số lượng</th>
                                <th>Đơn vị</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($phanTrang['duLieu'] as $index => $hang): ?>

                                <?php
                                $maHangHienThi = $hang['maHang'] ?? '';

                                if ($maHangHienThi === '') {
                                    $maHangHienThi = $hang['maNguyenLieu'] ?? '';
                                }

                                if ($maHangHienThi === '') {
                                    $maHangHienThi = $hang['maBienThe'] ?? '';
                                }

                                $tenHangHienThi = $hang['tenHang'] ?? '';

                                $donViHienThi = $hang['donVi'] ?? '';
                                $mauSac = trim((string) ($hang['mauSac'] ?? ''));
                                $kichThuoc = trim((string) ($hang['kichThuoc'] ?? ''));
                                $kieuDang = trim((string) ($hang['kieuDang'] ?? ''));
                                $bienThe = $mauSac === '' && $kichThuoc === '' && $kieuDang === ''
                                    ? '—'
                                    : implode(' / ', [
                                        $mauSac === '' ? '—' : $mauSac,
                                        $kichThuoc === '' ? '—' : $kichThuoc,
                                        $kieuDang === '' ? '—' : $kieuDang,
                                    ]);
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
                                        <?= hienThi($bienThe) ?>
                                    </td>

                                    <td>
                                        <?= number_format(
                                            (int)($hang['soLuong'] ?? 0),
                                            0,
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
                <?php hienThiPhanTrang($phanTrang, $_GET); ?>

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
                        <?= number_format($tongSoLuong, 0, '.', ',') ?>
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

                <?php elseif (in_array($trangThai, ['Đã tiếp nhận', 'Đang thực hiện', 'Hoàn thành'], true)): ?>

                    <span class="tnldp-badge <?= hienThi($classTrangThai) ?>">
                        <?= hienThi($trangThai) ?>
                    </span>

                <?php else: ?>

                    <span class="tnldp-muted">
                        Lệnh hiện không thể tiếp nhận.
                    </span>

                <?php endif; ?>

                <a href="<?= hienThi($urlDanhSach) ?>" class="tnldp-button">
                    Quay lại danh sách
                </a>

                <?php if ($trangThaiPhieu === 'DA_XAC_NHAN' || $trangThaiPhieu === 'NHAP'): ?>
                    <a href="<?= hienThi($urlTaoPhieu) ?>" class="tnldp-button tnldp-primary">
                        <?= $trangThaiPhieu === 'DA_XAC_NHAN' ? 'Xem phiếu' : hienThi($tenNutPhieu) ?>
                    </a>
                <?php elseif ($coTheMoPhieu && in_array(trim($trangThai), ['Đã tiếp nhận', 'Đang thực hiện'], true)): ?>
                    <form method="post" action="<?= hienThi($urlTaoPhieu) ?>">
                        <input type="hidden" name="csrf" value="<?= hienThi($csrfPhieu) ?>">
                        <button class="tnldp-button tnldp-primary" name="thaotac" value="mo">
                            <?= hienThi($tenNutPhieu) ?>
                        </button>
                    </form>
                <?php endif; ?>

            </div>

        </div>

    </main>
</div>

<?php renderFooter(); ?>
