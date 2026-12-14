<?php
/** Biến: $stats, $siSo, $phanBo, $tiLeDat, $top5 */
$siSoMax = max([1, ...array_map('intval', array_column($siSo, 'si_so'))]);
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h3">Tổng quan</h1>
        <div class="page-subtitle">Tình hình học tập toàn trường</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/diem') ?>" class="btn btn-outline-secondary"><i class="bi bi-pencil-square"></i> Nhập điểm</a>
        <a href="<?= url('admin/sinh-vien/them') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Thêm sinh viên</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($stats as $stat): ?>
        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="stat-icon tone-<?= $stat['color'] ?>"><i class="bi <?= $stat['icon'] ?>"></i></div>
                    <div>
                        <div class="stat-label"><?= e($stat['label']) ?></div>
                        <div class="stat-value"><?= (int) $stat['value'] ?></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">Sĩ số theo lớp</div>
            <div class="card-body">
                <div style="height:260px"><canvas id="chartSiSo"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Phân bố điểm chữ</span>
                <?php if ($tiLeDat !== null): ?>
                    <span class="badge badge-soft success fw-semibold">Tỉ lệ đạt <?= $tiLeDat ?>%</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div style="height:260px"><canvas id="chartDiemChu"></canvas></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-trophy-fill text-warning"></i> Top 5 GPA tích lũy</span>
                <a href="<?= url('admin/bao-cao') ?>" class="small fw-medium text-decoration-none">Xem báo cáo <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th class="text-center" style="width:64px">Hạng</th><th>Sinh viên</th><th>Lớp</th><th class="text-center">GPA</th><th class="text-center">Xếp loại</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!$top5): ?>
                            <tr><td colspan="5" class="text-center empty-state">Chưa có dữ liệu điểm</td></tr>
                        <?php endif; ?>
                        <?php foreach ($top5 as $sv): ?>
                            <tr>
                                <td class="text-center">
                                    <?php if ($sv['hang'] <= 3): ?>
                                        <i class="bi bi-award-fill fs-5" style="color:<?= ['#f5b301', '#98a2b3', '#d97706'][$sv['hang'] - 1] ?>"
                                           title="Hạng <?= $sv['hang'] ?>"></i>
                                    <?php else: ?>
                                        <span class="fw-semibold text-secondary"><?= $sv['hang'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2 text-nowrap">
                                        <span class="avatar" style="width:32px;height:32px;font-size:.8rem"><?= e(avatar_initial($sv['ho_ten'])) ?></span>
                                        <div>
                                            <a href="<?= url('admin/sinh-vien/' . rawurlencode($sv['ma_sv'])) ?>"><?= e($sv['ho_ten']) ?></a>
                                            <div class="small text-secondary"><?= e($sv['ma_sv']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e($sv['ma_lop']) ?></td>
                                <td class="text-center fw-bold"><?= format_gpa($sv['gpa']) ?></td>
                                <td class="text-center"><?= badge_xep_loai($sv['xepLoai']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Danh sách lớp</span>
                <a href="<?= url('admin/lop') ?>" class="small fw-medium text-decoration-none">Quản lý <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>Lớp</th><th style="width:40%">Sĩ số</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($siSo as $row): ?>
                            <tr>
                                <td>
                                    <a href="<?= url('admin/sinh-vien?ma_lop=' . rawurlencode($row['ma_lop'])) ?>"><?= e($row['ten_lop']) ?></a>
                                    <div class="small text-secondary"><?= e($row['ma_lop']) ?></div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="mini-bar flex-grow-1">
                                            <span style="width:<?= round((int) $row['si_so'] * 100 / $siSoMax) ?>%"></span>
                                        </div>
                                        <span class="fw-semibold small" style="min-width:1.5rem;text-align:right"><?= (int) $row['si_so'] ?></span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js là thư viện JS vẽ biểu đồ, không phải framework PHP -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    // Truyền dữ liệu từ PHP sang JS bằng json_encode
    const siSoLabels = <?= json_encode(array_column($siSo, 'ma_lop'), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>;
    const siSoData   = <?= json_encode(array_map('intval', array_column($siSo, 'si_so'))) ?>;
    const diemChu    = <?= json_encode($phanBo, JSON_HEX_TAG) ?>;

    // Kiểu chung cho mọi biểu đồ: font, màu chữ, lưới mờ, tooltip tối
    Chart.defaults.font.family = '"Be Vietnam Pro", system-ui, sans-serif';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#667085';
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.plugins.legend.display = false;
    Object.assign(Chart.defaults.plugins.tooltip, {
        backgroundColor: '#101828', padding: 10, cornerRadius: 8, displayColors: false,
        titleFont: { weight: '600' }
    });

    const scales = {
        x: { grid: { display: false }, border: { display: false } },
        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef0f5' }, border: { display: false } }
    };
    const bar = { borderRadius: 8, borderSkipped: false, maxBarThickness: 44 };

    new Chart(document.getElementById('chartSiSo'), {
        type: 'bar',
        data: {
            labels: siSoLabels,
            datasets: [{ label: 'Sinh viên', data: siSoData, backgroundColor: '#6366f1', hoverBackgroundColor: '#4f46e5', ...bar }]
        },
        options: { scales }
    });

    new Chart(document.getElementById('chartDiemChu'), {
        type: 'bar',
        data: {
            labels: Object.keys(diemChu),
            datasets: [{
                label: 'Số lượt',
                data: Object.values(diemChu),
                // A, B+ xanh lá; B, C+ chàm; C, D+, D cam; F đỏ
                backgroundColor: ['#12b76a', '#32d583', '#6366f1', '#818cf8', '#fdb022', '#fec84b', '#fedf89', '#f04438'],
                ...bar
            }]
        },
        options: { scales }
    });
</script>
