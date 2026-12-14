<?php

/**
 * Render file view (app/views/...) bên trong layout.
 * Tương tự render_template() của Flask / Jinja2.
 */
class View
{
    public static function render(string $view, array $data = [], string $layout = 'main'): void
    {
        // Biến nội bộ đặt tên __xxx để không trùng với biến truyền cho view
        // (VD form truyền 'data' => [...]; nếu trùng tên tham số $data thì extract sẽ bỏ qua)
        $__viewFile   = __DIR__ . '/../app/views/' . $view . '.php';
        $__layoutFile = __DIR__ . '/../app/views/layouts/' . $layout . '.php';
        if (!is_file($__viewFile)) {
            throw new RuntimeException("Không tìm thấy view: $view");
        }
        $__vars = $data;
        unset($view, $data, $layout);

        // ['pageTitle' => 'abc']  ->  biến $pageTitle dùng được trong view
        extract($__vars);

        // Chạy view, gom HTML vào $content rồi chèn vào layout
        ob_start();
        require $__viewFile;
        $content = ob_get_clean();

        require $__layoutFile;
    }

    /** Render view KHÔNG có layout, trả về chuỗi HTML (dùng làm nội dung email) */
    public static function fetch(string $view, array $data = []): string
    {
        $__viewFile = __DIR__ . '/../app/views/' . $view . '.php';
        if (!is_file($__viewFile)) {
            throw new RuntimeException("Không tìm thấy view: $view");
        }
        $__vars = $data;
        unset($view, $data);
        extract($__vars);

        ob_start();
        require $__viewFile;
        return ob_get_clean();
    }
}
