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
            'GET /register' => ['AuthController', 'register'],
            'POST /register' => ['AuthController', 'storeRegister'],
            'GET /logout' => ['AuthController', 'logout'],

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

            'GET /petugas' => ['OfficerController', 'index'],
            'POST /petugas/simpan' => ['OfficerController', 'store'],
            'POST /petugas/update' => ['OfficerController', 'update'],
            'POST /petugas/toggle' => ['OfficerController', 'toggle'],

            'GET /uploads' => ['ReportController', 'serveUpload'],
        ];

        $key = "$method $path";
        if (!isset($routes[$key])) {
            $getFallbacks = [
                '/timbulan/simpan' => '/timbulan',
                '/laporan/simpan' => '/laporan/tambah',
                '/laporan/verifikasi' => '/laporan',
                '/laporan/progres' => '/laporan',
                '/petugas/simpan' => '/petugas',
                '/petugas/update' => '/petugas',
                '/petugas/toggle' => '/petugas',
            ];
            if ($method === 'GET' && isset($getFallbacks[$path])) {
                header('Location: ' . BASE_URL . $getFallbacks[$path]);
                exit;
            }
            http_response_code(404);
            require __DIR__ . '/../views/errors/404.php';
            return;
        }

        [$class, $action] = $routes[$key];
        require_once __DIR__ . '/../controllers/' . $class . '.php';
        (new $class())->$action();
    }
}
