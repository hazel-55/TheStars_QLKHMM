<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['daDangNhap']) || empty($_SESSION['maNguoiDung'])) {
    header('Location: ../../index.php');
    exit;
}

$role = $_SESSION['vaiTro'] ?? '';
if ($role !== 'KIEM_DINH') {
    http_response_code(403);
    exit('Bạn không có quyền truy cập chức năng kiểm định.');
}

$maNhanVien = $_SESSION['maNguoiDung'];
$userName = $_SESSION['hoTen'] ?? '';
