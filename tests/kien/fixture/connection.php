<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
function kienDb(): mysqli
{
    static $db;
    $name = getenv('KIEN_SUITE_DB');
    if (!preg_match('/^kien_test_[a-f0-9]{16}$/D', (string)$name)) {
        throw new RuntimeException('Thiếu database riêng của lần chạy.');
    }
    if (!$db) {
        $db = new mysqli('127.0.0.1', getenv('KIEN_TEST_USER'), getenv('KIEN_TEST_PASS'), $name, 3306);
        $db->set_charset('utf8mb4');
    }
    return $db;
}
