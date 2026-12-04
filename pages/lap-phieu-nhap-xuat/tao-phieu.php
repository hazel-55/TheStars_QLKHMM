<?php
require_once __DIR__ . '/../../class/common/pagination.php';
require_once __DIR__ . '/../tiep-nhan-lenh-dp/_init.php';
require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/nguyenThiHong/phieunhapxuat/clsphieunhapxuat.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

$maLenh = is_string($_GET['malenh'] ?? null) ? trim($_GET['malenh']) : '';
$xuLy = new PhieuNhapXuat($conn);
$csrf = $_SESSION['csrfPhieuNhapXuat'] ??= bin2hex(random_bytes(32));

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) {
            http_response_code(403);
            exit;
        }

        $taoPhieu = ($_POST['thaotac'] ?? '') === 'tao';
        $ghiChu = is_string($_POST['ghichu'] ?? null) ? $_POST['ghichu'] : '';
        if (!$xuLy->luuPhieuTrongPhien($maNhanVien, $maLenh, $ghiChu, $taoPhieu)) {
            http_response_code(409);
            exit('Lệnh không còn khả dụng để lập phiếu.');
        }

        if (($_POST['thaotac'] ?? '') === 'tudong') {
            http_response_code(204);
            exit;
        }

        header('Location: tao-phieu.php?malenh=' . rawurlencode($maLenh), true, 303);
        exit;
    }

    $thongTin = $xuLy->layThongTinLapPhieu($maNhanVien, $maLenh);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Không thể tải thông tin lập phiếu.');
}

if (!$thongTin) {
    http_response_code(404);
    exit('Không tìm thấy lệnh khả dụng để lập phiếu.');
}

$lenh = $thongTin['lenh'];
$phieu = $thongTin['phieu'];
$daTao = isset($phieu['ngayTao']);
$loaiPhieu = $lenh['loaiNghiepVu'] === 'NHAP' ? 'Phiếu nhập kho' : 'Phiếu xuất kho';
$tieuDe = $daTao ? $loaiPhieu : 'Tạo ' . mb_strtolower($loaiPhieu);
$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';
$baseUrl = rtrim($menuConfig['baseUrl'], '/');
$roleConfig = $menuConfig['roles'][$role];
$hienThi = static fn ($giaTri) => htmlspecialchars((string) $giaTri, ENT_QUOTES, 'UTF-8');

renderHeader($tieuDe, $userName, $roleConfig['roleName'], $baseUrl);
renderSidebar($roleConfig['items'], 'lap-phieu-nhap-xuat', $roleConfig['roleName'], []);
?>
<link rel="stylesheet" href="<?= $hienThi($baseUrl . '/assets/css/tiepnhanlenhdp.css?v=4') ?>">
<link rel="stylesheet" href="<?= $hienThi($baseUrl . '/assets/css/phieunhapxuat.css') ?>">
<script defer src="<?= $hienThi($baseUrl . '/js/phieu-nhap-xuat.js') ?>"></script>

<div class="app-main pnx-receipt">
    <main class="tnldp-page">
        <section class="tnldp-card pnx-card">
            <div class="tnldp-card-title"><h1><?= $hienThi($tieuDe) ?></h1></div>
            <p>Mã lệnh <strong><?= $hienThi($maLenh) ?></strong></p>
            <p>Kho <strong><?= $hienThi($lenh['tenKho'] ?: 'Chưa xác định') ?></strong></p>
            <?php if ($daTao): ?>
                <p>Thời gian tạo <strong><?= $hienThi($phieu['ngayTao']) ?></strong></p>
            <?php endif; ?>
            <div class="tnldp-scroll">
                <table id="pnx-items" class="tnldp-list-table common-pagination-print">
                    <thead><tr><th>Mã hàng</th><th>Tên hàng</th><th>Số lượng</th><th>Đơn vị</th></tr></thead>
                    <tbody>
                        <?php foreach ($lenh['chiTiet'] as $dong): ?>
                            <tr>
                                <td><?= $hienThi($dong['maHang'] ?? '') ?></td>
                                <td><?= $hienThi($dong['tenHang'] ?? '') ?></td>
                                <td><?= $hienThi($dong['soLuong']) ?></td>
                                <td><?= $hienThi($dong['donVi'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php hienThiPhanTrangDong('pnx-items-pages', $baseUrl, '#pnx-items tbody tr'); ?>
            <?php if ($daTao): ?>
                <p>Ghi chú <?= $hienThi($phieu['ghiChu'] ?: '—') ?></p>
                <button type="button" class="tnldp-button tnldp-primary" data-pnx-print>In phiếu</button>
            <?php else: ?>
                <form method="post" data-pnx-draft>
                    <input type="hidden" name="csrf" value="<?= $hienThi($csrf) ?>">
                    <label for="ghichu">Ghi chú</label>
                    <textarea id="ghichu" name="ghichu" class="pnx-note" rows="3" maxlength="500"><?= $hienThi($phieu['ghiChu'] ?? '') ?></textarea>
                    <div class="pnx-actions">
                        <button class="tnldp-button" name="thaotac" value="luu">Lưu nháp</button>
                        <button class="tnldp-button tnldp-primary" name="thaotac" value="tao">Tạo phiếu</button>
                    </div>
                    <p role="status" data-pnx-status></p>
                </form>
            <?php endif; ?>
            <a class="tnldp-button" href="index.php">Về danh sách</a>
        </section>
    </main>
</div>

<?php renderFooter(); ?>
