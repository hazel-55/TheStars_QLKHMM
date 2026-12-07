<?php
require_once __DIR__."/clspheduyetkehoachsanxuat.php";
class CtrlPheDuyetKeHoachSanXuat {
 public function __construct(private PheDuyetKeHoachSanXuat $model) {}
 public function xuLy($user,$data){return $this->model->save("approve",$user,$data);}
}
