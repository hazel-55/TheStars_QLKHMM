<?php
require_once __DIR__ . '/../../class/common/pagination.php';
require_once __DIR__.'/_init.php';
$rows=[];$error='';try{$rows=$pd->thongBao();}catch(Throwable $e){error_log($e->getMessage());$error='Không thể tải thông báo. Kiểm tra database.';}
pdMoTrang('Thông báo kế hoạch sản xuất',true);
?>
<h1>Thông báo kết quả phê duyệt – KHSX</h1><section class="ntp-card">
<?php if($error): ?><p><?=khHtml($error)?></p><?php endif; ?>
<?php $phanTrang = phanTrang($rows, $_GET['page'] ?? null); ?>
<table class="ntp-table"><thead><tr><th>Kế hoạch</th><th>Kết quả</th><th>Lý do từ chối</th><th>Người phê duyệt</th><th>Thời gian</th></tr></thead><tbody>
<?php foreach ($phanTrang['duLieu'] as $r): ?><tr><td><a href="../ke-hoach-san-xuat/chi-tiet.php?id=<?=rawurlencode($r['MaKeHoach'])?>"><?=khHtml($r['MaKeHoach'])?></a></td><?php foreach(['KetQuaPheDuyet','LyDoTuChoi','NguoiPheDuyet','ThoiGianPheDuyet'] as $k): ?><td><?=khHtml($r[$k]??'—')?></td><?php endforeach; ?></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="5">Chưa có thông báo.</td></tr><?php endif; ?>
</tbody></table>
<?php hienThiPhanTrang($phanTrang, $_GET); ?></section><?php pdDongTrang(); ?>
