-- =============================================================
--  CSDL Quản lý sinh viên (QLSV)
--  Import bằng phpMyAdmin: tab "Import" -> chọn file này -> Go
-- =============================================================

CREATE DATABASE IF NOT EXISTS qlsv_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE qlsv_db;

-- Xóa bảng cũ (theo thứ tự ngược với khóa ngoại) để có thể import lại nhiều lần
DROP TABLE IF EXISTS email_log;
DROP TABLE IF EXISTS taikhoan;
DROP TABLE IF EXISTS diem;
DROP TABLE IF EXISTS mon_hoc;
DROP TABLE IF EXISTS sinhvien;
DROP TABLE IF EXISTS lop;

-- 1. Lớp
CREATE TABLE lop (
    ma_lop        VARCHAR(10)  PRIMARY KEY,
    ten_lop       VARCHAR(100) NOT NULL,
    nganh         VARCHAR(100),
    nam_nhap_hoc  INT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Sinh viên
CREATE TABLE sinhvien (
    ma_sv      VARCHAR(10)  PRIMARY KEY,
    ho_ten     VARCHAR(100) NOT NULL,
    ngay_sinh  DATE,
    gioi_tinh  ENUM('Nam','Nữ','Khác'),
    email      VARCHAR(100) UNIQUE,
    so_dt      VARCHAR(15),
    dia_chi    VARCHAR(200),
    ma_lop     VARCHAR(10) NOT NULL,
    FOREIGN KEY (ma_lop) REFERENCES lop(ma_lop)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Môn học
CREATE TABLE mon_hoc (
    ma_mh      VARCHAR(10)  PRIMARY KEY,
    ten_mh     VARCHAR(100) NOT NULL,
    so_tin_chi INT NOT NULL DEFAULT 3
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Điểm
--    diem_tong là cột TỰ TÍNH: 10% chuyên cần + 30% giữa kỳ + 60% cuối kỳ.
--    Nếu thiếu 1 điểm thành phần thì diem_tong = NULL (chưa đủ điểm).
CREATE TABLE diem (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    ma_sv           VARCHAR(10) NOT NULL,
    ma_mh           VARCHAR(10) NOT NULL,
    hoc_ky          VARCHAR(10) NOT NULL,      -- VD: '2025-1'
    diem_chuyen_can DECIMAL(4,2) CHECK (diem_chuyen_can BETWEEN 0 AND 10),
    diem_giua_ky    DECIMAL(4,2) CHECK (diem_giua_ky    BETWEEN 0 AND 10),
    diem_cuoi_ky    DECIMAL(4,2) CHECK (diem_cuoi_ky    BETWEEN 0 AND 10),
    diem_tong       DECIMAL(4,2) AS (
        ROUND(diem_chuyen_can * 0.1 + diem_giua_ky * 0.3 + diem_cuoi_ky * 0.6, 1)
    ) STORED,
    FOREIGN KEY (ma_sv) REFERENCES sinhvien(ma_sv) ON DELETE CASCADE,
    FOREIGN KEY (ma_mh) REFERENCES mon_hoc(ma_mh),
    UNIQUE (ma_sv, ma_mh, hoc_ky)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tài khoản
CREATE TABLE taikhoan (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    username     VARCHAR(50)  NOT NULL UNIQUE,
    password     VARCHAR(255) NOT NULL,              -- lưu hash (password_hash)
    role         ENUM('admin','student') NOT NULL,
    ma_sv        VARCHAR(10) NULL UNIQUE,            -- chỉ có giá trị khi role = 'student'
    doi_mat_khau TINYINT(1) NOT NULL DEFAULT 1,      -- 1 = bắt đổi mật khẩu khi đăng nhập
    created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ma_sv) REFERENCES sinhvien(ma_sv) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Nhật ký gửi mail (mail cảnh báo học tập, mail gửi thử)
CREATE TABLE email_log (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    ma_sv      VARCHAR(10) NULL,                     -- NULL với mail gửi thử
    email      VARCHAR(100) NOT NULL,
    tieu_de    VARCHAR(200) NOT NULL,
    hoc_ky     VARCHAR(10) NULL,                     -- NULL = xét tích lũy
    trang_thai ENUM('sent','failed') NOT NULL,
    loi        VARCHAR(500) NULL,
    gui_boi    VARCHAR(50) NOT NULL,                 -- username admin đã gửi
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX (ma_sv, created_at),
    FOREIGN KEY (ma_sv) REFERENCES sinhvien(ma_sv) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
--  DỮ LIỆU MẪU
-- =============================================================

INSERT INTO lop (ma_lop, ten_lop, nganh, nam_nhap_hoc) VALUES
('CNTT01', 'Công nghệ thông tin 01', 'Công nghệ thông tin', 2022),
('CNTT02', 'Công nghệ thông tin 02', 'Công nghệ thông tin', 2022),
('KTPM01', 'Kỹ thuật phần mềm 01',   'Kỹ thuật phần mềm',   2023);

INSERT INTO sinhvien (ma_sv, ho_ten, ngay_sinh, gioi_tinh, email, so_dt, dia_chi, ma_lop) VALUES
('SV001', 'Nguyễn Văn An',  '2004-01-01', 'Nam', 'an.nv@example.com',   '0901000001', 'Hà Nội',     'CNTT01'),
('SV002', 'Trần Thị Bình',  '2004-05-15', 'Nữ',  'binh.tt@example.com', '0901000002', 'Hải Phòng',  'CNTT01'),
('SV003', 'Lê Hoàng Cường', '2004-08-20', 'Nam', 'cuong.lh@example.com','0901000003', 'Nam Định',   'CNTT02'),
('SV004', 'Phạm Thu Dung',  '2004-11-10', 'Nữ',  'dung.pt@example.com', '0901000004', 'Thái Bình',  'KTPM01');

INSERT INTO mon_hoc (ma_mh, ten_mh, so_tin_chi) VALUES
('LTW',  'Lập trình web',          3),
('CSDL', 'Cơ sở dữ liệu',          3),
('CTDL', 'Cấu trúc dữ liệu',       4),
('TA1',  'Tiếng Anh 1',            2);

-- diem_tong KHÔNG insert vì MySQL tự tính
INSERT INTO diem (ma_sv, ma_mh, hoc_ky, diem_chuyen_can, diem_giua_ky, diem_cuoi_ky) VALUES
('SV001', 'LTW',  '2025-1', 10, 8.5, 9),
('SV001', 'CSDL', '2025-1', 9,  7,   7.5),
('SV001', 'CTDL', '2025-2', 8,  6,   NULL),   -- chưa có điểm cuối kỳ
('SV002', 'LTW',  '2025-1', 10, 9,   9.5),
('SV002', 'TA1',  '2025-1', 7,  5,   3),
('SV003', 'CSDL', '2025-1', 8,  6.5, 7),
('SV004', 'LTW',  '2025-2', 9,  8,   8);

-- Tài khoản mẫu
--   admin / admin123
--   Sinh viên: username = mã SV, mật khẩu = ngày sinh dạng ddmmyyyy (bắt đổi ở lần đăng nhập đầu)
INSERT INTO taikhoan (username, password, role, ma_sv, doi_mat_khau) VALUES
('admin', '$2y$10$/RuSE2zHJK7lPklGlnswEOgBWzM4jOyANBU.P7Qs97bU7pXRTWKbu', 'admin',   NULL,    0),
('SV001', '$2y$10$oqNw3MkjM8SZV.dJYMYiG.o9aHg9HYuzMxkiqs2TFEuLYJbE31ZdK', 'student', 'SV001', 1),
('SV002', '$2y$10$sZNcl6P7eQu9wjspDP.4KuRRchQL0QIlOXBfcQYrCNe2CV0G42QVa', 'student', 'SV002', 1),
('SV003', '$2y$10$uuAImhcQkhJ5EB.O2TUamud1YHmKn2YpXGPFsjJYRpIVThSe9xHYi', 'student', 'SV003', 1),
('SV004', '$2y$10$aZWTnOzzYoeGhysvYAfVMuS3gDklHLeOugeP3YPQG4Gq.pAA3WEAK', 'student', 'SV004', 1);
