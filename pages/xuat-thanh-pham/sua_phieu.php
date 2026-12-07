<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';

$baseUrl = $menuConfig['baseUrl'];

// Thông tin người dùng từ session
$userName = $_SESSION['hoTen'] ?? '';
$role = $_SESSION['vaiTro'] ?? '';

$roleConfig = $menuConfig['roles'][$role];

$maPhieu = isset($_GET['maphieu'])
    ? trim($_GET['maphieu'])
    : '';

if ($maPhieu === '') {
    header('Location: danh_sach_phieu.php');
    exit;
}

$thongBao = '';
$loaiThongBao = '';
$phieu = null;
$dsChiTiet = array();

// Lấy thông tin phiếu
$sqlPhieu = "
    SELECT
        maPhieu,
        maDon,
        ngayLap,
        ngayGiaoDuKien,
        thongTinGiaoNhan,
        ghiChu,
        trangThai
    FROM PhieuYeuCauXuatThanhPham
    WHERE maPhieu = ?
";

$stmt = $conn->prepare($sqlPhieu);
$stmt->bind_param('s', $maPhieu);
$stmt->execute();

$result = $stmt->get_result();
$phieu = $result->fetch_assoc();
$stmt->close();

if (!$phieu) {
    die('Không tìm thấy phiếu yêu cầu xuất thành phẩm.');
}

// Chỉ cho phép sửa khi phiếu đang chờ xử lý
if ($phieu['trangThai'] !== 'Chờ xử lý') {
    $thongBao = 'Yêu cầu đã được tiếp nhận, không thể chỉnh sửa hoặc hủy.';
    $loaiThongBao = 'error';
} else {

    // Xử lý cập nhật
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $ngayGiaoDuKien = trim($_POST['ngayGiaoDuKien'] ?? '');
        $thongTinGiaoNhan = trim($_POST['thongTinGiaoNhan'] ?? '');
        $ghiChu = trim($_POST['ghiChu'] ?? '');
        $soLuong = $_POST['soLuong'] ?? array();

        $loi = '';

        if ($ngayGiaoDuKien === '') {
            $loi = 'Vui lòng chọn ngày giao dự kiến.';
        } elseif ($thongTinGiaoNhan === '') {
            $loi = 'Vui lòng nhập thông tin giao nhận.';
        } elseif (strlen($thongTinGiaoNhan) > 500) {
            $loi = 'Thông tin giao nhận không được vượt quá 500 ký tự.';
        } elseif (strlen($ghiChu) > 500) {
            $loi = 'Ghi chú không được vượt quá 500 ký tự.';
        }

        // Kiểm tra số lượng từng sản phẩm
        if ($loi === '') {
            foreach ($soLuong as $maBienThe => $sl) {
                if (!is_numeric($sl) || (float)$sl <= 0) {
                    $loi = 'Số lượng sản phẩm phải lớn hơn 0.';
                    break;
                }
            }
        }

        if ($loi === '') {
            try {
                $conn->begin_transaction();

                // Kiểm tra lại trạng thái trong database
                // để tránh sửa phiếu đã được tiếp nhận
                $sqlKiemTra = "
                    SELECT trangThai
                    FROM PhieuYeuCauXuatThanhPham
                    WHERE maPhieu = ?
                    FOR UPDATE
                ";

                $stmtKiemTra = $conn->prepare($sqlKiemTra);
                $stmtKiemTra->bind_param('s', $maPhieu);
                $stmtKiemTra->execute();

                $resultKiemTra = $stmtKiemTra->get_result();
                $trangThaiHienTai = $resultKiemTra->fetch_assoc();
                $stmtKiemTra->close();

                if (
                    !$trangThaiHienTai ||
                    $trangThaiHienTai['trangThai'] !== 'Chờ xử lý'
                ) {

                    throw new Exception(
                        'Yêu cầu đã được tiếp nhận, không thể chỉnh sửa hoặc hủy.'
                    );
                }

                // Cập nhật thông tin phiếu
                $sqlCapNhatPhieu = "
                    UPDATE PhieuYeuCauXuatThanhPham
                    SET
                        ngayGiaoDuKien = ?,
                        thongTinGiaoNhan = ?,
                        ghiChu = ?
                    WHERE maPhieu = ?
                ";

                $stmtCapNhat = $conn->prepare($sqlCapNhatPhieu);
                $stmtCapNhat->bind_param(
                    'ssss',
                    $ngayGiaoDuKien,
                    $thongTinGiaoNhan,
                    $ghiChu,
                    $maPhieu
                );
                $stmtCapNhat->execute();
                $stmtCapNhat->close();

                // Cập nhật số lượng chi tiết
                $sqlCapNhatChiTiet = "
                    UPDATE ChiTietYeuCauXuatThanhPham
                    SET soLuongYeuCau = ?
                    WHERE maPhieu = ? AND maBienThe = ?
                ";

                $stmtChiTiet = $conn->prepare($sqlCapNhatChiTiet);

                // Lấy danh sách mã biến thể thực tế thuộc phiếu
                $sqlMaBienThe = "
                    SELECT maBienThe
                    FROM ChiTietYeuCauXuatThanhPham
                    WHERE maPhieu = ?
                ";

                $stmtMaBienThe = $conn->prepare($sqlMaBienThe);
                $stmtMaBienThe->bind_param('s', $maPhieu);
                $stmtMaBienThe->execute();

                $resultMaBienThe = $stmtMaBienThe->get_result();

                $maBienTheHopLe = array();

                while ($row = $resultMaBienThe->fetch_assoc()) {
                    $maBienTheHopLe[] = $row['maBienThe'];
                }

                $stmtMaBienThe->close();

                foreach ($maBienTheHopLe as $maBienThe) {

                    if (!isset($soLuong[$maBienThe])) {
                        throw new Exception(
                            'Thiếu số lượng của một sản phẩm trong phiếu.'
                        );
                    }

                    $sl = trim($soLuong[$maBienThe]);

                    if (!is_numeric($sl) || (float)$sl <= 0) {
                        throw new Exception(
                            'Số lượng sản phẩm không hợp lệ.'
                        );
                    }

                    $soLuongCapNhat = (float)$sl;

                    $stmtChiTiet->bind_param(
                        'dss',
                        $soLuongCapNhat,
                        $maPhieu,
                        $maBienThe
                    );

                    $stmtChiTiet->execute();
                }

                $stmtChiTiet->close();

                $conn->commit();

                header(
                    'Location: chi_tiet_phieu.php?maphieu=' .
                        urlencode($maPhieu) . '&thongbao=capnhat'
                );
                exit;
            } catch (Exception $e) {
                $conn->rollback();

                $thongBao = $e->getMessage();
                $loaiThongBao = 'error';
            }
        } else {
            $thongBao = $loi;
            $loaiThongBao = 'error';
        }
    }

    // Lấy chi tiết sản phẩm trong phiếu
    $sqlChiTiet = "
        SELECT
            ct.maBienThe,
            ct.soLuongYeuCau,
            ct.ghiChu,
            bt.mauSac,
            bt.kichThuoc,
            hh.TenHang,
            hh.DonViTinh
        FROM ChiTietYeuCauXuatThanhPham ct
        LEFT JOIN BienTheHangHoa bt
            ON ct.maBienThe = bt.maBienThe
        LEFT JOIN HangHoa hh
            ON bt.maHangHoa = hh.MaHang
        WHERE ct.maPhieu = ?
        ORDER BY hh.TenHang, ct.maBienThe
    ";

    $stmtChiTiet = $conn->prepare($sqlChiTiet);
    $stmtChiTiet->bind_param('s', $maPhieu);
    $stmtChiTiet->execute();

    $resultChiTiet = $stmtChiTiet->get_result();

    while ($row = $resultChiTiet->fetch_assoc()) {
        $dsChiTiet[] = $row;
    }

    $stmtChiTiet->close();
}

