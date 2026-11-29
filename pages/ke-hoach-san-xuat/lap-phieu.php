<?php
declare(strict_types=1);

require_once __DIR__ . '/_init.php';

$id = isset($_GET['id'])
    ? khMaDuongDan($_GET['id'])
    : '';

$isEdit = $id !== '';
$flash = khLayThongBao();

$keHoach = [
    'MaXuong' => '',
    'MaThanhPham' => '',
    'SoLuongThanhPham' => '',
    'NgayBatDau' => date('Y-m-d'),
    'NgayKetThuc' => date('Y-m-d'),
    'GhiChu' => ''
];

$chiTiet = [];

try {
    $data = $khController->layDuLieuBieuMau();

    $dsXuong = $data['xuong'];
    $dsThanhPham = $data['thanhPham'];
    $dsNguyenLieu = $data['nguyenLieu'];

    // Nếu đang chỉnh sửa kế hoạch
    if ($isEdit) {
        $result = $khController->xemChiTiet($id);

        $keHoach = $result['keHoach'];
        $chiTiet = $result['chiTiet'];

        if ($keHoach['TrangThaiPheDuyet'] !== 'Bản nháp') {
            khThongBao(
                'Chỉ được chỉnh sửa kế hoạch bản nháp.',
                'error'
            );

            khDiChuyen('index.php');
        }
    }

} catch (Throwable $e) {
    error_log('[KHSX form] ' . $e->getMessage());

    khThongBao(
        'Không thể tải dữ liệu kế hoạch.',
        'error'
    );

    khDiChuyen('index.php');
}

// Tạo một dòng nguyên liệu mặc định
if (!$chiTiet) {
    $chiTiet[] = [
        'MaNguyenLieu' => '',
        'SoLuongCanXuat' => ''
    ];
}

$tieuDe = $isEdit
    ? 'Chỉnh sửa kế hoạch sản xuất'
    : 'Lập kế hoạch sản xuất';

khMoTrang($tieuDe);
?>

