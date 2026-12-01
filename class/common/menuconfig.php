<?php
$baseUrl = '/TheStars_QLKHMM';
return [
    'baseUrl' => $baseUrl,
    'roles' => [
        'KIEM_DINH' => [
            'roleName' => 'Bộ phận Kiểm định',
            'items' => [
                ['key' => 'trang-chu', 'label' => 'Trang chủ', 'url' => $baseUrl . '/pages/trang-chu/index.php', 'icon' => '⌂'],
                ['key' => 'kiem-dinh', 'label' => 'Phiếu kiểm định', 'url' => $baseUrl . '/pages/kiem-dinh/index.php', 'icon' => '▤'],
            ],
        ],
        'QUAN_LY_KHO' => [
            'roleName' => 'Quản lý kho',
            'items' => [
                [
                    'key' => 'trang-chu',
                    'label' => 'Trang chủ',
                    'url' => $baseUrl . '/pages/trang-chu/index.php',
                    'icon' => '⌂'
                ],
                [
                    'key' => 'dieu-phoi-kho',
                    'label' => 'Lập lệnh điều phối',
                    'url' => $baseUrl . '/pages/dieu-phoi-kho/index.php',
                    'icon' => '▤'
                ],
            ],
        ],

        'NHAN_VIEN_KHO' => [
            'roleName' => 'Nhân viên kho',
            'items' => [
                [
                    'key' => 'trang-chu',
                    'label' => 'Trang chủ',
                    'url' => $baseUrl . '/pages/trang-chu/index.php',
                    'icon' => '⌂'
                ],
                [
                    'key' => 'tiep-nhan-lenh-dp',
                    'label' => 'Tiếp nhận lệnh điều phối',
                    'url' => $baseUrl . '/pages/tiep-nhan-lenh-dp/index.php',
                    'icon' => '▤'
                ],
            ],
        ],

        'MUA_HANG' => [
            'roleName' => 'Bộ phận mua hàng',
            'items' => [
                ['key' => 'trang-chu', 'label' => 'Trang chủ', 'url' => $baseUrl . '/pages/trang-chu/index.php', 'icon' => '⌂'],
            ],
        ],
        'KHSX' => [
            'roleName' => 'Bộ phận Kế hoạch sản xuất',
            'items' => [
                ['key' => 'trang-chu', 'label' => 'Trang chủ', 'url' => $baseUrl . '/pages/trang-chu/index.php', 'icon' => '⌂'],
            ],
        ],
        'QUAN_LY_XUONG' => [
            'roleName' => 'Quản lý xưởng',
            'items' => [
<<<<<<< HEAD
                [
                    'key' => 'trang-chu',
                    'label' => 'Trang chủ',
                    'url' => $baseUrl . '/pages/trang-chu/index.php',
                    'icon' => '⌂'
                ],
                [
                    'key' => 'xuat-nguyen-lieu',
                    'label' => 'Lập yêu cầu xuất nguyên liệu',
                    'url' => $baseUrl . '/pages/xuat_nguyenlieu/index.php',
                    'icon' => '▤'
                ],
            ],

        ],
        'BO_PHAN_BAN_HANG' => [
            'roleName' => 'Bộ phận bán hàng',
            'items' => [
                ['key' => 'trang-chu', 'label' => 'Trang chủ', 'url' => $baseUrl . '/pages/trang-chu/index.php', 'icon' => '⌂'],
                ['key' => 'xuat-thanh-pham', 'label' => 'Lập yêu cầu xuất thành phẩm', 'url' => $baseUrl . '/pages/xuat-thanh-pham/index.php', 'icon' => '▤'],
=======
                ['key' => 'trang-chu', 'label' => 'Trang chủ', 'url' => $baseUrl . '/pages/trang-chu/index.php', 'icon' => '⌂'],
                ['key' => 'xuat-nguyen-lieu', 'label' => 'Lập yêu cầu xuất nguyên liệu', 'url' => $baseUrl . '/pages/xuat_nguyenlieu/index.php', 'icon' => '▤'],
>>>>>>> origin/Duong
            ],
        ],
    ],
    'bottomItems' => [],
];
