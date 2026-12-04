<?php
declare(strict_types=1);

require_once __DIR__ . '/clskehoachsanxuat.php';

final class CtrlKeHoachSanXuat
{
    private KeHoachSanXuat $model;

    public function __construct(mysqli $db)
    {
        $this->model = new KeHoachSanXuat($db);
    }

    // Lấy dữ liệu trang danh sách
    public function layDanhSach(): array
    {
        return [
            'keHoach' => $this->model->layDanhSachKeHoach(),
            'thongKe' => $this->model->layThongKe()
        ];
    }

    // Lấy dữ liệu cho biểu mẫu
    public function layDuLieuBieuMau(): array
    {
        return [
            'xuong' => $this->model->layXuongSanXuat(),
            'thanhPham' => $this->model->layThanhPham(),
            'nguyenLieu' => $this->model->layNguyenLieu()
        ];
    }

    // Xem chi tiết kế hoạch
    public function xemChiTiet(string $maKeHoach): array
    {
        $keHoach = $this->model->layKeHoach($maKeHoach);

        if (!$keHoach) {
            throw new RuntimeException(
                'Không tìm thấy kế hoạch sản xuất.'
            );
        }

        return [
            'keHoach' => $keHoach,
            'chiTiet' => $this->model->layChiTiet($maKeHoach)
        ];
    }

    // Kiểm tra ngày hợp lệ
    private function kiemTraNgay(string $ngay): bool
    {
        $date = DateTime::createFromFormat('!Y-m-d', $ngay);

        return $date !== false
            && $date->format('Y-m-d') === $ngay;
    }

    // Kiểm tra dữ liệu kế hoạch
    private function kiemTraDuLieu(array $post): array
    {
        $duLieu = [
            'MaXuong' => trim((string) ($post['MaXuong'] ?? '')),
            'MaThanhPham' => (int) ($post['MaThanhPham'] ?? 0),
            'SoLuongThanhPham' => (float) ($post['SoLuongThanhPham'] ?? 0),
            'NgayBatDau' => trim((string) ($post['NgayBatDau'] ?? '')),
            'NgayKetThuc' => trim((string) ($post['NgayKetThuc'] ?? '')),
            'GhiChu' => trim((string) ($post['GhiChu'] ?? ''))
        ];

        if ($duLieu['MaXuong'] === '') {
            throw new InvalidArgumentException(
                'Vui lòng chọn xưởng sản xuất.'
            );
        }

        if ($duLieu['MaThanhPham'] <= 0) {
            throw new InvalidArgumentException(
                'Vui lòng chọn thành phẩm.'
            );
        }

        if (
            !is_finite($duLieu['SoLuongThanhPham'])
            || $duLieu['SoLuongThanhPham'] <= 0
        ) {
            throw new InvalidArgumentException(
                'Số lượng thành phẩm phải lớn hơn 0.'
            );
        }

        if (
            !$this->kiemTraNgay($duLieu['NgayBatDau'])
            || !$this->kiemTraNgay($duLieu['NgayKetThuc'])
        ) {
            throw new InvalidArgumentException(
                'Ngày sản xuất không hợp lệ.'
            );
        }

        if ($duLieu['NgayKetThuc'] < $duLieu['NgayBatDau']) {
            throw new InvalidArgumentException(
                'Ngày kết thúc không được trước ngày bắt đầu.'
            );
        }

        if (mb_strlen($duLieu['GhiChu']) > 500) {
            throw new InvalidArgumentException(
                'Ghi chú không được vượt quá 500 ký tự.'
            );
        }

        $dsXuong = array_column(
            $this->model->layXuongSanXuat(),
            'MaXuong'
        );

        if (!in_array($duLieu['MaXuong'], $dsXuong, true)) {
            throw new InvalidArgumentException(
                'Xưởng sản xuất không tồn tại.'
            );
        }

        $dsThanhPham = array_map(
            'intval',
            array_column(
                $this->model->layThanhPham(),
                'MaThanhPham'
            )
        );

        if (!in_array($duLieu['MaThanhPham'], $dsThanhPham, true)) {
            throw new InvalidArgumentException(
                'Thành phẩm không tồn tại.'
            );
        }

        return $duLieu;
    }

    // Kiểm tra danh sách nguyên liệu
    private function kiemTraNguyenLieu(array $post): array
    {
        $ma = $post['MaNguyenLieu'] ?? [];
        $soLuong = $post['SoLuongCanXuat'] ?? [];

        if (!is_array($ma) || !is_array($soLuong)) {
            throw new InvalidArgumentException(
                'Danh sách nguyên liệu không hợp lệ.'
            );
        }

        $danhSach = [];
        $daChon = [];

        $maHopLe = array_column(
            $this->model->layNguyenLieu(),
            'MaNguyenLieu'
        );

        foreach ($ma as $i => $maNL) {
            $maNL = trim((string) $maNL);
            $sl = (float) ($soLuong[$i] ?? 0);

            if ($maNL === '' && $sl === 0.0) {
                continue;
            }

            if (!in_array($maNL, $maHopLe, true)) {
                throw new InvalidArgumentException(
                    'Nguyên liệu không tồn tại.'
                );
            }

            if (!is_finite($sl) || $sl <= 0) {
                throw new InvalidArgumentException(
                    'Số lượng nguyên liệu phải lớn hơn 0.'
                );
            }

            if (in_array($maNL, $daChon, true)) {
                throw new InvalidArgumentException(
                    'Nguyên liệu không được chọn trùng.'
                );
            }

            $daChon[] = $maNL;

            $danhSach[] = [
                'MaNguyenLieu' => $maNL,
                'SoLuongCanXuat' => $sl
            ];
        }

        if (empty($danhSach)) {
            throw new InvalidArgumentException(
                'Vui lòng chọn ít nhất một nguyên liệu.'
            );
        }

        return $danhSach;
    }

    // Lưu bản nháp
    public function luuBanNhap(array $post): string
    {
        return $this->model->luuKeHoach(
            $this->kiemTraDuLieu($post),
            $this->kiemTraNguyenLieu($post),
            'Bản nháp'
        );
    }

    // Lập và gửi kế hoạch phê duyệt
    public function lapVaGuiPheDuyet(array $post): string
    {
        return $this->model->luuKeHoach(
            $this->kiemTraDuLieu($post),
            $this->kiemTraNguyenLieu($post),
            'Chờ phê duyệt'
        );
    }

    // Cập nhật bản nháp
    public function capNhat(
        string $maKeHoach,
        array $post
    ): void {
        $this->model->capNhatKeHoach(
            $maKeHoach,
            $this->kiemTraDuLieu($post),
            $this->kiemTraNguyenLieu($post)
        );
    }

    // Xóa bản nháp
    public function xoa(string $maKeHoach): void
    {
        $this->model->xoaBanNhap($maKeHoach);
    }

    // Gửi bản nháp phê duyệt
    public function guiPheDuyet(string $maKeHoach): void
    {
        $this->model->guiPheDuyet($maKeHoach);
    }
}
