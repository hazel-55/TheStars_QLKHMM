<?php
/**
 * UC Lập yêu cầu chuyển kho - truy vấn kho và hàng hóa ĐANG CÓ TỒN trong một kho.
 * Số lượng khả dụng = TonKho.soLuongTon (không dùng soLuongGiuCho).
 */
require_once __DIR__ . '/ChuyenKhoRepository.php';

class HangTrongKho
{
    /** Trạng thái "đang hoạt động" đang được ghi theo nhiều kiểu trong CSDL chung. */
    const KHO_HOAT_DONG = "k.TrangThai IN ('HOAT_DONG','Hoạt động','Hoat dong')";
    const HANG_HOAT_DONG = "(hh.trangThai IS NULL OR hh.trangThai IN ('HOAT_DONG','Hoạt động','Hoat dong'))
        AND bt.trangThai IN ('HOAT_DONG','Hoạt động','Hoat dong')";

    /** Danh sách kho đang hoạt động, kèm loại kho. */
    public static function danhSachKho(mysqli $db)
    {
        return ChuyenKhoRepository::query($db,
            'SELECT k.MaKho AS maKho, k.TenKho AS tenKho, k.LoaiKho AS loaiKho
             FROM kho k WHERE ' . self::KHO_HOAT_DONG . ' ORDER BY k.LoaiKho, k.MaKho')->fetchAll();
    }

    /** Một kho đang hoạt động (hoặc false). */
    public static function kho(mysqli $db, $maKho)
    {
        return ChuyenKhoRepository::query($db,
            'SELECT k.MaKho AS maKho, k.TenKho AS tenKho, k.LoaiKho AS loaiKho
             FROM kho k WHERE k.MaKho=? AND ' . self::KHO_HOAT_DONG, [$maKho])->fetch();
    }

    /**
     * So sánh loại kho: bỏ dấu, không phân biệt hoa thường
     * ("Nguyên liệu" = "Nguyen lieu"), giống cách JS so sánh ở trình duyệt.
     */
    public static function cungLoai($a, $b)
    {
        return self::chuanHoa($a) !== '' && self::chuanHoa($a) === self::chuanHoa($b);
    }

    public static function chuanHoa($s)
    {
        $s = mb_strtolower(trim((string) $s), 'UTF-8');
        $s = str_replace('đ', 'd', $s);
        if (class_exists('Normalizer')) {
            $s = preg_replace('/\p{Mn}+/u', '', Normalizer::normalize($s, Normalizer::FORM_D));
        } else {
            $s = strtr($s, [
                'à'=>'a','á'=>'a','ả'=>'a','ã'=>'a','ạ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ẳ'=>'a','ẵ'=>'a','ặ'=>'a',
                'â'=>'a','ầ'=>'a','ấ'=>'a','ẩ'=>'a','ẫ'=>'a','ậ'=>'a','è'=>'e','é'=>'e','ẻ'=>'e','ẽ'=>'e','ẹ'=>'e',
                'ê'=>'e','ề'=>'e','ế'=>'e','ể'=>'e','ễ'=>'e','ệ'=>'e','ì'=>'i','í'=>'i','ỉ'=>'i','ĩ'=>'i','ị'=>'i',
                'ò'=>'o','ó'=>'o','ỏ'=>'o','õ'=>'o','ọ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ổ'=>'o','ỗ'=>'o','ộ'=>'o',
                'ơ'=>'o','ờ'=>'o','ớ'=>'o','ở'=>'o','ỡ'=>'o','ợ'=>'o','ù'=>'u','ú'=>'u','ủ'=>'u','ũ'=>'u','ụ'=>'u',
                'ư'=>'u','ừ'=>'u','ứ'=>'u','ử'=>'u','ữ'=>'u','ự'=>'u','ỳ'=>'y','ý'=>'y','ỷ'=>'y','ỹ'=>'y','ỵ'=>'y',
            ]);
        }
        return preg_replace('/\s+/', ' ', $s);
    }

    /**
     * Tìm hàng có tồn > 0 trong kho, phân trang phía server.
     * @return array ['items'=>[], 'total'=>int, 'page'=>int, 'pageSize'=>int]
     */
    public static function timKiem(mysqli $db, $maKho, $q = '', $page = 1, $pageSize = 10)
    {
        $page = max(1, (int) $page);
        $pageSize = min(50, max(5, (int) $pageSize));
        $where = 'tk.maKho=? AND tk.soLuongTon > 0 AND ' . self::HANG_HOAT_DONG;
        $params = [$maKho];
        $q = trim((string) $q);
        if ($q !== '') {
            // Mỗi từ khóa phải khớp ít nhất một cột (gõ "ao trang M" vẫn tìm được).
            foreach (array_slice(preg_split('/\s+/u', $q), 0, 5) as $word) {
                $like = '%' . addcslashes($word, '%_\\') . '%';
                $where .= ' AND (bt.maBienThe LIKE ? OR hh.MaHang LIKE ? OR hh.TenHang LIKE ? OR bt.mauSac LIKE ? OR bt.kichThuoc LIKE ?)';
                array_push($params, $like, $like, $like, $like, $like);
            }
        }
        $from = ' FROM tonkho tk
                  JOIN bienthehanghoa bt ON bt.maBienThe = tk.maBienThe
                  JOIN hanghoa hh ON hh.MaHang = bt.maHangHoa
                  WHERE ' . $where;
        $total = (int) ChuyenKhoRepository::query($db, 'SELECT COUNT(*) AS n' . $from, $params)->fetch()['n'];
        $offset = ($page - 1) * $pageSize;
        $items = ChuyenKhoRepository::query($db,
            'SELECT bt.maBienThe, hh.MaHang AS maHang, hh.TenHang AS tenHangHoa, bt.mauSac, bt.kichThuoc,
                    hh.DonViTinh AS donViTinh, tk.soLuongTon AS available'
            . $from . ' ORDER BY hh.TenHang, bt.maBienThe LIMIT ' . $pageSize . ' OFFSET ' . $offset,
            $params)->fetchAll();
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pageSize' => $pageSize];
    }

    /**
     * Thông tin các biến thể (để hiển thị lại dòng đã chọn khi sửa/xem phiếu).
     * available = tồn hiện tại tại kho xuất (0 nếu kho không có hàng này).
     */
    public static function thongTin(mysqli $db, $maKho, array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('strval', $ids), 'strlen')));
        if (!$ids)
            return [];
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = ChuyenKhoRepository::query($db,
            "SELECT bt.maBienThe, hh.MaHang AS maHang, hh.TenHang AS tenHangHoa, bt.mauSac, bt.kichThuoc,
                    hh.DonViTinh AS donViTinh, COALESCE(tk.soLuongTon, 0) AS available
             FROM bienthehanghoa bt
             JOIN hanghoa hh ON hh.MaHang = bt.maHangHoa
             LEFT JOIN tonkho tk ON tk.maBienThe = bt.maBienThe AND tk.maKho = ?
             WHERE bt.maBienThe IN ($in)", array_merge([$maKho], $ids))->fetchAll();
        $map = [];
        foreach ($rows as $r)
            $map[$r['maBienThe']] = $r;
        return $map;
    }
}
