<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/leHoangYen/yeuCauXuatThanhPham/clsxuatthanhpham.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';

$baseUrl = $menuConfig['baseUrl'];

// Thông tin người dùng từ session
$userName = $_SESSION['hoTen'] ?? '';
$role = $_SESSION['vaiTro'] ?? '';

$roleConfig = $menuConfig['roles'][$role];

$loi = '';
$thongBao = '';

/* ==============================
   1. LẤY NGƯỜI LẬP TỪ NGƯỜI DÙNG
================================ */

$sqlNguoiLap = "
    SELECT MaNguoiDung, HoTen
    FROM NguoiDung
    WHERE VaiTro = 'BO_PHAN_BAN_HANG'
      AND HoatDong = 1
    LIMIT 1
";

$resultNguoiLap = $conn->query($sqlNguoiLap);

$nguoiLap = $resultNguoiLap
    ? $resultNguoiLap->fetch_assoc()
    : null;

$maNguoiLap = $nguoiLap['MaNguoiDung'] ?? '';
$userName = $nguoiLap['HoTen'] ?? 'Nhân viên bán hàng';

/* ==============================
   2. LẤY NGƯỜI TIẾP NHẬN
================================ */

$sqlNguoiTiepNhan = "
    SELECT MaNguoiDung
    FROM NguoiDung
    WHERE MaNguoiDung = 'QLK001'
      AND VaiTro = 'QUAN_LY_KHO'
      AND HoatDong = 1
    LIMIT 1
";

$resultNguoiTiepNhan = $conn->query($sqlNguoiTiepNhan);

$nguoiTiepNhan = $resultNguoiTiepNhan
    ? $resultNguoiTiepNhan->fetch_assoc()
    : null;

$maNguoiTiepNhan = $nguoiTiepNhan['MaNguoiDung'] ?? '';

if ($maNguoiLap === '') {
    $loi = 'Không tìm thấy người lập có vai trò Bộ phận bán hàng trong bảng NguoiDung.';
} elseif ($maNguoiTiepNhan === '') {
    $loi = 'Không tìm thấy người tiếp nhận QLK001 trong bảng NguoiDung.';
}

/* ==============================
   3. KHỞI TẠO CLASS
================================ */

$yeuCauXuat = new YeuCauXuatThanhPham($conn);

/* ==============================
   4. LẤY MÃ ĐƠN HÀNG
================================ */

$maDon = isset($_GET['madon'])
    ? trim($_GET['madon'])
    : '';

$thongTinDonHang = null;
$danhSachChiTiet = [];

if ($maDon === '') {
    $loi = 'Không tìm thấy mã đơn hàng.';
} elseif ($loi === '') {

    try {
        $thongTinDonHang = $yeuCauXuat->layThongTinDonHang($maDon);
        $danhSachChiTiet = $yeuCauXuat->layChiTietDonHang($maDon);

        if (empty($thongTinDonHang)) {
            $loi = 'Đơn hàng không tồn tại hoặc đã bị xóa.';
        } elseif (empty($danhSachChiTiet)) {
            $loi = 'Đơn hàng chưa có sản phẩm thành phẩm.';
        }
    } catch (Throwable $e) {
        $loi = 'Không thể tải thông tin đơn hàng: ' . $e->getMessage();
    }
}

