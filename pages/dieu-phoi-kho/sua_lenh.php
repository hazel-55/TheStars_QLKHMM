<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/leHoangYen/dieuPhoiKho/clsDieuPhoiKho.php';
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
$maLenh = trim($_POST['maLenh'] ?? $_GET['maLenh'] ?? '');

$loi = '';
$lenh = null;
$danhSachKho = [];
$khoDangChon = null;

function chuyenTrangSuaLenh($noiDung, $loai, $maLenh = '')
{
    $_SESSION['thongbao_dieuphoi'] = $noiDung;
    $_SESSION['loai_thongbao_dieuphoi'] = $loai;

    if ($maLenh !== '') {
        header('Location: chi_tiet_lenh.php?maLenh=' . urlencode($maLenh));
    } else {
        header('Location: danh_sach_lenh.php');
    }

    exit;
}

try {

    if ($maLenh === '') {
        throw new RuntimeException('Không tìm thấy mã lệnh điều phối.');
    }

    // 1. Lấy thông tin lệnh.
    $sqlLenh = "
        SELECT
            ld.*,
            COALESCE(ld.maYCXTP, ld.maYCXNL, ld.maYCNhapTP, ld.maBBHangLoi, ld.maDonNCC) AS maPhieu,
            nv.HoTen AS tenNhanVienKho
        FROM LenhDieuPhoi ld
        LEFT JOIN NguoiDung nv
            ON ld.maNhanVienKho = nv.MaNguoiDung
        WHERE ld.maLenh = ?
        LIMIT 1
    ";

    $stmtLenh = $conn->prepare($sqlLenh);
    $stmtLenh->bind_param('s', $maLenh);
    $stmtLenh->execute();

    $lenh = $stmtLenh->get_result()->fetch_assoc();

    $stmtLenh->close();

    if (!$lenh) {
        throw new RuntimeException('Không tìm thấy lệnh điều phối.');
    }

    if ($lenh['trangThai'] !== 'Chờ tiếp nhận') {
        chuyenTrangSuaLenh(
            'Lệnh đã được tiếp nhận, không thể chỉnh sửa.',
            'error',
            $maLenh
        );
    }

    // 2. Xác định loại kho.
    if ($lenh['loaiNghiepVu'] === 'XUAT') {

        if (!empty($lenh['maYCXTP'])) {
            $loaiKhoCanChon = 'thành phẩm';
        } elseif (!empty($lenh['maYCXNL'])) {
            $loaiKhoCanChon = 'nguyên liệu';
        } elseif (!empty($lenh['maBBHangLoi'])) {
            $loaiKhoCanChon = 'hàng lỗi';
        } else {
            throw new RuntimeException('Không xác định được loại phiếu xuất.');
        }
    } elseif ($lenh['loaiNghiepVu'] === 'NHAP') {

        $loaiKhoCanChon = empty($lenh['maDonNCC']) ? 'thành phẩm' : 'nguyên liệu';
    } else {
        throw new RuntimeException('Loại nghiệp vụ không hợp lệ.');
    }

    // 3. Lấy danh sách kho và nhân viên được phân công.
    $sqlKho = "
        SELECT
            k.MaKho,
            k.TenKho,
            k.LoaiKho,
            k.SucChua,
            k.DiaChi,
            k.MaNhanVienKho,
            nd.HoTen AS tenNhanVienKho
        FROM Kho k
        INNER JOIN NguoiDung nd
            ON k.MaNhanVienKho = nd.MaNguoiDung
        WHERE k.TrangThai = 'Hoạt động'
            AND nd.VaiTro = 'NHAN_VIEN_KHO'
            AND nd.HoatDong = 1
            AND LOWER(k.LoaiKho) LIKE ?
        ORDER BY k.MaKho
    ";

    $tuKhoaLoaiKho = '%' . $loaiKhoCanChon . '%';

    $stmtKho = $conn->prepare($sqlKho);
    $stmtKho->bind_param('s', $tuKhoaLoaiKho);
    $stmtKho->execute();

    $resultKho = $stmtKho->get_result();

    while ($row = $resultKho->fetch_assoc()) {
        $danhSachKho[$row['MaKho']] = $row;
    }

    $stmtKho->close();

    $viTriNhapNCC = [];
    $maViTriHienTai = '';
    if (!empty($lenh['maDonNCC'])) {
        $viTriNhapNCC = (new DieuPhoiKho($conn))->layViTriNhapNCC();
        $maViTriHienTai = $conn->execute_query('SELECT maViTriNhap FROM chitietdieuphoi
            WHERE maLenh = ? ORDER BY sttDong LIMIT 1', [$maLenh])->fetch_column() ?? '';
    }

    // 4. Lấy kho hiện tại dựa trên nhân viên đang được giao.
    $maKhoHienTai = $lenh['maKhoNhapNCC'] ?? '';
    if (!empty($lenh['maYCNhapTP'])) {
        $maKhoHienTai = $conn->execute_query(
            'SELECT maKhoNhap FROM phieuyeucaunhapthanhpham WHERE MaPhieu = ?',
            [$lenh['maYCNhapTP']]
        )->fetch_column() ?: '';
    }

    foreach ($danhSachKho as $maKho => $kho) {
        if ($maKhoHienTai === '' && $kho['MaNhanVienKho'] === $lenh['maNhanVienKho']) {
            $maKhoHienTai = $maKho;
            break;
        }
    }

    // 5. Xử lý cập nhật.
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['capNhat'])) {

        $maKhoMoi = trim($_POST['maKho'] ?? '');
        $ghiChuMoi = trim($_POST['ghiChu'] ?? '');

        if ($maKhoMoi === '') {
            throw new RuntimeException('Vui lòng chọn kho.');
        }

        if (!isset($danhSachKho[$maKhoMoi])) {
            throw new RuntimeException('Kho được chọn không hợp lệ hoặc chưa được phân công nhân viên.');
        }

        $khoMoi = $danhSachKho[$maKhoMoi];
        $maNhanVienKhoMoi = $khoMoi['MaNhanVienKho'];

        $conn->begin_transaction();

        // Khóa lệnh và kiểm tra trạng thái mới nhất.
        $sqlKiemTra = "
            SELECT trangThai
            FROM LenhDieuPhoi
            WHERE maLenh = ?
            FOR UPDATE
        ";

        $stmtKiemTra = $conn->prepare($sqlKiemTra);
        $stmtKiemTra->bind_param('s', $maLenh);
        $stmtKiemTra->execute();

        $trangThaiMoiNhat = $stmtKiemTra->get_result()->fetch_assoc();

        $stmtKiemTra->close();

        if (
            !$trangThaiMoiNhat ||
            $trangThaiMoiNhat['trangThai'] !== 'Chờ tiếp nhận'
        ) {
            throw new RuntimeException('Lệnh đã được tiếp nhận, không thể chỉnh sửa.');
        }

        // Kiểm tra lệnh có chi tiết hay không.
        $sqlDem = "
            SELECT COUNT(*) AS tong
            FROM ChiTietDieuPhoi
            WHERE maLenh = ?
        ";

        $stmtDem = $conn->prepare($sqlDem);
        $stmtDem->bind_param('s', $maLenh);
        $stmtDem->execute();

        $tongChiTiet = $stmtDem->get_result()->fetch_assoc()['tong'];

        $stmtDem->close();

        if ((int)$tongChiTiet === 0) {
            throw new RuntimeException('Lệnh điều phối chưa có chi tiết.');
        }

        $maKhoNhapNCC = empty($lenh['maDonNCC']) ? null : $maKhoMoi;
        if ($maKhoNhapNCC !== null) {
            $maViTriNhap = is_string($_POST['maViTriNhap'] ?? null) ? $_POST['maViTriNhap'] : '';
            if (!$conn->execute_query("SELECT maViTri FROM vitrikho WHERE maViTri = ? AND maKho = ?
                AND trangThai IN ('Hoạt động', 'HOAT_DONG') FOR UPDATE", [$maViTriNhap, $maKhoNhapNCC])->fetch_column()) {
                throw new RuntimeException('Chọn vị trí nhập đang hoạt động trong kho đã chọn.');
            }
            $conn->execute_query('UPDATE chitietdieuphoi SET maViTriNhap = ? WHERE maLenh = ?', [$maViTriNhap, $maLenh]);
        }
        $sqlCapNhat = "
            UPDATE LenhDieuPhoi
            SET
                maNhanVienKho = ?,
                maKhoNhapNCC = ?,
                ghiChu = ?
            WHERE maLenh = ?
                AND trangThai = 'Chờ tiếp nhận'
        ";

        $stmtCapNhat = $conn->prepare($sqlCapNhat);
        $stmtCapNhat->bind_param(
            'ssss',
            $maNhanVienKhoMoi,
            $maKhoNhapNCC,
            $ghiChuMoi,
            $maLenh
        );

        $stmtCapNhat->execute();
        $stmtCapNhat->close();

        if (!empty($lenh['maYCNhapTP'])) {
            $conn->execute_query(
                'UPDATE phieuyeucaunhapthanhpham SET maKhoNhap = ? WHERE MaPhieu = ?',
                [$maKhoMoi, $lenh['maYCNhapTP']]
            );
        }

        $conn->commit();

        chuyenTrangSuaLenh(
            'Cập nhật lệnh điều phối thành công.',
            'success',
            $maLenh
        );
    }
} catch (Throwable $e) {

    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
    }

    $loi = $e->getMessage();
}

