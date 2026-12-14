<?php /** Biến: $sv, $tongKet */ ?>
<div class="d-none d-print-block text-center mb-3">
    <h1 class="h4 mb-0">BẢNG ĐIỂM SINH VIÊN</h1>
    <div><?= e($sv['ho_ten'] . ' - ' . $sv['ma_sv'] . ' - ' . $sv['ma_lop']) ?></div>
    <div class="small">Ngày in: <?= date('d/m/Y') ?></div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4 d-print-none">
    <div>
        <h1 class="h3">Xin chào, <?= e(preg_replace('/^.*\s/u', '', $sv['ho_ten'])) ?>!</h1>
        <div class="page-subtitle">Đây là kết quả học tập mới nhất của bạn.</div>
    </div>
    <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
        <i class="bi bi-printer"></i> In bảng điểm
    </button>
</div>

<?php require __DIR__ . '/../partials/tong_ket.php'; ?>

<div class="row g-4">
    <div class="col-lg-4 d-print-none">
        <div class="card">
            <div class="card-body text-center pt-4">
                <span class="avatar avatar-lg mb-3"><?= e(avatar_initial($sv['ho_ten'])) ?></span>
                <h2 class="h5 mb-1"><?= e($sv['ho_ten']) ?></h2>
                <span class="badge badge-soft primary"><?= e($sv['ma_sv']) ?></span>
            </div>
            <ul class="list-group list-group-flush profile-list">
                <li class="list-group-item"><i class="bi bi-collection"></i><?= e($sv['ma_lop'] . ' - ' . $sv['ten_lop']) ?></li>
                <li class="list-group-item"><i class="bi bi-calendar-event"></i><?= $sv['ngay_sinh'] ? e(date('d/m/Y', strtotime($sv['ngay_sinh']))) : '-' ?></li>
                <li class="list-group-item"><i class="bi bi-gender-ambiguous"></i><?= e($sv['gioi_tinh'] ?? '-') ?></li>
                <li class="list-group-item text-break"><i class="bi bi-envelope"></i><?= e($sv['email'] ?? '-') ?></li>
                <li class="list-group-item"><i class="bi bi-telephone"></i><?= e($sv['so_dt'] ?? '-') ?></li>
                <li class="list-group-item"><i class="bi bi-geo-alt"></i><?= e($sv['dia_chi'] ?? '-') ?></li>
            </ul>
            <div class="card-body">
                <a href="<?= url('sinh-vien/thong-tin') ?>" class="btn btn-outline-primary w-100">
                    <i class="bi bi-pencil"></i> Sửa thông tin liên hệ
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <?php require __DIR__ . '/../partials/bang_diem.php'; ?>
    </div>
</div>
