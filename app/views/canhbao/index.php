<?php

/** Biến: $filter, $form, $errors, $dsLop, $dsHocKy, $danhSach, $lanGuiCuoi, $lichSu, $mailReady, $mailFrom */
$coEmail = fn(array $sv): bool => !empty($sv['email']) && filter_var($sv['email'], FILTER_VALIDATE_EMAIL);
$soCoEmail = count(array_filter($danhSach, $coEmail));
$phamVi = ($filter['ma_lop'] !== '' ? 'Lớp ' . $filter['ma_lop'] : 'Toàn trường') . ' - '
    . ($filter['hoc_ky'] !== '' ? hoc_ky_label($filter['hoc_ky']) : 'Tích lũy');
$nguongText = rtrim(rtrim(number_format($filter['nguong'], 2), '0'), '.');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Cảnh báo học tập qua email</h1>
</div>

<?php if (!$mailReady): ?>
    <div class="alert alert-warning">
        <h2 class="h6 fw-bold"><i class="bi bi-exclamation-triangle"></i> Chưa cấu hình gửi mail</h2>
        Copy <code>config/mail.example.php</code> thành <code>config/mail.php</code>, điền tài khoản Yandex và
        <strong>mật khẩu ứng dụng</strong> (App password) theo hướng dẫn trong file. Vẫn xem được danh sách nhưng chưa gửi được.
    </div>
