<?php
require_once __DIR__ . '/../../class/common/pagination.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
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

$baseUrl = '/' . basename(dirname(__DIR__, 2));
$sessionId = $_SESSION['MaNguoiDung'] ?? $_SESSION['maNguoiDung'] ?? '';
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$demoBgd = $local && ($_GET['bgd'] ?? '') === '1'; // chỉ localhost, giống trang phê duyệt chuyển kho
if ($sessionId === '' && $local) {
    $sessionId = $demoBgd ? 'BGD001' : 'ND01';
}
$user = null;
try {
    $user = BienBanHang::nguoiDung($conn, is_string($sessionId) ? $sessionId : '');
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Không thể xác định tài khoản. Vui lòng thử lại.');
}
$bgd = ($user['VaiTro'] ?? '') === 'BGD';
$mode = $bgd && $demoBgd ? '?bgd=1' : '';
$labels = [
    'CHO_XU_LY' => 'Chờ xử lý', 'NHAP' => 'Nháp', 'CHO_PHE_DUYET' => 'Chờ phê duyệt',
    'CHO_KIEM_DINH' => 'Chờ kiểm định', 'DA_HUY' => 'Đã hủy',
    'DA_DUYET' => 'Đã duyệt', 'TU_CHOI' => 'Từ chối',
];
$types = ['HANG_LOI' => 'Hàng lỗi', 'HOAN_TRA' => 'Hàng hoàn trả'];
$id = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
$tao = !$bgd && ($_GET['tao'] ?? '') === '1' && $id === '';
$error = '';
$flash = $_SESSION['bbh_flash'] ?? '';
unset($_SESSION['bbh_flash']);
$_SESSION['bbh_csrf'] ??= bin2hex(random_bytes(32));
$list = $stock = $details = $saved = $inspectors = [];
$record = null;
$editable = false;
$loai = 'HANG_LOI';

try {
    if (!$user) {
        http_response_code(403);
        throw new DomainException('Vui lòng đăng nhập bằng tài khoản Quản lý kho hoặc Ban Giám đốc.');
    }
    $list = BienBanHang::danhSach($conn, $user['MaNguoiDung'], $bgd);
    if ($id !== '') {
        $record = array_column($list, null, 'MaBienBan')[$id] ?? null;
        if (!$record) {
            http_response_code(404);
            throw new DomainException('Không tìm thấy biên bản trong danh sách của bạn.');
        }
        $details = BienBanHang::chiTiet($conn, $id);
        $loai = $record['LoaiBienBan'];
    }
    $editable = !$bgd && ($tao || ($record && in_array($record['TrangThai'], ['CHO_XU_LY', 'NHAP'], true)));
    if ($editable && $loai === 'HANG_LOI') {
        $stock = BienBanHang::khoLoi($conn);
        foreach ($details as $row) {
            $saved[$row['MaKho'] . ':' . $row['MaBienThe']] = [
                'chon' => '1', 'sl' => $row['SoLuong'], 'phuongAn' => $row['PhuongAn'],
                'lyDo' => $row['LyDoXuLy'], 'ghiChu' => $row['GhiChu'],
            ];
        }
    } elseif ($editable) {
        $inspectors = BienBanHang::kiemDinhVien($conn);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $bgd) {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['bbh_csrf'], $_POST['csrf'])) {
            http_response_code(403);
            throw new DomainException('Phiên thao tác không hợp lệ.');
        }
        $decision = is_string($_POST['decision'] ?? null) ? $_POST['decision'] : '';
        BienBanHang::xuLy($conn, $id, $user['MaNguoiDung'], $decision, is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '');
        $_SESSION['bbh_flash'] = $decision === 'DA_DUYET' ? 'Phê duyệt biên bản thành công.' : 'Từ chối biên bản thành công.';
        header('Location: index.php' . $mode, true, 303);
        exit;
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
            'send' => $loai === 'HANG_LOI' ? 'Đã gửi biên bản cho Ban Giám đốc.' : 'Đã gửi biên bản cho Bộ phận Kiểm định.',
        ][$action];
        header('Location: index.php' . ($action === 'cancel' ? '' : '?id=' . rawurlencode($result)), true, 303);
        exit;
    }
} catch (DomainException $e) {
    $error = $e->getMessage();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $error = $e->getCode() === 1054
        ? 'Hãy chạy SQL bổ sung: database/bien-ban-hang.sql và database/bien-ban-hang-phe-duyet.sql.'
        : 'Không thể tải hoặc lưu biên bản. Vui lòng thử lại.';
}

