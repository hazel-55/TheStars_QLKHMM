<?php
/**
 * API JSON: danh sách hàng đang có tồn trong một kho (dùng cho bảng chọn hàng khi lập yêu cầu chuyển kho).
 * GET maKho, q (từ khóa), page, pageSize.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/phanDaiDuong/clsHangTrongKho.php';

try {
    // Chỉ phục vụ trang lập yêu cầu (đã mở trang nên có token phiên).
    if (empty($_SESSION['daDangNhap']) || empty($_SESSION['ck_csrf'])) {
        http_response_code(403);
        echo json_encode(['error' => 'Phiên làm việc hết hạn. Tải lại trang.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $maKho = trim((string) ($_GET['maKho'] ?? ''));
    if ($maKho === '' || !HangTrongKho::kho($conn, $maKho)) {
        http_response_code(400);
        echo json_encode(['error' => 'Kho không tồn tại hoặc đã ngừng hoạt động.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
    $result = HangTrongKho::timKiem($conn, $maKho, $q, $_GET['page'] ?? 1, $_GET['pageSize'] ?? 10);
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Không tải được danh sách hàng trong kho.'], JSON_UNESCAPED_UNICODE);
}
