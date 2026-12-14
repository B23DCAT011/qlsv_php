<?php

class HomeController extends Controller
{
    // GET /
    public function index(): void
    {
        // Đã đăng nhập thì về trang chủ theo vai trò, chưa thì hiện trang giới thiệu cho khách
        if ($user = current_user()) {
            redirect(home_url_for($user));
        }

        // Trang khách chỉ có nội dung giới thiệu + quy chế tính điểm, không lấy dữ liệu nào từ CSDL
        $this->view('home/index', [
            'pageTitle' => 'Trang chủ',
            'thangDiem' => KetQua::bangQuyDoi(),
            'xepLoai'   => KetQua::bangXepLoai(),
        ]);
    }
}
