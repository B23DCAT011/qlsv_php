<?php
/** Biến: $username, $error */
$flash = get_flash();   // lấy ở đây để hiện trong khung đăng nhập thay vì đầu trang
?>
<div class="auth-shell">
    <section class="auth-hero">
        <a href="<?= url() ?>" class="d-flex align-items-center gap-2 mb-auto text-decoration-none" title="Về trang chủ">
            <span class="brand-logo"><i class="bi bi-mortarboard-fill"></i></span>
            <span class="fw-bold fs-5 text-white">QLSV</span>
        </a>

        <div class="my-5">
            <h2 class="mb-3">Quản lý học tập gọn gàng, rõ ràng cho cả trường.</h2>
            <p class="mb-4">Theo dõi lớp học, môn học, điểm số và kết quả học tập của sinh viên ở cùng một nơi.</p>

            <div class="auth-feature">
                <i class="bi bi-pencil-square"></i>
                <div><strong>Nhập điểm cả lớp một lần</strong><span>Tự tính điểm tổng, điểm chữ và GPA hệ 4</span></div>
            </div>
            <div class="auth-feature">
                <i class="bi bi-bar-chart-line"></i>
                <div><strong>Báo cáo và xếp hạng</strong><span>Theo lớp, học kỳ hoặc tích lũy toàn khóa</span></div>
            </div>
            <div class="auth-feature">
                <i class="bi bi-envelope-exclamation"></i>
                <div><strong>Cảnh báo học tập qua email</strong><span>Nhắc kịp thời sinh viên nợ môn, GPA thấp</span></div>
            </div>
        </div>

        <div class="small text-white-50 mt-auto">&copy; <?= date('Y') ?> Hệ thống quản lý sinh viên</div>
    </section>

    <section class="auth-form-wrap">
        <div class="auth-form">
            <a href="<?= url() ?>" class="d-inline-flex align-items-center gap-1 small text-secondary text-decoration-none mb-4">
                <i class="bi bi-arrow-left"></i> Về trang chủ
            </a>

            <div class="d-lg-none d-flex align-items-center gap-2 mb-4">
                <span class="brand-logo"><i class="bi bi-mortarboard-fill"></i></span>
                <span class="fw-bold fs-5">QLSV</span>
            </div>

            <h1 class="h3 mb-1">Đăng nhập</h1>
            <p class="text-secondary mb-4">Chào mừng trở lại! Nhập tài khoản để tiếp tục.</p>

            <?php if ($flash && !$error): ?>
                <div class="alert alert-icon alert-<?= e($flash['type']) ?>">
                    <i class="bi bi-info-circle-fill"></i>
                    <div class="alert-body"><?= e($flash['message']) ?></div>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-icon alert-danger">
                    <i class="bi bi-x-octagon-fill"></i>
                    <div class="alert-body"><?= e($error) ?></div>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= url('login') ?>" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="username" class="form-label">Tên đăng nhập</label>
                    <div class="input-icon">
                        <i class="bi bi-person"></i>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= e($username) ?>" placeholder="VD: admin hoặc mã sinh viên"
                               autocomplete="username" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label">Mật khẩu</label>
                    <div class="input-icon position-relative">
                        <i class="bi bi-lock"></i>
                        <input type="password" class="form-control pe-5" id="password" name="password"
                               placeholder="Nhập mật khẩu" autocomplete="current-password" required>
                        <button type="button" class="password-toggle" id="togglePassword" aria-label="Hiện mật khẩu">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    Đăng nhập <i class="bi bi-arrow-right"></i>
                </button>
            </form>

            <p class="small text-secondary mt-4 mb-0">
                <i class="bi bi-info-circle"></i>
                Sinh viên đăng nhập bằng <strong>mã SV</strong>, mật khẩu lần đầu là ngày sinh (ddmmyyyy).
            </p>
        </div>
    </section>
</div>

<script>
    // Ẩn / hiện mật khẩu
    document.getElementById('togglePassword').addEventListener('click', function () {
        const input = document.getElementById('password');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        this.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        this.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    });
</script>
