<?php

/**
 * Nhập điểm hàng loạt: chọn Lớp + Môn + Học kỳ -> nhập điểm cho cả lớp trong 1 bảng.
 */
class DiemController extends AdminController
{
    private Diem $diem;

    public function __construct()
    {
        parent::__construct();          // kiểm tra quyền admin
        $this->diem = new Diem();
    }

    // GET /admin/diem?ma_lop=...&ma_mh=...&hoc_ky=...
    public function index(): void
    {
        $filter = $this->readFilter($_GET);
        $filterError = $this->validateFilter($filter, false);

        $dsSinhVien = [];
        $values = [];
        $existing = [];

        if ($filterError === null) {
            $dsSinhVien = (new SinhVien())->listBasic($filter['ma_lop']);
            $existing   = $this->diem->forClassSubject($filter['ma_lop'], $filter['ma_mh'], $filter['hoc_ky']);

            // Điền sẵn điểm đã có vào ô nhập
            foreach ($existing as $maSv => $row) {
                foreach (Diem::THANH_PHAN as $key => $column) {
                    $values[$maSv][$key] = diem_value($row[$column]);
                }
            }
        }

        $this->render($filter, $filterError, $dsSinhVien, $existing, $values, []);
    }

    // POST /admin/diem
    public function store(): void
    {
        verify_csrf();

        $filter = $this->readFilter($_POST);
        $filterError = $this->validateFilter($filter, true);
        if ($filterError !== null) {
            set_flash('danger', $filterError);
            redirect('admin/diem');
        }

        $dsSinhVien = (new SinhVien())->listBasic($filter['ma_lop']);
        $input      = is_array($_POST['diem'] ?? null) ? $_POST['diem'] : [];

        $scores = [];
        $values = [];
        $errors = [];

        // Chỉ duyệt sinh viên THUỘC LỚP (không tin danh sách mã SV gửi lên từ form)
        foreach ($dsSinhVien as $sv) {
            $maSv = $sv['ma_sv'];
            $row  = is_array($input[$maSv] ?? null) ? $input[$maSv] : [];

            foreach (array_keys(Diem::THANH_PHAN) as $key) {
                $raw = $row[$key] ?? '';
                [$value, $error] = Diem::parseScore($raw);

                $values[$maSv][$key] = is_string($raw) ? trim($raw) : '';
                $scores[$maSv][$key] = $value;
                if ($error !== null) {
                    $errors[$maSv][$key] = $error;
                }
            }
        }

        if ($errors) {
            $existing = $this->diem->forClassSubject($filter['ma_lop'], $filter['ma_mh'], $filter['hoc_ky']);
            $this->render($filter, null, $dsSinhVien, $existing, $values, $errors);
            return;
        }

        [$saved, $deleted] = $this->diem->saveBatch($filter['ma_mh'], $filter['hoc_ky'], $scores);

        $message = "Đã lưu điểm cho $saved sinh viên.";
        if ($deleted > 0) {
            $message .= " Đã xóa điểm của $deleted sinh viên (để trống cả 3 ô).";
        }
        set_flash('success', $message);
        redirect('admin/diem?' . http_build_query($filter));
    }

    // GET /admin/diem/xuat-csv?ma_lop=...&ma_mh=...&hoc_ky=...
    public function exportCsv(): void
    {
        $filter = $this->readFilter($_GET);
        $filterError = $this->validateFilter($filter, true);
        if ($filterError !== null) {
            set_flash('danger', $filterError);
            redirect('admin/diem');
        }

        $existing = $this->diem->forClassSubject($filter['ma_lop'], $filter['ma_mh'], $filter['hoc_ky']);

        $rows = [];
        foreach ((new SinhVien())->listBasic($filter['ma_lop']) as $sv) {
            $d = $existing[$sv['ma_sv']] ?? null;
            $tong = $d['diem_tong'] ?? null;
            $rows[] = [
                $sv['ma_sv'],
                $sv['ho_ten'],
                diem_value($d['diem_chuyen_can'] ?? null),
                diem_value($d['diem_giua_ky'] ?? null),
                diem_value($d['diem_cuoi_ky'] ?? null),
                diem_value($tong),
                $tong === null ? '' : KetQua::diemChu((float) $tong),
            ];
        }

        $this->csv(
            "diem-{$filter['ma_lop']}-{$filter['ma_mh']}-{$filter['hoc_ky']}.csv",
            ['Mã SV', 'Họ tên', 'Chuyên cần', 'Giữa kỳ', 'Cuối kỳ', 'Tổng', 'Điểm chữ'],
            $rows
        );
    }

