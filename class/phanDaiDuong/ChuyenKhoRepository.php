<?php
/**
 * Truy vấn cho UC chuyển kho (lập + phê duyệt yêu cầu chuyển kho).
 * Dùng lại lớp chung TruyVan; các UC khác (biên bản, lịch sử) gọi thẳng TruyVan.
 */
require_once __DIR__ . '/TruyVan.php';

if (!class_exists('ChuyenKhoRepository')) {
    class ChuyenKhoRepository extends TruyVan
    {
    }
}
