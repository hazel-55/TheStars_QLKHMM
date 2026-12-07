<?php
require_once __DIR__ . '/../../class/common/pagination.php';
define('KIEN_TRANG_QLK', true);
if (($_GET['tab'] ?? '') === 'kiem-ke') {
    require __DIR__ . '/../theo-doi-ket-qua-kiem-ke/index.php';
    return;
}
require_once __DIR__ . '/../lap-phieu-kiem-ke/bootstrap.php';
require_once __DIR__ . '/../../class/tranTrungKien/baoCaoTonKho/clsBaoCaoTonKho.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$id = (string) ($_SESSION['MaNguoiDung'] ?? $_SESSION['maNguoiDung'] ?? '');
// Chế độ đọc thử chỉ bật cho máy chủ PHP cục bộ do người dùng khởi chạy.
if ($id === '' && PHP_SAPI === 'cli-server' && kienLocal() && getenv('KIEN_TEST_BAO_CAO') === '1') {
    $id = 'NVQL001';
}
if ($id === '') {
    http_response_code(403);
    exit('Vui lòng đăng nhập bằng tài khoản Quản lý kho.');
}

function thamSoBaoCao(string $ten, string $macDinh = ''): string
{
    $value = $_GET[$ten] ?? $macDinh;
    return is_string($value) ? trim($value) : $macDinh;
}

function ngayBaoCao(string $text): ?DateTimeImmutable
{
    $ngay = DateTimeImmutable::createFromFormat('!Y-m-d', $text);
    return $ngay && $ngay->format('Y-m-d') === $text && $text >= '1000-01-01' && $text < '9999-12-31' ? $ngay : null;
}

function soBaoCao($so): string
{
    if ($so === null) return 'Chưa có số tồn';
    $parts = explode('.', (string) $so, 2);
    $nguyen = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $parts[0]);
    $le = rtrim($parts[1] ?? '', '0');
    return $nguyen . ($le === '' ? '' : ',' . $le);
}

$homNay = new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh'));
$tu = thamSoBaoCao('tu', $homNay->format('Y-m-01'));
$den = thamSoBaoCao('den', $homNay->format('Y-m-d'));
$kho = thamSoBaoCao('kho');
$hang = thamSoBaoCao('hang');
$nhom = thamSoBaoCao('nhom');
$dau = ngayBaoCao($tu);
$cuoi = ngayBaoCao($den);
$loi = '';
$rows = [];

