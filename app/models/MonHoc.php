<?php

class MonHoc extends Model
{
    protected string $table = 'mon_hoc';

    /** Dữ liệu rỗng cho form thêm mới (mặc định 3 tín chỉ) */
    public const EMPTY = ['ma_mh' => '', 'ten_mh' => '', 'so_tin_chi' => '3'];

    /** Lấy dữ liệu môn học từ input (VD $_POST) */
    public static function fromInput(array $input): array
    {
        return [
            'ma_mh'      => strtoupper(self::str($input, 'ma_mh')),
            'ten_mh'     => self::str($input, 'ten_mh'),
            'so_tin_chi' => self::str($input, 'so_tin_chi'),
        ];
    }

    /**
     * Kiểm tra dữ liệu. Trả về mảng lỗi dạng ['ten_truong' => 'thông báo'].
     * $isNew = true khi thêm mới (cần kiểm tra trùng mã môn).
     */
    public function validate(array $data, bool $isNew): array
    {
        $errors = [];

        if ($isNew) {
            if ($data['ma_mh'] === '') {
                $errors['ma_mh'] = 'Vui lòng nhập mã môn học.';
            } elseif (!preg_match('/^[A-Z0-9_-]{1,10}$/', $data['ma_mh'])) {
                $errors['ma_mh'] = 'Mã môn tối đa 10 ký tự, chỉ gồm chữ không dấu, số, "-" hoặc "_".';
            } elseif ($this->find($data['ma_mh'])) {
                $errors['ma_mh'] = 'Mã môn học này đã tồn tại.';
            }
        }

        if ($data['ten_mh'] === '') {
            $errors['ten_mh'] = 'Vui lòng nhập tên môn học.';
        } elseif (mb_strlen($data['ten_mh']) > 100) {
            $errors['ten_mh'] = 'Tên môn học tối đa 100 ký tự.';
        }

        $tinChi = filter_var($data['so_tin_chi'], FILTER_VALIDATE_INT);
        if ($tinChi === false || $tinChi < 1 || $tinChi > 10) {
            $errors['so_tin_chi'] = 'Số tín chỉ phải là số nguyên từ 1 đến 10.';
        }

        return $errors;
    }

    /** Danh sách có tìm kiếm + phân trang, kèm số SV đã có điểm */
    public function paginate(string $q, int $page, int $perPage): array
    {
        $where  = '';
        $params = [];
        if ($q !== '') {
            $where   = 'WHERE m.ma_mh LIKE ? OR m.ten_mh LIKE ?';
            $keyword = '%' . $q . '%';
            $params  = [$keyword, $keyword];
        }

        // COUNT(DISTINCT): một SV học lại nhiều kỳ chỉ tính 1 lần
        return $this->paginateQuery(
            "SELECT COUNT(*) FROM mon_hoc m $where",
            "SELECT m.*, COUNT(DISTINCT d.ma_sv) AS so_sv
             FROM mon_hoc m
             LEFT JOIN diem d ON d.ma_mh = m.ma_mh
             $where
             GROUP BY m.ma_mh
             ORDER BY m.ma_mh",
            $params, $page, $perPage
        );
    }

    /** Tất cả các môn (cho ô chọn <select>) */
    public function all(): array
    {
        return $this->db->query('SELECT ma_mh, ten_mh, so_tin_chi FROM mon_hoc ORDER BY ten_mh')->fetchAll();
    }

    public function find(string $maMh): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM mon_hoc WHERE ma_mh = ?');
        $stmt->execute([$maMh]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): void
    {
        $stmt = $this->db->prepare('INSERT INTO mon_hoc (ma_mh, ten_mh, so_tin_chi) VALUES (?, ?, ?)');
        $stmt->execute([$data['ma_mh'], $data['ten_mh'], (int) $data['so_tin_chi']]);
    }

    public function update(string $maMh, array $data): void
    {
        $stmt = $this->db->prepare('UPDATE mon_hoc SET ten_mh = ?, so_tin_chi = ? WHERE ma_mh = ?');
        $stmt->execute([$data['ten_mh'], (int) $data['so_tin_chi'], $maMh]);
    }

    /** Trả về true nếu có dòng bị xóa */
    public function delete(string $maMh): bool
    {
        $stmt = $this->db->prepare('DELETE FROM mon_hoc WHERE ma_mh = ?');
        $stmt->execute([$maMh]);
        return $stmt->rowCount() > 0;
    }

    public function countDiem(string $maMh): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM diem WHERE ma_mh = ?');
        $stmt->execute([$maMh]);
        return (int) $stmt->fetchColumn();
    }
}
