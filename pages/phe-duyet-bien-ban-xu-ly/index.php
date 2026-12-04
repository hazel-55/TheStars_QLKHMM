<?php
/** UC Phê duyệt biên bản xử lý hàng lỗi - Ban Giám đốc. */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Bắt buộc đăng nhập (không dùng tài khoản thử): chưa đăng nhập thì về trang đăng nhập.
if (empty($_SESSION['daDangNhap'])) {
    header('Location: /' . basename(dirname(__DIR__, 2)) . '/index.php', true, 303);
    exit;
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/phanDaiDuong/clsPheDuyetBienBan.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

function pdbbH($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$userId = $_SESSION['MaNguoiDung'] ?? $_SESSION['maNguoiDung'] ?? '';

$labels = ['CHO_PHE_DUYET' => 'Chờ phê duyệt', 'DA_DUYET' => 'Đã duyệt', 'TU_CHOI' => 'Từ chối'];
$trangThai = is_string($_GET['trangThai'] ?? null) && isset($labels[$_GET['trangThai']]) ? $_GET['trangThai'] : 'CHO_PHE_DUYET';
$id = is_string($_GET['id'] ?? null) ? trim($_GET['id']) : '';
$error = '';
$flash = '';
$user = false;
$list = [];
$bb = false;
$hangHoa = [];
$lyDo = '';

try {
    $user = PheDuyetBienBan::nguoiDuyet($conn, (string) $userId);
    if (!$user) {
        http_response_code(403);
        $error = 'Chức năng này dành cho Ban Giám đốc.';
    } else {
        $_SESSION['pdbb_csrf'] ??= bin2hex(random_bytes(32));
        $flash = $_SESSION['pdbb_flash'] ?? '';
        unset($_SESSION['pdbb_flash']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $lyDo = is_string($_POST['lyDoTuChoi'] ?? null) ? trim($_POST['lyDoTuChoi']) : '';
            try {
                if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['pdbb_csrf'], $_POST['csrf'])) {
                    throw new DomainException('Phiên thao tác hết hạn. Tải lại trang và thử lại.');
                }
                $ketQua = is_string($_POST['ketQua'] ?? null) ? $_POST['ketQua'] : '';
                PheDuyetBienBan::xuLy($conn, $id, $user['MaNguoiDung'], $ketQua, $lyDo);
                $_SESSION['pdbb_flash'] = $ketQua === 'DA_DUYET'
                    ? 'Phê duyệt biên bản xử lý hàng lỗi thành công.'
                    : 'Từ chối biên bản xử lý hàng lỗi thành công.';
                header('Location: index.php?id=' . rawurlencode($id), true, 303);
                exit;
            } catch (DomainException $e) {
                $error = $e->getMessage();
            }
        }

        if ($id === '') {
            $list = PheDuyetBienBan::danhSach($conn, $trangThai);
        } else {
            $bb = PheDuyetBienBan::bienBan($conn, $id);
            if ($bb) {
                $hangHoa = PheDuyetBienBan::hangHoa($conn, $id);
            } else {
                http_response_code(404);
                $error = $error ?: 'Không tìm thấy biên bản đã gửi phê duyệt.';
            }
        }
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    $error = $e->getCode() === 1054
        ? 'Thiếu cột phê duyệt trong bảng bienbanhanghoantra. Hãy chạy gop-bo-sung-csdl.sql.'
        : 'Không thể cập nhật kết quả phê duyệt. Vui lòng thử lại.';
}

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';
// Chỉ điều chỉnh đường dẫn tại trang này; không thay đổi menu chung.
$menuConfig['baseUrl'] = '/' . basename(dirname(__DIR__, 2));
$roleConfig = $menuConfig['roles']['BGD'] ?? [
    'roleName' => 'Ban Giám đốc',
    'items' => [['key' => 'trang-chu', 'label' => 'Trang chủ', 'url' => rtrim($menuConfig['baseUrl'], '/') . '/pages/trang-chu/index.php', 'icon' => '⌂']],
];
// Thêm menu cục bộ nếu menuconfig.php chưa có mục này (không sửa menu chung, không bị trùng).
if (!in_array('phe-duyet-bien-ban-xu-ly', array_column($roleConfig['items'], 'key'), true)) {
    $roleConfig['items'][] = [
        'key' => 'phe-duyet-bien-ban-xu-ly',
        'label' => 'Phê duyệt biên bản xử lý hàng lỗi',
        'url' => rtrim($menuConfig['baseUrl'], '/') . '/pages/phe-duyet-bien-ban-xu-ly/index.php',
        'icon' => '✓'
    ];
}
// Đổi tên mục menu ngay tại trang này (không sửa menuconfig.php chung).
foreach ($roleConfig['items'] as &$menuItem) {
    if (($menuItem['key'] ?? '') === 'phe-duyet-bien-ban-xu-ly') {
        $menuItem['label'] = 'Phê duyệt biên bản xử lý hàng lỗi';
    }
}
unset($menuItem);
$baseUrl = $menuConfig['baseUrl'];
$title = 'Phê duyệt biên bản xử lý hàng lỗi';
renderHeader($title, $user['HoTen'] ?? 'Ban Giám đốc', $roleConfig['roleName'], $baseUrl);
renderSidebar($roleConfig['items'], 'phe-duyet-bien-ban-xu-ly', $roleConfig['roleName'], $menuConfig['bottomItems'] ?? []);
?>
<link rel="stylesheet" href="<?= pdbbH($baseUrl) ?>/assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= pdbbH($baseUrl) ?>/assets/css/phe-duyet-bien-ban.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/phe-duyet-bien-ban.css') ?>">
<main class="app-main">
    <div class="ck-page pdbb-page">
        <div class="heading">
            <h1><?= pdbbH($title) ?></h1>
            <?php if ($id !== ''): ?>
                <a class="button" href="index.php">← Danh sách biên bản</a>
            <?php endif; ?>
        </div>

        <?php if ($flash): ?><p class="notice success" role="status"><?= pdbbH($flash) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="notice error" role="alert"><?= pdbbH($error) ?></p><?php endif; ?>

        <?php if ($user && $id === ''): ?>
            <nav class="pdbb-tabs" aria-label="Trạng thái biên bản">
                <?php foreach ($labels as $key => $label): ?>
                    <a class="button <?= $key === $trangThai ? 'primary' : '' ?>"
                       <?= $key === $trangThai ? 'aria-current="page"' : '' ?>
                       href="?trangThai=<?= pdbbH($key) ?>"><?= pdbbH($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <section class="card">
                <div class="card-title"><h2><?= pdbbH($labels[$trangThai]) ?> (<?= count($list) ?>)</h2></div>
                <?php if ($list): ?>
                    <div class="pdbb-filters" id="pdbb-filters">
                        <label>Mã biên bản<input type="search" data-f="ma" placeholder="VD: BBHL260001"></label>
                        <label>Loại hàng<select data-f="loai"><option value="">Tất cả</option><option>Thành phẩm</option><option>Nguyên phụ liệu</option></select></label>
                        <label>Ngày lập<input type="date" data-f="ngay"></label>
                        <label>Người lập<select data-f="nguoi"><option value="">Tất cả</option><?php foreach (array_unique(array_filter(array_map(static fn($r) => $r['nguoiLap'] ?? $r['MaNguoiLap'], $list))) as $nl): ?><option><?= pdbbH($nl) ?></option><?php endforeach; ?></select></label>
                        <div class="pdbb-filter-actions"><button type="button" class="primary" id="pdbb-search">Tìm</button><button type="button" id="pdbb-reset">Xóa lọc</button></div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Mã biên bản</th><th>Loại hàng</th><th>Người lập</th><th>Ngày lập</th><th>Ngày gửi</th><th>Số dòng hàng</th>
                                <?php if ($trangThai !== 'CHO_PHE_DUYET'): ?><th>Người xử lý</th><th>Ngày xử lý</th><?php endif; ?><th></th></tr></thead>
                            <tbody id="pdbb-list">
                            <?php foreach ($list as $row): ?>
                                <tr data-ma="<?= pdbbH($row['MaBienBan']) ?>" data-loai="<?= pdbbH($row['loaiHang'] ?? '') ?>"
                                    data-ngay="<?= pdbbH(substr((string) $row['NgayLap'], 0, 10)) ?>" data-nguoi="<?= pdbbH($row['nguoiLap'] ?? $row['MaNguoiLap']) ?>">
                                    <td><?= pdbbH($row['MaBienBan']) ?></td>
                                    <td><?= pdbbH($row['loaiHang'] ?: '—') ?></td>
                                    <td><?= pdbbH($row['nguoiLap'] ?? $row['MaNguoiLap']) ?></td>
                                    <td><?= pdbbH($row['NgayLap'] ?? '—') ?></td>
                                    <td><?= pdbbH($row['NgayGui'] ?? '—') ?></td>
                                    <td><?= pdbbH($row['soDong']) ?></td>
                                    <?php if ($trangThai !== 'CHO_PHE_DUYET'): ?>
                                        <td><?= pdbbH($row['nguoiXuLy'] ?? '—') ?></td>
                                        <td><?= pdbbH($row['NgayXuLy'] ?? '—') ?></td>
                                    <?php endif; ?>
                                    <td><a href="?id=<?= rawurlencode($row['MaBienBan']) ?>">Xem biên bản</a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="empty" id="pdbb-empty" hidden>Không có biên bản phù hợp.</p>
                <?php else: ?>
                    <p class="empty">Chưa có biên bản ở trạng thái này.</p>
                <?php endif; ?>
            </section>
        <?php elseif ($user && $bb): ?>
            <section class="card">
                <div class="card-title">
                    <h2>Biên bản <?= pdbbH($bb['MaBienBan']) ?></h2>
                    <span class="badge <?= pdbbH($bb['TrangThai']) ?>"><?= pdbbH($labels[$bb['TrangThai']] ?? $bb['TrangThai']) ?></span>
                </div>
                <dl class="pdbb-info">
                    <div><dt>Người lập</dt><dd><?= pdbbH($bb['nguoiLap'] ?? $bb['MaNguoiLap']) ?></dd></div>
                    <div><dt>Ngày lập</dt><dd><?= pdbbH($bb['NgayLap'] ?? '—') ?></dd></div>
                    <div><dt>Ngày gửi</dt><dd><?= pdbbH($bb['NgayGui'] ?? '—') ?></dd></div>
                    <div><dt>Ghi chú</dt><dd><?= pdbbH($bb['GhiChu'] ?: '—') ?></dd></div>
                    <?php if ($bb['NgayXuLy']): ?>
                        <div><dt>Người xử lý</dt><dd><?= pdbbH($bb['nguoiXuLy'] ?? $bb['MaNguoiXuLy']) ?></dd></div>
                        <div><dt>Ngày xử lý</dt><dd><?= pdbbH($bb['NgayXuLy']) ?></dd></div>
                        <?php if ($bb['TrangThai'] === 'TU_CHOI'): ?>
                            <div><dt>Lý do từ chối</dt><dd><?= pdbbH($bb['LyDoTuChoi']) ?></dd></div>
                        <?php endif; ?>
                    <?php endif; ?>
                </dl>
            </section>
            <section class="card">
                <div class="card-title"><h2>Hàng hóa đề xuất xử lý</h2></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Hàng hóa / Biến thể</th><th>Danh mục</th><th>Kho / Vị trí</th><th class="num">Tồn hiện tại</th><th>Tình trạng</th><th>Kết quả kiểm định</th><th class="num">Số lượng xử lý</th><th>Phương án</th><th>Lý do</th><th>Ghi chú</th></tr></thead>
                        <tbody>
                        <?php foreach ($hangHoa as $row): ?>
                            <tr>
                                <td><b><?= pdbbH($row['MaHang']) ?> · <?= pdbbH($row['TenHang']) ?></b><br>
                                    <?= pdbbH($row['MaBienThe'] ?? '') ?><?= $row['mauSac'] ? ' · ' . pdbbH($row['mauSac']) . ' / ' . pdbbH($row['kichThuoc']) : '' ?></td>
                                <td><?= pdbbH($row['DanhMuc'] ?? '—') ?></td>
                                <td><?= pdbbH($row['TenKho'] ?? $row['MaKho'] ?? '—') ?><br><small><?= pdbbH($row['ViTri'] ?? 'Chưa có vị trí') ?></small></td>
                                <td class="num"><?= pdbbH(TruyVan::soLuong($row['tonHienTai'] ?? null)) ?></td>
                                <td><?= pdbbH($row['TinhTrang'] ?? 'Chưa ghi nhận') ?></td>
                                <td><?= pdbbH($row['KetQuaKD'] ?? 'Chưa có kết quả') ?></td>
                                <td class="num"><?= pdbbH(TruyVan::soLuong($row['SoLuong'])) ?> <?= pdbbH($row['DonViTinh']) ?></td>
                                <td><?= pdbbH(PheDuyetBienBan::PHUONG_AN[$row['PhuongAn']] ?? $row['PhuongAn'] ?? '—') ?></td>
                                <td><?= pdbbH($row['LyDoXuLy'] ?? '') ?></td>
                                <td><?= pdbbH($row['GhiChu'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (!$hangHoa): ?><p class="empty">Biên bản chưa có dòng hàng.</p><?php endif; ?>
            </section>
            <?php if ($bb['TrangThai'] === 'CHO_PHE_DUYET'): ?>
                <section class="card">
                    <div class="card-title"><h2>Xử lý biên bản</h2></div>
                    <div class="pdbb-actions">
                        <form method="post" id="pdbb-approve">
                            <input type="hidden" name="csrf" value="<?= pdbbH($_SESSION['pdbb_csrf']) ?>">
                            <input type="hidden" name="ketQua" value="DA_DUYET">
                            <button type="submit" class="primary">Phê duyệt</button>
                        </form>
                        <details <?= $error && ($_POST['ketQua'] ?? '') === 'TU_CHOI' ? 'open' : '' ?>>
                            <summary>Từ chối</summary>
                            <form method="post" id="pdbb-reject">
                                <input type="hidden" name="csrf" value="<?= pdbbH($_SESSION['pdbb_csrf']) ?>">
                                <input type="hidden" name="ketQua" value="TU_CHOI">
                                <label for="pdbb-reason">Lý do từ chối <em>*</em></label>
                                <textarea id="pdbb-reason" name="lyDoTuChoi" rows="3" maxlength="500" required><?= pdbbH($lyDo) ?></textarea>
                                <button type="submit" class="danger">Xác nhận từ chối</button>
                            </form>
                        </details>
                    </div>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>
<script>
(() => {
    const box = document.getElementById('pdbb-filters'), list = document.getElementById('pdbb-list');
    if (!box || !list) return;
    const fields = [...box.querySelectorAll('[data-f]')], empty = document.getElementById('pdbb-empty');
    const apply = () => {
        let shown = 0;
        for (const tr of list.rows) {
            tr.hidden = !fields.every((f) => {
                const v = f.value.trim().toLocaleLowerCase('vi');
                const d = (tr.dataset[f.dataset.f] || '').toLocaleLowerCase('vi');
                return !v || (f.dataset.f === 'ma' || f.dataset.f === 'loai' ? d.includes(v) : d === v);
            });
            if (!tr.hidden) shown++;
        }
        empty.hidden = shown > 0;
    };
    box.addEventListener('input', apply);
    document.getElementById('pdbb-search').onclick = apply;
    document.getElementById('pdbb-reset').onclick = () => { fields.forEach((f) => { f.value = ''; }); apply(); };
    box.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); apply(); } });
})();
document.getElementById('pdbb-approve')?.addEventListener('submit', (e) => {
    if (!confirm('Xác nhận phê duyệt biên bản xử lý hàng lỗi này?')) e.preventDefault();
});
document.getElementById('pdbb-reject')?.addEventListener('submit', (e) => {
    if (!confirm('Xác nhận từ chối biên bản này?')) e.preventDefault();
});
</script>
<?php renderFooter(); ?>
