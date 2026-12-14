<?php

/**
 * Lớp cha của mọi controller.
 */
abstract class Controller
{
    /** Render view HTML với dữ liệu truyền vào */
    protected function view(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        View::render($view, $data);
    }

    /** Trả về JSON (dùng khi muốn viết thêm REST API) */
    protected function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    /** Trả về file CSV để tải xuống (Excel mở được) */
    protected function csv(string $filename, array $header, array $rows): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");   // BOM để Excel hiển thị đúng tiếng Việt
        fputcsv($out, $header);
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
    }

    /**
     * Bắt buộc đăng nhập, $role = 'admin' | 'student' | null (ai cũng được).
     * $allowPendingPassword = true cho trang đổi mật khẩu (tránh redirect vòng lặp).
     */
    protected function requireLogin(?string $role = null, bool $allowPendingPassword = false): array
    {
        $user = current_user();

        // Request API không redirect được (JS sẽ nhận về trang HTML), nên trả lỗi JSON qua abort()
        if ($user === null) {
            if (is_api_request()) {
                abort(401, 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
            }
            set_flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
            redirect('login');
        }

        // Lần đầu đăng nhập phải đổi mật khẩu trước khi dùng các trang khác
        if (!$allowPendingPassword && !empty($user['doi_mat_khau'])) {
            if (is_api_request()) {
                abort(403, 'Bạn cần đổi mật khẩu trước khi tiếp tục.');
            }
            set_flash('info', 'Bạn cần đổi mật khẩu ở lần đăng nhập đầu tiên.');
            redirect('doi-mat-khau');
        }

        if ($role !== null && $user['role'] !== $role) {
            abort(403, 'Bạn không có quyền truy cập trang này.');
        }

        return $user;
    }
}
