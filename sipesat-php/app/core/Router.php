<?php
class Router {
    public function dispatch(): void {
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
        if ($base && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . trim($path, '/');
        $method = $_SERVER['REQUEST_METHOD'];

        $routes = [
            'GET /' => ['DashboardController', 'index'],
            'GET /login' => ['AuthController', 'login'],
            'POST /login' => ['AuthController', 'authenticate'],
            'GET /logout' => ['AuthController', 'logout'],
            'POST /switch-role' => ['AuthController', 'switchRole'],
            'GET /switch-role' => ['AuthController', 'switchRole'],

            'GET /laporan' => ['ReportController', 'index'],
            'GET /laporan/tambah' => ['ReportController', 'create'],
            'POST /laporan/simpan' => ['ReportController', 'store'],
            'GET /laporan/detail' => ['ReportController', 'show'],
            'POST /laporan/verifikasi' => ['ReportController', 'verify'],
            'POST /laporan/progres' => ['ReportController', 'progress'],
            'GET /cek-status' => ['ReportController', 'track'],

            'GET /timbulan' => ['WasteController', 'index'],
            'POST /timbulan/simpan' => ['WasteController', 'store'],
            'GET /timbulan/export-csv' => ['WasteController', 'exportCsv'],

            'GET /uploads' => ['ReportController', 'serveUpload'],
        ];

        $key = "$method $path";
        if (!isset($routes[$key])) {
            http_response_code(404);
            require __DIR__ . '/../views/errors/404.php';
            return;
        }

        [$class, $action] = $routes[$key];
        require_once __DIR__ . '/../controllers/' . $class . '.php';
        (new $class())->$action();
    }
}
