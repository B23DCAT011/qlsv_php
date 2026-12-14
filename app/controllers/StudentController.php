<?php

/**
 * Các trang dành cho tài khoản sinh viên (chỉ xem/sửa dữ liệu của chính mình).
 */
class StudentController extends Controller
{
    private array $user;
    private SinhVien $sinhVien;

    public function __construct()
    {
        $this->user = $this->requireLogin('student');
        $this->sinhVien = new SinhVien();
    }

    // GET /sinh-vien
    public function index(): void
    {
        $sv = $this->currentStudent();

        $this->view('student/index', [
            'pageTitle'  => 'Kết quả học tập',
            'activeMenu' => 'home',
            'sv'         => $sv,
            'tongKet'    => KetQua::tongKet((new Diem())->ofStudent($sv['ma_sv'])),
        ]);
    }

    // GET /sinh-vien/thong-tin
    public function editContact(): void
    {
        $sv = $this->currentStudent();
        $this->renderContactForm($sv, [
            'email'   => (string) $sv['email'],
            'so_dt'   => (string) $sv['so_dt'],
            'dia_chi' => (string) $sv['dia_chi'],
        ], []);
    }

    // PUT /sinh-vien/thong-tin
    public function updateContact(): void
    {
        verify_csrf();
        $sv = $this->currentStudent();

        $data   = SinhVien::contactFromInput($_POST);
        $errors = $this->sinhVien->validateContact($data, $sv['ma_sv']);
        if ($errors) {
            $this->renderContactForm($sv, $data, $errors);
            return;
        }

        $this->sinhVien->updateContact($sv['ma_sv'], $data);
        set_flash('success', 'Đã cập nhật thông tin liên hệ.');
        redirect('sinh-vien');
    }

    /** Hồ sơ của sinh viên đang đăng nhập (lấy mã SV từ session, không lấy từ URL) */
    private function currentStudent(): array
    {
        $sv = $this->sinhVien->findWithLop((string) $this->user['ma_sv']);
        if (!$sv) {
            abort(404, 'Không tìm thấy hồ sơ sinh viên của tài khoản này.');
        }
        return $sv;
    }

    private function renderContactForm(array $sv, array $data, array $errors): void
    {
        $this->view('student/thong_tin', [
            'pageTitle'  => 'Thông tin liên hệ',
            'activeMenu' => 'thongtin',
            'sv'         => $sv,
            'data'       => $data,
            'errors'     => $errors,
        ], $errors ? 422 : 200);
    }
}
