<?php
/** UC Lập biên bản xử lý hàng lỗi / hoàn trả - Quản lý kho. (Phê duyệt: pages/phe-duyet-bien-ban-xu-ly/) */
require_once __DIR__ . '/../../class/common/pagination.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Bắt buộc đăng nhập (không dùng tài khoản thử): chưa đăng nhập thì về trang đăng nhập.
if (empty($_SESSION['daDangNhap'])) {
    header('Location: /' . basename(dirname(__DIR__, 2)) . '/index.php', true, 303);
    exit;
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/phanDaiDuong/clsBienBanHang.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

function bbh($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';
// Chỉ điều chỉnh đường dẫn tại trang này; không thay đổi menu chung.
$menuConfig['baseUrl'] = '/' . basename(dirname(__DIR__, 2));
$roleConfig = $menuConfig['roles']['QUAN_LY_KHO'];
// Thêm menu cục bộ nếu menuconfig.php chưa có mục này (không sửa menu chung, không bị trùng).
if (!in_array('bien-ban-xu-ly', array_column($roleConfig['items'], 'key'), true)) {
    $roleConfig['items'][] = [
        'key' => 'bien-ban-xu-ly',
        'label' => 'Lập biên bản xử lý hàng lỗi/hoàn trả',
        'url' => rtrim($menuConfig['baseUrl'], '/') . '/pages/bien-ban-xu-ly/index.php',
        'icon' => '▤'
    ];
}
$baseUrl = $menuConfig['baseUrl'];
$sessionId = $_SESSION['MaNguoiDung'] ?? $_SESSION['maNguoiDung'] ?? '';
$user = null;
try {
    $user = BienBanHang::nguoiDung($conn, is_string($sessionId) ? $sessionId : '');
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Không thể xác định tài khoản. Vui lòng thử lại.');
}
$labels = [
    'CHO_XU_LY' => 'Chờ xử lý', 'NHAP' => 'Nháp', 'CHO_PHE_DUYET' => 'Chờ phê duyệt',
    'CHO_KIEM_DINH' => 'Chờ kiểm định', 'DA_HUY' => 'Đã hủy',
    'DA_DUYET' => 'Đã duyệt', 'TU_CHOI' => 'Từ chối',
];
$types = ['HANG_LOI' => 'Hàng lỗi', 'HOAN_TRA' => 'Hàng hoàn trả'];
$id = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
$tao = ($_GET['tao'] ?? '') === '1' && $id === '';
$error = '';
$flash = $_SESSION['bbh_flash'] ?? '';
unset($_SESSION['bbh_flash']);
$_SESSION['bbh_csrf'] ??= bin2hex(random_bytes(32));
$list = $stock = $details = $saved = $inspectors = $ketQuaKD = [];
$daKiemDinh = false;
$record = null;
$editable = false;
// Lập mới: ?tao=1 (hàng lỗi) hoặc ?tao=1&loai=HOAN_TRA (hoàn trả).
$loai = $tao && ($_GET['loai'] ?? '') === 'HOAN_TRA' ? 'HOAN_TRA' : 'HANG_LOI';
$thanhPham = [];
$donHang = [];

try {
    if (!$user) {
        http_response_code(403);
        throw new DomainException('Vui lòng đăng nhập bằng tài khoản Quản lý kho.');
    }
    $list = BienBanHang::danhSach($conn, $user['MaNguoiDung']);
    if ($id !== '') {
        $record = array_column($list, null, 'MaBienBan')[$id] ?? null;
        if (!$record) {
            http_response_code(404);
            throw new DomainException('Không tìm thấy biên bản trong danh sách của bạn.');
        }
        $details = BienBanHang::chiTiet($conn, $id);
        $loai = $record['LoaiBienBan'];
        $daKiemDinh = $record['TrangThaiKD'] === 'Hoàn tất kiểm định';
        if ($daKiemDinh) {
            $ketQuaKD = BienBanHang::ketQuaKiemDinh($conn, $id, $record['MaPhieuKD']);
        }
    }
    $editable = ($tao || ($record && !$daKiemDinh && in_array($record['TrangThai'], ['CHO_XU_LY', 'NHAP'], true)));
    if ($editable && $loai === 'HANG_LOI') {
        $stock = BienBanHang::khoLoi($conn);
        foreach ($details as $row) {
            $saved[$row['MaKho'] . ':' . $row['MaBienThe']] = [
                'chon' => '1', 'sl' => TruyVan::soLuongNhap($row['SoLuong']), 'phuongAn' => $row['PhuongAn'],
                'lyDo' => $row['LyDoXuLy'], 'ghiChu' => $row['GhiChu'],
            ];
        }
    } elseif ($editable) {
        $inspectors = BienBanHang::kiemDinhVien($conn);
        $thanhPham = BienBanHang::bienTheThanhPham($conn);
        $donHang = BienBanHang::donHang($conn);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!$editable || !is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['bbh_csrf'], $_POST['csrf'])) {
            http_response_code(403);
            throw new DomainException('Phiên thao tác không hợp lệ hoặc biên bản đã khóa.');
        }
        if (isset($_POST['rows']) && is_array($_POST['rows'])) {
            $saved = $_POST['rows'];
        }
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $result = BienBanHang::luu($conn, $user['MaNguoiDung'], $id, $loai, $action, $_POST);
        $_SESSION['bbh_flash'] = [
            'save' => 'Lưu bản nháp thành công.',
            'cancel' => 'Đã hủy bản nháp.',
            'send' => $loai === 'HANG_LOI' ? 'Lập biên bản xử lý hàng lỗi thành công.' : 'Lập biên bản xử lý hàng hoàn trả thành công.',
        ][$action];
        header('Location: index.php' . ($action === 'cancel' ? '' : '?id=' . rawurlencode($result)), true, 303);
        exit;
    }
} catch (DomainException $e) {
    $error = $e->getMessage();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $error = $e->getCode() === 1054
        ? 'Thiếu cột trong bảng bienbanhanghoantra / chitiethanghoantra. Hãy chạy file gop-bo-sung-csdl.sql.'
        : ($_SERVER['REQUEST_METHOD'] === 'POST'
            ? ($loai === 'HANG_LOI' ? 'Không thể tạo biên bản xử lý hàng lỗi. Vui lòng thử lại.' : 'Không thể tạo biên bản xử lý hàng hoàn trả. Vui lòng thử lại.')
            : 'Không thể tải biên bản. Vui lòng thử lại.');
}