// Giá trị hiển thị trên form.
$maKhoForm = $_POST['maKho'] ?? $maKhoHienTai ?? '';
$ghiChuForm = $_POST['ghiChu'] ?? ($lenh['ghiChu'] ?? '');

if (isset($danhSachKho[$maKhoForm])) {
    $khoDangChon = $danhSachKho[$maKhoForm];
}

renderHeader(
    'Chỉnh sửa lệnh điều phối',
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
    href="<?= htmlspecialchars($baseUrl . '/assets/css/dieu_phoi_kho.css?v=3', ENT_QUOTES, 'UTF-8') ?>">

<div class="app-main">
    <main class="dpk-page">
        <div class="dpk-card">

            <div class="dpk-header">
                <div>
                    <h1 class="dpk-title">Chỉnh sửa lệnh điều phối</h1>
                    <p class="dpk-description">
                        Chọn lại kho. Nhân viên phụ trách được lấy tự động từ thông tin kho.
                    </p>
                </div>

                <a href="chi_tiet_lenh.php?maLenh=<?= urlencode($maLenh) ?>"
                    class="dpk-button">
                    Quay lại
                </a>
            </div>

            <?php if ($loi !== ''): ?>
                <div class="dpk-error">
                    <?= htmlspecialchars($loi, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if ($lenh): ?>

                <div class="dpk-detail-grid">

                    <div class="dpk-detail-item">
                        <label>Mã lệnh</label>
                        <strong>
                            <?= htmlspecialchars($lenh['maLenh'], ENT_QUOTES, 'UTF-8') ?>
                        </strong>
                    </div>

                    <div class="dpk-detail-item">
                        <label>Mã phiếu yêu cầu</label>
                        <strong>
                            <?= htmlspecialchars($lenh['maPhieu'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </strong>
                    </div>

                    <div class="dpk-detail-item">
                        <label>Loại nghiệp vụ</label>
                        <strong>
                            <?php
                            if (!empty($lenh['maBBHangLoi'])) {
                                echo 'Xử lý hàng lỗi';
                            } elseif ($lenh['loaiNghiepVu'] === 'XUAT') {
                                echo !empty($lenh['maYCXTP'])
                                    ? 'Xuất thành phẩm'
                                    : 'Xuất nguyên liệu';
                            } else {
                                echo empty($lenh['maDonNCC']) ? 'Nhập thành phẩm' : 'Nhập hàng nhà cung cấp';
                            }
                            ?>
                        </strong>
                    </div>

                </div>

                <form method="post" action="sua_lenh.php" class="dpk-form">

                    <input type="hidden" name="maLenh"
                        value="<?= htmlspecialchars($maLenh, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="dpk-form-grid">

                        <div class="dpk-form-group dpk-full">
                            <label for="maKho">
                                Kho điều phối <span>*</span>
                            </label>

                            <select name="maKho" id="maKho" required>
                                <option value="">-- Chọn kho --</option>

                                <?php foreach ($danhSachKho as $ma => $kho): ?>
                                    <option
                                        value="<?= htmlspecialchars($ma, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $maKhoForm === $ma ? 'selected' : '' ?>>
                                        <?= htmlspecialchars(
                                            $ma . ' - ' . $kho['TenKho'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php if (!empty($lenh['maDonNCC'])): ?>
                            <div class="dpk-form-group">
                                <label for="maViTriNhap">Vị trí nhập *</label>
                                <select name="maViTriNhap" id="maViTriNhap" required>
                                    <option value="">Chọn vị trí nhập</option>
                                    <?php foreach ($viTriNhapNCC as $viTri): ?>
                                        <option value="<?= htmlspecialchars($viTri['maViTri'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-kho="<?= htmlspecialchars($viTri['maKho'], ENT_QUOTES, 'UTF-8') ?>"
                                            <?= ($_POST['maViTriNhap'] ?? $maViTriHienTai) === $viTri['maViTri'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($viTri['maViTri'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="dpk-form-group dpk-full">
                            <label>Thông tin kho</label>

                            <div class="dpk-auto-info" id="thongTinKho">
                                <?php if ($khoDangChon): ?>
                                    <p><strong>Mã kho:</strong>
                                        <?= htmlspecialchars($khoDangChon['MaKho'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <p><strong>Tên kho:</strong>
                                        <?= htmlspecialchars($khoDangChon['TenKho'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <p><strong>Loại kho:</strong>
                                        <?= htmlspecialchars($khoDangChon['LoaiKho'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <p><strong>Sức chứa:</strong>
                                        <?= htmlspecialchars($khoDangChon['SucChua'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <p><strong>Địa chỉ:</strong>
                                        <?= htmlspecialchars($khoDangChon['DiaChi'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                <?php else: ?>
                                    <p>Vui lòng chọn kho.</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="dpk-form-group dpk-full">
                            <label>Nhân viên phụ trách kho</label>

                            <div class="dpk-auto-info" id="nhanVienKho">
                                <?php if ($khoDangChon): ?>
                                    <p><strong>Mã nhân viên:</strong>
                                        <?= htmlspecialchars($khoDangChon['MaNhanVienKho'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <p><strong>Họ tên:</strong>
                                        <?= htmlspecialchars($khoDangChon['tenNhanVienKho'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                <?php else: ?>
                                    <p>Vui lòng chọn kho.</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="dpk-form-group dpk-full">
                            <label for="ghiChu">Ghi chú điều phối</label>

                            <textarea
                                name="ghiChu"
                                id="ghiChu"
                                rows="4"
                                maxlength="500"><?= htmlspecialchars($ghiChuForm, ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                    </div>

                    <div class="dpk-form-actions">
                        <a href="chi_tiet_lenh.php?maLenh=<?= urlencode($maLenh) ?>"
                            class="dpk-button">
                            Hủy thay đổi
                        </a>

                        <button
                            type="submit"
                            name="capNhat"
                            value="1"
                            class="dpk-button dpk-primary">
                            Lưu thay đổi
                        </button>
                    </div>

                </form>

            <?php endif; ?>

        </div>
    </main>
</div>

<script>
    var danhSachKho = <?= json_encode(
                            $danhSachKho,
                            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                        ) ?>;

    var selectKho = document.getElementById('maKho');
    var thongTinKho = document.getElementById('thongTinKho');
    var nhanVienKho = document.getElementById('nhanVienKho');

    function hienThiThongTinKho(maKho) {

        var kho = danhSachKho[maKho];
        var viTriNhap = document.getElementById('maViTriNhap');
        if (viTriNhap) {
            for (var option of viTriNhap.options) {
                option.disabled = option.hidden = Boolean(option.value && option.dataset.kho !== maKho);
                if (option.disabled && option.selected) {
                    viTriNhap.value = '';
                }
            }
        }

        if (!kho) {
            thongTinKho.innerHTML = '<p>Vui lòng chọn kho.</p>';
            nhanVienKho.innerHTML = '<p>Vui lòng chọn kho.</p>';
            return;
        }

        thongTinKho.innerHTML =
            '<p><strong>Mã kho:</strong> ' + kho.MaKho + '</p>' +
            '<p><strong>Tên kho:</strong> ' + kho.TenKho + '</p>' +
            '<p><strong>Loại kho:</strong> ' + kho.LoaiKho + '</p>' +
            '<p><strong>Sức chứa:</strong> ' + (kho.SucChua || '') + '</p>' +
            '<p><strong>Địa chỉ:</strong> ' + (kho.DiaChi || '') + '</p>';

        nhanVienKho.innerHTML =
            '<p><strong>Mã nhân viên:</strong> ' + kho.MaNhanVienKho + '</p>' +
            '<p><strong>Họ tên:</strong> ' + kho.tenNhanVienKho + '</p>';
    }

    if (selectKho) {
        selectKho.addEventListener('change', function() {
            hienThiThongTinKho(this.value);
        });
    }
</script>

<?php renderFooter(); ?>
