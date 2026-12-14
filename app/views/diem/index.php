<?php
/**
 * Nhập điểm hàng loạt.
 * Biến: $filter, $filterError (null = đã chọn đủ & hợp lệ), $dsLop, $dsMonHoc, $dsHocKy,
 *       $dsSinhVien, $existing (điểm trong CSDL), $values (giá trị ô nhập), $errors
 */
$ready = $filterError === null;
?>
<h1 class="h3 mb-3">Nhập điểm</h1>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="<?= url('admin/diem') ?>" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="f_lop" class="form-label small mb-1">Lớp</label>
                <select id="f_lop" name="ma_lop" class="form-select" required>
                    <option value="">-- Chọn lớp --</option>
                    <?php foreach ($dsLop as $lop): ?>
                        <option value="<?= e($lop['ma_lop']) ?>"<?= selected($lop['ma_lop'], $filter['ma_lop']) ?>>
                            <?= e($lop['ma_lop'] . ' - ' . $lop['ten_lop']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="f_mon" class="form-label small mb-1">Môn học</label>
                <select id="f_mon" name="ma_mh" class="form-select" required>
                    <option value="">-- Chọn môn --</option>
                    <?php foreach ($dsMonHoc as $mon): ?>
                        <option value="<?= e($mon['ma_mh']) ?>"<?= selected($mon['ma_mh'], $filter['ma_mh']) ?>>
                            <?= e($mon['ten_mh'] . ' (' . $mon['so_tin_chi'] . ' TC)') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label for="f_hk" class="form-label small mb-1">Học kỳ</label>
                <select id="f_hk" name="hoc_ky" class="form-select" required>
                    <option value="">-- Chọn --</option>
                    <?php foreach ($dsHocKy as $hk): ?>
                        <option value="<?= e($hk) ?>"<?= selected($hk, $filter['hoc_ky']) ?>><?= e($hk) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-primary"><i class="bi bi-table"></i> Hiển thị</button>
            </div>
        </form>
    </div>
</div>

<?php if ($filterError): ?>
    <div class="alert alert-danger"><?= e($filterError) ?></div>
<?php elseif (!$ready): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> Chọn lớp, môn học và học kỳ rồi bấm <strong>Hiển thị</strong> để nhập điểm cho cả lớp.
    </div>
<?php endif; ?>

<?php if ($ready): ?>
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle"></i> Có ô điểm không hợp lệ (tô đỏ bên dưới). Chưa lưu gì cả, hãy sửa lại rồi bấm Lưu.
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>
                <strong><?= e($filter['ma_lop']) ?></strong> &middot; <?= e($filter['ma_mh']) ?>
                &middot; <?= e(hoc_ky_label($filter['hoc_ky'])) ?>
                <span class="text-muted small">(<?= count($dsSinhVien) ?> sinh viên)</span>
            </span>
            <span class="d-flex gap-2">
                <a href="<?= url('admin/diem/nhap-file?' . http_build_query($filter)) ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-upload"></i> Nhập từ file
                </a>
                <a href="<?= url('admin/diem/xuat-csv?' . http_build_query($filter)) ?>" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-filetype-csv"></i> Xuất CSV
                </a>
            </span>
        </div>

        <?php if (!$dsSinhVien): ?>
            <div class="card-body text-center text-muted">Lớp chưa có sinh viên.</div>
        <?php else: ?>
            <form method="post" action="<?= url('admin/diem') ?>" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="ma_lop" value="<?= e($filter['ma_lop']) ?>">
                <input type="hidden" name="ma_mh" value="<?= e($filter['ma_mh']) ?>">
                <input type="hidden" name="hoc_ky" value="<?= e($filter['hoc_ky']) ?>">

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-primary">
                            <tr>
                                <th style="width:50px">STT</th>
                                <th>Mã SV</th>
                                <th>Họ tên</th>
                                <th class="text-center">Chuyên cần<br><small class="fw-normal">10%</small></th>
                                <th class="text-center">Giữa kỳ<br><small class="fw-normal">30%</small></th>
                                <th class="text-center">Cuối kỳ<br><small class="fw-normal">60%</small></th>
                                <th class="text-center">Tổng hiện tại</th>
                                <th class="text-center">Chữ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dsSinhVien as $i => $sv): ?>
                                <?php
                                $maSv = $sv['ma_sv'];
                                $tong = $existing[$maSv]['diem_tong'] ?? null;
                                ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td class="fw-semibold"><?= e($maSv) ?></td>
                                    <td><?= e($sv['ho_ten']) ?></td>
                                    <?php foreach (array_keys(Diem::THANH_PHAN) as $key): ?>
                                        <?php $err = $errors[$maSv][$key] ?? null; ?>
                                        <td class="text-center">
                                            <input type="text" inputmode="decimal" autocomplete="off"
                                                   name="diem[<?= e($maSv) ?>][<?= $key ?>]"
                                                   value="<?= e($values[$maSv][$key] ?? '') ?>"
                                                   class="form-control form-control-sm score-input<?= $err ? ' is-invalid' : '' ?>"
                                                   <?= $err ? 'title="' . e($err) . '"' : '' ?>>
                                            <?php if ($err): ?>
                                                <div class="invalid-feedback d-block small"><?= e($err) ?></div>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td class="text-center fw-semibold"><?= format_diem($tong) ?></td>
                                    <td class="text-center"><?= badge_diem_chu($tong === null ? null : KetQua::diemChu((float) $tong)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="small text-muted">
                        Điểm từ 0 đến 10, dùng dấu chấm hoặc phẩy. Để trống = chưa có điểm.
                        Để trống cả 3 ô = xóa điểm môn này của sinh viên.
                    </span>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-save"></i> Lưu điểm cả lớp
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>
