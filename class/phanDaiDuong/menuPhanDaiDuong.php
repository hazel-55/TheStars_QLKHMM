<?php
/**
 * Menu sidebar cho các trang của Phan Đại Dương.
 * Sidebar vẫn vẽ bằng renderSidebar() trong components/layout/sidebar.php;
 * file này chỉ chuẩn bị danh sách mục menu:
 *   - Lấy mục menu của vai trò từ class/common/menuconfig.php (menu chung của nhóm).
 *   - Bổ sung mục của Dương nếu menu chung CHƯA có (so theo key) -> không bị trùng.
 */
if (!function_exists('menuPhanDaiDuong')) {
    /**
     * @param string $vaiTro QUAN_LY_KHO | BGD | NHAN_VIEN_KHO
     * @return array ['items' => [...], 'roleName' => string, 'baseUrl' => string, 'bottomItems' => [...]]
     */
    function menuPhanDaiDuong(string $vaiTro): array
    {
        $config = require __DIR__ . '/../common/menuconfig.php';
        // Đường dẫn gốc theo tên thư mục project thật (TheStars_QLKHMM, TheStars_QLKHMM-main...).
        $baseUrl = '/' . basename(dirname(__DIR__, 2));
        $configBase = rtrim((string) ($config['baseUrl'] ?? ''), '/');

        $tenVaiTro = [
            'QUAN_LY_KHO' => 'Quản lý kho',
            'BGD' => 'Ban Giám đốc',
            'NHAN_VIEN_KHO' => 'Nhân viên kho',
        ];
        $mucCuaDuong = [
            'QUAN_LY_KHO' => [
                ['key' => 'chuyen-kho', 'label' => 'Lập yêu cầu chuyển kho', 'url' => '/pages/chuyen-kho/index.php', 'icon' => '⇄'],
                ['key' => 'bien-ban-hang', 'label' => 'Lập biên bản xử lý hàng lỗi/hoàn trả', 'url' => '/pages/bien-ban-hang/index.php', 'icon' => '▤'],
            ],
            'BGD' => [
                ['key' => 'phe-duyet-chuyen-kho', 'label' => 'Phê duyệt yêu cầu chuyển kho', 'url' => '/pages/phe-duyet-chuyen-kho/index.php', 'icon' => '⇄'],
                ['key' => 'phe-duyet-bien-ban', 'label' => 'Phê duyệt biên bản xử lý hàng lỗi', 'url' => '/pages/phe-duyet-bien-ban/index.php', 'icon' => '✓'],
            ],
            'NHAN_VIEN_KHO' => [
                ['key' => 'lich-su-nhap-xuat', 'label' => 'Lịch sử phiếu nhập / xuất', 'url' => '/pages/lich-su-nhap-xuat/index.php', 'icon' => '▤'],
            ],
        ];

        $role = $config['roles'][$vaiTro] ?? [];
        $items = $role['items'] ?? [
            ['key' => 'trang-chu', 'label' => 'Trang chủ', 'url' => $configBase . '/index.php', 'icon' => '⌂'],
        ];

        // Menu chung ghi sẵn baseUrl '/TheStars_QLKHMM': đổi sang thư mục thật đang chạy.
        foreach ($items as &$item) {
            if ($configBase !== '' && strpos($item['url'], $configBase . '/') === 0) {
                $item['url'] = $baseUrl . substr($item['url'], strlen($configBase));
            }
        }
        unset($item);

        $daCo = array_column($items, 'key');
        foreach ($mucCuaDuong[$vaiTro] ?? [] as $muc) {
            if (!in_array($muc['key'], $daCo, true)) {
                $muc['url'] = $baseUrl . $muc['url'];
                $items[] = $muc;
            }
        }

        return [
            'items' => $items,
            'roleName' => $role['roleName'] ?? ($tenVaiTro[$vaiTro] ?? $vaiTro),
            'baseUrl' => $baseUrl,
            'bottomItems' => $config['bottomItems'] ?? [],
        ];
    }
}
