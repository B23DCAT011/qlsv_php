<?php
/** Form thêm/sửa lớp. Biến: $data, $errors, $isEdit */
$action = $isEdit ? url('admin/lop/' . rawurlencode($data['ma_lop'])) : url('admin/lop');
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= url('admin/lop') ?>">Lớp học</a></li>
        <li class="breadcrumb-item active"><?= $isEdit ? 'Sửa ' . e($data['ma_lop']) : 'Thêm mới' ?></li>
    </ol>
</nav>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h1 class="h5 mb-0"><?= $isEdit ? 'Sửa thông tin lớp' : 'Thêm lớp mới' ?></h1>
    </div>
    <div class="card-body">
        <form method="post" action="<?= $action ?>" novalidate>
            <?= csrf_field() ?>
            <?= $isEdit ? method_field('PUT') : '' ?>

            <div class="row g-3">
                <div class="col-md-4">
                    <label for="ma_lop" class="form-label">Mã lớp <span class="text-danger">*</span></label>
                    <input type="text" id="ma_lop" name="ma_lop" maxlength="10"
                           class="form-control<?= invalid($errors, 'ma_lop') ?>"
                           value="<?= e($data['ma_lop']) ?>"
                           <?= $isEdit ? 'readonly' : 'required autofocus' ?>>
                    <?= error_feedback($errors, 'ma_lop') ?>
                    <?php if ($isEdit): ?>
                        <div class="form-text">Mã lớp không được sửa vì đang được sinh viên tham chiếu.</div>
                    <?php endif; ?>
                </div>

                <div class="col-md-8">
                    <label for="ten_lop" class="form-label">Tên lớp <span class="text-danger">*</span></label>
                    <input type="text" id="ten_lop" name="ten_lop" maxlength="100"
                           class="form-control<?= invalid($errors, 'ten_lop') ?>"
                           value="<?= e($data['ten_lop']) ?>" required <?= $isEdit ? 'autofocus' : '' ?>>
                    <?= error_feedback($errors, 'ten_lop') ?>
                </div>

                <div class="col-md-8">
                    <label for="nganh" class="form-label">Ngành</label>
                    <input type="text" id="nganh" name="nganh" maxlength="100"
                           class="form-control<?= invalid($errors, 'nganh') ?>"
                           value="<?= e($data['nganh']) ?>">
                    <?= error_feedback($errors, 'nganh') ?>
                </div>

                <div class="col-md-4">
                    <label for="nam_nhap_hoc" class="form-label">Năm nhập học</label>
                    <input type="number" id="nam_nhap_hoc" name="nam_nhap_hoc" min="2000" max="<?= date('Y') + 1 ?>"
                           class="form-control<?= invalid($errors, 'nam_nhap_hoc') ?>"
                           value="<?= e($data['nam_nhap_hoc']) ?>">
                    <?= error_feedback($errors, 'nam_nhap_hoc') ?>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> <?= $isEdit ? 'Cập nhật' : 'Thêm lớp' ?>
                </button>
                <a href="<?= url('admin/lop') ?>" class="btn btn-outline-secondary">Quay lại</a>
            </div>
        </form>
    </div>
</div>
