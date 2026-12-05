<?php
declare(strict_types=1);

require_once __DIR__ . '/../../class/common/pagination.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/nguyenTuanKiet/quanLyHangHoa/HangHoa.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';

header('Cache-Control: no-store');

if (empty($_SESSION['daDangNhap']) ||
    empty($_SESSION['maNguoiDung'])) {
    header('Location: ../../index.php');
    exit();
}

$maNguoiDung = $_SESSION['maNguoiDung'];
$userName = $_SESSION['hoTen'];
$role = $_SESSION['vaiTro'];

$roleConfig = $menuConfig['roles'][$role] ?? [
    'roleName' => 'Chưa xác định vai trò',
    'items' => [],
];

$thoiGianHoatDong = $_SESSION['thoiGianHoatDong']
    ?? $_SESSION['thoiGianDangNhap']
    ?? time();

if (time() - $thoiGianHoatDong >= 1800) {
    $_SESSION = [];
    session_regenerate_id(true);
    header('Location: ../../index.php?phienHetHan=1');
    exit();
}

if (!in_array($role, ['QUAN_LY_KHO', 'NHAN_VIEN_KHO'], true)) {
    http_response_code(403);
    exit('Bạn không có quyền truy cập chức năng này.');
}

$_SESSION['thoiGianHoatDong'] = time();

$coQuyenQuanLy = $role === 'QUAN_LY_KHO';
$baseUrl = rtrim($menuConfig['baseUrl'], '/');
$pageUrl = $baseUrl . '/pages/quan-ly-hang-hoa/index.php';

$tieuDe = $coQuyenQuanLy
    ? 'Quản lý hàng hóa'
    : 'Xem thông tin hàng hóa';

$loi = '';
$thongBao = $_SESSION['thongBaoHangHoa'] ?? '';

unset($_SESSION['thongBaoHangHoa']);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function hhEscape($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function hhLayDuLieu(array $data, string $key): string
{
    return is_string($data[$key] ?? null)
        ? trim($data[$key]) : '';
}

function hhTrangThai($value): string
{
    $danhSach = [
        'HOAT_DONG' => 'Hoạt động',
        'Hoạt động' => 'Hoạt động',
        'NGUNG_HOAT_DONG' => 'Ngừng hoạt động',
        'Ngừng hoạt động' => 'Ngừng hoạt động'
    ];

    return $danhSach[$value] ?? ($value ?: 'Chưa cập nhật');
}

$mode = hhLayDuLieu($_GET, 'mode') ?: 'list';
$maHang = hhLayDuLieu($_GET, 'ma');
$tuKhoa = hhLayDuLieu($_GET, 'tuKhoa');
$maDanhMuc = hhLayDuLieu($_GET, 'maDanhMuc');
$maKho = hhLayDuLieu($_GET, 'maKho');

if (!in_array($mode, ['list', 'view', 'add', 'edit', 'delete'], true)) {
    $mode = 'list';
}

if (!$coQuyenQuanLy &&
    in_array($mode, ['add', 'edit', 'delete'], true)) {
    http_response_code(403);
    exit('Bạn không có quyền thay đổi thông tin hàng hóa.');
}

$danhSach = [];
$danhSachDanhMuc = [];
$danhSachKho = [];
$danhSachBienThe = [];
$danhSachTonKho = [];
$chiTiet = null;

$form = [
    'TenHang' => '',
    'maDanhMuc' => '',
    'DonViTinh' => '',
    'QuyCach' => '',
    'kieuDang' => '',
    'mauSac' => '',
    'kichThuoc' => '',
    'trangThai' => 'HOAT_DONG',
    'moTa' => ''
];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$hangHoa = new HangHoa($conn, $coQuyenQuanLy ? null : $maNguoiDung);

try {
    $danhSachDanhMuc = $hangHoa->layDanhSachDanhMuc();
    $danhSachKho = $hangHoa->layDanhSachKho();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!$coQuyenQuanLy) {
            http_response_code(403);
            exit('Bạn không có quyền thực hiện thao tác này.');
        }

        $token = hhLayDuLieu($_POST, 'csrf_token');

        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            throw new InvalidArgumentException(
                'Yêu cầu không hợp lệ.'
            );
        }

        $hanhDong = hhLayDuLieu($_POST, 'hanhDong');
        $maHang = hhLayDuLieu($_POST, 'maHang');

        if ($hanhDong === 'them') {
            $mode = 'add';
            $form = $hangHoa->chuanHoaDuLieu($_POST);

            $hangHoa->themHangHoa($form);

            $_SESSION['thongBaoHangHoa'] =
                'Thêm hàng hóa thành công.';

        } elseif ($hanhDong === 'sua') {
            $mode = 'edit';
            $form = $hangHoa->chuanHoaDuLieu($_POST);

            $hangHoa->suaHangHoa($maHang, $form);

            $_SESSION['thongBaoHangHoa'] =
                'Cập nhật thông tin hàng hóa thành công.';

        } elseif ($hanhDong === 'suaBienThe') {
            $mode = 'view';

            $hangHoa->suaBienThe(
                $maHang,
                hhLayDuLieu($_POST, 'maBienThe'),
                hhLayDuLieu($_POST, 'mauSac'),
                hhLayDuLieu($_POST, 'kichThuoc')
            );

            $_SESSION['thongBaoHangHoa'] =
                'Cập nhật biến thể hàng hóa thành công.';

            header(
                'Location: ' . $pageUrl
                    . '?mode=view&ma=' . rawurlencode($maHang),
                true,
                303
            );
            exit();

        } elseif ($hanhDong === 'xoa') {
            $mode = 'list';

            $hangHoa->xoaHangHoa($maHang);

            $_SESSION['thongBaoHangHoa'] =
                'Xóa hàng hóa thành công.';

        } else {
            throw new InvalidArgumentException(
                'Thao tác không hợp lệ.'
            );
        }

        header('Location: ' . $pageUrl, true, 303);
        exit();
    }

} catch (InvalidArgumentException $e) {
    $loi = $e->getMessage();

} catch (Throwable $e) {
    error_log($e->getMessage());
    $loi = 'Không thể thực hiện thao tác. Vui lòng thử lại.';
}