try {
    $model = new clsBaoCaoTonKho(kienDb());
    $user = $model->nguoiQuanLy($id);
    if (!$user) {
        http_response_code(403);
        exit('Chức năng này dành cho Quản lý kho đang hoạt động.');
    }
    $khoList = $model->khoPhuTrach($id);
    if ($kho !== '' && !in_array($kho, array_column($khoList, 'MaKho'), true)) {
        http_response_code(403);
        exit('Kho này nằm ngoài phạm vi phụ trách.');
    }
    if (!$dau || !$cuoi || $dau > $cuoi) {
        $loi = 'Chọn khoảng ngày hợp lệ, từ ngày phải trước hoặc bằng đến ngày.';
    } elseif ($khoList) {
        $rows = $model->baoCao($id, $kho, $hang, $nhom, $tu, $cuoi->modify('+1 day')->format('Y-m-d'));
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Không tải được báo cáo. Kiểm tra kết nối và các bảng SQL bổ sung của nhóm.');
}

$tong = [];
$coNhapXuat = false;
foreach ($rows as $row) {
    $tong[$row['DonViTinh']] = $row;
    $coNhapXuat = $coNhapXuat || $row['soDongNhapXuat'] > 0;
}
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

renderHeader('Báo cáo tồn kho và nhập/xuất', $user['HoTen'], 'Quản lý kho', $baseUrl);
renderSidebar($menuChung, 'bao-cao', 'Quản lý kho', $menuConfig['bottomItems'] ?? []);
?>
<link rel="stylesheet" href="<?=kienH($baseUrl)?>/assets/css/bao-cao-ton-kho.css">
<main class="app-main"><div class="bc-kho">
<h1>Báo cáo tồn kho và nhập/xuất</h1>
<form method="get">
    <label>Kho phụ trách<select name="kho"><option value="">Tất cả kho phụ trách</option>
    <?php foreach ($khoList as $item): ?>
        <option value="<?=kienH($item['MaKho'])?>" <?=$kho === $item['MaKho'] ? 'selected' : ''?>><?=kienH($item['TenKho'].' · '.$item['MaKho'])?></option>
    <?php endforeach ?></select></label>
    <label>Hàng hóa<input name="hang" value="<?=kienH($hang)?>" placeholder="Tên hàng, mã hàng, mã biến thể"></label>
    <label>Nhóm hàng<input name="nhom" value="<?=kienH($nhom)?>" placeholder="Tên nhóm hàng"></label>
    <label>Từ ngày<input type="date" name="tu" required value="<?=kienH($tu)?>"></label>
    <label>Đến ngày<input type="date" name="den" required value="<?=kienH($den)?>"></label>
    <button>Xem báo cáo</button>
</form>
<?php if ($loi): ?><p role="alert"><?=kienH($loi)?></p>
<?php elseif (!$khoList): ?><p>Tài khoản chưa được phân công kho.</p>
<?php elseif (!$rows): ?><p>Không có dữ liệu phù hợp với điều kiện báo cáo.</p>
<?php else: ?>
<section><h2>Tổng hợp theo đơn vị tính</h2>
<p>Tồn hiện tại lấy từ sổ tồn kho. Nhập, xuất và điều chỉnh là phát sinh đã ghi sổ từ <?=kienH($dau->format('d/m/Y'))?> đến <?=kienH($cuoi->format('d/m/Y'))?>.</p>
<?php if (!$coNhapXuat): ?><p class="bc-note">Chưa ghi nhận giao dịch thực nhập hoặc thực xuất trong phạm vi đã chọn.</p><?php endif ?>
<div class="bc-scroll"><table><thead><tr><th>Đơn vị</th><th>Tồn hiện tại</th><th>Thực nhập</th><th>Thực xuất</th><th>Điều chỉnh kiểm kê</th></tr></thead>
<tbody><?php foreach ($tong as $unit => $r): ?><tr><th><?=kienH($unit)?></th>
<?php foreach (['tongTon','tongNhap','tongXuat','tongDieuChinh'] as $col): ?><td class="num"><?=kienH(soBaoCao($r[$col]))?></td><?php endforeach ?>
</tr><?php endforeach ?></tbody></table></div></section>
<section><h2>Chi tiết theo kho và biến thể</h2>
<div class="bc-scroll"><?php $phanTrang = phanTrang($rows, $_GET['page'] ?? null); ?>
<table><thead><tr><th>Kho</th><th>Hàng hóa</th><th>Nhóm</th><th>Đơn vị</th><th>Tồn hiện tại</th><th>Thực nhập</th><th>Thực xuất</th><th>Điều chỉnh</th></tr></thead>
<tbody><?php foreach ($phanTrang['duLieu'] as $r): ?><tr>
<td><?=kienH($r['TenKho'])?><small><?=kienH($r['MaKho'])?></small></td>
<td><strong><?=kienH($r['TenHang'])?></strong><small><?=kienH(implode(' · ', [$r['MaHang'],$r['maBienThe'],$r['mauSac'],$r['kichThuoc']]))?></small></td>
<td><?=kienH($r['nhomHang'])?></td><td><?=kienH($r['DonViTinh'])?></td>
<?php foreach (['ton','nhap','xuat','dieuChinh'] as $col): ?><td class="num"><?=kienH(soBaoCao($r[$col]))?></td><?php endforeach ?>
</tr><?php endforeach ?></tbody></table></div>
<?php hienThiPhanTrang($phanTrang, $_GET); ?></section>
<?php endif ?>
</div></main><?php renderFooter(); ?>
