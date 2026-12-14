<?php
/**
 * Trang giới thiệu cho khách (chưa đăng nhập).
 * Biến: $thangDiem, $xepLoai
 */
$tinhNang = [
    'Dành cho sinh viên' => ['bi-mortarboard', [
        ['bi-table',              'Xem bảng điểm theo từng học kỳ', 'Điểm thành phần, điểm tổng, điểm chữ và điểm hệ 4 của mọi môn đã học'],
        ['bi-graph-up-arrow',     'Theo dõi GPA và xếp loại',       'GPA từng học kỳ, GPA tích lũy, số tín chỉ đã tích lũy'],
        ['bi-exclamation-circle', 'Biết ngay môn còn nợ',           'Danh sách môn chưa đạt để kịp đăng ký học lại'],
        ['bi-person-lines-fill',  'Tự cập nhật thông tin liên hệ',  'Email, số điện thoại để nhận thông báo từ nhà trường'],
    ]],
    'Dành cho Phòng Đào tạo' => ['bi-building', [
        ['bi-collection',           'Quản lý lớp, môn học, sinh viên', 'Thêm, sửa, tìm kiếm và xuất danh sách ra file CSV'],
        ['bi-pencil-square',        'Nhập điểm nhanh',                 'Nhập cho cả lớp trên một bảng hoặc tải lên từ file CSV'],
        ['bi-bar-chart-line',       'Báo cáo và xếp hạng',             'Theo lớp, theo học kỳ hoặc tích lũy toàn khóa'],
        ['bi-envelope-exclamation', 'Cảnh báo học tập qua email',      'Lọc sinh viên nợ môn hoặc GPA thấp và gửi mail hàng loạt'],
    ]],
];

$buoc = [
    ['bi-box-arrow-in-right', 'Mở trang đăng nhập',   'Bấm nút <strong>Đăng nhập</strong> ở góc trên bên phải.'],
    ['bi-person-badge',       'Nhập mã sinh viên',    'Tên đăng nhập chính là <strong>mã sinh viên</strong> của bạn.'],
    ['bi-calendar-date',      'Mật khẩu lần đầu',     'Là ngày sinh dạng <strong>ddmmyyyy</strong>.<br>VD: 05/09/2005 &rarr; <code>05092005</code>'],
    ['bi-shield-lock',        'Đổi mật khẩu',         'Hệ thống yêu cầu đổi mật khẩu ngay ở lần đăng nhập đầu tiên.'],
];
?>
<header class="guest-nav">
    <div class="container d-flex align-items-center justify-content-between gap-3">
        <a class="guest-brand" href="<?= url() ?>">
            <span class="brand-logo"><i class="bi bi-mortarboard-fill"></i></span>
            <span>QLSV</span>
        </a>
        <nav class="guest-links d-none d-md-flex" aria-label="Mục trên trang">
            <a href="#tinh-nang">Tính năng</a>
            <a href="#cach-tinh-diem">Cách tính điểm</a>
            <a href="#huong-dan">Hướng dẫn đăng nhập</a>
        </nav>
        <a href="<?= url('login') ?>" class="btn btn-primary btn-sm px-3">
            <i class="bi bi-box-arrow-in-right"></i> Đăng nhập
        </a>
    </div>
</header>

<section class="guest-hero">
    <div class="container text-center">
        <span class="guest-eyebrow"><i class="bi bi-stars"></i> Hệ thống quản lý sinh viên</span>
        <h1 class="mx-auto">Kết quả học tập rõ ràng, minh bạch cho cả trường.</h1>
        <p class="guest-lead mx-auto">
            Sinh viên xem điểm, GPA và môn còn nợ của mình bất cứ lúc nào.
            Phòng Đào tạo quản lý lớp, môn học, nhập điểm và gửi cảnh báo học tập ở cùng một nơi.
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="<?= url('login') ?>" class="btn btn-light btn-lg fw-semibold">
                Đăng nhập <i class="bi bi-arrow-right"></i>
            </a>
            <a href="#cach-tinh-diem" class="btn btn-outline-light btn-lg">Xem cách tính điểm</a>
        </div>
    </div>
</section>