    // ---------------------------------------------------------------
    //  Nhập điểm từ file CSV: tải file -> xem trước, kiểm tra -> xác nhận ghi
    // ---------------------------------------------------------------

    // GET /admin/diem/nhap-file?ma_lop=...&ma_mh=...&hoc_ky=...
    public function importForm(): void
    {
        $filter = $this->requireFilter($_GET);
        $this->renderImport($filter);
    }

    // POST /admin/diem/nhap-file  (bước 2: đọc file, kiểm tra từng dòng, CHƯA ghi gì)
    public function importPreview(): void
    {
        verify_csrf();
        $filter = $this->requireFilter($_POST);

        $file = $_FILES['file'] ?? null;
        $error = NhapDiemCsv::checkUpload($file);
        if ($error !== null) {
            $this->renderImport($filter, $error);
            return;
        }

        try {
            $rows = NhapDiemCsv::read($file['tmp_name']);
        } catch (InvalidArgumentException $ex) {
            $this->renderImport($filter, $ex->getMessage());
            return;
        }

        $sinhVien = new SinhVien();
        $preview = NhapDiemCsv::validate(
            $rows,
            $filter['ma_lop'],
            array_column($sinhVien->listBasic($filter['ma_lop']), null, 'ma_sv'),
            array_column($sinhVien->listBasic(), null, 'ma_sv'),
            $this->diem->forClassSubject($filter['ma_lop'], $filter['ma_mh'], $filter['hoc_ky'])
        );

        // Chỉ giữ trong session các dòng sẽ ghi; điểm đọc từ file, null = giữ điểm cũ.
        // Token để nút "Xác nhận" chỉ ghi đúng bản xem trước này (mở 2 tab thì tab cũ hết hiệu lực).
        unset($_SESSION['nhap_diem']);
        if ($preview['summary']['error'] === 0) {
            $scores = [];
            foreach ($preview['rows'] as $row) {
                if (in_array($row['status'], ['new', 'update'], true)) {
                    $scores[$row['ma_sv']] = $row['input'];
                }
            }
            if ($scores) {
                $_SESSION['nhap_diem'] = [
                    'token'  => bin2hex(random_bytes(16)),
                    'filter' => $filter,
                    'file'   => basename((string) $file['name']),
                    'scores' => $scores,
                ];
            }
        }

        $this->renderImport($filter, null, $preview, (string) $file['name']);
    }

    // POST /admin/diem/nhap-file/xac-nhan  (bước 3: ghi vào CSDL trong 1 transaction)
    public function importConfirm(): void
    {
        verify_csrf();

        $pending = $_SESSION['nhap_diem'] ?? null;
        $token = $_POST['token'] ?? '';
        if (!$pending || !is_string($token) || !hash_equals($pending['token'], $token)) {
            set_flash('warning', 'Bản xem trước đã hết hạn hoặc đã được ghi. Vui lòng tải file lên lại.');
            redirect('admin/diem');
        }
        unset($_SESSION['nhap_diem']);   // mỗi bản xem trước chỉ ghi được 1 lần

        $filter = $pending['filter'];
        $back = 'admin/diem/nhap-file?' . http_build_query($filter);

        // Dữ liệu có thể đã đổi từ lúc xem trước (SV chuyển lớp...) => kiểm tra lại
        $dsLop = array_column((new SinhVien())->listBasic($filter['ma_lop']), null, 'ma_sv');
        if (array_diff_key($pending['scores'], $dsLop)) {
            set_flash('danger', 'Danh sách lớp đã thay đổi kể từ lúc xem trước. Vui lòng tải file lên lại.');
            redirect($back);
        }

        // Ghép với điểm hiện tại ngay lúc ghi: ô trống trong file = giữ điểm cũ
        $existing = $this->diem->forClassSubject($filter['ma_lop'], $filter['ma_mh'], $filter['hoc_ky']);
        $scores = [];
        $themMoi = 0;
        foreach ($pending['scores'] as $maSv => $input) {
            foreach (Diem::THANH_PHAN as $key => $column) {
                $scores[$maSv][$key] = $input[$key] ?? (isset($existing[$maSv][$column]) ? (float) $existing[$maSv][$column] : null);
            }
            if (!isset($existing[$maSv])) {
                $themMoi++;
            }
        }

        [$saved] = $this->diem->saveBatch($filter['ma_mh'], $filter['hoc_ky'], $scores);

        set_flash('success', sprintf(
            'Đã nhập điểm từ file "%s": %d sinh viên thêm mới, %d sinh viên cập nhật.',
            $pending['file'], $themMoi, $saved - $themMoi
        ));
        redirect('admin/diem?' . http_build_query($filter));
    }

