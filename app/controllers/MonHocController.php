<?php

class MonHocController extends AdminController
{
    private MonHoc $monHoc;

    public function __construct()
    {
        parent::__construct();          // kiểm tra quyền admin
        $this->monHoc = new MonHoc();
    }

    // GET /admin/mon-hoc?q=...&page=...
    public function index(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = (int) ($_GET['page'] ?? 1);

        $this->view('monhoc/index', [
            'pageTitle'  => 'Quản lý môn học',
            'activeMenu' => 'monhoc',
            'q'          => $q,
        ] + $this->monHoc->paginate($q, $page, 10));
    }

    // GET /admin/mon-hoc/them
    public function create(): void
    {
        $this->renderForm(MonHoc::EMPTY, [], false);
    }

    // POST /admin/mon-hoc
    public function store(): void
    {
        verify_csrf();

        $data   = MonHoc::fromInput($_POST);
        $errors = $this->monHoc->validate($data, true);
        if ($errors) {
            $this->renderForm($data, $errors, false);
            return;
        }

        $this->monHoc->create($data);
        set_flash('success', 'Đã thêm môn học ' . $data['ma_mh'] . '.');
        redirect('admin/mon-hoc');
    }

    // GET /admin/mon-hoc/{ma}/sua
    public function edit(string $ma): void
    {
        $this->renderForm($this->findOrFail($ma), [], true);
    }

    // PUT /admin/mon-hoc/{ma}
    public function update(string $ma): void
    {
        verify_csrf();
        $monHoc = $this->findOrFail($ma);

        $data          = MonHoc::fromInput($_POST);
        $data['ma_mh'] = $monHoc['ma_mh'];          // không cho đổi khóa chính
        $errors        = $this->monHoc->validate($data, false);
        if ($errors) {
            $this->renderForm($data, $errors, true);
            return;
        }

        $this->monHoc->update($monHoc['ma_mh'], $data);
        set_flash('success', 'Đã cập nhật môn học ' . $monHoc['ma_mh'] . '.');
        redirect('admin/mon-hoc');
    }

    // DELETE /admin/mon-hoc/{ma}
    public function destroy(string $ma): void
    {
        verify_csrf();

        // Môn đã có điểm thì không cho xóa, tránh mất dữ liệu điểm của sinh viên
        $soDiem = $this->monHoc->countDiem($ma);
        if ($soDiem > 0) {
            set_flash('danger', "Không thể xóa môn $ma vì đã có $soDiem bản ghi điểm của sinh viên.");
            redirect('admin/mon-hoc');
        }

        try {
            $this->monHoc->delete($ma)
                ? set_flash('success', "Đã xóa môn học $ma.")
                : set_flash('warning', 'Môn học không tồn tại hoặc đã bị xóa.');
        } catch (PDOException $ex) {
            // Mã 23000: vi phạm ràng buộc khóa ngoại
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            set_flash('danger', "Không thể xóa môn $ma vì đang có dữ liệu liên quan.");
        }

        redirect('admin/mon-hoc');
    }

    private function findOrFail(string $ma): array
    {
        $monHoc = $this->monHoc->find($ma);
        if (!$monHoc) {
            set_flash('danger', 'Không tìm thấy môn học.');
            redirect('admin/mon-hoc');
        }
        return $monHoc;
    }

    private function renderForm(array $data, array $errors, bool $isEdit): void
    {
        $this->view('monhoc/form', [
            'pageTitle'  => $isEdit ? 'Sửa môn học' : 'Thêm môn học',
            'activeMenu' => 'monhoc',
            'data'       => $data,
            'errors'     => $errors,
            'isEdit'     => $isEdit,
        ], $errors ? 422 : 200);
    }
}
