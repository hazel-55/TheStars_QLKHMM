<?php
declare(strict_types=1);

require_once __DIR__ . '/../../class/common/pagination.php';
require_once __DIR__ . '/_init.php';

// Lấy mã kế hoạch từ URL
$id = khMaDuongDan($_GET['id'] ?? '');

$flash = khLayThongBao();

try {
    $data = $khController->xemChiTiet($id);

    $keHoach = $data['keHoach'];
    $chiTiet = $data['chiTiet'];

} catch (Throwable $e) {

    error_log('[KHSX detail] ' . $e->getMessage());

    khThongBao(
        'Không thể tải chi tiết kế hoạch sản xuất.',
        'error'
    );

    khDiChuyen('index.php');
}

// Chuẩn hóa trạng thái
$trangThai = match ($keHoach['TrangThaiPheDuyet']) {
    'Cho duyet' => 'Chờ phê duyệt',
    'Da duyet' => 'Đã phê duyệt',
    'Tu choi' => 'Từ chối',
    default => $keHoach['TrangThaiPheDuyet']
};

$isDraft = $trangThai === 'Bản nháp';

// Định dạng ngày
function khDinhDangNgay($ngay): string
{
    if (!$ngay || $ngay === '0000-00-00') {
        return '—';
    }

    $date = DateTime::createFromFormat('!Y-m-d', $ngay);

    return $date ? $date->format('d/m/Y') : '—';
}

// Định dạng số lượng
function khDinhDangSoLuong($soLuong): string
{
    if ($soLuong === null) {
        return '—';
    }

    return number_format(
        (int) $soLuong,
        0,
        ',',
        '.'
    );
}

khMoTrang('Chi tiết kế hoạch sản xuất');
?>

