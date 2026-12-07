<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/leHoangYen/yeuCauXuatNguyenLieu/clsxuatnguyenlieu.php';

// Chỉ xử lý khi biểu mẫu gửi bằng POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Lấy dữ liệu từ biểu mẫu
$makehoach = is_string($_POST['makehoach'] ?? null)
    ? trim($_POST['makehoach'])
    : '';

$ghichu = is_string($_POST['ghichu'] ?? null)
    ? trim($_POST['ghichu'])
    : '';

if (empty($_SESSION['daDangNhap']) || ($_SESSION['vaiTro'] ?? '') !== 'QUAN_LY_XUONG'
    || !is_string($_POST['csrf'] ?? null) || !isset($_SESSION['csrfXuatNguyenLieu'])
    || !hash_equals($_SESSION['csrfXuatNguyenLieu'], $_POST['csrf'])) {
    http_response_code(403);
    exit('Phiên gửi yêu cầu không hợp lệ.');
}

// Kiểm tra mã kế hoạch
if ($makehoach === '') {
    $_SESSION['thongbao_xuat'] = 'Không tìm thấy mã kế hoạch sản xuất.';
    $_SESSION['loai_thongbao_xuat'] = 'error';

    header('Location: index.php');
    exit;
}

// Kiểm tra độ dài ghi chú
if (mb_strlen($ghichu, 'UTF-8') > 500) {
    $_SESSION['thongbao_xuat'] = 'Ghi chú không được vượt quá 500 ký tự.';
    $_SESSION['loai_thongbao_xuat'] = 'error';

    header('Location: chitiet.php?makehoach=' . urlencode($makehoach));
    exit;
}

try {
    $xuatNguyenLieu = new XuatNguyenLieu($conn);

    $ketQua = $xuatNguyenLieu->lapYeuCauXuat(
        $makehoach,
        null,
        $ghichu
    );

    if (!empty($ketQua['success'])) {
        $_SESSION['thongbao_xuat'] = $ketQua['message'];
        $_SESSION['loai_thongbao_xuat'] = 'success';

        header('Location: danh_sach_phieu.php', true, 303);
        exit;
    }

    // Lập phiếu thất bại: quay lại chi tiết kế hoạch
    $_SESSION['thongbao_xuat'] = $ketQua['message']
        ?? 'Không thể lập yêu cầu xuất nguyên liệu.';

    $_SESSION['loai_thongbao_xuat'] = 'error';

    header('Location: chitiet.php?makehoach=' . urlencode($makehoach));
    exit;
} catch (Throwable $e) {
    $_SESSION['thongbao_xuat'] = 'Có lỗi xảy ra khi lưu yêu cầu xuất nguyên liệu.';
    $_SESSION['loai_thongbao_xuat'] = 'error';

    header('Location: chitiet.php?makehoach=' . urlencode($makehoach));
    exit;
}
