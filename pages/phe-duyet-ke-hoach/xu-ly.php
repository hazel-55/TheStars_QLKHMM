<?php
declare(strict_types=1);
require_once __DIR__.'/_init.php';
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){http_response_code(405);exit;}
$id=khMaDuongDan($_POST['id']??'');
try {
    khCheckCsrf();
    $action=$_POST['action']??'';$reason=$_POST['lyDo']??'';
    if(!is_string($action)||!is_string($reason))throw new InvalidArgumentException('Dữ liệu không hợp lệ.');
    $pd->xuLy($id,$action,$reason);
    khThongBao('Đã lưu kết quả phê duyệt và thông báo cho KHSX.');khDiChuyen('index.php');
} catch(mysqli_sql_exception $e){error_log($e->getMessage());khThongBao('Không thể cập nhật kết quả phê duyệt. Vui lòng thử lại.','error');}
catch(InvalidArgumentException|RuntimeException $e){khThongBao($e->getMessage(),'error');}
catch(Throwable $e){error_log($e->getMessage());khThongBao('Không thể cập nhật kết quả phê duyệt. Vui lòng thử lại.','error');}
khDiChuyen('chi-tiet.php?id='.rawurlencode($id));
