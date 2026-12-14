<?php

class TaiKhoan extends Model
{
    protected string $table = 'taikhoan';

    /** Tìm tài khoản theo username, kèm họ tên nếu là sinh viên */
    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT t.*, s.ho_ten
             FROM taikhoan t
             LEFT JOIN sinhvien s ON s.ma_sv = t.ma_sv
             WHERE t.username = ?'
        );
        $stmt->execute([$username]);
        return $stmt->fetch() ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM taikhoan WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByMaSv(string $maSv): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM taikhoan WHERE ma_sv = ?');
        $stmt->execute([$maSv]);
        return $stmt->fetch() ?: null;
    }

    public function usernameExists(string $username): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM taikhoan WHERE username = ?');
        $stmt->execute([$username]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Đặt lại mật khẩu sinh viên và bắt đổi ở lần đăng nhập sau.
     * Nếu sinh viên chưa có tài khoản thì tạo mới (username = mã SV).
     */
    public function resetStudentPassword(string $maSv, string $plainPassword): void
    {
        $hash = password_hash($plainPassword, PASSWORD_DEFAULT);

        if ($this->findByMaSv($maSv)) {
            $stmt = $this->db->prepare('UPDATE taikhoan SET password = ?, doi_mat_khau = 1 WHERE ma_sv = ?');
            $stmt->execute([$hash, $maSv]);
        } else {
            $stmt = $this->db->prepare(
                "INSERT INTO taikhoan (username, password, role, ma_sv, doi_mat_khau) VALUES (?, ?, 'student', ?, 1)"
            );
            $stmt->execute([$maSv, $hash, $maSv]);
        }
    }

    /** Đổi mật khẩu (truyền mật khẩu gốc, hàm tự hash) và bỏ cờ bắt đổi mật khẩu */
    public function updatePassword(int $id, string $plainPassword): void
    {
        $stmt = $this->db->prepare('UPDATE taikhoan SET password = ?, doi_mat_khau = 0 WHERE id = ?');
        $stmt->execute([password_hash($plainPassword, PASSWORD_DEFAULT), $id]);
    }
}
