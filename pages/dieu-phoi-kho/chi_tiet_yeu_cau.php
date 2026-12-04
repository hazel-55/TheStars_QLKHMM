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
$userName = 'Lê Hoàng Yến';
$role = 'QUAN_LY_KHO';

$roleConfig = $menuConfig['roles'][$role] ?? [
    'roleName' => 'Quản lý kho',
    'items' => [],
];

$dieuPhoi = new DieuPhoiKho($conn);

function dpkEscape($value)
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

/* =========================================
   NHẬN MÃ PHIẾU
========================================= */

$maYeuCau = trim(
    $_GET['maYeuCau']
        ?? $_GET['maPhieu']
        ?? ''
);

$loaiNghiepVu = trim($_GET['loai'] ?? '');

$danhSachLoai = [
    'Xuất thành phẩm',
    'Xuất nguyên liệu',
    'Nhập thành phẩm'
];

if (
    $maYeuCau === ''
    || !in_array($loaiNghiepVu, $danhSachLoai, true)
) {
    $_SESSION['thongbao_dieuphoi'] =
        'Thông tin phiếu yêu cầu không hợp lệ.';

    $_SESSION['loai_thongbao_dieuphoi'] = 'error';

    header('Location: index.php');
    exit;
}

/* =========================================
   XÁC ĐỊNH NGHIỆP VỤ
========================================= */

$laXuatThanhPham =
    $loaiNghiepVu === 'Xuất thành phẩm';

$laXuatNguyenLieu =
    $loaiNghiepVu === 'Xuất nguyên liệu';

$laNhapThanhPham =
    $loaiNghiepVu === 'Nhập thành phẩm';

$choPhepLapLenh =
    $laXuatThanhPham || $laXuatNguyenLieu;

/* =========================================
   LẤY THÔNG TIN YÊU CẦU
========================================= */

