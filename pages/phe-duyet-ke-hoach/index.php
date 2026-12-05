<?php
require_once __DIR__ . '/../../class/common/pagination.php';
require_once __DIR__.'/_init.php';
$q=pdGet('q');$tu=pdGet('tu');$den=pdGet('den');$tp=pdGet('tp');$rows=[];$error='';
try {$rows=$pd->danhSach($q,$tu,$den,$tp);} catch (InvalidArgumentException $e) {$error=$e->getMessage();} catch(Throwable $e){error_log($e->getMessage());$error='Không thể tải danh sách.';}
pdMoTrang('Phê duyệt kế hoạch sản xuất');
?>
<h1>Phê duyệt kế hoạch sản xuất</h1>
<p class="ntp-muted">Danh sách kế hoạch đang chờ Ban Giám đốc phê duyệt.</p>
<section class="ntp-card">
<?php if($error): ?><div class="ntp-alert error"><?=khHtml($error)?></div><?php endif; ?>
<form method="get" class="ntp-filters">
<input name="q" placeholder="Mã kế hoạch" value="<?=khHtml($q)?>">
<input name="tp" placeholder="Tên thành phẩm" value="<?=khHtml($tp)?>">
<label>Từ ngày lập <input type="date" name="tu" value="<?=khHtml($tu)?>"></label>
<label>Đến ngày lập <input type="date" name="den" value="<?=khHtml($den)?>"></label>
<button class="ntp-btn primary">Tìm kiếm</button><a class="ntp-btn" href="index.php">Bỏ lọc</a>
</form>
<p><?=count($rows)?> kế hoạch chờ phê duyệt</p>
<div class="ntp-table-scroll"><?php $phanTrang = phanTrang($rows, $_GET['page'] ?? null); ?>
<table class="ntp-table"><thead><tr><th>Mã kế hoạch</th><th>Xưởng</th><th>Thành phẩm</th><th>Số lượng</th><th>Ngày lập</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($phanTrang['duLieu'] as $r): ?><tr>
<?php foreach(['MaKeHoach','TenXuong','TenThanhPham','SoLuongThanhPham','NgayLap'] as $k): ?><td><?=khHtml($r[$k]??'—')?></td><?php endforeach; ?>
<td><span class="ntp-status waiting">Chờ phê duyệt</span></td><td><a class="ntp-btn small" href="chi-tiet.php?id=<?=rawurlencode($r['MaKeHoach'])?>">Xem / Xử lý</a></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="7">Không có kế hoạch phù hợp.</td></tr><?php endif; ?>
</tbody></table></div>
<?php hienThiPhanTrang($phanTrang, $_GET); ?></section>
<?php pdDongTrang(); ?>
