<?php
/**
 * Layout chung. Biến có sẵn: $content (HTML của view), $pageTitle, $activeMenu
 * Đã đăng nhập: khung ứng dụng (sidebar + topbar). Chưa đăng nhập: trang trơn (đăng nhập, lỗi).
 */
$user       = current_user();
$pageTitle  = $pageTitle ?? 'Quản lý sinh viên';
$activeMenu = $activeMenu ?? '';
$flash      = get_flash();

// Menu sidebar theo vai trò: [nhóm => [[menu, url, icon, nhãn], ...]]
$menu = ($user['role'] ?? '') === 'admin'
    ? [
        ''         => [['dashboard', 'admin', 'bi-grid-1x2', 'Tổng quan']],
        'Quản lý'  => [
            ['lop',      'admin/lop',       'bi-collection', 'Lớp học'],
            ['monhoc',   'admin/mon-hoc',   'bi-journal-bookmark', 'Môn học'],
            ['sinhvien', 'admin/sinh-vien', 'bi-people', 'Sinh viên'],
        ],
        'Học tập'  => [
            ['diem',    'admin/diem',      'bi-pencil-square', 'Nhập điểm'],
            ['baocao',  'admin/bao-cao',   'bi-bar-chart-line', 'Báo cáo'],
            ['canhbao', 'admin/canh-bao',  'bi-envelope-exclamation', 'Cảnh báo học tập'],
        ],
    ]
    : [
        'Cá nhân' => [
            ['home',     'sinh-vien',           'bi-mortarboard', 'Kết quả học tập'],
            ['thongtin', 'sinh-vien/thong-tin', 'bi-person-lines-fill', 'Thông tin liên hệ'],
        ],
    ];

$flashIcon = [
    'success' => 'bi-check-circle-fill',
    'danger'  => 'bi-x-octagon-fill',
    'warning' => 'bi-exclamation-triangle-fill',
    'info'    => 'bi-info-circle-fill',
];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | QLSV</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>

<?php if ($user): ?>
<aside class="app-sidebar offcanvas-lg offcanvas-start d-print-none" tabindex="-1" id="sidebar" aria-label="Menu chính">
    <div class="d-flex align-items-center justify-content-between">
        <a class="sidebar-brand" href="<?= url(home_url_for($user)) ?>">
            <span class="brand-logo"><i class="bi bi-mortarboard-fill"></i></span>
            <span>
                <span class="brand-name d-block">QLSV</span>
                <span class="brand-sub">Quản lý sinh viên</span>
            </span>
        </a>
        <button type="button" class="btn-close btn-close-white me-3 d-lg-none" data-bs-dismiss="offcanvas"
                data-bs-target="#sidebar" aria-label="Đóng menu"></button>
    </div>

    <div class="offcanvas-body">
        <?php foreach ($menu as $group => $items): ?>
            <?php if ($group !== ''): ?>
                <div class="sidebar-section"><?= e($group) ?></div>
            <?php endif; ?>
            <ul class="sidebar-nav">
                <?php foreach ($items as [$key, $href, $icon, $label]): ?>
                    <li>
                        <a class="sidebar-link<?= nav_active($key, $activeMenu) ?>" href="<?= url($href) ?>"
                           <?= $key === $activeMenu ? 'aria-current="page"' : '' ?>>
                            <i class="bi <?= $icon ?>"></i> <?= e($label) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>

        <div class="sidebar-footer">
            &copy; <?= date('Y') ?> Hệ thống quản lý sinh viên
        </div>
    </div>
</aside>

<div class="app-main">
    <header class="app-topbar d-print-none">
        <button type="button" class="btn-icon d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sidebar"
                aria-controls="sidebar" aria-label="Mở menu">
            <i class="bi bi-list fs-5"></i>
        </button>
        <a href="<?= url(home_url_for($user)) ?>" class="d-lg-none fw-bold text-body text-decoration-none">QLSV</a>
        <div class="topbar-date d-none d-sm-block"><i class="bi bi-calendar3 me-1"></i> <?= e(hom_nay()) ?></div>

        <div class="dropdown ms-auto">
            <a class="user-menu dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="avatar"><?= e(avatar_initial($user['ho_ten'] ?? $user['username'])) ?></span>
                <span class="d-none d-sm-block">
                    <span class="user-name d-block"><?= e($user['ho_ten'] ?? $user['username']) ?></span>
                    <span class="user-role"><?= $user['role'] === 'admin' ? 'Quản trị viên' : 'Sinh viên · ' . e($user['ma_sv']) ?></span>
                </span>
                <i class="bi bi-chevron-down small text-muted d-none d-sm-block"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header">
                    <div class="fw-semibold text-body"><?= e($user['ho_ten'] ?? $user['username']) ?></div>
                    <div class="small">@<?= e($user['username']) ?></div>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= url('doi-mat-khau') ?>"><i class="bi bi-key"></i> Đổi mật khẩu</a></li>
                <li>
                    <form method="post" action="<?= url('logout') ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right"></i> Đăng xuất
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </header>

    <main class="app-content">
        <?php if ($flash): ?>
            <div class="alert alert-icon alert-<?= e($flash['type']) ?> alert-dismissible fade show d-print-none" role="alert">
                <i class="bi <?= $flashIcon[$flash['type']] ?? 'bi-info-circle-fill' ?>"></i>
                <div class="alert-body"><?= e($flash['message']) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>
</div>

<?php else: ?>
<main>
    <?php if ($flash): ?>
        <div class="container pt-3">
            <div class="alert alert-icon alert-<?= e($flash['type']) ?> alert-dismissible fade show mb-0" role="alert">
                <i class="bi <?= $flashIcon[$flash['type']] ?? 'bi-info-circle-fill' ?>"></i>
                <div class="alert-body"><?= e($flash['message']) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
            </div>
        </div>
    <?php endif; ?>

    <?= $content ?>
</main>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
