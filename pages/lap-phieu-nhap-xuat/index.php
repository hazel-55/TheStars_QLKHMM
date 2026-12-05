<?php
require_once __DIR__ . '/../../class/common/pagination.php';
require_once __DIR__ . '/../tiep-nhan-lenh-dp/_init.php';
require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/nguyenThiHong/phieunhapxuat/clsphieunhapxuat.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';
$baseUrl = rtrim($menuConfig['baseUrl'], '/');
$roleConfig = $menuConfig['roles'][$role];
$tieuDe = 'Lập phiếu xuất/nhập';
$hienThi = static fn ($giaTri) => htmlspecialchars((string) $giaTri, ENT_QUOTES, 'UTF-8');
$docBoLoc = static fn ($key) => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
$maLenhTim = $docBoLoc('malenh');
$loaiTim = $docBoLoc('loai');
$trangThaiTim = $docBoLoc('trangthai');
$csrf = $_SESSION['csrfPhieuNhapXuat'] ??= bin2hex(random_bytes(32));
$cacLoai = ['Nhập kho', 'Xuất thành phẩm', 'Xuất nguyên liệu', 'Xuất kho'];
$cacTrangThai = ['Đã tiếp nhận', 'Đang thực hiện', 'Hoàn thành', 'Đã hủy'];
['danhSachLenh' => $danhSachLenh, 'loi' => $loi] =
    (new PhieuNhapXuat($conn))->layDanhSachLenhDaTiepNhan($maNhanVien, $maLenhTim, $loaiTim, $trangThaiTim);

renderHeader($tieuDe, $userName, $roleConfig['roleName'], $baseUrl);
renderSidebar($roleConfig['items'], 'lap-phieu-nhap-xuat', $roleConfig['roleName'], []);
?>

<link rel="stylesheet" href="<?= $hienThi($baseUrl . '/assets/css/tiepnhanlenhdp.css?v=4') ?>">
<link rel="stylesheet" href="<?= $hienThi($baseUrl . '/assets/css/phieunhapxuat.css?v=2') ?>">

<div class="app-main">
    <main class="tnldp-page">
        <section class="tnldp-card pnx-card">
            <div class="tnldp-card-title">
                <h1>Danh sách điều phối đã tiếp nhận</h1>
            </div>

            <form method="get" class="tnldp-filters pnx-filters">
                <input type="search" name="malenh" aria-label="Mã lệnh"
                    placeholder="Tìm theo mã lệnh" value="<?= $hienThi($maLenhTim) ?>">
                <select name="loai" aria-label="Loại nghiệp vụ">
                    <option value="">Tất cả loại nghiệp vụ</option>
                    <?php foreach ($cacLoai as $loai): ?>
                        <option value="<?= $hienThi($loai) ?>" <?= $loai === $loaiTim ? 'selected' : '' ?>>
                            <?= $hienThi($loai) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="trangthai" aria-label="Trạng thái">
                    <option value="">Tất cả trạng thái</option>
                    <?php foreach ($cacTrangThai as $trangThai): ?>
                        <option value="<?= $hienThi($trangThai) ?>" <?= $trangThai === $trangThaiTim ? 'selected' : '' ?>>
                            <?= $hienThi($trangThai) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="tnldp-button tnldp-primary">Tìm kiếm</button>
            </form>

        <?php if ($loi !== ''): ?>
            <div class="tnldp-error" role="alert"><?= $hienThi($loi) ?></div>
        <?php else: ?>
                <div class="pnx-table-wrap">
                    <?php $phanTrang = phanTrang($danhSachLenh, $_GET['page'] ?? null); ?>
                    <table class="tnldp-list-table pnx-table" role="table" aria-label="Danh sách điều phối đã tiếp nhận">
                        <thead>
                            <tr>
                                <th scope="col">Mã lệnh</th>
                                <th scope="col">Loại nghiệp vụ</th>
                                <th scope="col">Kho</th>
                                <th scope="col">Thời gian tiếp nhận</th>
                                <th scope="col">Trạng thái</th>
                                <th scope="col">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$danhSachLenh): ?>
                                <tr><td colspan="6" class="tnldp-empty">Không có lệnh phù hợp.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($phanTrang['duLieu'] as $lenh): ?>
                                <?php
                                $thoiGian = strtotime($lenh['thoiGianTiepNhan'] ?? '');
                                $maLenhUrl = rawurlencode($lenh['maLenh']);
                                $urlChiTiet = '../tiep-nhan-lenh-dp/chitiet_lenh.php?malenh=' . $maLenhUrl . '&nguon=lap-phieu';
                                $coTheLap = in_array($lenh['loaiNghiepVu'], ['NHAP', 'XUAT'], true);
                                $tenNutLap = $lenh['loaiNghiepVu'] === 'NHAP' ? 'Tạo phiếu nhập' : 'Tạo phiếu xuất';
                                $mauTrangThai = match ($lenh['trangThaiPhieu']) {
                                    'Đã hủy' => 'tnldp-DA_HUY',
                                    'Đang thực hiện' => 'tnldp-CHO_TIEP_NHAN',
                                    default => 'tnldp-DA_TIEP_NHAN',
                                };
                                ?>
                                <tr>
                                    <td data-label="Mã lệnh"><strong><?= $hienThi($lenh['maLenh']) ?></strong></td>
                                    <td data-label="Loại nghiệp vụ"><?= $hienThi($lenh['loaiNghiepVuHienThi']) ?></td>
                                    <td data-label="Kho"><?= $hienThi($lenh['tenKho']) ?></td>
                                    <td data-label="Thời gian tiếp nhận"><?= $thoiGian === false ? '—' : date('d/m/Y H:i', $thoiGian) ?></td>
                                    <td data-label="Trạng thái"><span class="tnldp-badge <?= $mauTrangThai ?>">
                                        <?= $hienThi($lenh['trangThaiPhieu']) ?>
                                    </span></td>
                                    <td data-label="Thao tác">
                                        <div class="pnx-actions">
                                        <a class="tnldp-button" href="<?= $hienThi($urlChiTiet) ?>">Xem chi tiết</a>
                                        <?php if (in_array($lenh['trangThaiLuu'], ['DA_XAC_NHAN', 'DA_HUY'], true)): ?>
                                            <a class="tnldp-button" href="tao-phieu.php?malenh=<?= $maLenhUrl ?>">Xem phiếu</a>
                                        <?php elseif ($coTheLap && $lenh['trangThaiLuu'] === 'NHAP'): ?>
                                            <a class="tnldp-button tnldp-primary" href="tao-phieu.php?malenh=<?= $maLenhUrl ?>"><?= $tenNutLap ?></a>
                                        <?php elseif ($coTheLap && in_array(trim($lenh['trangThai']), ['Đã tiếp nhận', 'Đang thực hiện'], true)): ?>
                                            <form method="post" action="tao-phieu.php?malenh=<?= $maLenhUrl ?>">
                                                <input type="hidden" name="csrf" value="<?= $hienThi($csrf) ?>">
                                                <button class="tnldp-button tnldp-primary" name="thaotac" value="mo"><?= $tenNutLap ?></button>
                                            </form>
                                        <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php hienThiPhanTrang($phanTrang, $_GET); ?>
        <?php endif; ?>
        </section>
    </main>
</div>

<?php renderFooter(); ?>
