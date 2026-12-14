<?php /** Chi tiết sinh viên. Biến: $sv, $taiKhoan, $tongKet */
$maUrl = rawurlencode($sv['ma_sv']);
?>
<nav aria-label="breadcrumb" class="d-print-none">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= url('admin/sinh-vien') ?>">Sinh viên</a></li>
        <li class="breadcrumb-item active"><?= e($sv['ma_sv']) ?></li>
    </ol>
</nav>

<!-- Tiêu đề chỉ hiện khi in -->
<div class="d-none d-print-block text-center mb-3">
    <h1 class="h4 mb-0">BẢNG ĐIỂM SINH VIÊN</h1>
    <div class="small">Ngày in: <?= date('d/m/Y') ?></div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
    <div class="d-flex align-items-center gap-3">
        <span class="avatar" style="width:52px;height:52px;font-size:1.3rem"><?= e(avatar_initial($sv['ho_ten'])) ?></span>
        <div>
            <h1 class="h3 mb-1"><?= e($sv['ho_ten']) ?></h1>
            <span class="badge badge-soft primary"><?= e($sv['ma_sv']) ?></span>
            <span class="badge badge-soft neutral"><?= e($sv['ma_lop']) ?></span>
        </div>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer"></i> In bảng điểm
        </button>
        <a href="<?= url("admin/sinh-vien/$maUrl/sua") ?>" class="btn btn-primary">
            <i class="bi bi-pencil"></i> Sửa
        </a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Thông tin cá nhân</div>
            <div class="card-body">
                <dl class="info-list">
                    <?php foreach ([
                        'Họ tên'    => $sv['ho_ten'],
                        'Mã SV'     => $sv['ma_sv'],
                        'Lớp'       => $sv['ma_lop'] . ' - ' . $sv['ten_lop'],
                        'Ngành'     => $sv['nganh'] ?? '-',
                        'Ngày sinh' => $sv['ngay_sinh'] ? date('d/m/Y', strtotime($sv['ngay_sinh'])) : '-',
                        'Giới tính' => $sv['gioi_tinh'] ?? '-',
                        'Email'     => $sv['email'] ?? '-',
                        'Số ĐT'     => $sv['so_dt'] ?? '-',
                        'Địa chỉ'   => $sv['dia_chi'] ?? '-',
                    ] as $label => $value): ?>
                        <div><dt><?= $label ?></dt><dd class="text-break"><?= e($value) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-4 d-print-none">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Tài khoản đăng nhập</div>
            <div class="card-body">
                <?php if ($taiKhoan): ?>
                    <dl class="info-list info-list-compact mb-3">
                        <div><dt>Tên đăng nhập</dt><dd><?= e($taiKhoan['username']) ?></dd></div>
                        <div><dt>Tạo lúc</dt><dd><?= e(date('d/m/Y H:i', strtotime($taiKhoan['created_at']))) ?></dd></div>
                        <div>
                            <dt>Trạng thái</dt>
                            <dd>
                                <?php if ($taiKhoan['doi_mat_khau']): ?>
                                    <span class="badge badge-soft warning">Chưa đổi mật khẩu</span>
                                <?php else: ?>
                                    <span class="badge badge-soft success">Đã đổi mật khẩu</span>
                                <?php endif; ?>
                            </dd>
                        </div>
                    </dl>
                <?php else: ?>
                    <p class="text-muted">Sinh viên chưa có tài khoản.</p>
                <?php endif; ?>

                <form method="post" action="<?= url("admin/sinh-vien/$maUrl/reset-mat-khau") ?>"
                      onsubmit="return confirm('Đặt lại mật khẩu về ngày sinh (ddmmyyyy)?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-warning btn-sm">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <?= $taiKhoan ? 'Đặt lại mật khẩu' : 'Tạo tài khoản' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<h2 class="h5 mb-3">Kết quả học tập</h2>
<?php require __DIR__ . '/../partials/tong_ket.php'; ?>
<?php require __DIR__ . '/../partials/bang_diem.php'; ?>
