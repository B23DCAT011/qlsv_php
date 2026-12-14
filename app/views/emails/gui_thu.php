<?php /** Email gửi thử để kiểm tra cấu hình SMTP. Biến: $nguoiGui */ ?>
<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#212529">
    <p>Xin chào,</p>
    <p>Đây là email <strong>gửi thử</strong> từ Hệ thống quản lý sinh viên (tài khoản <?= e($nguoiGui) ?>)
       lúc <?= date('H:i d/m/Y') ?>.</p>
    <p>Bạn nhận được email này nghĩa là cấu hình SMTP đã hoạt động.</p>
</div>
