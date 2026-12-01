<h1>Kiểm kê và báo cáo kho</h1>
<style>
.qlk-tabs { display:flex; flex-wrap:wrap; gap:6px; margin:0 0 20px; padding:4px;
    width:fit-content; max-width:100%; background:#e8f0f1; border-radius:10px; }
.qlk-tabs a { padding:9px 15px; border-radius:7px; color:#254851;
    font-weight:600; text-decoration:none; }
.qlk-tabs a[aria-current="page"] { background:#17665e; color:white; }
.qlk-tabs a:focus-visible { outline:3px solid #378c89; outline-offset:2px; }
</style>
<nav class="qlk-tabs" aria-label="Chức năng quản lý kho">
    <a href="?tab=kiem-ke" <?= $tabHienTai === 'kiem-ke' ? 'aria-current="page"' : '' ?>>
        Theo dõi kết quả kiểm kê
    </a>
    <a href="?tab=bao-cao" <?= $tabHienTai === 'bao-cao' ? 'aria-current="page"' : '' ?>>
        Báo cáo tồn kho và nhập/xuất
    </a>
</nav>