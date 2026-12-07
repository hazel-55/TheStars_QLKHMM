<?php
/**
 * Phần nhập của biên bản hàng hoàn trả (nhúng trong pages/bien-ban-xu-ly/index.php).
 * Dùng biến của index.php: $record, $donHang.
 * Mã đơn hàng chọn từ bảng donhangkhachhang; khách hàng tự lấy theo đơn; hàng hoàn trả tự hiện theo đơn.
 * Ngày hoàn trả tự lấy ngày lập biên bản (không nhập tay).
 */
$htValue = static function (string $field, string $column) use ($record): string {
    if (is_string($_POST[$field] ?? null)) {
        return $_POST[$field];
    }
    return (string) ($record[$column] ?? '');
};
$htDon = $htValue('maDonHang', 'MaDonHang');
// Dữ liệu đơn hàng cho JS: khách hàng + hàng đã mua (tên, số lượng đã mua).
$htDonData = [];
foreach ($donHang as $ma => $d) {
    $hang = [];
    foreach ($d['hang'] as $bt => $h) {
        $hang[$bt] = [
            'ten' => $h['TenHang'] . ' · ' . $h['mauSac'] . ' / ' . $h['kichThuoc'],
            'donVi' => (string) $h['DonViTinh'],
            'daMua' => (int) $h['soLuong'],
        ];
    }
    $htDonData[$ma] = ['khachHang' => $d['khachHang'], 'hang' => $hang];
}
// Dòng hàng hiển thị = toàn bộ hàng của đơn đang chọn.
$htRows = [];
foreach ($htDonData[$htDon]['hang'] ?? [] as $bt => $h) {
    $htRows[] = ['bienThe' => $bt] + $h;
}
$htRow = static function ($i, array $row): string {
    // Toàn bộ hàng của đơn được đưa vào biên bản (không chọn, không nhập).
    return '<tr>'
        . '<td><input type="hidden" name="ht[' . $i . '][bienThe]" value="' . bbh($row['bienThe']) . '">'
        . bbh($row['bienThe']) . '</td><td>' . bbh($row['ten']) . '</td>'
        // Số lượng hoàn trả tự lấy bằng số lượng đã mua trong đơn (không nhập tay).
        . '<td class="num"><input type="hidden" name="ht[' . $i . '][sl]" value="' . bbh($row['daMua']) . '">'
        . bbh($row['daMua']) . ' ' . bbh($row['donVi']) . '</td>'
        . '</tr>';
};
?>
<div class="bbh-ht-head">
    <label><span>Đơn hàng <em>*</em></span>
        <select name="maDonHang" id="bbh-don">
            <option value="">— Chọn đơn hàng —</option>
            <?php if ($htDon !== '' && !isset($donHang[$htDon])): ?>
                <option value="<?= bbh($htDon) ?>" selected><?= bbh($htDon) ?> (không còn trong hệ thống)</option>
            <?php endif; ?>
            <?php foreach ($donHang as $ma => $d): ?>
                <option value="<?= bbh($ma) ?>" <?= $ma === $htDon ? 'selected' : '' ?>><?= bbh($ma . ' · ' . date('d/m/Y', strtotime($d['ngayDat'])) . ' · ' . $d['khachHang']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label><span>Khách hàng</span><input id="bbh-khach" value="<?= bbh($donHang[$htDon]['khachHang'] ?? ($record['KhachHang'] ?? '')) ?>" readonly placeholder="Tự điền theo đơn hàng"></label>
    <label class="bbh-ht-wide"><span>Lý do hoàn trả <em>*</em></span><textarea name="lyDoHoanTra" rows="2" maxlength="200"><?= bbh($htValue('lyDoHoanTra', 'MoTa')) ?></textarea></label>
</div>

<div class="table-wrap"><table class="bbh-ht">
    <thead><tr><th>Mã biến thể</th><th>Hàng hóa</th><th class="num">Số lượng hoàn trả</th></tr></thead>
    <tbody id="bbh-ht-rows">
        <?php foreach ($htRows as $i => $row): ?><?= $htRow($i, $row) ?><?php endforeach; ?>
        <?php if (!$htRows): ?><tr class="bbh-ht-empty"><td colspan="3" class="muted">Chọn đơn hàng để hiện danh sách hàng.</td></tr><?php endif; ?>
    </tbody>
</table></div>
<p class="bbh-ht-tools"><span class="muted">Hàng hoàn trả và số lượng tự hiện theo đơn hàng đã chọn.</span></p>
<script>window.BBH_DON = <?= json_encode($htDonData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
