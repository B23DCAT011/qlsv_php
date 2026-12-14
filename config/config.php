<?php
// Cấu hình kết nối CSDL - sửa lại cho đúng máy của bạn.
// Chạy bằng Docker thì lấy từ biến môi trường trong docker-compose.yml,
// chạy bằng XAMPP (không có biến môi trường) thì dùng giá trị mặc định phía sau.
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'qlsv_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');   // XAMPP mặc định để trống

// Đường dẫn gốc của dự án trên web server.
// Đặt thư mục ở htdocs/qlsv  ->  BASE_URL = '/qlsv'
define('BASE_URL', '/qlsv');

// true khi đang code: hiện chi tiết lỗi. Khi nộp/triển khai thì đổi thành false
define('APP_DEBUG', true);

// Múi giờ Việt Nam (php.ini của XAMPP mặc định là Europe/Berlin)
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Cấu hình gửi mail (SMTP Yandex) nằm ở file riêng để không lộ mật khẩu khi nộp bài / đưa lên GitHub.
// Copy config/mail.example.php thành config/mail.php rồi điền tài khoản. Chưa có file thì chức năng gửi mail bị tắt.
if (is_file(__DIR__ . '/mail.php')) {
    require __DIR__ . '/mail.php';
}
