<?php
/**
 * Phần nhập của biên bản hàng hoàn trả (nhúng trong pages/bien-ban-xu-ly/index.php).
 * Dùng biến của index.php: $record, $details, $thanhPham.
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
$htRow = static function ($i, array $row) use ($htName): string {
    $ma = (string) ($row['bienThe'] ?? '');
    return '<tr>'
        . '<td><input name="ht[' . $i . '][bienThe]" list="bbh-thanhpham" value="' . bbh($ma) . '" placeholder="Gõ mã / tên hàng để tìm" autocomplete="off" aria-label="Hàng hoàn trả">'
        . '<small class="bbh-ht-name">' . bbh($htName[$ma] ?? '') . '</small></td>'
        . '<td><input type="number" name="ht[' . $i . '][sl]" min="0.001" step="any" value="' . bbh($row['sl'] ?? '') . '" aria-label="Số lượng"></td>'
        . '<td><input name="ht[' . $i . '][ghiChu]" maxlength="300" value="' . bbh($row['ghiChu'] ?? '') . '" placeholder="Tình trạng hàng" aria-label="Ghi chú"></td>'
        . '<td><button type="button" class="remove" data-bbh-ht-remove aria-label="Xóa dòng">×</button></td>'
        . '</tr>';
};
?>
<div class="bbh-ht-head">
    <label>Mã đơn hàng <em>*</em><input name="maDonHang" maxlength="30" value="<?= bbh($htValue('maDonHang', 'MaDonHang')) ?>" placeholder="VD: DHKH911"></label>
    <label>Khách hàng <em>*</em><input name="khachHang" maxlength="100" value="<?= bbh($htValue('khachHang', 'KhachHang')) ?>"></label>
    <label>Ngày hoàn trả <em>*</em><input type="date" name="ngayHoanTra" max="<?= date('Y-m-d') ?>" value="<?= bbh($htValue('ngayHoanTra', 'NgayHoanTra')) ?>"></label>
    <label class="bbh-ht-wide">Lý do hoàn trả <em>*</em><textarea name="lyDoHoanTra" rows="2" maxlength="200"><?= bbh($htValue('lyDoHoanTra', 'MoTa')) ?></textarea></label>
</div>

<datalist id="bbh-thanhpham">
    <?php foreach ($thanhPham as $p): ?>
        <option value="<?= bbh($p['maBienThe']) ?>"><?= bbh($htName[$p['maBienThe']]) ?></option>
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
    <span class="muted">Gõ mã hoặc tên hàng rồi chọn trong danh sách gợi ý.</span></p>
<script>window.BBH_TEN_HANG = <?= json_encode($htName, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
