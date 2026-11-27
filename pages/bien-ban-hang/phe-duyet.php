<?php
if (!function_exists('bbh')) {
    $query = ['bgd' => '1'];
    if (is_string($_GET['id'] ?? null) && $_GET['id'] !== '') {
        $query['id'] = $_GET['id'];
    }
    header('Location: index.php?' . http_build_query($query), true, 303);
    exit;
}
?>
<section class="card">
    <div class="card-title"><h2>Xử lý biên bản</h2></div>
    <div class="bbh-fields">
        <form method="post" id="bbh-approve">
            <input type="hidden" name="csrf" value="<?= bbh($_SESSION['bbh_csrf']) ?>">
            <button class="primary" type="submit" name="decision" value="DA_DUYET" onclick="return confirm('Phê duyệt biên bản này?')">Phê duyệt</button>
        </form>
        <details <?= ($_POST['decision'] ?? '') === 'TU_CHOI' ? 'open' : '' ?>>
            <summary>Từ chối</summary>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= bbh($_SESSION['bbh_csrf']) ?>">
                <label for="bbh-reason">Lý do từ chối</label>
                <textarea id="bbh-reason" name="reason" rows="3" maxlength="500" required><?= bbh(is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '') ?></textarea>
                <button class="danger" type="submit" name="decision" value="TU_CHOI">Xác nhận từ chối</button>
            </form>
        </details>
    </div>
</section>
