<?php /** Biến: $errors, $canCancel, $cancelUrl */ ?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h1 class="h5 mb-0"><i class="bi bi-key"></i> Đổi mật khẩu</h1>
            </div>
            <div class="card-body">
                <form method="post" action="<?= url('doi-mat-khau') ?>" novalidate>
                    <?= csrf_field() ?>
                    <?php foreach ([
                        'current_password' => 'Mật khẩu hiện tại',
                        'new_password'     => 'Mật khẩu mới',
                        'confirm_password' => 'Nhập lại mật khẩu mới',
                    ] as $field => $label): ?>
                        <div class="mb-3">
                            <label for="<?= $field ?>" class="form-label"><?= $label ?></label>
                            <input type="password" id="<?= $field ?>" name="<?= $field ?>"
                                   class="form-control<?= invalid($errors, $field) ?>" required>
                            <?= error_feedback($errors, $field) ?>
                        </div>
                    <?php endforeach; ?>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Lưu mật khẩu
                    </button>
                    <?php if ($canCancel): ?>
                        <a href="<?= e($cancelUrl) ?>" class="btn btn-outline-secondary">Hủy</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>
