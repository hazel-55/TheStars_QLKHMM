<?php
class PhieuDatHang {
    public function __construct(protected mysqli $conn) {}
    public function query($sql, $args = []) {
        $s = $this->conn->prepare($sql);
        $s->execute($args);
        return $s;
    }
    public function rows($sql, $args = []) { return $this->query($sql,$args)->get_result()->fetch_all(MYSQLI_ASSOC); }
    public function one($sql,$args=[]){ return $this->rows($sql,$args)[0] ?? null; }
    public function id($prefix){
        $map = [
            'KHSX' => ['kehoachsanxuat', 'MaKeHoach'],
            'PDH' => ['phieudathang', 'MaPhieu'],
            'YCNTP' => ['phieuyeucaunhapthanhpham', 'MaPhieu'],
            'YCKD' => ['phieuyeucaukiemdinh', 'MaPhieu']
        ];
        if (!isset($map[$prefix])) return $prefix.bin2hex(random_bytes(7));
        [$table, $key] = $map[$prefix];
        $base = $prefix.date('y');
        $r = $this->one("SELECT MAX(CAST(RIGHT($key, 4) AS UNSIGNED)) AS stt FROM $table WHERE $key REGEXP ?", ['^'.$base.'[0-9]{4}$']);
        $next = (int)($r['stt'] ?? 0) + 1;
        $this->check($next <= 9999, 'Đã hết số thứ tự phiếu trong năm');
        return $base.str_pad((string)$next, 4, '0', STR_PAD_LEFT);
    }
    public function check($ok,$msg){ if(!$ok) throw new InvalidArgumentException($msg); }
    public function date($v){ $d=DateTime::createFromFormat('!Y-m-d',$v); $this->check($d && $d->format('Y-m-d')===$v,'Ngày không hợp lệ'); return $v; }
    public function qty($v,$scale=2){ $this->check(is_scalar($v)&&preg_match('/^\d{1,8}(\.\d{1,'.$scale.'})?$/D',(string)$v)&&(float)$v>0,'Số lượng phải lớn hơn 0 và đúng định dạng'); return $v; }
    public function login($name,$pass){ $u=$this->one('SELECT * FROM nguoidung WHERE tenDangNhap=? AND HoatDong=1',[$name]); return $u && password_verify($pass,$u['matKhauHash']) ? $u : null; }
    // Bao gia dung MaHang (HH), giu ten cot SQL cu.
    // DUY_HH_QUOTE_V1: only hanghoa / danhmuchanghoa; no legacy material mapping.
    public function materialCode($hh){
        $r=$this->one('SELECT h.MaHang FROM hanghoa h JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc WHERE h.MaHang=? AND d.maloaihang=1',[$hh]);
        return $r['MaHang']??null;
    }
    public function needs($ids){ $out=[]; foreach(array_unique($ids) as $id){ $p=$this->one('SELECT MaKeHoach FROM kehoachsanxuat WHERE MaKeHoach=? AND TrangThaiPheDuyet IN (\'Da duyet\',\'Đã duyệt\')',[$id]); $this->check($p,'Kế hoạch chưa được duyệt'); foreach($this->rows('SELECT * FROM chitietkehoachsanxuat WHERE MaKeHoach=?',[$id]) as $r){ $k=$r['MaHangHoa']; $this->check((int)$r['SoLuongCanXuat']>0,'Chi tiết kế hoạch có số lượng không hợp lệ'); $out[$k]=($out[$k]??0)+(int)$r['SoLuongCanXuat']; $this->check($out[$k]>0 && $out[$k]<=2147483647,'Tổng số lượng không hợp lệ: '.$k); }} return $out; }

