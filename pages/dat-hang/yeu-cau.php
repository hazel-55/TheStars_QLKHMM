<?php
$buyScreen=$buyScreen??'requirements';
$root=dirname(__DIR__,2);
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
header('Cache-Control: no-store');
require_once $root.'/class/common/connect.php';
require_once $root.'/class/leKhanhDuy/lapPhieuDatHang/clsphieudathang.php';
require_once $root.'/class/leKhanhDuy/lapPhieuDatHang/clsyeucaudathang.php';
$menu=require $root.'/class/common/menuconfig.php';
$base=rtrim($menu['baseUrl'],'/');
if(($_SESSION['daDangNhap']??false)!==true||empty($_SESSION['tenDangNhap'])||empty($_SESSION['maNguoiDung'])){header('Location: '.$base.'/index.php');exit;}
if(time()-($_SESSION['thoiGianHoatDong']??$_SESSION['thoiGianDangNhap']??time())>=1800){$_SESSION=[];session_regenerate_id(true);header('Location: '.$base.'/index.php?phienHetHan=1');exit;}
$db=new PhieuDatHang($conn);$model=new YeuCauDatHang($db,$conn);
try{$u=$db->one('SELECT * FROM nguoidung WHERE tenDangNhap=? AND HoatDong=1',[$_SESSION['tenDangNhap']]);}catch(Throwable $ex){error_log($ex->getMessage());http_response_code(500);exit('Không thể kiểm tra tài khoản.');}
$warehouseView = $buyScreen === 'history' && ($u['VaiTro'] ?? '') === 'QUAN_LY_KHO';
if(!$u||(string)$u['MaNguoiDung']!==(string)$_SESSION['maNguoiDung']||(!$warehouseView&&$u['VaiTro']!=='MUA_HANG')){http_response_code(403);exit('Bạn không có quyền truy cập chức năng này.');}
$_SESSION['thoiGianHoatDong']=time();
$role=$u['VaiTro'];$rc=$menu['roles'][$role];
$_SESSION['duy_csrf']??=bin2hex(random_bytes(32));$token=$_SESSION['duy_csrf'];
$e=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$n=fn($v)=>number_format((int)$v,0,',','.');
$str=fn($arr,$key)=>is_string($arr[$key]??null)?trim($arr[$key]):'';
$plan=$warehouseView?'':$str($_GET,'plan');$req=$str($_GET,'request');$error='';$input=[];
$page=$buyScreen==='history'?'index.php':'yeu-cau.php';
$status=static function (array $r) use ($model, $buyScreen): string {
    if ($buyScreen === 'history' && isset($r['TrangThaiDonHang'])) {
        return $r['TrangThaiDonHang'];
    }
    return $model->mayConfirm($r) ? 'Chờ lập phiếu' : $r['TrangThai'];
};
$make=!$warehouseView&&$buyScreen==='history'&&$str($_GET,'make')==='1';$supplier=[];$price=[];
$money=fn($v)=>str_replace('.', ',', preg_replace('/\.0+$|(?<=\.[1-9])0$/', '', (string)$v)).' VNĐ';
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        if(!is_string($_POST['csrf']??null)||!hash_equals($token,$_POST['csrf']))throw new InvalidArgumentException('Phiên biểu mẫu không hợp lệ.');
        $action=$str($_POST,'action');
        if ($warehouseView) {
            $id = $model->warehouseAction($str($_POST, 'request'), $u, $action);
            $_SESSION['duy_buy_flash'] = $action === 'receive_order'
                ? 'Đã xác nhận nhận hàng cho phiếu ' . $id . '.'
                : 'Đã gửi phiếu ' . $id . ' đến danh sách Phiếu yêu cầu kiểm định.';
            header('Location: index.php', true, 303);
            exit;
        }
        if($action==='create'){
            $plan=$str($_POST,'plan');$req='';$input=is_array($_POST['qty']??null)?$_POST['qty']:[];
            $id=$model->send($plan,$u,$input);
            $_SESSION['duy_buy_flash']='Đã lưu yêu cầu '.$id.'. Mở chi tiết để lập phiếu đặt hàng.';
            header('Location: index.php',true,303);exit;
        }
        if($action==='confirm_order'){
            $req=$str($_POST,'request');$make=true;
            $supplier=is_array($_POST['supplier']??null)?$_POST['supplier']:[];$price=is_array($_POST['price']??null)?$_POST['price']:[];
            $model->confirmOrder($req,$u,$supplier,$price);
            $_SESSION['duy_buy_flash']='Đã xác nhận lập phiếu '.$req.'. Đơn đang chờ nhận hàng.';
            header('Location: index.php',true,303);exit;
        }
        throw new InvalidArgumentException('Thao tác không hợp lệ.');
    }catch(Throwable $ex){error_log($ex->getMessage());$error=$ex instanceof InvalidArgumentException?$ex->getMessage():'Không thể lưu phiếu. Kiểm tra dữ liệu hoặc thử lại.';}
}
$flash=$_SESSION['duy_buy_flash']??'';unset($_SESSION['duy_buy_flash']);
$title=$warehouseView?'Danh sách đơn đặt hàng':'Lập phiếu đặt hàng';
$activeMenu = $warehouseView ? 'quan-ly-hang-hoa' : 'dat-hang-nha-cung-cap';
foreach(['header','sidebar','footer'] as $f)require_once $root.'/components/layout/'.$f.'.php';
renderHeader($title,$u['HoTen'],$rc['roleName'],$menu['baseUrl']);
renderSidebar($rc['items'],$activeMenu,$rc['roleName'],$menu['bottomItems']??[]);
?>
<style>
.duy-buy .status-filter{padding:9px;border:1px solid #d5dfe7;border-radius:6px;background:#fff;color:inherit;font:inherit}
.duy-buy{font-family:"Segoe UI",Arial,sans-serif;color:#253c50}.duy-buy h1{font-size:27px;margin:0 0 10px}.duy-buy h2{font-size:19px;margin:0 0 16px}.duy-buy .muted,.duy-buy small{color:#718497}.duy-buy small{display:block;margin-top:4px}.duy-buy section{background:white;border:1px solid #e0e8ee;border-radius:10px;padding:22px;margin:20px 0;overflow-x:auto}.duy-buy table{width:100%;border-collapse:collapse}.duy-buy td,.duy-buy th{padding:14px 12px;border-bottom:1px solid #e7edf2;text-align:left;vertical-align:middle}.duy-buy th{background:#f5f8fa;color:#718497;font-size:13px}.duy-buy .btn,.duy-buy button{display:inline-block;padding:10px 15px;border:1px solid #d5dfe7;border-radius:6px;background:#fff;color:#28536a;text-decoration:none;cursor:pointer;font:inherit}.duy-buy .primary{background:#087f85;color:white;border-color:#087f85}.duy-buy .actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:15px 0}.duy-buy input{padding:9px;border:1px solid #d5dfe7;border-radius:6px;max-width:125px;font:inherit}.duy-buy .tag{display:inline-block;padding:5px 9px;border-radius:5px;background:#edf3f7;color:#28536a;white-space:nowrap}.duy-buy .good,.duy-buy .success{background:#e3f3eb;color:#26734f}.duy-buy .bad,.duy-buy .error{background:#fff0e9;color:#a1472e}.duy-buy .error,.duy-buy .success{padding:12px;border-radius:6px}.duy-buy .cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:12px;margin:14px 0 22px}.duy-buy .cards div{background:#f1f6f8;border-radius:6px;padding:12px}.duy-buy .cards strong{display:block;margin-top:6px}.duy-buy .num{text-align:right;white-space:nowrap}.duy-buy .empty{text-align:center;color:#718497}
.duy-buy .waiting-receipt{background:#fff3cd;color:#664d03}
</style>
<main class="app-main"><div class="duy-buy">
<h1><?=$e($title)?></h1><?php if(!$warehouseView):?><p class="muted">Quản lý phiếu đặt hàng và nhu cầu nguyên liệu từ kế hoạch sản xuất đã duyệt.</p><?php endif;?>
<div class="actions">
<?php if($warehouseView):?><a class="btn" href="../quan-ly-hang-hoa/index.php">Quay lại danh sách hàng hóa</a><?php if($req!==''):?><a class="btn" href="index.php">Danh sách đơn đặt hàng</a><?php endif;?>
<?php else:?><a class="btn <?=$buyScreen==='requirements'?'primary':''?>" href="yeu-cau.php">Danh sách yêu cầu</a><a class="btn <?=$buyScreen==='history'?'primary':''?>" href="index.php">Lịch sử lập phiếu đặt hàng</a><?php endif;?>
</div>
<?php if($flash):?><p class="success" role="status"><?=$e($flash)?></p><?php endif;if($error):?><p class="error" role="alert"><?=$e($error)?></p><?php endif;?>
<?php try{if($req!==''){
 $r=$model->request($req);if(!$r)throw new InvalidArgumentException('Không tìm thấy phiếu.');$order=$model->confirmed($req);
 $r['TrangThaiDonHang']=$order['TrangThai']??null;
 if ($warehouseView && !in_array($order['TrangThai'] ?? null, ['Chờ gửi', 'Chờ nhận hàng', 'Đã nhận hàng'], true)) {
     throw new InvalidArgumentException('Phiếu đặt hàng chưa sẵn sàng để theo dõi.');
 }
 $ds=$model->details($req);
 if($make&&$model->mayConfirm($r)){
 $lines=YeuCauDatHang::orderLines($ds);$ncc=$model->suppliers();$quotes=$model->quoteMap();
?>
<section><h2>Tạo mới - <?=$e($r['MaKeHoach'])?></h2><p><strong>Nguyên liệu cần đặt hàng</strong></p><p class="muted">Số lượng lấy từ SL đặt đã lưu. Chọn nhà cung cấp có báo giá theo mã HH. Đơn giá lấy từ bảng báo giá. Dữ liệu báo giá mẫu chỉ dùng kiểm thử, cần xác minh trước khi mua thật.</p>
<form method="post" action="index.php?request=<?=rawurlencode($req)?>&amp;make=1" onsubmit="return confirm('Xác nhận lập phiếu và chuyển đơn sang Chờ nhận hàng?')"><input type="hidden" name="csrf" value="<?=$e($token)?>"><input type="hidden" name="request" value="<?=$e($req)?>">
<table><thead><tr><th>Nguyên liệu</th><th class="num">Số lượng</th><th>Nhà cung cấp / đơn giá</th><th class="num">Thành tiền</th></tr></thead><tbody>
<?php foreach($lines as $h=>$d):?><tr class="duy-order-line" data-qty="<?=$e($d['SoLuong'])?>"><td><?=$e($h.' - '.$d['TenHang'])?><small><?=$e(implode(' / ',$d['variants']))?></small></td><td class="num"><?=$n($d['SoLuong'])?> <?=$e($d['DonViTinh'])?></td><td><select required name="supplier[<?=$e($h)?>]" class="duy-ncc" style="padding:10px;border:1px solid #d5dfe7;border-radius:6px;width:100%"><option value="">Chọn nhà cung cấp</option><?php foreach($ncc as $v):$code=$v['MaNhaCungCap'];$q=$quotes[$h][$code]??'';?><option value="<?=$e($code)?>" data-price="<?=$e($q)?>" <?=$q===''?'disabled':''?> <?=($supplier[$h]??'')===$code?'selected':''?>><?=$e($v['TenNhaCungCap'].($q!==''?' / '.$money($q):' / Chưa có báo giá'))?></option><?php endforeach;?></select><input readonly required class="duy-price" name="price[<?=$e($h)?>]" type="number" min="0.01" max="999999999999.99" step="0.01" placeholder="Đơn giá (VNĐ)" style="max-width:100%;width:100%;margin-top:8px" value="<?=$e(is_string($price[$h]??null)?$price[$h]:'')?>"><small class="duy-price-note"></small></td><td class="num duy-line-total">—</td></tr><?php endforeach;?></tbody></table><p class="num" style="padding:16px;background:#edf5f6">Tổng tiền: <strong id="duy-order-total">—</strong></p><div class="actions"><button class="primary" name="action" value="confirm_order" <?=(!$lines||!$ncc)?'disabled':''?>>Xác nhận lập phiếu</button><a class="btn" href="index.php?request=<?=rawurlencode($req)?>">Quay lại</a></div></form></section>
<script>
(()=>{const rows=[...document.querySelectorAll('.duy-order-line')],amount=new Intl.NumberFormat('vi-VN',{maximumFractionDigits:2}),fmt={format:value=>amount.format(value)+' VNĐ'};function total(){let sum=0,ok=rows.length>0;for(const r of rows){const s=r.querySelector('.duy-ncc'),p=r.querySelector('.duy-price'),v=Number(p.value),valid=s.value&&p.value&&Number.isFinite(v)&&v>0;const t=v*Number(r.dataset.qty);r.querySelector('.duy-line-total').textContent=valid?fmt.format(t):'—';if(valid)sum+=t;else ok=false;}document.getElementById('duy-order-total').textContent=ok?fmt.format(sum):'—';}for(const r of rows){const s=r.querySelector('.duy-ncc'),p=r.querySelector('.duy-price'),note=r.querySelector('.duy-price-note');function update(clear){const q=s.selectedOptions[0]?.dataset.price||'';p.readOnly=true;if(q)p.value=q;else p.value='';note.textContent=q?'Đơn giá từ báo giá':'Chọn báo giá hợp lệ';total();}s.addEventListener('change',()=>update(true));p.addEventListener('input',total);update(false);}})();
</script>
<?php }else{
?>
<section><h2>Chi tiết phiếu <?=$e($r['MaYeuCau'])?></h2><div class="cards"><div>Mã kế hoạch<strong><?=$e($r['MaKeHoach'])?></strong></div><div>Người lập<strong><?=$e($r['MaNguoiLap'])?></strong></div><div>Ngày gửi<strong><?=$e($r['NgayGui'])?></strong></div><div>Trạng thái<strong><span class="tag <?=$status($r)==='Chờ nhận hàng'?'waiting-receipt':' '?>"><?=$e($status($r))?></span></strong></div></div>
<table><thead><tr><th>Nguyên liệu / biến thể</th><th>ĐVT</th><th class="num">SL theo kế hoạch</th><th class="num">SL đặt</th></tr></thead><tbody>
<?php foreach($ds as $d):?><tr><td><?=$e($d['MaHang'].' - '.$d['TenHang'])?><small><?=$e($d['MaBienThe']?($d['MaBienThe'].' / '.$d['mauSac'].' / '.$d['kichThuoc']):'Không chỉ định biến thể')?></small></td><td><?=$e($d['DonViTinh'])?></td><td class="num"><?=$n($d['SoLuongCan'])?></td><td class="num"><?=$n($d['SoLuongDat']??$d['SoLuongThieu'])?><?php if($d['SoLuongDat']===null):?><small>Phiếu cũ: lấy SL thiếu đã lưu</small><?php endif;?></td></tr><?php endforeach;?>
<?php if(!$ds):?><tr><td colspan="4" class="empty">Phiếu chưa có chi tiết.</td></tr><?php endif;?></tbody></table>
<?php if($order):?><h2 style="margin-top:20px">Nhà cung cấp và đơn giá</h2><table><thead><tr><th>Nguyên liệu</th><th>Nhà cung cấp</th><th class="num">SL đặt</th><th class="num">Đơn giá</th><th class="num">Thành tiền</th></tr></thead><tbody><?php foreach($model->orderDetails($req) as $d):?><tr><td><?=$e($d['MaNguyenLieu'].' - '.$d['TenHang'])?></td><td><?=$e($d['TenNhaCungCap'])?></td><td class="num"><?=$n($d['SoLuong'])?></td><td class="num"><?=$money($d['DonGia'])?></td><td class="num"><?=$money($d['ThanhTien'])?></td></tr><?php endforeach;?></tbody></table><p class="num"><strong>Tổng tiền: <?=$money($order['TongGiaTri'])?></strong></p><?php endif;?>
<?php if(!$warehouseView&&$ds&&$model->mayConfirm($r)):?><div class="actions"><a class="btn primary" href="index.php?request=<?=rawurlencode($req)?>&amp;make=1">Lập phiếu</a></div><?php endif;?>
<?php if ($warehouseView && ($order['TrangThai'] ?? null) === 'Chờ nhận hàng'): ?>
    <form method="post" action="index.php" class="actions" onsubmit="return confirm('Xác nhận đã nhận đủ hàng theo phiếu đặt hàng?')">
        <input type="hidden" name="csrf" value="<?=$e($token)?>">
        <input type="hidden" name="request" value="<?=$e($req)?>">
        <button class="primary" name="action" value="receive_order">Xác nhận đã nhận hàng</button>
    </form>
<?php elseif ($buyScreen === 'history' && !$warehouseView && $order): ?>
    <div class="actions"><a class="btn" href="chi-tiet.php?id=<?=rawurlencode($req)?>">In phiếu nhà cung cấp</a></div>
<?php endif; ?>
</section>
<?php }}elseif($plan!==''){
 $p=$model->overview()[$plan]??null;if(!$p)throw new InvalidArgumentException('Không tìm thấy kế hoạch đã duyệt.');$can=!$p['request']&&!$p['order']&&!$p['errors']&&$p['shortages'];
 $saved=[];if($p['request'])foreach($model->details($p['request']['MaYeuCau']) as $d)$saved[$d['MaHang'].'|'.($d['MaBienThe']??'')]=$d['SoLuongDat']??$d['SoLuongThieu'];
?>
<section><h2>Chi tiết kế hoạch <?=$e($plan)?></h2><div class="cards"><div>Xưởng<strong><?=$e($p['TenXuong']??$p['MaXuong'])?></strong></div><div>Phê duyệt<strong>Đã duyệt</strong></div><div>Ngày lập<strong><?=$e($p['NgayLap'])?></strong></div><div>Tổng SL theo kế hoạch<strong><?=$n($p['TongSLNguyenLieu'])?></strong></div></div>
<?php foreach($p['errors'] as $msg):?><p class="error"><?=$e($msg)?></p><?php endforeach;?>
<form method="post" action="yeu-cau.php?plan=<?=rawurlencode($plan)?>" onsubmit="return confirm('Xác nhận lưu yêu cầu đặt hàng?')"><input type="hidden" name="csrf" value="<?=$e($token)?>"><input type="hidden" name="plan" value="<?=$e($plan)?>">
<table><thead><tr><th>Nguyên liệu / biến thể</th><th>ĐVT</th><th class="num">SL theo kế hoạch</th><th>SL đặt</th><th>Trạng thái</th></tr></thead><tbody>
<?php foreach($p['lines'] as $d):$key=YeuCauDatHang::lineKey($d);?><tr><td><?=$e($d['MaHangHoa'].' - '.$d['TenHang'])?><small><?=$e($d['MaBienThe']?($d['MaBienThe'].' / '.$d['mauSac'].' / '.$d['kichThuoc']):'Không chỉ định biến thể')?></small></td><td><?=$e($d['DonViTinh'])?></td><td class="num"><?=$n($d['SoLuongCanXuat'])?></td><td><?php if($can&&$d['SoLuongThieu']>0):?><input type="number" min="1" max="2147483647" step="1" required aria-label="SL đặt <?=$e($key)?>" name="qty[<?=$e($key)?>]" value="<?=$e(is_string($input[$key]??null)?$input[$key]:'')?>"><?php else:?><?=$n($saved[$key]??0)?><?php endif;?></td>
<td><?php if($d['SoLuongThieu']>0):?><span class="tag bad">Thiếu <?=$n($d['SoLuongThieu'])?> <?=$e($d['DonViTinh'])?></span><?php else:?><span class="tag good">Đủ</span><?php endif;?></td></tr><?php endforeach;?></tbody></table>
<div class="actions"><?php if($can):?><button class="primary" name="action" value="create">Lưu yêu cầu</button><?php elseif($p['request']):?><a class="btn" href="index.php?request=<?=rawurlencode($p['request']['MaYeuCau'])?>">Xem phiếu đã lập</a><?php elseif($p['order']):?><p>Đã có phiếu NCC <?=$e($p['order']['MaPhieu'])?>.</p><?php elseif(!$p['errors']):?><p class="success">Kho đủ nguyên liệu, không cần lập phiếu.</p><?php endif;?></div></form></section>
<?php }elseif($buyScreen==='requirements'){
 $overview=$model->overview();$list=array_filter($overview,fn($p)=>!$p['errors']);$q=$str($_GET,'q');if($q!=='')$list=array_filter($list,fn($p)=>stripos($p['MaKeHoach'],$q)!==false);
?>
<section><h2>Danh sách kế hoạch sản xuất đã duyệt</h2><form class="actions" method="get" action="yeu-cau.php"><input name="q" placeholder="Mã kế hoạch" value="<?=$e($q)?>"><button>Tìm kiếm</button></form><table><thead><tr><th>Mã kế hoạch</th><th>Xưởng</th><th>Ngày lập</th><th>Phê duyệt</th><th class="num">Tổng SL theo kế hoạch</th><th>Trạng thái mua</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach($list as $p):
    $st=$p['request']?$status($p['request']):($p['order']?'Đã có phiếu NCC':($p['shortages']?'Chưa lập yêu cầu':'Không cần đặt hàng'));
?><tr><td><strong><?=$e($p['MaKeHoach'])?></strong></td><td><?=$e($p['TenXuong']??$p['MaXuong'])?></td><td><?=$e($p['NgayLap'])?></td><td><span class="tag good">Đã duyệt</span></td><td class="num"><?=$n($p['TongSLNguyenLieu'])?></td><td><span class="tag <?=$st==='Chưa lập yêu cầu'?'bad':(in_array($st,['Đã duyệt','Không cần đặt hàng'],true)?'good':'')?>"><?=$e($st)?></span></td><td><a class="btn" href="yeu-cau.php?plan=<?=rawurlencode($p['MaKeHoach'])?>">Xem chi tiết</a></td></tr><?php endforeach;if(!$list):?><tr><td colspan="7" class="empty">Không có kế hoạch đã duyệt phù hợp.</td></tr><?php endif;?></tbody></table><small>Tổng SL là tổng số lượng các dòng nguyên liệu trong kế hoạch, không quy đổi đơn vị tính.</small></section>
<?php $invalid=array_filter($overview,fn($p)=>$p['errors']);if($invalid):?><section><h2>Kế hoạch cần kiểm tra dữ liệu</h2><?php foreach($invalid as $p):?><p><?=$e($p['MaKeHoach'])?>: <?=$e(implode('; ',$p['errors']))?></p><?php endforeach;?></section><?php endif;?>
<?php } else {
    $rows = $model->requests($warehouseView);

    $q = $str($_GET, 'q');
    $selectedStatus = $buyScreen === 'history' ? $str($_GET, 'status') : '';
    $rowStatuses = array_map($status, $rows);
    $statusOptions = array_unique($rowStatuses);
    $rows = array_filter($rows, function ($row, $key) use ($q, $selectedStatus, $rowStatuses) {
        return ($selectedStatus === '' || $rowStatuses[$key] === $selectedStatus)
            && ($q === '' || stripos($row['MaYeuCau'], $q) !== false || stripos($row['MaKeHoach'], $q) !== false);
    }, ARRAY_FILTER_USE_BOTH);
?>
<section>
    <?php if (!$warehouseView): ?>
        <h2>Lịch sử lập phiếu đặt hàng</h2>
    <?php endif; ?>
    <form class="actions" method="get" action="<?=$e($page)?>">
        <input name="q" placeholder="Mã phiếu / KH" aria-label="Mã phiếu / KH" value="<?=$e($q)?>">
        <?php if ($buyScreen === 'history'): ?>
            <select class="status-filter" name="status" aria-label="Trạng thái">
                <option value="">Tất cả trạng thái</option>
                <?php foreach ($statusOptions as $option): ?>
                    <option value="<?=$e($option)?>" <?=$selectedStatus === $option ? 'selected' : ''?>><?=$e($option)?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <button type="submit">Tìm kiếm</button>
    </form>
<table><thead><tr><th>Mã phiếu</th><th>Mã kế hoạch</th><th>Xưởng</th><th>Ngày gửi</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($rows as $key => $r): $st = $rowStatuses[$key]; ?>
    <tr>
        <td><strong><?=$e($r['MaYeuCau'])?></strong></td>
        <td><?=$e($r['MaKeHoach'])?></td>
        <td><?=$e($r['TenXuong'] ?? '')?></td>
        <td><?=$e($r['NgayGui'])?></td>
        <td><span class="tag <?=$st === 'Chờ nhận hàng' ? 'waiting-receipt' : (in_array($st, ['Đã duyệt', 'Đã nhận hàng'], true) ? 'good' : '')?>"><?=$e($st)?></span></td>
        <td>
            <a class="btn" href="<?=$e($page)?>?request=<?=rawurlencode($r['MaYeuCau'])?>">Xem chi tiết</a>
            <?php if ($warehouseView && $r['TrangThaiDonHang'] === 'Chờ nhận hàng'): ?>
                <form method="post" action="index.php" class="actions" onsubmit="return confirm('Xác nhận đã nhận đủ hàng theo phiếu đặt hàng?')">
                    <input type="hidden" name="csrf" value="<?=$e($token)?>">
                    <input type="hidden" name="request" value="<?=$e($r['MaYeuCau'])?>">
                    <button class="primary" name="action" value="receive_order">Xác nhận đã nhận hàng</button>
                </form>
            <?php elseif ($warehouseView && $r['TrangThaiDonHang'] === 'Chờ gửi'): ?>
                <small>Chưa gửi nhà cung cấp.</small>
            <?php elseif ($warehouseView && $r['TrangThaiDonHang'] === 'Đã nhận hàng'): ?>
                <?php if ($r['MaPhieuKiemDinh']): ?>
                    <small>Đã gửi kiểm định · <?=$e($r['MaPhieuKiemDinh'])?></small>
                <?php else: ?>
                    <form method="post" action="index.php" class="actions">
                        <input type="hidden" name="csrf" value="<?=$e($token)?>">
                        <input type="hidden" name="request" value="<?=$e($r['MaYeuCau'])?>">
                        <button class="primary" name="action" value="send_inspection">Gửi kiểm định</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </td>
    </tr>
<?php endforeach;if(!$rows):?><tr><td colspan="6" class="empty">Chưa có phiếu.</td></tr><?php endif;?></tbody></table></section>
<?php }}catch(Throwable $ex){error_log('Đặt hàng: '.$ex->getMessage());?><p class="error" role="alert"><?=$e($ex instanceof InvalidArgumentException?$ex->getMessage():'Không thể tải dữ liệu đặt hàng. Vui lòng thử lại.')?></p><?php }?>
</div></main><?php renderFooter();?>
