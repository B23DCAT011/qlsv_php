# Hệ thống Quản lý sinh viên

PHP thuần (tự viết MVC, không framework) + MySQL/MariaDB + Bootstrap 5.

## Cài đặt và chạy

1. Cài **XAMPP**, bật **Apache** và **MySQL**.
   (Máy có cài MySQL 8.0 riêng thì Stop dịch vụ `MYSQL80` trong `services.msc` trước, vì trùng cổng 3306.)
2. Thư mục dự án đặt ở `C:\xampp\htdocs\qlsv`.
3. phpMyAdmin → **Import** → `database.sql` (tạo database `qlsv_db` + dữ liệu mẫu).
4. Mở http://localhost/qlsv

> Gửi mail: copy `config/mail.example.php` thành `config/mail.php`, điền tài khoản Yandex + App password (hướng dẫn trong file).

> Cần `mod_rewrite` (XAMPP bật sẵn). Đổi tên thư mục hoặc mật khẩu MySQL → sửa `config/config.php`.

## Cách 2: chạy bằng Docker (không cần cài XAMPP)

Chỉ cần **Docker Desktop**. PHP 8.2 + Apache (mod_rewrite), MariaDB 10.11 và phpMyAdmin tự được dựng,
CSDL tự import từ `database.sql` + `database_demo_canh_bao.sql` ở lần chạy đầu.

```bash
cd qlsv
docker compose up -d --build     # lần đầu mất vài phút để tải image
```

- Web: http://localhost:8080/qlsv · phpMyAdmin: http://localhost:8081
- Dừng: `docker compose down` · Xóa CSDL để import lại từ đầu: `docker compose down -v`
- Code được mount trực tiếp, sửa file là thấy ngay. Thông số CSDL truyền qua biến môi trường
  (`DB_HOST`, `DB_PASS`...) trong `docker-compose.yml`, không cần sửa `config/config.php`.
- `config/mail.php` không có trong Git (`.gitignore`): muốn gửi mail thì tạo lại từ `mail.example.php`.

### Tài khoản mẫu

| Vai trò   | Username      | Mật khẩu                                   |
|-----------|---------------|--------------------------------------------|
| Admin     | `admin`       | `admin123`                                 |
| Sinh viên | `SV001`…`SV004` | Ngày sinh dạng ddmmyyyy (VD SV002 → `15052004`), bắt đổi ở lần đăng nhập đầu |

## Chức năng

**Admin**
- **Tổng quan**: thống kê, biểu đồ sĩ số theo lớp, biểu đồ phân bố điểm chữ, tỉ lệ đạt, top 5 GPA.
- **Lớp học / Môn học**: thêm, sửa, xóa, tìm kiếm, phân trang. Chặn xóa lớp còn sinh viên, môn đã có điểm.
- **Sinh viên**: thêm, sửa, xóa, tìm kiếm, lọc theo lớp, phân trang, xuất CSV.
  - Thêm SV thì **tự tạo tài khoản** (username = mã SV, mật khẩu = ngày sinh) trong 1 **transaction**.
  - Trang chi tiết: thông tin, tài khoản, **đặt lại mật khẩu**, GPA, bảng điểm theo học kỳ, **in bảng điểm**.
- **Nhập điểm**: chọn Lớp + Môn + Học kỳ → nhập điểm cả lớp trong 1 bảng, lưu 1 lần
  (`INSERT ... ON DUPLICATE KEY UPDATE`, có transaction). Có lỗi ở ô nào thì không lưu gì cả. Xuất CSV.
- **Nhập điểm từ file CSV** (3 bước: tải file → xem trước → xác nhận):
  - Tự nhận dấu ngăn cột `,` `;` (Excel tiếng Việt), dấu phẩy thập phân, tên cột linh hoạt; file xuất CSV dùng lại làm file mẫu.
  - Kiểm tra từng dòng: mã SV không tồn tại / thuộc lớp khác / trùng dòng, điểm sai; lệch họ tên thì cảnh báo.
  - Xem trước điểm cũ → mới, tổng & điểm chữ dự kiến. Có 1 dòng lỗi thì không ghi dòng nào.
  - Ô trống = giữ điểm cũ. Dữ liệu chờ ghi lưu trong session kèm token (mỗi bản xem trước chỉ ghi 1 lần), ghi trong 1 transaction.
- **Báo cáo**: xếp hạng GPA theo lớp / toàn trường, theo học kỳ / tích lũy (đồng điểm thì đồng hạng);
  danh sách nợ môn; xuất CSV; in.
