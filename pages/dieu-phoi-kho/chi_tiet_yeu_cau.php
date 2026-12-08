
<?php

require_once __DIR__ . '/../../class/common/pagination.php';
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
   1. NHẬN MÃ PHIẾU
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
    'Nhập thành phẩm',
    DieuPhoiKho::NHAP_NCC,
    DieuPhoiKho::XU_LY_HANG_LOI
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
   2. XÁC ĐỊNH NGHIỆP VỤ
========================================= */

$laXuatThanhPham =
    $loaiNghiepVu === 'Xuất thành phẩm';

$laXuatNguyenLieu =
    $loaiNghiepVu === 'Xuất nguyên liệu';

$laNhapThanhPham =
    $loaiNghiepVu === 'Nhập thành phẩm';

$laNhapNCC = $loaiNghiepVu === DieuPhoiKho::NHAP_NCC;
$laNhapKho = $laNhapNCC || $laNhapThanhPham;
if ($laNhapKho) {
    $_SESSION['csrf_dieu_phoi_ncc'] ??= bin2hex(random_bytes(32));
}

$laXuLyHangLoi =
    $loaiNghiepVu === DieuPhoiKho::XU_LY_HANG_LOI;

$choPhepLapLenh = true;

/* =========================================
   3. LẤY THÔNG TIN YÊU CẦU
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
        throw new Exception('Không tìm thấy phiếu yêu cầu.');
    }

    $thongTinYeuCau = $yeuCau['thongTin'];
    $chiTietYeuCau = $yeuCau['chiTiet'] ?? [];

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
            'Trạng thái hiện tại: ' . $trangThai
        );
    }

    /* =========================================
       4. LẤY DANH SÁCH KHO
    ========================================= */

    $danhSachKhoJS = [];

    $danhSachKho = $dieuPhoi->layDanhSachKho(
        $loaiNghiepVu
    );

    foreach ($danhSachKho as $kho) {

        $maKho = $kho['MaKho'] ?? '';

        if ($maKho === '') {
            continue;
        }

        $nhanVien = $dieuPhoi->layNhanVienTheoKho($maKho);
        if ($laNhapThanhPham && !$nhanVien) {
            continue;
        }

        $danhSachKhoJS[$maKho] = [
            'maKho' => $maKho,
            'tenKho' => $kho['TenKho'] ?? '',
            'maNhanVienKho' => $nhanVien['MaNhanVienKho'] ?? '',
            'tenNhanVienKho' => $nhanVien['tenNhanVienKho'] ?? '',
            'coNhanVien' => !empty($nhanVien)
        ];
    }
    if ($laNhapNCC) {
        $bienTheNhap = $dieuPhoi->layBienTheNhapNCC(array_values(array_unique(array_column($chiTietYeuCau, 'maHang'))));
        foreach ($dieuPhoi->layViTriNhapNCC() as $viTri) {
            if (isset($danhSachKhoJS[$viTri['maKho']])) {
                $danhSachKhoJS[$viTri['maKho']]['viTriNhap'][] = $viTri;
            }
        }
    }

    $nhuCau = [];
    foreach ($chiTietYeuCau as $dong) {
        $maHang = $dong['MaHang'] ?? $dong['maHang'] ?? '';
        $maBienThe = $dong['maBienThe'] ?? '';
        $nhuCau[$maHang][$maBienThe]['tenHang'] = $dong['tenHang'] ?? '';
        $nhuCau[$maHang][$maBienThe]['soLuong'] =
            ($nhuCau[$maHang][$maBienThe]['soLuong'] ?? 0)
            + (float) ($dong['soLuongYeuCau'] ?? 0);
    }

    $tonTheoBienThe = [];
    $tonTheoHang = [];
    foreach ($dieuPhoi->layTonKhoTheoMatHang(array_keys($danhSachKhoJS), array_keys($nhuCau)) as $ton) {
        $maKho = $ton['maKho'];
        $maHang = $ton['maHangHoa'];
        $tonTheoBienThe[$maKho][$maHang][$ton['maBienThe']] = (float) $ton['soLuongTon'];
        $tonTheoHang[$maKho][$maHang] = ($tonTheoHang[$maKho][$maHang] ?? 0) + (float) $ton['soLuongTon'];
    }

    foreach ($danhSachKhoJS as $maKho => $kho) {
        $duHang = true;
        $chiTietTon = [];
        foreach ($nhuCau as $maHang => $cacBienThe) {
            if ($laNhapKho) {
                $chiTietTon[] = [
                    'maHang' => $maHang,
                    'tenHang' => reset($cacBienThe)['tenHang'],
                    'soLuongTon' => $tonTheoHang[$maKho][$maHang] ?? null,
                ];
                continue;
            }
            $tongYeuCau = 0;
            $tongTon = $tonTheoHang[$maKho][$maHang] ?? 0;
            foreach ($cacBienThe as $maBienThe => $dong) {
                $soLuongTon = $maBienThe === ''
                    ? $tongTon
                    : ($tonTheoBienThe[$maKho][$maHang][$maBienThe] ?? 0);
                $tongYeuCau += $dong['soLuong'];
                $duHang = $duHang && $soLuongTon >= $dong['soLuong'];
                $chiTietTon[] = [
                    'maHang' => $maHang,
                    'tenHang' => $dong['tenHang'],
                    'maBienThe' => $maBienThe,
                    'soLuongYeuCau' => $dong['soLuong'],
                    'soLuongTon' => $soLuongTon,
                ];
            }
            $duHang = $duHang && $tongTon >= $tongYeuCau;
        }
        $danhSachKhoJS[$maKho]['duHang'] = $duHang;
        $danhSachKhoJS[$maKho]['chiTietTon'] = $chiTietTon;
    }

    if ($laXuatNguyenLieu || $laNhapNCC) {
        $loaiKhoCanChon = 'Nguyên liệu';
    } elseif ($laXuLyHangLoi) {
        $loaiKhoCanChon = 'Hàng lỗi';
    } else {
        $loaiKhoCanChon = 'Thành phẩm';
    }

} catch (Throwable $e) {

    error_log(
        'Chi tiết yêu cầu điều phối: ' . $e->getMessage()
    );

    $_SESSION['thongbao_dieuphoi'] = $e->getMessage();
    $_SESSION['loai_thongbao_dieuphoi'] = 'error';

    header('Location: index.php');
    exit;
}

