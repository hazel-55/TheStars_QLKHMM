
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';

// Chỉ chấp nhận yêu cầu xóa bằng POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['thongbao_xuat_thanh_pham'] =
        'Yêu cầu không hợp lệ.';

    header('Location: danh_sach_phieu.php');
    exit;
}

// Lấy mã phiếu
$maPhieu = isset($_POST['maPhieu'])
    ? trim($_POST['maPhieu'])
    : '';

if ($maPhieu === '') {
    $_SESSION['thongbao_xuat_thanh_pham'] =
        'Không tìm thấy mã phiếu cần xóa.';

    header('Location: danh_sach_phieu.php');
    exit;
}

try {
    // Bắt đầu transaction
    $conn->begin_transaction();

    // Kiểm tra phiếu và khóa dòng dữ liệu
    $sql = "
        SELECT trangThai
        FROM PhieuYeuCauXuatThanhPham
        WHERE maPhieu = ?
        FOR UPDATE
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception($conn->error);
    }

    $stmt->bind_param('s', $maPhieu);
    $stmt->execute();

    $result = $stmt->get_result();
    $phieu = $result->fetch_assoc();

    $stmt->close();

    // Phiếu không tồn tại
    if (!$phieu) {
        $conn->rollback();

        $_SESSION['thongbao_xuat_thanh_pham'] =
            'Phiếu yêu cầu không tồn tại hoặc đã được xóa.';

        header('Location: danh_sach_phieu.php');
        exit;
    }

    // Chỉ xóa phiếu đang chờ xử lý
    if ($phieu['trangThai'] !== 'Chờ xử lý') {
        $conn->rollback();

        $_SESSION['thongbao_xuat_thanh_pham'] =
            'Không thể xóa phiếu vì phiếu không còn ở trạng thái Chờ xử lý.';

        header('Location: danh_sach_phieu.php');
        exit;
    }

    // Xóa chi tiết phiếu trước
    $sqlChiTiet = "
        DELETE FROM ChiTietYeuCauXuatThanhPham
        WHERE maPhieu = ?
    ";

    $stmtChiTiet = $conn->prepare($sqlChiTiet);

    if (!$stmtChiTiet) {
        throw new Exception($conn->error);
    }

    $stmtChiTiet->bind_param('s', $maPhieu);

    if (!$stmtChiTiet->execute()) {
        throw new Exception($stmtChiTiet->error);
    }

    $stmtChiTiet->close();

    // Xóa phiếu chính
    $sqlPhieu = "
        DELETE FROM PhieuYeuCauXuatThanhPham
        WHERE maPhieu = ?
          AND trangThai = 'Chờ xử lý'
    ";

    $stmtPhieu = $conn->prepare($sqlPhieu);

    if (!$stmtPhieu) {
        throw new Exception($conn->error);
    }

    $stmtPhieu->bind_param('s', $maPhieu);

    if (!$stmtPhieu->execute()) {
        throw new Exception($stmtPhieu->error);
    }

    // Kiểm tra có xóa được phiếu không
    if ($stmtPhieu->affected_rows !== 1) {
        throw new Exception(
            'Không thể xóa phiếu yêu cầu.'
        );
    }

    $stmtPhieu->close();

    // Hoàn tất transaction
    $conn->commit();

    $_SESSION['thongbao_xuat_thanh_pham'] =
        'Đã xóa phiếu ' . $maPhieu . ' thành công.';
} catch (Throwable $e) {

    // Nếu có lỗi thì hoàn tác
    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        // Bỏ qua lỗi rollback
    }

    $_SESSION['thongbao_xuat_thanh_pham'] =
        'Xóa phiếu thất bại: ' . $e->getMessage();
}

// Quay về danh sách phiếu
header('Location: danh_sach_phieu.php');
exit;
?>
