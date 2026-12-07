<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/leHoangYen/yeuCauXuatNguyenLieu/clsxuatnguyenlieu.php';

$xuatNguyenLieu = new XuatNguyenLieu($conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['daDangNhap']) || ($_SESSION['vaiTro'] ?? '') !== 'QUAN_LY_XUONG'
    || !is_string($_POST['csrf'] ?? null) || !isset($_SESSION['csrfXuatNguyenLieu'])
    || !hash_equals($_SESSION['csrfXuatNguyenLieu'], $_POST['csrf'])) {
    http_response_code(403);
    exit('Phiên gửi yêu cầu không hợp lệ.');
}

$mayeucau = is_string($_POST['mayeucau'] ?? null) ? trim($_POST['mayeucau']) : '';

if ($mayeucau === '') {
    $_SESSION['thongbao_xuat'] = 'Không tìm thấy mã phiếu cần xóa.';
    $_SESSION['loai_thongbao_xuat'] = 'error';

    header('Location: index.php');
    exit;
}

try {
    // Lấy mã kế hoạch để quay lại đúng trang sau khi xóa.
    $phieu = $xuatNguyenLieu->layThongTinPhieu(
        $mayeucau,
        null
    );

    if (!$phieu) {
        throw new Exception(
            'Không tìm thấy phiếu yêu cầu.'
        );
    }

    $makehoach = $phieu['makehoach'] ?? '';

    // Hàm này xóa chi tiết trước, sau đó xóa phiếu chính.
    $ketQua = $xuatNguyenLieu->xoaYeuCauXuat(
        $mayeucau,
        null
    );

    $_SESSION['thongbao_xuat'] = $ketQua['message'];
    $_SESSION['loai_thongbao_xuat'] =
        $ketQua['success'] ? 'success' : 'error';

    if ($makehoach !== '') {
        header(
            'Location: chitiet.php?makehoach=' . urlencode($makehoach)
        );
    } else {
        header('Location: index.php');
    }
    exit;
} catch (Throwable $e) {
    $_SESSION['thongbao_xuat'] = $e->getMessage();
    $_SESSION['loai_thongbao_xuat'] = 'error';

    header('Location: index.php');
    exit;
}