// Nếu POST bị lỗi, giữ lại số lượng người dùng vừa nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['soLuong'])) {
    foreach ($dsChiTiet as &$item) {
        $maBienThe = $item['maBienThe'];

        if (isset($_POST['soLuong'][$maBienThe])) {
            $item['soLuongYeuCau'] = $_POST['soLuong'][$maBienThe];
        }
    }
    unset($item);
}

renderHeader(
    'Sửa phiếu yêu cầu xuất thành phẩm',
    $userName,
    $roleConfig['roleName'],
    $baseUrl
);

renderSidebar(
    $roleConfig['items'],
    'danh-sach-phieu-xuat-thanh-pham',
    $roleConfig['roleName'],
    $menuConfig['bottomItems'] ?? array()
);
?>
?>

<main class="app-main">

    <link rel="stylesheet"
        href="<?= htmlspecialchars(
                    rtrim($baseUrl, '/') . '/assets/css/xuat_thanh_pham.css?v=20',
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>">

    <div class="xtp-page">

        <div class="xtp-edit-header">
            <div>
                <h2 class="xtp-title">Sửa phiếu yêu cầu xuất thành phẩm</h2>
                <p class="xtp-muted">
                    Cập nhật thông tin phiếu và số lượng sản phẩm yêu cầu xuất.
                </p>
            </div>

            <a href="danh_sach_phieu.php" class="xtp-button xtp-secondary">
                Quay lại
            </a>
        </div>

        <?php if ($thongBao !== ''): ?>
            <div class="xtp-alert <?= $loaiThongBao === 'error' ? 'xtp-error' : 'xtp-success' ?>">
                <?= htmlspecialchars($thongBao) ?>
            </div>
        <?php endif; ?>

        <div class="xtp-card">

            <div class="xtp-edit-info">
                <div>
                    <span>Mã phiếu</span>
                    <strong><?= htmlspecialchars($phieu['maPhieu']) ?></strong>
                </div>

                <div>
                    <span>Mã đơn hàng</span>
                    <strong><?= htmlspecialchars($phieu['maDon']) ?></strong>
                </div>

                <div>
                    <span>Ngày lập</span>
                    <strong>
                        <?= htmlspecialchars(date('d/m/Y', strtotime($phieu['ngayLap']))) ?>
                    </strong>
                </div>

                <div>
                    <span>Trạng thái</span>
                    <strong>
                        <span class="xtp-badge">
                            <?= htmlspecialchars($phieu['trangThai']) ?>
                        </span>
                    </strong>
                </div>
            </div>

            <?php if ($phieu['trangThai'] === 'Chờ xử lý'): ?>

                <form method="POST" action="" class="xtp-edit-form">

                    <h3 class="xtp-edit-section-title">
                        Thông tin giao nhận
                    </h3>

                    <div class="xtp-edit-grid">

                        <div class="xtp-form-group">
                            <label for="ngayGiaoDuKien">
                                Ngày giao dự kiến <span>*</span>
                            </label>

                            <input
                                type="date"
                                id="ngayGiaoDuKien"
                                name="ngayGiaoDuKien"
                                value="<?= htmlspecialchars(
                                            $_POST['ngayGiaoDuKien']
                                                ?? $phieu['ngayGiaoDuKien']
                                        ) ?>"
                                required>
                        </div>

                        <div class="xtp-form-group xtp-edit-full">
                            <label for="thongTinGiaoNhan">
                                Thông tin giao nhận <span>*</span>
                            </label>

                            <textarea
                                id="thongTinGiaoNhan"
                                name="thongTinGiaoNhan"
                                rows="3"
                                maxlength="500"
                                required><?= htmlspecialchars(
                                                $_POST['thongTinGiaoNhan']
                                                    ?? $phieu['thongTinGiaoNhan']
                                            ) ?></textarea>
                        </div>

                        <div class="xtp-form-group xtp-edit-full">
                            <label for="ghiChu">Ghi chú</label>

                            <textarea
                                id="ghiChu"
                                name="ghiChu"
                                rows="3"
                                maxlength="500"><?= htmlspecialchars(
                                                    $_POST['ghiChu']
                                                        ?? $phieu['ghiChu']
                                                ) ?></textarea>
                        </div>

                    </div>

                    <h3 class="xtp-edit-section-title">
                        Danh sách sản phẩm yêu cầu xuất
                    </h3>

                    <div class="xtp-scroll">
                        <table class="xtp-list-table xtp-edit-table">
                            <thead>
                                <tr>
                                    <th>STT</th>
                                    <th>Mã biến thể</th>
                                    <th>Tên hàng hóa</th>
                                    <th>Màu sắc</th>
                                    <th>Kích thước</th>
                                    <th>Đơn vị tính</th>
                                    <th>Số lượng yêu cầu</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (count($dsChiTiet) > 0): ?>

                                    <?php foreach ($dsChiTiet as $index => $item): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>

                                            <td>
                                                <?= htmlspecialchars($item['maBienThe']) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($item['TenHang'] ?? '') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($item['mauSac'] ?? '') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($item['kichThuoc'] ?? '') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($item['DonViTinh'] ?? '') ?>
                                            </td>

                                            <td>
                                                <input
                                                    type="number"
                                                    name="soLuong[<?= htmlspecialchars($item['maBienThe']) ?>]"
                                                    value="<?= htmlspecialchars((string)$item['soLuongYeuCau']) ?>"
                                                    min="0.001"
                                                    step="0.001"
                                                    class="xtp-edit-quantity"
                                                    required>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>

                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="xtp-empty">
                                            Phiếu chưa có sản phẩm chi tiết.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="xtp-edit-actions">
                        <a href="danh_sach_phieu.php"
                            class="xtp-button xtp-secondary">
                            Hủy
                        </a>

                        <button
                            type="submit"
                            class="xtp-button xtp-primary"
                            <?= count($dsChiTiet) === 0 ? 'disabled' : '' ?>>
                            Lưu thay đổi
                        </button>
                    </div>

                </form>

            <?php else: ?>

                <div class="xtp-alert xtp-error">
                    Yêu cầu đã được tiếp nhận, không thể chỉnh sửa hoặc hủy.
                </div>

            <?php endif; ?>

        </div>
    </div>
</main>

<?php
require_once __DIR__ . '/../../components/layout/footer.php';
?>