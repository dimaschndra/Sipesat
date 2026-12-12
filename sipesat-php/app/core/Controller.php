<?php
class Controller {
    protected function view(string $file, array $data = []): void {
        extract($data);
        require __DIR__ . '/../views/' . $file . '.php';
    }

    protected function redirect(string $path): never {
        header('Location: ' . BASE_URL . $path);
        exit;
    }

    protected function flash(string $message, string $type = 'success'): void {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    }

    protected function requireLogin(): void {
        if (empty($_SESSION['user'])) {
            $this->flash('Silakan masuk terlebih dahulu untuk membuat atau mengelola laporan (mencegah laporan palsu).', 'warning');
            $this->redirect('/login');
        }
    }

    protected function requireRole(array $roles): void {
        $this->requireLogin();
        if (!in_array($_SESSION['user']['role'], $roles, true)) {
            http_response_code(403);
            $this->view('errors/403');
            exit;
        }
    }

    public static function maskName(?string $name): string {
        $name = trim((string)$name);
        if ($name === '') {
            return '-';
        }
        $words = preg_split('/\s+/', $name) ?: [$name];
        $masked = [];
        foreach ($words as $w) {
            $len = mb_strlen($w, 'UTF-8');
            if ($len <= 1) {
                $masked[] = '*';
            } elseif ($len <= 3) {
                $masked[] = mb_substr($w, 0, 1, 'UTF-8') . str_repeat('*', $len - 1);
            } else {
                $visible = $len >= 6 ? 3 : 2;
                $masked[] = mb_substr($w, 0, $visible, 'UTF-8') . str_repeat('*', $len - $visible);
            }
        }
        return implode(' ', $masked);
    }
}
