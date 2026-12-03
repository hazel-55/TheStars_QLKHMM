<?php
/**
 * Lớp truy vấn dùng chung cho các chức năng của Phan Đại Dương
 * (chuyển kho, biên bản hàng lỗi/hoàn trả, lịch sử nhập/xuất).
 * Chạy câu lệnh tham số hóa trên kết nối mysqli $conn từ class/common/connect.php.
 */
if (!class_exists('TruyVan')) {
    class TruyVanKetQua
    {
        private $result;

        public function __construct($result)
        {
            $this->result = $result;
        }

        /** Một dòng (mảng kết hợp) hoặc false. */
        public function fetch()
        {
            return $this->result ? ($this->result->fetch_assoc() ?: false) : false;
        }

        /** Tất cả các dòng. */
        public function fetchAll()
        {
            return $this->result ? $this->result->fetch_all(MYSQLI_ASSOC) : [];
        }
    }

    class TruyVan
    {
        public static function query(mysqli $db, $sql, $params = array())
        {
            $stmt = $db->prepare($sql);
            if ($params) {
                $stmt->bind_param(str_repeat('s', count($params)), ...array_values($params));
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $stmt->close();
            return new TruyVanKetQua($result);
        }

        /**
         * Sinh mã tiếp theo theo dạng TIỀN TỐ + 2 số năm + 4 số thứ tự, giống dữ liệu sẵn có
         * (YCKD260032 -> YCKD260038, BBHT260001 -> BBHT260002, YCCK260002 -> YCCK260003).
         * Gọi bên trong transaction: FOR UPDATE khóa các dòng đã đọc để hai người lưu cùng lúc không bị trùng mã.
         */
        public static function maTiepTheo(mysqli $db, string $bang, string $cot, string $tienTo): string
        {
            $dau = $tienTo . date('y');
            $row = self::query($db, "SELECT MAX(CAST(SUBSTRING(`$cot`, ?) AS UNSIGNED)) AS n FROM `$bang`
                WHERE `$cot` REGEXP ? FOR UPDATE", [strlen($dau) + 1, '^' . $dau . '[0-9]{4}$'])->fetch();
            return $dau . str_pad((string) (((int) ($row['n'] ?? 0)) + 1), 4, '0', STR_PAD_LEFT);
        }

        /**
         * Hiển thị số lượng kiểu Việt Nam. DB lưu decimal(…,3) nên "5.000" là 5 chứ không phải 5000.
         * 5.000 -> "5", 1250.000 -> "1.250", 2.500 -> "2,5"
         */
        public static function soLuong($value): string
        {
            if ($value === null || $value === '') {
                return '—';
            }
            $n = (float) $value;
            $decimals = strlen(rtrim(substr(strrchr(number_format($n, 3, '.', ''), '.'), 1), '0'));
            return number_format($n, $decimals, ',', '.');
        }

        /** Giá trị cho ô nhập số: 10.000 -> "10", 2.500 -> "2.5" (dấu chấm thập phân cho input). */
        public static function soLuongNhap($value): string
        {
            if ($value === null || $value === '') {
                return '';
            }
            $s = number_format((float) $value, 3, '.', '');
            return rtrim(rtrim($s, '0'), '.');
        }
    }
}
