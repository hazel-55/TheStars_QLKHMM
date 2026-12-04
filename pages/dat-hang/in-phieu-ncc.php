<?php
require __DIR__ . '/_init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !$u || $role !== $roles['order']) {
    http_response_code(403); exit('Không có quyền truy cập.');
}
$id = $_GET['id'] ?? '';
$ncc = $_GET['ncc'] ?? '';
if (!is_string($id) || !is_string($ncc) || $id === '' || $ncc === '' || strlen($id)>20 || strlen($ncc)>20) {
    http_response_code(400); exit('Mã phiếu hoặc nhà cung cấp không hợp lệ.');
}
try {
    $p = $db->one("SELECT * FROM phieudathang WHERE MaPhieu=? AND TrangThai IN ('Chờ gửi','Đã gửi')", [$id]);
    $n = $db->one('SELECT * FROM nhacungcap WHERE MaNhaCungCap=?', [$ncc]);
    $items = $db->rows('SELECT c.*,l.TenNguyenLieu,l.DonViTinh FROM chitietdathang c LEFT JOIN nguyenlieu l USING(MaNguyenLieu) WHERE c.MaPhieu=? AND c.MaNhaCungCap=? ORDER BY c.MaNguyenLieu', [$id,$ncc]);
    if (!$p || !$n || !$items) {http_response_code(404);exit('Không tìm thấy phiếu đặt hàng cho nhà cung cấp này.');}
    $sum=$db->one('SELECT SUM(ThanhTien) AS Tong FROM chitietdathang WHERE MaPhieu=? AND MaNhaCungCap=?',[$id,$ncc]);
} catch(Throwable $ex) {error_log($ex->getMessage());http_response_code(500);exit('Không thể tải phiếu đặt hàng. Vui lòng thử lại.');}
$money=fn($v)=>number_format((float)$v,2,',','.').' đ';
header('Cache-Control: no-store');
?><!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Phiếu đặt hàng <?=$e($id)?></title><style>body{font:16px Arial,sans-serif;color:#203748;margin:35px auto;max-width:1000px;padding:15px}h1{color:#087f85}table{border-collapse:collapse;width:100%}td,th{border:1px solid #a9b6c0;padding:10px;text-align:left}th{background:#e8f2f3}.total{text-align:right;font-size:18px}button{background:#087f85;color:white;border:0;border-radius:5px;padding:12px 20px;cursor:pointer}@media print{button,.no-print{display:none}body{margin:0;padding:0}}</style></head><body>
<button onclick="window.print()">In / Lưu PDF</button><p class="no-print">Chọn Save as PDF trong hộp thoại in, sau đó gửi file qua kênh liên hệ của nhà cung cấp.</p>
<h1>PHIẾU ĐẶT HÀNG</h1><p>Mã phiếu: <strong><?=$e($id)?></strong> — Ngày lập: <?=$e($p['NgayLap'])?></p><p>Nhà cung cấp: <strong><?=$e($n['TenNhaCungCap'])?></strong> (<?=$e($ncc)?>)</p><p>Địa chỉ: <?=$e($n['DiaChi']??'')?> — Điện thoại: <?=$e($n['SoDienThoai']??'')?></p>
<table><thead><tr><th>STT</th><th>Mã nguyên liệu</th><th>Tên nguyên liệu</th><th>ĐVT</th><th>Số lượng</th><th>Đơn giá</th><th>Thành tiền</th></tr></thead><tbody><?php foreach($items as $i=>$r):?><tr><td><?=$i+1?></td><td><?=$e($r['MaNguyenLieu'])?></td><td><?=$e($r['TenNguyenLieu']??'')?></td><td><?=$e($r['DonViTinh']??'')?></td><td><?=$e($r['SoLuong'])?></td><td><?=$e($money($r['DonGia']))?></td><td><?=$e($money($r['ThanhTien']))?></td></tr><?php endforeach;?></tbody></table><p class="total">Tổng giá trị: <strong><?=$e($money($sum['Tong']))?></strong></p><p>Bộ phận Mua hàng</p></body></html>
