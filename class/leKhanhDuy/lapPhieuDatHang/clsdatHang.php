<?php
declare(strict_types=1);
final class DuyDatHang {
 public function __construct(private mysqli $db) {}
 private function run(string $sql,array $args=[]): mysqli_stmt { $s=$this->db->prepare($sql); $s->execute($args); return $s; }
 public function rows(string $sql,array $args=[]): array {$s=$this->run($sql,$args);$r=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();return $r;}
 private function write(string $sql,array $args=[]): void {$this->run($sql,$args)->close();}
 public function plans(string $id=''): array {return $this->rows("SELECT k.MaKeHoach,k.NgayLap,k.MaXuong,t.TenThanhPham FROM kehoachsanxuat k LEFT JOIN thanhpham t ON t.MaThanhPham=k.MaThanhPham LEFT JOIN duy_dathang_kehoach d ON d.MaKeHoach=k.MaKeHoach WHERE k.TrangThaiPheDuyet IN ('Da duyet','Đã duyệt','Đã phê duyệt') AND (d.MaPhieu IS NULL OR d.MaPhieu=?) AND EXISTS(SELECT 1 FROM chitietkehoachsanxuat c WHERE c.MaKeHoach=k.MaKeHoach) ORDER BY k.NgayLap DESC",[$id]);}
 public function aggregate(array $ids): array {if(!$ids)return []; $marks=implode(',',array_fill(0,count($ids),'?'));return $this->rows("SELECT n.MaNguyenLieu,n.TenNguyenLieu,n.DonViTinh,SUM(c.SoLuongCanXuat) SoLuongDat FROM chitietkehoachsanxuat c JOIN nguyenlieu n ON n.MaNguyenLieu=c.MaNguyenLieu WHERE c.MaKeHoach IN ($marks) GROUP BY n.MaNguyenLieu,n.TenNguyenLieu,n.DonViTinh ORDER BY n.MaNguyenLieu",$ids);}
 public function quotes(): array {return $this->rows('SELECT b.*,s.TenNhaCungCap,s.DiaChi,s.SoDienThoai FROM duy_baogia b JOIN duy_nhacungcap s USING(MaNhaCungCap) ORDER BY s.TenNhaCungCap');}
 public function listing(): array {return $this->rows('SELECT * FROM duy_phieudathang ORDER BY NgayLap DESC,MaPhieu DESC');}
 public function detail(string $id): array {$h=$this->rows('SELECT * FROM duy_phieudathang WHERE MaPhieu=?',[$id])[0]??null;if(!$h)throw new RuntimeException('Không tìm thấy phiếu.');return ['head'=>$h,'plans'=>array_column($this->rows('SELECT MaKeHoach FROM duy_dathang_kehoach WHERE MaPhieu=?',[$id]),'MaKeHoach'),'lines'=>$this->rows('SELECT c.*,n.TenNguyenLieu,n.DonViTinh,s.TenNhaCungCap FROM duy_chitietdathang c JOIN nguyenlieu n USING(MaNguyenLieu) JOIN duy_nhacungcap s USING(MaNhaCungCap) WHERE c.MaPhieu=?',[$id])];}
 private function draft(string $id): void { $r=$this->rows('SELECT TrangThai FROM duy_phieudathang WHERE MaPhieu=? FOR UPDATE',[$id])[0]??[];if(($r['TrangThai']??'')!=='Nháp')throw new RuntimeException('Chỉ được sửa hoặc xóa phiếu nháp.'); }
 public function save(string $id,array $ids,array $sup,bool $send): string {
  $this->db->begin_transaction();try {
   if($id!=='')$this->draft($id);
   sort($ids); foreach($ids as $kh){$r=$this->rows('SELECT TrangThaiPheDuyet FROM kehoachsanxuat WHERE MaKeHoach=? FOR UPDATE',[$kh])[0]??[];if(!in_array($r['TrangThaiPheDuyet']??'',['Da duyet','Đã duyệt','Đã phê duyệt'],true))throw new RuntimeException('Kế hoạch chưa được duyệt.');}
   $available=array_column($this->plans($id),'MaKeHoach');if(array_diff($ids,$available))throw new RuntimeException('Kế hoạch đã được chọn ở phiếu khác hoặc không có nguyên liệu.');
   $lines=$this->aggregate($ids);if(!$lines)throw new RuntimeException('Không có nguyên liệu cần đặt.');
   $quotes=[];foreach($this->quotes() as $q)$quotes[$q['MaNguyenLieu']][$q['MaNhaCungCap']]=$q['DonGia'];
   if($id===''){$id='DH'.date('ymd').strtoupper(bin2hex(random_bytes(5)));$this->write("INSERT INTO duy_phieudathang(MaPhieu,TrangThai) VALUES(?,'Nháp')",[$id]);}
   else {$this->write('DELETE FROM duy_chitietdathang WHERE MaPhieu=?',[$id]);$this->write('DELETE FROM duy_dathang_kehoach WHERE MaPhieu=?',[$id]);}
   foreach($ids as $kh)$this->write('INSERT INTO duy_dathang_kehoach VALUES(?,?)',[$id,$kh]);
   foreach($lines as $l){$nl=$l['MaNguyenLieu'];$s=$sup[$nl]??'';$price=is_string($s)?($quotes[$nl][$s]??null):null;if($price===null||(float)$price<=0||(float)$l['SoLuongDat']<=0)throw new RuntimeException('Chọn nhà cung cấp hợp lệ cho '.$nl.'.');$this->write('INSERT INTO duy_chitietdathang(MaPhieu,MaNguyenLieu,MaNhaCungCap,SoLuongDat,DonGia) VALUES(?,?,?,?,?)',[$id,$nl,$s,$l['SoLuongDat'],$price]);}
   $this->write('UPDATE duy_phieudathang SET TongGiaTri=(SELECT SUM(ThanhTien) FROM duy_chitietdathang WHERE MaPhieu=?),TrangThai=?,NgayGui=IF(?,NOW(),NULL) WHERE MaPhieu=?',[$id,$send?'Đã gửi':'Nháp',$send?1:0,$id]);$this->db->commit();return $id;
  }catch(Throwable $e){$this->db->rollback();throw $e;}
 }
 public function delete(string $id): void {$this->db->begin_transaction();try{$this->draft($id);$this->write('DELETE FROM duy_phieudathang WHERE MaPhieu=?',[$id]);$this->db->commit();}catch(Throwable $e){$this->db->rollback();throw $e;}}
 public function inbox(string $supplier): array {return $this->rows("SELECT p.MaPhieu,p.NgayGui,c.*,n.TenNguyenLieu,n.DonViTinh FROM duy_phieudathang p JOIN duy_chitietdathang c USING(MaPhieu) JOIN nguyenlieu n USING(MaNguyenLieu) WHERE p.TrangThai='Đã gửi' AND c.MaNhaCungCap=? ORDER BY p.NgayGui DESC",[$supplier]);}
}