/* =========================================
   5. HIỂN THỊ GIAO DIỆN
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
        $baseUrl . '/assets/css/dieu_phoi_kho.css?v=11'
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
                            $thongTinYeuCau['maYeuCau'] ?? $maYeuCau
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
                                $thongTinYeuCau['ngayHoanThanhSanXuat']
                                ?? 'Không có thông tin'
                            ) ?>

                        <?php else: ?>

                            <?= dpkEscape(
                                $thongTinYeuCau['thongTinGiaoNhan']
                                ?? 'Không có thông tin'
                            ) ?>

                        <?php endif; ?>
                    </strong>
                </div>

                <div class="dpk-detail-item">
                    <label>Loại kho cần chọn</label>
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

                <?php $phanTrang = phanTrang($chiTietYeuCau, $_GET['page'] ?? null); ?>
                <table class="dpk-table">

                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Mã hàng</th>
                            <th>Tên hàng</th>
                            <th>Biến thể</th>
                            <th>Số lượng</th>
                            <th>Đơn vị</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($phanTrang['duLieu'] as $index => $item): ?>

                            <?php

                            if ($laXuatThanhPham) {

                                $maHang = $item['maBienThe'] ?? '';
                                $tenHang = $item['tenHang'] ?? '';
                                $soLuong = $item['soLuongYeuCau'] ?? 0;
                                $donVi = $item['donVi'] ?? '';

                            } elseif ($laNhapThanhPham || $laNhapNCC) {

                                $maHang = $item['maHang'] ?? '';
                                $tenHang = $item['tenHang'] ?? '';
                                $soLuong = $item['soLuong']
                                    ?? $item['soLuongYeuCau']
                                    ?? 0;
                                $donVi = $item['donVi'] ?? '';

                            } else {

                                $maHang = $item['maNguyenLieu'] ?? '';
                                $tenHang = $item['tenNguyenLieu'] ?? '';
                                $soLuong = $item['soLuongYeuCau'] ?? 0;
                                $donVi = $item['donVi'] ?? '';
                            }

                            $thuocTinhBienThe = [];
                            foreach (['mauSac', 'kichThuoc', 'chatLieu', 'kieuDang'] as $thuocTinh) {
                                $giaTri = trim((string) ($item[$thuocTinh] ?? ''));
                                if ($giaTri !== '') {
                                    $thuocTinhBienThe[] = $giaTri;
                                }
                            }
                            $bienThe = $thuocTinhBienThe ? implode(' / ', $thuocTinhBienThe) : '—';

                            ?>

                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td><?= dpkEscape($maHang) ?></td>

                                <td><?= dpkEscape($tenHang) ?></td>

                                <td><?= dpkEscape($bienThe) ?></td>

                                <td><?= dpkEscape($soLuong) ?></td>

                                <td><?= dpkEscape($donVi) ?></td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>
            <?php hienThiPhanTrang($phanTrang, $_GET); ?>

            <!-- GHI CHÚ -->

            <div class="dpk-note">
                <strong>Ghi chú yêu cầu:</strong>

                <?= !empty($thongTinYeuCau['ghiChu'])
                    ? dpkEscape($thongTinYeuCau['ghiChu'])
                    : 'Không có ghi chú.' ?>
            </div>

            <!-- FORM LẬP LỆNH -->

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
                <?php if ($laNhapNCC || $laNhapThanhPham): ?>
                    <input type="hidden" name="csrf" value="<?= dpkEscape($_SESSION['csrf_dieu_phoi_ncc']) ?>">
                <?php endif; ?>

                <div class="dpk-section-heading">
                    <h2>Thông tin phân công</h2>

                    <p>
                        Quản lý chọn kho. Nhân viên phụ trách được xác định tự động.
                    </p>
                </div>

                <div class="dpk-form-grid">

                    <!-- CHỌN KHO -->

                    <div class="dpk-form-group">

                        <label for="maKho">
                            <?= $laXuatNguyenLieu || $laNhapNCC
                                ? 'Chọn kho nguyên liệu'
                                : 'Chọn kho thành phẩm' ?>
                            <span>*</span>
                        </label>

                        <select
                            name="maKho"
                            id="maKho"
                            required>

                            <option value="">
                                -- Chọn kho --
                            </option>

                            <?php foreach ($danhSachKhoJS as $kho): ?>

                                <option
                                    value="<?= dpkEscape($kho['maKho']) ?>"
                                    <?= empty($kho['coNhanVien'])
                                        ? 'disabled'
                                        : '' ?>>

                                    <?= dpkEscape(
                                        $kho['maKho'] . ' - ' .
                                        $kho['tenKho'] .
                                        (empty($kho['coNhanVien'])
                                            ? ' (Chưa phân công nhân viên)'
                                            : '')
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <?php if ($laNhapNCC): ?>
                        <div class="dpk-form-group">
                            <label for="maViTriNhap">Vị trí nhập *</label>
                            <select name="maViTriNhap" id="maViTriNhap" required>
                                <option value="">Chọn kho trước</option>
                            </select>
                        </div>
                        <?php foreach ($chiTietYeuCau as $dong): ?>
                            <?php $luaChon = $bienTheNhap[$dong['maHang']] ?? []; ?>
                            <div class="dpk-form-group">
                                <label for="bt-<?= dpkEscape($dong['MaCTDon']) ?>">
                                    Biến thể · <?= dpkEscape($dong['tenHang']) ?> · <?= dpkEscape($dong['soLuongYeuCau']) ?> <?= dpkEscape($dong['donVi']) ?>
                                </label>
                                <select id="bt-<?= dpkEscape($dong['MaCTDon']) ?>"
                                    name="bienTheNhap[<?= dpkEscape($dong['MaCTDon']) ?>]" required>
                                    <option value=""><?= $luaChon ? 'Chọn biến thể' : 'Hàng chưa có biến thể đang hoạt động' ?></option>
                                    <?php foreach ($luaChon as $bt): ?>
                                        <option value="<?= dpkEscape($bt['maBienThe']) ?>" <?= count($luaChon) === 1 ? 'selected' : '' ?>>
                                            <?= dpkEscape($bt['maBienThe'] . ' · ' . $bt['mauSac'] . ' / ' . $bt['kichThuoc']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <!-- THÔNG TIN KHO -->

                    <div class="dpk-form-group dpk-full">
                        <label>Thông tin kho</label>
                        <div class="dpk-auto-info" id="thongTinKho">Chọn kho để hiển thị thông tin.</div>
                        <div id="bangThongTinKho" hidden>
                            <?php if ($laNhapKho): ?>
                            <h3 id="tieuDeTonKho" aria-live="polite">Tồn kho hiện tại</h3>
                            <div class="dpk-table-wrapper">
                                <table class="dpk-table" aria-labelledby="tieuDeTonKho">
                                    <thead>
                                        <tr>
                                            <th scope="col">Mã hàng</th>
                                            <th scope="col">Tên hàng</th>
                                            <th scope="col">Tồn hiện tại</th>
                                        </tr>
                                    </thead>
                                    <tbody id="dongTonKho"></tbody>
                                </table>
                            </div>
                            <?php else: ?>
                            <div class="dpk-table-wrapper">
                                <table class="dpk-table">
                                    <thead>
                                        <tr>
                                            <th scope="col">Mã kho</th>
                                            <th scope="col">Tên kho</th>
                                            <th scope="col">Khả năng đáp ứng</th>
                                            <th scope="col">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td id="maKhoHienThi"></td>
                                            <td id="tenKhoHienThi"></td>
                                            <td id="khaNangDapUng" aria-live="polite"></td>
                                            <td>
                                                <button type="button" class="dpk-button" id="btnXemTonKho"
                                                    aria-haspopup="dialog" aria-controls="chiTietTonKho">Xem tồn kho</button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <dialog class="dpk-stock-dialog" id="chiTietTonKho" aria-labelledby="tieuDeTonKho">
                                <div class="dpk-stock-dialog-header">
                                    <h2 id="tieuDeTonKho">Tồn kho</h2>
                                    <button type="button" class="dpk-button" id="btnDongTonKho" autofocus>Đóng</button>
                                </div>
                                <div class="dpk-table-wrapper">
                                    <table class="dpk-table">
                                        <thead>
                                            <tr>
                                                <th scope="col">Mã hàng</th>
                                                <th scope="col">Tên hàng</th>
                                                <th scope="col">Mã biến thể</th>
                                                <th scope="col">Số lượng yêu cầu</th>
                                                <th scope="col">Số lượng tồn</th>
                                            </tr>
                                        </thead>
                                        <tbody id="dongTonKho"></tbody>
                                    </table>
                                </div>
                            </dialog>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- NHÂN VIÊN -->

                    <div class="dpk-form-group dpk-full">

                        <label>Nhân viên phụ trách kho</label>

                        <div
                            class="dpk-auto-info"
                            id="nhanVienKho">

                            Chọn kho để hiển thị nhân viên phụ trách.

                        </div>

                    </div>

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

                    <a href="index.php" class="dpk-button">
                        Hủy
                    </a>

                    <button
                        type="submit"
                        name="xacNhan"
                        value="1"
                        id="btnLapLenh"
                        class="dpk-button dpk-primary"
                        disabled>

                        Lập lệnh điều phối

                    </button>

                </div>

            </form>

        </div>

    </main>
</div>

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
    var bangThongTinKho = document.getElementById('bangThongTinKho');
    var btnXemTonKho = document.getElementById('btnXemTonKho');
    var chiTietTonKho = document.getElementById('chiTietTonKho');
    var dongTonKho = document.getElementById('dongTonKho');
    var laNhapKho = <?= json_encode($laNhapKho) ?>;
    var dinhDangSoLuong = new Intl.NumberFormat('vi-VN', {maximumFractionDigits: 10});

    btnXemTonKho?.addEventListener('click', function() {
        chiTietTonKho.showModal();
    });

    document.getElementById('btnDongTonKho')?.addEventListener('click', function() {
        chiTietTonKho?.close();
    });

    function capNhatKhoDaChon() {

        var maKho = maKhoSelect.value;
        var kho = danhSachKho[maKho];
        var viTriNhap = document.getElementById('maViTriNhap');
        if (viTriNhap) {
            var viTriCu = viTriNhap.value;
            var viTriCuaKho = kho?.viTriNhap ?? [];
            viTriNhap.replaceChildren(new Option(kho ? (viTriCuaKho.length ? 'Chọn vị trí nhập' : 'Kho chưa có vị trí hoạt động') : 'Chọn kho trước', ''));
            for (var tri of viTriCuaKho) {
                viTriNhap.add(new Option(tri.maViTri + ' · Dãy ' + tri.day + ' / Kệ ' + tri.ke + ' / Tầng ' + tri.tang, tri.maViTri));
            }
            if (viTriCuaKho.some(function(tri) { return tri.maViTri === viTriCu; })) {
                viTriNhap.value = viTriCu;
            }
        }

        btnLapLenh.disabled = true;
        thongTinKho.hidden = Boolean(kho);
        bangThongTinKho.hidden = !kho;
        chiTietTonKho?.close();
        dongTonKho.replaceChildren();

        if (!kho) {

            nhanVienKho.textContent =
                'Chọn kho để hiển thị nhân viên phụ trách.';

            return;
        }

        document.getElementById('tieuDeTonKho').textContent = 'Tồn kho hiện tại · ' + kho.maKho + ' · ' + kho.tenKho;
        if (!laNhapKho) {
            document.getElementById('maKhoHienThi').textContent = kho.maKho;
            document.getElementById('tenKhoHienThi').textContent = kho.tenKho;
            document.getElementById('khaNangDapUng').textContent = kho.duHang ? 'Đủ hàng' : 'Thiếu hàng';
        }
        for (var dong of kho.chiTietTon) {
            var hangTon = dongTonKho.insertRow();
            hangTon.insertCell().textContent = dong.maHang;
            hangTon.insertCell().textContent = dong.tenHang;
            if (!laNhapKho) {
                hangTon.insertCell().textContent = dong.maBienThe || '—';
                hangTon.insertCell().textContent = dinhDangSoLuong.format(dong.soLuongYeuCau);
            }
            hangTon.insertCell().textContent = dong.soLuongTon === null
                ? 'Chưa có trong kho'
                : dinhDangSoLuong.format(dong.soLuongTon);
        }

        if (kho.coNhanVien && kho.maNhanVienKho) {

            nhanVienKho.textContent =
                'Mã nhân viên: ' + kho.maNhanVienKho +
                ' | Họ tên: ' + kho.tenNhanVienKho;

            btnLapLenh.disabled = false;

        } else {

            nhanVienKho.textContent =
                'Kho chưa được phân công nhân viên hoạt động.';
        }
    }

    maKhoSelect.addEventListener('change', capNhatKhoDaChon);
    capNhatKhoDaChon();
</script>

<?php renderFooter(); ?>
