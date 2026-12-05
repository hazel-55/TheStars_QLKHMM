<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/nguyenTuanKiet/dangXuat/DangXuat.php';

header('Cache-Control: no-store');

if (!(new DangXuat())->kiemTraPhienDangNhap() || empty($_SESSION['maNguoiDung'])) {
    header('Location: ../../index.php');
    exit;
}

$thoiGianHoatDong = $_SESSION['thoiGianHoatDong']
    ?? $_SESSION['thoiGianDangNhap']
    ?? time();

if (time() - $thoiGianHoatDong >= 1800) {
    $_SESSION = [];
    session_regenerate_id(true);
    header('Location: ../../index.php?phienHetHan=1');
    exit;
}

$role = $_SESSION['vaiTro'] ?? '';

if ($role !== 'NHAN_VIEN_KHO') {
    http_response_code(403);
    exit('Bạn không có quyền truy cập chức năng này.');
}

$_SESSION['thoiGianHoatDong'] = time();
$maNhanVien = $_SESSION['maNguoiDung'];
$userName = $_SESSION['hoTen'] ?? '';