- **Cảnh báo học tập qua email** (SMTP Yandex, thư viện PHPMailer): lọc SV nợ môn và/hoặc GPA dưới ngưỡng
  theo lớp, học kỳ; tick chọn người nhận, nhập tiêu đề + lời nhắn rồi gửi hàng loạt. Mỗi mail có GPA, xếp loại,
  bảng môn nợ của riêng SV đó. Có nút gửi thử, lưu lịch sử gửi (bảng `email_log`), hiện lần gửi gần nhất của từng SV.

**Sinh viên**
- Xem GPA tích lũy, xếp loại, tín chỉ tích lũy, môn nợ, bảng điểm từng học kỳ (điểm chữ, hệ 4, GPA kỳ); in bảng điểm.
- Tự sửa email, số điện thoại, địa chỉ.
- Đổi mật khẩu (bắt buộc ở lần đăng nhập đầu).

**Bảo mật**: PDO prepared statement (chống SQL injection), `htmlspecialchars` (chống XSS), CSRF token cho mọi form
POST/PUT/DELETE, `password_hash`/`password_verify`, `session_regenerate_id` khi đăng nhập, phân quyền theo vai trò,
chặn truy cập trực tiếp vào mã nguồn bằng `.htaccess`.

## Quy tắc tính điểm (`app/models/KetQua.php`)

- Điểm tổng = 10% chuyên cần + 30% giữa kỳ + 60% cuối kỳ (cột tự tính trong MySQL, làm tròn 1 chữ số).
- Quy đổi: A ≥ 8.5 (4.0) · B+ ≥ 8.0 (3.5) · B ≥ 7.0 (3.0) · C+ ≥ 6.5 (2.5) · C ≥ 5.5 (2.0) · D+ ≥ 5.0 (1.5) · D ≥ 4.0 (1.0) · F (0).
- Môn **đạt** khi điểm tổng ≥ 4.0.
- GPA = Σ(điểm hệ 4 × tín chỉ) / Σ tín chỉ, chỉ tính môn đã có điểm tổng.
- GPA tích lũy: môn học nhiều lần thì lấy **lần cao nhất**.
- Xếp loại: Xuất sắc ≥ 3.6 · Giỏi ≥ 3.2 · Khá ≥ 2.5 · Trung bình ≥ 2.0 · Yếu ≥ 1.0 · Kém.

## Luồng xử lý một request

```
Trình duyệt: POST /qlsv/admin/lop/CNTT01  (_method=PUT)
   │
   ▼
.htaccess ──► index.php (front controller, giống app.py)
                 │  nạp config, helpers, autoload, session
                 ▼
              Router (routes.php) ──► LopController::update('CNTT01')
                                         │  verify_csrf(), validate
                                         ├──► Model Lop::update()  ──► MySQL
                                         └──► redirect  hoặc  View::render('lop/form') trong layouts/main.php
```

## Cấu trúc thư mục

```
qlsv/
├── .htaccess                 # mọi URL -> index.php; chặn truy cập app/ core/ config/ lib/
├── index.php                 # FRONT CONTROLLER
├── routes.php                # khai báo route
├── config/
│   ├── config.php            # DB, BASE_URL, APP_DEBUG
│   ├── mail.example.php      # mẫu cấu hình SMTP (copy thành mail.php)
│   └── mail.php              # tài khoản gửi mail THẬT - không nộp / không đưa lên GitHub
├── core/                     # "framework mini" tự viết
│   ├── Router.php            # khớp method + URL, tham số {ma}, _method=PUT/DELETE
│   ├── Controller.php        # view(), json(), csv(), requireLogin()
│   ├── Model.php             # PDO, count(), paginateQuery()
│   ├── View.php              # render view trong layout
│   ├── Database.php          # kết nối PDO dùng chung
│   ├── Mailer.php            # bọc PHPMailer: gửi mail qua SMTP, giữ 1 kết nối cho cả đợt
│   └── helpers.php           # e(), url(), redirect(), abort(), flash, csrf, pagination, badge...
├── app/
│   ├── controllers/
│   │   ├── AdminController.php      # lớp cha: tự kiểm tra quyền admin
│   │   ├── AuthController.php       # đăng nhập, đăng xuất, đổi mật khẩu
│   │   ├── HomeController.php
│   │   ├── DashboardController.php
│   │   ├── LopController.php
│   │   ├── MonHocController.php
│   │   ├── SinhVienController.php   # CRUD SV, reset mật khẩu, xuất CSV
│   │   ├── DiemController.php       # nhập điểm hàng loạt, xuất CSV
│   │   ├── BaoCaoController.php     # xếp hạng, nợ môn, xuất CSV
│   │   ├── CanhBaoController.php    # lọc SV kết quả thấp, gửi mail cảnh báo hàng loạt
│   │   └── StudentController.php    # trang của tài khoản sinh viên
│   ├── models/               # SQL + validate
│   │   ├── Lop.php  MonHoc.php  SinhVien.php  Diem.php  TaiKhoan.php  EmailLog.php
│   │   ├── KetQua.php        # tính điểm chữ, GPA, xếp loại, xếp hạng (không truy vấn CSDL)
│   │   └── NhapDiemCsv.php   # đọc + kiểm tra file CSV điểm (không truy vấn CSDL)
│   └── views/                # chỉ HTML + in biến
│       ├── layouts/main.php
│       ├── partials/         # tong_ket.php, bang_diem.php (dùng chung admin & sinh viên)
│       ├── emails/           # nội dung email (canh_bao.php, gui_thu.php), render bằng View::fetch()
│       ├── auth/ admin/ lop/ monhoc/ sinhvien/ diem/ baocao/ canhbao/ student/ errors/
├── lib/PHPMailer/            # thư viện PHPMailer 6.9.3 (copy sẵn, không cần Composer)
├── assets/css/style.css
└── database.sql
```