    /** Bộ lọc bắt buộc hợp lệ, sai thì quay về trang Nhập điểm */
    private function requireFilter(array $source): array
    {
        $filter = $this->readFilter($source);
        $error = $this->validateFilter($filter, true);
        if ($error !== null) {
            set_flash('warning', $error);
            redirect('admin/diem');
        }
        return $filter;
    }

    private function renderImport(array $filter, ?string $error = null, ?array $preview = null, string $fileName = ''): void
    {
        $this->view('diem/nhap_file', [
            'pageTitle'  => 'Nhập điểm từ file',
            'activeMenu' => 'diem',
            'filter'     => $filter,
            'lop'        => (new Lop())->find($filter['ma_lop']),
            'mon'        => (new MonHoc())->find($filter['ma_mh']),
            'siSo'       => count((new SinhVien())->listBasic($filter['ma_lop'])),
            'error'      => $error,
            'preview'    => $preview,
            'fileName'   => $fileName,
            'token'      => $_SESSION['nhap_diem']['token'] ?? null,
        ], $error !== null || ($preview['summary']['error'] ?? 0) > 0 ? 422 : 200);
    }

    private function readFilter(array $source): array
    {
        return [
            'ma_lop' => is_string($source['ma_lop'] ?? null) ? trim($source['ma_lop']) : '',
            'ma_mh'  => is_string($source['ma_mh'] ?? null) ? trim($source['ma_mh']) : '',
            'hoc_ky' => is_string($source['hoc_ky'] ?? null) ? trim($source['hoc_ky']) : '',
        ];
    }

    /**
     * Trả về thông báo lỗi hoặc null nếu bộ lọc hợp lệ.
     * $required = false: chưa chọn đủ thì không coi là lỗi (lần đầu mở trang).
     */
    private function validateFilter(array $filter, bool $required): ?string
    {
        if ($filter['ma_lop'] === '' || $filter['ma_mh'] === '' || $filter['hoc_ky'] === '') {
            return $required ? 'Vui lòng chọn đủ lớp, môn học và học kỳ.' : '';
        }
        if (!(new Lop())->find($filter['ma_lop'])) {
            return 'Lớp không tồn tại.';
        }
        if (!(new MonHoc())->find($filter['ma_mh'])) {
            return 'Môn học không tồn tại.';
        }
        if (!Diem::isValidHocKy($filter['hoc_ky'])) {
            return 'Học kỳ không hợp lệ (đúng dạng: 2025-1).';
        }
        return null;
    }

    private function render(array $filter, ?string $filterError, array $dsSinhVien, array $existing, array $values, array $errors): void
    {
        $this->view('diem/index', [
            'pageTitle'   => 'Nhập điểm',
            'activeMenu'  => 'diem',
            'filter'      => $filter,
            'filterError' => $filterError,
            'dsLop'       => (new Lop())->all(),
            'dsMonHoc'    => (new MonHoc())->all(),
            'dsHocKy'     => $this->diem->hocKyOptions(),
            'dsSinhVien'  => $dsSinhVien,
            'existing'    => $existing,
            'values'      => $values,
            'errors'      => $errors,
        ], $errors ? 422 : 200);
    }
}
