<?php
$mode='approve';
$root=dirname(__DIR__,2);
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
require_once $root.'/class/common/connect.php';
require_once $root.'/class/leKhanhDuy/pheDuyetKeHoachSanXuat/ctrlPheDuyetKeHoachSanXuat.php';
foreach(['header','sidebar','footer'] as $f)require_once $root.'/components/layout/'.$f.'.php';
$menu=require $root.'/class/common/menuconfig.php';
$db=new PheDuyetKeHoachSanXuat($conn); $controller=new CtrlPheDuyetKeHoachSanXuat($db); $e=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$roles=['plan'=>'KHSX','approve'=>'BGD','order'=>'MUA_HANG','receive'=>'QUAN_LY_XUONG'];
$titles=['plan'=>'Lập kế hoạch sản xuất','approve'=>'Phê duyệt kế hoạch sản xuất','order'=>'Lập phiếu đặt hàng','receive'=>'Lập phiếu yêu cầu nhập thành phẩm'];
$paths=['plan'=>'ke-hoach-san-xuat','approve'=>'phe-duyet-ke-hoach-san-xuat','order'=>'dat-hang','receive'=>'yeu-cau-nhap-thanh-pham'];
$_SESSION['duy_csrf']??=bin2hex(random_bytes(32)); $token=$_SESSION['duy_csrf']; $err='';
try{
 if($_SERVER['REQUEST_METHOD']==='POST'){
  $db->check(hash_equals($token,$_POST['csrf']??''),'Phiên biểu mẫu không hợp lệ');
  if(isset($_POST['login'])){ $u=$db->login($_POST['username']??'',$_POST['password']??'');$db->check($u,'Sai tên đăng nhập hoặc mật khẩu');session_regenerate_id(true);$_SESSION['duy_login']=$u['tenDangNhap'];header('Location: index.php');exit; }
  if(isset($_POST['logout'])){unset($_SESSION['duy_login']);header('Location: index.php');exit;}
 }
 $u=isset($_SESSION['duy_login'])?$db->one('SELECT * FROM nguoidung WHERE tenDangNhap=? AND HoatDong=1',[$_SESSION['duy_login']]):null;
 if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])){$db->check($u,'Hãy đăng nhập');$id=$controller->xuLy($u,$_POST);$_SESSION['duy_flash']='Đã lưu thao tác: '.$id;header('Location: index.php');exit;}
}catch(Throwable $ex){$err=$ex instanceof InvalidArgumentException?$ex->getMessage():'Không thể thực hiện. Vui lòng thử lại.';error_log($ex->getMessage());}
$u=$u??null;$role=$u['VaiTro']??'';$rc=$menu['roles'][$role]??['roleName'=>$role,'items'=>[]];
