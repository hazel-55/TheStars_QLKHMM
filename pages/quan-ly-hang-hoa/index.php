<?php
declare(strict_types=1);

require_once __DIR__ . '/../../class/common/pagination.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../class/common/connect.php';
require_once __DIR__ . '/../../class/nguyenTuanKiet/quanLyHangHoa/HangHoa.php';
require_once __DIR__ . '/../../class/nguyenTuanKiet/quanLyDanhMuc/DanhMuc.php';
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
$cacLoaiHang = [];
$loaiHangDaChon = '';
$cacKhoDaChon = [];
$loaiHangTheoKho = [];
$danhSachBienThe = [];
$danhSachTonKho = [];
$chiTiet = null;
$cacBienTheMoi = [];
$viTriTheoKho = [];
$khoTheoViTri = [];

$form = [
    'TenHang' => '',
    'maDanhMuc' => '',
    'DonViTinh' => '',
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

    if ($coQuyenQuanLy && ($mode === 'add' || ($_POST['hanhDong'] ?? '') === 'them')) {
        $cacLoaiHang = (new DanhMuc($conn))->layDanhSachLoaiHang();
        foreach ($hangHoa->layDanhSachViTriKho() as $viTriKho) {
            $viTriTheoKho[$viTriKho['maKho']][] = $viTriKho;
            $khoTheoViTri[$viTriKho['maViTri']] = $viTriKho['maKho'];
        }
        $maLoaiTheoTen = array_column($cacLoaiHang, 'id_loaihang', 'tenloaihang');
        $tenLoaiKhoCu = [
            'Nguyen lieu' => 'Nguyên liệu',
            'Phu lieu' => 'Nguyên liệu',
            'Thanh pham' => 'Thành phẩm',
        ];
        foreach ($danhSachKho as $kho) {
            $tenLoai = $tenLoaiKhoCu[$kho['LoaiKho']] ?? $kho['LoaiKho'];
            $loaiHangTheoKho[$kho['MaKho']] = (string) ($maLoaiTheoTen[$tenLoai] ?? '');
        }
    }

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
            $bienTheTuForm = $_POST['bienThe'] ?? [];
            if (!is_array($bienTheTuForm)) {
                throw new InvalidArgumentException('Thông tin biến thể không hợp lệ.');
            }
            $bienTheHopLe = [];
            foreach ($bienTheTuForm as $bienThe) {
                if (!is_array($bienThe) || !is_string($bienThe['mauSac'] ?? null)
                    || !is_string($bienThe['kichThuoc'] ?? null)) {
                    throw new InvalidArgumentException('Thông tin biến thể không hợp lệ.');
                }
                $cacViTri = $bienThe['maViTri'] ?? [];
                if (!is_array($cacViTri) || count(array_filter($cacViTri, 'is_string')) !== count($cacViTri)) {
                    throw new InvalidArgumentException('Vị trí lưu trữ của biến thể không hợp lệ.');
                }
                $bienTheHopLe[] = [
                    'mauSac' => hhLayDuLieu($bienThe, 'mauSac'),
                    'kichThuoc' => hhLayDuLieu($bienThe, 'kichThuoc'),
                    'maViTri' => array_unique(array_filter($cacViTri, static fn ($ma) => $ma !== '')),
                ];
            }
            $cacBienTheMoi = $bienTheHopLe;
            $loaiHangDaChon = hhLayDuLieu($_POST, 'loaiHang');
            $khoTuForm = $_POST['maKhoLuuTru'] ?? [];
            if (is_array($khoTuForm)) {
                $cacKhoDaChon = array_unique(array_filter($khoTuForm, 'is_string'));
            }

            if (!isset($_SESSION['maHangChoThem'][$maHang])
                || !preg_match('/^HH[0-9]+$/D', $maHang)) {
                throw new InvalidArgumentException(
                    'Mã hàng hóa không còn hợp lệ. Vui lòng lưu lại với mã mới.'
                );
            }

            $loaiHangTheoDanhMuc = array_column($danhSachDanhMuc, 'maloaihang', 'maDanhMuc');
            if ($loaiHangDaChon === ''
                || !in_array($loaiHangDaChon, array_map('strval', array_column($cacLoaiHang, 'id_loaihang')), true)
                || (string) ($loaiHangTheoDanhMuc[$form['maDanhMuc']] ?? '') !== $loaiHangDaChon) {
                throw new InvalidArgumentException('Vui lòng chọn danh mục đúng với loại hàng hóa.');
            }

            if (!is_array($khoTuForm) || count(array_filter($khoTuForm, 'is_string')) !== count($khoTuForm)) {
                throw new InvalidArgumentException('Danh sách kho lưu trữ không hợp lệ.');
            }
            foreach ($cacKhoDaChon as $maKhoLuuTru) {
                if (($loaiHangTheoKho[$maKhoLuuTru] ?? '') !== $loaiHangDaChon) {
                    throw new InvalidArgumentException('Vui lòng chọn kho lưu trữ đúng với loại hàng hóa.');
                }
            }
            foreach ($cacBienTheMoi as $bienThe) {
                foreach ($bienThe['maViTri'] as $maViTri) {
                    if (!in_array($khoTheoViTri[$maViTri] ?? null, $cacKhoDaChon, true)) {
                        throw new InvalidArgumentException('Vị trí của biến thể phải thuộc kho lưu trữ đã chọn.');
                    }
                }
            }

            try {
                $hangHoa->themHangHoa($form, $maHang, $cacKhoDaChon, $cacBienTheMoi);
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() !== 1062 || !$hangHoa->layThongTinHangHoa($maHang)) {
                    throw $e;
                }

                unset($_SESSION['maHangChoThem'][$maHang]);
                throw new InvalidArgumentException(
                    'Mã hàng hóa vừa được sử dụng. Hệ thống đã cấp mã mới, vui lòng bấm Lưu lại.'
                );
            }
            unset($_SESSION['maHangChoThem'][$maHang]);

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
            foreach ($hangHoa->layTonKho($maHang) as $tonKho) {
                $danhSachTonKho[$tonKho['maBienThe']][] = $tonKho;
            }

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