$title = $bgd ? 'Biên bản hàng lỗi chờ phê duyệt' : 'Lập biên bản xử lý hàng lỗi / hoàn trả';
$roleName = $bgd ? 'Ban Giám đốc' : 'Quản lý kho';
$menu = [
    ['key' => 'trang-chu', 'label' => 'Trang chủ', 'url' => $baseUrl . '/index.php', 'icon' => '⌂'],
    ['key' => 'bien-ban-hang', 'label' => 'Biên bản xử lý hàng', 'url' => $baseUrl . '/pages/bien-ban-hang/index.php' . $mode, 'icon' => '▤'],
];
renderHeader($title, $user['HoTen'] ?? 'Người dùng', $roleName, $baseUrl);
renderSidebar($menu, 'bien-ban-hang', $roleName);
?>
<link rel="stylesheet" href="<?= bbh($baseUrl) ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= bbh($baseUrl) ?>/assets/css/bien-ban-hang.css">
<main class="app-main">
<div class="ck-page bbh-page">
    <div class="heading">
        <h1><?= bbh($title) ?></h1>
        <?php if ($tao || $id !== ''): ?>
            <a class="button" href="index.php<?= bbh($mode) ?>">← Danh sách</a>
        <?php elseif ($user && !$bgd): ?>
            <a class="button primary" href="?tao=1">+ Lập biên bản hàng lỗi</a>
        <?php endif; ?>
    </div>
    <?php if ($error): ?><p class="notice error" role="alert"><?= bbh($error) ?></p><?php endif; ?>
    <?php if ($flash): ?><p class="notice success" role="status"><?= bbh($flash) ?></p><?php endif; ?>

    <?php if ($user && !$tao && $id === '' && !$error): ?>
        <?php if (!$bgd && $local && empty($_SESSION['MaNguoiDung']) && empty($_SESSION['maNguoiDung'])): ?>
            <p><a href="?bgd=1">Xem danh sách chờ duyệt với Ban Giám đốc (demo)</a></p>
        <?php endif; ?>
        <section class="card">
            <div class="card-title"><h2><?= $bgd ? 'Chờ phê duyệt' : 'Hồ sơ hoàn trả và biên bản đã lập' ?></h2></div>
            <div class="bbh-filters" data-bbh-filters="bbh-list">
                <label>Tìm hồ sơ<input type="search" data-bbh-field="search" placeholder="Mã đơn hoặc khách hàng"></label>
                <label>Loại<select data-bbh-field="loai"><option value="">Tất cả</option><?php foreach ($types as $key => $label): ?><option value="<?= bbh($key) ?>"><?= bbh($label) ?></option><?php endforeach; ?></select></label>
                <label>Trạng thái<select data-bbh-field="trangthai"><option value="">Tất cả</option><?php foreach ($labels as $key => $label): ?><option value="<?= bbh($key) ?>"><?= bbh($label) ?></option><?php endforeach; ?></select></label>
                <label>Ngày hoàn trả<input type="date" data-bbh-field="ngay"></label>
            </div>
            <div class="table-wrap"><table>
                <thead><tr><th>Mã hồ sơ</th><th>Loại</th><th>Đơn hàng / Khách hàng</th><th>Ngày hoàn trả</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody id="bbh-list">
                <?php foreach ($list as $row): ?>
                    <tr data-loai="<?= bbh($row['LoaiBienBan']) ?>" data-trangthai="<?= bbh($row['TrangThai']) ?>" data-ngay="<?= bbh($row['NgayHoanTra']) ?>">
                        <td><?= bbh($row['MaBienBan']) ?></td>
                        <td><?= bbh(($types[$row['LoaiBienBan']] ?? $row['LoaiBienBan'])) ?></td>
                        <td><?= bbh($row['MaDonHang'] ?? '—') ?> / <?= bbh($row['KhachHang'] ?? '—') ?></td>
                        <td><?= bbh($row['NgayHoanTra'] ?? '—') ?></td>
                        <td><span class="badge <?= bbh($row['TrangThai']) ?>"><?= bbh($row['TrangThaiKD'] ?? $labels[$row['TrangThai']] ?? $row['TrangThai']) ?></span></td>
                        <td><a href="?id=<?= rawurlencode($row['MaBienBan']) ?><?= $mode ? '&amp;bgd=1' : '' ?>"><?= $row['TrangThai'] === 'CHO_XU_LY' ? 'Lập biên bản' : 'Chi tiết' ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <p class="empty" data-bbh-empty="bbh-list" <?= $list ? 'hidden' : '' ?>>Không có hồ sơ phù hợp.</p>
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
                    <?php if ($loai === 'HOAN_TRA'): ?>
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
            <div class="card-title"><h2><?= $editable && $loai === 'HANG_LOI' ? 'Hàng hóa trong kho lỗi' : 'Chi tiết hàng hóa' ?></h2></div>
            <?php if ($editable && $loai === 'HANG_LOI'): ?>
                <?php require __DIR__ . '/kho-loi.php'; ?>
            <?php else: ?>
                <div class="table-wrap"><table>
                    <thead><tr><th>Mã hàng</th><th>Tên hàng</th><th>Số lượng</th><?php if ($loai === 'HANG_LOI'): ?><th>Kho / Biến thể</th><th>Phương án</th><th>Lý do</th><th>Ghi chú</th><?php endif; ?></tr></thead>
                    <tbody>
                    <?php $phanTrangHang = phanTrang($details, $_GET['pageHang'] ?? null); ?>
                    <?php foreach ($phanTrangHang['duLieu'] as $row): ?>
                        <tr>
                            <td><?= bbh($row['MaHang']) ?></td>
                            <td><?= bbh($row['TenHang']) ?></td>
                            <td><?= bbh($row['SoLuong']) ?> <?= bbh($row['DonViTinh']) ?></td>
                            <?php if ($loai === 'HANG_LOI'): ?>
                                <td><?= bbh($row['MaKho']) ?> / <?= bbh($row['MaBienThe']) ?></td>
                                <td><?= bbh(BienBanHang::PHUONG_AN[$row['PhuongAn']] ?? $row['PhuongAn']) ?></td>
                                <td><?= bbh($row['LyDoXuLy']) ?></td>
                                <td><?= bbh($row['GhiChu']) ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
                <?php hienThiPhanTrang($phanTrangHang, $_GET, 'pageHang'); ?>
                <?php if (!$details): ?><p class="empty">Chưa có dòng hàng.</p><?php endif; ?>
            <?php endif; ?>
        </section>
        <?php if ($bgd && $record && $record['TrangThai'] === 'CHO_PHE_DUYET'): ?>
            <?php require __DIR__ . '/phe-duyet.php'; ?>
        <?php endif; ?>
        <?php if ($editable): ?>
                <section class="card bbh-fields">
                    <?php if ($loai === 'HOAN_TRA'): ?>
                        <label class="bbh-check"><input type="checkbox" name="xacNhan" value="1" <?= ($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['xacNhan'] ?? '') === '1' : (bool) $record['XacNhanLyDo']) ? 'checked' : '' ?>> Tôi đã xác nhận lý do hoàn trả</label>
                        <label>Nhân viên kiểm định
                            <select name="kiemDinhVien">
                                <option value="">Chọn nhân viên</option>
                                <?php foreach ($inspectors as $inspector): ?>
                                    <option value="<?= bbh($inspector['MaNguoiDung']) ?>" <?= ($_POST['kiemDinhVien'] ?? ($local ? 'NVKD001' : '')) === $inspector['MaNguoiDung'] ? 'selected' : '' ?>><?= bbh($inspector['HoTen']) ?></option>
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
<script src="<?= bbh($baseUrl) ?>/assets/js/bien-ban-hang.js" defer></script>
<?php renderFooter(); ?>
