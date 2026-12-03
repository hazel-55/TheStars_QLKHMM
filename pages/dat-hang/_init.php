<?php
declare(strict_types=1);
if(!in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true)){http_response_code(403);exit('Chỉ kiểm thử localhost.');}
require_once __DIR__.'/../ke-hoach-san-xuat/_init.php';
require_once __DIR__.'/../../class/leKhanhDuy/lapPhieuDatHang/ctrlDatHang.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$dh=new CtrlDuyDatHang(new DuyDatHang($conn));
function dhOpen(string $title,bool $ncc=false):void {global $khMenu;$base=$khMenu['baseUrl'];$role=$ncc?'Nhà cung cấp (demo)':'Bộ phận Mua hàng (demo)';renderHeader($title,$role,$role,$base);renderSidebar([['key'=>'dh','label'=>'Phiếu đặt hàng','url'=>$base.'/pages/dat-hang/index.php','icon'=>'▤'],['key'=>'ncc','label'=>'Phiếu gửi nhà cung cấp','url'=>$base.'/pages/dat-hang/nha-cung-cap.php','icon'=>'▤'],['key'=>'kh','label'=>'Kế hoạch sản xuất','url'=>$base.'/pages/ke-hoach-san-xuat/index.php','icon'=>'▤']],$ncc?'ncc':'dh',$role,[]);echo '<link rel="stylesheet" href="'.khHtml($base).'/assets/css/nhap-thanh-pham.css?v=1"><main class="app-main"><div class="ntp-wrap">';$f=khLayThongBao();if($f)echo '<div class="ntp-alert '.($f[0]==='error'?'error':'success').'">'.khHtml($f[1]).'</div>';}
function dhClose():void {echo '</div></main>';khDongTrang();}
function dhMoney(mixed $n):string{return number_format((float)$n,2,',','.');}
function dhError(Throwable $e):void {error_log('[UC23] '.$e->getMessage());khThongBao($e instanceof mysqli_sql_exception?'Không thể lưu hoặc tải dữ liệu. Kiểm tra database.':($e instanceof RuntimeException||$e instanceof InvalidArgumentException?$e->getMessage():'Thao tác thất bại.'),'error');}
