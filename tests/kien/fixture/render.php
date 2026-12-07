<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
[, $dir, $page, $actor, $query] = $argv;
session_start();
$_SESSION = ['MaNguoiDung'=>$actor];
$_SERVER['REQUEST_METHOD'] = 'GET';
parse_str($query, $_GET);
http_response_code(200);
ob_start();
register_shutdown_function(static function () {
    $html = ob_get_clean();
    echo json_encode([http_response_code(), $html], JSON_THROW_ON_ERROR);
});
require "$dir/pages/$page/index.php";
