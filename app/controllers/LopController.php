<?php

class LopController extends AdminController
{
    private Lop $lop;

    public function __construct()
    {
        parent::__construct();          // kiểm tra quyền admin
        $this->lop = new Lop();
    }

    // GET /admin/lop?q=...&page=...
    public function index(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = (int) ($_GET['page'] ?? 1);

        $this->view('lop/index', [
            'pageTitle'  => 'Quản lý lớp',
            'activeMenu' => 'lop',
            'q'          => $q,
        ] + $this->lop->paginate($q, $page, 10));
    }

    // GET /admin/lop/them
    public function create(): void
    {
        $this->renderForm(Lop::EMPTY, [], false);
    }

    // POST /admin/lop
    public function store(): void
    {
        verify_csrf();

        $data   = Lop::fromInput($_POST);
        $errors = $this->lop->validate($data, true);
        if ($errors) {
            $this->renderForm($data, $errors, false);
            return;
        }

        $this->lop->create($data);
        set_flash('success', 'Đã thêm lớp ' . $data['ma_lop'] . '.');
        redirect('admin/lop');
    }

    // GET /admin/lop/{ma}/sua
    public function edit(string $ma): void
    {
        $this->renderForm($this->findOrFail($ma), [], true);
    }

    // PUT /admin/lop/{ma}
    public function update(string $ma): void
    {
        verify_csrf();
        $lop = $this->findOrFail($ma);

        $data           = Lop::fromInput($_POST);
        $data['ma_lop'] = $lop['ma_lop'];          // không cho đổi khóa chính
        $errors         = $this->lop->validate($data, false);
        if ($errors) {
            $this->renderForm($data, $errors, true);
            return;
        }

        $this->lop->update($lop['ma_lop'], $data);
        set_flash('success', 'Đã cập nhật lớp ' . $lop['ma_lop'] . '.');
        redirect('admin/lop');
    }

    // DELETE /admin/lop/{ma}
    public function destroy(string $ma): void
    {
        verify_csrf();

        // Kiểm tra lớp còn sinh viên không để báo lỗi dễ hiểu
        $siSo = $this->lop->countSinhVien($ma);
        if ($siSo > 0) {
            set_flash('danger', "Không thể xóa lớp $ma vì lớp còn $siSo sinh viên. Hãy chuyển sinh viên sang lớp khác trước.");
            redirect('admin/lop');
        }

        try {
            $this->lop->delete($ma)
                ? set_flash('success', "Đã xóa lớp $ma.")
                : set_flash('warning', 'Lớp không tồn tại hoặc đã bị xóa.');
        } catch (PDOException $ex) {
            // Mã 23000: vi phạm ràng buộc khóa ngoại
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            set_flash('danger', "Không thể xóa lớp $ma vì đang có dữ liệu liên quan.");
        }

        redirect('admin/lop');
    }

    private function findOrFail(string $ma): array
    {
        $lop = $this->lop->find($ma);
        if (!$lop) {
            set_flash('danger', 'Không tìm thấy lớp.');
            redirect('admin/lop');
        }
        return $lop;
    }

    private function renderForm(array $data, array $errors, bool $isEdit): void
    {
        $this->view('lop/form', [
            'pageTitle'  => $isEdit ? 'Sửa lớp' : 'Thêm lớp',
            'activeMenu' => 'lop',
            'data'       => $data,
            'errors'     => $errors,
            'isEdit'     => $isEdit,
        ], $errors ? 422 : 200);
    }
}
