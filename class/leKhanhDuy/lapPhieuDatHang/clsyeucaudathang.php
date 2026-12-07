<?php
/** Tinh nhu cau mua tu ke hoach da duyet; khong cap nhat ton kho. */
class YeuCauDatHang {
    private const DEFAULT_INSPECTOR = 'NVKD001';

    public function __construct(private PhieuDatHang $db, private mysqli $conn) {}

    // Cac dong phai duoc sap theo thu tu uu tien ke hoach, bien the cu the truoc.
    public static function allocate(array $plans, array $lines, array $stock, array $issued): array {
        $result=[];
        foreach($plans as $p){$p['lines']=[];$p['errors']=[];$result[$p['MaKeHoach']]=$p;}
        $group=[];
        foreach($lines as $r){
            $id=$r['MaKeHoach']; if(!isset($result[$id]))continue;
            $h=$r['MaHangHoa']; $bt=(string)($r['MaBienThe']??''); $qty=(int)$r['SoLuongCanXuat'];
            if($qty<=0 || (int)$r['maloaihang']!==1 || !in_array($r['HangTrangThai'],['Hoạt động','HOAT_DONG'],true) || !in_array($r['DanhMucTrangThai'],['Hoạt động','HOAT_DONG'],true) || !$r['MaKho'] || $r['LoaiKho']!=='Nguyên liệu' || !in_array($r['KhoTrangThai'],['Hoạt động','HOAT_DONG'],true) || ($bt!=='' && ($r['BienTheHang']!==$h || $r['BienTheTrangThai']!=='HOAT_DONG'))){
                $result[$id]['errors'][]='Dữ liệu nguyên liệu / biến thể / kho không hợp lệ: '.$h.($bt?' / '.$bt:''); continue;
            }
            $key=$h.'|'.$bt;
            if(!isset($group[$id][$key])){$r['SoLuongCanXuat']=0;$group[$id][$key]=$r;}
            $group[$id][$key]['SoLuongCanXuat']+=$qty;
        }
        foreach($result as $id=>&$p){
            $g=array_values($group[$id]??[]);
            usort($g,fn($a,$b)=>[(string)$a['MaHangHoa'],empty($a['MaBienThe'])?1:0,(string)$a['MaBienThe']] <=> [(string)$b['MaHangHoa'],empty($b['MaBienThe'])?1:0,(string)$b['MaBienThe']]);
            if(!$g && !$p['errors'])$p['errors'][]='Kế hoạch chưa có chi tiết nguyên liệu.';
            // Neu ke hoach loi thi khong tu dong chiem ton cua ke hoach khac.
            if($p['errors'])continue;
            foreach($g as $r){
                $h=$r['MaHangHoa'];$bt=(string)($r['MaBienThe']??'');$k=$r['MaKho'];$qty=(int)$r['SoLuongCanXuat'];
                $availableIssued=&$issued[$id][$h]; if(!is_array($availableIssued))$availableIssued=[];
                $done=0; $issuedKeys=$bt!==''?[$bt]:array_keys($availableIssued);
                foreach($issuedKeys as $v){$used=min($qty-$done,max(0,(int)($availableIssued[$v]??0)));$done+=$used;$availableIssued[$v]=($availableIssued[$v]??0)-$used;if($done===$qty)break;}
                unset($availableIssued);
                $remaining=$qty-$done;
                $pool=&$stock[$k][$h]; if(!is_array($pool))$pool=[];
                $keys=$bt!==''?[$bt]:array_keys($pool); $free=0;foreach($keys as $v)$free+=max(0,(int)($pool[$v]??0));
                $allocated=0;foreach($keys as $v){$used=min($remaining-$allocated,max(0,(int)($pool[$v]??0)));$allocated+=$used;$pool[$v]=($pool[$v]??0)-$used;if($allocated===$remaining)break;}
                unset($pool);
                $r['DaXuat']=$done;$r['ConCan']=$remaining;$r['TonKhaDung']=$free;$r['CoTheDapUng']=$allocated;$r['SoLuongThieu']=$remaining-$allocated;
                $p['lines'][]=$r;
            }
        }unset($p);
        return $result;
    }
    public function overview(bool $lock=false): array {
        $plans=$this->db->rows("SELECT k.MaKeHoach,k.MaXuong,k.NgayLap,k.NgayBatDau,k.NgayPheDuyet,k.TrangThaiPheDuyet,k.MaThanhPham,h.TenHang AS TenThanhPham,x.TenXuong FROM kehoachsanxuat k LEFT JOIN hanghoa h ON h.MaHang=k.MaThanhPham LEFT JOIN xuongsanxuat x ON x.MaXuong=k.MaXuong WHERE k.TrangThaiPheDuyet IN ('Da duyet','Đã duyệt','Đã phê duyệt') ORDER BY COALESCE(k.NgayBatDau,k.NgayLap),COALESCE(k.NgayPheDuyet,k.NgayLap),k.MaKeHoach".($lock?' FOR UPDATE':''));
        $lines=$this->db->rows("SELECT c.MaKeHoach,c.MaHangHoa,c.MaBienThe,c.SoLuongCanXuat,h.TenHang,h.DonViTinh,h.trangThai AS HangTrangThai,d.maDanhMuc,d.tenDanhMuc,d.maloaihang,d.trangThai AS DanhMucTrangThai,k.MaKho,k.TenKho,k.LoaiKho,k.TrangThai AS KhoTrangThai,b.maHangHoa AS BienTheHang,b.trangThai AS BienTheTrangThai,b.mauSac,b.kichThuoc FROM chitietkehoachsanxuat c LEFT JOIN hanghoa h ON h.MaHang=c.MaHangHoa LEFT JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc LEFT JOIN kho k ON k.MaKho=d.maKho LEFT JOIN bienthehanghoa b ON b.maBienThe=c.MaBienThe JOIN kehoachsanxuat p ON p.MaKeHoach=c.MaKeHoach WHERE p.TrangThaiPheDuyet IN ('Da duyet','Đã duyệt','Đã phê duyệt')".($lock?' FOR UPDATE':''));
        $stock=[];foreach($this->db->rows("SELECT t.maKho,b.maHangHoa,t.maBienThe,t.soLuongTon,t.soLuongGiuCho FROM tonkho t JOIN bienthehanghoa b ON b.maBienThe=t.maBienThe JOIN hanghoa h ON h.MaHang=b.maHangHoa JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc AND d.maKho=t.maKho JOIN kho k ON k.MaKho=t.maKho WHERE d.maloaihang=1 AND b.trangThai='HOAT_DONG' AND k.LoaiKho='Nguyên liệu' AND k.TrangThai IN ('Hoạt động','HOAT_DONG') ORDER BY t.maKho,b.maHangHoa,t.maBienThe".($lock?' FOR UPDATE':'')) as $r){$stock[$r['maKho']][$r['maHangHoa']][$r['maBienThe']]=max(0,(int)$r['soLuongTon']-(int)$r['soLuongGiuCho']);}
        $issued=[];foreach($this->db->rows("SELECT y.MaKeHoach,b.maHangHoa,c.maBienThe,SUM(c.soLuongThucTe) AS SL FROM phieuyeucauxuatnguyenlieu y JOIN lenhdieuphoi l ON l.maYCXNL=y.MaYeuCau JOIN phieunhapxuatkho p ON p.maLenhDP=l.maLenh AND p.loaiPhieu='XUAT' AND p.trangThai='DA_XAC_NHAN' JOIN chitietnhapxuat c ON c.maPhieu=p.maPhieu JOIN bienthehanghoa b ON b.maBienThe=c.maBienThe GROUP BY y.MaKeHoach,b.maHangHoa,c.maBienThe") as $r){$issued[$r['MaKeHoach']][$r['maHangHoa']][$r['maBienThe']]=max(0,(int)$r['SL']);}
        $result=self::allocate($plans,$lines,$stock,$issued);
        foreach($result as &$p)$p['TongSLNguyenLieu']=0;unset($p);
        foreach($lines as $r)if(isset($result[$r['MaKeHoach']]))$result[$r['MaKeHoach']]['TongSLNguyenLieu']+=(int)$r['SoLuongCanXuat'];
        $requests=[];foreach($this->db->rows('SELECT * FROM yeucaudathang') as $r)$requests[$r['MaKeHoach']]=$r;
        $orders=[];foreach($this->db->rows("SELECT d.MaKeHoach,p.MaPhieu,p.TrangThai FROM dathang_kehoach d JOIN phieudathang p USING(MaPhieu) WHERE p.TrangThai IN ('Chờ nhận hàng','Chờ gửi','Đã nhận hàng') ORDER BY p.NgayLap DESC,p.MaPhieu DESC") as $r)$orders[$r['MaKeHoach']]??=$r;
        foreach($result as $id=>&$p){$p['request']=$requests[$id]??null;$p['order']=$orders[$id]??null;$p['shortages']=array_values(array_filter($p['lines'],fn($r)=>$r['SoLuongThieu']>0));}unset($p);
        return $result;
    }
    public static function lineKey(array $d): string { return $d['MaHangHoa'].'|'.($d['MaBienThe']??''); }
    public static function quantities(array $shortages, array $input): array {
        $out=[];
        foreach($shortages as $d){
            $key=self::lineKey($d); $v=$input[$key]??null;
            if(!is_string($v)||!preg_match('/^[0-9]{1,10}$/D',$v)||(int)$v<1||(int)$v>2147483647)throw new InvalidArgumentException('Nhập SL đặt nguyên dương hợp lệ cho '.$d['MaHangHoa']);
            $out[$key]=(int)$v;
        }
        if(count($out)!==count($input)||!$out)throw new InvalidArgumentException('Danh sách nguyên liệu thiếu đã thay đổi. Vui lòng kiểm tra lại.');
        return $out;
    }
    public function send(string $plan,array $user,array $input): string {
        $this->db->check(($user['VaiTro']??'')==='MUA_HANG'&&!empty($user['MaNguoiDung']),'Không có quyền lập phiếu');
        $this->db->check($plan!==''&&strlen($plan)<=20,'Mã kế hoạch không hợp lệ');
        $l=$this->db->one("SELECT GET_LOCK('thestars_duy_ma_phieu',10) AS acquired");
        $this->db->check((int)($l['acquired']??0)===1,'Hệ thống đang bận. Thử lại.');
        try{
            $this->conn->begin_transaction();
            $r=$this->overview(true)[$plan]??null;
            $this->db->check($r,'Kế hoạch không còn ở trạng thái đã duyệt');
            $this->db->check(!$r['request']&&!$r['order'],'Kế hoạch đã có phiếu, không lập trùng.');
            $this->db->check(!$r['errors'],'Kế hoạch có dữ liệu không hợp lệ.');
            $this->db->check($r['shortages'],'Kho đã đủ nguyên liệu. Không cần lập phiếu.');
            $qty=self::quantities($r['shortages'],$input);
            $id='YCDH'.date('y').strtoupper(bin2hex(random_bytes(6)));
            $this->db->query("INSERT INTO yeucaudathang(MaYeuCau,MaKeHoach,MaNguoiLap,TrangThai) VALUES(?,?,?,'Chờ lập phiếu')",[$id,$plan,$user['MaNguoiDung']]);
            foreach($r['shortages'] as $d){$this->db->query('INSERT INTO chitietyeucaudathang(MaYeuCau,MaHang,MaBienThe,MaDanhMuc,MaKho,TenHang,DonViTinh,SoLuongCan,SoLuongDaXuat,SoLuongTonKhaDung,SoLuongDapUng,SoLuongThieu,SoLuongDat) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',[$id,$d['MaHangHoa'],$d['MaBienThe']??null,$d['maDanhMuc'],$d['MaKho'],$d['TenHang'],$d['DonViTinh'],$d['SoLuongCanXuat'],$d['DaXuat'],$d['TonKhaDung'],$d['CoTheDapUng'],$d['SoLuongThieu'],$qty[self::lineKey($d)]]);}
            $this->conn->commit();return $id;
        }catch(Throwable $e){$this->conn->rollback();throw $e;}finally{$this->db->one("SELECT RELEASE_LOCK('thestars_duy_ma_phieu')");}
    }
    // Dung chung ma YCDH cho phieu NCC de lien ket khong can them cot SQL.
    public function confirmed(string $id): ?array {
        return $this->db->one('SELECT p.* FROM phieudathang p JOIN dathang_kehoach d USING(MaPhieu) JOIN yeucaudathang r ON r.MaYeuCau=p.MaPhieu AND r.MaKeHoach=d.MaKeHoach WHERE r.MaYeuCau=?',[$id]);
    }
    public static function pending(array $r): bool {
        return in_array($r['TrangThai'],['Chờ lập phiếu','Đã gửi danh mục','Đã tiếp nhận'],true);
    }
    public function mayConfirm(array $r): bool {return self::pending($r)&&!$this->confirmed($r['MaYeuCau']);}
    public function suppliers(): array {return $this->db->rows('SELECT MaNhaCungCap,TenNhaCungCap FROM nhacungcap ORDER BY TenNhaCungCap,MaNhaCungCap');}
    public function quoteMap(): array {
        $out=[];foreach($this->db->rows('SELECT b.MaNguyenLieu,b.MaNhaCungCap,b.DonGia FROM baogia b JOIN nhacungcap n USING(MaNhaCungCap) JOIN hanghoa h ON h.MaHang=b.MaNguyenLieu WHERE b.DonGia>0') as $r)$out[$r['MaNguyenLieu']][$r['MaNhaCungCap']]=$r['DonGia'];return $out;
    }
    public static function orderLines(array $details): array {
        $out=[];foreach($details as $d){$h=$d['MaHang'];$qty=(int)($d['SoLuongDat']??$d['SoLuongThieu']);if($qty<1||$qty>2147483647)throw new InvalidArgumentException('SL đặt không hợp lệ: '.$h);
            if(!isset($out[$h]))$out[$h]=['MaHang'=>$h,'TenHang'=>$d['TenHang'],'DonViTinh'=>$d['DonViTinh'],'SoLuong'=>0,'variants'=>[]];
            $out[$h]['SoLuong']+=$qty;if($out[$h]['SoLuong']>2147483647)throw new InvalidArgumentException('Tổng SL đặt quá lớn: '.$h);
            $out[$h]['variants'][]=($d['MaBienThe']?:'Không chỉ định').': '.$qty;
        }return $out;
    }
    public static function validPrice($v): bool {return is_string($v)&&preg_match('/^[0-9]{1,12}(\.[0-9]{1,2})?$/D',$v)&&(float)$v>0;}
    public function confirmOrder(string $id,array $user,array $supplier,array $price): void {
        $this->db->check(($user['VaiTro']??'')==='MUA_HANG'&&!empty($user['MaNguoiDung']),'Không có quyền lập phiếu.');
        $l=$this->db->one("SELECT GET_LOCK('thestars_duy_ma_phieu',10) AS acquired");$this->db->check((int)($l['acquired']??0)===1,'Hệ thống đang bận. Thử lại.');
        try{
            $this->conn->begin_transaction();
            $r=$this->db->one('SELECT * FROM yeucaudathang WHERE MaYeuCau=? FOR UPDATE',[$id]);
            $this->db->check($r&&self::pending($r),'Phiếu không còn ở trạng thái chờ lập.');
            $this->db->check(!$this->db->one('SELECT MaPhieu FROM phieudathang WHERE MaPhieu=?',[$id]),'Phiếu đã được lập.');
            $p=$this->overview(true)[$r['MaKeHoach']]??null;
            $this->db->check($p&&!$p['errors']&&$p['shortages'],'Kế hoạch không còn hợp lệ hoặc kho đã đủ nguyên liệu.');
            $this->db->check(!$this->db->one('SELECT MaPhieu FROM dathang_kehoach WHERE MaKeHoach=? LIMIT 1',[$r['MaKeHoach']]),'Kế hoạch đã có phiếu đặt hàng khác.');
            $ds=$this->details($id);$keys=[];foreach($ds as $d)$keys[]=$d['MaHang'].'|'.($d['MaBienThe']??'');$current=array_map([self::class,'lineKey'],$p['shortages']);sort($keys);sort($current);
            $this->db->check($keys===$current,'Danh sách nguyên liệu thiếu đã thay đổi; cần kiểm tra lại yêu cầu trước khi lập phiếu.');
            $lines=self::orderLines($ds);$this->db->check($lines&&count($supplier)===count($lines),'Chọn nhà cung cấp cho tất cả nguyên liệu.');
            $this->db->query("INSERT INTO phieudathang(MaPhieu,TrangThai,NgayGui) VALUES(?,'Chờ nhận hàng',NOW())",[$id]);
            $this->db->query('INSERT INTO dathang_kehoach(MaPhieu,MaKeHoach) VALUES(?,?)',[$id,$r['MaKeHoach']]);
            foreach($lines as $h=>$d){
                $n=$supplier[$h]??null;$this->db->check(is_string($n)&&$n!==''&&$this->db->one('SELECT MaNhaCungCap FROM nhacungcap WHERE MaNhaCungCap=?',[$n]),'Chọn nhà cung cấp hợp lệ cho '.$h);
                $q=$this->db->one('SELECT DonGia FROM baogia WHERE MaNguyenLieu=? AND MaNhaCungCap=? AND DonGia>0',[$h,$n]);
                $this->db->check($q,'Chưa có báo giá mã HH hợp lệ cho '.$h);$v=(string)$q['DonGia'];$this->db->check(self::validPrice($v),'Đơn giá báo giá không hợp lệ cho '.$h);
                $this->db->query('INSERT INTO chitietdathang(MaPhieu,MaNguyenLieu,MaNhaCungCap,SoLuong,DonGia) VALUES(?,?,?,?,?)',[$id,$h,$n,$d['SoLuong'],$v]);
            }
            $this->db->query('UPDATE phieudathang SET TongGiaTri=(SELECT SUM(ThanhTien) FROM chitietdathang WHERE MaPhieu=?) WHERE MaPhieu=?',[$id,$id]);
            $this->db->query("UPDATE yeucaudathang r JOIN phieudathang p ON p.MaPhieu = r.MaYeuCau
                SET r.TrangThai = 'Chờ nhận hàng', r.NgayGui = p.NgayGui WHERE r.MaYeuCau = ?", [$id]);
            $this->conn->commit();
        }catch(Throwable $e){$this->conn->rollback();throw $e;}finally{$this->db->one("SELECT RELEASE_LOCK('thestars_duy_ma_phieu')");}
    }
    public function orderDetails(string $id): array {return $this->db->rows('SELECT c.*,n.TenNhaCungCap,h.TenHang FROM chitietdathang c LEFT JOIN nhacungcap n USING(MaNhaCungCap) LEFT JOIN hanghoa h ON h.MaHang=c.MaNguyenLieu WHERE c.MaPhieu=? ORDER BY c.MaNguyenLieu',[$id]);}

    public function warehouseAction(string $id, array $user, string $action): string
    {
        $this->db->check(($user['VaiTro'] ?? '') === 'QUAN_LY_KHO', 'Chỉ quản lý kho được xử lý nhận hàng.');
        $this->db->check(in_array($action, ['receive_order', 'send_inspection'], true), 'Thao tác không hợp lệ.');
        $this->conn->begin_transaction();
        try {
            $order = $this->db->one('SELECT p.TrangThai FROM phieudathang p
                JOIN dathang_kehoach d USING (MaPhieu)
                JOIN yeucaudathang r ON r.MaYeuCau = p.MaPhieu AND r.MaKeHoach = d.MaKeHoach
                WHERE p.MaPhieu = ? FOR UPDATE', [$id]);
            if ($action === 'receive_order') {
                $this->db->check(($order['TrangThai'] ?? null) === 'Chờ nhận hàng', 'Chỉ xác nhận nhận hàng sau khi đơn đã gửi nhà cung cấp.');
                $this->db->query("UPDATE phieudathang SET TrangThai = 'Đã nhận hàng' WHERE MaPhieu = ?", [$id]);
                $this->conn->commit();
                return $id;
            }

            $this->db->check(($order['TrangThai'] ?? null) === 'Đã nhận hàng', 'Cần xác nhận nhận hàng trước khi gửi kiểm định.');
            $this->db->check(!$this->db->one('SELECT MaPhieu FROM phieuyeucaukiemdinh WHERE MaDonNCC = ? LIMIT 1', [$id]),
                'Đơn hàng đã có phiếu yêu cầu kiểm định.');
            $this->db->check($this->db->one("SELECT MaNguoiDung FROM nguoidung
                WHERE MaNguoiDung = ? AND VaiTro = 'KIEM_DINH' AND HoatDong = 1 FOR UPDATE", [self::DEFAULT_INSPECTOR]),
                'Nhân viên kiểm định mặc định ' . self::DEFAULT_INSPECTOR . ' hiện không hoạt động.');
            $lines = $this->db->rows('SELECT c.MaNguyenLieu, c.SoLuong, h.DanhMuc,
                COALESCE(h.MaBoTieuChi, dm.MaBoTieuChi) AS MaBoTieuChi
                FROM chitietdathang c JOIN hanghoa h ON h.MaHang = c.MaNguyenLieu
                LEFT JOIN danhmuchanghoa dm ON dm.maDanhMuc = h.maDanhMuc
                WHERE c.MaPhieu = ? ORDER BY c.MaChiTiet', [$id]);
            $this->db->check($lines, 'Đơn hàng chưa có hàng hóa để kiểm định.');
            $this->db->query('INSERT INTO donhangncc (MaDon, MoTa) VALUES (?, ?)', [$id, 'Đơn đặt hàng ' . $id]);
            $inspection = 'YCKD' . strtoupper(bin2hex(random_bytes(8)));
            $this->db->query("INSERT INTO phieuyeucaukiemdinh (MaPhieu, NguoiGui, NguoiThucHien, MaDonNCC, MucDichKD)
                VALUES (?, ?, ?, ?, 'Kiểm định hàng nhận từ nhà cung cấp')",
                [$inspection, $user['MaNguoiDung'], self::DEFAULT_INSPECTOR, $id]);
            foreach ($lines as $line) {
                $stockLine = $this->db->query('INSERT INTO chitietdonhangncc (MaDon, MaHang, SoLuong) VALUES (?, ?, ?)',
                    [$id, $line['MaNguyenLieu'], $line['SoLuong']])->insert_id;
                $inspectionLine = $this->db->query('INSERT INTO chitietyeucaukiemdinh
                    (MaYCKD, MaHang, MaCTDon, SoLuongYeuCauKiemDinh) VALUES (?, ?, ?, ?)',
                    [$inspection, $line['MaNguyenLieu'], $stockLine, $line['SoLuong']])->insert_id;
                $criteria = $line['MaBoTieuChi'];
                $this->db->query('INSERT INTO tieuchiyeucaukiemdinh (MaCTKD, MaTieuChi, TenTieuChi, YeuCau, ThuTu)
                    SELECT ?, MaTieuChi, TenTieuChi, YeuCau, ThuTu FROM tieuchikiemdinh
                    WHERE MaBoTieuChi = ? OR (DanhMuc = ? AND NOT EXISTS
                        (SELECT 1 FROM tieuchikiemdinh WHERE MaBoTieuChi = ?))',
                    [$inspectionLine, $criteria, $line['DanhMuc'], $criteria]);
            }
            $this->conn->commit();
            return $inspection;
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }
    public function requests(bool $warehouseOnly = false): array {
        $filter = $warehouseOnly
            ? " WHERE p.TrangThai IN ('Chờ gửi', 'Chờ nhận hàng', 'Đã nhận hàng')"
            : '';

        return $this->db->rows(
            'SELECT r.*, x.TenXuong, p.TrangThai AS TrangThaiDonHang,
             (SELECT kd.MaPhieu FROM phieuyeucaukiemdinh kd WHERE kd.MaDonNCC = p.MaPhieu
              ORDER BY kd.NgayLap DESC, kd.MaPhieu DESC LIMIT 1) AS MaPhieuKiemDinh
             FROM yeucaudathang r
             LEFT JOIN kehoachsanxuat k ON k.MaKeHoach = r.MaKeHoach
             LEFT JOIN xuongsanxuat x ON x.MaXuong = k.MaXuong
             LEFT JOIN dathang_kehoach d ON d.MaPhieu = r.MaYeuCau AND d.MaKeHoach = r.MaKeHoach
             LEFT JOIN phieudathang p ON p.MaPhieu = d.MaPhieu'
            . $filter . ' ORDER BY r.NgayGui DESC, r.MaYeuCau DESC'
        );
    }
    public function request(string $id): ?array {return $this->db->one('SELECT * FROM yeucaudathang WHERE MaYeuCau=?',[$id]);}
    public function details(string $id): array {return $this->db->rows('SELECT c.*,b.mauSac,b.kichThuoc FROM chitietyeucaudathang c LEFT JOIN bienthehanghoa b ON b.maBienThe=c.MaBienThe AND b.maHangHoa=c.MaHang WHERE c.MaYeuCau=? ORDER BY c.MaHang,c.MaBienThe',[$id]);}
}