try {
    if (in_array($mode, ['view', 'edit', 'delete'], true)) {
        $chiTiet = $hangHoa->layThongTinHangHoa($maHang);

        if (!$chiTiet) {
            $mode = 'list';
            $loi = 'Không tìm thấy hàng hóa.';
        } else {
            $danhSachBienThe = $hangHoa->layBienThe($maHang);
            $danhSachTonKho = $hangHoa->layTonKho($maHang);

            if ($mode === 'edit' &&
                $_SERVER['REQUEST_METHOD'] !== 'POST') {
                $form = array_merge(
                    $form,
                    $hangHoa->chuanHoaDuLieu($chiTiet)
                );

                $form['trangThai'] =
                    in_array(
                        $form['trangThai'],
                        ['NGUNG_HOAT_DONG', 'Ngừng hoạt động'],
                        true
                    )
                    ? 'NGUNG_HOAT_DONG'
                    : 'HOAT_DONG';
            }

            if ($mode === 'delete' &&
                !$hangHoa->kiemTraDieuKienXoa($maHang)) {
                $mode = 'view';
                $loi = 'Không thể xóa hàng hóa đang được sử dụng hoặc còn số lượng tồn.';
            }
        }
    }

    if ($mode === 'list') {
        $danhSach = $hangHoa->layDanhSachHangHoa(
            $tuKhoa,
            $maDanhMuc,
            $maKho
        );
    }

} catch (Throwable $e) {
    error_log($e->getMessage());
    $loi = 'Không thể tải thông tin hàng hóa. Vui lòng thử lại.';
    $mode = 'list';
}

renderHeader(
    $tieuDe,
    $userName,
    $roleConfig['roleName'],
    $menuConfig['baseUrl']
);

renderSidebar(
    $roleConfig['items'],
    'quan-ly-hang-hoa',
    $roleConfig['roleName'],
    $menuConfig['bottomItems'] ?? []
);
?>

<link rel="stylesheet"
      href="<?= hhEscape($baseUrl . '/assets/css/quan-ly-hang-hoa.css?v=1') ?>">

