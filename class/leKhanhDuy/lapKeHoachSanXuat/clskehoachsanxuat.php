<?php
class KeHoachSanXuat {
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
    public function qty($v,$scale=0){ $this->check(is_scalar($v)&&preg_match('/^[0-9]{1,10}$/D',(string)$v)&&(float)$v>0&&(float)$v<=2147483647,'Số lượng phải là số nguyên dương'); return (int)$v; }
    public function login($name,$pass){ $u=$this->one('SELECT * FROM nguoidung WHERE tenDangNhap=? AND HoatDong=1',[$name]); return $u && password_verify($pass,$u['matKhauHash']) ? $u : null; }

    public function save($mode,$u,$p){
        $roles=['plan'=>'KHSX','approve'=>'BGD','order'=>'MUA_HANG','receive'=>'QUAN_LY_XUONG'];
        $this->check($u['VaiTro']===$roles[$mode],'Không có quyền');
        $id=$p['id']??''; $action=$p['action']??''; $draft=$action==='draft'; $note=trim($p['note']??''); $this->check(mb_strlen($note)<=500,'Ghi chú quá dài');
        $lock = $this->one("SELECT GET_LOCK('thestars_duy_ma_phieu', 10) AS acquired");
        $this->check((int)($lock['acquired'] ?? 0) === 1, 'Hệ thống đang bận, vui lòng thử lại');
        try {
            $this->conn->begin_transaction();

                $cfg=['plan'=>['kehoachsanxuat','MaKeHoach','TrangThaiPheDuyet','chitietkehoachsanxuat','MaKeHoach','KHSX'],'order'=>['phieudathang','MaPhieu','TrangThai','chitietdathang','MaPhieu','PDH'],'receive'=>['phieuyeucaunhapthanhpham','MaPhieu','TrangThai','chitietyeucaunhapthanhpham','MaPhieu','YCNTP']][$mode];
                [$table,$key,$state,$detail,$fk,$prefix]=$cfg;
                if($id!==''){ $r=$this->one("SELECT * FROM $table WHERE $key=? FOR UPDATE",[$id]); $this->check($r && in_array($r[$state],['Nháp','Bản nháp']),'Chỉ sửa hoặc xóa bản nháp'); $this->query("DELETE FROM $detail WHERE $fk=?",[$id]); if($mode==='order')$this->query('DELETE FROM dathang_kehoach WHERE MaPhieu=?',[$id]); }
                if($action==='delete'){ $this->check($id!=='','Thiếu mã phiếu'); $this->query("DELETE FROM $table WHERE $key=?",[$id]); }
                else {
                    $this->check(in_array($action,['draft','send']),'Thao tác không hợp lệ'); $new=$id===''; if($new)$id=$this->id($prefix);

                        $x=$p['workshop']??''; $this->check($this->one('SELECT MaXuong FROM xuongsanxuat WHERE MaXuong=?',[$x]),'Chọn xưởng'); $a=$this->date($p['start']??'');$b=$this->date($p['end']??'');$this->check($a<=$b,'Ngày kết thúc phải sau ngày bắt đầu'); $st=$draft?'Nháp':'Cho duyet'; $sl=$this->qty($p['product_qty']??'');
                        $tp=$p['product']??'';
                        $thanhPham = is_string($tp) ? $this->one("SELECT h.maDanhMuc FROM hanghoa h JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc WHERE h.MaHang=? AND d.maloaihang=2 AND COALESCE(h.trangThai,'Hoạt động') IN ('Hoạt động','HOAT_DONG')", [$tp]) : null;
                        $this->check($thanhPham, 'Chọn thành phẩm hợp lệ');
                        if (array_key_exists('product_category', $p)) {
                            $this->check($p['product_category'] === $thanhPham['maDanhMuc'], 'Thành phẩm phải thuộc danh mục đã chọn.');
                        }
                        if($new)$this->query('INSERT INTO kehoachsanxuat(MaKeHoach,MaXuong,NgayLap,TrangThaiPheDuyet,NgayBatDau,NgayKetThuc,GhiChu,MaThanhPham,SoLuongThanhPham) VALUES(?,?,CURDATE(),?,?,?,?,?,?)',[$id,$x,$st,$a,$b,$note,$tp,$sl]); else $this->query('UPDATE kehoachsanxuat SET MaXuong=?,TrangThaiPheDuyet=?,NgayBatDau=?,NgayKetThuc=?,GhiChu=?,MaThanhPham=?,SoLuongThanhPham=? WHERE MaKeHoach=?',[$x,$st,$a,$b,$note,$tp,$sl,$id]);
                        $count=0;
                        $this->check(is_array($p['qty']??null),'Danh sách nguyên liệu không hợp lệ');
                        foreach($p['qty'] as $key=>$v){
                            if($v==='')continue;
                            $v=$this->qty($v);
                            [$h,$bt]=array_pad(explode('|',(string)$key,2),2,'');
                            $this->check($this->one("SELECT h.MaHang FROM hanghoa h JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc WHERE h.MaHang=? AND d.maloaihang=1 AND COALESCE(h.trangThai,'Hoạt động') IN ('Hoạt động','HOAT_DONG')",[$h]),'Nguyên liệu không hợp lệ');
                            if($bt!=='')$this->check($this->one("SELECT maBienThe FROM bienthehanghoa WHERE maBienThe=? AND maHangHoa=? AND trangThai='HOAT_DONG'",[$bt,$h]),'Biến thể không thuộc nguyên liệu');
                            $this->query('INSERT INTO chitietkehoachsanxuat(MaChiTietKeHoach,MaKeHoach,MaHangHoa,MaBienThe,SoLuongCanXuat) VALUES(?,?,?,?,?)',[$this->id('CT'),$id,$h,$bt!==''?$bt:null,$v]);
                            $count++;
                        }
                        $this->check($count>0,'Chọn ít nhất một nguyên liệu');

                }
            $this->conn->commit(); return $id;
        } catch(Throwable $e){$this->conn->rollback();throw $e;} finally { $this->one("SELECT RELEASE_LOCK('thestars_duy_ma_phieu')"); }
    }
}
