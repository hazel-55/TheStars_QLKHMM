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
$id = kienRequireSession('QUAN_LY_KHO');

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
    $user = kienConfirmUser($model->nguoiQuanLy($id));
    $khoList = $model->khoPhuTrach($id);
    if ($kho !== '' && !in_array($kho, array_column($khoList, 'MaKho'), true)) {
        http_response_code(403);
        exit('Kho này nằm ngoài phạm vi phụ trách.');
    }
    if (!mb_check_encoding($hang, 'UTF-8') || !mb_check_encoding($nhom, 'UTF-8')) {
        http_response_code(400);
        $loi = 'Bộ lọc không hợp lệ.';
    } elseif (!$dau || !$cuoi || $dau > $cuoi) {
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
foreach ($rows as $row) {
    $tong[$row['DonViTinh']] = $row;
}

kienRenderLayout('Báo cáo tồn kho và nhập/xuất', $user['HoTen'], 'QUAN_LY_KHO', 'bao-cao-ton-kho', $menuConfig);
?>
<link rel="stylesheet" href="<?=kienH($baseUrl)?>/assets/css/bao-cao-ton-kho.css?v=<?=filemtime(__DIR__ . '/../../assets/css/bao-cao-ton-kho.css')?>">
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
<p>Tồn hiện tại lấy từ sổ tồn kho. Nhập, xuất và điều chỉnh là phát sinh đã ghi sổ từ <?=kienH($dau->format('d/m/Y'))?> đến <?=kienH($cuoi->format('d/m/Y'))?>. Điều chỉnh kiểm kê = tồn sau duyệt − tồn trước duyệt.</p>
<div class="bc-scroll"><table><thead><tr><th>Đơn vị</th><th class="num">Tồn hiện tại</th><th class="num">Thực nhập</th><th class="num">Thực xuất</th><th class="num">Điều chỉnh kiểm kê</th></tr></thead>
<tbody><?php foreach ($tong as $unit => $r): ?><tr><th><?=kienH($unit)?></th>
<td class="num"><?=kienH(soBaoCao($r['tongTon']))?><?php if ($r['tongTon'] !== null && $r['soDongThieuTon'] > 0): ?><small>Thiếu tồn của <?=(int)$r['soDongThieuTon']?> dòng</small><?php endif ?></td>
<?php foreach (['tongNhap','tongXuat','tongDieuChinh'] as $col): ?><td class="num"><?=kienH(soBaoCao($r[$col]))?></td><?php endforeach ?>
</tr><?php endforeach ?></tbody></table></div></section>
<section><h2>Chi tiết theo kho và biến thể</h2>
<?php $phanTrang = phanTrang($rows, $_GET['page'] ?? null); ?>
<div class="bc-scroll<?=$phanTrang['tongTrang'] > 1 ? ' bc-paged' : ''?>">
<table><thead><tr><th>Kho</th><th>Hàng hóa</th><th>Nhóm</th><th>Đơn vị</th><th class="num">Tồn hiện tại</th><th class="num">Thực nhập</th><th class="num">Thực xuất</th><th class="num">Điều chỉnh kiểm kê</th></tr></thead>
<tbody><?php foreach ($phanTrang['duLieu'] as $r): ?><tr>
<td><?=kienH($r['TenKho'])?><small><?=kienH($r['MaKho'])?></small></td>
<td><strong><?=kienH($r['TenHang'])?></strong><small><?=kienH(implode(' · ', [$r['MaHang'],$r['maBienThe'],$r['mauSac'],$r['kichThuoc']]))?></small></td>
<td><?=kienH($r['nhomHang'])?></td><td><?=kienH($r['DonViTinh'])?></td>
<?php foreach (['ton','nhap','xuat','dieuChinh'] as $col): ?><td class="num"><?=kienH(soBaoCao($r[$col]))?></td><?php endforeach ?>
</tr><?php endforeach ?></tbody></table></div>
<?php hienThiPhanTrang($phanTrang, $_GET, viTri: 'kien-phan-trang'); ?></section>
<?php endif ?>
</div></main><?php renderFooter(); ?>
