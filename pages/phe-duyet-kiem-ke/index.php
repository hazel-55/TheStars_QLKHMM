<?php
require_once __DIR__ . '/../../class/common/pagination.php';
require_once __DIR__ . '/../lap-phieu-kiem-ke/bootstrap.php';
require_once __DIR__ . '/../../class/tranTrungKien/pheDuyetPhieuKiemKe/clsPheDuyetPhieuKiemKe.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$maNguoiDung = (string) (
    $_SESSION['MaNguoiDung'] ?? $_SESSION['maNguoiDung'] ?? ''
);

// Bật demo riêng trên máy WAMP có file đánh dấu nằm ngoài thư mục www.
$demoWamp = kienLocal()
    && is_file(dirname(__DIR__, 4) . '/kiem-ke-bgd-demo.local');

$demoCli = kienLocal()
    && PHP_SAPI === 'cli-server'
    && getenv('KIEN_BGD_DEMO') === '1';

if ($demoWamp || ($demoCli && $maNguoiDung === '')) {
    $maNguoiDung = 'BGD001';
}

try {
    $model = new clsPheDuyetPhieuKiemKe(kienDb());
    $giamDoc = $model->giamDoc($maNguoiDung);
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Lỗi kết nối dữ liệu. Vui lòng thử lại sau.');
}

$coQuyenDuyet = (bool) $giamDoc;

if (!$coQuyenDuyet && !kienLocal()) {
    http_response_code(403);
    exit('Vui lòng đăng nhập để mở trang phê duyệt.');
}

if (!$coQuyenDuyet && $_SERVER['REQUEST_METHOD'] === 'POST') {
    http_response_code(403);
    exit('Chỉ Ban Giám đốc được duyệt hoặc từ chối phiếu.');
}

if (!$coQuyenDuyet && isset($_GET['tep'])) {
    http_response_code(403);
    exit('Cần quyền Ban Giám đốc để tải minh chứng.');
}

