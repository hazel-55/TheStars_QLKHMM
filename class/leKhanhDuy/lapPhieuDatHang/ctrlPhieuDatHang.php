<?php
require_once __DIR__."/clsphieudathang.php";
class CtrlPhieuDatHang {
 public function __construct(private PhieuDatHang $model) {}
 public function xuLy($user,$data){return $this->model->save("order",$user,$data);}
}
