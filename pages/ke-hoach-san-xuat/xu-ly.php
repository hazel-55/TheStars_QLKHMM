<?php
declare(strict_types=1);

require_once __DIR__ . '/_init.php';

// Chỉ chấp nhận phương thức POST
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('Phương thức truy cập không hợp lệ.');
}

$action = '';
$id = '';

try {

    // Kiểm tra CSRF Token
    khCheckCsrf();

    // Lấy thao tác từ biểu mẫu
    $action = (string) ($_POST['action'] ?? '');

    switch ($action) {

        // Lưu kế hoạch bản nháp
        case 'luu_nhap':

            $id = $khController->luuBanNhap($_POST);

            khThongBao(
                'Lưu bản nháp thành công.'
            );

            khDiChuyen('index.php');

            break;


        // Lập kế hoạch và gửi phê duyệt
        case 'lap_va_gui':

            $id = $khController->lapVaGuiPheDuyet($_POST);

            khThongBao(
                'Đã gửi kế hoạch sản xuất chờ phê duyệt.'
            );

            khDiChuyen('index.php');

            break;


        // Cập nhật kế hoạch bản nháp
        case 'cap_nhat':

            $id = khMaDuongDan($_POST['id'] ?? '');

            $khController->capNhat($id, $_POST);

            khThongBao(
                'Cập nhật kế hoạch sản xuất thành công.'
            );

            khDiChuyen('index.php');

            break;


        // Xóa kế hoạch bản nháp
        case 'xoa':

            $id = khMaDuongDan($_POST['id'] ?? '');

            $khController->xoa($id);

            khThongBao(
                'Xóa kế hoạch bản nháp thành công.'
            );

            khDiChuyen('index.php');

            break;


        // Gửi bản nháp phê duyệt
        case 'gui_phe_duyet':

            $id = khMaDuongDan($_POST['id'] ?? '');

            $khController->guiPheDuyet($id);

            khThongBao(
                'Đã gửi kế hoạch sản xuất chờ phê duyệt.'
            );

            khDiChuyen('index.php');

            break;


        // Thao tác không hợp lệ
        default:

            throw new InvalidArgumentException(
                'Thao tác không hợp lệ.'
            );
    }

} catch (mysqli_sql_exception $e) {

    error_log('[KHSX Database] ' . $e->getMessage());

    khThongBao(
        'Không thể lưu dữ liệu. Vui lòng kiểm tra lại.',
        'error'
    );

} catch (InvalidArgumentException | RuntimeException $e) {

    khThongBao(
        $e->getMessage(),
        'error'
    );

} catch (Throwable $e) {

    error_log('[KHSX Error] ' . $e->getMessage());

    khThongBao(
        'Hệ thống xảy ra lỗi. Vui lòng thử lại.',
        'error'
    );
}

// Quay lại biểu mẫu nếu xảy ra lỗi khi lập kế hoạch
if (
    in_array($action, [
        'luu_nhap',
        'lap_va_gui'
    ], true)
) {

    khDiChuyen('lap-phieu.php');
}

// Quay lại biểu mẫu nếu cập nhật thất bại
if ($action === 'cap_nhat' && $id !== '') {

    khDiChuyen(
        'lap-phieu.php?id=' . rawurlencode($id)
    );
}

// Quay lại danh sách kế hoạch
khDiChuyen('index.php');
