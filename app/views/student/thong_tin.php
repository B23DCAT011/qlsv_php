<?php /** Sinh viên tự sửa thông tin liên hệ. Biến: $sv, $data, $errors */ ?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h1 class="h5 mb-0"><i class="bi bi-person-lines-fill"></i> Thông tin liên hệ</h1>
            </div>
            <div class="card-body">
                <p class="text-muted small">
                    Bạn chỉ được sửa email, số điện thoại và địa chỉ.
                    Họ tên, ngày sinh, lớp... cần sai sót thì liên hệ phòng đào tạo.
                </p>

                <form method="post" action="<?= url('sinh-vien/thong-tin') ?>" novalidate>
                    <?= csrf_field() ?>
                    <?= method_field('PUT') ?>

                    <div class="mb-3">
                        <label class="form-label">Họ tên</label>
                        <input type="text" class="form-control" value="<?= e($sv['ho_ten'] . ' (' . $sv['ma_sv'] . ')') ?>" disabled>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" maxlength="100"
                               class="form-control<?= invalid($errors, 'email') ?>" value="<?= e($data['email']) ?>">
                        <?= error_feedback($errors, 'email') ?>
                    </div>

                    <div class="mb-3">
                        <label for="so_dt" class="form-label">Số điện thoại</label>
                        <input type="tel" id="so_dt" name="so_dt" maxlength="15"
                               class="form-control<?= invalid($errors, 'so_dt') ?>" value="<?= e($data['so_dt']) ?>">
                        <?= error_feedback($errors, 'so_dt') ?>
                    </div>

                    <div class="mb-3">
                        <label for="dia_chi" class="form-label">Địa chỉ</label>
                        <input type="text" id="dia_chi" name="dia_chi" maxlength="200"
                               class="form-control<?= invalid($errors, 'dia_chi') ?>" value="<?= e($data['dia_chi']) ?>">
                        <?= error_feedback($errors, 'dia_chi') ?>
                    </div>

                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Lưu</button>
                    <a href="<?= url('sinh-vien') ?>" class="btn btn-outline-secondary">Quay lại</a>
                </form>
            </div>
        </div>
    </div>
</div>
