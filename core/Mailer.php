<?php

require_once __DIR__ . '/../lib/PHPMailer/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

/**
 * Gửi mail qua SMTP (Yandex) bằng PHPMailer. Cấu hình ở config/mail.php.
 * Một đối tượng Mailer giữ 1 kết nối SMTP cho cả đợt gửi hàng loạt (không đăng nhập lại cho từng mail).
 */
class Mailer
{
    private PHPMailer $mail;

    /** Đã có config/mail.php chưa */
    public static function isConfigured(): bool
    {
        return defined('MAIL_HOST') && defined('MAIL_USERNAME') && defined('MAIL_PASSWORD');
    }

    public function __construct()
    {
        if (!self::isConfigured()) {
            throw new RuntimeException('Chưa cấu hình gửi mail (thiếu config/mail.php).');
        }

        $this->mail = new PHPMailer(true);   // true = lỗi thì ném exception
        $this->mail->isSMTP();
        $this->mail->Host          = MAIL_HOST;
        $this->mail->Port          = defined('MAIL_PORT') ? MAIL_PORT : 465;
        $this->mail->SMTPSecure    = $this->mail->Port === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $this->mail->SMTPAuth      = true;
        $this->mail->Username      = MAIL_USERNAME;
        $this->mail->Password      = MAIL_PASSWORD;
        $this->mail->SMTPKeepAlive = true;
        $this->mail->Timeout       = 20;
        $this->mail->CharSet       = PHPMailer::CHARSET_UTF8;

        // Yandex bắt buộc địa chỉ From trùng với tài khoản đăng nhập
        $this->mail->setFrom(MAIL_USERNAME, defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : '');
    }

    /**
     * Gửi 1 mail HTML. Trả về null nếu thành công, chuỗi lỗi nếu thất bại.
     */
    public function send(string $to, string $toName, string $subject, string $html): ?string
    {
        try {
            $this->mail->clearAddresses();
            $this->mail->addAddress($to, $toName);
            $this->mail->Subject = $subject;
            $this->mail->isHTML(true);
            $this->mail->Body    = $html;
            $this->mail->AltBody = trim(html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'));
            $this->mail->send();
            return null;
        } catch (MailException $ex) {
            // Kết nối hỏng thì đóng lại để mail sau tự kết nối lại
            $this->mail->getSMTPInstance()->reset();
            return $this->mail->ErrorInfo ?: $ex->getMessage();
        }
    }

    public function close(): void
    {
        $this->mail->smtpClose();
    }

    /** Thời gian nghỉ giữa 2 mail (ms) */
    public static function delayMs(): int
    {
        return defined('MAIL_DELAY_MS') ? (int) MAIL_DELAY_MS : 1000;
    }

    /** Nghỉ giữa 2 mail khi gửi hàng loạt */
    public static function pause(): void
    {
        usleep(self::delayMs() * 1000);
    }
}
