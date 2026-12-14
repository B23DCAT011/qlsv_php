<?php /** Biến: $q, $maLop, $dsLop, $items, $total, $page, $totalPages, $offset */
$filterParams = array_filter(['q' => $q, 'ma_lop' => $maLop], fn($v) => $v !== '');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Quản lý sinh viên</h1>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/sinh-vien/xuat-csv?' . http_build_query($filterParams)) ?>" class="btn btn-outline-success">
            <i class="bi bi-filetype-csv"></i> Xuất CSV
        </a>
        <a href="<?= url('admin/sinh-vien/them' . ($maLop !== '' ? '?ma_lop=' . rawurlencode($maLop) : '')) ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Thêm sinh viên
        </a>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="get" action="<?= url('admin/sinh-vien') ?>" class="row g-2 mb-3">
            <div class="col-md-5">
                <div class="input-icon">
                    <i class="bi bi-search"></i>
                    <input type="search" name="q" class="form-control" placeholder="Tìm theo mã SV, họ tên, email..."
                       value="<?= e($q) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="ma_lop" class="form-select">
                    <option value="">-- Tất cả lớp --</option>
                    <?php foreach ($dsLop as $lop): ?>
                        <option value="<?= e($lop['ma_lop']) ?>"<?= selected($lop['ma_lop'], $maLop) ?>>
                            <?= e($lop['ma_lop'] . ' - ' . $lop['ten_lop']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Lọc</button>
                <?php if ($filterParams): ?>
                    <a href="<?= url('admin/sinh-vien') ?>" class="btn btn-outline-secondary">Xóa lọc</a>
                <?php endif; ?>
            </div>
        </form>

        <p class="text-muted small mb-2">Tìm thấy <?= $total ?> sinh viên</p>

        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-primary">
                    <tr>
                        <th style="width:60px">STT</th>
                        <th>Mã SV</th>
                        <th>Họ tên</th>
                        <th>Ngày sinh</th>
                        <th>Giới tính</th>
                        <th>Lớp</th>
                        <th>Email</th>
                        <th class="text-end" style="width:170px">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$items): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Không có dữ liệu</td></tr>
                    <?php endif; ?>

                    <?php foreach ($items as $i => $sv): ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td class="fw-semibold"><?= e($sv['ma_sv']) ?></td>
                            <td>
                                <a href="<?= url('admin/sinh-vien/' . rawurlencode($sv['ma_sv'])) ?>" class="text-decoration-none">
                                    <?= e($sv['ho_ten']) ?>
                                </a>
                            </td>
                            <td><?= $sv['ngay_sinh'] ? e(date('d/m/Y', strtotime($sv['ngay_sinh']))) : '' ?></td>
                            <td><?= e($sv['gioi_tinh']) ?></td>
                            <td><span class="badge badge-soft neutral"><?= e($sv['ma_lop']) ?></span></td>
                            <td class="small"><?= e($sv['email']) ?></td>
                            <td class="text-end">
                                <a href="<?= url('admin/sinh-vien/' . rawurlencode($sv['ma_sv'])) ?>"
                                   class="btn btn-sm btn-outline-secondary" title="Xem chi tiết">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="<?= url('admin/sinh-vien/' . rawurlencode($sv['ma_sv']) . '/sua') ?>"
                                   class="btn btn-sm btn-outline-primary" title="Sửa">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="post" action="<?= url('admin/sinh-vien/' . rawurlencode($sv['ma_sv'])) ?>" class="d-inline"
                                      onsubmit="return confirm('Xóa sinh viên sẽ xóa luôn toàn bộ điểm và tài khoản. Tiếp tục?');">
                                    <?= csrf_field() ?>
                                    <?= method_field('DELETE') ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Xóa">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?= pagination($page, $totalPages, $filterParams) ?>
    </div>
</div>
