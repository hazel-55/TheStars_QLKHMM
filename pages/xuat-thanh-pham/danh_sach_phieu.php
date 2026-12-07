<?php
require_once __DIR__ . '/../../class/common/pagination.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';

$baseUrl = $menuConfig['baseUrl'];

// Thông tin người dùng từ session
$userName = $_SESSION['hoTen'] ?? '';
$role = $_SESSION['vaiTro'] ?? '';

$roleConfig = $menuConfig['roles'][$role];

$tukhoa = trim($_GET['tukhoa'] ?? '');

$dsPhieu = [];
$loi = '';

try {

    $sql = "
        SELECT
            p.maPhieu,
            p.maDon,
            p.ngayLap,
            p.ngayGiaoDuKien,
            p.thongTinGiaoNhan,
            p.ghiChu,
            p.trangThai,
            p.maNguoiLap,
            nl.HoTen AS tenNguoiLap

        FROM PhieuYeuCauXuatThanhPham p

        LEFT JOIN NguoiDung nl
            ON p.maNguoiLap = nl.MaNguoiDung

        WHERE
            p.maPhieu LIKE ?
            OR p.maDon LIKE ?
            OR nl.HoTen LIKE ?

        ORDER BY
            p.ngayLap DESC,
            p.maPhieu DESC
    ";

    $stmt = $conn->prepare($sql);

    $tuKhoaTimKiem = '%' . $tukhoa . '%';

    $stmt->bind_param(
        'sss',
        $tuKhoaTimKiem,
        $tuKhoaTimKiem,
        $tuKhoaTimKiem
    );

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $dsPhieu[] = $row;
    }

    $stmt->close();
} catch (Throwable $e) {
    $loi = 'Lỗi: ' . $e->getMessage();
}

renderHeader(
    'Danh sách phiếu yêu cầu xuất thành phẩm',
    $userName,
    $roleConfig['roleName'],
    $baseUrl
);

renderSidebar(
    $roleConfig['items'],
    'xuat-thanh-pham',
    $roleConfig['roleName'],
    $menuConfig['bottomItems'] ?? []
);
?>

<link rel="stylesheet"
    href="<?= htmlspecialchars(
                rtrim($baseUrl, '/') . '/assets/css/xuat_thanh_pham.css?v=22',
                ENT_QUOTES,
                'UTF-8'
            ) ?>">

<style>
    .xtp-badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .xtp-status-cho-xu-ly {
        background: #fff3cd;
        color: #856404;
    }

    .xtp-status-da-xu-ly {
        background: #d1ecf1;
        color: #0c5460;
    }

    .xtp-status-da-huy {
        background: #f8d7da;
        color: #721c24;
    }

    .xtp-status-default {
        background: #e2e3e5;
        color: #383d41;
    }
</style>

