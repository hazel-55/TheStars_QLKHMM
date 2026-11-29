<?php

$baseUrl = '/TheStars_QLKHMM';

return [

    'baseUrl' => $baseUrl,

    'roles' => [

        // BAN GIÁM ĐỐC

        'BGD' => [

            'roleName' => 'Ban Giám đốc',

            'items' => [

                [
                    'key' => 'trang-chu',
                    'label' => 'Trang chủ',
                    'url' => $baseUrl . '/index.php',
                    'icon' => '⌂',
                ],

                [
                    'key' => 'quan-ly-danh-muc',
                    'label' => 'Quản lý danh mục kho và hàng hóa',
                    'url' => $baseUrl
                        . '/pages/quan-ly-danh-muc/index.php',
                    'icon' => '▤',
                ],

            ],

        ],

        // BỘ PHẬN KIỂM ĐỊNH

        'KIEM_DINH' => [

            'roleName' => 'Bộ phận Kiểm định',

            'items' => [

                [
                    'key' => 'trang-chu',
                    'label' => 'Trang chủ',
                    'url' => $baseUrl . '/index.php',
                    'icon' => '⌂',
                ],

                [
                    'key' => 'kiem-dinh',
                    'label' => 'Phiếu kiểm định',
                    'url' => $baseUrl
                        . '/pages/kiem-dinh/index.php',
                    'icon' => '▤',
                ],

            ],

        ],

        // QUẢN LÝ KHO

        'QUAN_LY_KHO' => [

            'roleName' => 'Quản lý kho',

            'items' => [

                [
                    'key' => 'trang-chu',
                    'label' => 'Trang chủ',
                    'url' => $baseUrl . '/index.php',
                    'icon' => '⌂',
                ],

                [
                    'key' => 'quan-ly-hang-hoa',
                    'label' => 'Quản lý hàng hóa',
                    'url' => $baseUrl . '/pages/quan-ly-hang-hoa/index.php',
                    'icon' => '▤',
                ],

            ],

        ],

        // NHÂN VIÊN KHO

        'NHAN_VIEN_KHO' => [

            'roleName' => 'Nhân viên kho',

            'items' => [

                [
                    'key' => 'trang-chu',
                    'label' => 'Trang chủ',
                    'url' => $baseUrl . '/index.php',
                    'icon' => '⌂',
                ],

                [
                    'key' => 'quan-ly-hang-hoa',
                    'label' => 'Xem thông tin hàng hóa',
                    'url' => $baseUrl . '/pages/quan-ly-hang-hoa/index.php',
                    'icon' => '▤',
                ],

            ],

        ],

        // BỘ PHẬN MUA HÀNG

        'MUA_HANG' => [

            'roleName' => 'Bộ phận mua hàng',

            'items' => [

                [
                    'key' => 'trang-chu',
                    'label' => 'Trang chủ',
                    'url' => $baseUrl . '/index.php',
                    'icon' => '⌂',
                ],

            ],

        ],

        // KẾ HOẠCH SẢN XUẤT

        'KHSX' => [

            'roleName' => 'Bộ phận Kế hoạch sản xuất',

            'items' => [

                [
                    'key' => 'trang-chu',
                    'label' => 'Trang chủ',
                    'url' => $baseUrl . '/index.php',
                    'icon' => '⌂',
                ],

            ],

        ],

        // QUẢN LÝ XƯỞNG

        'QUAN_LY_XUONG' => [

            'roleName' => 'Quản lý xưởng',

            'items' => [

                [
                    'key' => 'trang-chu',
                    'label' => 'Trang chủ',
                    'url' => $baseUrl . '/index.php',
                    'icon' => '⌂',
                ],

                [
                    'key' => 'xuat-nguyen-lieu',
                    'label' => 'Lập yêu cầu xuất nguyên liệu',
                    'url' => $baseUrl
                        . '/pages/xuat_nguyenlieu/index.php',
                    'icon' => '▤',
                ],

            ],

        ],

        // BAN KIỂM KÊ

        'BKK' => [

            'roleName' => 'Ban kiểm kê',

            'items' => [

                [
                    'key' => 'trang-chu',
                    'label' => 'Trang chủ',
                    'url' => $baseUrl . '/index.php',
                    'icon' => '⌂',
                ],

            ],

        ],

        // BỘ PHẬN BÁN HÀNG

        'BAN_HANG' => [

            'roleName' => 'Bộ phận bán hàng',

            'items' => [

                [
                    'key' => 'trang-chu',
                    'label' => 'Trang chủ',
                    'url' => $baseUrl . '/index.php',
                    'icon' => '⌂',
                ],

            ],

        ],

    ],

    // CHỨC NĂNG CHUNG CỦA NGƯỜI DÙNG

    'bottomItems' => [

        [
            'key' => 'thong-tin-ca-nhan',

            'label' => 'Thông tin cá nhân',

            'url' => $baseUrl
                . '/pages/thong-tin-ca-nhan/'
                . 'thong-tin-ca-nhan.php?mode=view',

            'icon' => '○',
        ],

    ],

];
