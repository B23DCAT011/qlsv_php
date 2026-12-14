<?php
/**
 * KHAI BÁO ROUTE: method + URL  ->  [Controller, hàm]
 * {ten} là tham số trên URL, được truyền vào hàm của controller theo thứ tự.
 *
 * @var Router $router
 */

// ---- Chung ----
$router->get('/',             [HomeController::class, 'index']);
$router->get('/login',        [AuthController::class, 'showLogin']);
$router->post('/login',       [AuthController::class, 'login']);
$router->post('/logout',      [AuthController::class, 'logout']);
$router->get('/doi-mat-khau', [AuthController::class, 'showChangePassword']);
$router->post('/doi-mat-khau',[AuthController::class, 'changePassword']);

// ---- Admin ----
$router->get('/admin', [DashboardController::class, 'index']);

// Lớp học (CRUD theo kiểu RESTful)
$router->get('/admin/lop',           [LopController::class, 'index']);    // danh sách
$router->get('/admin/lop/them',      [LopController::class, 'create']);   // form thêm
$router->post('/admin/lop',          [LopController::class, 'store']);    // lưu mới
$router->get('/admin/lop/{ma}/sua',  [LopController::class, 'edit']);     // form sửa
$router->put('/admin/lop/{ma}',      [LopController::class, 'update']);   // cập nhật
$router->delete('/admin/lop/{ma}',   [LopController::class, 'destroy']);  // xóa

// Môn học
$router->get('/admin/mon-hoc',          [MonHocController::class, 'index']);
$router->get('/admin/mon-hoc/them',     [MonHocController::class, 'create']);
$router->post('/admin/mon-hoc',         [MonHocController::class, 'store']);
$router->get('/admin/mon-hoc/{ma}/sua', [MonHocController::class, 'edit']);
$router->put('/admin/mon-hoc/{ma}',     [MonHocController::class, 'update']);
$router->delete('/admin/mon-hoc/{ma}',  [MonHocController::class, 'destroy']);

// Sinh viên
// Lưu ý: route tĩnh (/them, /xuat-csv) phải khai báo TRƯỚC route có tham số /{ma},
// vì Router khớp theo thứ tự từ trên xuống ('them' cũng khớp với {ma}).
$router->get('/admin/sinh-vien',                       [SinhVienController::class, 'index']);
$router->get('/admin/sinh-vien/them',                  [SinhVienController::class, 'create']);
$router->get('/admin/sinh-vien/xuat-csv',              [SinhVienController::class, 'exportCsv']);
$router->post('/admin/sinh-vien',                      [SinhVienController::class, 'store']);
$router->get('/admin/sinh-vien/{ma}',                  [SinhVienController::class, 'show']);
$router->get('/admin/sinh-vien/{ma}/sua',              [SinhVienController::class, 'edit']);
$router->put('/admin/sinh-vien/{ma}',                  [SinhVienController::class, 'update']);
$router->delete('/admin/sinh-vien/{ma}',               [SinhVienController::class, 'destroy']);
$router->post('/admin/sinh-vien/{ma}/reset-mat-khau',  [SinhVienController::class, 'resetPassword']);

// Nhập điểm hàng loạt
$router->get('/admin/diem',          [DiemController::class, 'index']);
$router->post('/admin/diem',         [DiemController::class, 'store']);
$router->get('/admin/diem/xuat-csv', [DiemController::class, 'exportCsv']);

// Nhập điểm từ file CSV: form tải lên -> xem trước -> xác nhận ghi
$router->get('/admin/diem/nhap-file',           [DiemController::class, 'importForm']);
$router->post('/admin/diem/nhap-file',          [DiemController::class, 'importPreview']);
$router->post('/admin/diem/nhap-file/xac-nhan', [DiemController::class, 'importConfirm']);

// Báo cáo
$router->get('/admin/bao-cao',          [BaoCaoController::class, 'index']);
$router->get('/admin/bao-cao/xuat-csv', [BaoCaoController::class, 'exportCsv']);

// Cảnh báo học tập qua email
$router->get('/admin/canh-bao',          [CanhBaoController::class, 'index']);
$router->post('/admin/canh-bao/gui',     [CanhBaoController::class, 'send']);
$router->post('/admin/canh-bao/gui-thu', [CanhBaoController::class, 'sendTest']);

// ---- API (gọi bằng AJAX, nhận/trả JSON) ----
// Gửi mail cảnh báo cho 1 sinh viên; trang Cảnh báo gọi lần lượt từng SV để hiện tiến độ
$router->post('/api/canh-bao/emails', [CanhBaoController::class, 'apiSend']);

// ---- Tài khoản sinh viên ----
$router->get('/sinh-vien',           [StudentController::class, 'index']);
$router->get('/sinh-vien/thong-tin', [StudentController::class, 'editContact']);
$router->put('/sinh-vien/thong-tin', [StudentController::class, 'updateContact']);
