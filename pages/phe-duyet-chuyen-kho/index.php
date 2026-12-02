<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/phanDaiDuong/clsPheDuyetChuyenKho.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

function pdckH($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$userId = $_SESSION['MaNguoiDung'] ?? $_SESSION['maNguoiDung'] ?? '';
if (strpos((string) $userId, 'BGD') !== 0) {
    $userId = ''; // Phiên không phải Ban Giám đốc: bỏ qua để dùng chế độ thử (BGD001).
}
$demo = $userId === '' && empty($_SESSION['daDangNhap'])
    && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

$labels = [
    'CHO_PHE_DUYET' => 'Chờ phê duyệt',
    'DA_DUYET' => 'Đã duyệt',
    'TU_CHOI' => 'Từ chối',
];
$trangThai = $_GET['trangThai'] ?? '';
$trangThai = is_string($trangThai) && isset($labels[$trangThai]) ? $trangThai : 'CHO_PHE_DUYET';
$id = is_string($_GET['id'] ?? null) ? trim($_GET['id']) : '';
$error = '';
$phieu = false;
$hangHoa = [];
$list = [];
$lyDo = '';
$user = false;
$flash = '';
try {
    $user = PheDuyetChuyenKho::nguoiDuyet($conn, $demo ? 'BGD001' : (is_string($userId) ? $userId : ''));
    if (!$user) {
        http_response_code(403);
        $error = 'Chức năng này dành cho Ban Giám đốc.';
    } else {
        $_SESSION['pdck_csrf'] ??= bin2hex(random_bytes(32));
        $flash = $_SESSION['pdck_flash'] ?? '';
        unset($_SESSION['pdck_flash']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $lyDo = is_string($_POST['lyDoTuChoi'] ?? null) ? trim($_POST['lyDoTuChoi']) : '';
            try {
                if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['pdck_csrf'], $_POST['csrf'])) {
                    throw new DomainException('Phiên thao tác hết hạn. Tải lại trang và thử lại.');
                }
                $ketQua = is_string($_POST['ketQua'] ?? null) ? $_POST['ketQua'] : '';
                PheDuyetChuyenKho::xuLy($conn, $id, $user['MaNguoiDung'], $ketQua, $lyDo);
                $_SESSION['pdck_flash'] = $ketQua === 'DA_DUYET'
                    ? 'Phê duyệt yêu cầu chuyển kho thành công.'
                    : 'Từ chối yêu cầu chuyển kho thành công.';
                header('Location: index.php?id=' . rawurlencode($id), true, 303);
                exit;
            } catch (DomainException $e) {
                $error = $e->getMessage();
            }
        }

        if ($id === '') {
            $list = PheDuyetChuyenKho::danhSach($conn, $trangThai);
        } else {
            $phieu = PheDuyetChuyenKho::phieu($conn, $id);
            if ($phieu) {
                $hangHoa = PheDuyetChuyenKho::hangHoa($conn, $id);
            } else {
                http_response_code(404);
                $error = $error ?: 'Không tìm thấy phiếu đã gửi phê duyệt.';
            }
        }
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    $error = $e->getCode() === 1054
        ? 'Thiếu cột thông tin phê duyệt. Hãy nhập file database/phe-duyet-chuyen-kho.sql.'
        : 'Không thể xử lý dữ liệu phê duyệt. Vui lòng thử lại.';
}

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';
// Chỉ điều chỉnh đường dẫn tại trang này; không thay đổi menu chung.
$menuConfig['baseUrl'] = '/' . basename(dirname(__DIR__, 2));
$roleConfig = $menuConfig['roles']['BGD'] ?? [
    'roleName' => 'Ban Giám đốc',
    'items' => [['key' => 'trang-chu', 'label' => 'Trang chủ', 'url' => rtrim($menuConfig['baseUrl'], '/') . '/pages/trang-chu/index.php', 'icon' => '⌂']],
];
// Thêm menu cục bộ nếu menuconfig.php chưa có mục này (không sửa menu chung, không bị trùng).
if (!in_array('phe-duyet-chuyen-kho', array_column($roleConfig['items'], 'key'), true)) {
    $roleConfig['items'][] = [
        'key' => 'phe-duyet-chuyen-kho',
        'label' => 'Phê duyệt yêu cầu chuyển kho',
        'url' => rtrim($menuConfig['baseUrl'], '/') . '/pages/phe-duyet-chuyen-kho/index.php',
        'icon' => '⇄'
    ];
}
$baseUrl = $menuConfig['baseUrl'];
$title = 'Phê duyệt phiếu yêu cầu chuyển kho';
$roleName = $roleConfig['roleName'];
renderHeader($title, $user['HoTen'] ?? 'Ban Giám đốc', $roleName . ($demo ? ' (demo)' : ''), $baseUrl);
renderSidebar($roleConfig['items'], 'phe-duyet-chuyen-kho', $roleName, $menuConfig['bottomItems'] ?? []);
?>
<link rel="stylesheet" href="<?= pdckH($baseUrl) ?>/assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= pdckH($baseUrl) ?>/assets/css/phe-duyet-chuyen-kho.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/phe-duyet-chuyen-kho.css') ?>">
<main class="app-main">
    <div class="ck-page pdck-page">
        <div class="heading">
            <h1><?= pdckH($title) ?></h1>
            <?php if ($id !== ''): ?>
                <a class="button" href="index.php">← Danh sách phiếu</a>
            <?php endif; ?>
        </div>

        <?php if ($flash): ?><p class="notice success" role="status"><?= pdckH($flash) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="notice error" role="alert"><?= pdckH($error) ?></p><?php endif; ?>

        <?php if ($user && $id === '' && !$error): ?>
            <nav class="pdck-tabs" aria-label="Trạng thái phiếu">
                <?php foreach ($labels as $key => $label): ?>
                    <a class="button <?= $key === $trangThai ? 'primary' : '' ?>"
                       <?= $key === $trangThai ? 'aria-current="page"' : '' ?>
                       href="?trangThai=<?= pdckH($key) ?>"><?= pdckH($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <section class="card">
                <div class="card-title"><h2><?= pdckH($labels[$trangThai]) ?> (<?= count($list) ?>)</h2></div>
                <?php if ($list): ?>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Mã phiếu</th><th>Kho xuất → Kho nhập</th><th>Người lập</th><th>Ngày gửi</th><th>Chi tiết</th></tr></thead>
                            <tbody>
                                <?php foreach ($list as $row): ?>
                                    <tr>
                                        <td><?= pdckH($row['maYeuCau']) ?></td>
                                        <td><?= pdckH($row['khoXuat']) ?> → <?= pdckH($row['khoNhap']) ?></td>
                                        <td><?= pdckH($row['nguoiLap']) ?></td>
                                        <td><?= pdckH($row['ngayGui']) ?></td>
                                        <td><a href="?id=<?= rawurlencode($row['maYeuCau']) ?>">Xem phiếu</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="empty">Chưa có phiếu ở trạng thái này.</p>
                <?php endif; ?>
            </section>
        <?php elseif ($user && $phieu): ?>
            <section class="card">
                <div class="card-title">
                    <h2>Phiếu <?= pdckH($phieu['maYeuCau']) ?></h2>
                    <span class="badge <?= pdckH($phieu['trangThai']) ?>"><?= pdckH($labels[$phieu['trangThai']]) ?></span>
                </div>
                <dl class="pdck-info">
                    <div><dt>Kho xuất</dt><dd><?= pdckH($phieu['khoXuat']) ?></dd></div>
                    <div><dt>Kho nhập</dt><dd><?= pdckH($phieu['khoNhap']) ?></dd></div>
                    <div><dt>Người lập</dt><dd><?= pdckH($phieu['nguoiLap']) ?></dd></div>
                    <div><dt>Ngày gửi</dt><dd><?= pdckH($phieu['ngayGui']) ?></dd></div>
                    <div><dt>Lý do chuyển kho</dt><dd><?= pdckH($phieu['lyDoChuyen']) ?></dd></div>
                    <?php if ($phieu['ngayXuLy']): ?>
                        <div><dt>Người xử lý</dt><dd><?= pdckH($phieu['nguoiXuLy']) ?></dd></div>
                        <div><dt>Ngày xử lý</dt><dd><?= pdckH($phieu['ngayXuLy']) ?></dd></div>
                        <?php if ($phieu['trangThai'] === 'TU_CHOI'): ?>
                            <div><dt>Lý do từ chối</dt><dd><?= pdckH($phieu['lyDoTuChoi']) ?></dd></div>
                        <?php endif; ?>
                    <?php endif; ?>
                </dl>
            </section>
            <section class="card">
                <div class="card-title"><h2>Chi tiết hàng hóa</h2></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Mã biến thể</th><th>Hàng hóa</th><th>Màu / Cỡ</th><th>Số lượng chuyển</th><th>Ghi chú</th></tr></thead>
                        <tbody>
                            <?php foreach ($hangHoa as $row): ?>
                                <tr>
                                    <td><?= pdckH($row['maBienThe']) ?></td>
                                    <td><?= pdckH($row['TenHang']) ?></td>
                                    <td><?= pdckH($row['mauSac']) ?> / <?= pdckH($row['kichThuoc']) ?></td>
                                    <td><?= pdckH(TruyVan::soLuong($row['soLuongChuyen'])) ?> <?= pdckH($row['DonViTinh']) ?></td>
                                    <td><?= pdckH($row['ghiChu']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (!$hangHoa): ?><p class="empty">Phiếu chưa có dòng hàng.</p><?php endif; ?>
            </section>
            <?php if ($phieu['trangThai'] === 'CHO_PHE_DUYET'): ?>
                <section class="card">
                    <div class="card-title"><h2>Xử lý phiếu</h2></div>
                    <div class="pdck-actions">
                        <form method="post" id="pdck-approve">
                            <input type="hidden" name="csrf" value="<?= pdckH($_SESSION['pdck_csrf']) ?>">
                            <input type="hidden" name="ketQua" value="DA_DUYET">
                            <button type="submit" class="primary">Phê duyệt</button>
                        </form>
                        <details <?= $error && ($_POST['ketQua'] ?? '') === 'TU_CHOI' ? 'open' : '' ?>>
                            <summary>Từ chối</summary>
                            <form method="post">
                                <input type="hidden" name="csrf" value="<?= pdckH($_SESSION['pdck_csrf']) ?>">
                                <input type="hidden" name="ketQua" value="TU_CHOI">
                                <label for="pdck-reason">Lý do từ chối</label>
                                <textarea id="pdck-reason" name="lyDoTuChoi" rows="3" maxlength="500" required><?= pdckH($lyDo) ?></textarea>
                                <button type="submit" class="danger">Xác nhận từ chối</button>
                            </form>
                        </details>
                    </div>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>
<script src="<?= pdckH($baseUrl) ?>/assets/js/phe-duyet-chuyen-kho.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/phe-duyet-chuyen-kho.js') ?>" defer></script>
<?php renderFooter(); ?>