## Bảng route

| Method | URL | Controller@hàm |
|---|---|---|
| GET/POST | `/login` | AuthController@showLogin / login |
| POST | `/logout` | AuthController@logout |
| GET/POST | `/doi-mat-khau` | AuthController@showChangePassword / changePassword |
| GET | `/admin` | DashboardController@index |
| GET | `/admin/lop` · `/admin/mon-hoc` | danh sách |
| GET | `.../them` | form thêm |
| POST | `/admin/lop` · `/admin/mon-hoc` | lưu mới |
| GET | `.../{ma}/sua` | form sửa |
| PUT | `.../{ma}` | cập nhật |
| DELETE | `.../{ma}` | xóa |
| GET | `/admin/sinh-vien` (`?q=&ma_lop=`) | SinhVienController@index |
| GET | `/admin/sinh-vien/them` · `/xuat-csv` | create · exportCsv |
| POST | `/admin/sinh-vien` | store |
| GET | `/admin/sinh-vien/{ma}` · `/{ma}/sua` | show · edit |
| PUT · DELETE | `/admin/sinh-vien/{ma}` | update · destroy |
| POST | `/admin/sinh-vien/{ma}/reset-mat-khau` | resetPassword |
| GET · POST | `/admin/diem` (`?ma_lop=&ma_mh=&hoc_ky=`) | DiemController@index · store |
| GET | `/admin/diem/xuat-csv` | exportCsv |
| GET · POST | `/admin/diem/nhap-file` | importForm · importPreview |
| POST | `/admin/diem/nhap-file/xac-nhan` | importConfirm |
| GET | `/admin/bao-cao` · `/xuat-csv` (`?ma_lop=&hoc_ky=`) | BaoCaoController@index · exportCsv |
| GET | `/admin/canh-bao` (`?ma_lop=&hoc_ky=&tieu_chi=&nguong=`) | CanhBaoController@index |
| POST | `/admin/canh-bao/gui` · `/gui-thu` | send · sendTest |
| GET | `/sinh-vien` | StudentController@index |
| GET · PUT | `/sinh-vien/thong-tin` | editContact · updateContact |

Mã trạng thái: 302 redirect sau khi lưu thành công (PRG), 422 khi validate lỗi,
403 không có quyền / CSRF sai, 404 không có route, 405 sai method.

> Route tĩnh (`/them`, `/xuat-csv`) phải khai báo **trước** route có tham số (`/{ma}`) vì Router khớp từ trên xuống.

## Thêm một module mới

1. **Model** `app/models/X.php extends Model`: `fromInput()`, `validate()`, `paginate()`, `find()`, `create()`...
2. **Controller** `app/controllers/XController.php extends AdminController`
3. **Route** trong `routes.php`
4. **View** `app/views/x/index.php`, `form.php`
5. Thêm menu vào `app/views/layouts/main.php`

## Khi nộp bài

- Đổi `APP_DEBUG` thành `false` trong `config/config.php` để không lộ chi tiết lỗi.
- **Xóa `config/mail.php`** (chứa mật khẩu ứng dụng Yandex) trước khi nén / nộp bài.
- Xuất lại database: phpMyAdmin → chọn `qlsv_db` → **Export**.
