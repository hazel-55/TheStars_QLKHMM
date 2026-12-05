<?php
declare(strict_types=1);

require_once __DIR__ . '/../../class/common/pagination.php';
require_once __DIR__ . '/_init.php';

// Lấy thông tin tìm kiếm và lọc
$search = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['trangThai'] ?? '');

$flash = khLayThongBao();
$error = '';

$rows = [];

$stats = [
    'Tong' => 0,
    'Nhap' => 0,
    'ChoDuyet' => 0,
    'DaDuyet' => 0
];

// Chuẩn hóa trạng thái của dữ liệu cũ
function khTrangThai(string $status): string
{
    return match ($status) {
        'Nháp' => 'Bản nháp',
        'Cho duyet' => 'Chờ phê duyệt',
        'Da duyet' => 'Đã phê duyệt',
        'Tu choi' => 'Từ chối',
        default => $status
    };
}

try {
    // Lấy dữ liệu từ Controller
    $data = $khController->layDanhSach();

    $stats = $data['thongKe'];
    $rows = $data['keHoach'];

    // Tìm kiếm và lọc kế hoạch
    $rows = array_values(array_filter(
        $rows,
        function (array $row) use ($search, $status): bool {

            $noiDung = implode(' ', [
                $row['MaKeHoach'],
                $row['TenXuong'] ?? '',
                $row['TenThanhPham'] ?? '',
                $row['GhiChu'] ?? ''
            ]);

            $hopTimKiem = $search === ''
                || mb_stripos($noiDung, $search) !== false;

            $hopTrangThai = $status === ''
                || khTrangThai(
                    $row['TrangThaiPheDuyet']
                ) === $status;

            return $hopTimKiem && $hopTrangThai;
        }
    ));

} catch (Throwable $e) {

    error_log('[KHSX list] ' . $e->getMessage());

    $error = 'Không thể tải danh sách kế hoạch sản xuất.
              Vui lòng kiểm tra kết nối database.';
}

khMoTrang('Kế hoạch sản xuất');
?>

