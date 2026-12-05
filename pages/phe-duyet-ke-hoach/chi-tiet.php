<?php
require_once __DIR__ . '/../../class/common/pagination.php';
require_once __DIR__.'/_init.php';
$id=khMaDuongDan($_GET['id']??'');
try {$d=$pd->chiTiet($id);$kh=$d['keHoach'];} catch(Throwable $e){khThongBao('Không thể tải kế hoạch.','error');khDiChuyen('index.php');}
$pending=in_array($kh['TrangThaiPheDuyet'],['Cho duyet','Chờ phê duyệt'],true);
$phanTrang = phanTrang($d['chiTiet'], $_GET['page'] ?? null);
pdMoTrang('Chi tiết phê duyệt');
?>
<h1>Chi tiết kế hoạch <?=khHtml($id)?></h1><a class="ntp-btn" href="index.php">← Quay lại</a>
<section class="ntp-card"><h2>Thông tin kế hoạch</h2><table class="ntp-table"><tbody>
<?php foreach(['MaKeHoach'=>'Mã kế hoạch','TenXuong'=>'Xưởng','TenThanhPham'=>'Thành phẩm','SoLuongThanhPham'=>'Số lượng','NgayLap'=>'Ngày lập','NgayBatDau'=>'Ngày bắt đầu','NgayKetThuc'=>'Ngày kết thúc','GhiChu'=>'Ghi chú','TrangThaiPheDuyet'=>'Trạng thái'] as $k=>$label): ?>
<tr><th><?=khHtml($label)?></th><td><?=khHtml($kh[$k]??'—')?></td></tr><?php endforeach; ?>
</tbody></table></section>
<section class="ntp-card"><h2>Nguyên liệu</h2><table class="ntp-table"><thead><tr><th>Mã</th><th>Tên</th><th>Đơn vị</th><th>Số lượng</th></tr></thead><tbody>
<?php foreach($phanTrang['duLieu'] as $r): ?><tr><?php foreach(['MaNguyenLieu','TenNguyenLieu','DonViTinh','SoLuongCanXuat'] as $k): ?><td><?=khHtml($r[$k]??'—')?></td><?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table>
<?php hienThiPhanTrang($phanTrang, $_GET); ?>
</section>
<?php if($pending): ?><section class="ntp-card"><h2>Kết quả phê duyệt</h2>
<form method="post" action="xu-ly.php" onsubmit="return confirm('Xác nhận phê duyệt kế hoạch?')">
<input type="hidden" name="csrf" value="<?=khHtml(khCsrf())?>"><input type="hidden" name="id" value="<?=khHtml($id)?>"><button class="ntp-btn primary" name="action" value="duyet">Phê duyệt</button></form>
<form method="post" action="xu-ly.php" style="margin-top:16px" onsubmit="return confirm('Xác nhận từ chối kế hoạch?')">
<input type="hidden" name="csrf" value="<?=khHtml(khCsrf())?>"><input type="hidden" name="id" value="<?=khHtml($id)?>">
<label for="lyDo">Lý do từ chối (bắt buộc)</label><textarea id="lyDo" name="lyDo" required maxlength="500" rows="3" style="display:block;width:100%;margin:8px 0"></textarea>
<button class="ntp-btn" name="action" value="tu_choi">Từ chối</button></form></section><?php endif; ?>
<?php pdDongTrang(); ?>
