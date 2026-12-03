<?php
declare(strict_types=1);
require_once __DIR__.'/../lapKeHoachSanXuat/clskehoachsanxuat.php';
final class PheDuyetKeHoach {
    public function __construct(private mysqli $db) {}
    public function danhSach(): array {
        return (new KeHoachSanXuat($this->db))->layDanhSachKeHoach();
    }
    public function chiTiet(string $id): array {
        $m = new KeHoachSanXuat($this->db);
        $kh = $m->layKeHoach($id);
        if (!$kh) throw new RuntimeException('Không tìm thấy kế hoạch.');
        return ['keHoach'=>$kh,'chiTiet'=>$m->layChiTiet($id)];
    }
    public function thongBao(): array {
        return $this->db->query('SELECT * FROM pheduyetkehoachsanxuat ORDER BY MaPheDuyet DESC')->fetch_all(MYSQLI_ASSOC);
    }
    public function xuLy(string $id, string $action, string $lyDo): void {
        if (!in_array($action,['duyet','tu_choi'],true)) throw new InvalidArgumentException('Thao tác không hợp lệ.');
        if ($action==='tu_choi' && ($lyDo==='' || mb_strlen($lyDo)>500)) throw new InvalidArgumentException('Nhập lý do từ chối từ 1 đến 500 ký tự.');
        $status = $action==='duyet' ? 'Da duyet' : 'Từ chối';
        $ketQua = $action==='duyet' ? 'Đã duyệt' : 'Từ chối';
        $reason = $action==='duyet' ? null : $lyDo;
        $actor = 'Ban Giám đốc (kiểm thử)';
        $this->db->begin_transaction();
        try {
            $s=$this->db->prepare("UPDATE kehoachsanxuat SET TrangThaiPheDuyet=?, NgayPheDuyet=IF(?='duyet',CURDATE(),NULL) WHERE MaKeHoach=? AND TrangThaiPheDuyet IN ('Chờ phê duyệt','Cho duyet')");
            $s->bind_param('sss',$status,$action,$id); $s->execute();
            $n=$s->affected_rows; $s->close();
            if ($n!==1) throw new RuntimeException('Kế hoạch không còn ở trạng thái chờ phê duyệt.');
            $s=$this->db->prepare('INSERT INTO pheduyetkehoachsanxuat (MaKeHoach,KetQuaPheDuyet,LyDoTuChoi,NguoiPheDuyet) VALUES (?,?,?,?)');
            $s->bind_param('ssss',$id,$ketQua,$reason,$actor); $s->execute(); $s->close();
            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollback(); throw $e; }
    }
}
