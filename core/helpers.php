<?php
// Các hàm tiện ích dùng chung, gọi được ở controller lẫn view

/** Escape dữ liệu trước khi in ra HTML (chống XSS) */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** url('admin/lop')  ->  '/qlsv/admin/lop' */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Chuyển hướng rồi dừng script */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Request gọi API (AJAX) hay không: mọi URL bắt đầu bằng /api/ */
function is_api_request(): bool
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    return str_starts_with($path, BASE_URL . '/api/');
}

/** Đọc body JSON của request AJAX thành mảng (thay cho $_POST) */
function json_input(): array
{
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

/** Dừng xử lý và hiển thị trang lỗi (request API thì trả JSON {"error": ...}) */
function abort(int $code, string $message): void
{
    http_response_code($code);
    if (is_api_request()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
    View::render('errors/error', [
        'pageTitle' => "Lỗi $code",
        'code'      => $code,
        'message'   => $message,
    ]);
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Trang chủ tương ứng với vai trò */
function home_url_for(array $user): string
{
    return $user['role'] === 'admin' ? 'admin' : 'sinh-vien';
}

// ---------------------------------------------------------------
//  Flash message: thông báo hiển thị 1 lần ở trang kế tiếp
// ---------------------------------------------------------------

/** $type: success | danger | warning | info (theo class alert của Bootstrap) */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// ---------------------------------------------------------------
//  CSRF token & method override cho form
// ---------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** In ra input ẩn chứa token, đặt trong mọi <form method="post"> */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** method_field('DELETE') -> form POST nhưng router hiểu là DELETE */
function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="' . e($method) . '">';
}

/** Gọi ở đầu mỗi xử lý POST/PUT/DELETE. Form gửi token trong input ẩn, AJAX gửi qua header X-CSRF-Token */
function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        abort(403, 'Phiên làm việc đã hết hạn. Vui lòng quay lại và tải lại trang.');
    }
}

// ---------------------------------------------------------------
//  Hỗ trợ view
// ---------------------------------------------------------------

/** Class 'is-invalid' của Bootstrap nếu trường có lỗi */
function invalid(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

/** Thông báo lỗi dưới ô input */
function error_feedback(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<div class="invalid-feedback">' . e($errors[$field]) . '</div>' : '';
}

/** Class 'active' cho menu đang chọn */
function nav_active(string $menu, string $activeMenu): string
{
    return $menu === $activeMenu ? ' active' : '';
}

/** Giá trị điểm dạng chuỗi gọn: '8.50' -> '8.5', '10.00' -> '10', NULL -> '' */
function diem_value($value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $text = (string) $value;
    return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
}

/** Hiển thị điểm trong bảng, NULL -> dấu gạch */
function format_diem($value): string
{
    return $value === null ? '<span class="text-muted">-</span>' : e(diem_value($value));
}

/** GPA 2 chữ số thập phân, NULL -> dấu gạch */
function format_gpa(?float $gpa): string
{
    return $gpa === null ? '<span class="text-muted">-</span>' : number_format($gpa, 2);
}

/** '2025-1' -> 'Học kỳ 1 (2025-2026)', kỳ 3 là học kỳ hè */
function hoc_ky_label(string $hocKy): string
{
    if (!preg_match('/^(\d{4})-([1-3])$/', $hocKy, $m)) {
        return $hocKy;
    }
    $ten = $m[2] === '3' ? 'Học kỳ hè' : 'Học kỳ ' . $m[2];
    return $ten . ' (' . $m[1] . '-' . ((int) $m[1] + 1) . ')';
}

/** Badge màu cho điểm chữ */
function badge_diem_chu(?string $chu): string
{
    if ($chu === null) {
        return '<span class="text-muted">-</span>';
    }
    $color = match ($chu) {
        'A', 'B+'       => 'success',
        'B', 'C+'       => 'primary',
        'C', 'D+', 'D'  => 'warning',
        default         => 'danger',
    };
    return '<span class="badge badge-soft ' . $color . '">' . e($chu) . '</span>';
}

/** Badge màu cho xếp loại học lực */
function badge_xep_loai(?string $xepLoai): string
{
    if ($xepLoai === null) {
        return '<span class="text-muted">-</span>';
    }
    $color = match ($xepLoai) {
        'Xuất sắc'   => 'success',
        'Giỏi'       => 'primary',
        'Khá'        => 'info',
        'Trung bình' => 'warning',
        default      => 'danger',
    };
    return '<span class="badge badge-soft ' . $color . '">' . e($xepLoai) . '</span>';
}

/** Chữ cái đại diện cho avatar: tên gọi (từ cuối) của họ tên. 'Nguyễn Văn An' -> 'A' */
function avatar_initial(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: ['?'];
    return mb_strtoupper(mb_substr(end($parts), 0, 1));
}

/** Ngày hôm nay dạng 'Thứ Bảy, 24/10/2026' */
function hom_nay(): string
{
    $thu = ['Chủ nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
    return $thu[(int) date('w')] . ', ' . date('d/m/Y');
}

/** Thuộc tính selected cho <option> */
function selected(string $value, string $current): string
{
    return $value === $current ? ' selected' : '';
}

/**
 * Sinh HTML phân trang Bootstrap.
 * $params: các tham số GET cần giữ lại (VD: từ khóa tìm kiếm).
 */
function pagination(int $page, int $totalPages, array $params = []): string
{
    if ($totalPages <= 1) {
        return '';
    }

    $link = function (int $p) use ($params): string {
        return '?' . e(http_build_query(array_merge($params, ['page' => $p])));
    };

    $html = '<nav><ul class="pagination justify-content-center">';

    $html .= '<li class="page-item' . ($page <= 1 ? ' disabled' : '') . '">'
           . '<a class="page-link" href="' . $link($page - 1) . '">&laquo;</a></li>';

    for ($i = 1; $i <= $totalPages; $i++) {
        $html .= '<li class="page-item' . ($i === $page ? ' active' : '') . '">'
               . '<a class="page-link" href="' . $link($i) . '">' . $i . '</a></li>';
    }

    $html .= '<li class="page-item' . ($page >= $totalPages ? ' disabled' : '') . '">'
           . '<a class="page-link" href="' . $link($page + 1) . '">&raquo;</a></li>';

    return $html . '</ul></nav>';
}