$title = 'Lập biên bản xử lý hàng lỗi / hoàn trả';
renderHeader($title, $user['HoTen'] ?? 'Quản lý kho', $roleConfig['roleName'], $baseUrl);
renderSidebar($roleConfig['items'], 'bien-ban-xu-ly', $roleConfig['roleName'], $menuConfig['bottomItems'] ?? []);
?>
<link rel="stylesheet" href="<?= bbh($baseUrl) ?>/assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= bbh($baseUrl) ?>/assets/css/bien-ban-hang.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/bien-ban-hang.css') ?>">
<main class="app-main">
<div class="ck-page bbh-page">
    <div class="heading">
        <h1><?= bbh($title) ?></h1>
        <?php if ($tao || $id !== ''): ?>
            <a class="button" href="index.php">← Danh sách</a>
        <?php elseif ($user): ?>
            <div class="bbh-create">
                <a class="button primary" href="?tao=1">+ Lập biên bản hàng lỗi</a>
                <a class="button primary" href="?tao=1&amp;loai=HOAN_TRA">+ Lập biên bản hoàn trả</a>
            </div>
        <?php endif; ?>
    </div>
    <?php if ($error): ?><p class="notice error" role="alert"><?= bbh($error) ?></p><?php endif; ?>
    <?php if ($flash): ?><p class="notice success" role="status"><?= bbh($flash) ?></p><?php endif; ?>

    <?php if ($user && !$tao && $id === '' && !$error): ?>
        <section class="card">
            <div class="card-title"><h2>Danh sách biên bản xử lý hàng lỗi / hoàn trả</h2></div>
            <div class="bbh-filters" data-bbh-filters="bbh-list">
                <label>Tìm biên bản<input type="search" data-bbh-field="search" placeholder="Mã biên bản, mã đơn, khách hàng"></label>
                <label>Loại<select data-bbh-field="loai"><option value="">Tất cả</option><?php foreach ($types as $key => $label): ?><option value="<?= bbh($key) ?>"><?= bbh($label) ?></option><?php endforeach; ?></select></label>
                <label>Trạng thái<select data-bbh-field="trangthai"><option value="">Tất cả</option><?php foreach ($labels as $key => $label): ?><option value="<?= bbh($key) ?>"><?= bbh($label) ?></option><?php endforeach; ?></select></label>
                <label>Ngày hoàn trả<input type="date" data-bbh-field="ngay"></label>
                <div class="bbh-filter-actions">
                    <button type="button" class="primary" data-bbh-search>Tìm</button>
                    <button type="button" data-bbh-reset>Xóa lọc</button>
                </div>
            </div>
            <div class="table-wrap"><table>
                <thead><tr><th>Mã biên bản</th><th>Loại</th><th>Đơn hàng / Khách hàng</th><th>Ngày hoàn trả</th><th>Trạng thái</th><th>Kết quả kiểm định</th><th>Thao tác</th></tr></thead>
                <tbody id="bbh-list">
                <?php foreach ($list as $row): ?>
                    <tr data-loai="<?= bbh($row['LoaiBienBan']) ?>" data-trangthai="<?= bbh($row['TrangThai']) ?>" data-ngay="<?= bbh($row['NgayHoanTra']) ?>">
                        <td><?= bbh($row['MaBienBan']) ?></td>
                        <td><?= bbh(($types[$row['LoaiBienBan']] ?? $row['LoaiBienBan'])) ?></td>
                        <td><?= bbh($row['MaDonHang'] ?? '—') ?> / <?= bbh($row['KhachHang'] ?? '—') ?></td>
                        <td><?= bbh($row['NgayHoanTra'] ?? '—') ?></td>
                        <td><span class="badge <?= bbh($row['TrangThai']) ?>"><?= bbh($row['TrangThaiKD'] ?? $labels[$row['TrangThai']] ?? $row['TrangThai']) ?></span></td>
                        <td>
                            <?php if ($row['SoLuongDatKD'] !== null && $row['SoLuongKhongDatKD'] !== null): ?>
                                <?= bbh(TruyVan::soLuong($row['SoLuongDatKD'])) ?> đạt /
                                <?= bbh(TruyVan::soLuong($row['SoLuongKhongDatKD'])) ?> không đạt
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td><a href="?id=<?= rawurlencode($row['MaBienBan']) ?>"><?= $row['TrangThai'] === 'CHO_XU_LY' ? 'Lập biên bản' : 'Chi tiết' ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <p class="empty" data-bbh-empty="bbh-list" <?= $list ? 'hidden' : '' ?>><?= $list ? 'Không có biên bản phù hợp.' : 'Chưa có biên bản nào. Bấm “+ Lập biên bản hàng lỗi” hoặc “+ Lập biên bản hoàn trả” để bắt đầu.' ?></p>
            <?php hienThiPhanTrangDong('bbh-list-pages', $baseUrl); ?>
        </section>
    <?php endif; ?>

    <?php if ($user && ($editable || $record)): ?>
        <?php if ($record): ?>
            <section class="card">
                <div class="card-title">
                    <h2><?= bbh(($types[$loai] ?? $loai)) ?> · <?= bbh($id) ?></h2>
                    <span class="badge <?= bbh($record['TrangThai']) ?>"><?= bbh($record['TrangThaiKD'] ?? $labels[$record['TrangThai']] ?? $record['TrangThai']) ?></span>
                </div>
                <div class="bbh-meta">
                    <?php if ($loai === 'HOAN_TRA' && !$editable): ?>
                        <p><b>Đơn hàng</b> <?= bbh($record['MaDonHang'] ?? '—') ?></p>
                        <p><b>Khách hàng</b> <?= bbh($record['KhachHang'] ?? '—') ?></p>
                        <p><b>Ngày hoàn trả</b> <?= bbh($record['NgayHoanTra'] ?? '—') ?></p>
                        <p><b>Lý do hoàn trả</b> <?= bbh($record['MoTa']) ?></p>
                    <?php endif; ?>
                    <p><b>Người lập</b> <?= bbh($record['MaNguoiLap'] ?? '—') ?></p>
                    <p><b>Ngày lập</b> <?= bbh($record['NgayLap'] ?? '—') ?></p>
                    <?php if (!$editable): ?><p><b>Ghi chú</b> <?= bbh($record['GhiChu'] ?? '—') ?></p><?php endif; ?>
                    <?php if (in_array($record['TrangThai'], ['DA_DUYET', 'TU_CHOI'], true)): ?>
                        <p><b>Người xử lý</b> <?= bbh($record['MaNguoiXuLy'] ?? '—') ?></p>
                        <p><b>Ngày xử lý</b> <?= bbh($record['NgayXuLy'] ?? '—') ?></p>
                        <?php if ($record['TrangThai'] === 'TU_CHOI'): ?><p><b>Lý do từ chối</b> <?= bbh($record['LyDoTuChoi'] ?? '—') ?></p><?php endif; ?>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($editable): ?>
            <form method="post" id="bbh-form">
                <input type="hidden" name="csrf" value="<?= bbh($_SESSION['bbh_csrf']) ?>">
        <?php endif; ?>
        <section class="card">
            <div class="card-title"><h2><?= $editable ? ($loai === 'HANG_LOI' ? 'Hàng hóa trong kho lỗi' : ($record ? 'Hồ sơ hoàn trả' : 'Lập biên bản hàng hoàn trả')) : 'Chi tiết hàng hóa' ?></h2></div>
            <?php if ($editable && $loai === 'HANG_LOI'): ?>
                <?php require __DIR__ . '/kho-loi.php'; ?>
            <?php elseif ($editable): ?>
                <?php require __DIR__ . '/hoan-tra.php'; ?>
            <?php else: ?>
                <div class="table-wrap"><table>
                    <thead><tr><th>Mã hàng</th><th>Tên hàng</th><th>Số lượng</th><?php if ($loai === 'HANG_LOI'): ?><th>Kho / Biến thể</th><th>Phương án</th><th>Lý do</th><th>Ghi chú</th><?php endif; ?><?php if ($daKiemDinh): ?><th>Kết quả kiểm định</th><?php endif; ?></tr></thead>
                    <tbody>
                    <?php $phanTrangHang = phanTrang($details, $_GET['pageHang'] ?? null); ?>
                    <?php foreach ($phanTrangHang['duLieu'] as $row): ?>
                        <tr>
                            <td><?= bbh($row['MaHang']) ?></td>
                            <td><?= bbh($row['TenHang']) ?></td>
                            <td><?= bbh(TruyVan::soLuong($row['SoLuong'])) ?> <?= bbh($row['DonViTinh']) ?></td>
                            <?php if ($loai === 'HANG_LOI'): ?>
                                <td><?= bbh($row['MaKho']) ?> / <?= bbh($row['MaBienThe']) ?></td>
                                <td><?= bbh(BienBanHang::PHUONG_AN[$row['PhuongAn']] ?? $row['PhuongAn']) ?></td>
                                <td><?= bbh($row['LyDoXuLy']) ?></td>
                                <td><?= bbh($row['GhiChu']) ?></td>
                            <?php endif; ?>
                            <?php if ($daKiemDinh): ?>
                                <?php $ketQuaDong = $ketQuaKD[$row['MaCTHoanTra']] ?? null; ?>
                                <td>
                                    <?php if (isset($ketQuaDong['SoLuongDat'], $ketQuaDong['SoLuongKhongDat'])): ?>
                                        <?= bbh(TruyVan::soLuong($ketQuaDong['SoLuongDat'])) ?> đạt /
                                        <?= bbh(TruyVan::soLuong($ketQuaDong['SoLuongKhongDat'])) ?> không đạt
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
                <?php hienThiPhanTrang($phanTrangHang, $_GET, 'pageHang'); ?>
                <?php if (!$details): ?><p class="empty">Chưa có dòng hàng.</p><?php endif; ?>
            <?php endif; ?>
        </section>
        <?php if ($editable): ?>
                <section class="card bbh-fields">
                    <?php if ($loai === 'HOAN_TRA'): ?>
                        <label class="bbh-check"><input type="checkbox" name="xacNhan" value="1" <?= ($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['xacNhan'] ?? '') === '1' : (bool) ($record['XacNhanLyDo'] ?? false)) ? 'checked' : '' ?>> Tôi đã xác nhận lý do hoàn trả</label>
                        <label>Nhân viên kiểm định
                            <select name="kiemDinhVien">
                                <option value="">Chọn nhân viên</option>
                                <?php foreach ($inspectors as $inspector): ?>
                                    <option value="<?= bbh($inspector['MaNguoiDung']) ?>" <?= ($_POST['kiemDinhVien'] ?? '') === $inspector['MaNguoiDung'] ? 'selected' : '' ?>><?= bbh($inspector['HoTen']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endif; ?>
                    <label>Ghi chú biên bản<textarea name="ghiChu" rows="2" maxlength="300"><?= bbh(is_string($_POST['ghiChu'] ?? null) ? $_POST['ghiChu'] : ($record['GhiChu'] ?? '')) ?></textarea></label>
                </section>
                <div class="bbh-actions">
                    <?php if (($record['TrangThai'] ?? '') === 'NHAP'): ?><button class="danger" name="action" value="cancel" formnovalidate>Hủy bản nháp</button><?php endif; ?>
                    <button name="action" value="save">Lưu bản nháp</button>
                    <button class="primary" name="action" value="send"><?= $loai === 'HANG_LOI' ? 'Gửi phê duyệt' : 'Gửi kiểm định' ?></button>
                </div>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>
</main>
<script src="<?= bbh($baseUrl) ?>/assets/js/bien-ban-hang.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/bien-ban-hang.js') ?>" defer></script>
<?php renderFooter(); ?>
