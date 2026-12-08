<?php
class YeuCauNhapThanhPham {
    public function __construct(protected mysqli $conn) {}
    public function query($sql, $args = []) {
        $s = $this->conn->prepare($sql);
        $s->execute($args);
        return $s;
    }
    public function rows($sql, $args = []) { return $this->query($sql,$args)->get_result()->fetch_all(MYSQLI_ASSOC); }
    public function one($sql,$args=[]){ return $this->rows($sql,$args)[0] ?? null; }

    public function chuaGuiNhapThanhPhamSql(): string {
        return "NOT EXISTS (
            SELECT 1
            FROM chitietyeucaunhapthanhpham ct
            JOIN phieuyeucaunhapthanhpham p ON p.MaPhieu=ct.MaPhieu
            WHERE ct.MaHang=h.MaHang
              AND p.TrangThai NOT IN ('Nháp','Bản nháp','Đã hủy','Hủy','Từ chối','Bị từ chối')
        )";
    }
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

                // Phiếu nhập thành phẩm tham chiếu tài khoản quản lý xưởng cũ.
                $tenTaiKhoan = $u['tenDangNhap'] === 'qlx' ? 'qlx_duy' : $u['tenDangNhap'];
                $taiKhoan = $this->one(
                    "SELECT MaTaiKhoan FROM taikhoan WHERE TenDangNhap=? AND VaiTro='QUAN_LY_XUONG'",
                    [$tenTaiKhoan]
                );
                $this->check($taiKhoan, 'Tài khoản quản lý xưởng chưa được liên kết với hồ sơ lập phiếu.');
                $maQuanLyXuong = $taiKhoan['MaTaiKhoan'];

                $cfg=['plan'=>['kehoachsanxuat','MaKeHoach','TrangThaiPheDuyet','chitietkehoachsanxuat','MaKeHoach','KHSX'],'order'=>['phieudathang','MaPhieu','TrangThai','chitietdathang','MaPhieu','PDH'],'receive'=>['phieuyeucaunhapthanhpham','MaPhieu','TrangThai','chitietyeucaunhapthanhpham','MaPhieu','YCNTP']][$mode];
                [$table,$key,$state,$detail,$fk,$prefix]=$cfg;
                if($id!==''){ $r=$this->one("SELECT * FROM $table WHERE $key=? FOR UPDATE",[$id]); $this->check($r && in_array($r[$state],['Nháp','Bản nháp']),'Chỉ sửa hoặc xóa bản nháp'); $this->check($r['MaQuanLyXuong']===null||(string)$r['MaQuanLyXuong']===(string)$maQuanLyXuong,'Không có quyền sửa phiếu của người khác'); $this->query("DELETE FROM $detail WHERE $fk=?",[$id]); if($mode==='order')$this->query('DELETE FROM dathang_kehoach WHERE MaPhieu=?',[$id]); }
                if($action==='delete'){ $this->check($id!=='','Thiếu mã phiếu'); $this->query("DELETE FROM $table WHERE $key=?",[$id]); }
                else {
                    $this->check(in_array($action,['draft','send']),'Thao tác không hợp lệ'); $new=$id===''; if($new)$id=$this->id($prefix);

                        $h=$p['goods']??'';
                        $hang=$this->one("SELECT h.MaHang,d.maKho,COALESCE(h.MaBoTieuChi,d.MaBoTieuChi) AS BoTieuChi FROM hanghoa h JOIN danhmuchanghoa d ON d.maDanhMuc=h.maDanhMuc WHERE h.MaHang=? AND d.maloaihang=2 AND COALESCE(h.trangThai,'Hoạt động') IN ('Hoạt động','HOAT_DONG')",[$h]);
                        $this->check($hang,'Chọn thành phẩm hợp lệ');
                        $available = $this->one(
                            'SELECT h.MaHang FROM hanghoa h WHERE h.MaHang=? AND '.$this->chuaGuiNhapThanhPhamSql(),
                            [$h]
                        );
                        $this->check($available, 'Thành phẩm này đã có phiếu yêu cầu nhập được gửi.');
                        $kho=$hang['maKho'];$this->check($kho&&$this->one('SELECT MaKho FROM kho WHERE MaKho=?',[$kho]),'Danh mục thành phẩm chưa có kho nhập hợp lệ');
                        $v=$this->qty($p['amount']??'');$st=$draft?'Nháp':'Chờ kiểm định';
                        if($new)$this->query('INSERT INTO phieuyeucaunhapthanhpham(MaPhieu,MoTa,NgayLap,GhiChu,TrangThai,maKhoNhap,MaQuanLyXuong) VALUES(?,?,NOW(),?,?,?,?)',[$id,'Nhập thành phẩm',$note,$st,$kho,$maQuanLyXuong]);
                        else $this->query('UPDATE phieuyeucaunhapthanhpham SET GhiChu=?,TrangThai=?,maKhoNhap=?,MaQuanLyXuong=COALESCE(MaQuanLyXuong,?) WHERE MaPhieu=?',[$note,$st,$kho,$maQuanLyXuong,$id]);
                        $s=$this->query('INSERT INTO chitietyeucaunhapthanhpham(MaPhieu,MaHang,SoLuong) VALUES(?,?,?)',[$id,$h,$v]);$ct=$s->insert_id;
                        if(!$draft){
                            $kd=$this->one("SELECT MaNguoiDung FROM nguoidung WHERE VaiTro='KIEM_DINH' AND HoatDong=1 ORDER BY (tenDangNhap='kiemdinh') DESC,MaNguoiDung LIMIT 1");$this->check($kd,'Không có nhân viên kiểm định');
                            $criteria=$this->rows('SELECT MaTieuChi,TenTieuChi,YeuCau,ThuTu FROM tieuchikiemdinh WHERE MaBoTieuChi=? ORDER BY ThuTu,MaTieuChi',[$hang['BoTieuChi']]);
                            $this->check($criteria,'Thành phẩm chưa được thiết lập bộ tiêu chí kiểm định');
                            $kid=$this->id('YCKD');$this->query('INSERT INTO phieuyeucaukiemdinh(MaPhieu,NguoiGui,NguoiThucHien,MaYCNhapTP,MucDichKD) VALUES(?,?,?,?,?)',[$kid,$u['MaNguoiDung'],$kd['MaNguoiDung'],$id,'Kiểm định thành phẩm nhập kho']);
                            $qc=$this->query('INSERT INTO chitietyeucaukiemdinh(MaYCKD,MaHang,MaCTYCNhapTP,SoLuongYeuCauKiemDinh) VALUES(?,?,?,?)',[$kid,$h,$ct,$v]);$qcId=$qc->insert_id;
                            foreach($criteria as $t)$this->query('INSERT INTO tieuchiyeucaukiemdinh(MaCTKD,MaTieuChi,TenTieuChi,YeuCau,ThuTu) VALUES(?,?,?,?,?)',[$qcId,$t['MaTieuChi'],$t['TenTieuChi'],$t['YeuCau'],$t['ThuTu']]);
                        }
                }
            $this->conn->commit(); return $id;
        } catch(Throwable $e){$this->conn->rollback();throw $e;} finally { $this->one("SELECT RELEASE_LOCK('thestars_duy_ma_phieu')"); }
    }
}
