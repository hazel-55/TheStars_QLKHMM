<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$dir = realpath($argv[1] ?? '');
require_once __DIR__.'/fixture/connection.php';
foreach (glob("$dir/class/tranTrungKien/*/cls*.php") as $file) require_once $file;

function check(bool $ok, string $msg): void {
    if (!$ok) throw new RuntimeException($msg);
}
function sql(string $q, array $args = []) {
    return kienDb()->execute_query($q, $args);
}
function scalar(string $q, array $args = []) {
    return sql($q,$args)->fetch_row()[0];
}
function rejected(callable $do, string $message): void {
    try { $do(); }
    catch (InvalidArgumentException|DomainException $e) {
        check(str_contains($e->getMessage(),$message),$e->getMessage());
        return;
    }
    throw new RuntimeException("Thao tác phải bị từ chối: $message");
}
function sheet(string $action='gui', string $wh='A', int $actual=98, int $discard=2): string {
    global $lap;
    $item=$lap->layHangTon($wh)['V1'];
    return $lap->luu('BKK',['hanhDong'=>$action,'maKho'=>$wh,'giaiTrinhTongThe'=>'Giải trình thử',
        'items'=>['V1'=>['selected'=>1,'phienBanTonLucChot'=>$item['phienBanTon'],
            'tonLucHienThi'=>$item['soLuongTon'],'soLuongThucTe'=>(string)$actual,
            'soLuongHangLoiTieuHuy'=>(string)$discard,'tinhTrangHangHoa'=>'Đã kiểm',
            'lyDoChenhLech'=>'Kiểm lại','lyDoTieuHuy'=>'Hư','hinhThucTieuHuy'=>'Hủy',
            'noiDungGiaiTrinh'=>'Giải trình thử']]]); 
}
function page(string $slug,string $who,array $query=[],int $expected=200): string {
    global $dir;
    $proc=proc_open([PHP_BINARY,__DIR__.'/fixture/render.php',$dir,$slug,$who,http_build_query($query)],
        [1=>['pipe','w']],$pipes);
    $out=stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    check(proc_close($proc)===0,"PHP lỗi khi mở $slug");
    [$status,$html]=json_decode($out,true,512,JSON_THROW_ON_ERROR);
    check($status===$expected,"$slug trả $status, mong đợi $expected");
    return $html;
}
function badge(string $id,string $status,string $color): void {
    $html=page('lap-phieu-kiem-ke','BKK');
    preg_match_all('~<tr\b[^>]*>.*?</tr>~su',$html,$matches);
    $rows=array_filter($matches[0],fn($row)=>str_contains($row,$id) && str_contains($row,'data-trang-thai="'.$status.'"'));
    check(count($rows)===1,"Không tìm thấy trạng thái của $id");
    $file='assets/css/trang-thai-kiem-ke.css';
    check(str_contains($html,$file),'Trang chưa nạp CSS trạng thái');
    $css=file_get_contents($file);
    check((bool)preg_match('~\[data-trang-thai="'.preg_quote($status,'~').'"\]\s*\{[^}]*background-color:\s*'.preg_quote($color,'~').'\b~iu',$css),'Sai màu nền trạng thái');
}
function stock(): float {return (float)scalar("SELECT soLuongTon FROM tonkho WHERE maKho='A' AND maBienThe='V1'");}
function history(string $id): int {return (int)scalar('SELECT COUNT(*) FROM lichsubiendongtonkho WHERE maPhieuKiemKe=?',[$id]);}
function entry(string $sku,string $type,int $before,int $after,string $day,string $wh='A'): void {
    $key=bin2hex(random_bytes(8));
    sql("INSERT INTO lichsubiendongtonkho(maKho,maBienThe,loaiBienDong,khoaSuKien,maChungTu,soLuongTruoc,soLuongSau,thoiGian,maNguoiThucHien)
         VALUES(?,?,?,?,?,?,?,?,'GD')",[$wh,$sku,$type,$key,$key,$before,$after,$day]);
}

$cases=[];
$cases['KK01']=function() {
    global $lap;
    $id=sheet('nhap'); $p=$lap->layPhieu($id,'BKK');
    check($p['trangThai']==='Nháp' && $p['maKho']==='A' && count($p['chiTiet'])===1 &&
        (float)$p['chiTiet']['V1']['soLuongThucTe']===98.0,'Sai dữ liệu mở lại bản nháp');
};
$cases['KK02']=function() {
    global $lap;
    $p=$lap->layPhieu(sheet(),'BKK'); $d=$p['chiTiet']['V1'];
    check($p['trangThai']==='Chờ phê duyệt' && (float)$d['soLuongThucTeConLai']===96.0 &&
        (float)$d['soLuongChenhLech']===-4.0 && stock()===100.0,'Sai trạng thái, tồn hoặc chênh lệch khi gửi');
};
$cases['KK03']=function() {
    rejected(fn()=>sheet('gui','A',5,6),'không được lớn hơn');
    check((int)scalar('SELECT COUNT(*) FROM phieukiemke')===0 && stock()===100.0,'Đã lưu phiếu không hợp lệ');
};
$cases['GD01']=function() {
    global $gd;
    $id=sheet(); $gd->xuLy($id,'GD','approve','');
    $p=$gd->phieu($id);
    $l=sql('SELECT * FROM lichsubiendongtonkho WHERE maPhieuKiemKe=?',[$id])->fetch_assoc();
    check($p['trangThai']==='Đã phê duyệt' && $p['maNguoiXuLy']==='GD' && !empty($p['thoiGianXuLy'])
        && stock()===96.0 && history($id)===1 && (float)$l['soLuongThayDoi']===-4.0
        && $l['maNguoiThucHien']==='GD' && !empty($l['thoiGian']),'Sai dữ liệu phê duyệt hoặc lịch sử');
    badge($id,'Đã phê duyệt','#dcfce7');
};
$cases['GD02']=function() {
    global $gd;
    $id=sheet(); rejected(fn()=>$gd->xuLy($id,'GD','reject',''),'Nhập lý do');
    check($gd->phieu($id)['trangThai']==='Chờ phê duyệt','Phiếu đổi trạng thái khi thiếu lý do');
    $gd->xuLy($id,'GD','reject','Đếm lại'); $p=$gd->phieu($id);
    check($p['trangThai']==='Từ chối' && $p['lyDoTuChoi']==='Đếm lại' && stock()===100.0 && history($id)===0,'Sai kết quả từ chối');
    badge($id,'Từ chối','#fee2e2');
};
$cases['GD03']=function() {
    global $gd;
    $id=sheet(); $gd->xuLy($id,'GD','approve','');
    rejected(fn()=>$gd->xuLy($id,'GD','approve',''),'không còn chờ');
    check(stock()===96.0 && history($id)===1,'Xử lý lặp làm thay đổi tồn hoặc lịch sử');
};
$cases['GD04']=function() {
    global $gd;
    $id=sheet('gui','A',96,2);
    sql("UPDATE tonkho SET soLuongTon=112, phienBan=COALESCE(phienBan,0)+1 WHERE maKho='A' AND maBienThe='V1'");
    $gd->xuLy($id,'GD','approve','');
    $log=sql('SELECT soLuongTruoc, soLuongSau FROM lichsubiendongtonkho WHERE maPhieuKiemKe=?',[$id])->fetch_assoc();
    check(stock()===94.0 && (float)$log['soLuongTruoc']===112.0 && (float)$log['soLuongSau']===94.0
        && (float)scalar("SELECT soLuongTon FROM tonkho WHERE maKho='B' AND maBienThe='V1'")===70.0,
        'Sai tồn kho hoặc lịch sử khi tồn thay đổi sau lúc gửi phiếu');
};
$cases['TD01']=function() {
    global $gd,$td;
    $a=sheet(); $gd->xuLy($a,'GD','approve','');
    $b=sheet(); $gd->xuLy($b,'GD','reject','Đếm lại');
    foreach (['Đã phê duyệt'=>$a,'Từ chối'=>$b] as $status=>$id) {
        check(array_column($td->danhSach('QL','A',$status),'maPhieuKiemKe')===[$id],'Sai danh sách theo trạng thái');
        $p=$td->phieu('QL',$id); $d=$td->chiTiet('QL',$id)[0];
        check($p['trangThai']===$status && (float)$d['soLuongThucTe']===98.0,'Sai chi tiết');
        if ($id===$b) check($p['lyDoTuChoi']==='Đếm lại','Sai lý do từ chối');
        else check((float)$d['tonSauDieuChinh']===96.0,'Sai tồn sau điều chỉnh');
    }
};
$cases['TD02']=function() {
    global $gd,$td;
    $id=sheet('gui','B',70,0); $gd->xuLy($id,'GD','approve','');
    check($td->phieu('QL',$id)===null && $td->chiTiet('QL',$id)===[],'Lộ chi tiết kho ngoài phân công');
    $html=page('bao-cao-ton-kho','QL',['tab'=>'kiem-ke','ma'=>$id],404);
    check(!str_contains($html,'Giải trình thử'),'Trang vẫn hiện nội dung phiếu ngoài kho');
};
$period=['tu'=>'2026-11-01','den'=>'2026-11-28'];
$cases['BC01']=function() {
    global $bc;
    entry('V1','NHAP',90,100,'2026-11-01');
    entry('V2','XUAT',23,20,'2026-11-28 23:59:59');
    entry('V1','DIEU_CHINH_KIEM_KE',102,100,'2026-11-10');
    entry('V1','NHAP',80,100,'2026-11-29');
    entry('V1','NHAP',60,70,'2026-11-11','B');
    $rows=$bc->baoCao('QL','A','','','2026-11-01','2026-11-29');
    check(count($rows)===3,'Sai số biến thể trong kho');
    foreach ($rows as $r) {
        $actual=array_map('floatval',[$r['tongTon'],$r['tongNhap'],$r['tongXuat'],$r['tongDieuChinh']]);
        check($actual===($r['DonViTinh']==='Mét'?[120.0,10.0,3.0,-2.0]:[4.0,0.0,0.0,0.0]),'Sai tổng theo đơn vị');
    }
};
$cases['BC02']=function() {
    global $bc,$period;
    entry('V1','DIEU_CHINH_KIEM_KE',102,100,'2026-11-10');
    $r=$bc->baoCao('QL','A','V1','','2026-11-01','2026-11-29')[0];
    check((float)$r['ton']===100.0 && (float)$r['nhap']===0.0 && (float)$r['xuat']===0.0 && (float)$r['dieuChinh']===-2.0,'Sai số liệu kỳ chỉ có điều chỉnh');
    $html=page('bao-cao-ton-kho','QL',$period+['kho'=>'A','hang'=>'V1']);
    check(str_contains($html,'class="bc-note"') && str_contains($html,'Chưa ghi nhận giao dịch thực nhập hoặc thực xuất'),'Thiếu thông báo');
};
$cases['TQ01']=function() {
    global $tq,$period;
    $all=$tq->doc('','','','2026-11-01','2026-11-29');
    $sum=[];
    foreach ($all as $r) $sum[$r['DonViTinh']]=($sum[$r['DonViTinh']]??0)+(float)$r['ton'];
    check(count(array_unique(array_column($all,'MaKho')))===2 && $sum['Mét']===190.0 && $sum['Cái']===4.0,'Sai tổng tồn toàn hệ thống');
    $filtered=$tq->doc('A','','Vải','2026-11-01','2026-11-29');
    check(count($filtered)===1 && $filtered[0]['MaKho']==='A' && $filtered[0]['MaHang']==='H1'
        && (float)$filtered[0]['ton']===120.0 && $filtered[0]['phanTram']===null,'Sai lọc hoặc hiển thị sức chứa');
    $html=page('bao-cao-tong-quan','GD',$period+['kho'=>'A','nhom'=>'Vải']);
    check(str_contains($html,'Chưa đủ dữ liệu sức chứa hoặc quy đổi') && str_contains($html,'Vải thử')
        && !str_contains($html,'Nút thử') && preg_match('~<th>Mét</th>\s*<td[^>]*>120</td>~u',$html),'Sai bảng tổng hợp trên trang');
};

$fail=0;
try {
    $admin=new mysqli('127.0.0.1',getenv('KIEN_TEST_USER'),getenv('KIEN_TEST_PASS'),null,3306);
    $name='kien_test_'.bin2hex(random_bytes(8));
    $admin->query("CREATE DATABASE `$name` CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci");
    try {
        putenv("KIEN_SUITE_DB=$name");
        $db=kienDb();
        function scriptSql(string $file): void {
            foreach (explode(';',file_get_contents(__DIR__."/fixture/$file.sql")) as $stmt) {
                if (trim($stmt)!=='') kienDb()->query($stmt);
            }
        }
        scriptSql('schema');
        $tables=array_column($db->query('SHOW TABLES')->fetch_all(),0);
        $lap=new clsLapPhieuKiemKe($db); $gd=new clsPheDuyetPhieuKiemKe($db);
        $td=new clsTheoDoiKetQuaKiemKe($db); $bc=new clsBaoCaoTonKho($db); $tq=new clsBaoCaoTongQuan($db);
        foreach ($cases as $code=>$test) {
            foreach ($tables as $table) $db->query("TRUNCATE TABLE `$table`");
            scriptSql('seed');
            try { $test(); echo "PASS $code\n"; }
            catch (Throwable $e) { ++$fail; echo "FAIL $code: ".$e->getMessage()."\n"; }
        }
        echo (count($cases)-$fail).'/'.count($cases)." ca đạt.\n";
    } finally { $admin->query("DROP DATABASE `$name`"); }
} catch (Throwable $e) { fwrite(STDERR,"LỖI MÔI TRƯỜNG: ".$e->getMessage()."\n"); exit(2); }
exit($fail ? 1 : 0);
