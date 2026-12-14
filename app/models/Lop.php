<?php

class Lop extends Model
{
    protected string $table = 'lop';

    /** Dữ liệu rỗng cho form thêm mới */
    public const EMPTY = ['ma_lop' => '', 'ten_lop' => '', 'nganh' => '', 'nam_nhap_hoc' => ''];

    /** Lấy dữ liệu lớp từ input (VD $_POST) */
    public static function fromInput(array $input): array
    {
        return [
            'ma_lop'       => strtoupper(self::str($input, 'ma_lop')),
            'ten_lop'      => self::str($input, 'ten_lop'),
            'nganh'        => self::str($input, 'nganh'),
            'nam_nhap_hoc' => self::str($input, 'nam_nhap_hoc'),
        ];
    }

    /**
     * Kiểm tra dữ liệu. Trả về mảng lỗi dạng ['ten_truong' => 'thông báo'].
     * $isNew = true khi thêm mới (cần kiểm tra trùng mã lớp).
     */
    public function validate(array $data, bool $isNew): array
    {
        $errors = [];

        if ($isNew) {
            if ($data['ma_lop'] === '') {
                $errors['ma_lop'] = 'Vui lòng nhập mã lớp.';
            } elseif (!preg_match('/^[A-Z0-9_-]{1,10}$/', $data['ma_lop'])) {
                $errors['ma_lop'] = 'Mã lớp tối đa 10 ký tự, chỉ gồm chữ không dấu, số, "-" hoặc "_".';
            } elseif ($this->find($data['ma_lop'])) {
                $errors['ma_lop'] = 'Mã lớp này đã tồn tại.';
            }
        }

        if ($data['ten_lop'] === '') {
            $errors['ten_lop'] = 'Vui lòng nhập tên lớp.';
        } elseif (mb_strlen($data['ten_lop']) > 100) {
            $errors['ten_lop'] = 'Tên lớp tối đa 100 ký tự.';
        }

        if (mb_strlen($data['nganh']) > 100) {
            $errors['nganh'] = 'Tên ngành tối đa 100 ký tự.';
        }

        if ($data['nam_nhap_hoc'] !== '') {
            $nam = filter_var($data['nam_nhap_hoc'], FILTER_VALIDATE_INT);
            if ($nam === false || $nam < 2000 || $nam > (int) date('Y') + 1) {
                $errors['nam_nhap_hoc'] = 'Năm nhập học không hợp lệ.';
            }
        }

        return $errors;
    }

    /** Danh sách có tìm kiếm + phân trang, kèm sĩ số */
    public function paginate(string $q, int $page, int $perPage): array
    {
        $where  = '';
        $params = [];
        if ($q !== '') {
            $where   = 'WHERE l.ma_lop LIKE ? OR l.ten_lop LIKE ? OR l.nganh LIKE ?';
            $keyword = '%' . $q . '%';
            $params  = [$keyword, $keyword, $keyword];
        }

        return $this->paginateQuery(
            "SELECT COUNT(*) FROM lop l $where",
            "SELECT l.*, COUNT(s.ma_sv) AS si_so
             FROM lop l
             LEFT JOIN sinhvien s ON s.ma_lop = l.ma_lop
             $where
             GROUP BY l.ma_lop
             ORDER BY l.ma_lop",
            $params, $page, $perPage
        );
    }

    /** Sĩ số tất cả các lớp (cho dashboard) */
    public function siSoTheoLop(): array
    {
        return $this->db->query(
            'SELECT l.ma_lop, l.ten_lop, COUNT(s.ma_sv) AS si_so
             FROM lop l
             LEFT JOIN sinhvien s ON s.ma_lop = l.ma_lop
             GROUP BY l.ma_lop, l.ten_lop
             ORDER BY l.ma_lop'
        )->fetchAll();
    }

    /** Tất cả các lớp (cho ô chọn <select>) */
    public function all(): array
    {
        return $this->db->query('SELECT ma_lop, ten_lop FROM lop ORDER BY ma_lop')->fetchAll();
    }

    public function find(string $maLop): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM lop WHERE ma_lop = ?');
        $stmt->execute([$maLop]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): void
    {
        $stmt = $this->db->prepare('INSERT INTO lop (ma_lop, ten_lop, nganh, nam_nhap_hoc) VALUES (?, ?, ?, ?)');
        $stmt->execute([
            $data['ma_lop'],
            $data['ten_lop'],
            self::nullIfEmpty($data['nganh']),
            self::nullIfEmpty($data['nam_nhap_hoc']),
        ]);
    }

    public function update(string $maLop, array $data): void
    {
        $stmt = $this->db->prepare('UPDATE lop SET ten_lop = ?, nganh = ?, nam_nhap_hoc = ? WHERE ma_lop = ?');
        $stmt->execute([
            $data['ten_lop'],
            self::nullIfEmpty($data['nganh']),
            self::nullIfEmpty($data['nam_nhap_hoc']),
            $maLop,
        ]);
    }

    /** Trả về true nếu có dòng bị xóa */
    public function delete(string $maLop): bool
    {
        $stmt = $this->db->prepare('DELETE FROM lop WHERE ma_lop = ?');
        $stmt->execute([$maLop]);
        return $stmt->rowCount() > 0;
    }

    public function countSinhVien(string $maLop): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM sinhvien WHERE ma_lop = ?');
        $stmt->execute([$maLop]);
        return (int) $stmt->fetchColumn();
    }
}
