<?php
require_once __DIR__ . '/../../class/common/pagination.php';
require_once __DIR__.'/../lap-phieu-kiem-ke/bootstrap.php';
require_once __DIR__.'/../../class/tranTrungKien/pheDuyetPhieuKiemKe/clsPheDuyetPhieuKiemKe.php';
require_once __DIR__.'/../../class/tranTrungKien/baoCaoTongQuan/clsBaoCaoTongQuan.php';

function tongQuanNgay(string $ngay): DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $ngay);
    if (!$date || $date->format('Y-m-d') !== $ngay || $ngay < '1000-01-01' || $ngay > '9999-12-30') {
        throw new InvalidArgumentException('Vui lòng nhập ngày hợp lệ.');
    }
    return $date;
}

function tongQuanSo($value, int $digits = 3): string
{
    $str = number_format((float)$value, $digits, ',', '.');
    return rtrim(rtrim($str, '0'), ',');
}

$id = $_SESSION['MaNguoiDung'] ?? $_SESSION['maNguoiDung'] ?? '';

// Chỉ dùng tài khoản thử khi chạy máy chủ PHP riêng trên laptop.
if ($id === '' && PHP_SAPI === 'cli-server'
    && ($_SERVER['SERVER_PORT'] ?? '') == 8081
    && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
    && getenv('KIEN_BGD_DEMO') === '1') {
    $id = 'BGD001';
}
if (!is_string($id) || $id === '') {
    http_response_code(403);
    exit('Vui lòng đăng nhập bằng tài khoản Ban Giám đốc.');
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = kienDb();
    $actor = (new clsPheDuyetPhieuKiemKe($db))->giamDoc($id);
    if (!$actor) {
        http_response_code(403);
        exit('Chức năng này dành cho Ban Giám đốc.');
    }
    $model = new clsBaoCaoTongQuan($db);
    $khos = $model->kho();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Không thể tải dữ liệu báo cáo. Vui lòng thử lại.');
}
$values = ['kho'=>'', 'hang'=>'', 'nhom'=>'', 'tu'=>date('Y-m-01'), 'den'=>date('Y-m-d')];
$error = '';
$warehouses = $totals = $rows = [];
try {
    foreach ($values as $key => $default) {
        $input = $_GET[$key] ?? $default;
        if (!is_string($input)) throw new InvalidArgumentException('Bộ lọc không hợp lệ.');
        $values[$key] = trim($input);
    }
    $from = tongQuanNgay($values['tu']);
    $to = tongQuanNgay($values['den']);
    if ($from > $to) throw new InvalidArgumentException('Từ ngày phải trước hoặc bằng Đến ngày.');
    if ($values['kho'] !== '' && !in_array($values['kho'], array_column($khos,'MaKho'),true)) {
        throw new InvalidArgumentException('Kho được chọn không tồn tại.');
    }
    $rows = $model->doc($values['kho'],$values['hang'],$values['nhom'],$values['tu'],$to->modify('+1 day')->format('Y-m-d'));
    foreach ($rows as $row) {
        $warehouses[$row['MaKho']] = $row;
        if ($row['MaHang'] === null) continue;
        $unit = $row['DonViTinh'];
        $totals[$unit] ??= ['ton'=>0,'nhap'=>0,'xuat'=>0,'dieuChinh'=>0];
        foreach ($totals[$unit] as $col => $previous) $totals[$unit][$col] += (int)$row[$col];
    }
    ksort($totals);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    $error = $e->getMessage();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    $error = 'Không thể tải dữ liệu báo cáo. Vui lòng thử lại.';
}
$title = 'Báo cáo thống kê tổng quan';
renderHeader($title,$actor['HoTen'],'Ban Giám đốc',$baseUrl);
renderSidebar([
    ['key' => 'home', 'label' => 'Trang chủ',
     'url' => $baseUrl . '/index.php', 'icon' => '⌂'],
    ['key' => 'duyet', 'label' => 'Phê duyệt phiếu kiểm kê',
     'url' => $baseUrl . '/pages/phe-duyet-kiem-ke/index.php', 'icon' => '▤'],
    ['key' => 'tong-quan', 'label' => 'Báo cáo thống kê tổng quan',
     'url' => $baseUrl . '/pages/bao-cao-tong-quan/index.php', 'icon' => '▤'],
], 'tong-quan', 'Ban Giám đốc');
?>
<link rel="stylesheet" href="<?=kienH($baseUrl)?>/assets/css/bao-cao-ton-kho.css">
<main class="app-main"><div class="bc-kho">
<h1><?=kienH($title)?></h1>
<form method="get">
<label>Kho<select name="kho"><option value="">Toàn bộ kho</option>
<?php foreach ($khos as $k): ?><option value="<?=kienH($k['MaKho'])?>" <?=$values['kho']===$k['MaKho']?'selected':''?>><?=kienH($k['TenKho'].' · '.$k['MaKho'])?></option><?php endforeach ?>
</select></label>
<label>Hàng hóa<input name="hang" placeholder="Tên hàng, mã hàng, mã biến thể" value="<?=kienH($values['hang'])?>"></label>
<label>Nhóm hàng<input name="nhom" value="<?=kienH($values['nhom'])?>"></label>
<label>Từ ngày<input type="date" required name="tu" value="<?=kienH($values['tu'])?>"></label>
<label>Đến ngày<input type="date" required name="den" value="<?=kienH($values['den'])?>"></label>
<button>Xem báo cáo</button>
</form>
<?php if ($error || !$rows): ?><p class="bc-note" role="status"><?=kienH($error ?: 'Không có dữ liệu để hiển thị báo cáo.')?></p>
<?php else: ?>
<section><h2>Tồn hiện tại và biến động trong kỳ</h2>
<p>Khoảng ngày áp dụng cho thực nhập, thực xuất và điều chỉnh kiểm kê. Tồn kho và sức chứa được lấy tại thời điểm xem.</p>
<?php if (!$totals): ?><p>Kho chưa có dữ liệu hàng hóa.</p><?php else: ?>
<div class="bc-scroll"><table><thead><tr><th>Đơn vị</th><th>Tồn hiện tại</th><th>Thực nhập</th><th>Thực xuất</th><th>Điều chỉnh</th></tr></thead><tbody>
<?php foreach ($totals as $unit=>$summary): ?><tr><th><?=kienH($unit)?></th><?php foreach ($summary as $qty): ?><td class="num"><?=number_format($qty, 0, ',', '.')?></td><?php endforeach ?></tr><?php endforeach ?>
</tbody></table></div><?php endif ?></section>
<section><h2>Mức sử dụng sức chứa toàn kho</h2><div class="bc-scroll"><table><thead><tr><th>Kho</th><th>Sức chứa thiết kế</th><th>Mức sử dụng</th></tr></thead><tbody>
<?php foreach ($warehouses as $w): ?><tr><th><?=kienH($w['TenKho'])?><small><?=kienH($w['MaKho'])?></small></th>
<td><?=$w['SucChua']===null?'Chưa khai báo':tongQuanSo($w['SucChua']).' '.kienH($w['donViSucChua'] ?: '(chưa có đơn vị)')?></td>
<td><?=$w['phanTram']===null?'Chưa đủ dữ liệu sức chứa hoặc quy đổi':tongQuanSo($w['phanTram'],2).'%'?></td></tr><?php endforeach ?>
</tbody></table></div></section>
<?php if ($totals): ?>
<?php $phanTrang = phanTrang(array_filter($rows, static fn ($r) => $r['MaHang'] !== null), $_GET['page'] ?? null); ?>
<section><h2>Phân bố hàng hóa theo kho</h2><div class="bc-scroll"><table><thead><tr><th>Kho</th><th>Hàng hóa</th><th>Nhóm</th><th>Đơn vị</th><th>Tồn hiện tại</th></tr></thead><tbody>
<?php foreach ($phanTrang['duLieu'] as $r): ?><tr><td><?=kienH($r['TenKho'])?><small><?=kienH($r['MaKho'])?></small></td><th><?=kienH($r['TenHang'])?><small><?=kienH($r['MaHang'])?></small></th><td><?=kienH($r['nhom'])?></td><td><?=kienH($r['DonViTinh'])?></td><td class="num"><?=number_format((int)$r['ton'], 0, ',', '.')?></td></tr><?php endforeach ?>
</tbody></table></div>
<?php hienThiPhanTrang($phanTrang, $_GET); ?>
</section><?php endif; endif ?>
</div></main><?php renderFooter(); ?>
