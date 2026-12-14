<?php

class AuthController extends Controller
{
    private TaiKhoan $taiKhoan;

    public function __construct()
    {
        $this->taiKhoan = new TaiKhoan();
    }

    // GET /login
    public function showLogin(): void
    {
        if ($user = current_user()) {
            redirect(home_url_for($user));
        }
        $this->view('auth/login', ['pageTitle' => 'Đăng nhập', 'username' => '', 'error' => '']);
    }

    // POST /login
    public function login(): void
    {
        verify_csrf();

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $this->renderLoginError($username, 'Vui lòng nhập tên đăng nhập và mật khẩu.');
            return;
        }

        $account = $this->taiKhoan->findByUsername($username);
        if (!$account || !password_verify($password, $account['password'])) {
            $this->renderLoginError($username, 'Tên đăng nhập hoặc mật khẩu không đúng.');
            return;
        }

        // Tạo session id mới sau khi đăng nhập (chống session fixation)
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'           => (int) $account['id'],
            'username'     => $account['username'],
            'role'         => $account['role'],
            'ma_sv'        => $account['ma_sv'],
            'ho_ten'       => $account['ho_ten'],
            'doi_mat_khau' => (int) $account['doi_mat_khau'],
        ];

        set_flash('success', 'Đăng nhập thành công.');
        redirect(home_url_for($_SESSION['user']));
    }

    // POST /logout
    public function logout(): void
    {
        verify_csrf();

        // Xóa toàn bộ dữ liệu session và cấp session id mới
        $_SESSION = [];
        session_regenerate_id(true);

        set_flash('success', 'Bạn đã đăng xuất.');
        redirect('login');
    }

    // GET /doi-mat-khau
    public function showChangePassword(): void
    {
        $user = $this->requireLogin(null, true);
        $this->renderChangePassword($user, []);
    }

    // POST /doi-mat-khau
    public function changePassword(): void
    {
        $user = $this->requireLogin(null, true);
        verify_csrf();

        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $errors  = [];
        $account = $this->taiKhoan->find($user['id']);

        if (!$account || !password_verify($current, $account['password'])) {
            $errors['current_password'] = 'Mật khẩu hiện tại không đúng.';
        }
        if (mb_strlen($new) < 6) {
            $errors['new_password'] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        } elseif ($new === $current) {
            $errors['new_password'] = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
        }
        if ($new !== $confirm) {
            $errors['confirm_password'] = 'Xác nhận mật khẩu không khớp.';
        }

        if ($errors) {
            $this->renderChangePassword($user, $errors);
            return;
        }

        $this->taiKhoan->updatePassword($user['id'], $new);
        $_SESSION['user']['doi_mat_khau'] = 0;

        set_flash('success', 'Đổi mật khẩu thành công.');
        redirect(home_url_for($user));
    }

    private function renderLoginError(string $username, string $error): void
    {
        $this->view('auth/login', ['pageTitle' => 'Đăng nhập', 'username' => $username, 'error' => $error], 422);
    }

    private function renderChangePassword(array $user, array $errors): void
    {
        $this->view('auth/doi_mat_khau', [
            'pageTitle'   => 'Đổi mật khẩu',
            'errors'      => $errors,
            'canCancel'   => empty($user['doi_mat_khau']),
            'cancelUrl'   => url(home_url_for($user)),
        ], $errors ? 422 : 200);
    }
}
