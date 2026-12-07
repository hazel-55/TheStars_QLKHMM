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

// Lấy vai trò từ session
$role = $_SESSION['vaiTro'] ?? '';

$roleConfig = $menuConfig['roles'][$role];

// Lấy thông tin người dùng từ session
$maNguoiLap = $_SESSION['maNguoiDung'] ?? '';
$userName = $_SESSION['hoTen'] ?? '';

// Lấy từ khóa và trạng thái lọc.
$tukhoa = trim($_GET['tukhoa'] ?? '');
$trangThaiLoc = trim($_GET['trangThai'] ?? '');

$danhSachLenh = [];
$thongBao = '';
$loaiThongBao = '';

// Lấy thông báo từ session.
if (isset($_SESSION['thongbao_dieuphoi'])) {
    $thongBao = $_SESSION['thongbao_dieuphoi'];
    $loaiThongBao = $_SESSION['loai_thongbao_dieuphoi'] ?? 'success';

    unset($_SESSION['thongbao_dieuphoi']);
    unset($_SESSION['loai_thongbao_dieuphoi']);
}

try {
    // Lấy danh sách lệnh điều phối từ database.
    $sql = "
        SELECT
            ld.maLenh,
            ld.ngayLap,
            ld.loaiNghiepVu,
            ld.trangThai,
            ld.ghiChu,
            ld.maYCXTP,
            ld.maYCXNL,
            ld.maYCCK,
            ld.maBBHangLoi,
            ld.maBBHoanTra,
            ld.maYCNhapTP,
            ld.maDonNCC,

            COALESCE(
                ld.maYCXTP,
                ld.maYCXNL,
                ld.maYCCK,
                ld.maBBHangLoi,
                ld.maBBHoanTra,
                ld.maYCNhapTP,
                ld.maDonNCC
            ) AS maPhieu,

            nd.HoTen AS tenNguoiLap,
            nv.HoTen AS tenNhanVienKho,

           k.MaKho AS maKho,
k.TenKho AS tenKho,
k.LoaiKho AS loaiKho

        FROM LenhDieuPhoi ld

        LEFT JOIN NguoiDung nd
            ON ld.maNguoiLap = nd.MaNguoiDung

        LEFT JOIN NguoiDung nv
            ON ld.maNhanVienKho = nv.MaNguoiDung

LEFT JOIN Kho k
    ON k.MaNhanVienKho = ld.maNhanVienKho
      

        WHERE 1 = 1
    ";

    $dieuKien = [];

    if ($tukhoa !== '') {
        $tuKhoaSQL = $conn->real_escape_string($tukhoa);

        $dieuKien[] = "(
            ld.maLenh LIKE '%$tuKhoaSQL%'
            OR ld.maYCXTP LIKE '%$tuKhoaSQL%'
            OR ld.maYCXNL LIKE '%$tuKhoaSQL%'
            OR ld.maYCCK LIKE '%$tuKhoaSQL%'
            OR ld.maBBHangLoi LIKE '%$tuKhoaSQL%'
            OR ld.maBBHoanTra LIKE '%$tuKhoaSQL%'
            OR ld.maYCNhapTP LIKE '%$tuKhoaSQL%'
            OR ld.maDonNCC LIKE '%$tuKhoaSQL%'
        )";
    }

    if ($trangThaiLoc !== '') {
        $trangThaiSQL = $conn->real_escape_string($trangThaiLoc);
        $dieuKien[] = "ld.trangThai = '$trangThaiSQL'";
    }

    if (!empty($dieuKien)) {
        $sql .= " AND " . implode(" AND ", $dieuKien);
    }

    $sql .= "
        GROUP BY
            ld.maLenh,
            ld.ngayLap,
            ld.loaiNghiepVu,
            ld.trangThai,
            ld.ghiChu,
            ld.maYCXTP,
            ld.maYCXNL,
            ld.maYCCK,
            ld.maBBHangLoi,
            ld.maBBHoanTra,
            ld.maYCNhapTP,
            ld.maDonNCC,
           
nd.HoTen,
nv.HoTen,
k.MaKho,
k.TenKho,
k.LoaiKho
        ORDER BY ld.ngayLap DESC
    ";

    $result = $conn->query($sql);

    while ($row = $result->fetch_assoc()) {
        $danhSachLenh[] = $row;
    }
} catch (Throwable $e) {
    $thongBao = 'Không thể tải danh sách lệnh điều phối: ' . $e->getMessage();
    $loaiThongBao = 'error';
}

renderHeader(
    'Danh sách lệnh điều phối',
    $userName,
    $roleConfig['roleName'],
    $baseUrl
);

renderSidebar(
    $roleConfig['items'],
    'dieu-phoi-kho',
    $roleConfig['roleName'],
    []
);
?>

