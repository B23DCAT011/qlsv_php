-- =============================================================
--  DỮ LIỆU DEMO cho chức năng Cảnh báo học tập
--  Chạy SAU database.sql (cần có sẵn lớp CNTT01, CNTT02, KTPM01 và môn LTW, CSDL, CTDL, TA1).
--  Chạy lại nhiều lần được: xóa SV101-SV106 cũ rồi thêm lại.
--
--  Email: cột sinhvien.email là UNIQUE nên không thể dùng chung 1 địa chỉ,
--  dùng dấu "+" của Gmail: ducanhluust+sv102@gmail.com vẫn về hộp thư ducanhluust@gmail.com
--
--  Tình huống của từng sinh viên (GPA hệ 4):
--   SV101  nợ CSDL nhưng GPA 2.38          -> chỉ lọt tiêu chí "Có môn nợ"
--   SV102  không nợ môn nhưng GPA 1.19     -> chỉ lọt tiêu chí "GPA dưới ngưỡng" (ngưỡng 2.0)
--   SV103  nợ LTW + CSDL, GPA tích lũy 0.60 -> lọt cả hai, xếp loại Kém
--   SV104  trượt CSDL kỳ 2025-1, học lại kỳ 2025-2 đạt
--          -> lọc học kỳ 2025-1: bị cảnh báo; lọc tích lũy: KHÔNG nợ (lấy lần điểm cao nhất)
--   SV105  nợ TA1, GPA 0.60, KHÔNG có email -> hiện trong danh sách nhưng ô chọn bị khóa, không gửi được
--   SV106  GPA 1.67 ở kỳ 2025-2             -> chỉ lọt tiêu chí "GPA dưới ngưỡng"
--
--  Tài khoản: username = mã SV, mật khẩu = ngày sinh ddmmyyyy (bắt đổi ở lần đăng nhập đầu)
--
--  Muốn xóa dữ liệu demo: chỉ cần chạy dòng DELETE bên dưới
--  (diem, taikhoan, email_log tự xóa theo nhờ ON DELETE CASCADE)
-- =============================================================

USE qlsv_db;

DELETE FROM sinhvien WHERE ma_sv IN ('SV101', 'SV102', 'SV103', 'SV104', 'SV105', 'SV106');

INSERT INTO sinhvien (ma_sv, ho_ten, ngay_sinh, gioi_tinh, email, so_dt, dia_chi, ma_lop) VALUES
('SV101', 'Hoàng Văn Đức',  '2004-02-03', 'Nam', 'ducanhluust@gmail.com',       '0901000101', 'Hà Nội',     'CNTT01'),
('SV102', 'Vũ Thị Hà',      '2004-06-17', 'Nữ',  'ducanhluust+sv102@gmail.com', '0901000102', 'Bắc Ninh',   'CNTT01'),
('SV103', 'Đặng Minh Khoa', '2004-09-25', 'Nam', 'ducanhluust+sv103@gmail.com', '0901000103', 'Hưng Yên',   'CNTT02'),
('SV104', 'Bùi Thanh Lam',  '2004-12-12', 'Nữ',  'ducanhluust+sv104@gmail.com', '0901000104', 'Hải Dương',  'KTPM01'),
('SV105', 'Ngô Quốc Phong', '2005-03-08', 'Nam', NULL,                          '0901000105', 'Thái Bình',  'KTPM01'),
('SV106', 'Lý Thu Trang',   '2005-07-30', 'Nữ',  'ducanhluust+sv106@gmail.com', '0901000106', 'Nam Định',   'CNTT02');

-- diem_tong do MySQL tự tính = ROUND(CC*0.1 + GK*0.3 + CK*0.6, 1); ghi chú bên phải là kết quả
INSERT INTO diem (ma_sv, ma_mh, hoc_ky, diem_chuyen_can, diem_giua_ky, diem_cuoi_ky) VALUES
('SV101', 'LTW',  '2025-1', 9,  9,   9  ),   -- 9.0  A
('SV101', 'CSDL', '2025-1', 5,  3,   2  ),   -- 2.6  F (nợ)
('SV101', 'TA1',  '2025-1', 8,  8,   8  ),   -- 8.0  B+

('SV102', 'LTW',  '2025-1', 6,  5,   4.5),   -- 4.8  D
('SV102', 'CSDL', '2025-1', 7,  5,   5  ),   -- 5.2  D+
('SV102', 'TA1',  '2025-1', 6,  4,   4  ),   -- 4.2  D

('SV103', 'LTW',  '2025-1', 5,  2,   1.5),   -- 2.0  F (nợ)
('SV103', 'CSDL', '2025-1', 6,  4,   3  ),   -- 3.6  F (nợ)
('SV103', 'CTDL', '2025-2', 6,  5,   5  ),   -- 5.1  D+

('SV104', 'LTW',  '2025-1', 8,  7,   7.5),   -- 7.4  B
('SV104', 'CSDL', '2025-1', 5,  3,   3  ),   -- 3.2  F (trượt lần 1)
('SV104', 'CSDL', '2025-2', 8,  6,   6  ),   -- 6.2  C (học lại, đạt)

('SV105', 'TA1',  '2025-2', 3,  2,   2  ),   -- 2.1  F (nợ)
('SV105', 'LTW',  '2025-2', 7,  5,   4  ),   -- 4.6  D

('SV106', 'CTDL', '2025-2', 7,  6,   5.5),   -- 5.8  C
('SV106', 'TA1',  '2025-2', 6,  5,   4.5);   -- 4.8  D

INSERT INTO taikhoan (username, password, role, ma_sv, doi_mat_khau) VALUES
('SV101', '$2y$10$K3IJ0nOpNsQjhrbqcyRlUuhw9DySgGbd.KVfKDrOv0blWAuX4gTjG', 'student', 'SV101', 1),   -- 03022004
('SV102', '$2y$10$yFOXiPqi9Jq3X3tGKpZmUOjz/5biNTzVnpQD6Fp.9Cc2yEV4x5fve', 'student', 'SV102', 1),   -- 17062004
('SV103', '$2y$10$zcmdpNiBioCTIbXoCdm0fuaOqS2n0Ryf7M7C/l/1qN1RgXTG5uYL2', 'student', 'SV103', 1),   -- 25092004
('SV104', '$2y$10$.YaEw1q7yrmAsGOzAyRhzOCvyT47QNO3agUldkku9wLDWWl71k8PC', 'student', 'SV104', 1),   -- 12122004
('SV105', '$2y$10$cW5FWUlvTwCZHo6o3uzPVu2CEKvH9dyCUCmojVY20xD.IbQFIXy4e', 'student', 'SV105', 1),   -- 08032005
('SV106', '$2y$10$CGIoRKz8IGVXPN9OKDTYhOIcv.wdXtT1F0.tLQuzJ0v9mqQieM7P.', 'student', 'SV106', 1);   -- 30072005
