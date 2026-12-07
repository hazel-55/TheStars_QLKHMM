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

$maPhieu = isset($_GET['maphieu'])
    ? trim($_GET['maphieu'])
    : '';

$phieu = null;
$danhSachChiTiet = [];
$loi = '';

/* ==============================
   1. LẤY THÔNG TIN PHIẾU
================================ */

if ($maPhieu === '') {

    $loi = 'Không tìm thấy mã phiếu yêu cầu xuất thành phẩm.';
} else {

    try {

        $sqlPhieu = "
            SELECT
                p.maPhieu,
                p.maDon,
                p.ngayLap,
                p.ngayGiaoDuKien,
                p.thongTinGiaoNhan,
                p.maNguoiLap,
                p.maNguoiTiepNhan,
                p.trangThai,
                p.ghiChu,

                dh.thongTinKhachHang,

                nl.HoTen AS tenNguoiLap,
                nt.HoTen AS tenNguoiTiepNhan

            FROM PhieuYeuCauXuatThanhPham p

            LEFT JOIN DonHangKhachHang dh
                ON p.maDon = dh.maDon

            LEFT JOIN NguoiDung nl
                ON p.maNguoiLap = nl.MaNguoiDung

            LEFT JOIN NguoiDung nt
                ON p.maNguoiTiepNhan = nt.MaNguoiDung

            WHERE p.maPhieu = ?
            LIMIT 1
        ";

        $stmt = $conn->prepare($sqlPhieu);

        if (!$stmt) {
            throw new Exception($conn->error);
        }

        $stmt->bind_param('s', $maPhieu);
        $stmt->execute();

        $result = $stmt->get_result();
        $phieu = $result->fetch_assoc();

        $stmt->close();

        if (!$phieu) {

            $loi = 'Phiếu yêu cầu xuất thành phẩm không tồn tại.';
        } else {

            /* ==============================
               2. LẤY CHI TIẾT PHIẾU
            ================================ */

            $sqlChiTiet = "
                SELECT
                    ct.maBienThe,
                    ct.soLuongYeuCau,
                    ct.ghiChu,

                    bt.mauSac,
                    bt.kichThuoc,

                    h.TenHang,
                    h.DanhMuc,
                    h.DonViTinh,

                    dm.tenDanhMuc

                FROM ChiTietYeuCauXuatThanhPham ct

                JOIN BienTheHangHoa bt
                    ON ct.maBienThe = bt.maBienThe

                JOIN HangHoa h
                    ON bt.maHangHoa = h.MaHang

                LEFT JOIN DanhMucHangHoa dm
                    ON h.maDanhMuc = dm.maDanhMuc

                WHERE ct.maPhieu = ?

                ORDER BY h.TenHang ASC
            ";

            $stmtChiTiet = $conn->prepare($sqlChiTiet);

            if (!$stmtChiTiet) {
                throw new Exception($conn->error);
            }

            $stmtChiTiet->bind_param('s', $maPhieu);
            $stmtChiTiet->execute();

            $resultChiTiet = $stmtChiTiet->get_result();

            while ($row = $resultChiTiet->fetch_assoc()) {
                $danhSachChiTiet[] = $row;
            }

            $stmtChiTiet->close();

            if (empty($danhSachChiTiet)) {
                $loi = 'Phiếu yêu cầu chưa có chi tiết thành phẩm.';
            }
        }
    } catch (Throwable $e) {

        $loi = 'Không thể tải thông tin phiếu: ' . $e->getMessage();
    }
}

/* ==============================
   3. THÔNG BÁO
================================ */

$thongBao = $_SESSION['thongbao_xuat_thanh_pham'] ?? '';
$loaiThongBao = $_SESSION['loai_thongbao_xuat_thanh_pham'] ?? '';

unset($_SESSION['thongbao_xuat_thanh_pham']);
unset($_SESSION['loai_thongbao_xuat_thanh_pham']);

