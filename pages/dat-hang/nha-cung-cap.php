<?php require_once __DIR__ . '/_init.php';
$rows = [];
$sup = [];
$id = is_string($_GET['ncc'] ?? null) ? $_GET['ncc'] : '';
try {
    $sup = $dh->model->rows('SELECT * FROM nhacungcap ORDER BY TenNhaCungCap');
    if ($id !== '' && in_array($id, array_column($sup, 'MaNhaCungCap'), true))
        $rows = $dh->model->inbox($id);
} catch (Throwable $e) {
    dhError($e);
}
dhOpen('Phiếu gửi nhà cung cấp', true); ?>
<h1>Phiếu đặt hàng nhận được</h1>
<p class="ntp-muted">Mô phỏng hộp thư nhà cung cấp trên localhost, không gửi email thật.</p>
<section class="ntp-card">
    <form method="get"><select name="ncc" required>
            <option value="">Chọn nhà cung cấp demo</option><?php foreach ($sup as $s): ?>
                <option value="<?= khHtml($s['MaNhaCungCap']) ?>" <?= $id === $s['MaNhaCungCap'] ? 'selected' : '' ?>>
                    <?= khHtml($s['TenNhaCungCap']) ?></option><?php endforeach; ?>
        </select> <button class="ntp-btn primary">Xem phiếu</button></form>
    <table class="ntp-table">
        <thead>
            <tr>
                <th>Mã phiếu</th>
                <th>Ngày gửi</th>
                <th>Nguyên liệu</th>
                <th>Số lượng</th>
                <th>Thành tiền (đ)</th>
            </tr>
        </thead>
        <tbody><?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= khHtml($r['MaPhieu']) ?></td>
                    <td><?= khHtml($r['NgayGui']) ?></td>
                    <td><?= khHtml($r['TenNguyenLieu']) ?></td>
                    <td><?= khHtml($r['SoLuongDat'] . ' ' . $r['DonViTinh']) ?></td>
                    <td><?= dhMoney($r['ThanhTien']) ?></td>
                </tr><?php endforeach; ?><?php if (!$rows): ?>
                <tr>
                    <td colspan="5">Chưa có phiếu phù hợp.</td>
                </tr><?php endif; ?>
        </tbody>
    </table>
</section><?php dhClose(); ?>