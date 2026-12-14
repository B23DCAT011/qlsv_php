<?php /** Biến: $code, $message */ ?>
<div class="d-flex align-items-center justify-content-center text-center" style="min-height:60vh">
    <div class="py-5 px-3">
        <div class="error-code mb-3"><?= (int) $code ?></div>
        <p class="lead fw-medium mb-1"><?= e($message) ?></p>
        <p class="text-secondary mb-4">Hãy kiểm tra lại đường dẫn hoặc quay về trang chủ.</p>
        <a href="<?= url() ?>" class="btn btn-primary"><i class="bi bi-house"></i> Về trang chủ</a>
    </div>
</div>
