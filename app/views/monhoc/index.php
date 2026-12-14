<?php /** Biến: $q, $items, $total, $page, $totalPages, $offset */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Quản lý môn học</h1>
    <a href="<?= url('admin/mon-hoc/them') ?>" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Thêm môn học
    </a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="get" action="<?= url('admin/mon-hoc') ?>" class="row g-2 mb-3">
            <div class="col-sm-8 col-md-6">
                <div class="input-icon">
                    <i class="bi bi-search"></i>
                    <input type="search" name="q" class="form-control" placeholder="Tìm theo mã môn, tên môn..."
                       value="<?= e($q) ?>">
                </div>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Tìm</button>
                <?php if ($q !== ''): ?>
                    <a href="<?= url('admin/mon-hoc') ?>" class="btn btn-outline-secondary">Xóa lọc</a>
                <?php endif; ?>
            </div>
        </form>

        <p class="text-muted small mb-2">Tìm thấy <?= $total ?> môn học</p>

        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-primary">
                    <tr>
                        <th style="width:60px">STT</th>
                        <th>Mã môn</th>
                        <th>Tên môn học</th>
                        <th class="text-center">Số tín chỉ</th>
                        <th class="text-center">SV đã có điểm</th>
                        <th class="text-end" style="width:150px">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$items): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Không có dữ liệu</td></tr>
                    <?php endif; ?>

                    <?php foreach ($items as $i => $mh): ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td class="fw-semibold"><?= e($mh['ma_mh']) ?></td>
                            <td><?= e($mh['ten_mh']) ?></td>
                            <td class="text-center"><?= (int) $mh['so_tin_chi'] ?></td>
                            <td class="text-center"><span class="badge badge-soft neutral"><?= (int) $mh['so_sv'] ?></span></td>
                            <td class="text-end">
                                <a href="<?= url('admin/mon-hoc/' . rawurlencode($mh['ma_mh']) . '/sua') ?>"
                                   class="btn btn-sm btn-outline-primary" title="Sửa">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="post" action="<?= url('admin/mon-hoc/' . rawurlencode($mh['ma_mh'])) ?>" class="d-inline"
                                      onsubmit="return confirm('Bạn chắc chắn muốn xóa môn học này?');">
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
