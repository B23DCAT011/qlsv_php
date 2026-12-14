<?php
/**
 * Nhập điểm từ file CSV.
 * Biến: $filter, $lop, $mon, $siSo, $error (lỗi file), $fileName,
 *       $preview (null = bước 1; có = bước 2: ['rows', 'summary', 'missing']), $token (null = không có gì để ghi)
 */
$step = $preview === null ? 1 : 2;
$backUrl = url('admin/diem?' . http_build_query($filter));
$soLoi = $preview['summary']['error'] ?? 0;
$soGhi = ($preview['summary']['new'] ?? 0) + ($preview['summary']['update'] ?? 0);

$trangThai = [
    'new'    => ['success', 'Thêm mới'],
    'update' => ['primary', 'Cập nhật'],
    'same'   => ['neutral', 'Không đổi'],
    'skip'   => ['neutral', 'Bỏ qua'],
    'error'  => ['danger', 'Lỗi'],
];

/** Ô điểm trong bảng xem trước: điểm đổi thì hiện "cũ → mới" */
$oDiem = function (array $row, string $key): string {
    if ($row['status'] === 'error') {
        $raw = $row[$key] === '' ? '<span class="text-muted">-</span>' : e($row[$key]);
        return !empty($row['invalid'][$key]) ? '<span class="text-danger fw-semibold">' . $raw . '</span>' : $raw;
    }
    $old = $row['old'][$key];
    $new = $row['new'][$key];
    if ($new === null) {
        return '<span class="text-muted">-</span>';
    }
    if ($old !== null && $old != $new) {
        return '<span class="diff-old">' . e(diem_value($old)) . '</span><span class="diff-new">' . e(diem_value($new)) . '</span>';
    }
    return $old === null ? '<span class="diff-new">' . e(diem_value($new)) . '</span>' : e(diem_value($new));
};
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
        <h1 class="h3">Nhập điểm từ file</h1>
        <div class="page-subtitle">
            <?= e($lop['ten_lop']) ?> (<?= e($filter['ma_lop']) ?>) &middot; <?= e($mon['ten_mh']) ?>
            &middot; <?= e(hoc_ky_label($filter['hoc_ky'])) ?> &middot; <?= $siSo ?> sinh viên
        </div>
    </div>
    <a href="<?= $backUrl ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Về bảng nhập điểm</a>
</div>

<ol class="steps">
    <li class="<?= $step === 1 ? 'active' : 'done' ?>">
        <span class="step-num"><?= $step === 1 ? '1' : '<i class="bi bi-check-lg"></i>' ?></span> Tải file lên
    </li>
    <li class="<?= $step === 2 ? 'active' : '' ?>"><span class="step-num">2</span> Kiểm tra &amp; xem trước</li>
    <li><span class="step-num">3</span> Ghi vào hệ thống</li>
</ol>

<?php if ($error): ?>
    <div class="alert alert-icon alert-danger">
        <i class="bi bi-x-octagon-fill"></i>
        <div class="alert-body"><?= e($error) ?></div>
    </div>
<?php endif; ?>

<?php ob_start();   // khối tải file: bước 1 nằm trên cùng, bước 2 (file lỗi) nằm dưới bảng kết quả ?>
    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-upload"></i> <?= $step === 1 ? 'Chọn file điểm' : 'Tải file khác' ?></div>
                <div class="card-body">
                    <form method="post" action="<?= url('admin/diem/nhap-file') ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <?php foreach ($filter as $k => $v): ?>
                            <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                        <?php endforeach; ?>
                        <label class="upload-zone" for="file">
                            <i class="bi bi-file-earmark-spreadsheet"></i>
                            <span class="fw-semibold">Chọn file .csv</span>
                            <span class="small text-secondary">Tối đa 1 MB, <?= NhapDiemCsv::MAX_ROWS ?> dòng</span>
                            <input type="file" id="file" name="file" accept=".csv,text/csv" class="form-control mt-2" required>
                        </label>
                        <div class="d-flex justify-content-end mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> Kiểm tra file
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-info-circle"></i> Định dạng file</div>
                <div class="card-body small">
                    <ul class="ps-3 mb-3">
                        <li>Dòng đầu là tiêu đề, có cột <strong>Mã SV</strong> và ít nhất 1 trong 3 cột
                            <strong>Chuyên cần</strong>, <strong>Giữa kỳ</strong>, <strong>Cuối kỳ</strong>.</li>
                        <li>Điểm từ 0 đến 10, dùng dấu chấm hoặc phẩy (8.5 hay 8,5 đều được).</li>
                        <li>Ô trống hoặc thiếu cột = <strong>giữ nguyên điểm cũ</strong>. Muốn xóa điểm, dùng bảng nhập điểm.</li>
                        <li>Cột <strong>Họ tên</strong> (nếu có) chỉ dùng để đối chiếu, lệch thì cảnh báo.</li>
                        <li>Có lỗi ở bất kỳ dòng nào thì <strong>không ghi dòng nào</strong>.</li>
                        <li>Excel: File &rarr; Save As &rarr; <em>CSV UTF-8</em>.</li>
                    </ul>
                    <a href="<?= url('admin/diem/xuat-csv?' . http_build_query($filter)) ?>" class="btn btn-sm btn-outline-success">
                        <i class="bi bi-download"></i> Tải file mẫu (danh sách lớp + điểm hiện tại)
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php $formTaiFile = ob_get_clean(); ?>

<?php if ($step === 1): ?>
    <?= $formTaiFile ?>
<?php endif; ?>

