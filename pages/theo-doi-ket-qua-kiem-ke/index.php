<?php
require_once __DIR__ . '/../../class/common/pagination.php';
if (!defined('KIEN_TRANG_QLK')) {
    $thamSo = $_GET;
    $thamSo['tab'] = 'kiem-ke';
    header('Location: ../bao-cao-ton-kho/index.php?' . http_build_query($thamSo));
    exit;
}
require_once __DIR__ . '/../lap-phieu-kiem-ke/bootstrap.php';
require_once __DIR__ . '/../../class/tranTrungKien/theoDoiKetQuaKiemKe/clsTheoDoiKetQuaKiemKe.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$maNguoiDung = (string) (
    $_SESSION['MaNguoiDung'] ?? $_SESSION['maNguoiDung'] ?? ''
);

if ($maNguoiDung === '' && PHP_SAPI === 'cli-server'
    && kienLocal() && getenv('KIEN_TEST_BAO_CAO') === '1') {
    $maNguoiDung = 'NVQL001';
}

if ($maNguoiDung === '') {
    http_response_code(403);
    exit('Vui lòng đăng nhập bằng tài khoản Quản lý kho.');
}

$maKho = trim((string) ($_GET['kho'] ?? ''));
$maPhieu = trim((string) ($_GET['ma'] ?? ''));
$trangThai = (string) ($_GET['trangThai'] ?? '');
$cacTrangThai = ['', 'Đã phê duyệt', 'Từ chối'];

if (!in_array($trangThai, $cacTrangThai, true)) {
    $trangThai = '';
}

