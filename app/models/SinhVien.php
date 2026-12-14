<?php

class SinhVien extends Model
{
    protected string $table = 'sinhvien';

    public const GIOI_TINH = ['Nam', 'Nữ', 'Khác'];

    /** Dữ liệu rỗng cho form thêm mới */
    public const EMPTY = [
        'ma_sv' => '', 'ho_ten' => '', 'ngay_sinh' => '', 'gioi_tinh' => '',
        'email' => '', 'so_dt' => '', 'dia_chi' => '', 'ma_lop' => '',
    ];

    /** Lấy dữ liệu sinh viên từ input (VD $_POST) */
    public static function fromInput(array $input): array
    {
        return [
            'ma_sv'     => strtoupper(self::str($input, 'ma_sv')),
            'ho_ten'    => self::str($input, 'ho_ten'),
            'ngay_sinh' => self::str($input, 'ngay_sinh'),
            'gioi_tinh' => self::str($input, 'gioi_tinh'),
            'ma_lop'    => self::str($input, 'ma_lop'),
        ] + self::contactFromInput($input);
    }

    /** Chỉ lấy các trường liên hệ (sinh viên được tự sửa) */
    public static function contactFromInput(array $input): array
    {
        return [
            'email'   => strtolower(self::str($input, 'email')),
            'so_dt'   => self::str($input, 'so_dt'),
            'dia_chi' => self::str($input, 'dia_chi'),
        ];
    }

    /** Mật khẩu mặc định = ngày sinh dạng ddmmyyyy (VD 2004-05-15 -> 15052004) */
    public static function defaultPassword(string $ngaySinh): string
    {
        return date('dmY', strtotime($ngaySinh));
    }

    /**
     * Kiểm tra dữ liệu. Trả về mảng lỗi dạng ['ten_truong' => 'thông báo'].
     * $isNew = true khi thêm mới (cần kiểm tra trùng mã SV và trùng tên đăng nhập).
     */
    public function validate(array $data, bool $isNew): array
    {
        $errors = [];

        if ($isNew) {
            if ($data['ma_sv'] === '') {
                $errors['ma_sv'] = 'Vui lòng nhập mã sinh viên.';
            } elseif (!preg_match('/^[A-Z0-9_-]{1,10}$/', $data['ma_sv'])) {
                $errors['ma_sv'] = 'Mã SV tối đa 10 ký tự, chỉ gồm chữ không dấu, số, "-" hoặc "_".';
            } elseif ($this->find($data['ma_sv'])) {
                $errors['ma_sv'] = 'Mã sinh viên này đã tồn tại.';
            } elseif ((new TaiKhoan())->usernameExists($data['ma_sv'])) {
                // Tên đăng nhập của SV = mã SV, nên không được trùng tài khoản khác (VD 'admin')
                $errors['ma_sv'] = 'Mã này trùng với tên đăng nhập của một tài khoản khác.';
            }
        }

        if ($data['ho_ten'] === '') {
            $errors['ho_ten'] = 'Vui lòng nhập họ tên.';
        } elseif (mb_strlen($data['ho_ten']) > 100) {
            $errors['ho_ten'] = 'Họ tên tối đa 100 ký tự.';
        }

        // Ngày sinh bắt buộc vì dùng làm mật khẩu mặc định
        $date = DateTime::createFromFormat('!Y-m-d', $data['ngay_sinh']);
        if ($data['ngay_sinh'] === '') {
            $errors['ngay_sinh'] = 'Vui lòng nhập ngày sinh.';
        } elseif (!$date || $date->format('Y-m-d') !== $data['ngay_sinh']) {
            $errors['ngay_sinh'] = 'Ngày sinh không hợp lệ.';
        } elseif ((int) $date->format('Y') < 1950 || (int) $date->format('Y') > (int) date('Y') - 15) {
            $errors['ngay_sinh'] = 'Năm sinh phải từ 1950 và sinh viên đủ 15 tuổi.';
        }

        if ($data['gioi_tinh'] !== '' && !in_array($data['gioi_tinh'], self::GIOI_TINH, true)) {
            $errors['gioi_tinh'] = 'Giới tính không hợp lệ.';
        }

        if ($data['ma_lop'] === '') {
            $errors['ma_lop'] = 'Vui lòng chọn lớp.';
        } elseif (!(new Lop())->find($data['ma_lop'])) {
            $errors['ma_lop'] = 'Lớp không tồn tại.';
        }

        return $errors + $this->validateContact($data, $data['ma_sv']);
    }

    /** Kiểm tra email / số điện thoại / địa chỉ */
    public function validateContact(array $data, string $maSv): array
    {
        $errors = [];

        if ($data['email'] !== '') {
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100) {
                $errors['email'] = 'Email không hợp lệ.';
            } else {
                $stmt = $this->db->prepare('SELECT 1 FROM sinhvien WHERE email = ? AND ma_sv <> ?');
                $stmt->execute([$data['email'], $maSv]);
                if ($stmt->fetchColumn()) {
                    $errors['email'] = 'Email này đã được sinh viên khác sử dụng.';
                }
            }
        }

        if ($data['so_dt'] !== '' && !preg_match('/^0\d{9,10}$/', $data['so_dt'])) {
            $errors['so_dt'] = 'Số điện thoại gồm 10-11 chữ số, bắt đầu bằng 0.';
        }

