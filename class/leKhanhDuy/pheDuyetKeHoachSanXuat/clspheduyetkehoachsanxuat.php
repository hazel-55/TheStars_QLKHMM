<?php
class PheDuyetKeHoachSanXuat {
    public function __construct(protected mysqli $conn) {}
    public function query($sql, $args = []) {
        $s = $this->conn->prepare($sql);
        $s->execute($args);
        return $s;
    }
    public function rows($sql, $args = []) { return $this->query($sql,$args)->get_result()->fetch_all(MYSQLI_ASSOC); }
    public function one($sql,$args=[]){ return $this->rows($sql,$args)[0] ?? null; }
    public function id($prefix){ return $prefix.bin2hex(random_bytes(7)); }
    public function check($ok,$msg){ if(!$ok) throw new InvalidArgumentException($msg); }
    public function date($v){ $d=DateTime::createFromFormat('!Y-m-d',$v); $this->check($d && $d->format('Y-m-d')===$v,'Ngày không hợp lệ'); return $v; }
    public function qty($v,$scale=2){ $this->check(is_scalar($v)&&preg_match('/^\d{1,8}(\.\d{1,'.$scale.'})?$/D',(string)$v)&&(float)$v>0,'Số lượng phải lớn hơn 0 và đúng định dạng'); return $v; }
    public function login($name,$pass){ $u=$this->one('SELECT * FROM nguoidung WHERE tenDangNhap=? AND HoatDong=1',[$name]); return $u && password_verify($pass,$u['matKhauHash']) ? $u : null; }

    public function save($mode,$u,$p){
        $roles=['plan'=>'KHSX','approve'=>'BGD','order'=>'MUA_HANG','receive'=>'QUAN_LY_XUONG'];
        $this->check($u['VaiTro']===$roles[$mode],'Không có quyền');
        $id=$p['id']??''; $action=$p['action']??''; $draft=$action==='draft'; $note=trim($p['note']??''); $this->check(mb_strlen($note)<=500,'Ghi chú quá dài');
        $this->conn->begin_transaction();
        try {

                $r=$this->one('SELECT * FROM kehoachsanxuat WHERE MaKeHoach=? FOR UPDATE',[$id]); $this->check($r && in_array($r['TrangThaiPheDuyet'],['Cho duyet','Chờ phê duyệt']),'Kế hoạch không còn chờ duyệt');
                $this->check(in_array($action,['approve','reject']),'Thao tác không hợp lệ'); $this->check($action!=='reject'||$note!=='','Nhập lý do từ chối'); $status=$action==='approve'?'Da duyet':'Tu choi';
                if($action==='approve'){
                    $this->check($this->one('SELECT MaXuong FROM xuongsanxuat WHERE MaXuong=?',[$r['MaXuong']]),'Kế hoạch thiếu xưởng hợp lệ; cần từ chối để lập lại');
                    $this->check($this->one("SELECT h.MaHang FROM hanghoa h JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc WHERE h.MaHang=? AND d.maloaihang=2 AND COALESCE(h.trangThai,'Hoạt động') IN ('Hoạt động','HOAT_DONG')",[$r['MaHangThanhPham']??'']) && (int)$r['SoLuongThanhPham']>0,'Kế hoạch thiếu thành phẩm hoặc số lượng hợp lệ');
                    $a=$this->date($r['NgayBatDau']??'');$b=$this->date($r['NgayKetThuc']??'');$this->check($a<=$b,'Thời gian sản xuất không hợp lệ');
                    $ct=$this->rows("SELECT c.*,h.MaHang AS HangHopLe,b.maBienThe AS BienTheHopLe FROM chitietkehoachsanxuat c LEFT JOIN (hanghoa h JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc AND d.maloaihang=1) ON h.MaHang=c.MaHangHoa AND COALESCE(h.trangThai,'Hoạt động') IN ('Hoạt động','HOAT_DONG') LEFT JOIN bienthehanghoa b ON b.maBienThe=c.MaBienThe AND b.maHangHoa=c.MaHangHoa AND b.trangThai='HOAT_DONG' WHERE c.MaKeHoach=?",[$id]);
                    $this->check($ct,'Kế hoạch chưa có nguyên liệu');
                    foreach($ct as $c)$this->check($c['HangHopLe'] && (int)$c['SoLuongCanXuat']>0 && (!$c['MaBienThe']||$c['BienTheHopLe']),'Chi tiết nguyên liệu hoặc biến thể không hợp lệ');
                }
                $this->query('UPDATE kehoachsanxuat SET TrangThaiPheDuyet=?,NgayPheDuyet=CURDATE() WHERE MaKeHoach=?',[$status,$id]);
                $this->query('INSERT INTO pheduyetkehoachsanxuat(MaKeHoach,KetQuaPheDuyet,LyDoTuChoi,NguoiPheDuyet) VALUES(?,?,?,?)',[$id,$status,$action==='reject'?$note:null,$u['MaNguoiDung']]);
            $this->conn->commit(); return $id;
        } catch(Throwable $e){$this->conn->rollback();throw $e;}
    }
}
