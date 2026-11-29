<?php
declare(strict_types=1);
require_once __DIR__.'/clspheduyet.php';
final class CtrlPheDuyet {
    public function __construct(private PheDuyetKeHoach $model) {}
    public function danhSach(string $q,string $tu,string $den,string $tp): array {
        foreach ([$tu,$den] as $d) {
            if ($d==='') continue;
            $date=DateTime::createFromFormat('!Y-m-d',$d);
            if (!$date || $date->format('Y-m-d')!==$d) throw new InvalidArgumentException('Ngày lọc không hợp lệ.');
        }
        if ($tu!=='' && $den!=='' && $tu>$den) throw new InvalidArgumentException('Khoảng ngày không hợp lệ.');
        return array_values(array_filter($this->model->danhSach(),static fn($r)=>
            in_array($r['TrangThaiPheDuyet'],['Chờ phê duyệt','Cho duyet'],true)
            && ($q==='' || mb_stripos($r['MaKeHoach'],$q)!==false)
            && ($tu==='' || $r['NgayLap'] >= $tu)
            && ($den==='' || $r['NgayLap'] <= $den)
            && ($tp==='' || mb_stripos((string)($r['TenThanhPham']??''),$tp)!==false)));
    }
    public function chiTiet(string $id): array {return $this->model->chiTiet($id);}
    public function thongBao(): array {return $this->model->thongBao();}
    public function xuLy(string $id,string $action,string $lyDo): void {$this->model->xuLy($id,$action,trim($lyDo));}
}
