<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Bắt buộc đăng nhập (không dùng tài khoản thử): chưa đăng nhập thì về trang đăng nhập.
if (empty($_SESSION['daDangNhap'])) {
    header('Location: /' . basename(dirname(__DIR__, 2)) . '/index.php', true, 303);
    exit;
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/phanDaiDuong/clsLichSuNhapXuat.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

function lsH($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$loc = [];
foreach (['loai', 'trangThai', 'ma', 'tu', 'den', 'kho', 'hang'] as $key) {
    $loc[$key] = is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
}
$id = is_string($_GET['id'] ?? null) ? trim($_GET['id']) : '';
$coChiTiet = $id !== '';
$locQuayLai = $loc;
$locQuayLai = array_filter($locQuayLai, static fn($value) => $value !== '');
$urlDanhSach = 'index.php' . ($locQuayLai ? '?' . http_build_query($locQuayLai) : '');
$sessionId = $_SESSION['MaNguoiDung'] ?? $_SESSION['maNguoiDung'] ?? '';
$user = null;
$error = '';
$rows = $details = $warehouses = $khoCuaToi = [];
$record = null;

try {
    $user = LichSuNhapXuat::nhanVien($conn, is_string($sessionId) ? $sessionId : '');
    if (!$user) {
        http_response_code(403);
        throw new DomainException('Vui lòng đăng nhập bằng tài khoản Nhân viên kho.');
    }
    // Nhân viên chỉ xem phiếu của kho mình phụ trách.
    $warehouses = LichSuNhapXuat::kho($conn, $user['MaNguoiDung']);
    $khoCuaToi = array_column($warehouses, 'MaKho');
    if (!$khoCuaToi) {
        throw new DomainException('Tài khoản chưa được phân công phụ trách kho nào.');
    }
    if ($loc['kho'] !== '' && !in_array($loc['kho'], $khoCuaToi, true)) {
        throw new DomainException('Bạn chỉ được xem phiếu của kho mình phụ trách.');
    }
    if ($loc['loai'] !== '' && !isset(LichSuNhapXuat::LOAI[$loc['loai']])) {
        throw new DomainException('Loại phiếu không hợp lệ.');
    }
    if ($loc['trangThai'] !== '' && !isset(LichSuNhapXuat::TRANG_THAI[$loc['trangThai']])) {
        throw new DomainException('Trạng thái không hợp lệ.');
    }
    if ($coChiTiet) {
        if (!($record = LichSuNhapXuat::phieu($conn, $id, $khoCuaToi))) {
            http_response_code(404);
            throw new DomainException('Không tìm thấy phiếu.');
        }
        $details = LichSuNhapXuat::hangHoa($conn, $id);
    } else {
        foreach (['tu', 'den'] as $key) {
            if ($loc[$key] !== '') {
                $date = DateTimeImmutable::createFromFormat('!Y-m-d', $loc[$key]);
                if (!$date || $date->format('Y-m-d') !== $loc[$key]) {
                    throw new DomainException('Ngày tìm kiếm không hợp lệ.');
                }
            }
        }
        if ($loc['tu'] !== '' && $loc['den'] !== '' && $loc['tu'] > $loc['den']) {
            throw new DomainException('Ngày bắt đầu không được lớn hơn ngày kết thúc.');
        }
        $rows = LichSuNhapXuat::danhSach($conn, $loc, $khoCuaToi);
    }
} catch (DomainException $e) {
    $error = $e->getMessage();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    $error = 'Không thể tải lịch sử phiếu. Vui lòng thử lại.';
}

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';
// Chỉ điều chỉnh đường dẫn tại trang này; không thay đổi menu chung.
$menuConfig['baseUrl'] = '/' . basename(dirname(__DIR__, 2));
$roleConfig = $menuConfig['roles']['NHAN_VIEN_KHO'] ?? [
    'roleName' => 'Nhân viên kho',
    'items' => [['key' => 'trang-chu', 'label' => 'Trang chủ', 'url' => rtrim($menuConfig['baseUrl'], '/') . '/pages/trang-chu/index.php', 'icon' => '⌂']],
];
// Thêm menu cục bộ nếu menuconfig.php chưa có mục này (không sửa menu chung, không bị trùng).
if (!in_array('lich-su-nhap-xuat', array_column($roleConfig['items'], 'key'), true)) {
    $roleConfig['items'][] = [
        'key' => 'lich-su-nhap-xuat',
        'label' => 'Lịch sử phiếu nhập / xuất',
        'url' => rtrim($menuConfig['baseUrl'], '/') . '/pages/lich-su-nhap-xuat/index.php',
        'icon' => '▤'
    ];
}
$baseUrl = $menuConfig['baseUrl'];
$title = 'Lịch sử phiếu nhập / xuất';
$role = $roleConfig['roleName'];
renderHeader($title, $user['HoTen'] ?? 'Người dùng', $role, $baseUrl);
renderSidebar($roleConfig['items'], 'lich-su-nhap-xuat', $role, $menuConfig['bottomItems'] ?? []);
?>
<link rel="stylesheet" href="<?= lsH($baseUrl) ?>/assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= lsH($baseUrl) ?>/assets/css/lich-su-nhap-xuat.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/lich-su-nhap-xuat.css') ?>">
<main class="app-main">
<div class="ck-page ls-page">
    <div class="heading">
        <h1><?= lsH($title) ?></h1>
        <?php if ($coChiTiet): ?><a class="button" href="<?= lsH($urlDanhSach) ?>">← Danh sách phiếu</a><?php endif; ?>
    </div>
    <?php if ($error): ?><p class="notice error" role="alert"><?= lsH($error) ?></p><?php endif; ?>

    <?php if ($user && !$coChiTiet): ?>
        <section class="card">
            <div class="card-title"><h2>Tra cứu phiếu nhập / xuất kho</h2></div>
            <form method="get" class="ls-filters">
                <label>Loại phiếu
                    <select name="loai">
                        <option value="">Tất cả</option>
                        <?php foreach (LichSuNhapXuat::LOAI as $key => $label): ?>
                            <option value="<?= lsH($key) ?>" <?= $loc['loai'] === $key ? 'selected' : '' ?>><?= lsH($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Trạng thái
                    <select name="trangThai">
                        <option value="">Tất cả</option>
                        <?php foreach (LichSuNhapXuat::TRANG_THAI as $key => $label): ?>
                            <option value="<?= lsH($key) ?>" <?= $loc['trangThai'] === $key ? 'selected' : '' ?>><?= lsH($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Mã phiếu / lệnh / chứng từ<input type="search" name="ma" maxlength="30" placeholder="VD: PX260002, YCXNL005" value="<?= lsH($loc['ma']) ?>"></label>
                <label>Từ ngày lập<input type="date" name="tu" value="<?= lsH($loc['tu']) ?>"></label>
                <label>Đến ngày lập<input type="date" name="den" value="<?= lsH($loc['den']) ?>"></label>
                <label>Kho
                    <select name="kho">
                        <?php if (count($warehouses) > 1): ?><option value="">Tất cả kho của tôi</option><?php endif; ?>
                        <?php foreach ($warehouses as $warehouse): ?>
                            <option value="<?= lsH($warehouse['MaKho']) ?>" <?= $loc['kho'] === $warehouse['MaKho'] ? 'selected' : '' ?>><?= lsH($warehouse['TenKho']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Hàng hóa<input type="search" name="hang" maxlength="100" placeholder="Mã hoặc tên hàng" value="<?= lsH($loc['hang']) ?>"></label>
                <div class="ls-actions"><button class="primary" type="submit">Tìm kiếm</button><a class="button" href="index.php">Xóa bộ lọc</a></div>
            </form>
            <p class="ls-note">Chỉ hiển thị phiếu của kho bạn phụ trách: <?= lsH(implode(', ', array_column($warehouses, 'TenKho'))) ?>.</p>
        </section>

        <?php if (!$error): ?>
            <section class="card">
                <div class="card-title"><h2>Danh sách phiếu (<?= count($rows) ?>)</h2></div>
                <?php if ($rows): ?>
                    <div class="table-wrap"><table>
                        <thead><tr><th>Mã phiếu</th><th>Loại</th><th>Nghiệp vụ</th><th>Chứng từ gốc</th><th>Lệnh điều phối</th><th>Ngày lập</th><th>Kho</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                        <tbody>
                        <?php foreach ($rows as $row):
                            $link = ['id' => $row['Ma']] + $locQuayLai;
                        ?>
                            <tr>
                                <td><?= lsH($row['Ma']) ?></td>
                                <td><?= lsH(LichSuNhapXuat::LOAI[$row['Loai']] ?? $row['Loai']) ?></td>
                                <td><?= lsH($row['NghiepVu']) ?></td>
                                <td><?= lsH($row['ChungTuGoc'] ?? '—') ?></td>
                                <td><?= lsH($row['maLenhDP']) ?></td>
                                <td><?= lsH($row['NgayLap'] ?? '—') ?></td>
                                <td><?= lsH($row['Kho'] ?? '—') ?></td>
                                <td><?= lsH(LichSuNhapXuat::tenTrangThai($row['TrangThai'])) ?></td>
                                <td><a href="?<?= lsH(http_build_query($link)) ?>">Chi tiết</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                <?php else: ?><p class="empty">Không tìm thấy dữ liệu phù hợp.</p><?php endif; ?>
            </section>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($record): ?>
        <section class="card">
            <div class="card-title"><h2>Phiếu <?= lsH($record['Ma']) ?></h2></div>
            <dl class="ls-info">
                <div><dt>Loại phiếu</dt><dd><?= lsH(LichSuNhapXuat::LOAI[$record['Loai']] ?? $record['Loai']) ?></dd></div>
                <div><dt>Nghiệp vụ</dt><dd><?= lsH($record['NghiepVu']) ?></dd></div>
                <div><dt>Chứng từ gốc</dt><dd><?= lsH($record['ChungTuGoc'] ?? '—') ?></dd></div>
                <div><dt>Lệnh điều phối</dt><dd><?= lsH($record['maLenhDP']) ?></dd></div>
                <div><dt>Kho</dt><dd><?= lsH($record['Kho']) ?></dd></div>
                <div><dt>Người lập</dt><dd><?= lsH($record['NguoiLap'] ?? '—') ?></dd></div>
                <div><dt>Ngày lập</dt><dd><?= lsH($record['NgayLap'] ?? '—') ?></dd></div>
                <div><dt>Trạng thái</dt><dd><?= lsH(LichSuNhapXuat::tenTrangThai($record['TrangThai'])) ?></dd></div>
                <div><dt>Thời gian xác nhận</dt><dd><?= lsH($record['thoiGianXacNhan'] ?? '—') ?></dd></div>
                <div><dt>Ghi chú</dt><dd><?= lsH($record['GhiChu'] ?: '—') ?></dd></div>
            </dl>
        </section>
        <section class="card">
            <div class="card-title"><h2>Chi tiết hàng hóa</h2></div>
            <?php if ($details): ?>
                <div class="table-wrap"><table>
                    <thead><tr><th>STT</th><th>Biến thể</th><th>Mã hàng</th><th>Tên hàng</th><th>Màu / Cỡ</th><th>Vị trí</th><th>SL theo lệnh</th><th>SL thực tế</th><th>Đơn vị</th><th>Ghi chú</th></tr></thead>
                    <tbody>
                    <?php foreach ($details as $row): ?>
                        <tr>
                            <td><?= lsH($row['sttDong']) ?></td>
                            <td><?= lsH($row['maBienThe'] ?? '—') ?></td>
                            <td><?= lsH($row['MaHang'] ?? '—') ?></td>
                            <td><?= lsH($row['TenHang'] ?? '—') ?></td>
                            <td><?= lsH(trim(($row['mauSac'] ?? '') . ' / ' . ($row['kichThuoc'] ?? ''), ' /') ?: '—') ?></td>
                            <td><?= lsH($row['maViTri'] ?? '—') ?></td>
                            <td><?= lsH(TruyVan::soLuong($row['soLuongTheoLenh'])) ?></td>
                            <td><?= lsH($row['soLuongThucTe'] === null ? 'Chưa nhập' : TruyVan::soLuong($row['soLuongThucTe'])) ?></td>
                            <td><?= lsH($row['DonViTinh'] ?? '—') ?></td>
                            <td><?= lsH($row['ghiChu'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php else: ?><p class="empty">Phiếu chưa có dòng hàng.</p><?php endif; ?>
        </section>
    <?php endif; ?>
</div>
</main>
<?php renderFooter(); ?>
