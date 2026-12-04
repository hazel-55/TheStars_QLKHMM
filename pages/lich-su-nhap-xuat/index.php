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
foreach (['loai', 'ma', 'tu', 'den', 'kho', 'hang'] as $key) {
    $loc[$key] = is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
}
$id = is_string($_GET['id'] ?? null) ? trim($_GET['id']) : '';
$coChiTiet = $id !== '';
$locQuayLai = $loc;
if ($coChiTiet) {
    $locQuayLai['loai'] = is_string($_GET['loaiLoc'] ?? null) ? $_GET['loaiLoc'] : '';
}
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
    if ($coChiTiet) {
        if ($loc['loai'] === '' || !($record = LichSuNhapXuat::phieu($conn, $loc['loai'], $id, $khoCuaToi))) {
            http_response_code(404);
            throw new DomainException('Không tìm thấy phiếu.');
        }
        $details = LichSuNhapXuat::hangHoa($conn, $loc['loai'], $id, $khoCuaToi);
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
            <div class="card-title"><h2>Tra cứu phiếu yêu cầu nhập / xuất</h2></div>
            <form method="get" class="ls-filters">
                <label>Loại phiếu
                    <select name="loai">
                        <option value="">Tất cả</option>
                        <?php foreach (LichSuNhapXuat::LOAI as $key => $label): ?>
                            <option value="<?= lsH($key) ?>" <?= $loc['loai'] === $key ? 'selected' : '' ?>><?= lsH($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Mã phiếu<input type="search" name="ma" maxlength="20" placeholder="VD: YCXNL003" value="<?= lsH($loc['ma']) ?>"></label>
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
                        <thead><tr><th>Mã phiếu</th><th>Loại</th><th>Ngày lập</th><th>Kho</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                        <tbody>
                        <?php foreach ($rows as $row):
                            $link = ['id' => $row['Ma'], 'loai' => $row['Loai'], 'loaiLoc' => $loc['loai']] + $locQuayLai;
                        ?>
                            <tr>
                                <td><?= lsH($row['Ma']) ?></td>
                                <td><?= lsH(LichSuNhapXuat::LOAI[$row['Loai']]) ?></td>
                                <td><?= lsH($row['NgayLap'] ?? '—') ?></td>
                                <td><?= lsH($row['Kho'] ?? '—') ?></td>
                                <td><?= lsH($row['TrangThai'] ?? 'Chưa ghi nhận') ?></td>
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
                <div><dt>Loại phiếu</dt><dd><?= lsH(LichSuNhapXuat::LOAI[$loc['loai']]) ?></dd></div>
                <div><dt>Ngày lập</dt><dd><?= lsH($record['NgayLap'] ?? '—') ?></dd></div>
                <div><dt>Trạng thái</dt><dd><?= lsH($record['TrangThai'] ?? 'Chưa ghi nhận') ?></dd></div>
                <?php if ($loc['loai'] === 'XUAT'): ?>
                    <div><dt>Kế hoạch sản xuất</dt><dd><?= lsH($record['MaKeHoach'] ?? '—') ?></dd></div>
                <?php else: ?>
                    <div><dt>Ngày hoàn thành sản xuất</dt><dd><?= lsH($record['NgayHoanThanhSanXuat'] ?? '—') ?></dd></div>
                    <div><dt>Mô tả</dt><dd><?= lsH($record['MoTa'] ?: '—') ?></dd></div>
                <?php endif; ?>
                <div><dt>Ghi chú</dt><dd><?= lsH($record['GhiChu'] ?: '—') ?></dd></div>
            </dl>
        </section>
        <section class="card">
            <div class="card-title"><h2>Chi tiết hàng hóa</h2></div>
            <?php if ($details): ?>
                <div class="table-wrap"><table>
                    <thead><tr><th>Mã hàng</th><th>Tên hàng</th><th>Số lượng yêu cầu</th><th>Đơn vị</th><th>Kho</th></tr></thead>
                    <tbody>
                    <?php foreach ($details as $row): ?>
                        <tr>
                            <td><?= lsH($row['MaHang'] ?? '—') ?></td>
                            <td><?= lsH($row['TenHang'] ?? '—') ?></td>
                            <td><?= lsH(TruyVan::soLuong($row['SoLuong'])) ?></td>
                            <td><?= lsH($row['DonViTinh'] ?? '—') ?></td>
                            <td><?= lsH($row['TenKho'] ?? 'Chưa ghi nhận') ?></td>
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
