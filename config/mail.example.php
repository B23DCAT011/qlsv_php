<?php
/**
 * MẪU cấu hình gửi mail. Copy file này thành config/mail.php rồi điền thông tin.
 * KHÔNG đưa config/mail.php lên GitHub / không nộp kèm mật khẩu thật.
 *
 * Chuẩn bị tài khoản Yandex:
 *  1. Yandex Mail -> Cài đặt (bánh răng) -> "Email clients" (Ứng dụng thư)
 *     -> tick "From the imap.yandex.com server via IMAP" (bật truy cập IMAP/SMTP).
 *  2. https://id.yandex.com/security/app-passwords -> tạo "App password" loại Mail.
 *     Dán mật khẩu ứng dụng đó vào MAIL_PASSWORD (KHÔNG phải mật khẩu đăng nhập Yandex).
 */

define('MAIL_HOST', 'smtp.yandex.com');
define('MAIL_PORT', 465);                         // 465 = SSL
define('MAIL_USERNAME', 'ten-ban@yandex.com');    // địa chỉ Yandex đầy đủ
define('MAIL_PASSWORD', 'mat-khau-ung-dung');     // App password
define('MAIL_FROM_NAME', 'Phòng Đào tạo - QLSV'); // tên người gửi hiển thị

// Nghỉ giữa 2 mail khi gửi hàng loạt (mili giây) để Yandex không chặn vì nghi spam
define('MAIL_DELAY_MS', 1000);