<section id="tinh-nang" class="guest-section">
    <div class="container">
        <div class="guest-heading">
            <h2>Hệ thống làm được gì?</h2>
            <p>Mỗi vai trò có một khu vực riêng sau khi đăng nhập.</p>
        </div>
        <div class="row g-4">
            <?php foreach ($tinhNang as $vaiTro => [$iconVaiTro, $items]): ?>
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header bg-white"><i class="bi <?= $iconVaiTro ?>"></i> <?= e($vaiTro) ?></div>
                        <div class="card-body">
                            <?php foreach ($items as [$icon, $title, $desc]): ?>
                                <div class="guest-feature">
                                    <span class="stat-icon tone-primary"><i class="bi <?= $icon ?>"></i></span>
                                    <div>
                                        <strong><?= e($title) ?></strong>
                                        <span><?= e($desc) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="cach-tinh-diem" class="guest-section bg-white border-top border-bottom">
    <div class="container">
        <div class="guest-heading">
            <h2>Cách tính điểm và xếp loại</h2>
            <p>Quy chế áp dụng chung khi hệ thống tính điểm cho mọi sinh viên.</p>
        </div>
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header bg-white"><i class="bi bi-calculator"></i> Điểm tổng môn học</div>
                    <div class="card-body">
                        <div class="guest-formula">
                            <div><b>10%</b><span>Chuyên cần</span></div>
                            <div><b>30%</b><span>Giữa kỳ</span></div>
                            <div><b>60%</b><span>Cuối kỳ</span></div>
                        </div>
                        <ul class="guest-rules">
                            <li>Điểm tổng làm tròn đến <strong>1 chữ số thập phân</strong>.</li>
                            <li>Thiếu một điểm thành phần thì môn đó <strong>chưa có điểm tổng</strong>.</li>
                            <li>Môn <strong>đạt</strong> khi điểm tổng từ <strong>4.0</strong> trở lên (điểm D).</li>
                            <li><strong>GPA</strong> = tổng (điểm hệ 4 &times; tín chỉ) / tổng tín chỉ.</li>
                            <li>Môn học nhiều lần thì GPA tích lũy lấy <strong>lần có điểm cao nhất</strong>.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-header bg-white"><i class="bi bi-arrow-left-right"></i> Quy đổi thang điểm</div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr><th>Điểm số</th><th class="text-center">Điểm chữ</th><th class="text-center">Hệ 4</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($thangDiem as $i => [$min, $chu, $he4]): ?>
                                    <?php $max = $i === 0 ? 10 : $thangDiem[$i - 1][0] - 0.1; ?>
                                    <tr>
                                        <td><?= number_format($min, 1) ?> &ndash; <?= number_format($max, 1) ?></td>
                                        <td class="text-center"><?= badge_diem_chu($chu) ?></td>
                                        <td class="text-center fw-semibold"><?= number_format($he4, 1) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-header bg-white"><i class="bi bi-award"></i> Xếp loại học lực theo GPA</div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr><th>GPA (hệ 4)</th><th class="text-center">Xếp loại</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($xepLoai as $i => [$min, $ten]): ?>
                                    <?php $max = $i === 0 ? 4 : $xepLoai[$i - 1][0] - 0.01; ?>
                                    <tr>
                                        <td><?= number_format($min, 2) ?> &ndash; <?= number_format($max, 2) ?></td>
                                        <td class="text-center"><?= badge_xep_loai($ten) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="huong-dan" class="guest-section">
    <div class="container">
        <div class="guest-heading">
            <h2>Sinh viên đăng nhập lần đầu</h2>
            <p>Tài khoản được nhà trường tạo sẵn khi bạn có tên trong danh sách sinh viên.</p>
        </div>
        <div class="row g-3">
            <?php foreach ($buoc as $i => [$icon, $title, $desc]): ?>
                <div class="col-sm-6 col-lg-3">
                    <div class="card h-100 guest-step">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <span class="stat-icon tone-primary"><i class="bi <?= $icon ?>"></i></span>
                                <span class="guest-step-no"><?= $i + 1 ?></span>
                            </div>
                            <h3 class="h6 mb-1"><?= e($title) ?></h3>
                            <p class="small text-secondary mb-0"><?= $desc ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="alert alert-icon alert-info mt-4 mb-0">
            <i class="bi bi-info-circle-fill"></i>
            <div class="alert-body">
                Quên mật khẩu? Hãy liên hệ <strong>Phòng Đào tạo</strong> để được đặt lại về mật khẩu mặc định.
            </div>
        </div>
    </div>
</section>

<footer class="guest-footer">
    <div class="container d-flex flex-wrap justify-content-between gap-2">
        <span>&copy; <?= date('Y') ?> Hệ thống quản lý sinh viên</span>
        <a href="<?= url('login') ?>">Đăng nhập hệ thống <i class="bi bi-arrow-right"></i></a>
    </div>
</footer>
