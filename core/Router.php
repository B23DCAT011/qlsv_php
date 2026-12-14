<?php

/**
 * Router: ánh xạ (HTTP method + URL) -> [Controller, method].
 * Tương tự @app.get("/path") trong Flask/FastAPI.
 */
class Router
{
    /** @var array<int, array{0: string, 1: string, 2: array}> */
    private array $routes = [];

    public function get(string $path, array $action): void    { $this->add('GET', $path, $action); }
    public function post(string $path, array $action): void   { $this->add('POST', $path, $action); }
    public function put(string $path, array $action): void    { $this->add('PUT', $path, $action); }
    public function delete(string $path, array $action): void { $this->add('DELETE', $path, $action); }

    private function add(string $method, string $path, array $action): void
    {
        // '/admin/lop/{ma}/sua'  ->  '#^/admin/lop/(?P<ma>[^/]+)/sua$#'
        $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path) . '$#';
        $this->routes[] = [$method, $pattern, $action];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = $this->normalize($uri);

        // Form HTML chỉ gửi được GET/POST. Muốn PUT/DELETE thì thêm
        // <input type="hidden" name="_method" value="DELETE"> (giống Laravel)
        if ($method === 'POST' && isset($_POST['_method']) && is_string($_POST['_method'])) {
            $override = strtoupper($_POST['_method']);
            if (in_array($override, ['PUT', 'DELETE'], true)) {
                $method = $override;
            }
        }

        $pathMatched = false;
        foreach ($this->routes as [$routeMethod, $pattern, $action]) {
            if (!preg_match($pattern, $path, $matches)) {
                continue;
            }
            $pathMatched = true;
            if ($routeMethod !== $method) {
                continue;
            }

            // Lấy các tham số {ten} trên URL, truyền vào method của controller theo thứ tự
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $params = array_map('rawurldecode', array_values($params));

            [$controllerClass, $methodName] = $action;
            (new $controllerClass())->$methodName(...$params);
            return;
        }

        // Có URL nhưng sai method -> 405, không có URL -> 404
        $pathMatched
            ? abort(405, 'Phương thức không được hỗ trợ cho đường dẫn này.')
            : abort(404, 'Không tìm thấy trang bạn yêu cầu.');
    }

    /** '/qlsv/admin/lop?page=2'  ->  '/admin/lop' */
    private function normalize(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        if (str_starts_with($path, BASE_URL)) {
            $path = substr($path, strlen(BASE_URL));
        }
        $path = '/' . trim($path, '/');

        return $path === '/index.php' ? '/' : $path;
    }
}
