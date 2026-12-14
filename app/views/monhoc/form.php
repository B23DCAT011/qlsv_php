<?php
/** Form thêm/sửa môn học. Biến: $data, $errors, $isEdit */
$action = $isEdit ? url('admin/mon-hoc/' . rawurlencode($data['ma_mh'])) : url('admin/mon-hoc');
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= url('admin/mon-hoc') ?>">Môn học</a></li>
        <li class="breadcrumb-item active"><?= $isEdit ? 'Sửa ' . e($data['ma_mh']) : 'Thêm mới' ?></li>
    </ol>
</nav>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h1 class="h5 mb-0"><?= $isEdit ? 'Sửa thông tin môn học' : 'Thêm môn học mới' ?></h1>
    </div>
    <div class="card-body">
        <form method="post" action="<?= $action ?>" novalidate>
            <?= csrf_field() ?>
            <?= $isEdit ? method_field('PUT') : '' ?>

            <div class="row g-3">
                <div class="col-md-3">
                    <label for="ma_mh" class="form-label">Mã môn <span class="text-danger">*</span></label>
                    <input type="text" id="ma_mh" name="ma_mh" maxlength="10"
                           class="form-control<?= invalid($errors, 'ma_mh') ?>"
                           value="<?= e($data['ma_mh']) ?>"
                           <?= $isEdit ? 'readonly' : 'required autofocus' ?>>
                    <?= error_feedback($errors, 'ma_mh') ?>
                    <?php if ($isEdit): ?>
                        <div class="form-text">Mã môn không được sửa vì đang được bảng điểm tham chiếu.</div>
                    <?php endif; ?>
                </div>

                <div class="col-md-6">
                    <label for="ten_mh" class="form-label">Tên môn học <span class="text-danger">*</span></label>
                    <input type="text" id="ten_mh" name="ten_mh" maxlength="100"
                           class="form-control<?= invalid($errors, 'ten_mh') ?>"
                           value="<?= e($data['ten_mh']) ?>" required <?= $isEdit ? 'autofocus' : '' ?>>
                    <?= error_feedback($errors, 'ten_mh') ?>
                </div>

                <div class="col-md-3">
                    <label for="so_tin_chi" class="form-label">Số tín chỉ <span class="text-danger">*</span></label>
                    <input type="number" id="so_tin_chi" name="so_tin_chi" min="1" max="10"
                           class="form-control<?= invalid($errors, 'so_tin_chi') ?>"
                           value="<?= e($data['so_tin_chi']) ?>" required>
                    <?= error_feedback($errors, 'so_tin_chi') ?>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> <?= $isEdit ? 'Cập nhật' : 'Thêm môn học' ?>
                </button>
                <a href="<?= url('admin/mon-hoc') ?>" class="btn btn-outline-secondary">Quay lại</a>
            </div>
        </form>
    </div>
</div>
