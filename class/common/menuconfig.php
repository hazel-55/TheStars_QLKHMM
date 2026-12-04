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
                    'url' => $baseUrl . '/pages/quan-ly-danh-muc/index.php',
                    'icon' => '▤',
                ],

                [
                    'key' => 'phe-duyet-ke-hoach-san-xuat',
                    'label' => 'Phê duyệt kế hoạch sản xuất',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/phe-duyet-ke-hoach-san-xuat/index.php',
                    'icon' => '▤',
                ],

                [
                    'key' => 'phe-duyet-chuyen-kho',
                    'label' => 'Phê duyệt yêu cầu chuyển kho',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/phe-duyet-chuyen-kho/index.php',
                    'icon' => '▤',
                ],

                [
                    'key' => 'phe-duyet-bien-ban-xu-ly',
                    'label' => 'Phê duyệt biên bản xử lý hàng lỗi/hoàn trả',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/phe-duyet-bien-ban-xu-ly/index.php',
                    'icon' => '▤',
                ],

                [
                    'key' => 'phe-duyet-kiem-ke',
                    'label' => 'Phê duyệt phiếu kiểm kê',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/phe-duyet-kiem-ke/index.php',
                    'icon' => '▤',
                ],

                [
                    'key' => 'bao-cao-tong-quan',
                    'label' => 'Báo cáo thống kê tổng quan',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/bao-cao-tong-quan/index.php',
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
                    'url' => $baseUrl . '/pages/kiem-dinh/index.php',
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

                [
                    'key' => 'dieu-phoi-kho',
                    'label' => 'Điều phối vị trí và phân công nhập/xuất kho',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/dieu-phoi-kho/index.php',
                    'icon' => '▤',
                ],

                [
                    'key' => 'quan-ly-phieu-kho',
                    'label' => 'Quản lý phiếu xuất/nhập/chuyển kho',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/quan-ly-phieu-kho/index.php',
                    'icon' => '▤',
                ],

                [
                    'key' => 'chuyen-kho',
                    'label' => 'Lập yêu cầu chuyển kho',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/chuyen-kho/index.php',
                    'icon' => '▤',
                ],

                [
                    'key' => 'bien-ban-xu-ly',
                    'label' => 'Lập biên bản xử lý hàng lỗi/hoàn trả',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/bien-ban-xu-ly/index.php',
                    'icon' => '▤',
                ],

                [
                    'key' => 'theo-doi-ket-qua-kiem-ke',
                    'label' => 'Theo dõi kết quả kiểm kê',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/theo-doi-ket-qua-kiem-ke/index.php',
                    'icon' => '▤',
                ],

                [
                    'key' => 'bao-cao-ton-kho',
                    'label' => 'Báo cáo tồn kho và thống kê nhập/xuất',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/bao-cao-ton-kho/index.php',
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

                [
                    'key' => 'tiep-nhan-lenh-dp',
                    'label' => 'Lệnh điều phối nhập/xuất kho',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/tiep-nhan-lenh-dp/index.php',
                    'icon' => '▤',
                ],

                [
                    'key' => 'lap-phieu-nhap-xuat',
                    'label' => 'Lập phiếu xuất/nhập',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/lap-phieu-nhap-xuat/index.php',
                    'icon' => '▤',
                ],

                [
                    'key' => 'lich-su-nhap-xuat',
                    'label' => 'Lịch sử phiếu xuất/nhập',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/lich-su-nhap-xuat/index.php',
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

                [
                    'key' => 'dat-hang-nha-cung-cap',
                    'label' => 'Lập phiếu đặt hàng gửi nhà cung cấp',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/dat-hang-nha-cung-cap/index.php',
                    'icon' => '▤',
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

                [
                    'key' => 'ke-hoach-san-xuat',
                    'label' => 'Lập kế hoạch sản xuất',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/ke-hoach-san-xuat/index.php',
                    'icon' => '▤',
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
                    'url' => $baseUrl . '/pages/xuat_nguyenlieu/index.php',
                    'icon' => '▤',
                ],

                [
                    'key' => 'nhap-thanh-pham',
                    'label' => 'Lập phiếu yêu cầu nhập thành phẩm',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/nhap-thanh-pham/index.php',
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

                [
                    'key' => 'lap-phieu-kiem-ke',
                    'label' => 'Lập phiếu kiểm kê',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/lap-phieu-kiem-ke/index.php',
                    'icon' => '▤',
                ],

            ],

        ],

        // BỘ PHẬN BÁN HÀNG

        'BO_PHAN_BAN_HANG' => [

            'roleName' => 'Bán hàng',

            'items' => [

                [
                    'key' => 'trang-chu',
                    'label' => 'Trang chủ',
                    'url' => $baseUrl . '/index.php',
                    'icon' => '⌂',
                ],

                [
                    'key' => 'xuat-thanh-pham',
                    'label' => 'Lập yêu cầu xuất thành phẩm theo đơn đặt hàng',
                    // Đường dẫn đề xuất, đối chiếu với trang hiện có trong dự án.
                    'url' => $baseUrl . '/pages/xuat-thanh-pham/index.php',
                    'icon' => '▤',
                ],

            ],

        ],

    ],

    // CHỨC NĂNG CHUNG CỦA NGƯỜI DÙNG

    'bottomItems' => [

        [
            'key' => 'thong-tin-ca-nhan',
            'label' => 'Thông tin cá nhân',
            'url' => $baseUrl . '/pages/thong-tin-ca-nhan/thong-tin-ca-nhan.php?mode=view',
            'icon' => '○',
        ],

    ],

];
