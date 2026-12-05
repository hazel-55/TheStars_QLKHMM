<?php
require_once __DIR__ . '/../tiep-nhan-lenh-dp/_init.php';
require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/nguyenThiHong/phieunhapxuat/clsphieunhapxuat.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

$maLenh = is_string($_GET['malenh'] ?? null) ? trim($_GET['malenh']) : '';
$xuLy = new PhieuNhapXuat($conn);
$csrf = $_SESSION['csrfPhieuNhapXuat'] ??= bin2hex(random_bytes(32));
$urlPhieu = 'tao-phieu.php?malenh=' . rawurlencode($maLenh);
$loiDong = [];
$loi = '';
$soLuong = [];
$bienThe = [];
$ghiChu = null;
$thongBao = $_SESSION['thongBaoPhieuNhapXuat'][$maLenh] ?? '';
unset($_SESSION['thongBaoPhieuNhapXuat'][$maLenh]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) {
        http_response_code(403);
        exit;
    }

    $thaoTac = $_POST['thaotac'] ?? '';
    if (!in_array($thaoTac, ['mo', 'luu', 'xacnhan'], true)) {
        http_response_code(400);
        exit('Thao tác lập phiếu không hợp lệ.');
    }

    $soLuong = is_array($_POST['soluong'] ?? null) ? $_POST['soluong'] : [];
    $bienThe = is_array($_POST['bienthe'] ?? null) ? $_POST['bienthe'] : [];
    $ghiChu = is_string($_POST['ghichu'] ?? null) ? $_POST['ghichu'] : '';

    try {
        if ($thaoTac === 'mo') {
            $xuLy->moPhieu($maNhanVien, $maLenh);
        } elseif (mb_strlen(trim($ghiChu), 'UTF-8') > 300) {
            $loi = 'Ghi chú tối đa 300 ký tự.';
        } else {
            $loiDong = $xuLy->luuPhieu($maNhanVien, $maLenh, $soLuong, $bienThe, trim($ghiChu), $thaoTac === 'xacnhan');
        }

        if (!$loi && !$loiDong) {
            if ($thaoTac !== 'mo') {
                $_SESSION['thongBaoPhieuNhapXuat'][$maLenh] = $thaoTac === 'luu' ? 'Đã lưu bản nháp.' : 'Đã xác nhận phiếu.';
            }
            header('Location: ' . $urlPhieu, true, 303);
            exit;
        }
    } catch (DomainException $e) {
        $loi = $e->getMessage();
    } catch (Throwable $e) {
        error_log($e->getMessage());
        $loi = 'Không thể xử lý phiếu. Vui lòng thử lại.';
    }
}

try {
    $thongTin = $xuLy->layThongTinLapPhieu($maNhanVien, $maLenh);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Không thể tải thông tin lập phiếu.');
}

if (!$thongTin) {
    http_response_code($loi === '' ? 404 : 409);
}

$phieu = $thongTin['phieu'] ?? null;
$daXacNhan = ($phieu['trangThai'] ?? '') === 'DA_XAC_NHAN';
$daHuy = ($phieu['trangThai'] ?? '') === 'DA_HUY';
$chiDoc = $daXacNhan || $daHuy;
$laNhap = ($phieu['loaiPhieu'] ?? '') === 'NHAP';
$loaiPhieu = $laNhap ? 'phiếu nhập kho' : 'phiếu xuất kho';
$tieuDe = !$phieu ? 'Lập phiếu nhập xuất' : ($chiDoc ? ucfirst($loaiPhieu) : 'Lập ' . $loaiPhieu);
$nhanSoLuong = $laNhap ? 'SL nhập thực tế' : 'SL xuất thực tế';
$viTriLayHang = $thongTin['viTriLayHang'] ?? [];
$tonKho = $thongTin['tonKho'] ?? [];
$viTriChuaGan = 'Chưa có vị trí trong kho này';

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';
$baseUrl = rtrim($menuConfig['baseUrl'], '/');
$roleConfig = $menuConfig['roles'][$role];
$hienThi = static fn ($giaTri) => htmlspecialchars(is_scalar($giaTri) ? (string) $giaTri : '', ENT_QUOTES, 'UTF-8');
$tenBienThe = static function (array $hang): string {
    $thuocTinh = array_filter(
        [$hang['mauSac'] ?? '', $hang['kichThuoc'] ?? '', $hang['kieuDang'] ?? ''],
        static fn ($giaTri) => trim((string) $giaTri) !== ''
    );
    return implode(' / ', $thuocTinh);
};