try {
    $model = new clsTheoDoiKetQuaKiemKe(kienDb());
    $user = $model->quanLyKho($maNguoiDung);

    if (!$user) {
        http_response_code(403);
        exit('Tài khoản hiện tại chưa có quyền Quản lý kho.');
    }

    $cacKho = $model->khoPhuTrach($maNguoiDung);
    $danhSach = $model->danhSach($maNguoiDung, $maKho, $trangThai);

    $phieu = null;
    $chiTiet = [];
    $giaiTrinhChung = [];

    if ($maPhieu !== '') {
        $phieu = $model->phieu($maNguoiDung, $maPhieu);

        if ($phieu) {
            $chiTiet = $model->chiTiet($maNguoiDung, $maPhieu);
            $giaiTrinhChung = $model->giaiTrinhChung($maNguoiDung, $maPhieu);
        } else {
            http_response_code(404);
        }
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Không thể tải kết quả kiểm kê. Vui lòng kiểm tra kết nối và database.');
}

$cotSoLuong = [
    'soLuongTonHeThong' => 'Tồn đã chốt',
    'soLuongThucTe' => 'Kiểm thực tế',
    'soLuongHangLoiTieuHuy' => 'Tiêu hủy',
    'soLuongThucTeConLai' => 'Thực tế còn lại',
    'soLuongChenhLech' => 'Chênh lệch'
];

$cotGiaiTrinh = [
    'tinhTrangHangHoa' => 'Tình trạng hàng hóa',
    'lyDoChenhLech' => 'Lý do chênh lệch',
    'lyDoTieuHuy' => 'Lý do tiêu hủy',
    'hinhThucTieuHuy' => 'Hình thức tiêu hủy',
    'noiDungGiaiTrinh' => 'Giải trình'
];

$menuChung = $menuConfig['roles']['QUAN_LY_KHO']['items'] ?? [];
$urlQLK = $baseUrl . '/pages/bao-cao-ton-kho/index.php';

$mucQLK = [
    [
        'key' => 'kiem-ke',
        'label' => 'Theo dõi kết quả kiểm kê',
        'url' => $urlQLK . '?tab=kiem-ke',
        'icon' => '▤'
    ],
    [
        'key' => 'bao-cao',
        'label' => 'Báo cáo tồn kho và nhập/xuất',
        'url' => $urlQLK . '?tab=bao-cao',
        'icon' => '▤'
    ]
];

$viTriTrangChu = array_search('trang-chu', array_column($menuChung, 'key'), true);
array_splice($menuChung, $viTriTrangChu === false ? 0 : $viTriTrangChu + 1, 0, $mucQLK);

renderHeader('Theo dõi kết quả kiểm kê', $user['HoTen'], 'Quản lý kho', $baseUrl);
renderSidebar($menuChung, 'kiem-ke', 'Quản lý kho', $menuConfig['bottomItems'] ?? []);
?>

<link rel="stylesheet" href="<?= kienH($baseUrl) ?>/assets/css/phe-duyet-kiem-ke.css">

<main class="app-main">
<div class="bgd-page">
    <h1>Theo dõi kết quả kiểm kê</h1>

    <section class="bgd-card">
        <header class="bgd-card-head">
            <h2>Phiếu đã xử lý</h2>
            <span><?= count($danhSach) ?> phiếu</span>
        </header>

        <form class="bgd-filters" method="get">
            <input type="hidden" name="tab" value="kiem-ke">
            <label>Kho phụ trách
                <select name="kho">
                    <option value="">Tất cả kho phụ trách</option>
                    <?php foreach ($cacKho as $kho): ?>
                        <option value="<?= kienH($kho['MaKho']) ?>"
                            <?= $maKho === $kho['MaKho'] ? 'selected' : '' ?>>
                            <?= kienH($kho['TenKho']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>Kết quả xử lý
                <select name="trangThai">
                    <?php foreach ($cacTrangThai as $muc): ?>
                        <option value="<?= kienH($muc) ?>"
                            <?= $trangThai === $muc ? 'selected' : '' ?>>
                            <?= kienH($muc === '' ? 'Tất cả' : $muc) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <button type="submit" class="bgd-primary">Lọc phiếu</button>
        </form>

        <div class="bgd-scroll">
            <?php $phanTrang = phanTrang($danhSach, $_GET['page'] ?? null); ?>
            <table aria-label="Danh sách kết quả kiểm kê">
                <thead>
                    <tr>
                        <th>Mã phiếu</th>
                        <th>Kho</th>
                        <th>Kết quả</th>
                        <th>Người xử lý</th>
                        <th>Thời gian xử lý</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($phanTrang['duLieu'] as $dong): ?>
                    <?php
                    $link = http_build_query([
                        'tab' => 'kiem-ke',
                        'kho' => $maKho,
                        'trangThai' => $trangThai,
                        'ma' => $dong['maPhieuKiemKe']
                    ]);
                    ?>
                    <tr>
                        <td>
                            <a href="?<?= kienH($link) ?>#chi-tiet">
                                <?= kienH($dong['maPhieuKiemKe']) ?>
                            </a>
                        </td>
                        <td><?= kienH($dong['TenKho']) ?></td>
                        <td>
                            <span class="bgd-status" data-status="<?= kienH($dong['trangThai']) ?>">
                                <?= kienH($dong['trangThai']) ?>
                            </span>
                        </td>
                        <td><?= kienH($dong['nguoiXuLy'] ?? 'Chưa ghi nhận') ?></td>
                        <td><?= kienH($dong['thoiGianXuLy'] ?? 'Chưa ghi nhận') ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$danhSach): ?>
                    <tr><td colspan="5" class="bgd-empty">
                        <?= $cacKho
                            ? 'Chưa có phiếu đã xử lý phù hợp với bộ lọc.'
                            : 'Tài khoản này chưa được phân công quản lý kho nào.' ?>
                    </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php hienThiPhanTrang($phanTrang, $_GET); ?>
    </section>

    <?php if ($maPhieu !== '' && !$phieu): ?>
        <p class="bgd-message bgd-error" role="alert">
            Không tìm thấy phiếu đã xử lý trong kho bạn phụ trách.
        </p>
    <?php endif; ?>

    <?php if ($phieu): ?>
    <section id="chi-tiet" class="bgd-card">
        <header class="bgd-card-head">
            <h2>Phiếu <?= kienH($phieu['maPhieuKiemKe']) ?></h2>
            <span class="bgd-status" data-status="<?= kienH($phieu['trangThai']) ?>">
                <?= kienH($phieu['trangThai']) ?>
            </span>
        </header>

        <div class="bgd-body">
            <dl class="bgd-meta">
                <?php foreach ([
                    'TenKho' => 'Kho kiểm kê',
                    'nguoiLap' => 'Người lập',
                    'thoiGianLap' => 'Thời gian lập',
                    'nguoiXuLy' => 'Người xử lý',
                    'thoiGianXuLy' => 'Thời gian xử lý'
                ] as $cot => $nhan): ?>
                    <div>
                        <dt><?= kienH($nhan) ?></dt>
                        <dd><?= kienH($phieu[$cot] ?? 'Chưa ghi nhận') ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>

            <?php if ($phieu['trangThai'] === 'Từ chối'): ?>
                <p class="bgd-message bgd-error">
                    <strong>Lý do từ chối</strong><br>
                    <?= kienH($phieu['lyDoTuChoi'] ?? 'Chưa ghi nhận lý do.') ?>
                </p>
            <?php endif; ?>

            <h3>Kết quả theo hàng hóa</h3>
            <div class="bgd-scroll bgd-items">
                <?php $phanTrangHang = phanTrang($chiTiet, $_GET['pageHang'] ?? null); ?>
                <table aria-label="Chi tiết kết quả kiểm kê">
                    <thead>
                        <tr>
                            <th>Hàng hóa</th>
                            <?php foreach ($cotSoLuong as $nhan): ?>
                                <th class="bgd-number"><?= kienH($nhan) ?></th>
                            <?php endforeach; ?>
                            <th class="bgd-number">Tồn sau điều chỉnh</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($phanTrangHang['duLieu'] as $hang): ?>
                        <tr>
                            <td>
                                <strong><?= kienH($hang['TenHang']) ?></strong>
                                <small><?= kienH($hang['maBienThe']) ?></small>
                            </td>

                            <?php foreach ($cotSoLuong as $cot => $nhan): ?>
                                <td class="bgd-number"><?= kienH($hang[$cot] ?? '—') ?></td>
                            <?php endforeach; ?>

                            <td class="bgd-number">
                                <?php if ($phieu['trangThai'] === 'Từ chối'): ?>
                                    Không điều chỉnh
                                <?php elseif ($hang['tonSauDieuChinh'] === null): ?>
                                    Chưa có lịch sử
                                <?php else: ?>
                                    <strong><?= kienH($hang['tonSauDieuChinh']) ?></strong>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="7">
                                <details>
                                    <summary>Tình trạng và giải trình · <?= kienH($hang['maBienThe']) ?></summary>
                                    <dl class="bgd-meta bgd-notes">
                                        <?php foreach ($cotGiaiTrinh as $cot => $nhan): ?>
                                            <div>
                                                <dt><?= kienH($nhan) ?></dt>
                                                <dd><?= kienH($hang[$cot] ?? '—') ?></dd>
                                            </div>
                                        <?php endforeach; ?>
                                    </dl>
                                </details>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (!$chiTiet): ?>
                        <tr><td colspan="7" class="bgd-empty">Phiếu chưa có dòng hàng hóa.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php hienThiPhanTrang($phanTrangHang, $_GET, 'pageHang'); ?>

            <?php foreach ($giaiTrinhChung as $bienBan): ?>
                <?php if (trim((string) $bienBan['noiDungGiaiTrinh']) !== ''): ?>
                    <h3>Giải trình chung</h3>
                    <p><?= kienH($bienBan['noiDungGiaiTrinh']) ?></p>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>
</main>

<?php renderFooter(); ?>