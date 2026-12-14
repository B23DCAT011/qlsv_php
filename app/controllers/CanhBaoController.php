<?php

/**
 * Cảnh báo học tập qua email: lọc sinh viên có kết quả thấp (nợ môn / GPA dưới ngưỡng)
 * rồi gửi mail hàng loạt qua SMTP (cấu hình ở config/mail.php).
 */
class CanhBaoController extends AdminController
{
    /** Tiêu chí lọc => nhãn hiển thị */
    public const TIEU_CHI = [
        'ca_hai' => 'Nợ môn hoặc GPA dưới ngưỡng',
        'no_mon' => 'Có môn nợ (điểm tổng < 4.0)',
        'gpa'    => 'GPA dưới ngưỡng',
    ];

    private const MAX_LOI_NHAN = 2000;

    // GET /admin/canh-bao?ma_lop=...&hoc_ky=...&tieu_chi=...&nguong=...
    public function index(): void
    {
        $filter = $this->readFilter($_GET);
        $this->render($filter, [
            'tieu_de'  => $this->defaultSubject($filter['hoc_ky']),
            'loi_nhan' => '',
            'chon'     => null,   // null = tick sẵn tất cả SV có email
        ], []);
    }

    // POST /admin/canh-bao/gui
    // Cách cũ (submit form, gửi hết trong 1 request). Trang đã chuyển sang gọi apiSend() bằng AJAX,
    // hàm này vẫn giữ để form chạy được khi trình duyệt tắt JavaScript.
    public function send(): void
    {
        verify_csrf();
        $filter = $this->readFilter($_POST);

        $form = $this->readForm($_POST) + [
            'chon' => array_values(array_filter((array) ($_POST['chon'] ?? []), 'is_string')),
        ];

        $errors = $this->validateForm($form);
        if (!Mailer::isConfigured()) {
            $errors['chung'] = 'Chưa cấu hình gửi mail (config/mail.php).';
        }

        // Tính lại danh sách ở server, chỉ gửi cho SV vừa được tick VÀ thật sự thuộc diện cảnh báo
        $nguoiNhan = array_filter(
            $this->danhSach($filter),
            fn(array $sv): bool => in_array($sv['ma_sv'], $form['chon'], true) && $this->coEmail($sv)
        );
        if (!$errors && !$nguoiNhan) {
            $errors['chung'] = 'Chưa chọn sinh viên nào để gửi.';
        }

        if ($errors) {
            $this->render($filter, $form, $errors, 422);
            return;
        }

        // Gửi hàng loạt có thể mất vài chục giây
        set_time_limit(0);
        ignore_user_abort(true);

        $mailer = new Mailer();
        $ok     = 0;
        $loi    = [];

        foreach (array_values($nguoiNhan) as $i => $sv) {
            if ($i > 0) {
                Mailer::pause();
            }
            $err = $this->guiMail($mailer, $sv, $filter['hoc_ky'], $form);

            if ($err === null) {
                $ok++;
            } else {
                $loi[] = $sv['ma_sv'];
            }
        }
        $mailer->close();

        $tong = count($nguoiNhan);
        if (!$loi) {
            set_flash('success', "Đã gửi $ok/$tong mail cảnh báo.");
        } else {
            set_flash('warning', "Đã gửi $ok/$tong mail. Lỗi với: " . implode(', ', $loi) . '. Xem chi tiết ở mục Lịch sử gửi.');
        }
        redirect('admin/canh-bao?' . http_build_query($this->queryParams($filter)));
    }