<?php if ($preview): ?>
    <?php $s = $preview['summary']; ?>
    <div class="row g-3 mb-3">
        <?php foreach ([
            ['Thêm mới', $s['new'], 'bi-plus-circle', 'success'],
            ['Cập nhật', $s['update'], 'bi-arrow-repeat', 'primary'],
            ['Không đổi / bỏ qua', $s['same'] + $s['skip'], 'bi-dash-circle', 'info'],
            ['Dòng lỗi', $s['error'], 'bi-exclamation-octagon', 'danger'],
        ] as [$label, $value, $icon, $tone]): ?>
            <div class="col-6 col-xl-3">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="stat-icon tone-<?= $tone ?>"><i class="bi <?= $icon ?>"></i></div>
                        <div>
                            <div class="stat-label"><?= $label ?></div>
                            <div class="stat-value"><?= (int) $value ?></div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($soLoi > 0): ?>
        <div class="alert alert-icon alert-danger">
            <i class="bi bi-x-octagon-fill"></i>
            <div class="alert-body">
                File có <strong><?= $soLoi ?> dòng lỗi</strong> (tô đỏ bên dưới). <strong>Chưa ghi gì vào hệ thống</strong>,
                hãy sửa file rồi tải lên lại.
            </div>
        </div>
    <?php elseif ($soGhi === 0): ?>
        <div class="alert alert-icon alert-info">
            <i class="bi bi-info-circle-fill"></i>
            <div class="alert-body">Điểm trong file giống hệt điểm hiện có, không có gì để ghi.</div>
        </div>
    <?php endif; ?>

    <?php if ($preview['missing']): ?>
        <div class="alert alert-icon alert-warning">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div class="alert-body">
                <?= count($preview['missing']) ?> sinh viên của lớp không có trong file, điểm sẽ giữ nguyên:
                <?= e(implode(', ', array_slice($preview['missing'], 0, 15))) ?><?= count($preview['missing']) > 15 ? ', ...' : '' ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-file-earmark-text"></i> <?= e($fileName) ?>
                <span class="text-secondary small">(<?= count($preview['rows']) ?> dòng)</span></span>
            <?php if ($soLoi > 0): ?>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="onlyErrors">
                    <label class="form-check-label small" for="onlyErrors">Chỉ hiện dòng lỗi</label>
                </div>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="previewTable">
                <thead>
                    <tr>
                        <th class="text-center" style="width:64px">Dòng</th>
                        <th>Sinh viên</th>
                        <th class="text-center">Chuyên cần</th>
                        <th class="text-center">Giữa kỳ</th>
                        <th class="text-center">Cuối kỳ</th>
                        <th class="text-center">Tổng</th>
                        <th>Kết quả kiểm tra</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($preview['rows'] as $row): ?>
                        <?php
                        [$color, $label] = $trangThai[$row['status']];
                        $tong = $row['status'] === 'error' ? null : NhapDiemCsv::diemTong($row['new']);
                        ?>
                        <tr class="<?= $row['status'] === 'error' ? 'row-error' : '' ?>">
                            <td class="text-center text-secondary"><?= $row['line'] ?></td>
                            <td class="text-nowrap">
                                <div class="fw-semibold"><?= $row['ma_sv'] === '' ? '<span class="text-muted">(trống)</span>' : e($row['ma_sv']) ?></div>
                                <div class="small text-secondary"><?= e($row['ho_ten']) ?></div>
                            </td>
                            <?php foreach (array_keys(Diem::THANH_PHAN) as $key): ?>
                                <td class="text-center text-nowrap"><?= $oDiem($row, $key) ?></td>
                            <?php endforeach; ?>
                            <td class="text-center text-nowrap">
                                <?php if ($tong === null): ?>
                                    <span class="text-muted">-</span>
                                <?php else: ?>
                                    <span class="fw-semibold"><?= e(diem_value($tong)) ?></span>
                                    <?= badge_diem_chu(KetQua::diemChu($tong)) ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-soft <?= $color ?>"><?= $label ?></span>
                                <?php foreach ($row['errors'] as $msg): ?>
                                    <div class="small text-danger mt-1"><i class="bi bi-x-circle"></i> <?= e($msg) ?></div>
                                <?php endforeach; ?>
                                <?php foreach ($row['warnings'] as $msg): ?>
                                    <div class="small text-warning-emphasis mt-1"><i class="bi bi-exclamation-triangle"></i> <?= e($msg) ?></div>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($token !== null): ?>
            <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="small text-secondary">
                    Sẽ ghi <strong><?= $soGhi ?></strong> sinh viên trong 1 lần (lỗi giữa chừng thì hủy toàn bộ).
                    Ô điểm tô màu là điểm mới, gạch ngang là điểm cũ.
                </span>
                <div class="d-flex gap-2">
                    <a href="<?= url('admin/diem/nhap-file?' . http_build_query($filter)) ?>" class="btn btn-outline-secondary">Chọn file khác</a>
                    <form method="post" action="<?= url('admin/diem/nhap-file/xac-nhan') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="token" value="<?= e($token) ?>">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check2-circle"></i> Xác nhận ghi <?= $soGhi ?> sinh viên
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($token === null): ?>
        <div class="mt-3"><?= $formTaiFile ?></div>
    <?php endif; ?>

    <?php if ($soLoi > 0): ?>
        <script>
            // Bật/tắt chỉ hiện các dòng lỗi
            document.getElementById('onlyErrors').addEventListener('change', function () {
                document.querySelectorAll('#previewTable tbody tr:not(.row-error)')
                    .forEach(tr => tr.classList.toggle('d-none', this.checked));
            });
        </script>
    <?php endif; ?>
<?php endif; ?>