$loi = '';
$lyDo = '';
$maPhieu = trim((string) ($_POST['ma'] ?? $_GET['ma'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        kienVerifyCsrf();

        $hanhDong = (string) ($_POST['action'] ?? '');
        $lyDo = trim((string) ($_POST['reason'] ?? ''));

        $_SESSION['duyet_ok'] = $model->xuLy(
            $maPhieu,
            $maNguoiDung,
            $hanhDong,
            $lyDo
        );

        // Mở lại đúng phiếu vừa xử lý để BGĐ thấy kết quả.
        $ketQua = $hanhDong === 'approve' ? 'Đã phê duyệt' : 'Từ chối';
        $thamSo = http_build_query(['status' => $ketQua, 'ma' => $maPhieu]);
        header('Location: index.php?' . $thamSo . '#chi-tiet', true, 303);
        exit;
    } catch (DomainException | InvalidArgumentException $e) {
        $loi = $e->getMessage();
    } catch (Throwable $e) {
        error_log($e->getMessage());
        $loi = 'Không thể xử lý phiếu. Vui lòng thử lại.';
    }
}

$tuKhoa = trim((string) ($_GET['q'] ?? ''));
$trangThai = (string) ($_GET['status'] ?? 'Chờ phê duyệt');
$tuNgay = (string) ($_GET['from'] ?? '');
$denNgay = (string) ($_GET['to'] ?? '');
$cacTrangThai = ['', 'Chờ phê duyệt', 'Đã phê duyệt', 'Từ chối'];

if (!in_array($trangThai, $cacTrangThai, true)) {
    $trangThai = 'Chờ phê duyệt';
}

try {
    if (isset($_GET['tep'])) {
        $tep = $model->minhChung((int) $_GET['tep']);
        $duongDan = dirname(__DIR__, 2) . '/storage/kiem-ke/'
            . basename($tep['duongDanTep'] ?? '');

        if (!$tep || !is_file($duongDan)) {
            http_response_code(404);
            exit('Không tìm thấy tệp minh chứng.');
        }

        header('Content-Type: application/octet-stream');
        header(
            "Content-Disposition: attachment; filename*=UTF-8''"
            . rawurlencode($tep['tenMinhChung'])
        );
        readfile($duongDan);
        exit;
    }

    $danhSach = $model->danhSach($tuKhoa, $trangThai, $tuNgay, $denNgay);
    $phieu = $maPhieu === '' ? null : $model->phieu($maPhieu);
    $chiTiet = $phieu ? $model->chiTiet($maPhieu) : [];
    $minhChung = $phieu ? $model->danhSachMinhChung($maPhieu) : [];
    $giaiTrinh = $phieu ? $model->giaiTrinh($maPhieu) : null;
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Không thể tải dữ liệu kiểm kê. Vui lòng thử lại sau.');
}

$boLoc = [
    'q' => $tuKhoa,
    'status' => $trangThai,
    'from' => $tuNgay,
    'to' => $denNgay
];

$cotSoLuong = [
    'soLuongTonHeThong' => 'Tồn đã chốt',
    'soLuongThucTe' => 'Thực tế',
    'soLuongHangLoiTieuHuy' => 'Tiêu hủy',
    'soLuongThucTeConLai' => 'Còn lại',
    'soLuongChenhLech' => 'Chênh lệch'
];

$cotGiaiTrinh = [
    'tinhTrangHangHoa' => 'Tình trạng hàng hóa',
    'lyDoChenhLech' => 'Lý do chênh lệch',
    'lyDoTieuHuy' => 'Lý do tiêu hủy',
    'hinhThucTieuHuy' => 'Hình thức tiêu hủy',
    'noiDungGiaiTrinh' => 'Nội dung giải trình'
];

renderHeader('Phê duyệt phiếu kiểm kê', ($giamDoc['HoTen'] ?? 'Người xem'), ($coQuyenDuyet ? 'Ban Giám đốc' : 'Xem phiếu kiểm kê'), $baseUrl);
renderSidebar([
    ['key' => 'home', 'label' => 'Trang chủ',
     'url' => $baseUrl . '/index.php', 'icon' => '⌂'],
    ['key' => 'duyet', 'label' => 'Phê duyệt phiếu kiểm kê',
     'url' => $baseUrl . '/pages/phe-duyet-kiem-ke/index.php', 'icon' => '▤'],
    ['key' => 'tong-quan', 'label' => 'Báo cáo thống kê tổng quan',
     'url' => $baseUrl . '/pages/bao-cao-tong-quan/index.php', 'icon' => '▤'],
], 'duyet', 'Ban Giám đốc');
?>

<link rel="stylesheet" href="<?= kienH($baseUrl) ?>/assets/css/phe-duyet-kiem-ke.css">

<main class="app-main">
<div class="bgd-page">

    <h1>Phê duyệt phiếu kiểm kê</h1>

    <?php if ($loi !== ''): ?>
        <p class="bgd-message bgd-error" role="alert"><?= kienH($loi) ?></p>
    <?php endif; ?>

    <?php if (isset($_SESSION['duyet_ok'])): ?>
        <p class="bgd-message" role="status"><?= kienH($_SESSION['duyet_ok']) ?></p>
        <?php unset($_SESSION['duyet_ok']); ?>
    <?php endif; ?>

    <section class="bgd-card">
        <header class="bgd-card-head">
            <h2>Danh sách phiếu</h2>
            <span><?= count($danhSach) ?> phiếu</span>
        </header>

        <form class="bgd-filters" method="get">
            <label>Tìm kiếm
                <input type="search" name="q" value="<?= kienH($tuKhoa) ?>"
                       placeholder="Mã phiếu, kho, hàng hóa…">
            </label>

            <label>Trạng thái
                <select name="status">
                    <?php foreach ($cacTrangThai as $muc): ?>
                        <option value="<?= kienH($muc) ?>"
                            <?= $trangThai === $muc ? 'selected' : '' ?>>
                            <?= kienH($muc === '' ? 'Tất cả' : $muc) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>Gửi từ ngày
                <input type="date" name="from" value="<?= kienH($tuNgay) ?>">
            </label>

            <label>Đến ngày
                <input type="date" name="to" value="<?= kienH($denNgay) ?>">
            </label>

            <button class="bgd-primary" type="submit">Lọc phiếu</button>
        </form>

        <div class="bgd-scroll">
            <?php $phanTrang = phanTrang($danhSach, $_GET['page'] ?? null); ?>
            <table aria-label="Danh sách phiếu kiểm kê">
                <thead>
                    <tr>
                        <th>Mã phiếu</th>
                        <th>Kho kiểm kê</th>
                        <th>Người lập</th>
                        <th>Thời gian gửi</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($phanTrang['duLieu'] as $dong): ?>
                    <?php $link = http_build_query($boLoc + ['ma' => $dong['maPhieuKiemKe']]); ?>
                    <tr class="<?= $maPhieu === $dong['maPhieuKiemKe'] ? 'bgd-selected' : '' ?>">
                        <td>
                            <a href="?<?= kienH($link) ?>#chi-tiet">
                                <?= kienH($dong['maPhieuKiemKe']) ?>
                            </a>
                        </td>
                        <td><?= kienH($dong['TenKho']) ?></td>
                        <td><?= kienH($dong['HoTen']) ?></td>
                        <td><?= kienH($dong['thoiGianGui']) ?></td>
                        <td>
                            <span class="bgd-status" data-status="<?= kienH($dong['trangThai']) ?>">
                                <?= kienH($dong['trangThai']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$danhSach): ?>
                    <tr><td colspan="5" class="bgd-empty">Không có phiếu phù hợp với bộ lọc.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php hienThiPhanTrang($phanTrang, $_GET); ?>
    </section>

    <?php if ($phieu): ?>
    <section class="bgd-card" id="chi-tiet">
        <header class="bgd-card-head">
            <h2>Phiếu <?= kienH($maPhieu) ?></h2>
            <span class="bgd-status" data-status="<?= kienH($phieu['trangThai']) ?>">
                <?= kienH($phieu['trangThai']) ?>
            </span>
        </header>

        <div class="bgd-body">
            <dl class="bgd-meta">
                <div><dt>Kho kiểm kê</dt><dd><?= kienH($phieu['TenKho']) ?></dd></div>
                <div><dt>Người lập</dt><dd><?= kienH($phieu['HoTen']) ?></dd></div>
                <div><dt>Thời gian lập</dt><dd><?= kienH($phieu['thoiGianLap']) ?></dd></div>

                <?php if (!empty($phieu['thoiGianXuLy'])): ?>
                    <div><dt>Người xử lý</dt><dd><?= kienH($phieu['maNguoiXuLy']) ?></dd></div>
                    <div><dt>Thời gian xử lý</dt><dd><?= kienH($phieu['thoiGianXuLy']) ?></dd></div>
                <?php endif; ?>
            </dl>

            <?php if (!empty($phieu['lyDoTuChoi'])): ?>
                <p class="bgd-message bgd-error">
                    <strong>Lý do từ chối</strong><br><?= kienH($phieu['lyDoTuChoi']) ?>
                </p>
            <?php endif; ?>

            <h3>Đối chiếu hàng hóa</h3>
            <div class="bgd-scroll bgd-items">
                <?php $phanTrangHang = phanTrang($chiTiet, $_GET['pageHang'] ?? null); ?>
                <table aria-label="Đối chiếu số lượng kiểm kê">
                    <thead>
                        <tr>
                            <th>Hàng hóa</th>
                            <?php foreach ($cotSoLuong as $nhan): ?>
                                <th class="bgd-number"><?= kienH($nhan) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($phanTrangHang['duLieu'] as $hang): ?>
                        <tr>
                            <td>
                                <strong><?= kienH($hang['TenHang']) ?></strong>
                                <small><?= kienH($hang['maBienThe']) ?></small>
                            </td>
                            <?php foreach ($cotSoLuong as $cot => $nhan): ?>
                                <td class="bgd-number"><?= kienH($hang[$cot] ?? '—') ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <tr>
                            <td colspan="6">
                                <details>
                                    <summary>Tình trạng và giải trình · <?= kienH($hang['maBienThe']) ?></summary>
                                    <dl class="bgd-meta bgd-notes">
                                        <?php foreach ($cotGiaiTrinh as $cot => $nhan): ?>
                                            <div>
                                                <dt><?= kienH($nhan) ?></dt>
                                                <dd><?= kienH($hang[$cot] ?? '—') ?></dd>
                                            </div>
                                        <?php endforeach; ?>
                                    </dl>
                                </details>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php hienThiPhanTrang($phanTrangHang, $_GET, 'pageHang'); ?>

            <?php if ($giaiTrinh): ?>
                <h3>Giải trình tổng thể</h3>
                <p><?= kienH($giaiTrinh) ?></p>
            <?php endif; ?>

            <?php if ($coQuyenDuyet && $minhChung): ?>
                <h3>Minh chứng đính kèm</h3>
                <ul>
                <?php foreach ($minhChung as $tep): ?>
                    <li>
                        <?= kienH($tep['maBienThe']) ?> ·
                        <a href="?tep=<?= (int) $tep['maMinhChung'] ?>">
                            <?= kienH($tep['tenMinhChung']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <?php if ($coQuyenDuyet && $phieu['trangThai'] === 'Chờ phê duyệt'): ?>
            <form class="bgd-decision" method="post">
                <input type="hidden" name="csrf" value="<?= kienH(kienCsrf()) ?>">
                <input type="hidden" name="ma" value="<?= kienH($maPhieu) ?>">

                <label>Lý do từ chối
                    <textarea name="reason" rows="2" maxlength="500"
                              placeholder="Nhập lý do nếu từ chối phiếu"><?= kienH($lyDo) ?></textarea>
                </label>

                <div class="bgd-actions">
                    <button class="bgd-reject" type="submit" name="action" value="reject"
                            onclick="return confirm('Xác nhận từ chối phiếu này?')">
                        Từ chối
                    </button>
                    <button class="bgd-primary" type="submit" name="action" value="approve"
                            onclick="return confirm('Phê duyệt phiếu và cập nhật tồn kho?')">
                        Phê duyệt phiếu
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </section>
    <?php endif; ?>

</div>
</main>

<?php renderFooter(); ?>