<main class="app-main">

    <div class="xtp-page">

        <div class="xtp-header">
            <div>
                <h2 class="xtp-title">
                    Danh sách phiếu yêu cầu xuất thành phẩm
                </h2>

                <p class="xtp-muted">
                    Quản lý các phiếu yêu cầu xuất thành phẩm theo đơn hàng
                </p>
            </div>

            <a href="index.php" class="xtp-back-button">
                <i class="fas fa-arrow-left"></i>
                ← Quay lại
            </a>
        </div>

        <?php if (isset($_SESSION['thongbao_xuat_thanh_pham'])): ?>
            <div class="xtp-alert xtp-success">
                <?= htmlspecialchars($_SESSION['thongbao_xuat_thanh_pham'], ENT_QUOTES, 'UTF-8') ?>
            </div>

            <?php unset($_SESSION['thongbao_xuat_thanh_pham']); ?>
        <?php endif; ?>

        <?php if ($loi !== ''): ?>
            <div class="xtp-alert xtp-error">
                <?= htmlspecialchars($loi, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="xtp-card">

            <div class="xtp-card-header">
                <h3>Tra cứu phiếu yêu cầu</h3>
            </div>

            <form method="GET" action="danh_sach_phieu.php" class="xtp-search-form">

                <div class="xtp-form-group">
                    <input
                        type="text"
                        name="tukhoa"
                        value="<?= htmlspecialchars($tukhoa, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Nhập mã phiếu, mã đơn hàng hoặc tên người lập...">
                </div>

                <button type="submit" class="xtp-button xtp-primary">
                    Tìm kiếm
                </button>

                <a href="danh_sach_phieu.php" class="xtp-button xtp-secondary">
                    Làm mới
                </a>

            </form>

            <div class="xtp-table-heading">
                <h3>Danh sách phiếu</h3>
                <span>Tổng số: <?= count($dsPhieu) ?> phiếu</span>
            </div>

            <div class="xtp-scroll">

                <?php $phanTrang = phanTrang($dsPhieu, $_GET['page'] ?? null); ?>
                <table class="xtp-list-table">

                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Mã phiếu</th>
                            <th>Mã đơn hàng</th>
                            <th>Ngày lập</th>
                            <th>Ngày giao dự kiến</th>
                            <th>Người lập</th>
                            <th>Ghi chú</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!empty($dsPhieu)): ?>

                            <?php foreach ($phanTrang['duLieu'] as $index => $phieu): ?>

                                <?php
                                $trangThai = trim($phieu['trangThai'] ?? '');

                                $classTrangThai = 'xtp-status-default';

                                if ($trangThai === 'Chờ xử lý') {
                                    $classTrangThai = 'xtp-status-cho-xu-ly';
                                } elseif ($trangThai === 'Đã xử lý') {
                                    $classTrangThai = 'xtp-status-da-xu-ly';
                                } elseif ($trangThai === 'Đã hủy') {
                                    $classTrangThai = 'xtp-status-da-huy';
                                }
                                ?>

                                <tr>

                                    <td><?= $index + 1 ?></td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($phieu['maPhieu'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($phieu['maDon'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= !empty($phieu['ngayLap'])
                                            ? htmlspecialchars(date('d/m/Y H:i', strtotime($phieu['ngayLap'])), ENT_QUOTES, 'UTF-8')
                                            : '--' ?>
                                    </td>

                                    <td>
                                        <?= !empty($phieu['ngayGiaoDuKien'])
                                            ? htmlspecialchars(date('d/m/Y', strtotime($phieu['ngayGiaoDuKien'])), ENT_QUOTES, 'UTF-8')
                                            : '--' ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($phieu['tenNguoiLap'] ?? 'Không xác định', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($phieu['ghiChu'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <span class="xtp-badge <?= $classTrangThai ?>">
                                            <?= htmlspecialchars($trangThai, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="xtp-actions">

                                            <a
                                                href="chi_tiet_phieu.php?maphieu=<?= urlencode($phieu['maPhieu']) ?>"
                                                class="xtp-action-view">
                                                Xem
                                            </a>

                                            <?php if ($trangThai === 'Chờ xử lý'): ?>

                                                <a
                                                    href="sua_phieu.php?maphieu=<?= urlencode($phieu['maPhieu']) ?>"
                                                    class="xtp-action-edit">
                                                    Sửa
                                                </a>

                                                <form
                                                    method="POST"
                                                    action="xoa_phieu.php"
                                                    onsubmit="return confirm('Bạn có chắc chắn muốn xóa phiếu này không?');">

                                                    <input
                                                        type="hidden"
                                                        name="maPhieu"
                                                        value="<?= htmlspecialchars($phieu['maPhieu'], ENT_QUOTES, 'UTF-8') ?>">

                                                    <button type="submit" class="xtp-action-delete">
                                                        Xóa
                                                    </button>

                                                </form>

                                            <?php endif; ?>

                                        </div>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="9" class="xtp-empty">
                                    <?php if ($loi === ''): ?>
                                        Không tìm thấy phiếu yêu cầu xuất thành phẩm.
                                    <?php else: ?>
                                        Không thể hiển thị dữ liệu.
                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>
            <?php hienThiPhanTrang($phanTrang, $_GET); ?>

        </div>

    </div>

</main>

<?php renderFooter(); ?>