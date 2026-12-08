
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/leHoangYen/dieuPhoiKho/clsDieuPhoiKho.php';

$dieuPhoi = new DieuPhoiKho($conn);

function thongBaoDieuPhoi($noiDung, $loai = 'error', $maLenh = '')
{
    $_SESSION['thongbao_dieuphoi'] = $noiDung;
    $_SESSION['loai_thongbao_dieuphoi'] = $loai;

    if ($loai === 'success' && $maLenh !== '') {

        header(
            'Location: chi_tiet_lenh.php?maLenh=' .
                urlencode($maLenh)
        );
    } else {

        header('Location: index.php');
    }

    exit;
}

/* =========================================
   1. KIỂM TRA REQUEST
========================================= */

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST'
    || !isset($_POST['xacNhan'])
) {
    header('Location: index.php');
    exit;
}

/* =========================================
   2. LẤY DỮ LIỆU FORM
========================================= */

$maYeuCau = trim(
    $_POST['maYeuCau']
        ?? $_POST['maPhieu']
        ?? ''
);

$loaiNghiepVu = trim($_POST['loaiNghiepVu'] ?? '');
if (in_array($loaiNghiepVu, [DieuPhoiKho::NHAP_NCC, 'Nhập thành phẩm'], true)) {
    $token = $_POST['csrf'] ?? null;
    if (empty($_SESSION['daDangNhap']) || ($_SESSION['vaiTro'] ?? '') !== 'QUAN_LY_KHO'
        || !is_string($token) || empty($_SESSION['csrf_dieu_phoi_ncc'])
        || !hash_equals($_SESSION['csrf_dieu_phoi_ncc'], $token)) {
        http_response_code(403);
        exit('Bạn không có quyền lập lệnh hoặc phiên biểu mẫu đã hết hạn.');
    }
}
$maKho = trim($_POST['maKho'] ?? '');
$ghiChu = trim($_POST['ghiChu'] ?? '');

if ($maYeuCau === '') {
    thongBaoDieuPhoi('Không tìm thấy mã yêu cầu.');
}

if ($maKho === '') {
    thongBaoDieuPhoi('Vui lòng chọn kho.');
}

/* =========================================
   3. KIỂM TRA LOẠI NGHIỆP VỤ
========================================= */

$danhSachLoai = [
    'Xuất thành phẩm',
    'Xuất nguyên liệu',
    'Nhập thành phẩm',
    DieuPhoiKho::NHAP_NCC,
    DieuPhoiKho::XU_LY_HANG_LOI
];

if (!in_array($loaiNghiepVu, $danhSachLoai, true)) {
    thongBaoDieuPhoi('Loại nghiệp vụ không hợp lệ.');
}

/* =========================================
   4. ĐÓNG GÓI DỮ LIỆU
========================================= */

$duLieu = [
    'maYeuCau' => $maYeuCau,
    'loaiNghiepVu' => $loaiNghiepVu,
    'maKho' => $maKho,
    'maViTriNhap' => $_POST['maViTriNhap'] ?? null,
    'bienTheNhap' => $_POST['bienTheNhap'] ?? [],
    'ghiChu' => $ghiChu
];

/* =========================================
   5. GỌI CLASS LẬP LỆNH
========================================= */

try {

    $ketQua = $dieuPhoi->lapLenhDieuPhoi($duLieu);

    if (
        is_array($ketQua)
        && !empty($ketQua['thanhCong'])
        && !empty($ketQua['maLenh'])
    ) {

        thongBaoDieuPhoi(
            $ketQua['thongBao'] ?? 'Lập lệnh điều phối thành công.',
            'success',
            $ketQua['maLenh']
        );
    }

    thongBaoDieuPhoi(
        $ketQua['thongBao'] ?? 'Không thể lập lệnh điều phối.'
    );
} catch (Throwable $e) {

    error_log(
        'Lỗi lập lệnh điều phối: ' . $e->getMessage()
    );

    thongBaoDieuPhoi(
        'Lỗi khi lưu lệnh điều phối: ' . $e->getMessage()
    );
}
