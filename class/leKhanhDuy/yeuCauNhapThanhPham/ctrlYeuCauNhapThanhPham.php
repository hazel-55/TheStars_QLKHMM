<?php
require_once __DIR__."/clsyeucaunhapthanhpham.php";
class CtrlYeuCauNhapThanhPham {
 public function __construct(private YeuCauNhapThanhPham $model) {}
 public function xuLy($user,$data){return $this->model->save("receive",$user,$data);}
}
