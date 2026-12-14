<?php

class SinhVienController extends AdminController
{
    private SinhVien $sinhVien;

    public function __construct()
    {
        parent::__construct();          // kiểm tra quyền admin
        $this->sinhVien = new SinhVien();
    }

    // GET /admin/sinh-vien?q=...&ma_lop=...&page=...
    public function index(): void
    {
        $q     = trim((string) ($_GET['q'] ?? ''));
        $maLop = trim((string) ($_GET['ma_lop'] ?? ''));
        $page  = (int) ($_GET['page'] ?? 1);

        $this->view('sinhvien/index', [
            'pageTitle'  => 'Quản lý sinh viên',
            'activeMenu' => 'sinhvien',
            'q'          => $q,
            'maLop'      => $maLop,
            'dsLop'      => (new Lop())->all(),
        ] + $this->sinhVien->paginate($q, $maLop, $page, 10));
    }

    // GET /admin/sinh-vien/xuat-csv?q=...&ma_lop=...
    public function exportCsv(): void
    {
        $q     = trim((string) ($_GET['q'] ?? ''));
        $maLop = trim((string) ($_GET['ma_lop'] ?? ''));

        $rows = array_map(fn(array $sv): array => [
            $sv['ma_sv'],
            $sv['ho_ten'],
            $sv['ngay_sinh'] ? date('d/m/Y', strtotime($sv['ngay_sinh'])) : '',
            $sv['gioi_tinh'],
            $sv['email'],
            $sv['so_dt'],
            $sv['dia_chi'],
            $sv['ma_lop'],
            $sv['ten_lop'],
        ], $this->sinhVien->search($q, $maLop));

        $this->csv(
            'sinh-vien-' . ($maLop !== '' ? $maLop . '-' : '') . date('Ymd') . '.csv',
            ['Mã SV', 'Họ tên', 'Ngày sinh', 'Giới tính', 'Email', 'Số ĐT', 'Địa chỉ', 'Mã lớp', 'Tên lớp'],
            $rows
        );
    }

    // GET /admin/sinh-vien/them?ma_lop=...
    public function create(): void
    {
        $data = SinhVien::EMPTY;
        $data['ma_lop'] = trim((string) ($_GET['ma_lop'] ?? ''));   // chọn sẵn lớp nếu đi từ trang lớp
        $this->renderForm($data, [], false);
    }

    // POST /admin/sinh-vien
    public function store(): void
    {
        verify_csrf();

        $data   = SinhVien::fromInput($_POST);
        $errors = $this->sinhVien->validate($data, true);
        if ($errors) {
            $this->renderForm($data, $errors, false);
            return;
        }

        $this->sinhVien->createWithAccount($data);
        set_flash('success', sprintf(
            'Đã thêm sinh viên %s. Tài khoản: %s / mật khẩu: %s (bắt đổi ở lần đăng nhập đầu).',
            $data['ma_sv'], $data['ma_sv'], SinhVien::defaultPassword($data['ngay_sinh'])
        ));
        redirect('admin/sinh-vien/' . rawurlencode($data['ma_sv']));
    }

    // GET /admin/sinh-vien/{ma}
    public function show(string $ma): void
    {
        $sv = $this->sinhVien->findWithLop($ma);
        if (!$sv) {
            set_flash('danger', 'Không tìm thấy sinh viên.');
            redirect('admin/sinh-vien');
        }

        $this->view('sinhvien/show', [
            'pageTitle'  => $sv['ho_ten'],
            'activeMenu' => 'sinhvien',
            'sv'         => $sv,
            'taiKhoan'   => (new TaiKhoan())->findByMaSv($sv['ma_sv']),
            'tongKet'    => KetQua::tongKet((new Diem())->ofStudent($sv['ma_sv'])),
        ]);
    }

    // GET /admin/sinh-vien/{ma}/sua
    public function edit(string $ma): void
    {
        $this->renderForm($this->findOrFail($ma), [], true);
    }

    // PUT /admin/sinh-vien/{ma}
    public function update(string $ma): void
    {
        verify_csrf();
        $sv = $this->findOrFail($ma);

        $data          = SinhVien::fromInput($_POST);
        $data['ma_sv'] = $sv['ma_sv'];          // không cho đổi khóa chính
        $errors        = $this->sinhVien->validate($data, false);
        if ($errors) {
            $this->renderForm($data, $errors, true);
            return;
        }

        $this->sinhVien->update($sv['ma_sv'], $data);
        set_flash('success', 'Đã cập nhật sinh viên ' . $sv['ma_sv'] . '.');
        redirect('admin/sinh-vien/' . rawurlencode($sv['ma_sv']));
    }

    // DELETE /admin/sinh-vien/{ma}
    public function destroy(string $ma): void
    {
        verify_csrf();

        $this->sinhVien->delete($ma)
            ? set_flash('success', "Đã xóa sinh viên $ma cùng toàn bộ điểm và tài khoản.")
            : set_flash('warning', 'Sinh viên không tồn tại hoặc đã bị xóa.');

        redirect('admin/sinh-vien');
    }

    // POST /admin/sinh-vien/{ma}/reset-mat-khau
    public function resetPassword(string $ma): void
    {
        verify_csrf();
        $sv = $this->findOrFail($ma);

        $matKhau = SinhVien::defaultPassword($sv['ngay_sinh']);
        (new TaiKhoan())->resetStudentPassword($sv['ma_sv'], $matKhau);

        set_flash('success', "Đã đặt lại mật khẩu của {$sv['ma_sv']} thành $matKhau (ngày sinh). Sinh viên sẽ phải đổi khi đăng nhập.");
        redirect('admin/sinh-vien/' . rawurlencode($sv['ma_sv']));
    }

    private function findOrFail(string $ma): array
    {
        $sv = $this->sinhVien->find($ma);
        if (!$sv) {
            set_flash('danger', 'Không tìm thấy sinh viên.');
            redirect('admin/sinh-vien');
        }
        return $sv;
    }

    private function renderForm(array $data, array $errors, bool $isEdit): void
    {
        $this->view('sinhvien/form', [
            'pageTitle'  => $isEdit ? 'Sửa sinh viên' : 'Thêm sinh viên',
            'activeMenu' => 'sinhvien',
            'data'       => $data,
            'errors'     => $errors,
            'isEdit'     => $isEdit,
            'dsLop'      => (new Lop())->all(),
        ], $errors ? 422 : 200);
    }
}