<main class="app-main">
    <div class="hh-page">
        <div class="hh-page-header">
            <h1><?= hhEscape($tieuDe) ?></h1>

            <a class="hh-button"
               href="<?= hhEscape($baseUrl . '/index.php') ?>">
                Quay về trang chủ
            </a>
        </div>
        <p class="hh-muted">
            Theo dõi thông tin hàng hóa, biến thể và số lượng tồn kho.
        </p>

        <?php if ($loi !== ''): ?>
            <div class="hh-error" role="alert">
                <?= hhEscape($loi) ?>
            </div>
        <?php endif; ?>

        <?php if ($thongBao !== ''): ?>
            <div class="hh-success" role="status">
                <?= hhEscape($thongBao) ?>
            </div>
        <?php endif; ?>

        <?php if ($mode === 'list'): ?>
            <section class="hh-card">
                <div class="hh-toolbar">
                    <h2>Danh sách hàng hóa</h2>

                    <?php if ($coQuyenQuanLy): ?>
                        <a class="hh-button hh-primary"
                           href="<?= hhEscape($pageUrl) ?>?mode=add">
                            + Thêm hàng hóa
                        </a>
                    <?php endif; ?>
                </div>

                <form method="GET" class="hh-filters">
                    <input type="search"
                           name="tuKhoa"
                           value="<?= hhEscape($tuKhoa) ?>"
                           placeholder="Nhập mã hoặc tên hàng hóa">

                    <select name="maDanhMuc">
                        <option value="">Tất cả danh mục</option>

                        <?php foreach ($danhSachDanhMuc as $dm): ?>
                            <option
                                value="<?= hhEscape($dm['maDanhMuc']) ?>"
                                <?= $maDanhMuc === $dm['maDanhMuc']
                                    ? 'selected' : '' ?>>
                                <?= hhEscape($dm['tenDanhMuc']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="maKho">
                        <option value=""><?= $coQuyenQuanLy ? 'Tất cả kho' : 'Kho phụ trách' ?></option>

                        <?php foreach ($danhSachKho as $kho): ?>
                            <option
                                value="<?= hhEscape($kho['MaKho']) ?>"
                                <?= $maKho === $kho['MaKho']
                                    ? 'selected' : '' ?>>
                                <?= hhEscape($kho['TenKho']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="hh-button hh-primary">
                        Tìm kiếm
                    </button>

                    <a class="hh-button"
                       href="<?= hhEscape($pageUrl) ?>">
                        Đặt lại
                    </a>
                </form>

                <div class="hh-scroll">
                    <?php $phanTrang = phanTrang($danhSach, $_GET['page'] ?? null); ?>
                    <table class="hh-table">
                        <thead>
                            <tr>
                                <th>Mã hàng</th>
                                <th>Tên hàng hóa</th>
                                <th>Danh mục</th>
                                <th>Đơn vị tính</th>
                                <th>Tổng tồn</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($phanTrang['duLieu'] as $item): ?>
                                <?php
                                $ma = rawurlencode($item['MaHang']);
                                ?>
                                <tr>
                                    <td><?= hhEscape($item['MaHang']) ?></td>
                                    <td><?= hhEscape($item['TenHang']) ?></td>
                                    <td><?= hhEscape($item['tenDanhMuc']) ?></td>
                                    <td><?= hhEscape($item['DonViTinh']) ?></td>
                                    <td><?= hhEscape($item['soLuongTon']) ?></td>
                                    <td>
                                        <?= hhEscape(
                                            hhTrangThai($item['trangThai'])
                                        ) ?>
                                    </td>
                                    <td class="hh-actions">
                                        <a class="hh-button hh-edit"
                                           href="<?= hhEscape($pageUrl) ?>?mode=view&ma=<?= $ma ?>">
                                            Xem
                                        </a>

                                        <?php if ($coQuyenQuanLy): ?>
                                            <a class="hh-button hh-danger"
                                               href="<?= hhEscape($pageUrl) ?>?mode=delete&ma=<?= $ma ?>">
                                                Xóa
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($danhSach)): ?>
                                <tr>
                                    <td colspan="7">
                                        Không tìm thấy hàng hóa phù hợp.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php hienThiPhanTrang($phanTrang, $_GET); ?>
            </section>

        <?php elseif ($mode === 'view' && $chiTiet): ?>
            <section class="hh-card">
                <div class="hh-toolbar">
                    <h2>Chi tiết hàng hóa</h2>

                    <?php if ($coQuyenQuanLy): ?>
                        <a class="hh-button hh-primary"
                           href="<?= hhEscape($pageUrl) ?>?mode=edit&ma=<?= rawurlencode($maHang) ?>">
                            Chỉnh sửa
                        </a>
                    <?php endif; ?>
                </div>

                <?php
                $thongTin = [
                    'Mã hàng hóa' => $chiTiet['MaHang'],
                    'Tên hàng hóa' => $chiTiet['TenHang'],
                    'Danh mục' => $chiTiet['tenDanhMuc'],
                    'Đơn vị tính' => $chiTiet['DonViTinh'],
                    'Quy cách' => $chiTiet['QuyCach'],
                    'Kiểu dáng' => $chiTiet['kieuDang'],
                    'Trạng thái' => hhTrangThai($chiTiet['trangThai']),
                    'Mô tả' => $chiTiet['moTa']
                ];
                ?>

                <dl class="hh-details">
                    <?php foreach ($thongTin as $nhan => $giaTri): ?>
                        <div class="hh-detail">
                            <dt><?= hhEscape($nhan) ?></dt>
                            <dd>
                                <?= hhEscape(
                                    $giaTri === null || $giaTri === ''
                                        ? 'Chưa cập nhật' : $giaTri
                                ) ?>
                            </dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </section>

            <section class="hh-card">
                <h2>Thông tin biến thể</h2>

                <div class="hh-scroll">
                    <?php $phanTrangBienThe = phanTrang($danhSachBienThe, $_GET['pageBienThe'] ?? null); ?>
                    <table class="hh-table">
                        <thead>
                            <tr>
                                <th>Mã biến thể</th>
                                <th>Màu sắc</th>
                                <th>Size / Kích thước</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($phanTrangBienThe['duLieu'] as $bt): ?>
                                <tr>
                                    <td><?= hhEscape($bt['maBienThe']) ?></td>
                                    <td><?= hhEscape($bt['mauSac']) ?></td>
                                    <td><?= hhEscape($bt['kichThuoc']) ?></td>
                                    <td><?= hhEscape(hhTrangThai($bt['trangThai'])) ?></td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($danhSachBienThe)): ?>
                                <tr>
                                    <td colspan="4">Chưa có biến thể.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php hienThiPhanTrang($phanTrangBienThe, $_GET, 'pageBienThe'); ?>

                <?php if ($coQuyenQuanLy): ?>
                    <?php foreach ($danhSachBienThe as $bt): ?>
                        <details class="hh-variant">
                            <summary>
                                Sửa biến thể <?= hhEscape($bt['maBienThe']) ?>
                            </summary>

                            <form method="POST"
                                  class="hh-form"
                                  action="<?= hhEscape($pageUrl) ?>?mode=view&ma=<?= rawurlencode($maHang) ?>">

                                <input type="hidden" name="hanhDong"
                                       value="suaBienThe">

                                <input type="hidden" name="csrf_token"
                                       value="<?= hhEscape($_SESSION['csrf_token']) ?>">

                                <input type="hidden" name="maHang"
                                       value="<?= hhEscape($maHang) ?>">

                                <input type="hidden" name="maBienThe"
                                       value="<?= hhEscape($bt['maBienThe']) ?>">

                                <div class="hh-grid">
                                    <div class="hh-field">
                                        <label>Màu sắc</label>
                                        <input type="text" name="mauSac"
                                               maxlength="50"
                                               value="<?= hhEscape($bt['mauSac']) ?>">
                                    </div>

                                    <div class="hh-field">
                                        <label>Size / Kích thước</label>
                                        <input type="text" name="kichThuoc"
                                               maxlength="50"
                                               value="<?= hhEscape($bt['kichThuoc']) ?>">
                                    </div>
                                </div>

                                <button type="submit"
                                        class="hh-button hh-primary">
                                    Lưu biến thể
                                </button>
                            </form>
                        </details>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>

            <section class="hh-card">
                <h2>Thông tin tồn kho</h2>

                <div class="hh-scroll">
                    <?php $phanTrangTonKho = phanTrang($danhSachTonKho, $_GET['pageTonKho'] ?? null); ?>
                    <table class="hh-table">
                        <thead>
                            <tr>
                                <th>Kho lưu trữ</th>
                                <th>Mã biến thể</th>
                                <th>Màu sắc</th>
                                <th>Kích thước</th>
                                <th>Số lượng tồn</th>
                                <th>Số lượng giữ chỗ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($phanTrangTonKho['duLieu'] as $ton): ?>
                                <tr>
                                    <td><?= hhEscape($ton['TenKho']) ?></td>
                                    <td><?= hhEscape($ton['maBienThe']) ?></td>
                                    <td><?= hhEscape($ton['mauSac']) ?></td>
                                    <td><?= hhEscape($ton['kichThuoc']) ?></td>
                                    <td><?= hhEscape($ton['soLuongTon']) ?></td>
                                    <td><?= hhEscape($ton['soLuongGiuCho']) ?></td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($danhSachTonKho)): ?>
                                <tr>
                                    <td colspan="6">Chưa phát sinh tồn kho.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php hienThiPhanTrang($phanTrangTonKho, $_GET, 'pageTonKho'); ?>

                <div class="hh-form-actions">
                    <a class="hh-button"
                       href="<?= hhEscape($pageUrl) ?>">
                        Quay lại
                    </a>
                </div>
            </section>

        <?php elseif (in_array($mode, ['add', 'edit'], true)
                      && $coQuyenQuanLy): ?>

            <section class="hh-card">
                <h2>
                    <?= $mode === 'add'
                        ? 'Thêm hàng hóa'
                        : 'Chỉnh sửa thông tin hàng hóa' ?>
                </h2>

                <form method="POST"
                      id="hanghoa-form"
                      class="hh-form"
                      action="<?= hhEscape($pageUrl) ?>">

                    <input type="hidden" name="hanhDong"
                           value="<?= $mode === 'add' ? 'them' : 'sua' ?>">

                    <input type="hidden" name="csrf_token"
                           value="<?= hhEscape($_SESSION['csrf_token']) ?>">

                    <input type="hidden" name="maHang"
                           value="<?= hhEscape($maHang) ?>">

                    <div class="hh-grid">
                        <div class="hh-field">
                            <label>Mã hàng hóa</label>
                            <input type="text"
                                   value="<?= $mode === 'add'
                                       ? 'Hệ thống tự động sinh'
                                       : hhEscape($maHang) ?>"
                                   readonly>
                        </div>

                        <div class="hh-field">
                            <label for="TenHang">Tên hàng hóa *</label>
                            <input type="text" id="TenHang"
                                   name="TenHang" maxlength="150"
                                   value="<?= hhEscape($form['TenHang']) ?>"
                                   required>
                        </div>

                        <div class="hh-field">
                            <label for="maDanhMuc">Danh mục *</label>
                            <select name="maDanhMuc"
                                    id="maDanhMuc" required>
                                <option value="">-- Chọn danh mục --</option>

                                <?php foreach ($danhSachDanhMuc as $dm): ?>
                                    <option
                                        value="<?= hhEscape($dm['maDanhMuc']) ?>"
                                        <?= $form['maDanhMuc'] === $dm['maDanhMuc']
                                            ? 'selected' : '' ?>>
                                        <?= hhEscape($dm['tenDanhMuc']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="hh-field">
                            <label for="DonViTinh">Đơn vị tính *</label>
                            <input type="text" id="DonViTinh"
                                   name="DonViTinh" maxlength="20"
                                   value="<?= hhEscape($form['DonViTinh']) ?>"
                                   placeholder="Cái, mét, cuộn, kg..."
                                   required>
                        </div>

                        <div class="hh-field">
                            <label for="QuyCach">Quy cách</label>
                            <input type="text" id="QuyCach"
                                   name="QuyCach" maxlength="200"
                                   value="<?= hhEscape($form['QuyCach']) ?>">
                        </div>

                        <div class="hh-field">
                            <label for="kieuDang">Kiểu dáng</label>
                            <input type="text" id="kieuDang"
                                   name="kieuDang" maxlength="100"
                                   value="<?= hhEscape($form['kieuDang']) ?>">
                        </div>

                        <?php if ($mode === 'add'): ?>
                            <div class="hh-field">
                                <label for="mauSac">Màu sắc</label>
                                <input type="text" id="mauSac"
                                       name="mauSac" maxlength="50"
                                       value="<?= hhEscape($form['mauSac']) ?>">
                            </div>

                            <div class="hh-field">
                                <label for="kichThuoc">Size / Kích thước</label>
                                <input type="text" id="kichThuoc"
                                       name="kichThuoc" maxlength="50"
                                       value="<?= hhEscape($form['kichThuoc']) ?>">
                            </div>
                        <?php endif; ?>

                        <div class="hh-field">
                            <label for="trangThai">Trạng thái *</label>
                            <select id="trangThai" name="trangThai" required>
                                <option value="HOAT_DONG"
                                    <?= $form['trangThai'] === 'HOAT_DONG'
                                        ? 'selected' : '' ?>>
                                    Hoạt động
                                </option>

                                <option value="NGUNG_HOAT_DONG"
                                    <?= $form['trangThai'] === 'NGUNG_HOAT_DONG'
                                        ? 'selected' : '' ?>>
                                    Ngừng hoạt động
                                </option>
                            </select>
                        </div>

                        <div class="hh-field hh-full">
                            <label for="moTa">Mô tả</label>
                            <textarea id="moTa" name="moTa"
                                      maxlength="500"
                                      rows="4"><?= hhEscape($form['moTa']) ?></textarea>
                        </div>
                    </div>

                    <div class="hh-form-actions">
                        <button type="submit"
                                id="hanghoa-save"
                                class="hh-button hh-primary">
                            Lưu
                        </button>

                        <a id="hanghoa-cancel"
                           class="hh-button"
                           href="<?= hhEscape(
                               $mode === 'edit'
                                   ? $pageUrl . '?mode=view&ma='
                                       . rawurlencode($maHang)
                                   : $pageUrl
                           ) ?>">
                            Hủy
                        </a>
                    </div>
                </form>
            </section>

        <?php elseif ($mode === 'delete' && $chiTiet && $coQuyenQuanLy): ?>
            <section class="hh-card">
                <h2>Xác nhận xóa hàng hóa</h2>

                <p>Bạn có chắc chắn muốn xóa hàng hóa sau không?</p>

                <dl class="hh-details">
                    <div class="hh-detail">
                        <dt>Mã hàng hóa</dt>
                        <dd><?= hhEscape($chiTiet['MaHang']) ?></dd>
                    </div>

                    <div class="hh-detail">
                        <dt>Tên hàng hóa</dt>
                        <dd><?= hhEscape($chiTiet['TenHang']) ?></dd>
                    </div>
                </dl>

                <p class="hh-muted">
                    Thao tác xóa không thể hoàn tác.
                </p>

                <form method="POST"
                      id="hanghoa-delete-form"
                      action="<?= hhEscape($pageUrl) ?>">

                    <input type="hidden" name="hanhDong" value="xoa">

                    <input type="hidden" name="csrf_token"
                           value="<?= hhEscape($_SESSION['csrf_token']) ?>">

                    <input type="hidden" name="maHang"
                           value="<?= hhEscape($maHang) ?>">

                    <div class="hh-form-actions">
                        <button type="submit"
                                class="hh-button hh-danger">
                            Xác nhận xóa
                        </button>

                        <a class="hh-button"
                           href="<?= hhEscape($pageUrl) ?>">
                            Hủy
                        </a>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    </div>
</main>

<script src="<?= hhEscape($baseUrl . '/assets/js/quan-ly-hang-hoa.js?v=1') ?>"></script>

<?php renderFooter(); ?>
