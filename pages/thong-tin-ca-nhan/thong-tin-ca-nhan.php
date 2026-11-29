<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../../class/common/connect.php';

require_once __DIR__
    . '/../../class/nguyenTuanKiet/quanLyThongTinCaNhan/ThongTinCaNhan.php';

require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';

$menuConfig = require __DIR__
    . '/../../class/common/menuconfig.php';

// Kiểm tra phiên đăng nhập.
if (empty($_SESSION['daDangNhap']) || empty($_SESSION['maNguoiDung'])) {
    header('Location: ../../index.php');
    exit();
}

$thoiGianHoatDong = $_SESSION['thoiGianHoatDong']
    ?? $_SESSION['thoiGianDangNhap'] ?? 0;

if (time() - $thoiGianHoatDong >= 1800) {
    $_SESSION = [];
    session_regenerate_id(true);
    header('Location: ../../index.php?phienHetHan=1');
    exit();
}

$_SESSION['thoiGianHoatDong'] = time();
$maNguoiDung = (string) $_SESSION['maNguoiDung'];
$baseUrl = rtrim($menuConfig['baseUrl'], '/');

$pageUrl = $baseUrl
    . '/pages/thong-tin-ca-nhan/thong-tin-ca-nhan.php';

$viewUrl = $pageUrl . '?mode=view';
$editUrl = $pageUrl . '?mode=edit';

function caNhanEscape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

$mode = $_GET['mode'] ?? 'view';

if (
    !is_string($mode) ||
    !in_array($mode, ['home', 'view', 'edit'], true)
) {
    $mode = 'home';
}

if ($isPost) {
    $mode = 'edit';
}

$quanLyCaNhan = new ThongTinCaNhan($conn);

// Lấy thông tin qua class.
try {
    $nguoiDung = $quanLyCaNhan->layThongTin($maNguoiDung);

    if (!$nguoiDung || !$quanLyCaNhan->taiKhoanHoatDong($nguoiDung)
        || $nguoiDung['VaiTro'] !== ($_SESSION['vaiTro'] ?? '')) {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: ../../index.php');
        exit();
    }

    $_SESSION['hoTen'] = $nguoiDung['HoTen'];
} catch (Throwable $e) {
    error_log((string)$e);

    http_response_code(500);
    exit('Không thể tải thông tin cá nhân.');
}

$form = $quanLyCaNhan->chuanHoaDuLieu($nguoiDung);
$loi = [];

$thongBao = $_SESSION['thong_bao_ca_nhan'] ?? '';
unset($_SESSION['thong_bao_ca_nhan']);

if (
    empty($_SESSION['csrf_ca_nhan']) ||
    !is_string($_SESSION['csrf_ca_nhan'])
) {
    $_SESSION['csrf_ca_nhan'] = bin2hex(random_bytes(32));
}

// Xử lý cập nhật.
if ($isPost) {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_ca_nhan'], $token)
    ) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
    }

    // Vai trò và bộ phận gửi thêm từ trình duyệt cũng bị bỏ qua.
    $form = $quanLyCaNhan->chuanHoaDuLieu($_POST);
    $loi = $quanLyCaNhan->kiemTraDuLieu($form);

    if (!$loi) {
        try {
            $quanLyCaNhan->capNhat($maNguoiDung, $form);
            $nguoiDungMoi = $quanLyCaNhan->layThongTin($maNguoiDung);

            if (!$nguoiDungMoi || !$quanLyCaNhan->taiKhoanHoatDong($nguoiDungMoi)
                || $nguoiDungMoi['VaiTro'] !== ($_SESSION['vaiTro'] ?? '')) {
                $_SESSION = [];
                session_regenerate_id(true);
                header('Location: ../../index.php');
                exit();
            }

            $_SESSION['hoTen'] = $nguoiDungMoi['HoTen'];

            $_SESSION['thong_bao_ca_nhan'] =
                'Cập nhật thông tin cá nhân thành công.';

            $_SESSION['csrf_ca_nhan'] =
                bin2hex(random_bytes(32));

            header('Location: ' . $viewUrl, true, 303);
            exit;
        } catch (mysqli_sql_exception $e) {
            error_log((string) $e);

            $loi['Chung'] = $e->getCode() === 1062
                ? 'Thông tin cập nhật trùng với dữ liệu đã được sử dụng.'
                : 'Không thể lưu thông tin. Vui lòng thử lại sau.';
        }
    }
}

