<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../../class/tranTrungKien/lapPhieuKiemKe/db.php';
require_once __DIR__ . '/../../class/tranTrungKien/lapPhieuKiemKe/clsLapPhieuKiemKe.php';
require_once __DIR__ . '/../../components/layout/header.php';
require_once __DIR__ . '/../../components/layout/sidebar.php';
require_once __DIR__ . '/../../components/layout/footer.php';
$menuConfig = require __DIR__ . '/../../class/common/menuconfig.php';
$baseUrl = $menuConfig['baseUrl'];
function kienH($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function kienCsrf(): string {
    if (empty($_SESSION['kien_csrf'])) $_SESSION['kien_csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['kien_csrf'];
}
function kienVerifyCsrf(): void {
    if (kiemCsrfSafe() === '' || !isset($_POST['csrf']) || !hash_equals(kiemCsrfSafe(), (string)$_POST['csrf'])) {
        throw new InvalidArgumentException('Mã xác nhận không hợp lệ, hãy tải lại trang.');
    }
}
function kiemCsrfSafe(): string {return (string)($_SESSION['kien_csrf'] ?? '');}
function kienRequireSession(string $role): string
{
    global $baseUrl;
    header('Cache-Control: no-store');

    $id = $_SESSION['maNguoiDung'] ?? '';
    if (empty($_SESSION['daDangNhap']) || !is_string($id) || $id === '') {
        header('Location: ' . $baseUrl . '/index.php');
        exit;
    }

    $now = time();
    $lastActivity = $_SESSION['thoiGianHoatDong'] ?? $_SESSION['thoiGianDangNhap'] ?? $now;
    if ($now - $lastActivity >= 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: ' . $baseUrl . '/index.php?phienHetHan=1');
        exit;
    }

    if (($_SESSION['vaiTro'] ?? '') !== $role) {
        kienForbidden();
    }

    return $id;
}

function kienForbidden(): never
{
    http_response_code(403);
    exit('Bạn không có quyền truy cập chức năng này.');
}

function kienConfirmUser(?array $user): array
{
    if (!$user) {
        kienForbidden();
    }

    $_SESSION['thoiGianHoatDong'] = time();
    return $user;
}

function kienUser(clsLapPhieuKiemKe $model, string $id): array
{
    $user = $model->nguoiDung($id);
    return kienConfirmUser(($user['vaiTro'] ?? '') === 'BKK' ? $user : null);
}

function kienRenderLayout(string $title, string $name, string $role, string $activeMenu, array $menu): void
{
    $roleConfig = $menu['roles'][$role];
    renderHeader($title, $name, $roleConfig['roleName'], $menu['baseUrl']);
    renderSidebar($roleConfig['items'], $activeMenu, $roleConfig['roleName'], $menu['bottomItems'] ?? []);
}

function kienLayoutStart(string $title, array $user, array $menu, string $baseUrl): void {
    kienRenderLayout($title, $user['hoTen'], 'BKK', 'lap-phieu-kiem-ke', $menu);
    echo '<link rel="stylesheet" href="'.kienH($baseUrl.'/assets/css/lap-phieu-kiem-ke.css?v=1').'">';
}