    // POST /api/canh-bao/emails   (AJAX - mỗi request gửi mail cho 1 sinh viên)
    // Body JSON: {"ma_sv", "tieu_de", "loi_nhan", "ma_lop", "hoc_ky", "tieu_chi", "nguong"}
    // Trả về 200 {"ma_sv", "gui_luc"} | 422 {"error", "errors"?} | 502 {"ma_sv", "error"} | 503 {"error"}
    public function apiSend(): void
    {
        verify_csrf();
        $input  = json_input();
        $filter = $this->readFilter($input);
        $form   = $this->readForm($input);
        $maSv   = is_string($input['ma_sv'] ?? null) ? $input['ma_sv'] : '';

        if (!Mailer::isConfigured()) {
            $this->json(['error' => 'Chưa cấu hình gửi mail (config/mail.php).'], 503);
            return;
        }
        $errors = $this->validateForm($form);
        if ($errors) {
            $this->json(['error' => 'Nội dung email chưa hợp lệ.', 'errors' => $errors], 422);
            return;
        }

        // Không tin dữ liệu từ trình duyệt: SV phải thật sự thuộc diện cảnh báo theo bộ lọc và có email
        $sv = null;
        foreach ($this->danhSach($filter) as $item) {
            if ($item['ma_sv'] === $maSv) {
                $sv = $item;
                break;
            }
        }
        if ($sv === null || !$this->coEmail($sv)) {
            $this->json(['error' => "Sinh viên $maSv không thuộc diện cảnh báo hoặc không có email."], 422);
            return;
        }

        $mailer = new Mailer();
        $err = $this->guiMail($mailer, $sv, $filter['hoc_ky'], $form);
        $mailer->close();

        if ($err !== null) {
            $this->json(['ma_sv' => $maSv, 'error' => $err], 502);
            return;
        }
        $this->json(['ma_sv' => $maSv, 'gui_luc' => date('H:i d/m/Y')]);
    }

    // POST /admin/canh-bao/gui-thu
    public function sendTest(): void
    {
        verify_csrf();
        $filter = $this->readFilter($_POST);
        $back   = 'admin/canh-bao?' . http_build_query($this->queryParams($filter));

        $email = is_string($_POST['email_thu'] ?? null) ? trim($_POST['email_thu']) : '';
        if (!Mailer::isConfigured()) {
            set_flash('danger', 'Chưa cấu hình gửi mail (config/mail.php).');
            redirect($back);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Email gửi thử không hợp lệ.');
            redirect($back);
        }

        $tieuDe = '[QLSV] Gửi thử cấu hình email';
        $mailer = new Mailer();
        $err = $mailer->send($email, '', $tieuDe, View::fetch('emails/gui_thu', [
            'nguoiGui' => $this->user['username'],
        ]));
        $mailer->close();

        (new EmailLog())->create([
            'email'   => $email,
            'tieu_de' => $tieuDe,
            'loi'     => $err,
            'gui_boi' => $this->user['username'],
        ]);

        if ($err === null) {
            set_flash('success', "Đã gửi mail thử tới $email. Kiểm tra hộp thư (cả mục Spam).");
        } else {
            set_flash('danger', 'Gửi thử thất bại: ' . $err);
        }
        redirect($back);
    }

    private function render(array $filter, array $form, array $errors, int $status = 200): void
    {
        $this->view('canhbao/index', [
            'pageTitle'   => 'Cảnh báo học tập',
            'activeMenu'  => 'canhbao',
            'filter'      => $filter,
            'form'        => $form,
            'errors'      => $errors,
            'dsLop'       => (new Lop())->all(),
            'dsHocKy'     => (new Diem())->hocKyOptions(),
            'danhSach'    => $this->danhSach($filter),
            'lanGuiCuoi'  => (new EmailLog())->lastSentMap(),
            'lichSu'      => (new EmailLog())->recent(),
            'mailReady'   => Mailer::isConfigured(),
            'mailFrom'    => defined('MAIL_USERNAME') ? MAIL_USERNAME : null,
        ], $status);
    }

