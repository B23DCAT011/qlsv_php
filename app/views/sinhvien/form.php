<?php
/** Form thêm/sửa sinh viên. Biến: $data, $errors, $isEdit, $dsLop */
$action = $isEdit ? url('admin/sinh-vien/' . rawurlencode($data['ma_sv'])) : url('admin/sinh-vien');
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= url('admin/sinh-vien') ?>">Sinh viên</a></li>
        <?php if ($isEdit): ?>
            <li class="breadcrumb-item"><a href="<?= url('admin/sinh-vien/' . rawurlencode($data['ma_sv'])) ?>"><?= e($data['ma_sv']) ?></a></li>
            <li class="breadcrumb-item active">Sửa</li>
        <?php else: ?>
            <li class="breadcrumb-item active">Thêm mới</li>
        <?php endif; ?>
    </ol>
</nav>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h1 class="h5 mb-0"><?= $isEdit ? 'Sửa thông tin sinh viên' : 'Thêm sinh viên mới' ?></h1>
    </div>
    <div class="card-body">
        <?php if (!$isEdit): ?>
            <div class="alert alert-info py-2 small">
                <i class="bi bi-info-circle"></i>
                Hệ thống tự tạo tài khoản: tên đăng nhập = mã SV, mật khẩu = ngày sinh dạng ddmmyyyy.
            </div>
        <?php endif; ?>

        <form method="post" action="<?= $action ?>" novalidate>
            <?= csrf_field() ?>
            <?= $isEdit ? method_field('PUT') : '' ?>

            <div class="row g-3">
                <div class="col-md-3">
                    <label for="ma_sv" class="form-label">Mã SV <span class="text-danger">*</span></label>
                    <input type="text" id="ma_sv" name="ma_sv" maxlength="10"
                           class="form-control<?= invalid($errors, 'ma_sv') ?>"
                           value="<?= e($data['ma_sv']) ?>"
                           <?= $isEdit ? 'readonly' : 'required autofocus' ?>>
                    <?= error_feedback($errors, 'ma_sv') ?>
                </div>

                <div class="col-md-5">
                    <label for="ho_ten" class="form-label">Họ tên <span class="text-danger">*</span></label>
                    <input type="text" id="ho_ten" name="ho_ten" maxlength="100"
                           class="form-control<?= invalid($errors, 'ho_ten') ?>"
                           value="<?= e($data['ho_ten']) ?>" required>
                    <?= error_feedback($errors, 'ho_ten') ?>
                </div>

                <div class="col-md-4">
                    <label for="ma_lop" class="form-label">Lớp <span class="text-danger">*</span></label>
                    <select id="ma_lop" name="ma_lop" class="form-select<?= invalid($errors, 'ma_lop') ?>" required>
                        <option value="">-- Chọn lớp --</option>
                        <?php foreach ($dsLop as $lop): ?>
                            <option value="<?= e($lop['ma_lop']) ?>"<?= selected($lop['ma_lop'], (string) $data['ma_lop']) ?>>
                                <?= e($lop['ma_lop'] . ' - ' . $lop['ten_lop']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= error_feedback($errors, 'ma_lop') ?>
                </div>

                <div class="col-md-3">
                    <label for="ngay_sinh" class="form-label">Ngày sinh <span class="text-danger">*</span></label>
                    <input type="date" id="ngay_sinh" name="ngay_sinh"
                           class="form-control<?= invalid($errors, 'ngay_sinh') ?>"
                           value="<?= e($data['ngay_sinh']) ?>" required>
                    <?= error_feedback($errors, 'ngay_sinh') ?>
                </div>

                <div class="col-md-3">
                    <label for="gioi_tinh" class="form-label">Giới tính</label>
                    <select id="gioi_tinh" name="gioi_tinh" class="form-select<?= invalid($errors, 'gioi_tinh') ?>">
                        <option value="">-- Không chọn --</option>
                        <?php foreach (SinhVien::GIOI_TINH as $gt): ?>
                            <option value="<?= e($gt) ?>"<?= selected($gt, (string) $data['gioi_tinh']) ?>><?= e($gt) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= error_feedback($errors, 'gioi_tinh') ?>
                </div>

                <div class="col-md-6">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" maxlength="100"
                           class="form-control<?= invalid($errors, 'email') ?>"
                           value="<?= e($data['email']) ?>">
                    <?= error_feedback($errors, 'email') ?>
                </div>

                <div class="col-md-4">
                    <label for="so_dt" class="form-label">Số điện thoại</label>
                    <input type="tel" id="so_dt" name="so_dt" maxlength="15"
                           class="form-control<?= invalid($errors, 'so_dt') ?>"
                           value="<?= e($data['so_dt']) ?>">
                    <?= error_feedback($errors, 'so_dt') ?>
                </div>

                <div class="col-md-8">
                    <label for="dia_chi" class="form-label">Địa chỉ</label>
                    <input type="text" id="dia_chi" name="dia_chi" maxlength="200"
                           class="form-control<?= invalid($errors, 'dia_chi') ?>"
                           value="<?= e($data['dia_chi']) ?>">
                    <?= error_feedback($errors, 'dia_chi') ?>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> <?= $isEdit ? 'Cập nhật' : 'Thêm sinh viên' ?>
                </button>
                <a href="<?= $isEdit ? url('admin/sinh-vien/' . rawurlencode($data['ma_sv'])) : url('admin/sinh-vien') ?>"
                   class="btn btn-outline-secondary">Quay lại</a>
            </div>
        </form>
    </div>
</div>
