<?php

/**
 * Lớp cha cho mọi controller của admin: tự kiểm tra quyền admin ở constructor,
 * nên các controller con không phải gọi lại ở từng hàm.
 */
abstract class AdminController extends Controller
{
    protected array $user;

    public function __construct()
    {
        $this->user = $this->requireLogin('admin');
    }
}
