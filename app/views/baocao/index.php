<?php /** Biến: $maLop, $hocKy, $dsLop, $dsHocKy, $xepHang, $dsNoMon */
$filterParams = array_filter(['ma_lop' => $maLop, 'hoc_ky' => $hocKy], fn($v) => $v !== '');
$tieuDe = ($maLop !== '' ? 'Lớp ' . $maLop : 'Toàn trường') . ' - ' . ($hocKy !== '' ? hoc_ky_label($hocKy) : 'Tích lũy');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
    <h1 class="h3 mb-0">Báo cáo kết quả học tập</h1>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/bao-cao/xuat-csv?' . http_build_query($filterParams)) ?>" class="btn btn-outline-success">
            <i class="bi bi-filetype-csv"></i> Xuất CSV
        </a>
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer"></i> In
        </button>
    </div>
</div>

<div class="d-none d-print-block text-center mb-3">
    <h1 class="h4 mb-0">BÁO CÁO KẾT QUẢ HỌC TẬP</h1>
    <div><?= e($tieuDe) ?></div>
    <div class="small">Ngày in: <?= date('d/m/Y') ?></div>
</div>

<div class="card shadow-sm mb-3 d-print-none">
    <div class="card-body">
        <form method="get" action="<?= url('admin/bao-cao') ?>" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="b_lop" class="form-label small mb-1">Phạm vi</label>
                <select id="b_lop" name="ma_lop" class="form-select">
                    <option value="">Toàn trường</option>
                    <?php foreach ($dsLop as $lop): ?>
                        <option value="<?= e($lop['ma_lop']) ?>"<?= selected($lop['ma_lop'], $maLop) ?>>
                            <?= e($lop['ma_lop'] . ' - ' . $lop['ten_lop']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="b_hk" class="form-label small mb-1">Học kỳ</label>
                <select id="b_hk" name="hoc_ky" class="form-select">
                    <option value="">Tích lũy (tất cả học kỳ)</option>
                    <?php foreach ($dsHocKy as $hk): ?>
                        <option value="<?= e($hk) ?>"<?= selected($hk, $hocKy) ?>><?= e(hoc_ky_label($hk)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-grid">
                <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Xem báo cáo</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-trophy"></i> Xếp hạng theo GPA <span class="text-muted fw-normal">- <?= e($tieuDe) ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-primary">
                <tr>
                    <th class="text-center" style="width:70px">Hạng</th>
                    <th>Mã SV</th>
                    <th>Họ tên</th>
                    <th>Lớp</th>
                    <th class="text-center">TC đã học</th>
                    <th class="text-center">TC đạt</th>
                    <th class="text-center">GPA (hệ 4)</th>
                    <th class="text-center">Xếp loại</th>
                    <th class="text-center">Môn nợ</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$xepHang): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Không có sinh viên</td></tr>
                <?php endif; ?>
                <?php foreach ($xepHang as $sv): ?>
                    <tr>
                        <td class="text-center fw-bold">
                            <?php if ($sv['hang'] === null): ?>
                                <span class="text-muted">-</span>
                            <?php elseif ($sv['hang'] <= 3): ?>
                                <span class="badge rounded-pill badge-soft warning"><?= $sv['hang'] ?></span>
                            <?php else: ?>
                                <?= $sv['hang'] ?>
                            <?php endif; ?>
                        </td>
                        <td><?= e($sv['ma_sv']) ?></td>
                        <td>
                            <a href="<?= url('admin/sinh-vien/' . rawurlencode($sv['ma_sv'])) ?>" class="text-decoration-none">
                                <?= e($sv['ho_ten']) ?>
                            </a>
                        </td>
                        <td><?= e($sv['ma_lop']) ?></td>
                        <td class="text-center"><?= $sv['tinChiDaHoc'] ?></td>
                        <td class="text-center"><?= $sv['tinChiTichLuy'] ?></td>
                        <td class="text-center fw-semibold"><?= format_gpa($sv['gpa']) ?></td>
                        <td class="text-center"><?= badge_xep_loai($sv['xepLoai']) ?></td>
                        <td class="text-center">
                            <?= $sv['noMon'] ? '<span class="badge badge-soft danger">' . count($sv['noMon']) . '</span>' : '<span class="text-muted">0</span>' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-exclamation-triangle text-danger"></i> Danh sách nợ môn (điểm tổng &lt; 4.0)
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã SV</th>
                    <th>Họ tên</th>
                    <th>Lớp</th>
                    <th>Môn học</th>
                    <th class="text-center">TC</th>
                    <th>Học kỳ</th>
                    <th class="text-center">Điểm</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$dsNoMon): ?>
                    <tr><td colspan="7" class="text-center text-success py-3">Không có sinh viên nợ môn</td></tr>
                <?php endif; ?>
                <?php foreach ($dsNoMon as $row): ?>
                    <tr>
                        <td><?= e($row['ma_sv']) ?></td>
                        <td><?= e($row['ho_ten']) ?></td>
                        <td><?= e($row['ma_lop']) ?></td>
                        <td><?= e($row['ten_mh']) ?></td>
                        <td class="text-center"><?= (int) $row['tc'] ?></td>
                        <td><?= e($row['hoc_ky']) ?></td>
                        <td class="text-center text-danger fw-semibold"><?= e(diem_value($row['diem'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
