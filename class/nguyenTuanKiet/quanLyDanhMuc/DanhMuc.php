<?php

class DanhMuc
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    // Lấy danh sách kho
    public function layDanhSachKho()
    {
        $sql = "SELECT * FROM kho ORDER BY MaKho";

        return $this->conn
            ->query($sql)
            ->fetch_all(MYSQLI_ASSOC);
    }

    // Lấy danh sách danh mục hàng hóa
    public function layDanhSachHangHoa()
    {
        $sql = "SELECT * FROM danhmuchanghoa
                ORDER BY maDanhMuc";

        return $this->conn
            ->query($sql)
            ->fetch_all(MYSQLI_ASSOC);
    }

    // Lấy thông tin một kho
    public function layKho($maKho)
    {
        $sql = "SELECT * FROM kho WHERE MaKho = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $maKho);
        $stmt->execute();

        $data = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        return $data;
    }

    // Lấy thông tin một danh mục hàng hóa
    public function layDanhMucHangHoa($maDanhMuc)
    {
        $sql = "SELECT * FROM danhmuchanghoa
                WHERE maDanhMuc = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $maDanhMuc);
        $stmt->execute();

        $data = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        return $data;
    }

    // Kiểm tra thông tin kho
    public function kiemTraKho($data)
    {
        if (
            $data['TenKho'] === '' ||
            mb_strlen($data['TenKho']) > 100
        ) {
            throw new InvalidArgumentException(
                'Tên kho không hợp lệ.'
            );
        }

        if (!in_array(
            $data['LoaiKho'],
            ['Nguyên liệu', 'Thành phẩm', 'Hàng lỗi'],
            true
        )) {
            throw new InvalidArgumentException(
                'Loại kho không hợp lệ.'
            );
        }

        if (
            !is_numeric($data['SucChua']) ||
            $data['SucChua'] <= 0 ||
            $data['SucChua'] > 2147483647 ||
            !preg_match(
                '/^[0-9]+$/D',
                $data['SucChua']
            )
        ) {
            throw new InvalidArgumentException(
                'Sức chứa kho không hợp lệ.'
            );
        }

        if (
            $data['DiaChi'] === '' ||
            mb_strlen($data['DiaChi']) > 255
        ) {
            throw new InvalidArgumentException(
                'Địa chỉ kho không hợp lệ.'
            );
        }

        if (!in_array(
            $data['TrangThai'],
            ['Hoạt động', 'Ngừng hoạt động'],
            true
        )) {
            throw new InvalidArgumentException(
                'Trạng thái kho không hợp lệ.'
            );
        }
    }

    // Kiểm tra danh mục hàng hóa
    public function kiemTraDanhMuc($data)
    {
        if (
            $data['tenDanhMuc'] === '' ||
            mb_strlen($data['tenDanhMuc']) > 100
        ) {
            throw new InvalidArgumentException(
                'Tên danh mục không hợp lệ.'
            );
        }

        if (mb_strlen($data['moTa']) > 500) {
            throw new InvalidArgumentException(
                'Mô tả không được vượt quá 500 ký tự.'
            );
        }
    }

    // Tự động sinh mã
    private function taoMa($tienTo)
    {
        return $tienTo . strtoupper(
            bin2hex(random_bytes(6))
        );
    }

    // Thêm danh mục kho
    public function themKho($data)
    {
        $this->kiemTraKho($data);

        $maKho = $this->taoMa('K');
        $tenKho = $data['TenKho'];
        $loaiKho = $data['LoaiKho'];
        $sucChua = $data['SucChua'];
        $diaChi = $data['DiaChi'];
        $trangThai = $data['TrangThai'];

        $sql = "INSERT INTO kho
                (
                    MaKho,
                    TenKho,
                    LoaiKho,
                    SucChua,
                    DiaChi,
                    TrangThai
                )
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param(
            "ssssss",
            $maKho,
            $tenKho,
            $loaiKho,
            $sucChua,
            $diaChi,
            $trangThai
        );

        $stmt->execute();
        $stmt->close();

        return $maKho;
    }

    // Sửa danh mục kho
    public function suaKho($maKho, $data)
    {
        $this->kiemTraKho($data);

        if (!$this->layKho($maKho)) {
            throw new InvalidArgumentException(
                'Không tìm thấy kho.'
            );
        }

        $tenKho = $data['TenKho'];
        $loaiKho = $data['LoaiKho'];
        $sucChua = $data['SucChua'];
        $diaChi = $data['DiaChi'];
        $trangThai = $data['TrangThai'];

        $sql = "UPDATE kho SET
                    TenKho = ?,
                    LoaiKho = ?,
                    SucChua = ?,
                    DiaChi = ?,
                    TrangThai = ?
                WHERE MaKho = ?";

        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param(
            "ssssss",
            $tenKho,
            $loaiKho,
            $sucChua,
            $diaChi,
            $trangThai,
            $maKho
        );

        $stmt->execute();
        $stmt->close();
    }

    // Kiểm tra dữ liệu liên quan đến kho
    public function khoCoDuLieu($maKho)
    {
        $sql = "SELECT
                    EXISTS(
                        SELECT 1 FROM tonkho
                        WHERE maKho = ?
                    )
                    OR EXISTS(
                        SELECT 1 FROM vitrikho
                        WHERE maKho = ?
                    )
                    OR EXISTS(
                        SELECT 1 FROM phieukiemke
                        WHERE maKho = ?
                    ) AS coDuLieu";

        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param(
            "sss",
            $maKho,
            $maKho,
            $maKho
        );

        $stmt->execute();

        $data = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        return (int)$data['coDuLieu'] === 1;
    }

    // Xóa danh mục kho
    public function xoaKho($maKho)
    {
        if (!$this->layKho($maKho)) {
            throw new InvalidArgumentException(
                'Không tìm thấy kho.'
            );
        }

        if ($this->khoCoDuLieu($maKho)) {
            throw new InvalidArgumentException(
                'Kho đã phát sinh dữ liệu liên quan, không thể xóa.'
            );
        }

        $sql = "DELETE FROM kho WHERE MaKho = ?";

        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param("s", $maKho);

        try {

            $stmt->execute();

        } catch (mysqli_sql_exception $e) {

            if ((int)$e->getCode() === 1451) {
                throw new InvalidArgumentException(
                    'Kho đang được sử dụng, không thể xóa.'
                );
            }

            throw $e;

        } finally {

            $stmt->close();

        }
    }

    // Thêm danh mục hàng hóa
    public function themDanhMucHangHoa($data)
    {
        $this->kiemTraDanhMuc($data);

        if (!in_array(
            (string) ($data['maloaihang'] ?? ''),
            ['1', '2'],
            true
        )) {
            throw new InvalidArgumentException(
                'Vui lòng chọn loại hàng hợp lệ.'
            );
        }

        $maDanhMuc = $this->taoMa('DM');
        $maLoaiHang = (int) $data['maloaihang'];
        $tenDanhMuc = $data['tenDanhMuc'];
        $moTa = $data['moTa'];

        $sql = "INSERT INTO danhmuchanghoa
                (
                    maDanhMuc,
                    tenDanhMuc,
                    maloaihang,
                    moTa
                )
                VALUES (?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param(
            "ssis",
            $maDanhMuc,
            $tenDanhMuc,
            $maLoaiHang,
            $moTa
        );

        $stmt->execute();
        $stmt->close();

        return $maDanhMuc;
    }

    // Sửa danh mục hàng hóa
    public function suaDanhMucHangHoa(
        $maDanhMuc,
        $data
    ) {
        $this->kiemTraDanhMuc($data);

        if (!$this->layDanhMucHangHoa($maDanhMuc)) {
            throw new InvalidArgumentException(
                'Không tìm thấy danh mục hàng hóa.'
            );
        }

        $tenDanhMuc = $data['tenDanhMuc'];
        $moTa = $data['moTa'];

        $sql = "UPDATE danhmuchanghoa SET
                    tenDanhMuc = ?,
                    moTa = ?
                WHERE maDanhMuc = ?";

        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param(
            "sss",
            $tenDanhMuc,
            $moTa,
            $maDanhMuc
        );

        $stmt->execute();
        $stmt->close();
    }

    // Kiểm tra hàng hóa thuộc danh mục
    public function danhMucCoDuLieu($maDanhMuc)
    {
        $danhMuc = $this->layDanhMucHangHoa($maDanhMuc);

        if (!$danhMuc) {
            return false;
        }

        $tenDanhMuc = $danhMuc['tenDanhMuc'];

        $sql = "SELECT COUNT(*) AS tong
                FROM hanghoa
                WHERE maDanhMuc = ?
                OR (
                    maDanhMuc IS NULL
                    AND DanhMuc = ?
                )";

        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param(
            "ss",
            $maDanhMuc,
            $tenDanhMuc
        );

        $stmt->execute();

        $data = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        return (int)$data['tong'] > 0;
    }

    // Xóa danh mục hàng hóa
    public function xoaDanhMucHangHoa($maDanhMuc)
    {
        if (!$this->layDanhMucHangHoa($maDanhMuc)) {
            throw new InvalidArgumentException(
                'Không tìm thấy danh mục hàng hóa.'
            );
        }

        if ($this->danhMucCoDuLieu($maDanhMuc)) {
            throw new InvalidArgumentException(
                'Danh mục đang có hàng hóa liên quan, không thể xóa.'
            );
        }

        $sql = "DELETE FROM danhmuchanghoa
                WHERE maDanhMuc = ?";

        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param("s", $maDanhMuc);

        try {

            $stmt->execute();

        } catch (mysqli_sql_exception $e) {

            if ((int)$e->getCode() === 1451) {
                throw new InvalidArgumentException(
                    'Danh mục đang được sử dụng.'
                );
            }

            throw $e;

        } finally {

            $stmt->close();

        }
    }
}