<?php else: ?>
    <div class="card shadow-sm mb-3">
        <div class="card-body py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="small">
                <i class="bi bi-send-check text-success"></i>
                Gửi từ: <strong><?= e($mailFrom) ?></strong>
            </span>
            <form method="post" action="<?= url('admin/canh-bao/gui-thu') ?>" class="d-flex gap-2">
                <?= csrf_field() ?>
                <?php foreach ($filter as $k => $v): ?>
                    <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                <?php endforeach; ?>
                <input type="email" name="email_thu" class="form-control form-control-sm" placeholder="Email nhận thử" required>
                <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap">
                    <i class="bi bi-envelope"></i> Gửi thử
                </button>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="<?= url('admin/canh-bao') ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="c_lop" class="form-label small mb-1">Phạm vi</label>
                <select id="c_lop" name="ma_lop" class="form-select">
                    <option value="">Toàn trường</option>
                    <?php foreach ($dsLop as $lop): ?>
                        <option value="<?= e($lop['ma_lop']) ?>" <?= selected($lop['ma_lop'], $filter['ma_lop']) ?>>
                            <?= e($lop['ma_lop'] . ' - ' . $lop['ten_lop']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="c_hk" class="form-label small mb-1">Học kỳ</label>
                <select id="c_hk" name="hoc_ky" class="form-select">
                    <option value="">Tích lũy (tất cả học kỳ)</option>
                    <?php foreach ($dsHocKy as $hk): ?>
                        <option value="<?= e($hk) ?>" <?= selected($hk, $filter['hoc_ky']) ?>><?= e(hoc_ky_label($hk)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="c_tc" class="form-label small mb-1">Điều kiện</label>
                <select id="c_tc" name="tieu_chi" class="form-select">
                    <?php foreach (CanhBaoController::TIEU_CHI as $key => $label): ?>
                        <option value="<?= $key ?>" <?= selected($key, $filter['tieu_chi']) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1">
                <label for="c_ng" class="form-label small mb-1">GPA &lt;</label>
                <input id="c_ng" type="number" name="nguong" min="0" max="4" step="0.1"
                    value="<?= e($nguongText) ?>" class="form-control">
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Lọc</button>
            </div>
        </form>
    </div>
</div>

<?php if (isset($errors['chung'])): ?>
    <div class="alert alert-danger"><?= e($errors['chung']) ?></div>
<?php endif; ?>

<form method="post" action="<?= url('admin/canh-bao/gui') ?>" id="formGui" novalidate
    data-api="<?= url('api/canh-bao/emails') ?>" data-delay="<?= Mailer::delayMs() ?>">
    <?= csrf_field() ?>
    <?php foreach ($filter as $k => $v): ?>
        <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
    <?php endforeach; ?>

    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-exclamation-octagon text-danger"></i>
            Sinh viên thuộc diện cảnh báo
            <span class="text-muted fw-normal">- <?= e($phamVi) ?> (<?= count($danhSach) ?> SV, <?= $soCoEmail ?> có email)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-primary">
                    <tr>
                        <th style="width:40px">
                            <input type="checkbox" class="form-check-input" id="chonTatCa" title="Chọn tất cả"
                                <?= $soCoEmail ? '' : 'disabled' ?>>
                        </th>
                        <th>Mã SV</th>
                        <th>Họ tên</th>
                        <th>Lớp</th>
                        <th>Email</th>
                        <th class="text-center">GPA</th>
                        <th class="text-center">Xếp loại</th>
                        <th>Môn nợ</th>
                        <th>Gửi lần cuối</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$danhSach): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Không có sinh viên nào thuộc diện cảnh báo</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($danhSach as $sv): ?>
                        <?php
                        $ok      = $coEmail($sv);
                        $checked = $ok && ($form['chon'] === null || in_array($sv['ma_sv'], $form['chon'], true));
                        $lanCuoi = $lanGuiCuoi[$sv['ma_sv']] ?? null;
                        ?>
                        <tr data-ma-sv="<?= e($sv['ma_sv']) ?>">
                            <td>
                                <input type="checkbox" class="form-check-input chon-sv" name="chon[]" value="<?= e($sv['ma_sv']) ?>"
                                    <?= $checked ? 'checked' : '' ?> <?= $ok ? '' : 'disabled' ?>>
                            </td>
                            <td class="fw-semibold">
                                <a href="<?= url('admin/sinh-vien/' . rawurlencode($sv['ma_sv'])) ?>"><?= e($sv['ma_sv']) ?></a>
                            </td>
                            <td><?= e($sv['ho_ten']) ?></td>
                            <td><?= e($sv['ma_lop']) ?></td>
                            <td class="small">
                                <?= $ok ? e($sv['email']) : '<span class="badge badge-soft neutral">Không có email</span>' ?>
                            </td>
                            <td class="text-center<?= $sv['gpaThap'] ? ' text-danger fw-bold' : '' ?>"><?= format_gpa($sv['gpa']) ?></td>
                            <td class="text-center"><?= badge_xep_loai($sv['xepLoai']) ?></td>
                            <td class="small">
                                <?php foreach ($sv['noMon'] as $mon): ?>
                                    <span class="badge badge-soft danger" title="<?= e(hoc_ky_label($mon['hoc_ky'])) ?>">
                                        <?= e($mon['ma_mh']) ?>: <?= e(diem_value($mon['diem'])) ?>
                                    </span>
                                <?php endforeach; ?>
                                <?= $sv['noMon'] ? '' : '<span class="text-muted">-</span>' ?>
                            </td>
                            <td class="small text-muted text-nowrap lan-cuoi">
                                <?= $lanCuoi ? e(date('H:i d/m/Y', strtotime($lanCuoi))) : '-' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($danhSach): ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-envelope-paper"></i> Nội dung email</div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="tieu_de" class="form-label">Tiêu đề <span class="text-danger">*</span></label>
                    <input type="text" id="tieu_de" name="tieu_de" maxlength="200"
                        value="<?= e($form['tieu_de']) ?>" class="form-control<?= invalid($errors, 'tieu_de') ?>">
                    <?= error_feedback($errors, 'tieu_de') ?>
                </div>
                <div class="mb-3">
                    <label for="loi_nhan" class="form-label">Lời nhắn thêm <span class="text-muted small">(không bắt buộc)</span></label>
                    <textarea id="loi_nhan" name="loi_nhan" rows="3" maxlength="2000"
                        class="form-control<?= invalid($errors, 'loi_nhan') ?>"
                        placeholder="VD: Đề nghị các bạn đăng ký học lại trước ngày 30/10 và gặp cố vấn học tập."><?= e($form['loi_nhan']) ?></textarea>
                    <?= error_feedback($errors, 'loi_nhan') ?>
                    <div class="form-text">
                        Mỗi email tự có: họ tên, GPA, xếp loại và bảng các môn nợ của riêng sinh viên đó.
                    </div>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="small text-muted">
                        Đã chọn <strong id="soChon">0</strong> sinh viên. Mỗi mail cách nhau khoảng 1 giây, vui lòng không đóng trang khi đang gửi.
                    </span>
                    <button type="submit" class="btn btn-danger" id="btnGui" <?= $mailReady ? '' : 'disabled' ?>>
                        <i class="bi bi-send"></i> Gửi email cảnh báo
                    </button>
                </div>

                <!-- Tiến độ gửi (JS cập nhật khi gửi bằng AJAX) -->
                <div id="tienDo" class="mt-3 d-none">
                    <div class="d-flex justify-content-between align-items-center small mb-1">
                        <span id="tienDoText"></span>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnDung">
                            <i class="bi bi-stop-circle"></i> Dừng
                        </button>
                    </div>
                    <div class="progress" role="progressbar" aria-label="Tiến độ gửi mail">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" id="tienDoBar" style="width:0%"></div>
                    </div>
                </div>
                <div id="ketQuaGui" class="mt-3"></div>
            </div>
        </div>
    <?php endif; ?>
</form>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-clock-history"></i> Lịch sử gửi (20 mail gần nhất)</div>
    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle mb-0">
            <thead>
                <tr>
                    <th>Thời gian</th>
                    <th>Người nhận</th>
                    <th>Tiêu đề</th>
                    <th>Người gửi</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$lichSu): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-3">Chưa gửi mail nào</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($lichSu as $log): ?>
                    <tr>
                        <td class="small text-nowrap"><?= e(date('H:i d/m/Y', strtotime($log['created_at']))) ?></td>
                        <td class="small">
                            <?= $log['ma_sv'] ? e($log['ma_sv'] . ' - ' . $log['ho_ten']) . '<br>' : '<span class="badge badge-soft info">Gửi thử</span> ' ?>
                            <span class="text-muted"><?= e($log['email']) ?></span>
                        </td>
                        <td class="small"><?= e($log['tieu_de']) ?></td>
                        <td class="small"><?= e($log['gui_boi']) ?></td>
                        <td class="small">
                            <?php if ($log['trang_thai'] === 'sent'): ?>
                                <span class="badge badge-soft success">Đã gửi</span>
                            <?php else: ?>
                                <span class="badge badge-soft danger" title="<?= e($log['loi']) ?>">Lỗi</span>
                                <div class="text-danger text-break"><?= e($log['loi']) ?></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    (function() {
        const boxes = Array.from(document.querySelectorAll('.chon-sv:not(:disabled)'));
        const all = document.getElementById('chonTatCa');
        const counter = document.getElementById('soChon');
        const form = document.getElementById('formGui');
        const btn = document.getElementById('btnGui');

        function update() {
            const n = boxes.filter(b => b.checked).length;
            if (counter) counter.textContent = n;
            if (all) {
                all.checked = n > 0 && n === boxes.length;
                all.indeterminate = n > 0 && n < boxes.length;
            }
        }
        if (all) {
            all.addEventListener('change', () => {
                boxes.forEach(b => b.checked = all.checked);
                update();
            });
        }
        boxes.forEach(b => b.addEventListener('change', update));
        update();

        // ---------------------------------------------------------------
        //  Gửi mail bằng AJAX: gọi POST /api/canh-bao/emails lần lượt cho từng SV
        //  (mỗi request 1 mail) để hiện tiến độ và báo lỗi ngay theo từng người.
        // ---------------------------------------------------------------
        const tienDo = document.getElementById('tienDo');
        const tienDoText = document.getElementById('tienDoText');
        const tienDoBar = document.getElementById('tienDoBar');
        const btnDung = document.getElementById('btnDung');
        const ketQua = document.getElementById('ketQuaGui');
        const csrfToken = form.querySelector('[name="csrf_token"]').value;
        const delay = Number(form.dataset.delay) || 0; // ms nghỉ giữa 2 mail (MAIL_DELAY_MS)
        let dangGui = false;
        let dungLai = false;

        const sleep = ms => new Promise(resolve => setTimeout(resolve, ms));

        // Escape trước khi chèn vào innerHTML (giống hàm e() của PHP)
        function esc(text) {
            return String(text ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            })[c]);
        }

        function hienKetQua(type, html) {
            ketQua.innerHTML = `<div class="alert alert-${type} mb-0">${html}</div>`;
        }

        // Lỗi validate (HTTP 422) hiện dưới đúng ô input, giống error_feedback() của PHP
        function hienLoiTruong(errors) {
            form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            for (const [name, msg] of Object.entries(errors || {})) {
                const input = form.querySelector(`[name="${name}"]`);
                if (!input) continue;
                let fb = input.nextElementSibling;
                if (!fb || !fb.classList.contains('invalid-feedback')) {
                    fb = document.createElement('div');
                    fb.className = 'invalid-feedback';
                    input.after(fb);
                }
                fb.textContent = msg;
                input.classList.add('is-invalid');
            }
        }

        function khoaForm(khoa) {
            dangGui = khoa;
            boxes.forEach(b => b.disabled = khoa);
            if (all) all.disabled = khoa;
            form.querySelectorAll('[name="tieu_de"], [name="loi_nhan"]').forEach(el => el.readOnly = khoa);
            btn.disabled = khoa;
            btn.innerHTML = khoa ?
                '<span class="spinner-border spinner-border-sm"></span> Đang gửi...' :
                '<i class="bi bi-send"></i> Gửi email cảnh báo';
            btnDung.disabled = false;
            tienDo.classList.toggle('d-none', !khoa);
        }

        function capNhatTienDo(xong, tong, ok, loi) {
            tienDoBar.style.width = Math.round(xong / tong * 100) + '%';
            tienDoText.textContent = `Đã xử lý ${xong}/${tong} - thành công ${ok}, lỗi ${loi}`;
        }

        // Gọi API gửi mail cho 1 SV. Luôn trả về {status, data}, status = 0 khi mất kết nối
        async function guiMot(body) {
            try {
                const res = await fetch(form.dataset.api, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify(body),
                });
                const data = await res.json()
                    .catch(() => ({
                        error: 'Máy chủ trả về dữ liệu không hợp lệ (HTTP ' + res.status + ').'
                    }));
                return {
                    status: res.status,
                    data
                };
            } catch (err) {
                return {
                    status: 0,
                    data: {
                        error: 'Không kết nối được máy chủ.'
                    }
                };
            }
        }

        if (btnDung) {
            btnDung.addEventListener('click', () => {
                dungLai = true;
                btnDung.disabled = true;
            });
        }

        // Đang gửi mà đóng / tải lại trang thì hỏi lại
        window.addEventListener('beforeunload', ev => {
            if (dangGui) {
                ev.preventDefault();
                ev.returnValue = '';
            }
        });

        form.addEventListener('submit', async function(ev) {
            ev.preventDefault(); // chặn submit kiểu cũ (tải lại trang), tự gửi bằng fetch
            if (!btn || dangGui) return;

            const chon = boxes.filter(b => b.checked);
            if (!chon.length) {
                hienKetQua('warning', 'Chưa chọn sinh viên nào để gửi.');
                return;
            }
            if (!confirm('Gửi email cảnh báo cho ' + chon.length + ' sinh viên?')) return;

            // Phần body chung cho mọi request: bộ lọc (input ẩn) + tiêu đề + lời nhắn.
            // Giá trị lấy từ FormData đều là chuỗi, đúng kiểu readFilter() ở server cần.
            const chung = Object.fromEntries(new FormData(form));
            delete chung['chon[]'];
            delete chung.csrf_token;

            hienLoiTruong({});
            ketQua.innerHTML = '';
            dungLai = false;
            khoaForm(true);
            capNhatTienDo(0, chon.length, 0, 0);

            let ok = 0;
            const loi = [];
            let lyDoDung = '';

            for (const [i, box] of chon.entries()) {
                if (i > 0) await sleep(delay);
                if (dungLai) {
                    lyDoDung = 'Đã dừng theo yêu cầu.';
                    break;
                }

                const cell = box.closest('tr').querySelector('.lan-cuoi');
                const cellCu = cell.innerHTML;
                cell.innerHTML = '<span class="spinner-border spinner-border-sm text-primary"></span>';

                const {
                    status,
                    data
                } = await guiMot({
                    ...chung,
                    ma_sv: box.value
                });

                if (status === 200) {
                    ok++;
                    box.checked = false; // bỏ tick SV đã gửi, bấm gửi lại sẽ chỉ gửi các SV bị lỗi
                    cell.innerHTML = `<span class="badge badge-soft success">Đã gửi</span> ${esc(data.gui_luc)}`;
                } else if (data.errors || [401, 403, 503].includes(status)) {
                    // Lỗi chung (nội dung sai, hết phiên, chưa cấu hình mail): gửi tiếp cũng hỏng nên dừng hẳn
                    cell.innerHTML = cellCu;
                    hienLoiTruong(data.errors);
                    lyDoDung = esc(data.error);
                    break;
                } else {
                    // Lỗi riêng của SV này (mail bị từ chối, mất kết nối...): ghi nhận rồi gửi người tiếp theo
                    loi.push(box.value);
                    cell.innerHTML = `<span class="badge badge-soft danger" title="${esc(data.error)}">Lỗi</span>`;
                }
                capNhatTienDo(i + 1, chon.length, ok, loi.length);
            }

            khoaForm(false);
            update();

            let html = `Đã gửi <strong>${ok}/${chon.length}</strong> mail cảnh báo.`;
            if (loi.length) {
                html += ` Lỗi với: ${esc(loi.join(', '))} (rê chuột vào chữ "Lỗi" để xem lý do; các SV này vẫn được tick để gửi lại).`;
            }
            if (lyDoDung) {
                html += ' ' + lyDoDung;
            }
            html += ' <a href="" class="alert-link">Tải lại trang</a> để cập nhật Lịch sử gửi.';
            hienKetQua(!loi.length && !lyDoDung ? 'success' : (ok ? 'warning' : 'danger'), html);
        });
    })();
</script>