<main class="app-main">

    <div class="ntp-wrap">

        <!-- Tiêu đề trang -->
        <div class="ntp-toolbar ntp-page-head">

            <div>
                <h1>Kế hoạch sản xuất</h1>

                <p class="ntp-muted">
                    Lập và quản lý kế hoạch sản xuất
                    của các xưởng may.
                </p>
            </div>

            <div class="ntp-toolbar">

                <a class="ntp-btn primary" href="lap-phieu.php">
                    + Lập kế hoạch mới
                </a>

            </div>

        </div>

        <!-- Hiển thị thông báo -->
        <?php if ($flash): ?>

            <div class="ntp-alert <?= $flash[0] === 'error'
                ? 'error' : 'success' ?>" role="alert">

                <?= khHtml($flash[1]) ?>

            </div>

        <?php endif; ?>

        <?php if ($error): ?>

            <div class="ntp-alert error" role="alert">
                <?= khHtml($error) ?>
            </div>

        <?php endif; ?>


        <!-- Thống kê kế hoạch -->
        <div class="ntp-stats">

            <div class="ntp-stat">
                <span>Tổng số kế hoạch</span>
                <strong><?= (int) $stats['Tong'] ?></strong>
            </div>

            <div class="ntp-stat">
                <span>Bản nháp</span>
                <strong><?= (int) $stats['Nhap'] ?></strong>
            </div>

            <div class="ntp-stat">
                <span>Chờ phê duyệt</span>
                <strong><?= (int) $stats['ChoDuyet'] ?></strong>
            </div>

            <div class="ntp-stat">
                <span>Đã phê duyệt</span>
                <strong><?= (int) $stats['DaDuyet'] ?></strong>
            </div>

        </div>


        <!-- Danh sách kế hoạch -->
        <section class="ntp-card">

            <div class="ntp-toolbar">

                <h2>Danh sách kế hoạch sản xuất</h2>

                <span class="ntp-muted">
                    <?= count($rows) ?> kết quả
                </span>

            </div>


            <!-- Tìm kiếm và lọc -->
            <form class="ntp-filters" method="get" action="index.php">

                <input type="search" name="q" maxlength="100" value="<?= khHtml($search) ?>"
                    placeholder="Tìm mã kế hoạch, xưởng, thành phẩm">

                <select name="trangThai">

                    <option value="">
                        Tất cả trạng thái
                    </option>

                    <?php foreach ([
                        'Bản nháp',
                        'Chờ phê duyệt',
                        'Đã phê duyệt',
                        'Từ chối'
                    ] as $s): ?>

                        <option value="<?= khHtml($s) ?>" <?= $status === $s
                              ? 'selected' : '' ?>>

                            <?= khHtml($s) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <button class="ntp-btn primary" type="submit">
                    Tìm kiếm
                </button>

                <a class="ntp-btn" href="index.php">
                    Bỏ lọc
                </a>

            </form>


            <!-- Bảng dữ liệu -->
            <div class="ntp-table-scroll">

                <?php $phanTrang = phanTrang($rows, $_GET['page'] ?? null); ?>
                <table class="ntp-table">

                    <thead>
                        <tr>
                            <th>Mã kế hoạch</th>
                            <th>Xưởng sản xuất</th>
                            <th>Thành phẩm</th>
                            <th>Số lượng</th>
                            <th>Ngày lập</th>
                            <th>Ngày bắt đầu</th>
                            <th>Ngày kết thúc</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($phanTrang['duLieu'] as $row): ?>

                            <?php
                            $ma = $row['MaKeHoach'];

                            $trangThai = khTrangThai(
                                $row['TrangThaiPheDuyet']
                            );

                            $isDraft = $row['TrangThaiPheDuyet']
                                === 'Bản nháp';
                            ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= khHtml($ma) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= khHtml(
                                        $row['TenXuong'] ?? '—'
                                    ) ?>
                                </td>

                                <td>
                                    <?= khHtml(
                                        $row['TenThanhPham'] ?? '—'
                                    ) ?>
                                </td>

                                <td>
                                    <?= khHtml(
                                        $row['SoLuongThanhPham'] ?? '—'
                                    ) ?>
                                </td>

                                <td>
                                    <?= khHtml($row['NgayLap']) ?>
                                </td>

                                <td>
                                    <?= khHtml(
                                        $row['NgayBatDau'] ?? '—'
                                    ) ?>
                                </td>

                                <td>
                                    <?= khHtml(
                                        $row['NgayKetThuc'] ?? '—'
                                    ) ?>
                                </td>

                                <td>
                                    <span class="ntp-status <?= $isDraft
                                        ? 'draft' : 'waiting' ?>">

                                        <?= khHtml($trangThai) ?>

                                    </span>
                                </td>

                                <td class="ntp-actions">

                                    <!-- Xem chi tiết -->
                                    <a class="ntp-btn small" href="chi-tiet.php?id=<?= rawurlencode($ma) ?>">
                                        Xem
                                    </a>

                                    <?php if ($isDraft): ?>

                                        <!-- Chỉnh sửa bản nháp -->
                                        <a class="ntp-btn small" href="lap-phieu.php?id=<?= rawurlencode($ma) ?>">
                                            Sửa
                                        </a>

                                        <!-- Gửi phê duyệt -->
                                        <form method="post" action="xu-ly.php" style="display:inline;">

                                            <input type="hidden" name="csrf" value="<?= khHtml(khCsrf()) ?>">

                                            <input type="hidden" name="action" value="gui_phe_duyet">

                                            <input type="hidden" name="id" value="<?= khHtml($ma) ?>">

                                            <button type="submit" class="ntp-btn small"
                                                onclick="return confirm('Bạn có muốn gửi kế hoạch phê duyệt?');">
                                                Gửi duyệt
                                            </button>

                                        </form>

                                        <!-- Xóa bản nháp -->
                                        <form method="post" action="xu-ly.php" style="display:inline;">

                                            <input type="hidden" name="csrf" value="<?= khHtml(khCsrf()) ?>">

                                            <input type="hidden" name="action" value="xoa">

                                            <input type="hidden" name="id" value="<?= khHtml($ma) ?>">

                                            <button type="submit" class="ntp-btn small"
                                                onclick="return confirm('Bạn có chắc muốn xóa kế hoạch này?');">
                                                Xóa
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <?php if (!$rows): ?>

                            <tr>
                                <td colspan="9" class="ntp-empty">
                                    Chưa có kế hoạch sản xuất phù hợp.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>
            <?php hienThiPhanTrang($phanTrang, $_GET); ?>

        </section>

    </div>

</main>

<?php khDongTrang(); ?>