/* ==============================
   5. XỬ LÝ LẬP YÊU CẦU
================================ */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $loi === '') {

    $ngayGiaoDuKien = trim($_POST['ngayGiaoDuKien'] ?? '');
    $thongTinGiaoNhan = trim($_POST['thongTinGiaoNhan'] ?? '');
    $ghiChu = trim($_POST['ghiChu'] ?? '');

    $chiTiet = [];

    if (isset($_POST['soLuong']) && is_array($_POST['soLuong'])) {

        foreach ($_POST['soLuong'] as $maBienThe => $soLuong) {

            $maBienThe = trim((string)$maBienThe);
            $soLuong = trim((string)$soLuong);

            if ($soLuong === '') {
                continue;
            }

            if (
                $maBienThe === ''
                || !is_numeric($soLuong)
                || (float)$soLuong <= 0
            ) {
                $thongBao = 'Mã biến thể hoặc số lượng yêu cầu không hợp lệ.';
                break;
            }

            $chiTiet[] = [
                'maBienThe' => $maBienThe,
                'soLuongYeuCau' => (float)$soLuong,
                'ghiChu' => ''
            ];
        }
    }

    if ($thongBao === '') {

        if ($ngayGiaoDuKien === '') {
            $thongBao = 'Vui lòng chọn ngày giao dự kiến.';
        } elseif ($thongTinGiaoNhan === '') {
            $thongBao = 'Vui lòng nhập thông tin giao nhận.';
        } elseif (empty($chiTiet)) {
            $thongBao = 'Vui lòng chọn ít nhất một sản phẩm để xuất.';
        } elseif (mb_strlen($ghiChu, 'UTF-8') > 500) {
            $thongBao = 'Ghi chú không được vượt quá 500 ký tự.';
        }
    }

    if ($thongBao === '') {

        $duLieu = [
            'maDon' => $maDon,
            'ngayGiaoDuKien' => $ngayGiaoDuKien,
            'thongTinGiaoNhan' => $thongTinGiaoNhan,
            'maNguoiLap' => $maNguoiLap,
            'maNguoiTiepNhan' => $maNguoiTiepNhan,
            'ghiChu' => $ghiChu,
            'chiTiet' => $chiTiet
        ];

        try {

            $ketQua = $yeuCauXuat->lapYeuCauXuatThanhPham($duLieu);

            if (!empty($ketQua['thanhCong'])) {

                $maPhieuMoi = $ketQua['maPhieu'] ?? '';

                $_SESSION['thongbao_xuat_thanh_pham'] =
                    $ketQua['thongBao'] ?? 'Lập yêu cầu xuất thành phẩm thành công.';

                $_SESSION['loai_thongbao_xuat_thanh_pham'] = 'success';

                if ($maPhieuMoi !== '') {
                    header('Location: chi_tiet_phieu.php?maphieu=' . urlencode($maPhieuMoi));
                } else {
                    header('Location: danh_sach_phieu.php');
                }

                exit;
            } else {

                $thongBao = $ketQua['thongBao']
                    ?? 'Không thể lập yêu cầu xuất thành phẩm.';
            }
        } catch (Throwable $e) {

            $thongBao = 'Có lỗi xảy ra khi lập yêu cầu xuất thành phẩm: '
                . $e->getMessage();
        }
    }
}

/* ==============================
   6. NGÀY GIAO MẶC ĐỊNH
================================ */

$ngayGiaoMacDinh = '';

if (!empty($thongTinDonHang['ngayGiao'])) {

    $ngayGiaoMacDinh = date(
        'Y-m-d',
        strtotime($thongTinDonHang['ngayGiao'])
    );
} elseif (!empty($thongTinDonHang['ngaygiao'])) {

    $ngayGiaoMacDinh = date(
        'Y-m-d',
        strtotime($thongTinDonHang['ngaygiao'])
    );
}

/* ==============================
   7. HIỂN THỊ HEADER VÀ SIDEBAR
================================ */

renderHeader(
    'Chi tiết đơn hàng - Lập yêu cầu xuất thành phẩm',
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
                rtrim($baseUrl, '/') . '/assets/css/xuat_thanh_pham.css?v=4',
                ENT_QUOTES,
                'UTF-8'
            ) ?>">

