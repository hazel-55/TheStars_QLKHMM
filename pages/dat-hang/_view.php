<?php
renderHeader($titles[$mode],$u['HoTen']??'Khách',$rc['roleName'],$menu['baseUrl']);renderSidebar($rc['items'],$paths[$mode],$rc['roleName'],$menu['bottomItems']??[]);
?>
<style>
.duy{color:#253c50;font-family:"Segoe UI",Arial,sans-serif;max-width:100%;padding:0}.duy *{box-sizing:border-box}.duy h1{font-size:27px;margin:0 0 10px}.duy h2{font-size:19px;margin:0 0 18px}.duy .muted{color:#728496;margin:0 0 20px}.duy section{background:#fff;border:1px solid #e0e8ee;border-radius:10px;padding:22px;margin:20px 0;overflow-x:auto}.duy input,.duy select,.duy textarea{font:inherit;color:#253c50;background:#fff;padding:10px 12px;border:1px solid #d5dfe7;border-radius:6px;max-width:100%;min-height:42px}.duy input:focus,.duy select:focus,.duy textarea:focus{outline:2px solid #87c5c8}.duy button,.duy .btn{display:inline-block;font:inherit;padding:10px 15px;border:1px solid #d5dfe7;border-radius:6px;background:#fff;color:#28536a;text-decoration:none;cursor:pointer}.duy button,.duy .primary{background:#087f85;color:#fff;border-color:#087f85}.duy button:hover,.duy .btn:hover{filter:brightness(.96)}.duy button[value=delete],.duy button[value=reject]{background:#fff;color:#a1472e;border-color:#e5b9ad}.duy button[value=draft],.duy button[name=logout]{background:#fff;color:#28536a;border-color:#d5dfe7}.duy table{width:100%;border-collapse:collapse}.duy td,.duy th{padding:15px 13px;border-bottom:1px solid #e7edf2;text-align:left;vertical-align:middle}.duy th{background:#f5f8fa;color:#718497;font-size:13px;font-weight:600}.duy tbody tr:hover{background:#f5f8fa}.duy .filters,.duy .actions,.duy .heading{display:flex;align-items:center;flex-wrap:wrap;gap:12px}.duy .heading{justify-content:space-between}.duy .filters{margin:0 0 20px}.duy .badge{display:inline-block;background:#edf3f7;border-radius:5px;padding:6px 10px;font-size:13px;white-space:nowrap}.duy .badge.good{background:#e3f3eb;color:#26734f}.duy .badge.bad{background:#fff0e9;color:#a1472e}.duy .error,.duy .success{padding:12px 16px;border-radius:7px;background:#fff0e9;color:#a1472e}.duy .success{background:#e3f3eb;color:#26734f}.duy .info{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:24px}.duy .info div{background:#f1f6f8;padding:15px;border-radius:7px;overflow-wrap:anywhere}.duy .info span{display:block;color:#718497;font-size:13px;margin-bottom:7px}.duy #duyform{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.duy label{display:flex;flex-direction:column;gap:7px;font-weight:500}.duy label:has(input[type=checkbox]){flex-direction:row;align-items:center}.duy input[type=checkbox]{min-height:0;width:18px;height:18px;accent-color:#087f85}.duy #duyform table,.duy #duyform .actions,.duy #duyform .wide,.duy #duyform p,.duy #duyform label:has(textarea){grid-column:1/-1}.duy textarea{min-height:100px;resize:vertical}.duy .empty{text-align:center;color:#728496;padding:25px}.duy .money-total{background:#edf5f6;padding:16px;border-radius:7px;text-align:right;font-size:18px}.duy .scroll{overflow-x:auto}.duy .top-actions{display:flex;justify-content:flex-end;gap:10px;align-items:center}.duy .top-actions form{margin:0}@media(max-width:800px){.duy #duyform{grid-template-columns:1fr}.duy section{padding:14px}.duy td,.duy th{padding:10px}.duy .filters>*{max-width:100%}}
</style>
<main class="app-main"><div class="duy"><div class="heading"><h1><?=$e($titles[$mode])?></h1><?php if($u && $role===$roles[$mode] && $mode!=='approve' && $screen==='list'):?><a class="btn primary" href="yeu-cau.php">+ Lập phiếu mới</a><?php endif;?></div><p class="muted"><?= $e(['plan'=>'Quản lý kế hoạch sản xuất và nhu cầu nguyên liệu.','approve'=>'Xem xét và phê duyệt kế hoạch sản xuất.','order'=>'Quản lý phiếu đặt hàng và nhà cung cấp.','receive'=>'Quản lý yêu cầu nhập thành phẩm và gửi kiểm định.'][$mode]) ?></p>
<?php if($err==='Không thể thực hiện. Vui lòng thử lại.'){
$err=match($mode){'plan'=>($_POST['action']??'')==='draft'?'Không thể lưu bản nháp. Vui lòng thử lại.':'Không thể tạo kế hoạch sản xuất. Vui lòng thử lại.','approve'=>'Không thể cập nhật kết quả phê duyệt. Vui lòng thử lại.','order'=>'Không thể lưu hoặc cập nhật phiếu đặt hàng. Vui lòng thử lại.','receive'=>'Không thể tạo phiếu yêu cầu nhập thành phẩm. Vui lòng thử lại.'};
} if($err):?><p class="error"><?=$e($err)?></p><?php endif; if(isset($_SESSION['duy_flash'])){echo '<p class="success">'.$e($_SESSION['duy_flash']).'</p>';unset($_SESSION['duy_flash']);} ?>
<?php if(!$u):?><section><form method="post"><input type="hidden" name="csrf" value="<?=$token?>"><label>Tên đăng nhập <input name="username" required></label><label>Mật khẩu <input type="password" name="password" required></label><button name="login">Đăng nhập</button></form></section>
<?php else: ?><div class="top-actions"><form method="post"><input type="hidden" name="csrf" value="<?=$token?>"><button name="logout">Đăng xuất</button></form>
<?php foreach($roles as $m=>$r)if($role===$r):?><a class="btn" href="../<?=$paths[$m]?>/index.php"><?=$e($titles[$m])?></a><?php endif; ?>
</div><?php if($role!==$roles[$mode]):?><p>Không có quyền truy cập chức năng này.</p><?php else: ?>
<?php
try{
$cfg=['plan'=>['kehoachsanxuat','MaKeHoach','TrangThaiPheDuyet'],'approve'=>['kehoachsanxuat','MaKeHoach','TrangThaiPheDuyet'],'order'=>['phieudathang','MaPhieu','TrangThai'],'receive'=>['phieuyeucaunhapthanhpham','MaPhieu','TrangThai']][$mode];[$table,$key,$state]=$cfg;
$retry=$screen==='error' && $err!=='' && $_SERVER['REQUEST_METHOD']==='POST';
$post=$retry?$_POST:[];
$val=static function($name,$fallback='')use($post){return isset($post[$name]) && is_scalar($post[$name])?(string)$post[$name]:$fallback;};
$id=$retry?$val('id'):($_GET['id']??'');
if(!is_string($id))$id='';
$row=$id!==''?$db->one("SELECT * FROM $table WHERE $key=?",[$id]):null;
if($id!==''&&!$row){echo '<p class="error">Không tìm thấy phiếu. <a href="index.php">Quay lại danh sách</a></p>';}
$filter=$_GET['q']??'';$from=$_GET['from']??'';$to=$_GET['to']??'';$product=$_GET['product']??'';
$sql="SELECT * FROM $table WHERE $key LIKE ?";$args=['%'.$filter.'%'];if($mode==='approve'){$sql.=" AND $state IN ('Cho duyet','Chờ phê duyệt')";if($from){$sql.=' AND NgayLap>=?';$args[]=$from;}if($to){$sql.=' AND NgayLap<=?';$args[]=$to;}if($product){$sql.=' AND MaHangThanhPham=?';$args[]=$product;}}$statusFilter=is_string($_GET['status']??null)?$_GET['status']:'';
$statuses=array_column($db->rows("SELECT DISTINCT $state FROM $table"),$state);
if($mode==='approve')$statuses=array_values(array_intersect($statuses,['Cho duyet','Chờ phê duyệt']));
if($statusFilter!=='' && in_array($statusFilter,$statuses,true)){$sql.=" AND $state=?";$args[]=$statusFilter;}
$list=$db->rows($sql." ORDER BY NgayLap DESC",$args);
$labels=['MaKeHoach'=>'Mã kế hoạch','MaPhieu'=>'Mã phiếu','NgayLap'=>'Ngày lập','TongGiaTri'=>'Tổng giá trị','TrangThai'=>'Trạng thái','TrangThaiPheDuyet'=>'Trạng thái phê duyệt','NgayGui'=>'Ngày gửi','MaXuong'=>'Mã xưởng','MaThanhPham'=>'Mã thành phẩm cũ','MaHangThanhPham'=>'Mã hàng thành phẩm','maKhoNhap'=>'Kho nhập','SoLuongThanhPham'=>'Số lượng thành phẩm','NgayBatDau'=>'Ngày bắt đầu','NgayKetThuc'=>'Ngày kết thúc','GhiChu'=>'Ghi chú','MaChiTiet'=>'Mã chi tiết','MaChiTietKeHoach'=>'Mã chi tiết','MaHangHoa'=>'Mã hàng hóa','MaBienThe'=>'Mã biến thể','BienThe'=>'Màu sắc / kích thước','MaNguyenLieu'=>'Mã nguyên liệu','TenNguyenLieu'=>'Tên nguyên liệu','SoLuongCanXuat'=>'Số lượng cần xuất','MaNhaCungCap'=>'Mã nhà cung cấp','TenNhaCungCap'=>'Tên nhà cung cấp','SoLuong'=>'Số lượng','DonGia'=>'Đơn giá','ThanhTien'=>'Thành tiền','MaHang'=>'Mã hàng','TenHang'=>'Tên hàng','MaCTYCNhapTP'=>'Mã chi tiết','NgayHoanThanhSanXuat'=>'Ngày hoàn thành sản xuất','MaNguoiLap'=>'Người lập','MaNguoiGui'=>'Người gửi','MaNguoiPheDuyet'=>'Người phê duyệt','NgayPheDuyet'=>'Ngày phê duyệt','LyDoTuChoi'=>'Lý do từ chối','KetQuaPheDuyet'=>'Kết quả phê duyệt','MaPheDuyet'=>'Mã phê duyệt'];
$stateText=fn($v)=>strtr((string)$v,['Cho duyet'=>'Chờ phê duyệt','Da duyet'=>'Đã duyệt','Tu choi'=>'Từ chối']);
$fmt=function($k,$v)use($stateText){if($v===null||$v==='')return '—';if(in_array($k,['TongGiaTri','DonGia','ThanhTien']))return number_format((float)$v,0,',','.').' đ';if(stripos($k,'SoLuong')===0&&is_numeric($v))return rtrim(rtrim(number_format((float)$v,3,',','.'),'0'),',');if(stripos($k,'TrangThai')===0)return $stateText($v);return (string)$v;};
?>
<?php if($screen==='list'):?><section><form class="filters" method="get" action="lich-su-ncc.php"><input name="q" placeholder="Tìm mã phiếu" value="<?=$e($filter)?>"><?php if($mode==='approve'):?><input type="date" name="from" value="<?=$e($from)?>"><input type="date" name="to" value="<?=$e($to)?>"><select name="product"><option value="">Tất cả thành phẩm</option><?php foreach($db->rows('SELECT h.MaHang AS MaHangThanhPham,h.TenHang AS TenThanhPham FROM hanghoa h JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc WHERE d.maloaihang=2 ORDER BY h.MaHang') as $p):?><option value="<?=$e($p['MaHangThanhPham'])?>" <?=$product==$p['MaHangThanhPham']?'selected':''?>><?=$e($p['TenThanhPham'])?></option><?php endforeach;?></select><?php endif;?><select name="status"><option value="">Tất cả trạng thái</option><?php foreach($statuses as $st):?><option value="<?=$e($st)?>" <?=$statusFilter===$st?'selected':''?>><?=$e($stateText($st))?></option><?php endforeach;?></select><button>Tìm kiếm</button><a class="btn" href="lich-su-ncc.php">Xóa bộ lọc</a></form><div class="scroll"><table><tr><th>Mã phiếu</th><th>Ngày lập</th><th>Trạng thái</th><th>Thao tác</th></tr><?php foreach($list as $r):?><tr><td><strong><?=$e($r[$key])?></strong></td><td><?=$e($r['NgayLap'])?></td><td><span class="badge <?=in_array($stateText($r[$state]),['Đã duyệt','Đã gửi'])?'good':($stateText($r[$state])==='Từ chối'?'bad':'')?>"><?=$e($stateText($r[$state]))?></span></td><td><a class="btn" href="chi-tiet.php?id=<?=urlencode($r[$key])?>">Xem chi tiết →</a></td></tr><?php endforeach;?><?php if(!$list):?><tr><td colspan="4" class="empty">Không tìm thấy phiếu phù hợp.</td></tr><?php endif;?></table></div></section><?php endif;?>
<?php if($row):?><section><h2>Chi tiết <?=$e($id)?></h2><div class="info"><?php foreach($row as $k=>$v):?><div><span><?=$e($labels[$k]??$k)?></span><strong><?=$e($fmt($k,$v))?></strong></div><?php endforeach;?></div><?php $ds=match($mode){'plan','approve'=>$db->rows('SELECT c.*,h.TenHang AS TenNguyenLieu,CONCAT_WS(\' / \',b.mauSac,b.kichThuoc) AS BienThe FROM chitietkehoachsanxuat c JOIN hanghoa h ON h.MaHang=c.MaHangHoa LEFT JOIN bienthehanghoa b ON b.maBienThe=c.MaBienThe WHERE c.MaKeHoach=?',[$id]),'order'=>$db->rows('SELECT c.*,h.TenHang AS TenNguyenLieu,s.TenNhaCungCap FROM chitietdathang c LEFT JOIN hanghoa h ON h.MaHang=c.MaNguyenLieu LEFT JOIN nhacungcap s USING(MaNhaCungCap) WHERE c.MaPhieu=?',[$id]),'receive'=>$db->rows('SELECT c.*,h.TenHang FROM chitietyeucaunhapthanhpham c JOIN hanghoa h USING(MaHang) WHERE MaPhieu=?',[$id])};$cols=match($mode){'plan','approve'=>['MaHangHoa','TenNguyenLieu','MaBienThe','BienThe','SoLuongCanXuat'],'order'=>['MaNguyenLieu','TenNguyenLieu','MaNhaCungCap','TenNhaCungCap','SoLuong','DonGia','ThanhTien'],'receive'=>['MaHang','TenHang','SoLuong']};echo '<h2>Danh sách mặt hàng</h2><div class="scroll"><table><thead><tr><th>STT</th>';foreach($cols as $k)echo '<th>'.$e($labels[$k]??$k).'</th>';echo '</tr></thead><tbody>';foreach($ds as $i=>$r){echo '<tr><td>'.($i+1).'</td>';foreach($cols as $k)echo '<td>'.$e($fmt($k,$r[$k]??null)).'</td>';echo '</tr>';}if(!$ds)echo '<tr><td colspan="'.(count($cols)+1).'" class="empty">Chưa có mặt hàng.</td></tr>';echo '</tbody></table></div>';if(in_array($mode,['plan','approve']))foreach($db->rows('SELECT * FROM pheduyetkehoachsanxuat WHERE MaKeHoach=?',[$id]) as $r)echo '<p>'.$e($r['KetQuaPheDuyet'].' '.$r['LyDoTuChoi']).'</p>';?></section><?php endif;?>
<?php if($mode==='order' && $row && in_array($row[$state],['Chờ gửi','Chờ nhận hàng','Đã nhận hàng'],true)):?>
<section><h2>Gửi phiếu cho nhà cung cấp</h2><p class="muted">In hoặc lưu PDF riêng cho từng nhà cung cấp, chuyển qua kênh liên hệ thực tế. Hệ thống không tự gửi email.</p>
<?php foreach($db->rows('SELECT DISTINCT n.MaNhaCungCap,n.TenNhaCungCap,n.DiaChi,n.SoDienThoai FROM chitietdathang c JOIN nhacungcap n USING(MaNhaCungCap) WHERE c.MaPhieu=?',[$id]) as $n):?>
<p><?=$e($n['TenNhaCungCap'])?> — <?=$e($n['DiaChi']??'')?> — <?=$e($n['SoDienThoai']??'Chưa có SĐT')?> <a class="btn" target="_blank" rel="noopener" href="in-phieu-ncc.php?id=<?=urlencode($id)?>&amp;ncc=<?=urlencode($n['MaNhaCungCap'])?>">In / lưu PDF</a></p><?php endforeach;?>
<?php if($row[$state]==='Chờ gửi'):?><form method="post" action="xu-ly.php"><input type="hidden" name="csrf" value="<?=$e($token)?>"><input type="hidden" name="id" value="<?=$e($id)?>"><label><input type="checkbox" name="sent_confirmed" value="1" required> Tôi xác nhận đã chuyển phiếu đến tất cả nhà cung cấp liên quan.</label><button name="action" value="confirm_sent">Xác nhận đã gửi</button></form><?php endif;?></section>
<?php endif;?>
<?php $editable=$mode==='approve'?($row&&in_array($row[$state],['Cho duyet','Chờ phê duyệt'])):((!$row && $id==='' && $screen!=='detail')||($row&&in_array($row[$state],['Nháp','Bản nháp']))); if($editable && ($screen==='form'||$screen==='detail'||$screen==='error')):?>
<section><h2><?=$row?'Xử lý / chỉnh sửa':'Tạo mới'?></h2><form method="post" action="xu-ly.php" id="duyform"><input type="hidden" name="csrf" value="<?=$token?>"><input type="hidden" name="id" value="<?=$e($row?$id:'')?>">
<?php if($mode==='plan'):?><label>Số lượng thành phẩm <input type="number" name="product_qty" min="1" step="1" max="2147483647" required value="<?=$e($val('product_qty',$row['SoLuongThanhPham']??''))?>"></label><label>Xưởng <select name="workshop" required><option value="">Chọn xưởng</option><?php foreach($db->rows('SELECT * FROM xuongsanxuat') as $r):?><option value="<?=$e($r['MaXuong'])?>" <?=$val('workshop',$row['MaXuong']??'')===$r['MaXuong']?'selected':''?>><?=$e($r['TenXuong'])?></option><?php endforeach;?></select></label><label>Thành phẩm <select name="product" required><option value="">Chọn thành phẩm</option><?php foreach($db->rows('SELECT h.MaHang AS MaHangThanhPham,h.TenHang AS TenThanhPham FROM hanghoa h JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc WHERE d.maloaihang=2 ORDER BY h.MaHang') as $r):?><option value="<?=$e($r['MaHangThanhPham'])?>" <?=$val('product',$row['MaHangThanhPham']??'')==$r['MaHangThanhPham']?'selected':''?>><?=$e($r['TenThanhPham'])?></option><?php endforeach;?></select></label><label>Bắt đầu <input type="date" name="start" required value="<?=$e($val('start',$row['NgayBatDau']??''))?>"></label><label>Kết thúc <input type="date" name="end" required value="<?=$e($val('end',$row['NgayKetThuc']??''))?>"></label><?php $old=[]; foreach($ds??[] as $r)$old[$r['MaHangHoa'].'|'.($r['MaBienThe']??'')]=$r['SoLuongCanXuat'];if($retry&&is_array($post['qty']??null))$old=array_filter($post['qty'],'is_scalar');
$materials=$db->rows("SELECT h.MaHang,h.TenHang,h.DonViTinh,b.maBienThe,b.mauSac,b.kichThuoc FROM hanghoa h JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc LEFT JOIN bienthehanghoa b ON b.maHangHoa=h.MaHang AND b.trangThai='HOAT_DONG' WHERE d.maloaihang=1 AND COALESCE(h.trangThai,'Hoạt động') IN ('Hoạt động','HOAT_DONG') ORDER BY h.MaHang,b.maBienThe");
// Keep an explicit non-variant choice for plans without a recorded variant.
$choices=[];foreach($materials as $r){$h=$r['MaHang'];if(!isset($choices[$h.'|']))$choices[$h.'|']=array_merge($r,['maBienThe'=>null,'mauSac'=>null,'kichThuoc'=>null]);if($r['maBienThe'])$choices[$h.'|'.$r['maBienThe']]=$r;}
foreach($choices as $key=>$r):?><label><?=$e($r['MaHang'].' - '.$r['TenHang'].' ('.$r['DonViTinh'].')'.($r['maBienThe']?' - '.$r['maBienThe'].' / '.$r['mauSac'].' / '.$r['kichThuoc']:' - Không chỉ định biến thể'))?> <input type="number" min="1" step="1" max="2147483647" name="qty[<?=$e($key)?>]" value="<?=$e($old[$key]??'')?>"></label><?php endforeach;?>
<?php elseif($mode==='order'):
// DUY_ORDER_COMPACT_V1 / DUY_HH_QUOTE_V1
$plans=$db->rows("SELECT k.MaKeHoach,c.MaHangHoa AS MaNguyenLieu,c.MaBienThe,c.SoLuongCanXuat FROM kehoachsanxuat k JOIN chitietkehoachsanxuat c USING(MaKeHoach) WHERE k.TrangThaiPheDuyet IN ('Da duyet','Đã duyệt') AND NOT EXISTS(SELECT 1 FROM dathang_kehoach d JOIN phieudathang p USING(MaPhieu) WHERE d.MaKeHoach=k.MaKeHoach AND p.TrangThai IN ('Chờ nhận hàng','Chờ gửi','Đã nhận hàng'))");
$selected=$row?array_column($db->rows('SELECT MaKeHoach FROM dathang_kehoach WHERE MaPhieu=?',[$id]),'MaKeHoach'):[];
$old=array_column($ds??[],'MaNhaCungCap','MaNguyenLieu');
if($retry){$selected=is_array($post['plans']??null)?array_filter($post['plans'],'is_string'):[];$old=is_array($post['supplier']??null)?array_filter($post['supplier'],'is_string'):[];}
foreach(array_unique(array_column($plans,'MaKeHoach')) as $k):?>
<label><input type="checkbox" name="plans[]" value="<?=$e($k)?>" <?=in_array($k,$selected,true)?'checked':''?>><?=$e($k)?></label>
<?php endforeach;?>
<div class="wide" id="duyOrderMaterials">
<style>#duyOrderMaterials{min-width:0}#duyOrderMaterials tr[hidden],#duyOrderMaterials p[hidden]{display:none!important}#duyOrderMaterials select{width:100%}#duyOrderMaterials .quote-missing{display:block;color:#a1472e;margin-top:6px;font-size:13px}#duyOrderMaterials .variants{display:block;color:#718497;margin-top:5px}</style>
<h2>Nguyên liệu cần đặt hàng</h2>
<p class="muted">Chỉ hiển thị nguyên liệu thuộc kế hoạch đã chọn. Số lượng được tổng hợp theo mã hàng; biến thể được hiển thị để đối chiếu.</p>
<div class="scroll"><table><thead><tr><th>Nguyên liệu</th><th>Số lượng</th><th>Nhà cung cấp / đơn giá</th><th>Thành tiền</th></tr></thead><tbody>
<?php foreach($db->rows('SELECT DISTINCT h.MaHang AS MaNguyenLieu,h.TenHang AS TenNguyenLieu,h.donGia AS GiaDanhMuc,h.DonViTinh FROM hanghoa h JOIN chitietkehoachsanxuat c ON c.MaHangHoa=h.MaHang ORDER BY h.MaHang') as $r):
$k=$r['MaNguyenLieu'];
$hh=$db->materialCode($k);
$quotes=$hh?$db->rows('SELECT b.*,n.TenNhaCungCap,n.DiaChi,n.SoDienThoai FROM baogia b JOIN nhacungcap n USING(MaNhaCungCap) WHERE b.MaNguyenLieu=? AND b.DonGia>0 ORDER BY b.DonGia,n.MaNhaCungCap',[$hh]):[];
$chosen=$old[$k]??(!$retry&&$hh?($old[$hh]??''):'');?>
<tr data-material="<?=$e($k)?>" data-has-quote="<?=$quotes?'1':'0'?>" hidden>
<td><?=$e($k.' - '.$r['TenNguyenLieu'])?><?php if($hh):?><small class="variants">Mã hàng báo giá: <?=$e($hh)?></small><?php endif;?><small class="variants">Giá danh mục: <?=$r['GiaDanhMuc']>0?$e(number_format((float)$r['GiaDanhMuc'],2,',','.').' đ / '.$r['DonViTinh']):'Chưa có giá'?> (tham khảo)</small></td>
<td><strong class="qty">0</strong><small class="variants"></small></td>
<td><select name="supplier[<?=$e($k)?>]" disabled><option value="" data-price="0"><?=$quotes?'Chọn nhà cung cấp':'Chưa có báo giá'?></option>
<?php foreach($quotes as $n):?><option data-price="<?=$e($n['DonGia'])?>" value="<?=$e($n['MaNhaCungCap'])?>" <?=$chosen===$n['MaNhaCungCap']?'selected':''?>><?=$e($n['TenNhaCungCap'].' - '.number_format((float)$n['DonGia'],2,',','.').' đ | '.($n['DiaChi']??'').' | '.($n['SoDienThoai']??'Chưa có SĐT'))?></option><?php endforeach;?></select>
<?php if(!$quotes):?><small class="quote-missing"><?=$e($hh?'Chưa có báo giá cho '.$hh:'Mã hàng không thuộc nhóm nguyên liệu: '.$k)?>.</small><?php endif;?></td>
<td class="money">—</td></tr>
<?php endforeach;?>
<tr id="duyOrderEmpty"><td colspan="4" class="empty">Chọn kế hoạch sản xuất để xem nguyên liệu cần mua.</td></tr>
</tbody></table></div>
<p class="error" id="duyOrderQuoteWarning" hidden></p>
<p class="money-total"><span id="duyOrderTotalLabel">Tổng giá trị</span>: <strong id="total">—</strong></p>
</div>
<script>
(function(){
    const plans=<?=json_encode($plans,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
    const form=document.getElementById('duyform');
    const panel=document.getElementById('duyOrderMaterials');
    function calc(){
        const ids=new Set([...form.querySelectorAll('[name="plans[]"]:checked')].map(x=>x.value));
        const needs=new Map();
        for(const p of plans){
            if(!ids.has(p.MaKeHoach))continue;
            if(!needs.has(p.MaNguyenLieu))needs.set(p.MaNguyenLieu,{qty:0,variants:new Map()});
            const n=needs.get(p.MaNguyenLieu),q=Number(p.SoLuongCanXuat),v=p.MaBienThe||'Không chỉ định';
            n.qty+=q;n.variants.set(v,(n.variants.get(v)||0)+q);
        }
        let count=0,total=0,unselected=0;const missing=[];
        panel.querySelectorAll('[data-material]').forEach(r=>{
            const n=needs.get(r.dataset.material),q=n?n.qty:0,active=q>0;
            const sel=r.querySelector('select');
            r.hidden=!active;sel.disabled=!active;sel.required=active;
            if(!active){r.querySelector('.qty').textContent='0';r.querySelector('.variants').textContent='';r.querySelector('.money').textContent='—';return;}
            count++;
            r.querySelector('.qty').textContent=q.toLocaleString('vi-VN');
            r.querySelector('.variants').textContent=[...n.variants].map(([k,v])=>k+': '+v.toLocaleString('vi-VN')).join(' | ');
            if(r.dataset.hasQuote==='0')missing.push(r.dataset.material);
            if(!sel.value){unselected++;r.querySelector('.money').textContent='—';return;}
            const amount=q*Number(sel.selectedOptions[0].dataset.price);
            r.querySelector('.money').textContent=amount.toLocaleString('vi-VN')+' đ';total+=amount;
        });
        panel.querySelector('#duyOrderEmpty').hidden=count>0;
        const warning=panel.querySelector('#duyOrderQuoteWarning');
        warning.hidden=missing.length===0;
        warning.textContent=missing.length?'Chưa có báo giá cho '+missing.join(', ')+'. Có thể lưu nháp; cần bổ sung báo giá theo mã HH trước khi gửi phiếu.':'';
        panel.querySelector('#duyOrderTotalLabel').textContent=unselected?'Tạm tính (chưa đủ báo giá / NCC)':'Tổng giá trị';
        panel.querySelector('#total').textContent=count&&unselected<count?total.toLocaleString('vi-VN')+' đ':'—';
    }
    form.addEventListener('change',calc);calc();
})();
</script>
<?php elseif($mode==='receive'):?><label>Thành phẩm <select name="goods" required><option value="">Chọn thành phẩm</option><?php foreach($db->rows("SELECT h.* FROM hanghoa h JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc WHERE d.maloaihang=2 AND COALESCE(h.trangThai,'Hoạt động') IN ('Hoạt động','HOAT_DONG') ORDER BY h.MaHang") as $r):?><option value="<?=$e($r['MaHang'])?>" <?=$val('goods',$ds[0]['MaHang']??'')===$r['MaHang']?'selected':''?>><?=$e($r['MaHang'].' - '.$r['TenHang'].' - '.($r['kieuDang']??'').' - '.$r['DonViTinh'])?></option><?php endforeach;?></select></label><label>Số lượng <input type="number" name="amount" min="1" step="1" max="2147483647" required value="<?=$e($val('amount',$ds[0]['SoLuong']??''))?>"></label><label>Ngày hoàn thành <input type="date" name="completed" required value="<?=$e($val('completed',$row['NgayHoanThanhSanXuat']??''))?>"></label><?php endif;?>
<?php if($mode!=='order'):?><label><?=$mode==='approve'?'Lý do từ chối':'Ghi chú'?> <textarea name="note" maxlength="500"><?=$e($val('note',$mode==='approve'?'':($row['GhiChu']??'')))?></textarea></label><?php endif;?>
<div class="actions"><?php if($mode==='approve'):?><button name="action" value="approve">Phê duyệt</button><button name="action" value="reject">Từ chối</button><?php else:?><button name="action" value="draft" formnovalidate>Lưu bản nháp</button><button name="action" value="send"><?=$mode==='plan'?'Gửi phê duyệt':($mode==='receive'?'Gửi kiểm định':'Tạo phiếu chờ gửi')?></button><?php if($row):?><button name="action" value="delete" formnovalidate onclick="return confirm('Xóa bản nháp?')">Xóa bản nháp</button><?php endif;endif;?><a class="btn" href="index.php">Hủy / Quay lại</a></div></form></section><?php endif;?><?php if($screen!=='list'):?><a class="btn" href="index.php">← Quay lại danh sách</a><?php endif;?>
<?php }catch(Throwable $ex){error_log($ex->getMessage());echo '<p class="error">Không thể tải dữ liệu. Kiểm tra database.</p>';} endif;endif; ?></div></main><?php renderFooter(); ?>
