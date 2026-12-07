<?php
const SO_DONG_MOI_TRANG = 8;

function phanTrang(array $duLieu, mixed $trangYeuCau = null): array
{
    $soDongMoiTrang = SO_DONG_MOI_TRANG;
    $tongDong = count($duLieu);
    $tongTrang = max(1, (int) ceil($tongDong / $soDongMoiTrang));
    $trang = 1;

    if ((is_string($trangYeuCau) || is_int($trangYeuCau))
        && ctype_digit((string) $trangYeuCau)) {
        $trang = max(1, min($tongTrang, (int) $trangYeuCau));
    }

    return [
        'duLieu' => array_slice($duLieu, ($trang - 1) * $soDongMoiTrang, $soDongMoiTrang, true),
        'trang' => $trang,
        'tongTrang' => $tongTrang,
    ];
}

function hienThiPhanTrangDong(string $id, string $baseUrl, string $chonDong = ''): void
{
    static $daNapScript = false;
    if (!$daNapScript) {
        $daNapScript = true;
        $version = filemtime(__DIR__ . '/../../assets/js/pagination.js');
        $src = htmlspecialchars(rtrim($baseUrl, '/') . '/assets/js/pagination.js?v=' . $version, ENT_QUOTES, 'UTF-8');
        echo '<script src="', $src, '" defer></script>';
    }
    $id = htmlspecialchars($id, ENT_QUOTES, 'UTF-8');
    echo '<nav id="', $id, '" class="common-pagination" aria-label="Phân trang" data-page-size="',
        SO_DONG_MOI_TRANG, '"';
    if ($chonDong !== '') {
        echo ' data-page-rows="', htmlspecialchars($chonDong, ENT_QUOTES, 'UTF-8'), '"';
    }
    echo ' hidden></nav>';
}

function hienThiPhanTrang(array $phanTrang, array $thamSo = [], string $khoaTrang = 'page', string $viTri = ''): void
{
    $trang = $phanTrang['trang'];
    $tongTrang = $phanTrang['tongTrang'];
    if ($tongTrang <= 1) {
        return;
    }

    $url = static fn (int $soTrang): string => htmlspecialchars(
        '?' . http_build_query(array_replace($thamSo, [$khoaTrang => $soTrang])) . ($viTri === '' ? '' : '#' . rawurlencode($viTri)),
        ENT_QUOTES,
        'UTF-8'
    );
    $cacTrang = array_unique(array_merge(
        [1],
        range(max(1, $trang - 1), min($tongTrang, $trang + 1)),
        [$tongTrang]
    ));
    ?>
    <nav class="common-pagination" aria-label="Phân trang"<?= $viTri === '' ? '' : ' id="' . htmlspecialchars($viTri, ENT_QUOTES, 'UTF-8') . '"' ?>>
        <?php if ($trang > 1): ?>
            <a class="common-pagination-prev" href="<?= $url($trang - 1) ?>" rel="prev" aria-label="Trang trước" title="Trang trước">‹</a>
        <?php endif; ?>
        <div class="common-pagination-pages">
        <?php $trangTruoc = 0; ?>
        <?php foreach ($cacTrang as $soTrang): ?>
            <?php if ($soTrang > $trangTruoc + 1): ?>
                <span aria-hidden="true">…</span>
            <?php endif; ?>
            <?php if ($soTrang === $trang): ?>
                <span aria-current="page" aria-label="Trang <?= $soTrang ?>"><?= $soTrang ?></span>
            <?php else: ?>
                <a href="<?= $url($soTrang) ?>" aria-label="Trang <?= $soTrang ?>"><?= $soTrang ?></a>
            <?php endif; ?>
            <?php $trangTruoc = $soTrang; ?>
        <?php endforeach; ?>
        </div>
        <?php if ($trang < $tongTrang): ?>
            <a class="common-pagination-next" href="<?= $url($trang + 1) ?>" rel="next" aria-label="Trang sau" title="Trang sau">›</a>
        <?php endif; ?>
    </nav>
    <?php
}
