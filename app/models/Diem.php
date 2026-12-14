<?php

class Diem extends Model
{
    protected string $table = 'diem';

    /** Các cột điểm thành phần: tên trong form => tên cột trong CSDL */
    public const THANH_PHAN = [
        'cc' => 'diem_chuyen_can',
        'gk' => 'diem_giua_ky',
        'ck' => 'diem_cuoi_ky',
    ];

    /**
     * Đọc 1 ô điểm người dùng nhập. Trả về [giá trị | null, lỗi | null].
     * Chấp nhận dấu phẩy thập phân (8,5). Ô trống = chưa có điểm.
     */
    public static function parseScore($raw): array
    {
        $raw = is_string($raw) ? str_replace(',', '.', trim($raw)) : '';

        if ($raw === '') {
            return [null, null];
        }
        if (!is_numeric($raw)) {
            return [null, 'Điểm phải là số.'];
        }

        $value = (float) $raw;
        if ($value < 0 || $value > 10) {
            return [null, 'Điểm phải từ 0 đến 10.'];
        }

        return [round($value, 2), null];
    }

    /** Học kỳ hợp lệ có dạng NNNN-K, K = 1, 2, 3 (học kỳ hè) */
    public static function isValidHocKy(string $hocKy): bool
    {
        return (bool) preg_match('/^20\d{2}-[1-3]$/', $hocKy);
    }

    /** Bảng điểm của 1 sinh viên, kèm tên môn và số tín chỉ */
    public function ofStudent(string $maSv): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, m.ten_mh, m.so_tin_chi
             FROM diem d
             JOIN mon_hoc m ON m.ma_mh = d.ma_mh
             WHERE d.ma_sv = ?
             ORDER BY d.hoc_ky, m.ten_mh'
        );
        $stmt->execute([$maSv]);
        return $stmt->fetchAll();
    }

    /** Điểm của mọi sinh viên (hoặc 1 lớp) để làm báo cáo, xếp hạng */
    public function forReport(string $maLop = ''): array
    {
        $sql = 'SELECT d.*, m.ten_mh, m.so_tin_chi
                FROM diem d
                JOIN mon_hoc m ON m.ma_mh = d.ma_mh
                JOIN sinhvien s ON s.ma_sv = d.ma_sv';
        $params = [];
        if ($maLop !== '') {
            $sql .= ' WHERE s.ma_lop = ?';
            $params[] = $maLop;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY d.hoc_ky, m.ten_mh');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Điểm 1 môn, 1 học kỳ của các sinh viên trong 1 lớp. Trả về mảng [ma_sv => dòng điểm] */
    public function forClassSubject(string $maLop, string $maMh, string $hocKy): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*
             FROM diem d
             JOIN sinhvien s ON s.ma_sv = d.ma_sv
             WHERE s.ma_lop = ? AND d.ma_mh = ? AND d.hoc_ky = ?'
        );
        $stmt->execute([$maLop, $maMh, $hocKy]);

        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[$row['ma_sv']] = $row;
        }
        return $result;
    }

    /**
     * Lưu điểm hàng loạt cho 1 môn, 1 học kỳ.
     * $scores = [ma_sv => ['cc' => float|null, 'gk' => ..., 'ck' => ...]]
     * Cả 3 ô trống = xóa điểm của sinh viên đó (nếu có).
     * Trả về [số dòng đã lưu, số dòng đã xóa].
     */
    public function saveBatch(string $maMh, string $hocKy, array $scores): array
    {
        // UNIQUE (ma_sv, ma_mh, hoc_ky): chưa có thì INSERT, có rồi thì UPDATE
        $upsert = $this->db->prepare(
            'INSERT INTO diem (ma_sv, ma_mh, hoc_ky, diem_chuyen_can, diem_giua_ky, diem_cuoi_ky)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                diem_chuyen_can = VALUES(diem_chuyen_can),
                diem_giua_ky    = VALUES(diem_giua_ky),
                diem_cuoi_ky    = VALUES(diem_cuoi_ky)'
        );
        $delete = $this->db->prepare('DELETE FROM diem WHERE ma_sv = ? AND ma_mh = ? AND hoc_ky = ?');

        $saved = 0;
        $deleted = 0;

        $this->db->beginTransaction();
        try {
            foreach ($scores as $maSv => $s) {
                if ($s['cc'] === null && $s['gk'] === null && $s['ck'] === null) {
                    $delete->execute([$maSv, $maMh, $hocKy]);
                    $deleted += $delete->rowCount();
                    continue;
                }
                $upsert->execute([$maSv, $maMh, $hocKy, $s['cc'], $s['gk'], $s['ck']]);
                $saved++;
            }
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }

        return [$saved, $deleted];
    }

    /** Danh sách học kỳ cho ô chọn: các kỳ đã có điểm + các kỳ của 3 năm gần nhất */
    public function hocKyOptions(): array
    {
        $options = $this->db->query('SELECT DISTINCT hoc_ky FROM diem')->fetchAll(PDO::FETCH_COLUMN);

        $year = (int) date('Y');
        for ($y = $year - 2; $y <= $year; $y++) {
            foreach ([1, 2, 3] as $ky) {
                $options[] = "$y-$ky";
            }
        }

        $options = array_values(array_unique($options));
        rsort($options);
        return $options;
    }
}