/* ==============================
   4. TỔNG SỐ LƯỢNG
================================ */

$tongSoLuong = 0;

foreach ($danhSachChiTiet as $dong) {
    $tongSoLuong += (int)$dong['soLuongYeuCau'];
}

/* ==============================
   5. HEADER VÀ SIDEBAR
================================ */

$userName = $phieu['tenNguoiLap'] ?? 'Nhân viên bán hàng';

renderHeader(
    'Chi tiết phiếu xuất thành phẩm',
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

function xtpHienThi($giaTri)
{
    if ($giaTri === null || $giaTri === '') {
        return '--';
    }

    return htmlspecialchars(
        (string)$giaTri,
        ENT_QUOTES,
        'UTF-8'
    );
}

function xtpHienThiNgay($ngay)
{
    if (empty($ngay)) {
        return '--';
    }

    return date('d/m/Y', strtotime($ngay));
}
?>

<link rel="stylesheet"
    href="<?= htmlspecialchars(
                $baseUrl . '/assets/css/xuat_nguyen_lieu.css?v=3',
                ENT_QUOTES,
                'UTF-8'
            ) ?>">

<div class="app-main">
    <main class="xnl-page">

        <a class="xnl-back" href="index.php">
            ← Quay lại danh sách yêu cầu
        </a>

        <div class="xnl-card">

            <div class="xnl-header">
                <div>
                    <h1 class="xnl-title">
                        Chi tiết phiếu yêu cầu xuất thành phẩm
                    </h1>

                    <p class="xnl-muted">
                        Xem thông tin phiếu và danh sách thành phẩm cần xuất.
                    </p>
                </div>
            </div>

            <?php if ($thongBao !== ''): ?>

                <div class="<?= $loaiThongBao === 'success'
                                ? 'xnl-success'
                                : 'xnl-error' ?>">

                    <?= xtpHienThi($thongBao) ?>

                </div>

            <?php endif; ?>

            <?php if ($loi !== ''): ?>

                <div class="xnl-error">
                    <?= xtpHienThi($loi) ?>
                </div>

            <?php else: ?>

                <!-- THÔNG TIN PHIẾU -->

                <h2 class="xnl-section-title">
                    Thông tin phiếu yêu cầu xuất thành phẩm
                </h2>

                <div class="xnl-info">

                    <div class="xnl-info-item">
                        <span class="xnl-info-label">Mã phiếu</span>
                        <div class="xnl-info-value">
                            <?= xtpHienThi($phieu['maPhieu']) ?>
                        </div>
                    </div>

                    <div class="xnl-info-item">
                        <span class="xnl-info-label">Mã đơn hàng</span>
                        <div class="xnl-info-value">
                            <?= xtpHienThi($phieu['maDon']) ?>
                        </div>
                    </div>

                    <div class="xnl-info-item">
                        <span class="xnl-info-label">Ngày lập phiếu</span>
                        <div class="xnl-info-value">
                            <?= xtpHienThiNgay($phieu['ngayLap']) ?>
                        </div>
                    </div>

                    <div class="xnl-info-item">
                        <span class="xnl-info-label">Ngày giao dự kiến</span>
                        <div class="xnl-info-value">
                            <?= xtpHienThiNgay($phieu['ngayGiaoDuKien']) ?>
                        </div>
                    </div>

                    <div class="xnl-info-item">
                        <span class="xnl-info-label">Khách hàng</span>
                        <div class="xnl-info-value">
                            <?= xtpHienThi($phieu['thongTinKhachHang']) ?>
                        </div>
                    </div>

                    <div class="xnl-info-item">
                        <span class="xnl-info-label">Người lập</span>
                        <div class="xnl-info-value">
                            <?= xtpHienThi($phieu['tenNguoiLap']) ?>
                        </div>
                    </div>

                    <div class="xnl-info-item">
                        <span class="xnl-info-label">Người tiếp nhận</span>
                        <div class="xnl-info-value">
                            <?= xtpHienThi($phieu['tenNguoiTiepNhan']) ?>
                        </div>
                    </div>

                    <div class="xnl-info-item">
                        <span class="xnl-info-label">Trạng thái phiếu</span>
                        <div class="xnl-info-value">
                            <span class="xnl-badge">
                                <?= xtpHienThi($phieu['trangThai']) ?>
                            </span>
                        </div>
                    </div>

                </div>

                <!-- THÔNG TIN GIAO NHẬN -->

                <h2 class="xnl-section-title">
                    Thông tin giao nhận
                </h2>

                <div class="xnl-info">

                    <div class="xnl-info-item">
                        <span class="xnl-info-label">
                            Thông tin giao nhận
                        </span>

                        <div class="xnl-info-value">
                            <?= nl2br(xtpHienThi($phieu['thongTinGiaoNhan'])) ?>
                        </div>
                    </div>

                    <div class="xnl-info-item">
                        <span class="xnl-info-label">Ghi chú</span>

                        <div class="xnl-info-value">
                            <?= nl2br(xtpHienThi($phieu['ghiChu'])) ?>
                        </div>
                    </div>

                </div>

                <!-- CHI TIẾT THÀNH PHẨM -->

                <h2 class="xnl-section-title">
                    Danh sách thành phẩm yêu cầu xuất
                </h2>

                <div class="xnl-scroll">

                    <?php $phanTrang = phanTrang($danhSachChiTiet, $_GET['page'] ?? null); ?>
                    <table class="xnl-list-table">

                        <thead>
                            <tr>
                                <th>STT</th>
                                <th>Mã biến thể</th>
                                <th>Tên hàng</th>
                                <th>Danh mục</th>
                                <th>Màu sắc</th>
                                <th>Kích thước</th>
                                <th>Số lượng yêu cầu</th>
                                <th>Đơn vị tính</th>
                                <th>Ghi chú</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($phanTrang['duLieu'] as $index => $dong): ?>

                                <tr>

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>

                                    <td>
                                        <?= xtpHienThi($dong['maBienThe']) ?>
                                    </td>

                                    <td>
                                        <?= xtpHienThi($dong['TenHang']) ?>
                                    </td>

                                    <td>
                                        <?= xtpHienThi(
                                            $dong['tenDanhMuc'] ?: $dong['DanhMuc']
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= xtpHienThi($dong['mauSac']) ?>
                                    </td>

                                    <td>
                                        <?= xtpHienThi($dong['kichThuoc']) ?>
                                    </td>

                                    <td>
                                        <?= number_format(
                                            (int)$dong['soLuongYeuCau'],
                                            0,
                                            '.',
                                            ','
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= xtpHienThi($dong['DonViTinh']) ?>
                                    </td>

                                    <td>
                                        <?= xtpHienThi($dong['ghiChu']) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>
                <?php hienThiPhanTrang($phanTrang, $_GET); ?>

                <!-- TỔNG KẾT -->

                <h2 class="xnl-section-title" style="margin-top: 22px;">
                    Tổng kết phiếu
                </h2>

                <div class="xnl-info">

                    <div class="xnl-info-item">
                        <span class="xnl-info-label">
                            Tổng số dòng sản phẩm
                        </span>

                        <div class="xnl-info-value">
                            <?= count($danhSachChiTiet) ?>
                        </div>
                    </div>

                    <div class="xnl-info-item">
                        <span class="xnl-info-label">
                            Tổng số lượng yêu cầu
                        </span>

                        <div class="xnl-info-value">
                            <?= number_format($tongSoLuong, 0, '.', ',') ?>
                        </div>
                    </div>

                </div>

            <?php endif; ?>

            <div class="xnl-actions">

                <a href="index.php" class="xnl-button">
                    ← Quay lại danh sách
                </a>

            </div>

        </div>

    </main>
</div>

<?php renderFooter(); ?>