<link rel="stylesheet"
    href="<?= htmlspecialchars($baseUrl . '/assets/css/dieu_phoi_kho.css?v=10', ENT_QUOTES, 'UTF-8') ?>">

<div class="app-main">
    <main class="dpk-page">

        <div class="dpk-card">

            <div class="dpk-header">
                <div>
                    <h1 class="dpk-title">Danh sách lệnh điều phối</h1>
                    <p class="dpk-description">
                        Theo dõi các lệnh phân công nhập, xuất kho.
                    </p>
                </div>

                <a href="index.php" class="dpk-button">
                    Phiếu yêu cầu
                </a>
            </div>

            <?php if ($thongBao !== ''): ?>
                <div class="<?= $loaiThongBao === 'error' ? 'dpk-error' : 'dpk-success' ?>">
                    <?= htmlspecialchars($thongBao, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="get" action="danh_sach_lenh.php" class="dpk-filter">

                <input
                    type="text"
                    name="tukhoa"
                    value="<?= htmlspecialchars($tukhoa, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Mã lệnh hoặc mã phiếu">

                <select name="trangThai">
                    <option value="">Tất cả trạng thái</option>

                    <?php
                    $cacTrangThai = [
                        'Chờ tiếp nhận',
                        'Đã tiếp nhận',
                        'Đang xử lý',
                        'Hoàn thành',
                        'Đã hủy'
                    ];
                    ?>

                    <?php foreach ($cacTrangThai as $trangThai): ?>
                        <option
                            value="<?= htmlspecialchars($trangThai, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $trangThaiLoc === $trangThai ? 'selected' : '' ?>>
                            <?= htmlspecialchars($trangThai, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="dpk-button dpk-primary">
                    Tìm kiếm
                </button>

                <a href="danh_sach_lenh.php" class="dpk-button">
                    Làm mới
                </a>

            </form>

            <div class="dpk-table-wrapper">

                <?php $phanTrang = phanTrang($danhSachLenh, $_GET['page'] ?? null); ?>
                <table class="dpk-table">
                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Mã lệnh</th>
                            <th>Mã phiếu yêu cầu</th>
                            <th>Loại nghiệp vụ</th>
                            <th>Kho</th>
                            <th>Nhân viên phụ trách</th>
                            <th>Ngày lập</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($danhSachLenh)): ?>

                            <tr>
                                <td colspan="9" class="dpk-empty">
                                    Chưa có lệnh điều phối nào.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($phanTrang['duLieu'] as $index => $lenh): ?>

                                <tr>
                                    <td><?= $index + 1 ?></td>

                                    <td class="dpk-code">
                                        <?= htmlspecialchars($lenh['maLenh'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($lenh['maPhieu'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?php
                                        $loaiHienThi = $lenh['loaiNghiepVu'] ?? '';

                                        if (!empty($lenh['maBBHangLoi'])) {
                                            $loaiHienThi = 'Xử lý hàng lỗi';
                                        } elseif ($loaiHienThi === 'XUAT') {
                                            $loaiHienThi = !empty($lenh['maYCXTP'])
                                                ? 'Xuất thành phẩm'
                                                : 'Xuất nguyên liệu';
                                        } elseif ($loaiHienThi === 'NHAP') {
                                            $loaiHienThi = 'Nhập kho';
                                        }
                                        ?>

                                        <?= htmlspecialchars($loaiHienThi, ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($lenh['tenKho'] ?? 'Chưa xác định', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($lenh['tenNhanVienKho'] ?? 'Chưa xác định', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($lenh['ngayLap'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?php
                                        $trangThai = trim($lenh['trangThai'] ?? '');
                                        $classTrangThai = 'dpk-status-default';

                                        if ($trangThai === 'Chờ tiếp nhận') {
                                            $classTrangThai = 'dpk-status-cho-tiep-nhan';
                                        } elseif ($trangThai === 'Đã tiếp nhận') {
                                            $classTrangThai = 'dpk-status-da-tiep-nhan';
                                        } elseif ($trangThai === 'Đang xử lý') {
                                            $classTrangThai = 'dpk-status-dang-xu-ly';
                                        } elseif ($trangThai === 'Hoàn thành') {
                                            $classTrangThai = 'dpk-status-hoan-thanh';
                                        } elseif ($trangThai === 'Đã hủy') {
                                            $classTrangThai = 'dpk-status-da-huy';
                                        }
                                        ?>

                                        <span class="dpk-status <?= $classTrangThai ?>">
                                            <?= htmlspecialchars($trangThai, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a
                                            href="chi_tiet_lenh.php?maLenh=<?= urlencode($lenh['maLenh']) ?>"
                                            class="dpk-button dpk-primary dpk-small">
                                            Chi tiết
                                        </a>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>
                </table>

            </div>
            <?php hienThiPhanTrang($phanTrang, $_GET); ?>

        </div>

    </main>
</div>

<?php renderFooter(); ?>