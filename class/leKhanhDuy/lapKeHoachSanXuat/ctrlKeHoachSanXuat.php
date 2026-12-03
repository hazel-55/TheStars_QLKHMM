<?php
require_once __DIR__."/clskehoachsanxuat.php";
class CtrlKeHoachSanXuat {
 public function __construct(private KeHoachSanXuat $model) {}
 public function xuLy($user,$data){return $this->model->save("plan",$user,$data);}
}
