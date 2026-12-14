<?php

class EmailLog extends Model
{
    protected string $table = 'email_log';

    public function create(array $data): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO email_log (ma_sv, email, tieu_de, hoc_ky, trang_thai, loi, gui_boi)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['ma_sv'] ?? null,
            $data['email'],
            mb_substr($data['tieu_de'], 0, 200),
            $data['hoc_ky'] ?? null,
            $data['loi'] === null ? 'sent' : 'failed',
            $data['loi'] === null ? null : mb_substr($data['loi'], 0, 500),
            $data['gui_boi'],
        ]);
    }

    /** Lần gửi thành công gần nhất cho từng sinh viên: [ma_sv => 'Y-m-d H:i:s'] */
    public function lastSentMap(): array
    {
        $rows = $this->db->query(
            "SELECT ma_sv, MAX(created_at) AS lan_cuoi
             FROM email_log
             WHERE ma_sv IS NOT NULL AND trang_thai = 'sent'
             GROUP BY ma_sv"
        )->fetchAll();

        return array_column($rows, 'lan_cuoi', 'ma_sv');
    }

    /** Các mail gửi gần đây, kèm họ tên sinh viên */
    public function recent(int $limit = 20): array
    {
        return $this->db->query(
            "SELECT l.*, s.ho_ten
             FROM email_log l
             LEFT JOIN sinhvien s ON s.ma_sv = l.ma_sv
             ORDER BY l.id DESC
             LIMIT $limit"
        )->fetchAll();
    }
}
