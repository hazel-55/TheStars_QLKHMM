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
    }
}
