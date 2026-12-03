<?php
require __DIR__ . '/bootstrap.php';
$maNguoiDung = kienRequireSession('BKK');
try {
    $model = new clsLapPhieuKiemKe(kienDb());
    $user = kienUser($model, $maNguoiDung);
} catch (Throwable $e) {
    http_response_code(500);
    error_log($e->getMessage());
    exit('Không kết nối được CSDL kiểm kê. Kiểm tra WAMP, SQL và kết nối chung class/common/connect.php và .env.');
}

$error = '';
$errorTarget = [];
$submitted = [];
$packedPost = $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_SERVER['HTTP_X_KIEM_KE_FORM'] ?? '') === '1';
$uploadLimits = [
    'post' => ini_parse_quantity((string) ini_get('post_max_size')),
    'file' => min(5 * 1024 * 1024, ini_parse_quantity((string) ini_get('upload_max_filesize'))),
    'count' => (int) ini_get('max_file_uploads'),
];
$ma = trim((string)($_GET['ma'] ?? $_POST['maPhieu'] ?? ''));
$phieu = null;
try {
    if ($ma !== '') {
        $phieu = $model->layPhieu($ma, $user['maNguoiDung']);
        if ($phieu === null) throw new InvalidArgumentException('Phiếu không tồn tại hoặc không thuộc quyền của bạn.');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($packedPost && $uploadLimits['post'] > 0
            && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $uploadLimits['post']) {
            throw new InvalidArgumentException('Phiếu và tệp đính kèm vượt giới hạn tải lên. Hãy lưu nháp với ít tệp hơn, rồi mở lại để thêm tiếp.');
        }
        kienVerifyCsrf();
        if ($phieu !== null && $phieu['trangThai'] !== 'Nháp') throw new InvalidArgumentException('Phiếu đã gửi, không thể sửa.');
        $form = $_POST;
        if ($packedPost) {
            $items = json_decode((string) ($_POST['itemsJson'] ?? ''), true);
            if (!is_array($items) || count($items) !== (int) ($_POST['rowCount'] ?? -1)) {
                throw new InvalidArgumentException('Máy chủ chưa nhận đủ các dòng kiểm kê. Hãy thử lưu lại.');
            }
            // PHP có thể bỏ qua tệp vượt max_file_uploads trong khi vẫn nhận các trường văn bản.
            $received = $_FILES['evidence']['error'] ?? [];
            $expectedFiles = 0;
            foreach ($items as $key => $item) {
                if (!is_array($item) || !isset($item['fileCount']) || !is_int($item['fileCount'])
                    || !is_array($received[$key] ?? [])
                    || $item['fileCount'] !== count($received[$key] ?? [])) {
                    throw new KienFieldError('Máy chủ chưa nhận đủ minh chứng.', 'file', (string) $key);
                }
                $expectedFiles += $item['fileCount'];
            }
            if ($expectedFiles > $uploadLimits['count'] || array_diff_key($received, $items)) {
                throw new InvalidArgumentException('Số tệp minh chứng vượt giới hạn hoặc không khớp dòng kiểm kê.');
            }
            $form['items'] = $items;
        }
        $id = $model->luu($user['maNguoiDung'], $form);
        $status = ($_POST['hanhDong'] ?? '') === 'gui' ? 'gui' : 'nhap';
        $redirect = 'index.php?ok=' . $status . '&ma=' . rawurlencode($id);
        if ($packedPost) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['redirect' => $redirect]);
            exit;
        }
        header('Location: ' . $redirect);
        exit;
    }
} catch (InvalidArgumentException $e) {
    $error = $e->getMessage();
    if ($e instanceof KienFieldError) {
        $errorTarget = ['sku' => $e->sku, 'field' => $e->field];
    }
    $submitted = $_POST;
} catch (Throwable $e) {
    error_log('Kiểm kê: '.$e->getMessage());
    $error = 'Không thể lưu phiếu kiểm kê. Dữ liệu chưa được gửi; vui lòng kiểm tra WAMP/CSDL.';
    $submitted = $_POST;
}
if ($packedPost) {
    http_response_code(422);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['error' => $error] + $errorTarget, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
$readonly = $phieu !== null && $phieu['trangThai'] !== 'Nháp';
$chosenKho = (string)($submitted['maKho'] ?? ($phieu['maKho'] ?? ($_GET['kho'] ?? '')));
$allWarehouses = $model->kho();
$goods = [];
if ($chosenKho !== '') {
    try {$goods = $model->layHangTon($chosenKho);}
    catch (Throwable $e) {error_log($e->getMessage()); $error = $error ?: 'Không lấy được hàng hóa trong kho đã chọn.';}
}
$previous = $phieu['chiTiet'] ?? [];
$goods = $readonly ? $previous : ($goods + $previous);
$postedItems = is_array($submitted['items'] ?? null) ? $submitted['items'] : [];
$positions = $chosenKho !== '' && $goods ? $model->viTriHang($chosenKho) : [];
$title = $phieu ? 'Chi tiết phiếu ' . $phieu['maPhieuKiemKe'] : 'Lập phiếu kiểm kê';
kienRenderLayout($title, $user['hoTen'], 'BKK', 'lap-phieu-kiem-ke', $menuConfig);
$cssVersion = filemtime(__DIR__ . '/../../assets/css/lap-phieu-kiem-ke.css');
?>
<link rel="stylesheet" href="<?=kienH($baseUrl . '/assets/css/lap-phieu-kiem-ke.css?v=' . $cssVersion)?>">
<main class="app-main"><div class="kk-page">
  <div class="kk-title">
    <div><p class="kk-overline">BAN KIỂM KÊ · THE STARS</p><h1><?=kienH($title)?></h1><p class="kk-muted">Đối chiếu số lượng kiểm đếm thực tế với tồn kho trên hệ thống.</p></div>
    <a href="index.php" class="kk-btn">← Danh sách phiếu</a>
  </div>
  <?php if ($error): ?><div class="kk-alert error" role="alert"><?=kienH($error)?></div><?php endif; ?>
  <?php if ($readonly): ?><div class="kk-alert info">Phiếu đang ở trạng thái <strong><?=kienH($phieu['trangThai'])?></strong>. Chỉ được xem, không được chỉnh sửa hoặc gửi lại.</div><?php endif; ?>
  <section class="kk-card">
    <div class="kk-card-head"><h2>1. Thông tin phiếu</h2><span><?= $phieu ? kienH($phieu['maPhieuKiemKe']) : 'Phiếu mới' ?></span></div>
    <?php if (!$phieu): ?>
    <form method="get" class="kk-warehouse-select"><label for="warehouse">Chọn kho cần kiểm kê <b class="kk-required">*</b></label>
      <div class="kk-inline"><select name="kho" id="warehouse" required><option value="">-- Chọn kho đang hoạt động --</option>
        <?php foreach($allWarehouses as $w): ?><option value="<?=kienH($w['maKho'])?>" <?=$chosenKho===$w['maKho']?'selected':''?>><?=kienH($w['maKho'].' — '.$w['tenKho'].' ('.$w['loaiKho'].')')?></option><?php endforeach; ?>
      </select><button class="kk-btn kk-primary" type="submit">Lấy hàng trong kho</button></div>
    </form>
    <?php else: ?><div class="kk-details"><div><span>Kho</span><strong><?=kienH($phieu['tenKho'])?></strong></div><div><span>Người lập</span><strong><?=kienH($user['hoTen'])?></strong></div><div><span>Ngày lập</span><strong><?=kienH($phieu['thoiGianLap'])?></strong></div><div><span>Trạng thái</span><strong><?=kienH($phieu['trangThai'])?></strong></div></div><?php endif; ?>
  </section>
  <?php if ($chosenKho !== '' && $goods): ?>
  <form method="post" enctype="multipart/form-data" id="kiemke-form" novalidate
        data-post-limit="<?=$uploadLimits['post']?>" data-file-limit="<?=$uploadLimits['file']?>" data-file-count="<?=$uploadLimits['count']?>">
    <input type="hidden" name="csrf" value="<?=kienH(kienCsrf())?>">
    <input type="hidden" name="maKho" value="<?=kienH($chosenKho)?>">
    <input type="hidden" name="maPhieu" value="<?=kienH($phieu['maPhieuKiemKe']??'')?>">
    <input type="hidden" name="phienBan" value="<?= (int)($phieu['phienBan']??0) ?>">
    <section class="kk-card">
      <div class="kk-card-head"><h2>2. Hàng hóa và kết quả kiểm kê</h2><span><?=count($goods)?> dòng tồn kho</span></div>
      <div class="kk-help">Nhập số không âm, tối đa 3 chữ số thập phân, dùng dấu chấm (ví dụ 1250.125). Mỗi biến thể là một dòng trong kho. <strong>Số thực tế</strong> là số kiểm đếm trước tiêu hủy. Chênh lệch = (thực tế − tiêu hủy) − tồn hệ thống.</div>
      <div class="kk-toolbar">
        <label class="kk-search-label">Tìm hàng <input id="kk-search" type="search" placeholder="Tên, mã hàng, biến thể hoặc vị trí" autocomplete="off"></label>
        <label>Bộ lọc <select id="kk-filter"><option value="">Tất cả</option><option value="unchecked">Chưa kiểm</option><option value="delta">Có chênh lệch</option><option value="destroyed">Có tiêu hủy</option><option value="missing">Thiếu giải trình</option></select></label>
        <div class="kk-pager" id="kk-pager" hidden><button type="button" class="kk-btn kk-small" id="kk-prev">Trước</button><span id="kk-page-count" aria-live="polite"></span><button type="button" class="kk-btn kk-small" id="kk-next">Sau</button></div>
      </div>
      <div class="kk-progress" aria-live="polite">
        <span>Đã kiểm <b id="metric-count">0</b></span>
        <span>Chưa kiểm <b id="metric-unchecked"><?=count($goods)?></b></span>
        <span>Thiếu giải trình <b id="metric-missing">0</b></span>
      </div>
      <noscript><p class="kk-alert error">Bật JavaScript để phân trang và lưu phiếu kiểm kê.</p></noscript>
      <div class="kk-scroll"><table class="kk-table kk-goods"><thead><tr><th>Chọn</th><th>Hàng hóa / Biến thể</th><th>Tồn đã chốt</th><th>Thực đếm</th><th>Tiêu hủy</th><th>Ảnh đính kèm</th><th>Tình trạng hàng hóa</th><th>Còn lại</th><th>Chênh lệch</th><th>Giải trình</th></tr></thead>
      <tbody>
      <?php foreach ($goods as $key=>$g):
        $v = $postedItems[$key] ?? ($previous[$key] ?? []);
        $isSelected = isset($submitted['items']) ? !empty($v['selected']) : isset($previous[$key]);
        $actual = (string)($v['soLuongThucTe']??'');
        $destroyed = (string)($v['soLuongHangLoiTieuHuy']??'0');
        $oldEvidence = $phieu['minhChung'][(string)($previous[$key]['maChiTiet']??'')] ?? [];
        $rowVersion = (string)($previous[$key]['phienBanTonLucChot']??$g['phienBanTon']);
        $stock = $previous[$key]['soLuongTonHeThong']??$g['soLuongTon'];
        $position = $positions[$key] ?? '';
        $attrs = $readonly ? 'readonly' : '';
      ?>
        <tr class="kk-item-row" data-key="<?=kienH($key)?>" data-stock="<?=kienH($stock)?>" data-version="<?=kienH($rowVersion)?>"
            data-search="<?=kienH($g['tenHangHoa'].' '.$g['maHangHoa'].' '.$g['maBienThe'].' '.$position)?>" hidden>
          <td><input class="kk-select" type="checkbox" <?=$isSelected ? 'checked' : ''?> <?=$readonly ? 'disabled' : ''?> aria-label="Chọn biến thể <?=kienH($key)?> vào phiếu"></td>
          <td><b><?=kienH($g['tenHangHoa'])?></b><small><?=kienH($g['maHangHoa'].' / '.$g['maBienThe'])?></small>
              <small><?=kienH(implode(' · ', array_filter([$g['mauSac'], $g['kichThuoc'], $position])))?></small></td>
          <td class="kk-num"><?=kienH(kienDinhDangSo($stock))?> <?=kienH($g['donViTinh'])?></td>
          <td><input class="kk-number kk-actual" type="text" inputmode="decimal" maxlength="23" data-field="soLuongThucTe" value="<?=kienH($actual)?>" <?=$attrs?> aria-label="Số lượng thực đếm <?=kienH($key)?>"></td>
          <td><input class="kk-number kk-destroyed" type="text" inputmode="decimal" maxlength="23" data-field="soLuongHangLoiTieuHuy" value="<?=kienH($destroyed)?>" <?=$attrs?> aria-label="Số lượng tiêu hủy <?=kienH($key)?>"></td>
          <td><button class="kk-btn kk-small kk-evidence-button" type="button" data-open="files">Ảnh <span class="kk-file-count"><?=count($oldEvidence)?></span></button></td>
          <td>
            <div class="kk-condition-editor">
              <input class="kk-condition" type="text" maxlength="255" data-field="tinhTrangHangHoa" value="<?=kienH($v['tinhTrangHangHoa']??'')?>" <?=$attrs?> aria-label="Tình trạng hàng hóa <?=kienH($key)?>">
              <?php if (!$readonly): ?>
                <label class="kk-normal-choice"><input class="kk-select" type="checkbox" data-condition-normal
                  <?=trim((string)($v['tinhTrangHangHoa'] ?? '')) === 'Bình thường' ? 'checked' : ''?>
                  aria-label="Bình thường cho biến thể <?=kienH($key)?>"> Bình thường</label>
              <?php endif; ?>
            </div>
          </td>
          <td class="kk-num kk-remaining">—</td>
          <td class="kk-num kk-difference">—</td>
          <td>
            <button class="kk-btn kk-small" type="button" data-open="explain">Giải trình</button>
            <small class="kk-missing" hidden>Thiếu giải trình</small>
            <dialog class="kk-line-dialog" aria-label="Biên bản giải trình <?=kienH($key)?>">
              <div class="kk-dialog-head"><h2>Biên bản giải trình · <?=kienH($key)?></h2><button class="kk-btn kk-small" type="button" data-close aria-label="Đóng biên bản giải trình">×</button></div>
              <p><?=kienH($g['tenHangHoa'])?></p>
              <p class="kk-line-summary"></p>
              <div class="kk-fields">
                <label>Lý do chênh lệch<textarea maxlength="500" data-field="lyDoChenhLech" rows="2" <?=$attrs?>><?=kienH($v['lyDoChenhLech']??'')?></textarea></label>
                <label>Lý do tiêu hủy<textarea maxlength="500" data-field="lyDoTieuHuy" rows="2" <?=$attrs?>><?=kienH($v['lyDoTieuHuy']??'')?></textarea></label>
                <label>Hình thức tiêu hủy<input maxlength="255" data-field="hinhThucTieuHuy" value="<?=kienH($v['hinhThucTieuHuy']??'')?>" <?=$attrs?>></label>
                <label class="kk-field-wide">Nội dung giải trình<textarea maxlength="2000" rows="3" data-field="noiDungGiaiTrinh" <?=$attrs?>><?=kienH($v['noiDungGiaiTrinh']??'')?></textarea></label>
              </div>
              <section class="kk-evidence" aria-label="Ảnh và tệp minh chứng" data-saved="<?=count($oldEvidence)?>">
                <?php if (!$readonly): ?>
                <label>Loại minh chứng <select data-field="loaiMinhChung"><option>Ảnh</option><option>Biên bản</option><option>Tài liệu khác</option></select></label>
                <label>Tệp JPG, PNG hoặc PDF
                  <small>Tối đa <?=kienH(round($uploadLimits['file'] / 1048576, 2))?> MB/tệp và <?=$uploadLimits['count']?> tệp mỗi lần lưu.</small>
                  <input class="kk-file" type="file" multiple accept=".jpg,.jpeg,.png,.pdf">
                </label>
                <ul class="kk-pending-files"></ul>
                <div><button type="button" class="kk-btn kk-small" data-clear-files hidden>Bỏ tệp mới</button></div>
                <?php endif; ?>
                <?php if ($oldEvidence): ?><div class="kk-old-evidence"><b>Minh chứng đã lưu:</b>
                  <?php foreach($oldEvidence as $ev): ?><a href="tai-tep.php?id=<?=(int)$ev['maMinhChung']?>" target="_blank" rel="noopener"><?=kienH($ev['tenMinhChung'])?></a><?php endforeach; ?>
                </div><?php elseif ($readonly): ?><p>Chưa có minh chứng.</p><?php endif; ?>
              </section>
              <?php if (!$readonly): ?>
              <div class="kk-dialog-actions">
                <button type="button" class="kk-btn kk-cancel" data-cancel>Hủy</button>
                <button type="button" class="kk-btn kk-confirm" data-confirm>Xác nhận</button>
              </div>
              <?php endif; ?>
            </dialog>
          </td>
        </tr>
      <?php endforeach; ?>
      <tr id="kk-empty" hidden><td class="kk-empty" colspan="10">Không có dòng khớp bộ lọc.</td></tr>
      </tbody></table></div>
    </section>
    <section class="kk-card"><div class="kk-card-head"><h2>3. Tổng hợp kiểm kê</h2></div>
      <label class="kk-label">Biên bản giải trình tổng thể <span class="kk-muted">(bắt buộc khi có chênh lệch hoặc tiêu hủy)</span>
        <textarea name="giaiTrinhTongThe" maxlength="2000" rows="4" placeholder="Tổng hợp nguyên nhân kiểm kê thừa/thiếu và cách xử lý hàng lỗi" <?=$readonly?'disabled':''?>><?=kienH($submitted['giaiTrinhTongThe']??($phieu['bienBan']['noiDungGiaiTrinh']??''))?></textarea>
      </label>
      <label class="kk-label">Ghi chú chung<textarea name="ghiChu" maxlength="500" rows="3" placeholder="Ghi chú thêm cho phiếu kiểm kê" <?=$readonly?'disabled':''?>><?=kienH($submitted['ghiChu']??($phieu['ghiChu']??''))?></textarea></label>
    </section>
    <?php if (!$readonly): ?>
    <div class="kk-action-bar">
      <div id="kk-form-error" role="alert" hidden><strong>Cần kiểm tra lại</strong><ul></ul></div>
      <button class="kk-btn" type="submit" name="hanhDong" value="nhap" disabled>Lưu bản nháp</button>
      <button class="kk-btn kk-primary" type="submit" name="hanhDong" value="gui" disabled>Gửi phê duyệt</button>
    </div>
    <?php endif; ?>
  </form>
  <?php elseif ($chosenKho !== ''): ?><div class="kk-alert info">Kho này chưa có tồn kho hoạt động để kiểm kê. Vui lòng chọn kho khác.</div>
  <?php else: ?><div class="kk-alert info">Bắt đầu bằng việc chọn một kho hoạt động để tải danh sách hàng hóa.</div><?php endif; ?>
</div></main>
<script src="<?=kienH($baseUrl.'/assets/js/lap-phieu-kiem-ke.js?v=6')?>" defer></script>
<?php renderFooter(); ?>