<style>
    .kh-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .kh-field {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .kh-field label {
        font-weight: 600;
    }

    .kh-field input,
    .kh-field select,
    .kh-field textarea,
    .kh-material-table select,
    .kh-material-table input {
        width: 100%;
        box-sizing: border-box;
        padding: 12px;
        border: 1px solid #cedbea;
        border-radius: 6px;
        background: #fff;
        font: inherit;
        color: #17324d;
    }

    .kh-full {
        grid-column: 1 / -1;
    }

    .kh-form-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 24px;
    }

    .kh-section {
        margin-bottom: 22px;
    }

    .kh-required {
        color: #dc2626;
    }

    .kh-delete {
        color: #b91c1c;
        cursor: pointer;
    }

    @media (max-width: 768px) {
        .kh-form-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<main class="app-main">

    <div class="ntp-wrap">

        <!-- Tiêu đề -->
        <div class="ntp-toolbar ntp-page-head">

            <div>
                <h1><?= khHtml($tieuDe) ?></h1>

                <p class="ntp-muted">
                    Nhập thông tin sản xuất và nguyên liệu
                    dự kiến sử dụng.
                </p>
            </div>

            <a href="index.php" class="ntp-btn">
                ← Quay lại danh sách
            </a>

        </div>

        <?php if ($flash): ?>

            <div class="ntp-alert <?= $flash[0] === 'error'
                ? 'error' : 'success' ?>">

                <?= khHtml($flash[1]) ?>

            </div>

        <?php endif; ?>

        <form method="post" action="xu-ly.php" id="keHoachForm">

            <input type="hidden" name="csrf" value="<?= khHtml(khCsrf()) ?>">

            <input type="hidden" name="id" value="<?= khHtml($id) ?>">

            <!-- Thông tin chung -->
            <section class="ntp-card kh-section">

                <h2>Thông tin kế hoạch sản xuất</h2>

                <p class="ntp-muted">
                    Các trường có dấu (*) là bắt buộc.
                </p>

                <div class="kh-form-grid">

                    <!-- Mã kế hoạch -->
                    <div class="kh-field">

                        <label>Mã kế hoạch</label>

                        <input type="text" value="<?= $isEdit
                            ? khHtml($id)
                            : 'Tự động tạo khi lưu' ?>" readonly>

                    </div>

                    <!-- Ngày lập -->
                    <div class="kh-field">

                        <label>Ngày lập</label>

                        <input type="date" value="<?= khHtml(
                            $keHoach['NgayLap']
                            ?? date('Y-m-d')
                        ) ?>" readonly>

                    </div>

                    <!-- Xưởng sản xuất -->
                    <div class="kh-field">

                        <label>
                            Xưởng sản xuất
                            <span class="kh-required">*</span>
                        </label>

                        <select name="MaXuong" required>

                            <option value="">
                                -- Chọn xưởng sản xuất --
                            </option>

                            <?php foreach ($dsXuong as $x): ?>

                                <option value="<?= khHtml($x['MaXuong']) ?>" <?= $keHoach['MaXuong'] ===
                                      $x['MaXuong']
                                      ? 'selected' : '' ?>>

                                    <?= khHtml($x['TenXuong']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- Thành phẩm -->
                    <div class="kh-field">

                        <label>
                            Thành phẩm
                            <span class="kh-required">*</span>
                        </label>

                        <select name="MaThanhPham" required>

                            <option value="">
                                -- Chọn thành phẩm --
                            </option>

                            <?php foreach ($dsThanhPham as $tp): ?>

                                <option value="<?= khHtml($tp['MaThanhPham']) ?>"
                                    <?= (string) $keHoach['MaThanhPham']
                                        === (string) $tp['MaThanhPham']
                                        ? 'selected' : '' ?>>

                                    <?= khHtml($tp['TenThanhPham']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- Số lượng -->
                    <div class="kh-field">

                        <label>
                            Số lượng thành phẩm
                            <span class="kh-required">*</span>
                        </label>

                        <input type="number" name="SoLuongThanhPham" min="0.01" step="0.01" value="<?= khHtml(
                            $keHoach['SoLuongThanhPham']
                        ) ?>" placeholder="Nhập số lượng" required>

                    </div>

                    <!-- Trạng thái -->
                    <div class="kh-field">

                        <label>Trạng thái</label>

                        <input type="text" value="Bản nháp" readonly>

                    </div>

                    <!-- Ngày bắt đầu -->
                    <div class="kh-field">

                        <label>
                            Ngày bắt đầu
                            <span class="kh-required">*</span>
                        </label>

                        <input type="date" name="NgayBatDau" id="ngayBatDau" value="<?= khHtml(
                            $keHoach['NgayBatDau']
                        ) ?>" required>

                    </div>

                    <!-- Ngày kết thúc -->
                    <div class="kh-field">

                        <label>
                            Ngày kết thúc dự kiến
                            <span class="kh-required">*</span>
                        </label>

                        <input type="date" name="NgayKetThuc" id="ngayKetThuc" value="<?= khHtml(
                            $keHoach['NgayKetThuc']
                        ) ?>" required>

                    </div>

                    <!-- Ghi chú -->
                    <div class="kh-field kh-full">

                        <label>Ghi chú</label>

                        <textarea name="GhiChu" rows="4" maxlength="500" placeholder="Nhập ghi chú kế hoạch..."><?= khHtml(
                            $keHoach['GhiChu'] ?? ''
                        ) ?></textarea>

                    </div>

                </div>

            </section>

            <!-- Danh sách nguyên liệu -->
            <section class="ntp-card kh-section">

                <div class="ntp-toolbar">

                    <div>

                        <h2>Danh sách nguyên liệu</h2>

                        <p class="ntp-muted">
                            Chọn nguyên liệu và số lượng
                            dự kiến sử dụng.
                        </p>

                    </div>

                    <button type="button" class="ntp-btn primary" id="themNguyenLieu">
                        + Thêm nguyên liệu
                    </button>

                </div>

                <div class="ntp-table-scroll">

                    <table class="ntp-table kh-material-table">

                        <thead>
                            <tr>
                                <th>STT</th>
                                <th>Nguyên liệu</th>
                                <th>Đơn vị tính</th>
                                <th>Số lượng cần xuất</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>

                        <tbody id="dsNguyenLieu">

                            <?php foreach ($chiTiet as $i => $ct): ?>

                                <tr>

                                    <td class="stt">
                                        <?= $i + 1 ?>
                                    </td>

                                    <td>

                                        <select name="MaNguyenLieu[]" class="chon-nguyen-lieu" required>

                                            <option value="">
                                                -- Chọn nguyên liệu --
                                            </option>

                                            <?php foreach ($dsNguyenLieu as $nl): ?>

                                                <option value="<?= khHtml($nl['MaNguyenLieu']) ?>"
                                                    data-unit="<?= khHtml($nl['DonViTinh']) ?>"
                                                    <?= $ct['MaNguyenLieu']
                                                        === $nl['MaNguyenLieu']
                                                        ? 'selected' : '' ?>>

                                                    <?= khHtml($nl['TenNguyenLieu']) ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                    </td>

                                    <td class="don-vi">—</td>

                                    <td>

                                        <input type="number" name="SoLuongCanXuat[]" min="0.01" step="0.01" value="<?= khHtml(
                                            $ct['SoLuongCanXuat']
                                        ) ?>" required>

                                    </td>

                                    <td>

                                        <button type="button" class="ntp-btn small kh-delete">
                                            Xóa
                                        </button>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </section>

            <!-- Các nút thao tác -->
            <div class="kh-form-actions">

                <a href="index.php" class="ntp-btn">
                    Hủy
                </a>

                <button type="submit" name="action" value="<?= $isEdit
                    ? 'cap_nhat' : 'luu_nhap' ?>" class="ntp-btn">

                    <?= $isEdit
                        ? 'Lưu thay đổi' : 'Lưu bản nháp' ?>

                </button>

                <?php if (!$isEdit): ?>

                    <button type="submit" name="action" value="lap_va_gui" class="ntp-btn primary"
                        onclick="return confirm('Bạn có muốn gửi kế hoạch phê duyệt?');">

                        Gửi phê duyệt

                    </button>

                <?php endif; ?>

            </div>

        </form>

    </div>

