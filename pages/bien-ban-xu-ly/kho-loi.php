<?php $phuongAnChon = array_diff_key(BienBanHang::PHUONG_AN, ['SUA_CHUA' => true, 'TAI_CHE' => true]); ?>
<div class="bbh-filters" data-bbh-filters="bbh-stock">
    <label>Tìm hàng<input type="search" data-bbh-field="search" placeholder="Mã hoặc tên hàng (VD: KBT0061, chỉ may)"></label>
    <label>Kho<select data-bbh-field="kho"><option value="">Tất cả</option><?php foreach (array_unique(array_column($stock, 'TenKho', 'maKho')) as $key => $label): ?><option value="<?= bbh($key) ?>"><?= bbh($label) ?></option><?php endforeach; ?></select></label>
    <label>Loại hàng<select data-bbh-field="loaihang"><option value="">Tất cả</option><option>Thành phẩm</option><option>Nguyên phụ liệu</option></select></label>
    <label>Danh mục<select data-bbh-field="danhmuc"><option value="">Tất cả</option><?php foreach (array_unique(array_filter(array_column($stock, 'DanhMuc'))) as $label): ?><option><?= bbh($label) ?></option><?php endforeach; ?></select></label>
    <label>Trạng thái kiểm định<select data-bbh-field="kiemdinh"><option value="">Tất cả</option><option value="co">Có kết quả</option><option value="chua">Chưa có kết quả</option></select></label>
    <label>Vị trí<input type="search" data-bbh-field="vitri" placeholder="Mã vị trí"></label>
    <div class="bbh-filter-actions">
        <button type="button" class="primary" data-bbh-search>Tìm</button>
        <button type="button" data-bbh-reset>Xóa lọc</button>
    </div>
</div>
<div class="table-wrap"><table class="bbh-stock">
    <thead><tr><th>Chọn</th><th>Hàng hóa / Biến thể</th><th>Kho / Vị trí</th><th>Tồn</th><th>Tình trạng</th><th>Kiểm định gần nhất theo mã hàng</th><th>Số lượng xử lý</th><th>Phương án</th><th>Lý do</th><th>Ghi chú</th></tr></thead>
    <tbody id="bbh-stock">
    <?php foreach ($stock as $row):
        $key = $row['maKho'] . ':' . $row['maBienThe'];
        $prefix = 'rows[' . $key . ']';
        $item = is_array($saved[$key] ?? null) ? $saved[$key] : [];
    ?>
        <tr data-kiemdinh="<?= $row['KetQuaKD'] ? 'co' : 'chua' ?>" data-kho="<?= bbh($row['maKho']) ?>" data-danhmuc="<?= bbh($row['DanhMuc']) ?>" data-loaihang="<?= bbh($row['LoaiHang']) ?>" data-vitri="<?= bbh($row['ViTri']) ?>">
            <td><input type="checkbox" name="<?= bbh($prefix) ?>[chon]" value="1" aria-label="Chọn <?= bbh($row['maBienThe']) ?>" <?= ($item['chon'] ?? '') === '1' ? 'checked' : '' ?>></td>
            <td><b><?= bbh($row['MaHang']) ?> · <?= bbh($row['TenHang']) ?></b><br><?= bbh($row['maBienThe']) ?> · <?= bbh($row['mauSac']) ?> / <?= bbh($row['kichThuoc']) ?><br><?= bbh($row['DanhMuc']) ?></td>
            <td><?= bbh($row['TenKho']) ?><br><?= bbh($row['ViTri'] ?? 'Chưa có vị trí') ?></td>
            <td><?= bbh(TruyVan::soLuong($row['soLuongTon'])) ?> <?= bbh($row['DonViTinh']) ?></td>
            <td><?= bbh($row['TinhTrang'] ?? 'Chưa ghi nhận') ?></td>
            <td><?= bbh($row['KetQuaKD'] ?? 'Chưa có kết quả') ?></td>
            <td><input name="<?= bbh($prefix) ?>[sl]" type="number" min="1" step="1" inputmode="numeric" aria-label="Số lượng <?= bbh($row['maBienThe']) ?>" value="<?= bbh(is_string($item['sl'] ?? null) ? $item['sl'] : '') ?>"></td>
            <td><select name="<?= bbh($prefix) ?>[phuongAn]" aria-label="Phương án <?= bbh($row['maBienThe']) ?>"><option value="">Chọn</option><?php foreach ($phuongAnChon as $code => $label): ?><option value="<?= bbh($code) ?>" <?= ($item['phuongAn'] ?? '') === $code ? 'selected' : '' ?>><?= bbh($label) ?></option><?php endforeach; ?></select></td>
            <td><input name="<?= bbh($prefix) ?>[lyDo]" maxlength="200" aria-label="Lý do <?= bbh($row['maBienThe']) ?>" value="<?= bbh(is_string($item['lyDo'] ?? null) ? $item['lyDo'] : '') ?>"></td>
            <td><input name="<?= bbh($prefix) ?>[ghiChu]" maxlength="300" aria-label="Ghi chú <?= bbh($row['maBienThe']) ?>" value="<?= bbh(is_string($item['ghiChu'] ?? null) ? $item['ghiChu'] : '') ?>"></td>
        </tr>
    <?php unset($saved[$key]); endforeach; ?>
    </tbody>
</table></div>
<p class="empty" data-bbh-empty="bbh-stock" <?= $stock ? 'hidden' : '' ?>>Không có hàng hóa phù hợp.</p>
<?php hienThiPhanTrangDong('bbh-stock-pages', $baseUrl); ?>
<?php if ($saved): ?>
    <p class="notice">Các dòng sau không còn trong tồn kho lỗi và sẽ được bỏ khỏi bản nháp khi lưu: <?= bbh(implode(', ', array_keys($saved))) ?>.</p>
<?php endif; ?>
