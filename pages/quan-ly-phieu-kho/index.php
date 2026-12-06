<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Cache-Control: no-store');
if (empty($_SESSION['daDangNhap']) || empty($_SESSION['maNguoiDung'])) {
    header('Location: ../../index.php');
    exit;
}
$hoatDong = $_SESSION['thoiGianHoatDong'] ?? $_SESSION['thoiGianDangNhap'] ?? time();
if (time() - $hoatDong >= 1800) {
    $_SESSION = [];
    session_regenerate_id(true);
    header('Location: ../../index.php?phienHetHan=1');
    exit;
}
if (($_SESSION['vaiTro'] ?? '') !== 'QUAN_LY_KHO') {
    http_response_code(403);
    exit('Bạn không có quyền truy cập chức năng này.');
}
$_SESSION['thoiGianHoatDong'] = time();

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/common/pagination.php';
require_once __DIR__ . '/../../class/nguyenThiHong/quanlyphieu/clsquanlyphieu.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

$doc = static fn (string $key): string => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
$h = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$boLoc = ['ma' => $doc('ma'), 'loai' => $doc('loai'), 'maKho' => $doc('maKho'), 'trangThai' => $doc('trangThai')];
$xem = $doc('phieu');
$loaiPhieu = $doc('loaiPhieu');
$trangYeuCau = $doc('page');
$urlDanhSach = '?' . http_build_query($boLoc + (ctype_digit($trangYeuCau) ? ['page' => $trangYeuCau] : []));
$quanLy = new QuanLyPhieu($conn);
$loi = '';
$phieu = null;
$cacKho = [];
$phanTrang = null;
$tongPhieu = 0;
$csrfHuy = $_SESSION['csrfHuyPhieuKho'] ??= bin2hex(random_bytes(32));
$loiHuy = '';
$lyDoHuy = '';
$daHuy = false;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrfHuy, $_POST['csrf'])) {
        http_response_code(403);
        exit('Phiên xác nhận không hợp lệ.');
    }
    if ($xem === '' || ($_POST['thaoTac'] ?? '') !== 'huy') {
        http_response_code(400);
        exit('Thao tác không hợp lệ.');
    }

    $lyDoHuy = is_string($_POST['lyDoHuy'] ?? null) ? $_POST['lyDoHuy'] : '';
    try {
        $quanLy->huyPhieu($loaiPhieu, $xem, $_SESSION['maNguoiDung'], $lyDoHuy);
        $_SESSION['phieuKhoVuaHuy'] = [$loaiPhieu, $xem];
        $urlPhieu = $urlDanhSach . '&' . http_build_query(['phieu' => $xem, 'loaiPhieu' => $loaiPhieu]);
        header('Location: ' . $urlPhieu, true, 303);
        exit;
    } catch (DomainException $e) {
        $loiHuy = $e->getMessage();
    } catch (Throwable $e) {
        error_log($e->getMessage());
        $loiHuy = 'Không thể hủy phiếu. Vui lòng thử lại.';
    }
} elseif (($_SESSION['phieuKhoVuaHuy'] ?? null) === [$loaiPhieu, $xem]) {
    $daHuy = true;
    unset($_SESSION['phieuKhoVuaHuy']);
}
try {
    if ($xem !== '') {
        $phieu = $quanLy->layChiTietPhieu($loaiPhieu, $xem);
        if (!$phieu) {
            http_response_code(404);
            $loi = 'Không tìm thấy phiếu kho.';
        }
    } else {
        $cacKho = $quanLy->layDanhSachKho();
        $danhSachPhieu = $quanLy->layDanhSachPhieu($boLoc);
        $tongPhieu = count($danhSachPhieu);
        $phanTrang = phanTrang($danhSachPhieu, $trangYeuCau);
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    $loi = 'Không thể tải thông tin phiếu kho.';
}

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';
$baseUrl = $menuConfig['baseUrl'];
$roleConfig = $menuConfig['roles']['QUAN_LY_KHO'];
$tieuDe = $xem === '' ? 'Quản lý phiếu kho' : 'Chi tiết phiếu kho';
$tenKho = static function (array $dong): string {
    $nguon = $dong['tenKhoXuat'] ?? $dong['maKhoXuat'] ?? '—';
    return $dong['loaiPhieu'] === 'CHUYEN'
        ? $nguon . ' → ' . ($dong['tenKhoNhap'] ?? $dong['maKhoNhap'] ?? '—')
        : $nguon;
};
$mauTrangThai = static fn (string $trangThai): string => match ($trangThai) {
    'DA_XAC_NHAN', 'HOAN_THANH' => 'tnldp-DA_TIEP_NHAN',
    'CHO_PHE_DUYET' => 'tnldp-CHO_TIEP_NHAN',
    'DA_DUYET' => 'pnx-status-approved',
    'TU_CHOI', 'DA_HUY' => 'tnldp-DA_HUY',
    default => 'pnx-status-neutral',
};

renderHeader($tieuDe, $_SESSION['hoTen'] ?? '', $roleConfig['roleName'], $baseUrl);
renderSidebar($roleConfig['items'], 'quan-ly-phieu-kho', $roleConfig['roleName'], $menuConfig['bottomItems'] ?? []);
?>
<link rel="stylesheet" href="<?= $h($baseUrl . '/assets/css/tiepnhanlenhdp.css?v=9') ?>">
<link rel="stylesheet" href="<?= $h($baseUrl . '/assets/css/phieunhapxuat.css?v=6') ?>">

<main class="app-main">
    <div class="tnldp-page">
        <section class="tnldp-card pnx-card">
            <div class="tnldp-header">
                <h1 class="tnldp-title"><?= $h($tieuDe) ?></h1>
                <?php if ($xem !== ''): ?>
                    <a class="tnldp-button" href="<?= $h($urlDanhSach) ?>">Quay lại danh sách</a>
                <?php endif; ?>
            </div>

            <?php if ($loi !== ''): ?>
                <p class="tnldp-error" role="alert"><?= $h($loi) ?></p>
            <?php elseif ($phieu): ?>
                <?php $laChuyen = $loaiPhieu === 'CHUYEN'; ?>
                <?php if ($daHuy): ?>
                    <p class="tnldp-success" role="status">Đã hủy phiếu.</p>
                <?php endif; ?>
                <div class="tnldp-info">
                    <dl class="tnldp-info-item pnx-meta">
                        <dt>Mã phiếu</dt><dd><?= $h($phieu['maPhieu']) ?></dd>
                        <dt>Loại phiếu</dt><dd><?= $h(QuanLyPhieu::LOAI[$loaiPhieu]) ?></dd>
                        <dt>Trạng thái</dt>
                        <dd><span class="tnldp-badge <?= $h($mauTrangThai($phieu['trangThai'])) ?>">
                            <?= $h(QuanLyPhieu::tenTrangThai($loaiPhieu, $phieu['trangThai'])) ?>
                        </span></dd>
                        <?php if ($phieu['maLenhDP']): ?>
                            <dt>Mã lệnh điều phối</dt><dd><?= $h($phieu['maLenhDP']) ?></dd>
                        <?php endif; ?>
                    </dl>
                    <dl class="tnldp-info-item pnx-meta">
                        <dt><?= $laChuyen ? 'Kho xuất → Kho nhập' : 'Kho thực hiện' ?></dt><dd><?= $h($tenKho($phieu)) ?></dd>
                        <dt>Người lập</dt><dd><?= $h($phieu['tenNguoiLap'] ?? $phieu['maNguoiLap']) ?></dd>
                        <dt>Ngày lập</dt><dd><?= $h($phieu['ngayLap']) ?></dd>
                        <?php if ($phieu['thoiGianXacNhan']): ?>
                            <dt><?= $laChuyen ? 'Ngày xử lý' : 'Thời gian xác nhận' ?></dt><dd><?= $h($phieu['thoiGianXacNhan']) ?></dd>
                        <?php endif; ?>
                    </dl>
                </div>
                <?php foreach (['lyDo' => 'Lý do chuyển', 'lyDoTuChoi' => 'Lý do từ chối', 'ghiChu' => 'Ghi chú'] as $key => $nhan): ?>
                    <?php if ($phieu[$key] !== null && $phieu[$key] !== ''): ?>
                        <p><strong><?= $h($nhan) ?></strong><br><?= nl2br($h($phieu[$key])) ?></p>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if (!empty($phieu['huy'])): ?>
                    <p><strong>Lý do hủy</strong><br><?= nl2br($h($phieu['huy']['lyDoHuy'])) ?></p>
                    <p><?= $h($phieu['huy']['tenNguoiHuy']) ?> · <?= $h($phieu['huy']['thoiGianHuy']) ?></p>
                <?php endif; ?>

                <h2 class="tnldp-section-title">Chi tiết hàng hóa</h2>
                <?php if (!$phieu['chiTiet']): ?>
                    <p>Phiếu chưa có dòng hàng hóa.</p>
                <?php else: ?>
                    <div class="tnldp-scroll">
                        <table class="tnldp-list-table pnx-receipt-table">
                            <thead><tr>
                                <th>Mã hàng</th><th>Tên hàng</th><th>Biến thể</th><th>Đơn vị</th>
                                <th><?= $laChuyen ? 'SL chuyển' : 'SL theo lệnh' ?></th>
                                <?php if (!$laChuyen): ?><th>SL thực tế</th><th><?= $loaiPhieu === 'XUAT' ? 'Vị trí hiện tại' : 'Vị trí' ?></th><?php endif; ?>
                                <th>Ghi chú</th>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($phieu['chiTiet'] as $dong): ?>
                                    <?php $thuocTinh = array_filter([$dong['mauSac'], $dong['kichThuoc'], $dong['kieuDang']],
                                        static fn ($value) => trim((string) $value) !== ''); ?>
                                    <tr>
                                        <td><?= $h($dong['MaHang'] ?? '—') ?></td><td><?= $h($dong['TenHang'] ?? '—') ?></td>
                                        <td><?= $h(($dong['maBienThe'] ?? '—') . ($thuocTinh ? ' · ' . implode(' / ', $thuocTinh) : '')) ?></td>
                                        <td><?= $h($dong['DonViTinh'] ?? '—') ?></td><td><?= $h($dong['soLuong']) ?></td>
                                        <?php if (!$laChuyen): ?>
                                            <td><?= $h($dong['soLuongThucTe'] ?? '—') ?></td>
                                            <td class="pnx-location"><?= $h($loaiPhieu === 'XUAT'
                                                ? implode("\n", $phieu['viTriHienTai'][$dong['maBienThe']] ?? [
                                                    $dong['maBienThe'] ? 'Chưa có vị trí trong kho này' : 'Chưa có biến thể',
                                                ])
                                                : ($dong['maViTri'] ?: '—')) ?></td>
                                        <?php endif; ?>
                                        <td><?= $h($dong['ghiChu'] ?: '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                <?php if ($loiHuy): ?>
                    <p class="tnldp-error" role="alert"><?= $h($loiHuy) ?></p>
                <?php endif; ?>
                <?php if (QuanLyPhieu::coTheHuy($loaiPhieu, $phieu['trangThai'])): ?>
                    <details class="tnldp-actions" <?= $loiHuy ? 'open' : '' ?>>
                        <summary class="tnldp-button tnldp-danger">Hủy phiếu</summary>
                        <form method="post">
                            <input type="hidden" name="csrf" value="<?= $h($csrfHuy) ?>">
                            <label for="ly-do-huy" class="pnx-note-label">Lý do hủy (bắt buộc)</label>
                            <textarea id="ly-do-huy" name="lyDoHuy" class="pnx-note" rows="3" required maxlength="500"><?= $h($lyDoHuy) ?></textarea>
                            <button class="tnldp-button tnldp-danger" type="submit" name="thaoTac" value="huy">Xác nhận hủy phiếu</button>
                        </form>
                    </details>
                <?php endif; ?>
            <?php else: ?>
                <form method="get" class="tnldp-filters pnx-filters">
                    <input type="search" name="ma" value="<?= $h($boLoc['ma']) ?>" placeholder="Tìm mã phiếu" aria-label="Mã phiếu">
                    <select name="loai" aria-label="Loại phiếu">
                        <option value="">Tất cả loại phiếu</option>
                        <?php foreach (QuanLyPhieu::LOAI as $ma => $nhan): ?>
                            <option value="<?= $h($ma) ?>" <?= $boLoc['loai'] === $ma ? 'selected' : '' ?>><?= $h($nhan) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="maKho" aria-label="Kho">
                        <option value="">Tất cả kho</option>
                        <?php foreach ($cacKho as $kho): ?>
                            <option value="<?= $h($kho['MaKho']) ?>" <?= $boLoc['maKho'] === $kho['MaKho'] ? 'selected' : '' ?>>
                                <?= $h($kho['TenKho'] . ' · ' . $kho['MaKho']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="trangThai" aria-label="Trạng thái">
                        <option value="">Tất cả trạng thái</option>
                        <?php foreach (QuanLyPhieu::TRANG_THAI as $ma => $nhan): ?>
                            <option value="<?= $h($ma) ?>" <?= $boLoc['trangThai'] === $ma ? 'selected' : '' ?>><?= $h($nhan) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="tnldp-button tnldp-primary">Tìm kiếm</button>
                    <a class="tnldp-button" href="index.php">Đặt lại</a>
                </form>

                <div class="pnx-table-wrap">
                    <table class="tnldp-list-table pnx-table">
                        <thead><tr>
                            <th>Mã phiếu</th><th>Loại phiếu</th><th>Kho</th><th>Người lập</th>
                            <th>Ngày lập</th><th>Trạng thái</th><th>Thao tác</th>
                        </tr></thead>
                        <tbody>
                            <?php if (!$phanTrang['duLieu']): ?><tr><td colspan="7">Không có phiếu phù hợp.</td></tr><?php endif; ?>
                            <?php foreach ($phanTrang['duLieu'] as $dong): ?>
                                <?php $urlChiTiet = '?' . http_build_query($boLoc + [
                                    'page' => $phanTrang['trang'],
                                    'phieu' => $dong['maPhieu'],
                                    'loaiPhieu' => $dong['loaiPhieu'],
                                ]); ?>
                                <tr>
                                    <td data-label="Mã phiếu"><strong><?= $h($dong['maPhieu']) ?></strong></td>
                                    <td data-label="Loại phiếu"><?= $h(QuanLyPhieu::LOAI[$dong['loaiPhieu']] ?? $dong['loaiPhieu']) ?></td>
                                    <td data-label="Kho"><?= $h($tenKho($dong)) ?></td>
                                    <td data-label="Người lập"><?= $h($dong['tenNguoiLap'] ?? $dong['maNguoiLap']) ?></td>
                                    <td data-label="Ngày lập"><?= $h($dong['ngayLap']) ?></td>
                                    <td data-label="Trạng thái"><span class="tnldp-badge <?= $h($mauTrangThai($dong['trangThai'])) ?>">
                                        <?= $h(QuanLyPhieu::tenTrangThai($dong['loaiPhieu'], $dong['trangThai'])) ?>
                                    </span></td>
                                    <td data-label="Thao tác"><a class="tnldp-button" href="<?= $h($urlChiTiet) ?>">Xem chi tiết</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($tongPhieu): ?>
                    <?php $dongDau = ($phanTrang['trang'] - 1) * SO_DONG_MOI_TRANG + 1; ?>
                    <p class="tnldp-muted">
                        Hiển thị <?= $dongDau ?>–<?= $dongDau + count($phanTrang['duLieu']) - 1 ?> trên <?= $tongPhieu ?> phiếu
                    </p>
                <?php endif; ?>
                <?php hienThiPhanTrang($phanTrang, $boLoc); ?>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php renderFooter(); ?>