renderHeader($tieuDe, $userName, $roleConfig['roleName'], $baseUrl);
renderSidebar($roleConfig['items'], 'lap-phieu-nhap-xuat', $roleConfig['roleName'], []);
?>
<link rel="stylesheet" href="<?= $hienThi($baseUrl . '/assets/css/tiepnhanlenhdp.css?v=9') ?>">
<link rel="stylesheet" href="<?= $hienThi($baseUrl . '/assets/css/phieunhapxuat.css?v=4') ?>">
<script defer src="<?= $hienThi($baseUrl . '/js/phieu-nhap-xuat.js?v=4') ?>"></script>

<div class="app-main pnx-receipt">
    <main class="tnldp-page">
        <section class="tnldp-card pnx-card">
            <div class="tnldp-header">
                <h1 class="tnldp-title"><?= $hienThi($tieuDe) ?></h1>
                <?php if ($phieu): ?>
                    <span class="tnldp-badge <?= $daHuy ? 'tnldp-DA_HUY' : ($daXacNhan ? 'tnldp-DA_TIEP_NHAN' : 'tnldp-CHO_TIEP_NHAN') ?>">
                        <?= $daHuy ? 'Đã hủy' : ($daXacNhan ? 'Đã xác nhận' : 'Nháp') ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if ($loi || $loiDong || !$phieu): ?>
                <p class="tnldp-error" role="alert">
                    <?= $hienThi($loi ?: ($phieu ? 'Kiểm tra các dòng được đánh dấu bên dưới.' : 'Không tìm thấy phiếu khả dụng cho lệnh này.')) ?>
                </p>
            <?php elseif ($thongBao): ?>
                <p class="tnldp-success" role="status"><?= $hienThi($thongBao) ?></p>
            <?php endif; ?>

            <?php if ($phieu): ?>
                <p>Mã phiếu <strong><?= $hienThi($phieu['maPhieu']) ?></strong></p>
                <div class="tnldp-info">
                    <dl class="tnldp-info-item pnx-meta">
                        <dt>Loại nghiệp vụ</dt><dd><?= $hienThi(PhieuNhapXuat::tenNghiepVu($phieu)) ?></dd>
                        <dt>Mã lệnh</dt><dd><?= $hienThi($phieu['maLenhDP']) ?></dd>
                        <dt>Mã yêu cầu nguồn</dt><dd><?= $hienThi($phieu['maNguon'] ?: '—') ?></dd>
                    </dl>
                    <dl class="tnldp-info-item pnx-meta">
                        <dt>Kho</dt><dd><?= $hienThi($phieu['tenKho'] . ' · ' . $phieu['maKho']) ?></dd>
                        <dt>Nhân viên lập</dt><dd><?= $hienThi($phieu['tenNguoiLap'] . ' · ' . $phieu['maNguoiLap']) ?></dd>
                        <dt>Ngày lập</dt><dd><?= $hienThi(date('d/m/Y H:i', strtotime($phieu['ngayLap']))) ?></dd>
                        <?php if ($phieu['thoiGianXacNhan']): ?>
                            <dt>Thời gian xác nhận</dt><dd><?= $hienThi(date('d/m/Y H:i', strtotime($phieu['thoiGianXacNhan']))) ?></dd>
                        <?php endif; ?>
                    </dl>
                </div>

                <?php if (!$chiDoc): ?>
                    <form id="pnx-form" method="post" action="<?= $hienThi($urlPhieu) ?>" novalidate>
                        <input type="hidden" name="csrf" value="<?= $hienThi($csrf) ?>">
                    </form>
                <?php endif; ?>
                <div class="tnldp-scroll">
                    <table class="tnldp-list-table pnx-receipt-table">
                        <thead>
                            <tr><th>STT</th><th>Mã hàng</th><th>Tên hàng</th><th>Biến thể</th>
                                <th><?= $laNhap ? 'Vị trí' : 'Vị trí lấy hàng' ?></th>
                                <th>SL tồn kho</th>
                                <th>SL theo lệnh</th><th><?= $nhanSoLuong ?></th><th>Đơn vị</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($thongTin['dong'] as $dong): ?>
                            <?php
                            $stt = $dong['sttDong'];
                            $maBienThe = !$chiDoc && !$dong['maBienTheDuocGiao']
                                ? ($bienThe[$stt] ?? $dong['maBienThe'] ?? '')
                                : ($dong['maBienThe'] ?? '');
                            $maBienThe = is_string($maBienThe) ? $maBienThe : '';
                            $cacBienThe = $thongTin['luaChon'][$stt] ?? [];
                            ?>
                            <tr>
                                <td><?= $hienThi($stt) ?></td>
                                <td><?= $hienThi($dong['maHang'] ?: '—') ?></td>
                                <td><?= $hienThi($dong['tenHang'] ?: '—') ?></td>
                                <td>
                                    <?php if (!$chiDoc && !$dong['maBienTheDuocGiao'] && $cacBienThe): ?>
                                        <select form="pnx-form" name="bienthe[<?= $hienThi($stt) ?>]" aria-label="Biến thể dòng <?= $hienThi($stt) ?>"
                                            data-pnx-stock="pnx-ton-<?= $hienThi($stt) ?>"
                                            <?php if (!$laNhap): ?>data-pnx-location="pnx-vitri-<?= $hienThi($stt) ?>"<?php endif; ?>>
                                            <option value="">Chọn biến thể</option>
                                            <?php foreach ($cacBienThe as $bt): ?>
                                                <option value="<?= $hienThi($bt['maBienThe']) ?>"
                                                    data-stock="<?= $hienThi($tonKho[$bt['maBienThe']] ?? 0) ?>"
                                                    data-location="<?= $hienThi(implode("\n", $viTriLayHang[$bt['maBienThe']] ?? [$viTriChuaGan])) ?>"
                                                    <?= $maBienThe === $bt['maBienThe'] ? 'selected' : '' ?>>
                                                    <?= $hienThi($bt['maBienThe'] . ' ' . $tenBienThe($bt)) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php elseif ($dong['maBienThe']): ?>
                                        <?= $hienThi(trim($dong['maBienThe'] . ' ' . $tenBienThe($dong))) ?>
                                    <?php else: ?>
                                        <span class="pnx-row-error">Chưa có biến thể trên lệnh</span>
                                    <?php endif; ?>
                                </td>
                                <td class="pnx-location" id="pnx-vitri-<?= $hienThi($stt) ?>">
                                    <?= $hienThi($laNhap
                                        ? ($dong['maViTri'] ?: 'Chưa phân vị trí')
                                        : ($maBienThe ? implode("\n", $viTriLayHang[$maBienThe] ?? [$viTriChuaGan]) : 'Chưa có biến thể')) ?>
                                </td>
                                <td id="pnx-ton-<?= $hienThi($stt) ?>"><?= $hienThi($maBienThe ? ($tonKho[$maBienThe] ?? 0) : '—') ?></td>
                                <td><?= $hienThi($dong['soLuongTheoLenh']) ?></td>
                                <td>
                                    <?php if ($chiDoc): ?>
                                        <?= $hienThi($dong['soLuongThucTe'] ?? '—') ?>
                                    <?php else: ?>
                                        <input type="text" inputmode="numeric" form="pnx-form" name="soluong[<?= $hienThi($stt) ?>]"
                                            class="pnx-qty" data-pnx-quantity aria-label="<?= $nhanSoLuong ?> dòng <?= $hienThi($stt) ?>"
                                            aria-describedby="pnx-loi-<?= $hienThi($stt) ?>"
                                            value="<?= $hienThi($soLuong[$stt] ?? $dong['soLuongThucTe'] ?? '') ?>">
                                        <div class="pnx-row-error" id="pnx-loi-<?= $hienThi($stt) ?>" aria-live="polite">
                                            <?= $hienThi(implode(' ', $loiDong[$stt] ?? [])) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= $hienThi($dong['donVi'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($chiDoc): ?>
                    <p>Ghi chú <?= nl2br($hienThi($phieu['ghiChu'] ?: '—')) ?></p>
                <?php else: ?>
                    <label for="ghichu" class="pnx-note-label">Ghi chú phiếu</label>
                    <textarea form="pnx-form" id="ghichu" name="ghichu" class="pnx-note" rows="3" maxlength="300"><?= $hienThi($ghiChu ?? $phieu['ghiChu'] ?? '') ?></textarea>
                <?php endif; ?>
            <?php endif; ?>

            <div class="tnldp-actions">
                <a class="tnldp-button" href="index.php">Quay lại danh sách</a>
                <?php if ($daXacNhan): ?>
                    <button type="button" class="tnldp-button tnldp-primary" data-pnx-print>In phiếu</button>
                <?php elseif ($phieu && !$chiDoc): ?>
                    <button form="pnx-form" class="tnldp-button" name="thaotac" value="luu">Lưu bản nháp</button>
                    <button form="pnx-form" class="tnldp-button tnldp-primary" name="thaotac" value="xacnhan">Xác nhận lập phiếu</button>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>

<?php renderFooter(); ?>
