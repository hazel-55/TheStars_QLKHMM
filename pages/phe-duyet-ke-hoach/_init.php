<?php
declare(strict_types=1);
// Chỉ dùng localhost; tích hợp session/phân quyền của Kiệt trước khi triển khai chung.
if (!in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true)) {http_response_code(403);exit('Module kiểm thử localhost.');}
require_once __DIR__.'/../ke-hoach-san-xuat/_init.php';
require_once __DIR__.'/../../class/leKhanhDuy/pheDuyetKeHoachSanXuat/ctrlPheDuyet.php';
$pd = new CtrlPheDuyet(new PheDuyetKeHoach($conn));
function pdMoTrang(string $title,bool $inbox=false): void {
    global $khMenu;
    $base=$khMenu['baseUrl'];
    $role=$inbox?'Bộ phận Kế hoạch sản xuất':'Ban Giám đốc';
    renderHeader($title,$role.' (kiểm thử)',$role,$base);
    renderSidebar([
        ['key'=>'pd','label'=>'Phê duyệt kế hoạch','url'=>$base.'/pages/phe-duyet-ke-hoach/index.php','icon'=>'▤'],
        ['key'=>'tb','label'=>'Thông báo KHSX','url'=>$base.'/pages/phe-duyet-ke-hoach/thong-bao.php','icon'=>'▤'],
        ['key'=>'kh','label'=>'Kế hoạch sản xuất','url'=>$base.'/pages/ke-hoach-san-xuat/index.php','icon'=>'▤']
    ],$inbox?'tb':'pd',$role,[]);
    echo '<link rel="stylesheet" href="'.khHtml($base).'/assets/css/nhap-thanh-pham.css?v=1"><main class="app-main"><div class="ntp-wrap">';
    $flash=khLayThongBao();
    if ($flash) echo '<div class="ntp-alert '.($flash[0]==='error'?'error':'success').'">'.khHtml($flash[1]).'</div>';
}
function pdDongTrang(): void {echo '</div></main>';khDongTrang();}
function pdGet(string $key): string {return is_string($_GET[$key]??null)?trim($_GET[$key]):'';}