    /** Sinh viên thuộc diện cảnh báo theo bộ lọc, kèm lý do */
    private function danhSach(array $filter): array
    {
        $ketQua = KetQua::xepHang(
            (new SinhVien())->listBasic($filter['ma_lop']),
            (new Diem())->forReport($filter['ma_lop']),
            $filter['hoc_ky']
        );

        $result = [];
        foreach ($ketQua as $sv) {
            $noMon    = count($sv['noMon']) > 0;
            $gpaThap  = $sv['gpa'] !== null && $sv['gpa'] < $filter['nguong'];

            $chon = match ($filter['tieu_chi']) {
                'no_mon' => $noMon,
                'gpa'    => $gpaThap,
                default  => $noMon || $gpaThap,
            };
            if ($chon) {
                $sv['gpaThap'] = $gpaThap;
                $result[] = $sv;
            }
        }
        return $result;
    }

    private function coEmail(array $sv): bool
    {
        return !empty($sv['email']) && filter_var($sv['email'], FILTER_VALIDATE_EMAIL);
    }

    /** Tiêu đề + lời nhắn từ $_POST hoặc body JSON */
    private function readForm(array $input): array
    {
        return [
            'tieu_de'  => is_string($input['tieu_de'] ?? null) ? trim($input['tieu_de']) : '',
            'loi_nhan' => is_string($input['loi_nhan'] ?? null) ? trim($input['loi_nhan']) : '',
        ];
    }

    private function validateForm(array $form): array
    {
        $errors = [];
        if ($form['tieu_de'] === '') {
            $errors['tieu_de'] = 'Vui lòng nhập tiêu đề.';
        } elseif (mb_strlen($form['tieu_de']) > 200) {
            $errors['tieu_de'] = 'Tiêu đề tối đa 200 ký tự.';
        }
        if (mb_strlen($form['loi_nhan']) > self::MAX_LOI_NHAN) {
            $errors['loi_nhan'] = 'Lời nhắn tối đa ' . self::MAX_LOI_NHAN . ' ký tự.';
        }
        return $errors;
    }

    /** Soạn + gửi mail cảnh báo cho 1 SV rồi ghi log. Trả về null nếu thành công, chuỗi lỗi nếu thất bại */
    private function guiMail(Mailer $mailer, array $sv, string $hocKy, array $form): ?string
    {
        $html = View::fetch('emails/canh_bao', [
            'sv'      => $sv,
            'hocKy'   => $hocKy,
            'loiNhan' => $form['loi_nhan'],
        ]);
        $err = $mailer->send($sv['email'], $sv['ho_ten'], $form['tieu_de'], $html);

        (new EmailLog())->create([
            'ma_sv'   => $sv['ma_sv'],
            'email'   => $sv['email'],
            'tieu_de' => $form['tieu_de'],
            'hoc_ky'  => $hocKy ?: null,
            'loi'     => $err,
            'gui_boi' => $this->user['username'],
        ]);

        return $err;
    }

    /** Đọc bộ lọc từ $_GET hoặc $_POST, giá trị sai thì về mặc định */
    private function readFilter(array $input): array
    {
        $str = fn(string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';

        $hocKy = $str('hoc_ky');
        if ($hocKy !== '' && !Diem::isValidHocKy($hocKy)) {
            $hocKy = '';
        }

        $tieuChi = $str('tieu_chi');
        if (!isset(self::TIEU_CHI[$tieuChi])) {
            $tieuChi = 'ca_hai';
        }

        $nguong = str_replace(',', '.', $str('nguong'));
        $nguong = is_numeric($nguong) ? (float) $nguong : 2.0;
        $nguong = min(4.0, max(0.0, $nguong));

        return [
            'ma_lop'   => $str('ma_lop'),
            'hoc_ky'   => $hocKy,
            'tieu_chi' => $tieuChi,
            'nguong'   => $nguong,
        ];
    }

    private function queryParams(array $filter): array
    {
        return array_filter($filter, fn($v) => $v !== '');
    }

    private function defaultSubject(string $hocKy): string
    {
        return '[QLSV] Cảnh báo kết quả học tập - ' . ($hocKy !== '' ? hoc_ky_label($hocKy) : 'tích lũy');
    }
}
