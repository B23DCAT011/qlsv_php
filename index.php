<?php
/**
 * FRONT CONTROLLER - mọi request đều đi qua file này (giống app.py trong Flask).
 * .htaccess chuyển hướng /qlsv/bat-ky-duong-dan  ->  index.php
 */

require __DIR__ . '/config/config.php';
require __DIR__ . '/core/helpers.php';

// Tự động require file class khi dùng tới (không phải require từng file bằng tay)
spl_autoload_register(function (string $class): void {
    foreach (['core', 'app/controllers', 'app/models'] as $dir) {
        $file = __DIR__ . "/$dir/$class.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

// Hiển thị lỗi khi đang code
ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(E_ALL);

// Lỗi không bắt được -> trang 500 (debug thì hiện chi tiết)
set_exception_handler(function (Throwable $ex): void {
    http_response_code(500);
    if (is_api_request()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => APP_DEBUG ? $ex->getMessage() : 'Đã có lỗi xảy ra. Vui lòng thử lại sau.'], JSON_UNESCAPED_UNICODE);
    } elseif (APP_DEBUG) {
        echo '<h1>Lỗi 500</h1><pre>' . e($ex->getMessage()) . "\n\n" . e($ex->getTraceAsString()) . '</pre>';
    } else {
        echo '<h1>Đã có lỗi xảy ra. Vui lòng thử lại sau.</h1>';
    }
});

session_start();

$router = new Router();
require __DIR__ . '/routes.php';
$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