if ($mode === 'add' && (!isset($_SESSION['maHangChoThem'][$maHang])
    || !preg_match('/^HH[0-9]+$/D', $maHang))) {
    $maHang = $hangHoa->taoMaHangHoa();
    $_SESSION['maHangChoThem'][$maHang] = true;
    $_SESSION['maHangChoThem'] = array_slice($_SESSION['maHangChoThem'], -20, null, true);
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
      href="<?= hhEscape($baseUrl . '/assets/css/quan-ly-hang-hoa.css?v=3') ?>">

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
                        <div class="hh-toolbar-actions">
                            <a class="hh-button hh-primary"
                               href="<?= hhEscape($pageUrl) ?>?mode=add">
                                + Thêm hàng hóa
                            </a>
                            <a class="hh-button" href="../dat-hang/index.php">
                                Danh sách đơn đặt hàng
                            </a>
                        </div>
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
                    'Loại hàng hóa' => $chiTiet['tenLoaiHang'],
                    'Đơn vị tính' => $chiTiet['DonViTinh'],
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
                <h2>Biến thể và tồn kho</h2>

                <div class="hh-scroll">
                    <?php $phanTrangBienThe = phanTrang($danhSachBienThe, $_GET['pageBienThe'] ?? null); ?>
                    <table class="hh-table">
                        <thead>
                            <tr>
                                <th>Mã biến thể</th>
                                <th>Màu sắc</th>
                                <th>Size / Kích thước</th>
                                <th>Trạng thái</th>
                                <th>Kho lưu trữ</th>
                                <th>Vị trí</th>
                                <th>Số lượng tồn</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($phanTrangBienThe['duLieu'] as $bt): ?>
                                <?php
                                $tonTheoKho = $danhSachTonKho[$bt['maBienThe']] ?? [null];
                                $soDong = count($tonTheoKho);
                                ?>
                                <?php foreach ($tonTheoKho as $viTri => $ton): ?>
                                    <tr>
                                        <?php if ($viTri === 0): ?>
                                            <td rowspan="<?= $soDong ?>"><?= hhEscape($bt['maBienThe']) ?></td>
                                            <td rowspan="<?= $soDong ?>"><?= hhEscape($bt['mauSac']) ?></td>
                                            <td rowspan="<?= $soDong ?>"><?= hhEscape($bt['kichThuoc']) ?></td>
                                            <td rowspan="<?= $soDong ?>"><?= hhEscape(hhTrangThai($bt['trangThai'])) ?></td>
                                        <?php endif; ?>
                                        <?php if ($ton === null): ?>
                                            <td colspan="3">Chưa phát sinh tồn kho.</td>
                                        <?php else: ?>
                                            <td><?= hhEscape($ton['TenKho']) ?></td>
                                            <td><?= hhEscape($ton['viTriLuuTru'] ?? 'Chưa có vị trí') ?></td>
                                            <td><?= hhEscape($ton['soLuongTon']) ?></td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>

                            <?php if (empty($danhSachBienThe)): ?>
                                <tr>
                                    <td colspan="7">Chưa có biến thể.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php hienThiPhanTrang($phanTrangBienThe, $_GET, 'pageBienThe'); ?>

                <?php if ($coQuyenQuanLy): ?>
                    <?php foreach ($phanTrangBienThe['duLieu'] as $bt): ?>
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

                    <?php if ($mode === 'add'): ?>
                        <h3>Thông tin chung</h3>
                    <?php endif; ?>
                    <div class="hh-grid">
                        <div class="hh-field">
                            <label for="maHangHienThi">Mã hàng hóa</label>
                            <input type="text" id="maHangHienThi"
                                   value="<?= hhEscape($maHang) ?>"
                                   readonly>
                        </div>

                        <div class="hh-field">
                            <label for="TenHang">Tên hàng hóa *</label>
                            <input type="text" id="TenHang"
                                   name="TenHang" maxlength="150"
                                   value="<?= hhEscape($form['TenHang']) ?>"
                                   required>
                        </div>

                        <?php if ($mode === 'add'): ?>
                            <div class="hh-field">
                                <label for="loaiHang">Loại hàng hóa *</label>
                                <select id="loaiHang" name="loaiHang" required>
                                    <option value="">-- Chọn loại hàng hóa --</option>
                                    <?php foreach ($cacLoaiHang as $loaiHang): ?>
                                        <option value="<?= hhEscape($loaiHang['id_loaihang']) ?>"
                                            <?= $loaiHangDaChon === (string) $loaiHang['id_loaihang'] ? 'selected' : '' ?>>
                                            <?= hhEscape($loaiHang['tenloaihang']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="hh-field">
                            <label for="maDanhMuc">Danh mục *</label>
                            <select name="maDanhMuc"
                                    id="maDanhMuc" required>
                                <option value="">-- Chọn danh mục --</option>

                                <?php foreach ($danhSachDanhMuc as $dm): ?>
                                    <option
                                        value="<?= hhEscape($dm['maDanhMuc']) ?>"
                                        data-loai-hang="<?= hhEscape($dm['maloaihang']) ?>"
                                        <?= $form['maDanhMuc'] === $dm['maDanhMuc']
                                            ? 'selected' : '' ?>>
                                        <?= hhEscape($dm['tenDanhMuc']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php if ($mode === 'add'): ?>
                            <fieldset class="hh-kho-luu-tru" id="khoLuuTru">
                                <legend>Kho lưu trữ</legend>
                                <small>Các kho đã chọn được lưu cho từng biến thể khi thêm biến thể.</small>
                                <p id="thongBaoKhoLuuTru" aria-live="polite"></p>
                                <?php foreach ($danhSachKho as $kho): ?>
                                    <?php $loaiKho = $loaiHangTheoKho[$kho['MaKho']] ?? ''; ?>
                                    <?php if ($loaiKho === '') continue; ?>
                                    <label data-loai-hang="<?= hhEscape($loaiKho) ?>">
                                        <input type="checkbox" name="maKhoLuuTru[]"
                                               value="<?= hhEscape($kho['MaKho']) ?>"
                                               <?= in_array($kho['MaKho'], $cacKhoDaChon, true) ? 'checked' : '' ?>>
                                        <?= hhEscape($kho['TenKho']) ?> (<?= hhEscape($kho['MaKho']) ?>)
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                        <?php endif; ?>

                        <div class="hh-field">
                            <label for="DonViTinh">Đơn vị tính *</label>
                            <input type="text" id="DonViTinh"
                                   name="DonViTinh" maxlength="20"
                                   value="<?= hhEscape($form['DonViTinh']) ?>"
                                   placeholder="Cái, mét, cuộn, kg..."
                                   required>
                        </div>

                        <div class="hh-field">
                            <label for="kieuDang">Kiểu dáng</label>
                            <input type="text" id="kieuDang"
                                   name="kieuDang" maxlength="100"
                                   value="<?= hhEscape($form['kieuDang']) ?>">
                        </div>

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

                    <?php if ($mode === 'add'): ?>
                        <section class="hh-bien-the-moi" aria-labelledby="tieuDeBienTheMoi">
                            <h3 id="tieuDeBienTheMoi">Biến thể</h3>
                            <div id="danhSachBienTheMoi">
                                <?php foreach ([...$cacBienTheMoi, null] as $viTri => $bienThe): ?>
                                    <?php if ($bienThe === null): ?>
                                        <template id="mauBienTheMoi">
                                    <?php endif; ?>
                                    <fieldset class="hh-bien-the-row">
                                        <legend>Biến thể <?= $viTri + 1 ?></legend>
                                        <div class="hh-grid">
                                            <label class="hh-field">
                                                Màu sắc
                                                <input type="text" data-truong="mauSac" maxlength="50"
                                                       name="bienThe[<?= $viTri ?>][mauSac]"
                                                       value="<?= hhEscape($bienThe['mauSac'] ?? '') ?>">
                                            </label>
                                            <label class="hh-field">
                                                Size / Kích thước
                                                <input type="text" data-truong="kichThuoc" maxlength="50"
                                                       name="bienThe[<?= $viTri ?>][kichThuoc]"
                                                       value="<?= hhEscape($bienThe['kichThuoc'] ?? '') ?>">
                                            </label>
                                            <?php foreach ($danhSachKho as $kho): ?>
                                                <?php if (empty($viTriTheoKho[$kho['MaKho']])) continue; ?>
                                                <label class="hh-field" data-kho-vi-tri="<?= hhEscape($kho['MaKho']) ?>"
                                                       <?= in_array($kho['MaKho'], $cacKhoDaChon, true) ? '' : 'hidden' ?>>
                                                    Vị trí tại <?= hhEscape($kho['TenKho']) ?>
                                                    <select data-truong="maViTri" name="bienThe[<?= $viTri ?>][maViTri][]"
                                                            <?= in_array($kho['MaKho'], $cacKhoDaChon, true) ? '' : 'disabled' ?>>
                                                        <option value="">Chưa gán vị trí</option>
                                                        <?php foreach ($viTriTheoKho[$kho['MaKho']] as $viTriKho): ?>
                                                            <option value="<?= hhEscape($viTriKho['maViTri']) ?>"
                                                                <?= in_array($viTriKho['maViTri'], $bienThe['maViTri'] ?? [], true) ? 'selected' : '' ?>>
                                                                <?= hhEscape("Tầng {$viTriKho['tang']} · Dãy {$viTriKho['day']} · Kệ {$viTriKho['ke']} ({$viTriKho['maViTri']})") ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                        <button type="button" class="hh-button hh-xoa-bien-the">
                                            Xóa biến thể
                                        </button>
                                    </fieldset>
                                    <?php if ($bienThe === null): ?>
                                        </template>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" id="themBienTheMoi" class="hh-button">+ Thêm biến thể</button>
                        </section>
                    <?php endif; ?>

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

<script src="<?= hhEscape($baseUrl . '/assets/js/quan-ly-hang-hoa.js?v=4') ?>"></script>

<?php renderFooter(); ?>
