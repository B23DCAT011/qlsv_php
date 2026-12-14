<?php /** Biến: $q, $items, $total, $page, $totalPages, $offset */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Quản lý lớp</h1>
    <a href="<?= url('admin/lop/them') ?>" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Thêm lớp
    </a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="get" action="<?= url('admin/lop') ?>" class="row g-2 mb-3">
            <div class="col-sm-8 col-md-6">
                <div class="input-icon">
                    <i class="bi bi-search"></i>
                    <input type="search" name="q" class="form-control" placeholder="Tìm theo mã lớp, tên lớp, ngành..."
                       value="<?= e($q) ?>">
                </div>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Tìm</button>
                <?php if ($q !== ''): ?>
                    <a href="<?= url('admin/lop') ?>" class="btn btn-outline-secondary">Xóa lọc</a>
                <?php endif; ?>
            </div>
        </form>

        <p class="text-muted small mb-2">Tìm thấy <?= $total ?> lớp</p>

        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-primary">
                    <tr>
                        <th style="width:60px">STT</th>
                        <th>Mã lớp</th>
                        <th>Tên lớp</th>
                        <th>Ngành</th>
                        <th class="text-center">Năm nhập học</th>
                        <th class="text-center">Sĩ số</th>
                        <th class="text-end" style="width:150px">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$items): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Không có dữ liệu</td></tr>
                    <?php endif; ?>

                    <?php foreach ($items as $i => $lop): ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td class="fw-semibold"><?= e($lop['ma_lop']) ?></td>
                            <td><?= e($lop['ten_lop']) ?></td>
                            <td><?= e($lop['nganh']) ?></td>
                            <td class="text-center"><?= e($lop['nam_nhap_hoc']) ?></td>
                            <td class="text-center">
                                <a href="<?= url('admin/sinh-vien?ma_lop=' . rawurlencode($lop['ma_lop'])) ?>"
                                   class="badge badge-soft neutral text-decoration-none" title="Xem danh sách sinh viên">
                                    <?= (int) $lop['si_so'] ?>
                                </a>
                            </td>
                            <td class="text-end">
                                <a href="<?= url('admin/lop/' . rawurlencode($lop['ma_lop']) . '/sua') ?>"
                                   class="btn btn-sm btn-outline-primary" title="Sửa">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <!-- Gửi POST + _method=DELETE, router sẽ hiểu là DELETE /admin/lop/{ma} -->
                                <form method="post" action="<?= url('admin/lop/' . rawurlencode($lop['ma_lop'])) ?>" class="d-inline"
                                      onsubmit="return confirm('Bạn chắc chắn muốn xóa lớp này?');">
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

        <?= pagination($page, $totalPages, $q !== '' ? ['q' => $q] : []) ?>
    </div>
</div>