<div class="app-main">
    <main class="xtp-page">

        <div class="xtp-card">

            <div class="xtp-header">
                <div>
                    <h1 class="xtp-title">Lập yêu cầu xuất thành phẩm</h1>
                    <p class="xtp-muted">
                        Kiểm tra thông tin đơn hàng và nhập thông tin yêu cầu xuất.
                    </p>
                </div>

                <a href="index.php" class="xtp-button">
                    <i class="fas fa-arrow-left"></i>
                    Quay lại
                </a>
            </div>

            <?php if ($loi !== ''): ?>

                <div class="xtp-error">
                    <?= htmlspecialchars($loi, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php else: ?>

                <?php if ($thongBao !== ''): ?>
                    <div class="xtp-error">
                        <?= htmlspecialchars($thongBao, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <?php
                $maDonHienThi = $thongTinDonHang['maDon']
                    ?? $thongTinDonHang['madon']
                    ?? '';

                $ngayDat = $thongTinDonHang['ngayDat']
                    ?? $thongTinDonHang['ngaydat']
                    ?? '';

                $khachHang = $thongTinDonHang['thongTinKhachHang']
                    ?? $thongTinDonHang['thongtinkhachhang']
                    ?? '';

                $thongTinGiaoHang = $thongTinDonHang['thongTinGiaoHang']
                    ?? $thongTinDonHang['thongtingiaohang']
                    ?? '';
                ?>

                <!-- THÔNG TIN ĐƠN HÀNG -->
                <div class="xtp-section">
                    <h2 class="xtp-section-title">
                        <i class="fas fa-file-invoice"></i>
                        Thông tin đơn hàng
                    </h2>

                    <div class="xtp-order-info">

                        <div class="xtp-info-item">
                            <span>Mã đơn hàng</span>
                            <strong>
                                <?= htmlspecialchars((string)$maDonHienThi, ENT_QUOTES, 'UTF-8') ?>
                            </strong>
                        </div>

                        <div class="xtp-info-item">
                            <span>Ngày đặt</span>
                            <strong>
                                <?= !empty($ngayDat)
                                    ? date('d/m/Y', strtotime($ngayDat))
                                    : '--' ?>
                            </strong>
                        </div>

                        <div class="xtp-info-item">
                            <span>Thông tin khách hàng</span>
                            <strong>
                                <?= htmlspecialchars((string)$khachHang, ENT_QUOTES, 'UTF-8') ?>
                            </strong>
                        </div>

                        <div class="xtp-info-item">
                            <span>Thông tin giao hàng hiện tại</span>
                            <strong>
                                <?= htmlspecialchars((string)$thongTinGiaoHang, ENT_QUOTES, 'UTF-8') ?>
                            </strong>
                        </div>

                    </div>
                </div>

                <!-- FORM LẬP YÊU CẦU -->
                <form method="POST"
                    action="lap_yeu_cau.php?madon=<?= urlencode($maDon) ?>">

                    <!-- DANH SÁCH THÀNH PHẨM -->
                    <div class="xtp-section">

                        <h2 class="xtp-section-title">
                            <i class="fas fa-boxes"></i>
                            Danh sách thành phẩm trong đơn hàng
                        </h2>

                        <div class="xtp-scroll">
                            <table class="xtp-list-table">

                                <thead>
                                    <tr>
                                        <th>STT</th>
                                        <th>Mã biến thể</th>
                                        <th>Tên hàng</th>
                                        <th>Danh mục</th>
                                        <th>Màu sắc</th>
                                        <th>Kích thước</th>
                                        <th>Số lượng đặt</th>
                                        <th>Số lượng yêu cầu</th>
                                        <th>Đơn vị tính</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($danhSachChiTiet as $index => $dong): ?>

                                        <?php
                                        $maBienThe = $dong['maBienThe']
                                            ?? $dong['mabienthe']
                                            ?? '';

                                        $tenHang = $dong['tenHang']
                                            ?? $dong['TenHang']
                                            ?? $dong['tenhang']
                                            ?? '';

                                        $danhMuc = $dong['tenDanhMuc']
                                            ?? $dong['tendanhmuc']
                                            ?? $dong['DanhMuc']
                                            ?? '';

                                        $mauSac = $dong['mauSac']
                                            ?? $dong['mausac']
                                            ?? '';

                                        $kichThuoc = $dong['kichThuoc']
                                            ?? $dong['kichthuoc']
                                            ?? '';

                                        $soLuong = $dong['soLuong']
                                            ?? $dong['soluong']
                                            ?? 0;

                                        $donViTinh = $dong['donViTinh']
                                            ?? $dong['DonViTinh']
                                            ?? $dong['donvitinh']
                                            ?? '';

                                        $soLuongNhap = $_POST['soLuong'][$maBienThe]
                                            ?? $soLuong;
                                        ?>

                                        <tr>
                                            <td><?= $index + 1 ?></td>

                                            <td>
                                                <?= htmlspecialchars((string)$maBienThe, ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars((string)$tenHang, ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars((string)$danhMuc, ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars((string)$mauSac, ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars((string)$kichThuoc, ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars((string)$soLuong, ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <input
                                                    type="number"
                                                    name="soLuong[<?= htmlspecialchars((string)$maBienThe, ENT_QUOTES, 'UTF-8') ?>]"
                                                    value="<?= htmlspecialchars((string)$soLuongNhap, ENT_QUOTES, 'UTF-8') ?>"
                                                    min="1"
                                                    max="<?= htmlspecialchars((string)$soLuong, ENT_QUOTES, 'UTF-8') ?>"
                                                    step="any"
                                                    required
                                                    style="width: 100px;">
                                            </td>

                                            <td>
                                                <?= htmlspecialchars((string)$donViTinh, ENT_QUOTES, 'UTF-8') ?>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>
                                </tbody>

                            </table>
                        </div>
                    </div>

                    <!-- THÔNG TIN YÊU CẦU -->
                    <div class="xtp-section">

                        <h2 class="xtp-section-title">
                            <i class="fas fa-edit"></i>
                            Thông tin yêu cầu xuất thành phẩm
                        </h2>

                        <div class="xtp-form-grid">

                            <div class="xtp-form-group">
                                <label for="ngayGiaoDuKien">
                                    Ngày giao dự kiến
                                    <span class="xtp-required">*</span>
                                </label>

                                <input
                                    type="date"
                                    id="ngayGiaoDuKien"
                                    name="ngayGiaoDuKien"
                                    value="<?= htmlspecialchars(
                                                $_POST['ngayGiaoDuKien'] ?? $ngayGiaoMacDinh,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>"
                                    required>
                            </div>

                            <div class="xtp-form-group">
                                <label for="thongTinGiaoNhan">
                                    Thông tin giao nhận
                                    <span class="xtp-required">*</span>
                                </label>

                                <textarea
                                    id="thongTinGiaoNhan"
                                    name="thongTinGiaoNhan"
                                    rows="3"
                                    maxlength="500"
                                    placeholder="Nhập địa chỉ và thông tin người nhận..."
                                    required><?= htmlspecialchars(
                                                    $_POST['thongTinGiaoNhan'] ?? $thongTinGiaoHang,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?></textarea>
                            </div>

                            <div class="xtp-form-group xtp-full">
                                <label for="ghiChu">Ghi chú</label>

                                <textarea
                                    id="ghiChu"
                                    name="ghiChu"
                                    rows="3"
                                    maxlength="500"
                                    placeholder="Nhập ghi chú nếu có..."><?= htmlspecialchars(
                                                                                $_POST['ghiChu'] ?? '',
                                                                                ENT_QUOTES,
                                                                                'UTF-8'
                                                                            ) ?></textarea>
                            </div>

                        </div>
                    </div>

                    <!-- NÚT XÁC NHẬN -->
                    <div class="xtp-form-actions">

                        <a href="index.php" class="xtp-button">
                            Hủy
                        </a>

                        <button
                            type="submit"
                            class="xtp-button xtp-primary"
                            onclick="return confirm('Bạn có chắc chắn muốn lập yêu cầu xuất thành phẩm cho đơn hàng này không?');">

                            <i class="fas fa-check"></i>
                            Xác nhận lập yêu cầu

                        </button>

                    </div>

                </form>

            <?php endif; ?>

        </div>

    </main>
</div>

<?php renderFooter(); ?>