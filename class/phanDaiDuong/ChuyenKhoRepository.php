<?php
// ===== ChuyenKhoRepository.php =====
/** Kết quả truy vấn: giữ API fetch()/fetchAll() trên kết nối mysqli dùng chung. */
class ChuyenKhoResult
{
    private $result;
    public function __construct($result)
    {
        $this->result = $result;
    }
    public function fetch()
    {
        return $this->result ? ($this->result->fetch_assoc() ?: false) : false;
    }
    public function fetchAll()
    {
        return $this->result ? $this->result->fetch_all(MYSQLI_ASSOC) : [];
    }
}

/** Truy vấn tham số hóa trên $conn (mysqli) từ class/common/connect.php. */
class ChuyenKhoRepository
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
        return new ChuyenKhoResult($result);
    }
}