        if (mb_strlen($data['dia_chi']) > 200) {
            $errors['dia_chi'] = 'Địa chỉ tối đa 200 ký tự.';
        }

        return $errors;
    }

    /** Điều kiện lọc dùng chung cho danh sách và xuất CSV */
    private function filterClause(string $q, string $maLop): array
    {
        $conds  = [];
        $params = [];

        if ($maLop !== '') {
            $conds[]  = 's.ma_lop = ?';
            $params[] = $maLop;
        }
        if ($q !== '') {
            $conds[] = '(s.ma_sv LIKE ? OR s.ho_ten LIKE ? OR s.email LIKE ?)';
            $keyword = '%' . $q . '%';
            array_push($params, $keyword, $keyword, $keyword);
        }

        return [$conds ? 'WHERE ' . implode(' AND ', $conds) : '', $params];
    }

    /** Danh sách có tìm kiếm + lọc theo lớp + phân trang */
    public function paginate(string $q, string $maLop, int $page, int $perPage): array
    {
        [$where, $params] = $this->filterClause($q, $maLop);

        return $this->paginateQuery(
            "SELECT COUNT(*) FROM sinhvien s $where",
            "SELECT s.*, l.ten_lop FROM sinhvien s JOIN lop l ON l.ma_lop = s.ma_lop $where ORDER BY s.ma_sv",
            $params, $page, $perPage
        );
    }

    /** Toàn bộ kết quả lọc (không phân trang) để xuất CSV */
    public function search(string $q, string $maLop): array
    {
        [$where, $params] = $this->filterClause($q, $maLop);

        $stmt = $this->db->prepare(
            "SELECT s.*, l.ten_lop FROM sinhvien s JOIN lop l ON l.ma_lop = s.ma_lop $where ORDER BY s.ma_sv"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Danh sách rút gọn (mã, tên, lớp, email), $maLop = '' là toàn trường */
    public function listBasic(string $maLop = ''): array
    {
        if ($maLop === '') {
            return $this->db->query('SELECT ma_sv, ho_ten, ma_lop, email FROM sinhvien ORDER BY ma_sv')->fetchAll();
        }
        $stmt = $this->db->prepare('SELECT ma_sv, ho_ten, ma_lop, email FROM sinhvien WHERE ma_lop = ? ORDER BY ma_sv');
        $stmt->execute([$maLop]);
        return $stmt->fetchAll();
    }

    public function find(string $maSv): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM sinhvien WHERE ma_sv = ?');
        $stmt->execute([$maSv]);
        return $stmt->fetch() ?: null;
    }

    /** Thông tin sinh viên kèm tên lớp */
    public function findWithLop(string $maSv): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, l.ten_lop, l.nganh
             FROM sinhvien s
             JOIN lop l ON l.ma_lop = s.ma_lop
             WHERE s.ma_sv = ?'
        );
        $stmt->execute([$maSv]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Thêm sinh viên VÀ tạo tài khoản đăng nhập.
     * Dùng transaction: 1 trong 2 lệnh lỗi thì hủy cả 2, không để dữ liệu nửa vời.
     */
    public function createWithAccount(array $data): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO sinhvien (ma_sv, ho_ten, ngay_sinh, gioi_tinh, email, so_dt, dia_chi, ma_lop)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['ma_sv'],
                $data['ho_ten'],
                $data['ngay_sinh'],
                self::nullIfEmpty($data['gioi_tinh']),
                self::nullIfEmpty($data['email']),
                self::nullIfEmpty($data['so_dt']),
                self::nullIfEmpty($data['dia_chi']),
                $data['ma_lop'],
            ]);

            $stmt = $this->db->prepare(
                "INSERT INTO taikhoan (username, password, role, ma_sv, doi_mat_khau)
                 VALUES (?, ?, 'student', ?, 1)"
            );
            $stmt->execute([
                $data['ma_sv'],
                password_hash(self::defaultPassword($data['ngay_sinh']), PASSWORD_DEFAULT),
                $data['ma_sv'],
            ]);

            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    public function update(string $maSv, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE sinhvien
             SET ho_ten = ?, ngay_sinh = ?, gioi_tinh = ?, email = ?, so_dt = ?, dia_chi = ?, ma_lop = ?
             WHERE ma_sv = ?'
        );
        $stmt->execute([
            $data['ho_ten'],
            $data['ngay_sinh'],
            self::nullIfEmpty($data['gioi_tinh']),
            self::nullIfEmpty($data['email']),
            self::nullIfEmpty($data['so_dt']),
            self::nullIfEmpty($data['dia_chi']),
            $data['ma_lop'],
            $maSv,
        ]);
    }

    /** Sinh viên tự cập nhật thông tin liên hệ */
    public function updateContact(string $maSv, array $data): void
    {
        $stmt = $this->db->prepare('UPDATE sinhvien SET email = ?, so_dt = ?, dia_chi = ? WHERE ma_sv = ?');
        $stmt->execute([
            self::nullIfEmpty($data['email']),
            self::nullIfEmpty($data['so_dt']),
            self::nullIfEmpty($data['dia_chi']),
            $maSv,
        ]);
    }

    /** Xóa sinh viên. Điểm và tài khoản bị xóa theo nhờ ON DELETE CASCADE */
    public function delete(string $maSv): bool
    {
        $stmt = $this->db->prepare('DELETE FROM sinhvien WHERE ma_sv = ?');
        $stmt->execute([$maSv]);
        return $stmt->rowCount() > 0;
    }
}