</main>

<script>
    const tbody = document.getElementById('dsNguyenLieu');

    const themButton = document.getElementById('themNguyenLieu');

    // Lấy mẫu dòng nguyên liệu
    const mauDong = tbody.querySelector('tr').cloneNode(true);

    // Cập nhật số thứ tự
    function capNhatSTT() {
        tbody.querySelectorAll('tr').forEach((row, index) => {
            row.querySelector('.stt').textContent = index + 1;
        });
    }

    // Hiển thị đơn vị tính theo nguyên liệu
    function capNhatDonVi(row) {
        const select = row.querySelector('.chon-nguyen-lieu');

        const option = select.options[select.selectedIndex];

        row.querySelector('.don-vi').textContent =
            option?.dataset.unit || '—';
    }

    // Thêm nguyên liệu
    themButton.addEventListener('click', () => {
        const row = mauDong.cloneNode(true);

        row.querySelector('select').value = '';

        row.querySelector('input').value = '';

        row.querySelector('.don-vi').textContent = '—';

        tbody.appendChild(row);

        capNhatSTT();
    });

    // Khi thay đổi nguyên liệu
    tbody.addEventListener('change', (event) => {
        if (event.target.matches('.chon-nguyen-lieu')) {
            capNhatDonVi(event.target.closest('tr'));
        }
    });

    // Xóa dòng nguyên liệu
    tbody.addEventListener('click', (event) => {
        const button = event.target.closest('.kh-delete');

        if (!button) return;

        if (tbody.querySelectorAll('tr').length <= 1) {
            alert('Phải có ít nhất một dòng nguyên liệu.');
            return;
        }

        button.closest('tr').remove();

        capNhatSTT();
    });

    // Kiểm tra ngày sản xuất
    const ngayBatDau = document.getElementById('ngayBatDau');
    const ngayKetThuc = document.getElementById('ngayKetThuc');

    function capNhatNgay() {
        ngayKetThuc.min = ngayBatDau.value;
    }

    ngayBatDau.addEventListener('change', capNhatNgay);

    capNhatNgay();

    // Hiển thị đơn vị tính khi sửa bản nháp
    tbody.querySelectorAll('tr').forEach(capNhatDonVi);

    // Kiểm tra nguyên liệu trùng
    document.getElementById('keHoachForm')
        .addEventListener('submit', (event) => {

            const selected = new Set();

            for (const select of tbody.querySelectorAll('select')) {

                if (selected.has(select.value)) {
                    event.preventDefault();
                    alert('Không được chọn trùng nguyên liệu.');
                    select.focus();
                    return;
                }

                selected.add(select.value);
            }
        });
</script>

<?php khDongTrang(); ?>