try {

    $yeuCau = $dieuPhoi->layChiTietYeuCau(
        $maYeuCau,
        $loaiNghiepVu
    );

    if (
        empty($yeuCau)
        || empty($yeuCau['thongTin'])
    ) {
        throw new Exception(
            'Không tìm thấy phiếu yêu cầu.'
        );
    }

    $thongTinYeuCau = $yeuCau['thongTin'];
    $chiTietYeuCau = $yeuCau['chiTiet'] ?? [];

    /* =========================================
   PHÂN BỔ KHO TỰ ĐỘNG CHO THÀNH PHẨM
========================================= */

    $phanBoKho = [];
    $tongSoLuongPhanBo = 0;
    $coDuHang = true;

    if ($laXuatThanhPham) {

        foreach ($chiTietYeuCau as $dong) {

            $maBienThe = trim($dong['maBienThe'] ?? '');
            $tenHang = $dong['tenHang'] ?? '';
            $soLuongCanXuat = (float)($dong['soLuongYeuCau'] ?? 0);

            if ($maBienThe === '' || $soLuongCanXuat <= 0) {
                continue;
            }

            $sqlKho = "
            SELECT
                tk.maKho,
                tk.maBienThe,
                (tk.soLuongTon - tk.soLuongGiuCho) AS soLuongKhaDung,
                k.TenKho,
                k.MaNhanVienKho,
                nd.HoTen AS tenNhanVienKho
            FROM tonkho tk
            INNER JOIN Kho k
                ON tk.maKho = k.MaKho
            INNER JOIN NguoiDung nd
                ON k.MaNhanVienKho = nd.MaNguoiDung
            WHERE tk.maBienThe = ?
              AND tk.soLuongTon > tk.soLuongGiuCho
              AND k.TrangThai = 'Hoạt động'
              AND k.MaKho IN (
                    'K006', 'K007', 'K008', 'K009', 'K010'
              )
              AND nd.VaiTro = 'NHAN_VIEN_KHO'
              AND nd.HoatDong = 1
            ORDER BY tk.maKho
        ";

            $stmtKho = $conn->prepare($sqlKho);
            $stmtKho->bind_param('s', $maBienThe);
            $stmtKho->execute();

            $resultKho = $stmtKho->get_result();

            $soLuongConLai = $soLuongCanXuat;

            while ($kho = $resultKho->fetch_assoc()) {

                if ($soLuongConLai <= 0) {
                    break;
                }

                $soLuongKhaDung = (float)$kho['soLuongKhaDung'];

                $soLuongPhanBo = min(
                    $soLuongConLai,
                    $soLuongKhaDung
                );

                if ($soLuongPhanBo <= 0) {
                    continue;
                }

                $maKho = $kho['maKho'];

                if (!isset($phanBoKho[$maKho])) {

                    $phanBoKho[$maKho] = [
                        'maKho' => $maKho,
                        'tenKho' => $kho['TenKho'],
                        'maNhanVienKho' => $kho['MaNhanVienKho'],
                        'tenNhanVienKho' => $kho['tenNhanVienKho'],
                        'chiTiet' => [],
                        'tongSoLuong' => 0
                    ];
                }

                $phanBoKho[$maKho]['chiTiet'][] = [
                    'maBienThe' => $maBienThe,
                    'tenHang' => $tenHang,
                    'soLuong' => $soLuongPhanBo
                ];

                $phanBoKho[$maKho]['tongSoLuong'] += $soLuongPhanBo;

                $tongSoLuongPhanBo += $soLuongPhanBo;
                $soLuongConLai -= $soLuongPhanBo;
            }

            $stmtKho->close();

            if ($soLuongConLai > 0) {
                $coDuHang = false;
            }
        }
    }

    if (empty($chiTietYeuCau)) {
        throw new Exception(
            'Phiếu yêu cầu chưa có chi tiết hàng hóa.'
        );
    }

    $trangThai = trim(
        $thongTinYeuCau['trangThai'] ?? ''
    );

    if (
        mb_strtolower($trangThai, 'UTF-8')
        !== mb_strtolower('Chờ xử lý', 'UTF-8')
    ) {
        throw new Exception(
            'Phiếu yêu cầu không ở trạng thái Chờ xử lý. ' .
                'Trạng thái hiện tại: ' .
                ($trangThai !== '' ? $trangThai : 'Không xác định')
        );
    }

    /*
     * Chỉ lấy danh sách kho khi xuất nguyên liệu.
     * Xuất thành phẩm tự tìm kho từ bảng tonkho.
     */

    $danhSachKhoJS = [];

    if ($laXuatNguyenLieu) {

        $danhSachKho = $dieuPhoi->layDanhSachKho(
            $loaiNghiepVu
        );

        foreach ($danhSachKho as $kho) {

            $maKho = $kho['MaKho']
                ?? $kho['maKho']
                ?? '';

            if ($maKho === '') {
                continue;
            }

            $nhanVien = $dieuPhoi->layNhanVienTheoKho(
                $maKho
            );

            $danhSachKhoJS[$maKho] = [
                'maKho' => $maKho,
                'tenKho' => $kho['TenKho']
                    ?? $kho['tenKho']
                    ?? '',
                'loaiKho' => $kho['LoaiKho']
                    ?? $kho['loaiKho']
                    ?? '',
                'sucChua' => $kho['SucChua']
                    ?? $kho['sucChua']
                    ?? '',
                'diaChi' => $kho['DiaChi']
                    ?? $kho['diaChi']
                    ?? '',
                'maNhanVienKho' =>
                $nhanVien['MaNhanVienKho'] ?? '',
                'tenNhanVienKho' =>
                $nhanVien['tenNhanVienKho'] ?? '',
                'coNhanVien' => !empty($nhanVien)
            ];
        }
    }
} catch (Throwable $e) {

    error_log(
        'Chi tiết yêu cầu điều phối: ' .
            $e->getMessage()
    );

    $_SESSION['thongbao_dieuphoi'] = $e->getMessage();
    $_SESSION['loai_thongbao_dieuphoi'] = 'error';

    header('Location: index.php');
    exit;
}

/* =========================================
   THÔNG TIN LOẠI KHO
========================================= */

if ($laXuatThanhPham) {
    $loaiKhoCanChon = 'Tự động xác định theo tồn kho';
} elseif ($laXuatNguyenLieu) {
    $loaiKhoCanChon = 'Nguyên liệu';
} else {
    $loaiKhoCanChon = 'Thành phẩm';
}

/* =========================================
   HIỂN THỊ GIAO DIỆN
========================================= */

renderHeader(
    'Chi tiết phiếu yêu cầu',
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
    href="<?= dpkEscape(
                $baseUrl . '/assets/css/dieu_phoi_kho.css?v=2'
            ) ?>">