<style>
    .kh-detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px;
    }

    .kh-detail-item {
        padding: 14px 0;
        border-bottom: 1px solid #e5eaf0;
    }

    .kh-detail-label {
        color: #718096;
        font-size: 14px;
        margin-bottom: 8px;
    }

    .kh-detail-value {
        color: #17324d;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .kh-detail-full {
        grid-column: 1 / -1;
    }

    .kh-detail-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 24px;
    }

    .kh-detail-actions form {
        margin: 0;
    }

    .kh-status {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 13px;
    }

    .kh-status.draft {
        background: #e9edf2;
        color: #53677c;
    }

    .kh-status.waiting {
        background: #fff0ce;
        color: #986500;
    }

    .kh-status.approved {
        background: #dff3e7;
        color: #217a47;
    }

    .kh-status.rejected {
        background: #fee2e2;
        color: #b91c1c;
    }

    .kh-status.other {
        background: #e9edf2;
        color: #53677c;
    }

    @media (max-width: 768px) {
        .kh-detail-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<main class="app-main">

    <div class="ntp-wrap">

        <!-- Tiêu đề -->
        <div class="ntp-toolbar ntp-page-head">

            <div>
                <h1>Chi tiết kế hoạch sản xuất</h1>

                <p class="ntp-muted">
                    Mã kế hoạch: <?= khHtml($id) ?>
                </p>
            </div>

            <a href="index.php" class="ntp-btn">
                ← Quay lại danh sách
            </a>

        </div>

        <!-- Thông báo -->
        <?php if ($flash): ?>

            <div class="ntp-alert <?= $flash[0] === 'error'
                ? 'error' : 'success' ?>">

                <?= khHtml($flash[1]) ?>

            </div>

        <?php endif; ?>

        <!-- Thông tin kế hoạch -->
        <section class="ntp-card">

            <h2>Thông tin kế hoạch sản xuất</h2>

            <div class="kh-detail-grid">

                <?php
                $thongTin = [
                    'Mã kế hoạch' => $keHoach['MaKeHoach'],
                    'Xưởng sản xuất' =>
                        $keHoach['TenXuong'] ?? '—',

                    'Thành phẩm' =>
                        $keHoach['TenThanhPham'] ?? '—',

                    'Số lượng thành phẩm' =>
                        khDinhDangSoLuong(
                            $keHoach['SoLuongThanhPham']
                        ),

                    'Ngày lập' =>
                        khDinhDangNgay($keHoach['NgayLap']),

                    'Ngày bắt đầu' =>
                        khDinhDangNgay($keHoach['NgayBatDau']),

                    'Ngày kết thúc dự kiến' =>
                        khDinhDangNgay($keHoach['NgayKetThuc']),

                    'Ngày phê duyệt' =>
                        khDinhDangNgay($keHoach['NgayPheDuyet'])
                ];
                ?>

                <?php foreach ($thongTin as $label => $value): ?>

                    <div class="kh-detail-item">

                        <div class="kh-detail-label">
                            <?= khHtml($label) ?>
                        </div>

                        <div class="kh-detail-value">
                            <?= khHtml($value) ?>
                        </div>

                    </div>

                <?php endforeach; ?>

                <!-- Trạng thái -->
                <div class="kh-detail-item">

                    <div class="kh-detail-label">
                        Trạng thái phê duyệt
                    </div>

                    <?php
                    $statusClass = match ($trangThai) {
                        'Bản nháp' => 'draft',
                        'Chờ phê duyệt' => 'waiting',
                        'Đã phê duyệt' => 'approved',
                        'Từ chối' => 'rejected',
                        default => 'other'
                    };
                    ?>

                    <span class="kh-status <?= $statusClass ?>">
                        <?= khHtml($trangThai) ?>
                    </span>

                </div>

                <!-- Ghi chú -->
                <div class="kh-detail-item kh-detail-full">

                    <div class="kh-detail-label">
                        Ghi chú
                    </div>

                    <div class="kh-detail-value">

                        <?= nl2br(khHtml(
                            $keHoach['GhiChu']
                            ?: 'Không có ghi chú'
                        )) ?>

                    </div>

                </div>

            </div>

        </section>

        <!-- Danh sách nguyên liệu -->
        <section class="ntp-card" style="margin-top:24px">

            <h2>Chi tiết nguyên liệu</h2>

            <p class="ntp-muted">
                Danh sách nguyên liệu dự kiến sử dụng.
            </p>

            <div class="ntp-table-scroll">

                <?php $phanTrang = phanTrang($chiTiet, $_GET['page'] ?? null); ?>
                <table class="ntp-table">

                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Mã nguyên liệu</th>
                            <th>Tên nguyên liệu</th>
                            <th>Đơn vị tính</th>
                            <th>Số lượng cần xuất</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($phanTrang['duLieu'] as $i => $ct): ?>

                            <tr>

                                <td><?= $i + 1 ?></td>

                                <td>
                                    <?= khHtml($ct['MaNguyenLieu']) ?>
                                </td>

                                <td>
                                    <?= khHtml(
                                        $ct['TenNguyenLieu'] ?? '—'
                                    ) ?>
                                </td>

                                <td>
                                    <?= khHtml(
                                        $ct['DonViTinh'] ?? '—'
                                    ) ?>
                                </td>

                                <td>
                                    <?= khDinhDangSoLuong(
                                        $ct['SoLuongCanXuat']
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (!$chiTiet): ?>

                            <tr>
                                <td colspan="5" class="ntp-empty">
                                    Chưa có dữ liệu nguyên liệu.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>
            <?php hienThiPhanTrang($phanTrang, $_GET); ?>

        </section>

        <!-- Các nút thao tác -->
        <div class="kh-detail-actions">

            <a href="index.php" class="ntp-btn">
                Quay lại
            </a>

            <?php if ($isDraft): ?>

                <a class="ntp-btn" href="lap-phieu.php?id=<?= rawurlencode($id) ?>">
                    Chỉnh sửa
                </a>

                <!-- Xóa bản nháp -->
                <form method="post" action="xu-ly.php">

                    <input type="hidden" name="csrf" value="<?= khHtml(khCsrf()) ?>">

                    <input type="hidden" name="id" value="<?= khHtml($id) ?>">

                    <input type="hidden" name="action" value="xoa">

                    <button type="submit" class="ntp-btn" onclick="return confirm('Bạn có chắc muốn xóa bản nháp này?');">
                        Xóa bản nháp
                    </button>

                </form>

                <!-- Gửi phê duyệt -->
                <form method="post" action="xu-ly.php">

                    <input type="hidden" name="csrf" value="<?= khHtml(khCsrf()) ?>">

                    <input type="hidden" name="id" value="<?= khHtml($id) ?>">

                    <input type="hidden" name="action" value="gui_phe_duyet">

                    <button type="submit" class="ntp-btn primary"
                        onclick="return confirm('Bạn có muốn gửi kế hoạch phê duyệt?');">
                        Gửi phê duyệt
                    </button>

                </form>

            <?php endif; ?>

        </div>

    </div>

</main>

<?php khDongTrang(); ?>