    public function save($mode,$u,$p){
        $roles=['plan'=>'KHSX','approve'=>'BGD','order'=>'MUA_HANG','receive'=>'QUAN_LY_XUONG'];
        $this->check($u['VaiTro']===$roles[$mode],'Không có quyền');
        $id=$p['id']??''; $action=$p['action']??''; $draft=$action==='draft'; $note=trim($p['note']??''); $this->check(mb_strlen($note)<=500,'Ghi chú quá dài');
        $lock = $this->one("SELECT GET_LOCK('thestars_duy_ma_phieu', 10) AS acquired");
        $this->check((int)($lock['acquired'] ?? 0) === 1, 'Hệ thống đang bận, vui lòng thử lại');
        try {
            $this->conn->begin_transaction();
            if($action==='confirm_sent'){
                $this->check(($p['sent_confirmed']??'')==='1','Cần xác nhận đã gửi cho tất cả nhà cung cấp');
                $r=$this->one('SELECT TrangThai FROM phieudathang WHERE MaPhieu=? FOR UPDATE',[$id]);
                $this->check($r && $r['TrangThai']==='Chờ gửi','Phiếu không ở trạng thái chờ gửi');
                $this->query("UPDATE phieudathang SET TrangThai='Chờ nhận hàng',NgayGui=COALESCE(NgayGui,NgayLap) WHERE MaPhieu=?",[$id]);
                $this->conn->commit();return $id;
            }

                $cfg=['plan'=>['kehoachsanxuat','MaKeHoach','TrangThaiPheDuyet','chitietkehoachsanxuat','MaKeHoach','KHSX'],'order'=>['phieudathang','MaPhieu','TrangThai','chitietdathang','MaPhieu','PDH'],'receive'=>['phieuyeucaunhapthanhpham','MaPhieu','TrangThai','chitietyeucaunhapthanhpham','MaPhieu','YCNTP']][$mode];
                [$table,$key,$state,$detail,$fk,$prefix]=$cfg;
                if($id!==''){ $r=$this->one("SELECT * FROM $table WHERE $key=? FOR UPDATE",[$id]); $this->check($r && in_array($r[$state],['Nháp','Bản nháp']),'Chỉ sửa hoặc xóa bản nháp'); $this->query("DELETE FROM $detail WHERE $fk=?",[$id]); if($mode==='order')$this->query('DELETE FROM dathang_kehoach WHERE MaPhieu=?',[$id]); }
                if($action==='delete'){ $this->check($id!=='','Thiếu mã phiếu'); $this->query("DELETE FROM $table WHERE $key=?",[$id]); }
                else {
                    $this->check(in_array($action,['draft','send']),'Thao tác không hợp lệ'); $new=$id===''; if($new)$id=$this->id($prefix);

                        $this->check(is_array($p['plans']??null),'Chọn kế hoạch sản xuất'); $this->check(is_array($p['supplier']??[]),'Danh sách nhà cung cấp không hợp lệ'); $ids=array_unique($p['plans']); sort($ids); foreach($ids as $k){$this->one('SELECT MaKeHoach FROM kehoachsanxuat WHERE MaKeHoach=? FOR UPDATE',[$k]); $this->check(!$this->one("SELECT d.MaPhieu FROM dathang_kehoach d JOIN phieudathang p ON p.MaPhieu=d.MaPhieu WHERE d.MaKeHoach=? AND p.TrangThai IN ('Chờ nhận hàng','Chờ gửi','Đã nhận hàng') AND d.MaPhieu<>?",[$k,$id]),'Kế hoạch đã đặt hàng');} $needs=$this->needs($ids);$this->check($needs,'Chọn kế hoạch có nguyên liệu');$st=$draft?'Nháp':'Chờ gửi';
                        if($new)$this->query('INSERT INTO phieudathang(MaPhieu,TrangThai) VALUES(?,?)',[$id,$st]); else $this->query('UPDATE phieudathang SET TrangThai=? WHERE MaPhieu=?',[$st,$id]);
                        foreach($ids as $k)$this->query('INSERT INTO dathang_kehoach VALUES(?,?)',[$id,$k]);

                        foreach($needs as $k=>$v){
                            $hh=$this->materialCode($k);
                            $this->check($hh,'Mã hàng không thuộc nhóm nguyên liệu: '.$k);


                            $n=$p['supplier'][$k]??'';
                            if($draft && $n==='')continue;
                            $q=$this->one('SELECT b.DonGia FROM baogia b JOIN nhacungcap s USING(MaNhaCungCap) WHERE b.MaNguyenLieu=? AND b.MaNhaCungCap=? AND b.DonGia>0',[$hh,$n]);
                            $this->check($q,'Chọn nhà cung cấp có báo giá hợp lệ cho '.$k.' ('.$hh.')');
                            $this->query('INSERT INTO chitietdathang(MaPhieu,MaNguyenLieu,MaNhaCungCap,SoLuong,DonGia) VALUES(?,?,?,?,?)',[$id,$hh,$n,$v,$q['DonGia']]);
                        }
                        $this->query('UPDATE phieudathang SET TongGiaTri=(SELECT COALESCE(SUM(ThanhTien),0) FROM chitietdathang WHERE MaPhieu=?),NgayGui=IF(?=\'Đã gửi\',NOW(),NULL) WHERE MaPhieu=?',[$id,$st,$id]);

                }
            $this->conn->commit(); return $id;
        } catch(Throwable $e){$this->conn->rollback();throw $e;} finally { $this->one("SELECT RELEASE_LOCK('thestars_duy_ma_phieu')"); }
    }
}