<div class="app-main">
    <main class="dpk-page">

        <div class="dpk-card">

            <div class="dpk-header">
                <div>
                    <h1 class="dpk-title">
                        Chi tiết phiếu yêu cầu
                    </h1>

                    <p class="dpk-description">
                        Kiểm tra thông tin hàng hóa và lập lệnh điều phối.
                    </p>
                </div>

                <a href="index.php" class="dpk-button">
                    Quay lại
                </a>
            </div>

            <!-- THÔNG TIN PHIẾU -->

            <div class="dpk-section-heading">
                <h2>Thông tin yêu cầu</h2>
            </div>

            <div class="dpk-detail-grid">

                <div class="dpk-detail-item">
                    <label>Mã yêu cầu</label>
                    <strong>
                        <?= dpkEscape(
                            $thongTinYeuCau['maYeuCau']
                                ?? $maYeuCau
                        ) ?>
                    </strong>
                </div>

                <div class="dpk-detail-item">
                    <label>Loại yêu cầu</label>
                    <strong>
                        <?= dpkEscape($loaiNghiepVu) ?>
                    </strong>
                </div>

                <div class="dpk-detail-item">
                    <label>Ngày lập</label>
                    <strong>
                        <?= dpkEscape(
                            $thongTinYeuCau['ngayLap'] ?? ''
                        ) ?>
                    </strong>
                </div>

                <div class="dpk-detail-item">
                    <label>
                        <?= $laNhapThanhPham
                            ? 'Ngày hoàn thành sản xuất'
                            : 'Thông tin giao nhận' ?>
                    </label>

                    <strong>
                        <?php if ($laNhapThanhPham): ?>

                            <?= dpkEscape(
                                $thongTinYeuCau['ngayHoanThanhSanXuat'] ?? 'Không có thông tin'
                            ) ?>

                        <?php else: ?>

                            <?= dpkEscape(
                                $thongTinYeuCau['thongTinGiaoNhan'] ?? 'Không có thông tin'
                            ) ?>

                        <?php endif; ?>
                    </strong>
                </div>

                <div class="dpk-detail-item">
                    <label>Loại kho</label>
                    <strong>
                        <?= dpkEscape($loaiKhoCanChon) ?>
                    </strong>
                </div>

                <div class="dpk-detail-item">
                    <label>Trạng thái yêu cầu</label>
                    <span class="dpk-status">
                        <?= dpkEscape($trangThai) ?>
                    </span>
                </div>

            </div>

            <!-- CHI TIẾT HÀNG HÓA -->

            <div class="dpk-section-heading">
                <h2>Chi tiết hàng hóa</h2>
            </div>

            <div class="dpk-table-wrapper">

                <table class="dpk-table">

                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Mã hàng</th>
                            <th>Tên hàng</th>

                            <?php if ($laXuatThanhPham): ?>
                                <th>Màu sắc</th>
                                <th>Kích thước</th>
                            <?php endif; ?>

                            <th>Số lượng</th>
                            <th>Đơn vị</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach (
                            $chiTietYeuCau as $index => $item
                        ): ?>

                            <?php

                            if ($laXuatThanhPham) {

                                $maHang = $item['maBienThe'] ?? '';
                                $tenHang = $item['tenHang'] ?? '';
                                $soLuong =
                                    $item['soLuongYeuCau'] ?? 0;
                                $donVi = $item['donVi'] ?? '';
                            } elseif ($laNhapThanhPham) {

                                $maHang = $item['maHang'] ?? '';
                                $tenHang = $item['tenHang'] ?? '';
                                $soLuong =
                                    $item['soLuong']
                                    ?? $item['soLuongYeuCau']
                                    ?? 0;
                                $donVi = $item['donVi'] ?? '';
                            } else {

                                $maHang =
                                    $item['maNguyenLieu'] ?? '';
                                $tenHang =
                                    $item['tenNguyenLieu'] ?? '';
                                $soLuong =
                                    $item['soLuongYeuCau'] ?? 0;
                                $donVi = $item['donVi'] ?? '';
                            }

                            ?>

                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= dpkEscape($maHang) ?>
                                </td>

                                <td>
                                    <?= dpkEscape($tenHang) ?>
                                </td>

                                <?php if ($laXuatThanhPham): ?>

                                    <td>
                                        <?= dpkEscape(
                                            $item['mauSac'] ?? ''
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= dpkEscape(
                                            $item['kichThuoc'] ?? ''
                                        ) ?>
                                    </td>

                                <?php endif; ?>

                                <td>
                                    <?= dpkEscape($soLuong) ?>
                                </td>

                                <td>
                                    <?= dpkEscape($donVi) ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <div class="dpk-note">
                <strong>Ghi chú yêu cầu:</strong>

                <?= !empty($thongTinYeuCau['ghiChu'])
                    ? dpkEscape($thongTinYeuCau['ghiChu'])
                    : 'Không có ghi chú.' ?>
            </div>

            <!-- THÔNG BÁO XUẤT THÀNH PHẨM -->


            <?php if ($laXuatThanhPham): ?>

                <div class="dpk-note">
                    <strong>Phân bổ kho tự động</strong>

                    Hệ thống kiểm tra tồn kho và tự động xác định kho,
                    số lượng hàng hóa cùng nhân viên phụ trách.
                </div>

                <div class="dpk-section-heading">
                    <h2>Thông tin phân công</h2>
                </div>

                <?php if (!empty($phanBoKho)): ?>

                    <?php foreach ($phanBoKho as $kho): ?>

                        <div class="dpk-card" style="margin-bottom: 16px;">

                            <h3>
                                <?= dpkEscape($kho['maKho']) ?>
                                - <?= dpkEscape($kho['tenKho']) ?>
                            </h3>

                            <p>
                                <strong>Mã nhân viên:</strong>
                                <?= dpkEscape($kho['maNhanVienKho']) ?>
                            </p>

                            <p>
                                <strong>Nhân viên phụ trách:</strong>
                                <?= dpkEscape($kho['tenNhanVienKho']) ?>
                            </p>

                            <p>
                                <strong>Tổng số lượng phân bổ:</strong>
                                <?= dpkEscape($kho['tongSoLuong']) ?>
                            </p>

                            <div class="dpk-table-wrapper">
                                <table class="dpk-table">
                                    <thead>
                                        <tr>
                                            <th>STT</th>
                                            <th>Mã biến thể</th>
                                            <th>Tên thành phẩm</th>
                                            <th>Số lượng phân bổ</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php foreach ($kho['chiTiet'] as $i => $item): ?>
                                            <tr>
                                                <td><?= $i + 1 ?></td>
                                                <td><?= dpkEscape($item['maBienThe']) ?></td>
                                                <td><?= dpkEscape($item['tenHang']) ?></td>
                                                <td><?= dpkEscape($item['soLuong']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p>Không tìm thấy kho có thành phẩm khả dụng.</p>

                <?php endif; ?>

                <?php if (!$coDuHang): ?>

                    <div class="dpk-note">
                        <strong>Không đủ tồn kho:</strong>
                        Một hoặc nhiều thành phẩm không đủ số lượng khả dụng
                        để đáp ứng yêu cầu. Không nên lập lệnh cho đến khi bổ sung tồn kho.
                    </div>

                <?php endif; ?>

            <?php endif; ?>


            <!-- THÔNG BÁO NHẬP THÀNH PHẨM -->

            <?php if ($laNhapThanhPham): ?>

                <div class="dpk-note">
                    <strong>Chưa thể lập lệnh:</strong>

                    Nghiệp vụ nhập thành phẩm cần được bổ sung cách
                    lưu mã hàng vào chi tiết lệnh điều phối trước khi
                    sử dụng chức năng này.
                </div>

            <?php endif; ?>

            <!-- FORM LẬP LỆNH -->

            <?php if ($choPhepLapLenh): ?>

                <form
                    action="lap_lenh.php"
                    method="post"
                    class="dpk-form">

                    <input
                        type="hidden"
                        name="maYeuCau"
                        value="<?= dpkEscape($maYeuCau) ?>">

                    <input
                        type="hidden"
                        name="loaiNghiepVu"
                        value="<?= dpkEscape($loaiNghiepVu) ?>">

                    <div class="dpk-section-heading">
                        <h2>Thông tin phân công</h2>

                        <p>
                            <?= $laXuatThanhPham
                                ? 'Kho và nhân viên được xác định tự động.'
                                : 'Chọn kho, hệ thống tự động hiển thị nhân viên phụ trách.' ?>
                        </p>
                    </div>

                    <div class="dpk-form-grid">

                        <?php if ($laXuatNguyenLieu): ?>

                            <!-- CHỌN KHO NGUYÊN LIỆU -->

                            <div class="dpk-form-group">

                                <label for="maKho">
                                    Chọn kho nguyên liệu
                                    <span>*</span>
                                </label>

                                <select
                                    name="maKho"
                                    id="maKho"
                                    required>

                                    <option value="">
                                        -- Chọn kho --
                                    </option>

                                    <?php foreach (
                                        $danhSachKhoJS as $kho
                                    ): ?>

                                        <option
                                            value="<?= dpkEscape(
                                                        $kho['maKho']
                                                    ) ?>"
                                            <?= empty($kho['coNhanVien'])
                                                ? 'disabled'
                                                : '' ?>>

                                            <?= dpkEscape(
                                                $kho['maKho']
                                                    . ' - '
                                                    . $kho['tenKho']
                                                    . (
                                                        empty($kho['coNhanVien'])
                                                        ? ' (Chưa phân công nhân viên)'
                                                        : ''
                                                    )
                                            ) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="dpk-form-group">

                                <label>Thông tin kho</label>

                                <div
                                    class="dpk-auto-info"
                                    id="thongTinKho">

                                    Chọn kho để hiển thị thông tin.

                                </div>

                            </div>

                            <div class="dpk-form-group dpk-full">

                                <label>
                                    Nhân viên phụ trách kho
                                </label>

                                <div
                                    class="dpk-auto-info"
                                    id="nhanVienKho">

                                    Chọn kho để hiển thị nhân viên phụ trách.

                                </div>

                            </div>

                        <?php endif; ?>

                        <!-- GHI CHÚ -->

                        <div class="dpk-form-group dpk-full">

                            <label for="ghiChu">
                                Ghi chú phân công
                            </label>

                            <textarea
                                name="ghiChu"
                                id="ghiChu"
                                rows="4"
                                maxlength="500"
                                placeholder="Nhập ghi chú nếu có..."></textarea>

                        </div>

                    </div>

                    <div class="dpk-form-actions">

                        <a
                            href="index.php"
                            class="dpk-button">

                            Hủy

                        </a>

                        <button
                            type="submit"
                            name="xacNhan"
                            value="1"
                            id="btnLapLenh"
                            class="dpk-button dpk-primary"
                            <?= $laXuatThanhPham ? '' : 'disabled' ?>>

                            Lập lệnh điều phối

                        </button>

                    </div>

                </form>

            <?php else: ?>

                <div class="dpk-form-actions">

                    <a
                        href="index.php"
                        class="dpk-button">

                        Quay lại danh sách

                    </a>

                </div>

            <?php endif; ?>

        </div>

    </main>
</div>

<?php if ($laXuatNguyenLieu): ?>

    <script>
        var danhSachKho = <?= json_encode(
                                $danhSachKhoJS,
                                JSON_UNESCAPED_UNICODE
                                    | JSON_HEX_TAG
                                    | JSON_HEX_APOS
                                    | JSON_HEX_QUOT
                                    | JSON_HEX_AMP
                            ) ?>;

        var maKhoSelect = document.getElementById('maKho');
        var thongTinKho = document.getElementById('thongTinKho');
        var nhanVienKho = document.getElementById('nhanVienKho');
        var btnLapLenh = document.getElementById('btnLapLenh');

        maKhoSelect.addEventListener('change', function() {

            var maKho = this.value;
            var kho = danhSachKho[maKho];

            btnLapLenh.disabled = true;

            if (!kho) {

                thongTinKho.textContent =
                    'Chọn kho để hiển thị thông tin.';

                nhanVienKho.textContent =
                    'Chọn kho để hiển thị nhân viên phụ trách.';

                return;
            }

            thongTinKho.textContent =
                'Mã kho: ' + kho.maKho +
                ' | Tên kho: ' + kho.tenKho +
                ' | Loại kho: ' + kho.loaiKho +
                ' | Sức chứa: ' + kho.sucChua +
                ' | Địa chỉ: ' + kho.diaChi;

            if (kho.coNhanVien && kho.maNhanVienKho) {

                nhanVienKho.textContent =
                    'Mã nhân viên: ' + kho.maNhanVienKho +
                    ' | Họ tên: ' + kho.tenNhanVienKho;

                btnLapLenh.disabled = false;

            } else {

                nhanVienKho.textContent =
                    'Kho này chưa được phân công nhân viên hoạt động.';

                btnLapLenh.disabled = true;
            }
        });
    </script>

<?php endif; ?>

<?php renderFooter(); ?>