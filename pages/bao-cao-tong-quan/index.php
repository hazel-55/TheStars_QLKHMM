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

$id = kienRequireSession('BGD');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = kienDb();
    $actor = kienConfirmUser((new clsPheDuyetPhieuKiemKe($db))->giamDoc($id));
    $model = new clsBaoCaoTongQuan($db);
    $khos = $model->kho();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Không thể tải dữ liệu báo cáo. Vui lòng thử lại.');
}
$values = ['kho'=>'', 'hang'=>'', 'nhom'=>'', 'tu'=>date('Y-m-01'), 'den'=>date('Y-m-d')];
$error = '';
$warehouses = $totals = $missingStock = $rows = [];
try {
    foreach ($values as $key => $default) {
        $input = $_GET[$key] ?? $default;
        if (!is_string($input) || !mb_check_encoding($input, 'UTF-8')) {
            throw new InvalidArgumentException('Bộ lọc không hợp lệ.');
        }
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
        $totals[$unit] ??= ['ton'=>null,'nhap'=>0,'xuat'=>0,'dieuChinh'=>0];
        foreach ($totals[$unit] as $col => $previous) {
            if ($row[$col] !== null) $totals[$unit][$col] = ($previous ?? 0) + (int)$row[$col];
        }
        $missingStock[$unit] = ($missingStock[$unit] ?? 0) + (int)$row['soDongThieuTon'];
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
kienRenderLayout($title, $actor['HoTen'], 'BGD', 'bao-cao-tong-quan', $menuConfig);
?>
<link rel="stylesheet" href="<?=kienH($baseUrl)?>/assets/css/bao-cao-ton-kho.css?v=<?=filemtime(__DIR__ . '/../../assets/css/bao-cao-ton-kho.css')?>">
<main class="app-main"><div class="bc-kho bc-tong-quan">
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
<p>Khoảng ngày áp dụng cho thực nhập, thực xuất và điều chỉnh kiểm kê. Tồn kho và sức chứa được lấy tại thời điểm xem. Điều chỉnh kiểm kê = tồn sau duyệt − tồn trước duyệt.</p>
<?php if (!$totals): ?><p>Kho chưa có dữ liệu hàng hóa.</p><?php else: ?>
<div class="bc-scroll"><table><thead><tr><th>Đơn vị</th><th class="num">Tồn hiện tại</th><th class="num">Thực nhập</th><th class="num">Thực xuất</th><th class="num">Điều chỉnh kiểm kê</th></tr></thead><tbody>
<?php foreach ($totals as $unit=>$summary): ?><tr><th><?=kienH($unit)?></th>
<?php foreach ($summary as $col=>$qty): ?><td class="num"><?=$qty === null ? 'Chưa có số tồn' : number_format($qty, 0, ',', '.')?>
<?php if ($col === 'ton' && $qty !== null && $missingStock[$unit] > 0): ?><small>Thiếu tồn của <?=$missingStock[$unit]?> dòng</small><?php endif ?></td><?php endforeach ?>
</tr><?php endforeach ?>
</tbody></table></div><?php endif ?></section>
<section><h2>Mức sử dụng sức chứa toàn kho</h2><div class="bc-scroll"><table><thead><tr><th>Kho</th><th>Sức chứa</th><th>Mức sử dụng</th></tr></thead><tbody>
<?php foreach ($warehouses as $w): ?><tr><th><?=kienH($w['TenKho'])?><small><?=kienH($w['MaKho'])?></small></th>
<td><?=$w['SucChua']===null?'Chưa khai báo':kienH(trim(tongQuanSo($w['SucChua']).' '.($w['donViSucChua'] ?? '')))?></td>
<td><?=$w['phanTram']===null?'Chưa có sức chứa hợp lệ':tongQuanSo($w['phanTram'],2).'%'?></td></tr><?php endforeach ?>
</tbody></table></div></section>
<?php if ($totals): ?>
<?php $phanTrang = phanTrang(array_filter($rows, static fn ($r) => $r['MaHang'] !== null), $_GET['page'] ?? null); ?>
<section><h2>Phân bố hàng hóa theo kho</h2><div class="bc-scroll<?=$phanTrang['tongTrang'] > 1 ? ' bc-paged' : ''?>"><table><thead><tr><th>Kho</th><th>Hàng hóa</th><th>Nhóm</th><th>Đơn vị</th><th class="num">Tồn hiện tại</th></tr></thead><tbody>
<?php foreach ($phanTrang['duLieu'] as $r): ?><tr><td><?=kienH($r['TenKho'])?><small><?=kienH($r['MaKho'])?></small></td><th><?=kienH($r['TenHang'])?><small><?=kienH($r['MaHang'])?></small></th><td><?=kienH($r['nhom'])?></td><td><?=kienH($r['DonViTinh'])?></td><td class="num"><?=$r['ton'] === null ? 'Chưa có số tồn' : number_format((int)$r['ton'], 0, ',', '.')?>
<?php if ($r['ton'] !== null && $r['soDongThieuTon'] > 0): ?><small>Thiếu tồn của <?=(int)$r['soDongThieuTon']?> dòng</small><?php endif ?></td></tr><?php endforeach ?>
</tbody></table></div>
<?php hienThiPhanTrang($phanTrang, $_GET, viTri: 'kien-phan-trang'); ?>
</section><?php endif; endif ?>
</div></main><?php renderFooter(); ?>
