<?php
declare(strict_types=1);

require_once __DIR__.'/clsdatHang.php';

final class CtrlDuyDatHang
{
    public function __construct(public DuyDatHang $model)
    {
    }

    public function ids(mixed $raw): array
    {
        if (!is_array($raw) || count($raw) > 200) {
            throw new InvalidArgumentException(
                'Danh sách kế hoạch không hợp lệ.'
            );
        }

        $ids = [];

        foreach ($raw as $id) {
            if (!is_string($id) ||
                !preg_match('/^[A-Za-z0-9_-]{1,20}$/D', $id)) {
                throw new InvalidArgumentException(
                    'Mã kế hoạch không hợp lệ.'
                );
            }

            $ids[] = $id;
        }

        return array_values(array_unique($ids));
    }

    public function save(string $id, array $post, bool $send): string
    {
        $ids = $this->ids($post['plans'] ?? []);

        if (!$ids) {
            throw new InvalidArgumentException(
                'Chọn ít nhất một kế hoạch.'
            );
        }

        $sup = $post['supplier'] ?? [];

        if (!is_array($sup)) {
            throw new InvalidArgumentException(
                'Nhà cung cấp không hợp lệ.'
            );
        }

        return $this->model->save($id, $ids, $sup, $send);
    }
}
