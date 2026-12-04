<?php
/**
 * Phần nhập của biên bản hàng hoàn trả (nhúng trong pages/bien-ban-xu-ly/index.php).
 * Dùng biến của index.php: $record, $details, $thanhPham, $donHang.
 * Mã đơn hàng chọn từ bảng donhangkhachhang; khách hàng tự lấy theo đơn; hàng hoàn trả chỉ gồm hàng có trong đơn.
 */
$htValue = static function (string $field, string $column) use ($record): string {
    if (is_string($_POST[$field] ?? null)) {
        return $_POST[$field];
    }
    return (string) ($record[$column] ?? '');
};
if (is_array($_POST['ht'] ?? null)) {
    $htRows = array_values(array_filter($_POST['ht'], 'is_array'));
} else {
    $htRows = array_map(static fn($r) => [
        'bienThe' => $r['MaBienThe'] ?: $r['MaHang'],
        'sl' => TruyVan::soLuongNhap($r['SoLuong']),
        'ghiChu' => $r['GhiChu'] ?? '',
    ], $details);
}
if (!$htRows) {
    $htRows = [['bienThe' => '', 'sl' => '', 'ghiChu' => '']];
}
$htName = [];
foreach ($thanhPham as $p) {
    $htName[$p['maBienThe']] = $p['TenHang'] . ' · ' . $p['mauSac'] . ' / ' . $p['kichThuoc'] . ' (' . $p['DonViTinh'] . ')';
}
foreach ($details as $d) {
    $htName[$d['MaBienThe'] ?: $d['MaHang']] ??= $d['TenHang'] . ' (' . $d['DonViTinh'] . ')';
}
$htDon = $htValue('maDonHang', 'MaDonHang');
$htDonData = [];
foreach ($donHang as $ma => $d) {
    $hang = [];
    foreach ($d['hang'] as $bt => $h) {
        $hang[$bt] = $h['TenHang'] . ' · ' . $h['mauSac'] . ' / ' . $h['kichThuoc'] . ' (' . $h['DonViTinh'] . ') — đã mua ' . (int) $h['soLuong'];
    }
    $htDonData[$ma] = ['khachHang' => $d['khachHang'], 'hang' => $hang];
}
// Một biến thể có thể nằm ở nhiều đơn với số lượng khác nhau: tên hiển thị lấy theo đơn đang chọn.
foreach ($htDonData[$htDon]['hang'] ?? [] as $bt => $ten) {
    $htName[$bt] = $ten;
}
$htRow = static function ($i, array $row) use ($htName): string {
    $ma = (string) ($row['bienThe'] ?? '');
    return '<tr>'
        . '<td><input name="ht[' . $i . '][bienThe]" list="bbh-thanhpham" value="' . bbh($ma) . '" placeholder="Gõ mã / tên hàng để tìm" autocomplete="off" aria-label="Hàng hoàn trả">'
        . '<small class="bbh-ht-name">' . bbh($htName[$ma] ?? '') . '</small></td>'
        . '<td><input type="number" name="ht[' . $i . '][sl]" min="1" step="1" value="' . bbh($row['sl'] ?? '') . '" aria-label="Số lượng"></td>'
        . '<td><input name="ht[' . $i . '][ghiChu]" maxlength="300" value="' . bbh($row['ghiChu'] ?? '') . '" placeholder="Tình trạng hàng" aria-label="Ghi chú"></td>'
        . '<td><button type="button" class="remove" data-bbh-ht-remove aria-label="Xóa dòng">×</button></td>'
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
    <label><span>Ngày hoàn trả <em>*</em></span><input type="date" name="ngayHoanTra" max="<?= date('Y-m-d') ?>" value="<?= bbh($htValue('ngayHoanTra', 'NgayHoanTra')) ?>"></label>
    <label class="bbh-ht-wide"><span>Lý do hoàn trả <em>*</em></span><textarea name="lyDoHoanTra" rows="2" maxlength="200"><?= bbh($htValue('lyDoHoanTra', 'MoTa')) ?></textarea></label>
</div>

<datalist id="bbh-thanhpham">
    <?php foreach ($htDonData[$htDon]['hang'] ?? [] as $bt => $ten): ?>
        <option value="<?= bbh($bt) ?>"><?= bbh($ten) ?></option>
    <?php endforeach; ?>
</datalist>

<div class="table-wrap"><table class="bbh-ht">
    <thead><tr><th>Hàng hoàn trả (mã biến thể)</th><th>Số lượng</th><th>Ghi chú</th><th></th></tr></thead>
    <tbody id="bbh-ht-rows" data-next="<?= count($htRows) ?>">
        <?php foreach ($htRows as $i => $row): ?><?= $htRow($i, $row) ?><?php endforeach; ?>
    </tbody>
</table></div>
<template id="bbh-ht-template"><?= $htRow('__i__', []) ?></template>
<p class="bbh-ht-tools"><button type="button" id="bbh-ht-add">+ Thêm hàng</button>
    <span class="muted">Chọn đơn hàng trước, sau đó gõ mã hoặc tên hàng và chọn trong danh sách hàng của đơn.</span></p>
<script>window.BBH_DON = <?= json_encode($htDonData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
window.BBH_TEN_HANG = <?= json_encode($htName, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
