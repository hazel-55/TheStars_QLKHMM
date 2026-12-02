
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';

function chuyenTrangDanhSachLenh($noiDung, $loai = 'error')
{
    $_SESSION['thongbao_dieuphoi'] = $noiDung;
    $_SESSION['loai_thongbao_dieuphoi'] = $loai;

    header('Location: danh_sach_lenh.php');
    exit;
}

// Chỉ chấp nhận POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: danh_sach_lenh.php');
    exit;
}

$maLenh = trim($_POST['maLenh'] ?? '');

if ($maLenh === '') {
    chuyenTrangDanhSachLenh('Không tìm thấy mã lệnh điều phối.');
}

$daBatDauGiaoDich = false;

try {

    // Bắt đầu transaction
    $conn->begin_transaction();
    $daBatDauGiaoDich = true;

    // Lấy thông tin lệnh và khóa dòng để tránh xử lý đồng thời
    $sql = "
        SELECT
            maLenh,
            loaiNghiepVu,
            maYCXTP,
            maYCXNL,
            trangThai
        FROM LenhDieuPhoi
        WHERE maLenh = ?
        FOR UPDATE
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $maLenh);
    $stmt->execute();

    $result = $stmt->get_result();
    $lenh = $result->fetch_assoc();

    $stmt->close();

    if (!$lenh) {
        throw new Exception('Không tìm thấy lệnh điều phối.');
    }

    // Chỉ được hủy lệnh đang chờ tiếp nhận
    if ($lenh['trangThai'] !== 'Chờ tiếp nhận') {
        throw new Exception(
            'Lệnh điều phối không còn ở trạng thái Chờ tiếp nhận nên không thể hủy.'
        );
    }

    // Hủy lệnh điều phối
    $sql = "
        UPDATE LenhDieuPhoi
        SET trangThai = 'Đã hủy'
        WHERE maLenh = ?
          AND trangThai = 'Chờ tiếp nhận'
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $maLenh);
    $stmt->execute();

    if ($stmt->affected_rows !== 1) {
        $stmt->close();
        throw new Exception('Không thể cập nhật trạng thái lệnh điều phối.');
    }

    $stmt->close();

    // Nếu là lệnh xuất thành phẩm:
    // Trả phiếu yêu cầu xuất thành phẩm về Chờ xử lý
    if (!empty($lenh['maYCXTP'])) {

        $sql = "
            UPDATE PhieuYeuCauXuatThanhPham
            SET trangThai = 'Chờ xử lý'
            WHERE maPhieu = ?
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $lenh['maYCXTP']);
        $stmt->execute();
        $stmt->close();
    }

    // Nếu là lệnh xuất nguyên liệu:
    // Trả phiếu yêu cầu xuất nguyên liệu về Chờ xử lý
    if (!empty($lenh['maYCXNL'])) {

        $sql = "
            UPDATE PhieuYeuCauXuatNguyenLieu
            SET TrangThai = 'Chờ xử lý'
            WHERE MaYeuCau = ?
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $lenh['maYCXNL']);
        $stmt->execute();
        $stmt->close();
    }

    // Hoàn tất transaction
    $conn->commit();
    $daBatDauGiaoDich = false;

    chuyenTrangDanhSachLenh(
        'Hủy lệnh điều phối thành công.',
        'success'
    );
} catch (Throwable $e) {

    if ($daBatDauGiaoDich) {
        $conn->rollback();
    }

    chuyenTrangDanhSachLenh(
        'Hủy lệnh thất bại: ' . $e->getMessage(),
        'error'
    );
}
?>
