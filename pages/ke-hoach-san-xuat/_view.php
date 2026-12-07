<?php
renderHeader($titles[$mode],$u['HoTen']??'Khách',$rc['roleName'],$menu['baseUrl']);renderSidebar($rc['items'],$paths[$mode],$rc['roleName'],$menu['bottomItems']??[]);
?>
<style>
.duy{color:#253c50;font-family:"Segoe UI",Arial,sans-serif;max-width:100%;padding:0}.duy *{box-sizing:border-box}.duy h1{font-size:27px;margin:0 0 10px}.duy h2{font-size:19px;margin:0 0 18px}.duy .muted{color:#728496;margin:0 0 20px}.duy section{background:#fff;border:1px solid #e0e8ee;border-radius:10px;padding:22px;margin:20px 0;overflow-x:auto}.duy input,.duy select,.duy textarea{font:inherit;color:#253c50;background:#fff;padding:10px 12px;border:1px solid #d5dfe7;border-radius:6px;max-width:100%;min-height:42px}.duy input:focus,.duy select:focus,.duy textarea:focus{outline:2px solid #87c5c8}.duy button,.duy .btn{display:inline-block;font:inherit;padding:10px 15px;border:1px solid #d5dfe7;border-radius:6px;background:#fff;color:#28536a;text-decoration:none;cursor:pointer}.duy button,.duy .primary{background:#087f85;color:#fff;border-color:#087f85}.duy button:hover,.duy .btn:hover{filter:brightness(.96)}.duy button[value=delete],.duy button[value=reject]{background:#fff;color:#a1472e;border-color:#e5b9ad}.duy button[value=draft],.duy button[name=logout]{background:#fff;color:#28536a;border-color:#d5dfe7}.duy table{width:100%;border-collapse:collapse}.duy td,.duy th{padding:15px 13px;border-bottom:1px solid #e7edf2;text-align:left;vertical-align:middle}.duy th{background:#f5f8fa;color:#718497;font-size:13px;font-weight:600}.duy tbody tr:hover{background:#f5f8fa}.duy .filters,.duy .actions,.duy .heading{display:flex;align-items:center;flex-wrap:wrap;gap:12px}.duy .heading{justify-content:space-between}.duy .filters{margin:0 0 20px}.duy .badge{display:inline-block;background:#edf3f7;border-radius:5px;padding:6px 10px;font-size:13px;white-space:nowrap}.duy .badge.good{background:#e3f3eb;color:#26734f}.duy .badge.bad{background:#fff0e9;color:#a1472e}.duy .error,.duy .success{padding:12px 16px;border-radius:7px;background:#fff0e9;color:#a1472e}.duy .success{background:#e3f3eb;color:#26734f}.duy .info{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:24px}.duy .info div{background:#f1f6f8;padding:15px;border-radius:7px;overflow-wrap:anywhere}.duy .info span{display:block;color:#718497;font-size:13px;margin-bottom:7px}.duy #duyform{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.duy label{display:flex;flex-direction:column;gap:7px;font-weight:500}.duy label:has(input[type=checkbox]){flex-direction:row;align-items:center}.duy input[type=checkbox]{min-height:0;width:18px;height:18px;accent-color:#087f85}.duy #duyform table,.duy #duyform .actions,.duy #duyform .wide,.duy #duyform p,.duy #duyform label:has(textarea){grid-column:1/-1}.duy textarea{min-height:100px;resize:vertical}.duy .empty{text-align:center;color:#728496;padding:25px}.duy .money-total{background:#edf5f6;padding:16px;border-radius:7px;text-align:right;font-size:18px}.duy .scroll{overflow-x:auto}.duy .top-actions{display:flex;justify-content:flex-end;gap:10px;align-items:center}.duy .top-actions form{margin:0}@media(max-width:800px){.duy #duyform{grid-template-columns:1fr}.duy section{padding:14px}.duy td,.duy th{padding:10px}.duy .filters>*{max-width:100%}}
.duy .plan-detail-actions{justify-content:flex-end}
.duy #duyPlanEditor button[value=draft]{background:#087f85;border-color:#087f85;color:#fff}
.duy #duyPlanEditor button[value=delete]{background:#b91c1c;border-color:#b91c1c;color:#fff}
.duy .approval-notices{max-height:12rem;overflow-y:auto}
.duy .approval-notices p{height:3rem;margin:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;line-height:3rem}
.duy .approval-notices .btn{line-height:1.25}
</style>
<main class="app-main"><div class="duy"><div class="heading"><h1><?=$e($titles[$mode])?></h1><?php if($u && $role===$roles[$mode] && $mode!=='approve' && $screen==='list'):?><a class="btn primary" href="lap-phieu.php">+ Lập phiếu mới</a><?php endif;?></div><p class="muted"><?= $e(['plan'=>'Quản lý kế hoạch sản xuất và nhu cầu nguyên liệu.','approve'=>'Xem xét và phê duyệt kế hoạch sản xuất.','order'=>'Quản lý phiếu đặt hàng và nhà cung cấp.','receive'=>'Quản lý yêu cầu nhập thành phẩm và gửi kiểm định.'][$mode]) ?></p>
<?php if($err==='Không thể thực hiện. Vui lòng thử lại.'){
$err=match($mode){'plan'=>($_POST['action']??'')==='draft'?'Không thể lưu bản nháp. Vui lòng thử lại.':'Không thể tạo kế hoạch sản xuất. Vui lòng thử lại.','approve'=>'Không thể cập nhật kết quả phê duyệt. Vui lòng thử lại.','order'=>'Không thể lưu hoặc cập nhật phiếu đặt hàng. Vui lòng thử lại.','receive'=>'Không thể tạo phiếu yêu cầu nhập thành phẩm. Vui lòng thử lại.'};
} if($err):?><p class="error"><?=$e($err)?></p><?php endif; if(isset($_SESSION['duy_flash'])){echo '<p class="success">'.$e($_SESSION['duy_flash']).'</p>';unset($_SESSION['duy_flash']);} ?>
<?php if(!$u):?><section><form method="post"><input type="hidden" name="csrf" value="<?=$token?>"><label>Tên đăng nhập <input name="username" required></label><label>Mật khẩu <input type="password" name="password" required></label><button name="login">Đăng nhập</button></form></section>
<?php else: ?>
<?php if ($mode !== 'plan' || !in_array($screen, ['list', 'form', 'detail'], true)): ?>
<div class="top-actions"><form method="post"><input type="hidden" name="csrf" value="<?=$token?>"><button name="logout">Đăng xuất</button></form>
<?php foreach($roles as $m=>$r)if($role===$r):?><a class="btn" href="../<?=$paths[$m]?>/index.php"><?=$e($titles[$m])?></a><?php endif; ?>
</div>
<?php endif; ?>
<?php if($role!==$roles[$mode]):?><p>Không có quyền truy cập chức năng này.</p><?php else: ?>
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
$sql="SELECT * FROM $table WHERE $key LIKE ?";$args=['%'.$filter.'%'];if($mode==='approve'){$sql.=" AND $state IN ('Cho duyet','Chờ phê duyệt')";if($from){$sql.=' AND NgayLap>=?';$args[]=$from;}if($to){$sql.=' AND NgayLap<=?';$args[]=$to;}if($product){$sql.=' AND MaThanhPham=?';$args[]=$product;}}$statusFilter=is_string($_GET['status']??null)?$_GET['status']:'';
$statuses=array_column($db->rows("SELECT DISTINCT $state FROM $table"),$state);
if($mode==='approve')$statuses=array_values(array_intersect($statuses,['Cho duyet','Chờ phê duyệt']));
if($statusFilter!=='' && in_array($statusFilter,$statuses,true)){$sql.=" AND $state=?";$args[]=$statusFilter;}
$list=$db->rows($sql." ORDER BY NgayLap DESC",$args);
$labels=['MaKeHoach'=>'Mã kế hoạch','MaPhieu'=>'Mã phiếu','NgayLap'=>'Ngày lập','TongGiaTri'=>'Tổng giá trị','TrangThai'=>'Trạng thái','TrangThaiPheDuyet'=>'Trạng thái phê duyệt','NgayGui'=>'Ngày gửi','MaXuong'=>'Mã xưởng','MaThanhPham'=>'Mã hàng thành phẩm','maKhoNhap'=>'Kho nhập','SoLuongThanhPham'=>'Số lượng thành phẩm','NgayBatDau'=>'Ngày bắt đầu','NgayKetThuc'=>'Ngày kết thúc','GhiChu'=>'Ghi chú','MaChiTiet'=>'Mã chi tiết','MaChiTietKeHoach'=>'Mã chi tiết','MaHangHoa'=>'Mã hàng hóa','MaBienThe'=>'Mã biến thể','BienThe'=>'Màu sắc / kích thước','MaNguyenLieu'=>'Mã nguyên liệu','TenNguyenLieu'=>'Tên nguyên liệu','SoLuongCanXuat'=>'Số lượng cần xuất','MaNhaCungCap'=>'Mã nhà cung cấp','SoLuong'=>'Số lượng','DonGia'=>'Đơn giá','ThanhTien'=>'Thành tiền','MaHang'=>'Mã hàng','TenHang'=>'Tên hàng','MaCTYCNhapTP'=>'Mã chi tiết','NgayHoanThanhSanXuat'=>'Ngày hoàn thành sản xuất','MaNguoiLap'=>'Người lập','MaNguoiGui'=>'Người gửi','MaNguoiPheDuyet'=>'Người phê duyệt','NgayPheDuyet'=>'Ngày phê duyệt','LyDoTuChoi'=>'Lý do từ chối','KetQuaPheDuyet'=>'Kết quả phê duyệt','MaPheDuyet'=>'Mã phê duyệt'];
$stateText=fn($v)=>strtr((string)$v,['Cho duyet'=>'Chờ phê duyệt','Da duyet'=>'Đã duyệt','Tu choi'=>'Từ chối']);
$fmt=function($k,$v)use($stateText){if($v===null||$v==='')return '—';if(in_array($k,['TongGiaTri','DonGia','ThanhTien']))return number_format((float)$v,0,',','.').' đ';if(stripos($k,'SoLuong')===0&&is_numeric($v))return rtrim(rtrim(number_format((float)$v,3,',','.'),'0'),',');if(stripos($k,'TrangThai')===0)return $stateText($v);return (string)$v;};
?>
<?php if($screen==='list'):?>
<section><h2 id="duy-approval-notice-heading">Thông báo <?= $mode==='approve'?'yêu cầu phê duyệt':'kết quả phê duyệt' ?></h2>
<?php if($mode==='approve'){
 $duyNotices=$db->rows("SELECT MaKeHoach,NgayLap FROM kehoachsanxuat WHERE TrangThaiPheDuyet IN ('Cho duyet','Chờ phê duyệt') ORDER BY NgayLap DESC,MaKeHoach DESC LIMIT 10");
}else{
 $duyNotices=$db->rows("SELECT MaKeHoach,KetQuaPheDuyet,LyDoTuChoi,NgayPheDuyet FROM pheduyetkehoachsanxuat ORDER BY NgayPheDuyet DESC,MaPheDuyet DESC LIMIT 10");
} ?>
<p class="muted">Tối đa 10 thông báo gần nhất theo dữ liệu hệ thống.</p>
<?php if ($duyNotices): ?>
    <div class="approval-notices" role="region" aria-labelledby="duy-approval-notice-heading"<?= count($duyNotices) > 4 ? ' tabindex="0"' : '' ?>>
        <?php foreach($duyNotices as $notice):?><p title="<?=$e($notice['LyDoTuChoi']??'')?>"><a class="btn" href="chi-tiet.php?id=<?=urlencode($notice['MaKeHoach'])?>"><?=$e($notice['MaKeHoach'])?></a> — <?=$mode==='approve'?'Có yêu cầu chờ phê duyệt':$e($stateText($notice['KetQuaPheDuyet']))?> <?=$e($notice['NgayPheDuyet']??$notice['NgayLap']??'')?> <?php if(!empty($notice['LyDoTuChoi'])):?> — Lý do: <?=$e($notice['LyDoTuChoi'])?><?php endif;?></p><?php endforeach;?>
    </div>
<?php else: ?>
    <p class="muted">Không có thông báo.</p>
<?php endif; ?></section>
<?php endif;?>
<?php if($screen==='list'):?><section><form class="filters" method="get" action="index.php"><input name="q" placeholder="Tìm mã phiếu" value="<?=$e($filter)?>"><?php if($mode==='approve'):?><input type="date" name="from" value="<?=$e($from)?>"><input type="date" name="to" value="<?=$e($to)?>"><select name="product"><option value="">Tất cả thành phẩm</option><?php foreach($db->rows('SELECT h.MaHang AS MaThanhPham,h.TenHang AS TenThanhPham FROM hanghoa h JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc WHERE d.maloaihang=2 ORDER BY h.MaHang') as $p):?><option value="<?=$e($p['MaThanhPham'])?>" <?=$product==$p['MaThanhPham']?'selected':''?>><?=$e($p['TenThanhPham'])?></option><?php endforeach;?></select><?php endif;?><select name="status"><option value="">Tất cả trạng thái</option><?php foreach($statuses as $st):?><option value="<?=$e($st)?>" <?=$statusFilter===$st?'selected':''?>><?=$e($stateText($st))?></option><?php endforeach;?></select><button>Tìm kiếm</button><a class="btn" href="index.php">Xóa bộ lọc</a></form><div class="scroll"><table><tr><th>Mã phiếu</th><th>Ngày lập</th><th>Trạng thái</th><th>Thao tác</th></tr><?php foreach($list as $r):?><tr><td><strong><?=$e($r[$key])?></strong></td><td><?=$e($r['NgayLap'])?></td><td><span class="badge <?=in_array($stateText($r[$state]),['Đã duyệt','Đã gửi'])?'good':($stateText($r[$state])==='Từ chối'?'bad':'')?>"><?=$e($stateText($r[$state]))?></span></td><td><a class="btn" href="chi-tiet.php?id=<?=urlencode($r[$key])?>">Xem chi tiết →</a></td></tr><?php endforeach;?><?php if(!$list):?><tr><td colspan="4" class="empty">Không tìm thấy phiếu phù hợp.</td></tr><?php endif;?></table></div></section><?php endif;?>
<?php if($row):?><section><h2>Chi tiết <?=$e($id)?></h2><div class="info"><?php foreach($row as $k=>$v):?><div><span><?=$e($labels[$k]??$k)?></span><strong><?=$e($fmt($k,$v))?></strong></div><?php endforeach;?></div><?php $ds=match($mode){'plan','approve'=>$db->rows('SELECT c.*,h.TenHang AS TenNguyenLieu,CONCAT_WS(\' / \',b.mauSac,b.kichThuoc) AS BienThe FROM chitietkehoachsanxuat c JOIN hanghoa h ON h.MaHang=c.MaHangHoa LEFT JOIN bienthehanghoa b ON b.maBienThe=c.MaBienThe WHERE c.MaKeHoach=?',[$id]),'order'=>$db->rows('SELECT * FROM chitietdathang WHERE MaPhieu=?',[$id]),'receive'=>$db->rows('SELECT c.*,h.TenHang FROM chitietyeucaunhapthanhpham c JOIN hanghoa h USING(MaHang) WHERE MaPhieu=?',[$id])};$cols=match($mode){'plan','approve'=>['MaHangHoa','TenNguyenLieu','MaBienThe','BienThe','SoLuongCanXuat'],'order'=>['MaNguyenLieu','MaNhaCungCap','SoLuong','DonGia','ThanhTien'],'receive'=>['MaHang','TenHang','SoLuong']};echo '<h2>Danh sách mặt hàng</h2><div class="scroll"><table><thead><tr><th>STT</th>';foreach($cols as $k)echo '<th>'.$e($labels[$k]??$k).'</th>';echo '</tr></thead><tbody>';foreach($ds as $i=>$r){echo '<tr><td>'.($i+1).'</td>';foreach($cols as $k)echo '<td>'.$e($fmt($k,$r[$k]??null)).'</td>';echo '</tr>';}if(!$ds)echo '<tr><td colspan="'.(count($cols)+1).'" class="empty">Chưa có mặt hàng.</td></tr>';echo '</tbody></table></div>';if (in_array($mode, ['plan', 'approve'], true)) {
    foreach ($db->rows('SELECT KetQuaPheDuyet, LyDoTuChoi FROM pheduyetkehoachsanxuat WHERE MaKeHoach=?', [$id]) as $ketQua) {
        $trangThai = $stateText($ketQua['KetQuaPheDuyet']);
        $lopTrangThai = $trangThai === 'Từ chối' ? 'badge bad' : 'badge';
        echo '<p><span class="'.$lopTrangThai.'">'.$e($trangThai).'</span></p>';
        $lyDo = trim((string) $ketQua['LyDoTuChoi']);
        if ($lyDo !== '') {
            echo '<h3>'.$e($labels['LyDoTuChoi']).'</h3><p>'.$e($lyDo).'</p>';
        }
    }
}
?></section><?php endif;?>
<?php $editable=$mode==='approve'?($row&&in_array($row[$state],['Cho duyet','Chờ phê duyệt'])):((!$row && $id==='' && $screen!=='detail')||($row&&in_array($row[$state],['Nháp','Bản nháp']))); if($editable && ($screen==='form'||$screen==='detail'||$screen==='error')):?>
<?php if ($mode === 'plan' && !$row): ?>
    <?php
    $maKeHoachDuKien = $db->id('KHSX');
    $ngayLap = $db->one("SELECT DATE_FORMAT(CURDATE(), '%d/%m/%Y') AS ngayLap")['ngayLap'];
    ?>
    <section aria-labelledby="thong-tin-ke-hoach">
        <h2 id="thong-tin-ke-hoach">Thông tin kế hoạch</h2>
        <div class="info">
            <div><span>Mã kế hoạch dự kiến</span><strong><?= $e($maKeHoachDuKien) ?></strong></div>
            <div><span>Người lập</span><strong><?= $e($u['HoTen']) ?></strong></div>
            <div><span>Ngày lập</span><strong><?= $e($ngayLap) ?></strong></div>
        </div>
    </section>
<?php endif; ?>
<?php $thuGonChinhSua = $mode === 'plan' && $screen === 'detail'; ?>
<?php if ($thuGonChinhSua): ?>
    <div class="actions plan-detail-actions">
        <button type="button" class="btn" id="duyEditPlan"
                aria-expanded="false" aria-controls="duyPlanEditor">Chỉnh sửa</button>
        <button type="submit" name="action" value="send" form="duyform">Gửi phê duyệt</button>
    </div>
<?php endif; ?>
<section<?= $thuGonChinhSua ? ' id="duyPlanEditor" hidden' : '' ?>><h2><?=$row?'Xử lý / chỉnh sửa':($mode==='plan'?'Chi tiết kế hoạch':'Tạo mới')?></h2><form method="post" action="xu-ly.php" id="duyform"><input type="hidden" name="csrf" value="<?=$token?>"><input type="hidden" name="id" value="<?=$e($row?$id:'')?>">
<?php if ($mode === 'plan'):
    $danhMucThanhPham = $db->rows('SELECT maDanhMuc, tenDanhMuc FROM danhmuchanghoa WHERE maloaihang = 2 ORDER BY tenDanhMuc');
    $cacThanhPham = $db->rows('SELECT h.MaHang, h.TenHang, h.maDanhMuc FROM hanghoa h
        JOIN danhmuchanghoa d ON d.maDanhMuc = h.maDanhMuc WHERE d.maloaihang = 2 ORDER BY h.MaHang');
    $thanhPhamDaChon = $val('product', $row['MaThanhPham'] ?? '');
    $danhMucTheoThanhPham = array_column($cacThanhPham, 'maDanhMuc', 'MaHang');
    $danhMucDaChon = $val('product_category', $danhMucTheoThanhPham[$thanhPhamDaChon] ?? '');
?>
<label>Danh mục thành phẩm
    <select name="product_category" id="duyProductCategory" required>
        <option value="">Chọn danh mục</option>
        <?php foreach ($danhMucThanhPham as $danhMuc): ?>
            <option value="<?= $e($danhMuc['maDanhMuc']) ?>"
                <?= $danhMucDaChon === $danhMuc['maDanhMuc'] ? 'selected' : '' ?>>
                <?= $e($danhMuc['tenDanhMuc']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</label>
<label>Thành phẩm
    <select name="product" id="duyProduct" required>
        <option value="">Chọn thành phẩm</option>
        <?php foreach ($cacThanhPham as $thanhPham): ?>
            <option value="<?= $e($thanhPham['MaHang']) ?>" data-danh-muc="<?= $e($thanhPham['maDanhMuc']) ?>"
                <?= $thanhPhamDaChon === $thanhPham['MaHang'] ? 'selected' : '' ?>>
                <?= $e($thanhPham['TenHang']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</label>
<script>
(function () {
    const danhMuc = document.getElementById('duyProductCategory');
    const thanhPham = document.getElementById('duyProduct');
    const tuyChon = Array.from(thanhPham.options).slice(1);

    function locThanhPham() {
        const daChon = thanhPham.value;
        const phuHop = tuyChon.filter(option => option.dataset.danhMuc === danhMuc.value);
        thanhPham.replaceChildren(new Option(
            !danhMuc.value ? 'Chọn danh mục trước' :
                (phuHop.length ? 'Chọn thành phẩm' : 'Danh mục chưa có thành phẩm'), ''
        ), ...phuHop);
        thanhPham.value = phuHop.some(option => option.value === daChon) ? daChon : '';
    }

    danhMuc.addEventListener('change', locThanhPham);
    window.addEventListener('pageshow', locThanhPham);
    locThanhPham();
})();
</script>
<label>Số lượng thành phẩm <input type="number" name="product_qty" min="1" step="1" max="2147483647" required value="<?=$e($val('product_qty',$row['SoLuongThanhPham']??''))?>"></label><label>Xưởng <select name="workshop" required><option value="">Chọn xưởng</option><?php foreach($db->rows('SELECT * FROM xuongsanxuat') as $r):?><option value="<?=$e($r['MaXuong'])?>" <?=$val('workshop',$row['MaXuong']??'')===$r['MaXuong']?'selected':''?>><?=$e($r['TenXuong'])?></option><?php endforeach;?></select></label><label>Dự kiến bắt đầu <input type="date" name="start" required value="<?=$e($val('start',$row['NgayBatDau']??''))?>"></label><label>Dự kiến kết thúc <input type="date" name="end" required value="<?=$e($val('end',$row['NgayKetThuc']??''))?>"></label><?php $old=[]; foreach($ds??[] as $r)$old[$r['MaHangHoa'].'|'.($r['MaBienThe']??'')]=$r['SoLuongCanXuat'];if($retry&&is_array($post['qty']??null))$old=array_filter($post['qty'],'is_scalar');
$materialCategories=$db->rows('SELECT maDanhMuc, tenDanhMuc FROM danhmuchanghoa WHERE maloaihang=1 ORDER BY tenDanhMuc');
$materials=$db->rows("SELECT h.MaHang,h.TenHang,h.DonViTinh,h.maDanhMuc,b.maBienThe,b.mauSac,b.kichThuoc FROM hanghoa h JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc LEFT JOIN bienthehanghoa b ON b.maHangHoa=h.MaHang AND b.trangThai='HOAT_DONG' WHERE d.maloaihang=1 AND COALESCE(h.trangThai,'Hoạt động') IN ('Hoạt động','HOAT_DONG') ORDER BY h.MaHang,b.maBienThe");
// DUY_MATERIAL_PICKER_V1
$materialGroups=[];
foreach($materials as $r){
    $h=$r['MaHang'];
    if(!isset($materialGroups[$h])){
        $materialGroups[$h]=['label'=>$h.' - '.$r['TenHang'].' ('.$r['DonViTinh'].')','category'=>$r['maDanhMuc'],'variants'=>[]];
    }
    if($r['maBienThe']){
        $materialGroups[$h]['variants'][]=['id'=>$r['maBienThe'],'label'=>$r['maBienThe'].' / '.$r['mauSac'].' / '.$r['kichThuoc']];
    }
}
$materialSelected=[];
foreach($old as $key=>$v){
    if(!is_scalar($v)||$v==='')continue;
    [$h,$bt]=array_pad(explode('|',(string)$key,2),2,'');
    $materialSelected[]=['h'=>$h,'bt'=>$bt,'q'=>(string)$v];
}
?>
<div class="wide" id="duyMaterialPicker">
    <style>
        #duyMaterialPicker{border:1px solid #d5dfe7;border-radius:8px;padding:16px}
        #duyMaterialPicker .material-line{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,2fr) minmax(0,2fr) minmax(90px,1fr) auto;gap:12px;align-items:end;margin-bottom:12px}
        #duyMaterialPicker select,#duyMaterialPicker input{width:100%;min-width:0}
        #duyMaterialPicker .remove-material{background:#fff;color:#a1472e;border-color:#e5b9ad}
        @media(max-width:850px){#duyMaterialPicker .material-line{grid-template-columns:1fr}}
    </style>
    <h2>Nguyên vật liệu cần sản xuất</h2>
    <p class="muted">Chọn danh mục trước, sau đó chọn nguyên liệu, biến thể và số lượng.</p>
    <div id="duyMaterialLines"></div>
    <button type="button" id="duyAddMaterial">+ Thêm nguyên liệu</button>
    <noscript><p class="error">Vui lòng bật JavaScript để chọn nguyên liệu.</p></noscript>
    <template id="duyMaterialTemplate">
        <div class="material-line">
            <label>Danh mục nguyên liệu
                <select class="material-category" required>
                    <option value="">Chọn danh mục</option>
                    <?php foreach ($materialCategories as $category): ?>
                        <option value="<?= $e($category['maDanhMuc']) ?>"><?= $e($category['tenDanhMuc']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Nguyên liệu <select class="material-goods" required></select></label>
            <label>Biến thể <select class="material-variant"><option value="">Không chỉ định biến thể</option></select></label>
            <label>Số lượng <input class="material-qty" type="number" min="1" max="2147483647" step="1" required placeholder="Nhập số lượng"></label>
            <button type="button" class="remove-material" aria-label="Xóa dòng nguyên liệu">Xóa</button>
        </div>
    </template>
</div>
<script>
(function(){
    const groups=<?=json_encode((object)$materialGroups,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)?>;
    const saved=<?=json_encode($materialSelected,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)?>;
    const lines=document.getElementById('duyMaterialLines');
    const template=document.getElementById('duyMaterialTemplate');
    const form=document.getElementById('duyform');
    function addLine(data={h:'',bt:'',q:''}){
        const row=template.content.firstElementChild.cloneNode(true);
        const category=row.querySelector('.material-category');
        const goods=row.querySelector('.material-goods');
        const variant=row.querySelector('.material-variant');
        const qty=row.querySelector('.material-qty');
        const remove=row.querySelector('.remove-material');
        if(Object.prototype.hasOwnProperty.call(groups,data.h))category.value=groups[data.h].category;
        qty.value=data.q;
        function syncName(){
            goods.setCustomValidity(goods.value&&!Object.prototype.hasOwnProperty.call(groups,goods.value)?'Nguyên liệu không còn hoạt động. Vui lòng chọn lại.':'');
            const valid=Object.prototype.hasOwnProperty.call(groups,goods.value);
            const variants=valid?groups[goods.value].variants:[];
            variant.setCustomValidity(variant.value&&!variants.some(v=>v.id===variant.value)?'Biến thể không hợp lệ. Vui lòng chọn lại.':'');
            if(valid)qty.name='qty['+goods.value+'|'+variant.value+']';
            else qty.removeAttribute('name');
        }
        function loadVariants(selected=''){
            variant.replaceChildren(new Option('Không chỉ định biến thể',''));
            if(Object.prototype.hasOwnProperty.call(groups,goods.value)){
                groups[goods.value].variants.forEach(v=>variant.add(new Option(v.label,v.id)));
            }
            if(selected&&!Array.from(variant.options).some(v=>v.value===selected)){
                variant.add(new Option(selected+' (không còn hoạt động)',selected));
            }
            variant.value=selected;
            syncName();
        }
        function loadGoods(selected='', selectedVariant=''){
            const matches=Object.keys(groups).filter(h=>groups[h].category===category.value);
            const placeholder=!category.value ? 'Chọn danh mục trước' :
                (matches.length ? 'Chọn nguyên liệu' : 'Danh mục chưa có nguyên liệu');
            goods.replaceChildren(new Option(placeholder,''));
            matches.forEach(h=>goods.add(new Option(groups[h].label,h)));
            if(selected&&!Object.prototype.hasOwnProperty.call(groups,selected)){
                goods.add(new Option(selected+' (không còn hoạt động)',selected));
            }
            goods.value=selected;
            loadVariants(selectedVariant);
        }
        function clearDuplicates(){lines.querySelectorAll('.material-qty').forEach(x=>x.setCustomValidity(''));}
        category.addEventListener('change',()=>{clearDuplicates();loadGoods();});
        goods.addEventListener('change',()=>{clearDuplicates();loadVariants();});
        variant.addEventListener('change',()=>{clearDuplicates();syncName();});
        qty.addEventListener('input',clearDuplicates);
        remove.addEventListener('click',()=>{row.remove();clearDuplicates();if(!lines.children.length)addLine();});
        loadGoods(data.h,data.bt);
        lines.appendChild(row);
    }
    document.getElementById('duyAddMaterial').addEventListener('click',()=>addLine());
    if(saved.length)saved.forEach(addLine);else addLine();
    form.addEventListener('submit',event=>{
        if(event.submitter&&event.submitter.value==='delete')return;
        const seen=new Set();
        for(const row of lines.children){
            const qty=row.querySelector('.material-qty');
            if(seen.has(qty.name)){
                event.preventDefault();
                qty.setCustomValidity('Nguyên liệu và biến thể đã được chọn. Vui lòng gộp số lượng hoặc chọn biến thể khác.');
                qty.reportValidity();return;
            }
            seen.add(qty.name);
        }
    });
})();
</script>
<?php elseif($mode==='order'): $plans=$db->rows("SELECT k.MaKeHoach,c.MaHangHoa AS MaNguyenLieu,c.SoLuongCanXuat FROM kehoachsanxuat k JOIN chitietkehoachsanxuat c USING(MaKeHoach) WHERE k.TrangThaiPheDuyet IN ('Da duyet','Đã duyệt') AND NOT EXISTS(SELECT 1 FROM dathang_kehoach d JOIN phieudathang p USING(MaPhieu) WHERE d.MaKeHoach=k.MaKeHoach AND p.TrangThai='Đã gửi')");$selected=$row?array_column($db->rows('SELECT MaKeHoach FROM dathang_kehoach WHERE MaPhieu=?',[$id]),'MaKeHoach'):[];$old=array_column($ds??[],'MaNhaCungCap','MaNguyenLieu');if($retry){$selected=is_array($post['plans']??null)?array_filter($post['plans'],'is_string'):[];$old=is_array($post['supplier']??null)?array_filter($post['supplier'],'is_string'):[];}foreach(array_unique(array_column($plans,'MaKeHoach')) as $k):?><label><input type="checkbox" name="plans[]" value="<?=$e($k)?>" <?=in_array($k,$selected)?'checked':''?>><?=$e($k)?></label><?php endforeach;?><p class="muted">Tổng hợp theo mã hàng HH. Phiếu đặt hàng hiện không có cột biến thể; đối chiếu biến thể trong kế hoạch trước khi gửi. Chỉ chọn được NCC có báo giá đúng mã HH.</p><table><tr><th>Nguyên liệu</th><th>Số lượng</th><th>Nhà cung cấp / đơn giá</th><th>Thành tiền</th></tr><?php foreach($db->rows('SELECT DISTINCT h.MaHang AS MaNguyenLieu,h.TenHang AS TenNguyenLieu FROM hanghoa h JOIN chitietkehoachsanxuat c ON c.MaHangHoa=h.MaHang ORDER BY h.MaHang') as $r):$k=$r['MaNguyenLieu'];?><tr data-material="<?=$e($k)?>"><td><?=$e($k.' - '.$r['TenNguyenLieu'])?></td><td class="qty">0</td><td><select name="supplier[<?=$e($k)?>]"><option value="" data-price="0">Chọn NCC (cần báo giá đúng mã HH)</option><?php foreach($db->rows('SELECT b.*,n.TenNhaCungCap FROM baogia b JOIN nhacungcap n USING(MaNhaCungCap) WHERE MaNguyenLieu=?',[$k]) as $n):?><option data-price="<?=$e($n['DonGia'])?>" value="<?=$e($n['MaNhaCungCap'])?>" <?=($old[$k]??'')===$n['MaNhaCungCap']?'selected':''?>><?=$e($n['TenNhaCungCap'].' - '.$n['DonGia'])?></option><?php endforeach;?></select></td><td class="money">0</td></tr><?php endforeach;?></table><p class="money-total">Tổng giá trị: <strong id="total">0</strong> đ</p><script>const plans=<?=json_encode($plans,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;function calc(){let ids=[...document.querySelectorAll('[name="plans[]"]:checked')].map(x=>x.value),total=0;document.querySelectorAll('[data-material]').forEach(r=>{let q=plans.filter(p=>ids.includes(p.MaKeHoach)&&p.MaNguyenLieu===r.dataset.material).reduce((s,p)=>s+Number(p.SoLuongCanXuat),0),v=q*Number(r.querySelector('select').selectedOptions[0].dataset.price);r.querySelector('.qty').textContent=q;r.querySelector('.money').textContent=v.toLocaleString('vi-VN');total+=v});document.getElementById('total').textContent=total.toLocaleString('vi-VN')}document.getElementById('duyform').addEventListener('change',calc);calc();</script>
<?php elseif($mode==='receive'):?><label>Thành phẩm <select name="goods" required><option value="">Chọn thành phẩm</option><?php foreach($db->rows("SELECT h.* FROM hanghoa h JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc WHERE d.maloaihang=2 AND COALESCE(h.trangThai,'Hoạt động') IN ('Hoạt động','HOAT_DONG') ORDER BY h.MaHang") as $r):?><option value="<?=$e($r['MaHang'])?>" <?=$val('goods',$ds[0]['MaHang']??'')===$r['MaHang']?'selected':''?>><?=$e($r['MaHang'].' - '.$r['TenHang'].' - '.($r['kieuDang']??'').' - '.$r['DonViTinh'])?></option><?php endforeach;?></select></label><label>Số lượng <input type="number" name="amount" min="1" step="1" max="2147483647" required value="<?=$e($val('amount',$ds[0]['SoLuong']??''))?>"></label><label>Ngày hoàn thành <input type="date" name="completed" required value="<?=$e($val('completed',$row['NgayHoanThanhSanXuat']??''))?>"></label><?php endif;?>
<?php if($mode!=='order'):?><label><?=$mode==='approve'?'Lý do từ chối':'Ghi chú'?> <textarea name="note" maxlength="500"><?=$e($val('note',$mode==='approve'?'':($row['GhiChu']??'')))?></textarea></label><?php endif;?>
<div class="actions"><?php if($mode==='approve'):?><button name="action" value="approve">Phê duyệt</button><button name="action" value="reject">Từ chối</button><?php else:?><button name="action" value="draft">Lưu bản nháp</button><?php if (!$thuGonChinhSua): ?><button name="action" value="send"><?=$mode==='plan'?'Gửi phê duyệt':($mode==='receive'?'Gửi kiểm định':'Xác nhận tạo phiếu')?></button><?php endif; ?><?php if($row):?><button name="action" value="delete" formnovalidate onclick="return confirm('Xóa bản nháp?')">Xóa bản nháp</button><?php endif;endif;?><?php if (!$thuGonChinhSua): ?><a class="btn" href="index.php">Hủy / Quay lại</a><?php endif; ?></div></form></section><?php if($retry && $mode==='plan'):?>
<script>(function(){const msg=<?=json_encode($err,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;let field=null;const f=document.getElementById('duyform');if(!f)return;if(msg==='Chọn xưởng')field=f.elements['workshop'];else if(msg==='Thành phẩm không hợp lệ')field=f.elements['product'];else if(msg==='Ngày kết thúc phải sau ngày bắt đầu')field=f.elements['end'];else if(msg==='Chọn ít nhất một nguyên liệu'||msg==='Nguyên liệu không hợp lệ')field=f.querySelector('input[name^="qty["]');else if(msg==='Ghi chú quá dài')field=f.elements['note'];if(field){field.setAttribute('aria-invalid','true');field.style.borderColor='#a1472e';const hint=document.createElement('span');hint.className='error';hint.textContent=msg;field.insertAdjacentElement('afterend',hint);}})();</script>
<?php endif; ?>
<?php if ($thuGonChinhSua): ?>
    <script>
    (function () {
        const nutChinhSua = document.getElementById('duyEditPlan');
        const khoiChinhSua = document.getElementById('duyPlanEditor');
        const form = document.getElementById('duyform');

        function hienChinhSua(hien) {
            khoiChinhSua.hidden = !hien;
            nutChinhSua.setAttribute('aria-expanded', String(hien));
        }

        nutChinhSua.addEventListener('click', () => hienChinhSua(khoiChinhSua.hidden));
        form.addEventListener('invalid', () => hienChinhSua(true), true);
    })();
    </script>
<?php endif; ?>
<?php endif; ?><?php if($screen!=='list'):?><a class="btn" href="index.php">← Quay lại danh sách</a><?php endif;?>
<?php }catch(Throwable $ex){error_log($ex->getMessage());echo '<p class="error">Không thể tải dữ liệu. Kiểm tra database.</p>';} endif;endif; ?></div></main><?php renderFooter(); ?>
