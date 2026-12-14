<?php
/**
 * Nội dung email cảnh báo học tập (HTML, CSS viết inline vì nhiều trình đọc mail bỏ thẻ <style>).
 * Biến: $sv (ma_sv, ho_ten, ma_lop, gpa, xepLoai, noMon, gpaThap), $hocKy, $loiNhan
 */
$phamVi = $hocKy !== '' ? hoc_ky_label($hocKy) : 'tích lũy toàn khóa';
$td = 'style="border:1px solid #dee2e6;padding:6px 10px"';
?>
<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#212529;line-height:1.5;max-width:640px">
    <p>Chào <strong><?= e($sv['ho_ten']) ?></strong> (Mã SV: <?= e($sv['ma_sv']) ?>, lớp <?= e($sv['ma_lop']) ?>),</p>

    <p>Nhà trường thông báo kết quả học tập <strong><?= e($phamVi) ?></strong> của bạn đang ở mức cần lưu ý:</p>

    <ul>
        <li>GPA (hệ 4): <strong><?= $sv['gpa'] === null ? 'chưa có' : number_format($sv['gpa'], 2) ?></strong>
            <?= $sv['xepLoai'] ? '- xếp loại <strong>' . e($sv['xepLoai']) . '</strong>' : '' ?></li>
        <li>Số môn chưa đạt: <strong><?= count($sv['noMon']) ?></strong></li>
    </ul>

    <?php if ($sv['noMon']): ?>
        <table style="border-collapse:collapse;margin:8px 0 16px">
            <tr style="background:#f8d7da">
                <th <?= $td ?>>Môn học</th>
                <th <?= $td ?>>Học kỳ</th>
                <th <?= $td ?>>Tín chỉ</th>
                <th <?= $td ?>>Điểm tổng</th>
            </tr>
            <?php foreach ($sv['noMon'] as $mon): ?>
                <tr>
                    <td <?= $td ?>><?= e($mon['ten_mh']) ?> (<?= e($mon['ma_mh']) ?>)</td>
                    <td <?= $td ?>><?= e(hoc_ky_label($mon['hoc_ky'])) ?></td>
                    <td <?= $td ?> align="center"><?= (int) $mon['tc'] ?></td>
                    <td <?= $td ?> align="center"><strong><?= e(diem_value($mon['diem'])) ?></strong></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <?php if ($loiNhan !== ''): ?>
        <div style="border-left:4px solid #0d6efd;background:#f1f6ff;padding:8px 12px;margin:12px 0">
            <?= nl2br(e($loiNhan)) ?>
        </div>
    <?php endif; ?>

    <p>Bạn hãy đăng nhập hệ thống quản lý sinh viên để xem chi tiết bảng điểm, lên kế hoạch học lại / cải thiện điểm
       và liên hệ cố vấn học tập hoặc Phòng Đào tạo nếu cần hỗ trợ.</p>

    <p style="color:#6c757d;font-size:12px;margin-top:24px">
        Đây là email tự động từ Hệ thống quản lý sinh viên, vui lòng không trả lời email này.
    </p>
</div>