// Vai trò lấy từ database, không lấy từ form.
$roleCode = (string) ($nguoiDung['VaiTro'] ?? '');

$roleConfig = $menuConfig['roles'][$roleCode] ?? [
    'roleName' => $roleCode,
    'items' => [],
];

$roleName = (string) $roleConfig['roleName'];

$tieuDe = [
    'home' => 'Trang chủ',
    'view' => 'Thông tin cá nhân',
    'edit' => 'Chỉnh sửa thông tin cá nhân',
][$mode];

renderHeader(
    $tieuDe,
    (string) $nguoiDung['HoTen'],
    $roleName,
    $baseUrl
);

renderSidebar(
    $roleConfig['items'] ?? [],
    'thong-tin-ca-nhan',
    $roleName,
    $menuConfig['bottomItems'] ?? []
);
?>

<link
    rel="stylesheet"
    href="<?= caNhanEscape(
        $baseUrl . '/assets/css/thong-tin-ca-nhan.css?v=3'
    ) ?>"
>

<script
    src="<?= caNhanEscape(
        $baseUrl . '/assets/js/thong-tin-ca-nhan.js?v=3'
    ) ?>"
    defer
></script>

<main class="app-main">
        <section class="personal-card" aria-labelledby="personal-title">
            <h1 id="personal-title">
                <?= caNhanEscape($tieuDe) ?>
            </h1>

            <?php if ($thongBao !== ''): ?>
                <p class="personal-success" role="status">
                    <?= caNhanEscape($thongBao) ?>
                </p>
            <?php endif; ?>

            <?php if ($mode === 'home'): ?>

                <!-- TRANG CHỦ -->
                <p class="personal-description">
                    Quản lý hồ sơ và cập nhật thông tin cá nhân của bạn.
                </p>

                <div class="personal-welcome">
                    <div
                        class="personal-welcome-icon"
                        aria-hidden="true"
                    >
                        ○
                    </div>

                    <h2>
                        Xin chào,
                        <?= caNhanEscape($nguoiDung['HoTen']) ?>!
                    </h2>

                    <p>
                        Xem thông tin tài khoản, kiểm tra thông tin
                        liên hệ và cập nhật hồ sơ của bạn tại đây.
                    </p>

                    <div class="personal-actions">
                        <a
                            class="personal-button"
                            href="<?= caNhanEscape($viewUrl) ?>"
                        >
                            Xem thông tin cá nhân →
                        </a>
                    </div>
                </div>

            <?php elseif ($mode === 'view'): ?>

                <!-- XEM THÔNG TIN -->
                <p class="personal-description">
                    Thông tin tài khoản và hồ sơ hiện tại của bạn.
                </p>

                <?php
                $thongTin = [
                    'Mã người dùng' => $nguoiDung['MaNguoiDung'],
                    'Tên đăng nhập' => $nguoiDung['tenDangNhap'],
                    'Họ và tên' => $nguoiDung['HoTen'],
                    'Email' => $nguoiDung['Email'],
                    'Ngày sinh' => $quanLyCaNhan->dinhDangNgay(
                        $nguoiDung['NgaySinh']
                    ),
                    'Số điện thoại' => $nguoiDung['SoDienThoai'],
                    'Vai trò' => $roleName,
                    'Bộ phận' => $nguoiDung['BoPhan'],
                ];
                ?>

                <dl class="personal-details">
                    <?php foreach ($thongTin as $nhan => $giaTri): ?>
                        <div class="personal-detail">
                            <dt><?= caNhanEscape($nhan) ?></dt>

                            <dd>
                                <?= caNhanEscape(
                                    $giaTri === null || $giaTri === ''
                                        ? 'Chưa cập nhật'
                                        : $giaTri
                                ) ?>
                            </dd>
                        </div>
                    <?php endforeach; ?>
                </dl>

                <div class="personal-actions">
                    <a
                        class="personal-button"
                        href="<?= caNhanEscape($editUrl) ?>"
                    >
                        Chỉnh sửa thông tin
                    </a>

                    <a
                        class="personal-cancel"
                        href="<?= caNhanEscape($baseUrl . '/index.php') ?>"
                    >
                        Về trang chủ
                    </a>
                </div>

            <?php else: ?>

                <!-- CHỈNH SỬA THÔNG TIN -->
                <?php if (isset($loi['Chung'])): ?>
                    <p class="personal-error" role="alert">
                        <?= caNhanEscape($loi['Chung']) ?>
                    </p>
                <?php endif; ?>

                <form
                    id="personal-form"
                    method="post"
                    action="<?= caNhanEscape($editUrl) ?>"
                >
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= caNhanEscape(
                            $_SESSION['csrf_ca_nhan']
                        ) ?>"
                    >

                    <div class="personal-field">
                        <label for="MaNguoiDung">Mã người dùng</label>

                        <input
                            id="MaNguoiDung"
                            type="text"
                            readonly
                            value="<?= caNhanEscape(
                                $nguoiDung['MaNguoiDung']
                            ) ?>"
                        >
                    </div>

                    <?php
                    $fields = [
                        'HoTen' => [
                            'label' => 'Họ và tên',
                            'type' => 'text',
                            'required' => true,
                            'maxlength' => 100,
                            'autocomplete' => 'name',
                        ],
                        'Email' => [
                            'label' => 'Email',
                            'type' => 'email',
                            'required' => true,
                            'maxlength' => 254,
                            'autocomplete' => 'email',
                        ],
                        'NgaySinh' => [
                            'label' => 'Ngày sinh',
                            'type' => 'date',
                            'required' => false,
                            'maxlength' => null,
                            'autocomplete' => 'bday',
                        ],
                        'SoDienThoai' => [
                            'label' => 'Số điện thoại',
                            'type' => 'tel',
                            'required' => false,
                            'maxlength' => 16,
                            'autocomplete' => 'tel',
                        ],
                    ];

                    $homNay = new DateTimeImmutable(
                        'today',
                        new DateTimeZone('Asia/Ho_Chi_Minh')
                    );
                    ?>

                    <?php foreach ($fields as $name => $field): ?>
                        <div class="personal-field">
                            <label for="<?= caNhanEscape($name) ?>">
                                <?= caNhanEscape($field['label']) ?>
                                <?= $field['required'] ? ' *' : '' ?>
                            </label>

                            <input
                                id="<?= caNhanEscape($name) ?>"
                                name="<?= caNhanEscape($name) ?>"
                                type="<?= caNhanEscape($field['type']) ?>"
                                value="<?= caNhanEscape($form[$name]) ?>"
                                autocomplete="<?= caNhanEscape(
                                    $field['autocomplete']
                                ) ?>"
                                <?= $field['required'] ? 'required' : '' ?>

                                <?php if ($field['maxlength'] !== null): ?>
                                    maxlength="<?= (int) $field['maxlength'] ?>"
                                <?php endif; ?>

                                <?php if ($name === 'NgaySinh'): ?>
                                    min="1000-01-01"
                                    max="<?= caNhanEscape(
                                        $homNay->format('Y-m-d')
                                    ) ?>"
                                <?php endif; ?>

                                <?php if (isset($loi[$name])): ?>
                                    aria-invalid="true"
                                    aria-describedby="<?= caNhanEscape($name) ?>-error"
                                <?php endif; ?>
                            >

                            <?php if (isset($loi[$name])): ?>
                                <p
                                    class="personal-error"
                                    id="<?= caNhanEscape($name) ?>-error"
                                    role="alert"
                                >
                                    <?= caNhanEscape($loi[$name]) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <div class="personal-field">
                        <label for="VaiTro">Vai trò</label>

                        <input
                            id="VaiTro"
                            type="text"
                            readonly
                            value="<?= caNhanEscape($roleName) ?>"
                        >
                    </div>

                    <div class="personal-field">
                        <label for="BoPhan">Bộ phận</label>

                        <input
                            id="BoPhan"
                            type="text"
                            readonly
                            value="<?= caNhanEscape(
                                $nguoiDung['BoPhan']
                            ) ?>"
                        >
                    </div>

                    <div class="personal-actions">
                        <button
                            id="personal-save"
                            class="personal-button"
                            type="submit"
                        >
                            Lưu thay đổi
                        </button>

                        <a
                            id="personal-cancel"
                            class="personal-cancel"
                            href="<?= caNhanEscape($viewUrl) ?>"
                        >
                            Hủy
                        </a>
                    </div>
                </form>

            <?php endif; ?>
        </section>
</main>

<?php renderFooter(); ?>
