<?php /** Thẻ tổng kết học tập. Biến: $tongKet (KetQua::tongKet) */ ?>
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-icon tone-primary"><i class="bi bi-graph-up-arrow"></i></div>
                <div>
                    <div class="stat-label">GPA tích lũy</div>
                    <div class="stat-value"><?= format_gpa($tongKet['gpa']) ?> <small>/4</small></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-icon tone-violet"><i class="bi bi-award"></i></div>
                <div>
                    <div class="stat-label">Xếp loại</div>
                    <div class="mt-1"><?= badge_xep_loai($tongKet['xepLoai']) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-icon tone-success"><i class="bi bi-check2-circle"></i></div>
                <div>
                    <div class="stat-label">Tín chỉ đạt</div>
                    <div class="stat-value"><?= $tongKet['tinChiTichLuy'] ?> <small>/<?= $tongKet['tinChiDaHoc'] ?></small></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="stat-icon <?= $tongKet['noMon'] ? 'tone-danger' : 'tone-info' ?>"><i class="bi bi-exclamation-diamond"></i></div>
                <div>
                    <div class="stat-label">Môn đang nợ</div>
                    <div class="stat-value <?= $tongKet['noMon'] ? 'text-danger' : '' ?>"><?= count($tongKet['noMon']) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($tongKet['noMon']): ?>
    <div class="alert alert-warning alert-icon">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div class="alert-body">
            <strong>Môn cần học lại:</strong>
            <?= e(implode(', ', array_map(fn($m) => $m['ten_mh'] . ' (' . diem_value($m['diem']) . ')', $tongKet['noMon']))) ?>
        </div>
    </div>
<?php endif; ?>
