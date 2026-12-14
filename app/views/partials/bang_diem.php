<?php /** Bảng điểm chia theo học kỳ. Biến: $tongKet (KetQua::tongKet) */ ?>
<?php if (!$tongKet['hocKy']): ?>
    <div class="card shadow-sm">
        <div class="card-body text-center text-muted py-4">Chưa có điểm</div>
    </div>
<?php endif; ?>

<?php foreach ($tongKet['hocKy'] as $hocKy => $ky): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between gap-2">
            <span class="fw-semibold"><?= e(hoc_ky_label($hocKy)) ?></span>
            <span class="small text-muted">
                GPA học kỳ: <strong class="text-dark"><?= format_gpa($ky['gpa']) ?></strong>
                &middot; Tín chỉ đạt: <?= $ky['tinChiDat'] ?>/<?= $ky['tinChi'] ?>
            </span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-striped mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mã môn</th>
                        <th>Môn học</th>
                        <th class="text-center">TC</th>
                        <th class="text-center">CC</th>
                        <th class="text-center">GK</th>
                        <th class="text-center">CK</th>
                        <th class="text-center">Tổng</th>
                        <th class="text-center">Chữ</th>
                        <th class="text-center">Hệ 4</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ky['rows'] as $d): ?>
                        <tr>
                            <td><?= e($d['ma_mh']) ?></td>
                            <td><?= e($d['ten_mh']) ?></td>
                            <td class="text-center"><?= (int) $d['so_tin_chi'] ?></td>
                            <td class="text-center"><?= format_diem($d['diem_chuyen_can']) ?></td>
                            <td class="text-center"><?= format_diem($d['diem_giua_ky']) ?></td>
                            <td class="text-center"><?= format_diem($d['diem_cuoi_ky']) ?></td>
                            <td class="text-center fw-semibold"><?= format_diem($d['diem_tong']) ?></td>
                            <td class="text-center"><?= badge_diem_chu($d['diem_chu']) ?></td>
                            <td class="text-center"><?= $d['diem_he4'] === null ? '<span class="text-muted">-</span>' : number_format($d['diem_he4'], 1) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endforeach; ?>

<p class="small text-muted">
    Điểm tổng = 10% chuyên cần + 30% giữa kỳ + 60% cuối kỳ. Dấu "-" là chưa có điểm.
    Môn đạt khi điểm tổng từ 4.0. GPA tích lũy lấy lần học có điểm cao nhất của mỗi môn.
</p>
