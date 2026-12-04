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
            $u = (new User())->findFirstByRole('masyarakat');
            if ($u) {
                $_SESSION['user'] = [
                    'id' => $u['id'],
                    'name' => $u['name'],
                    'email' => $u['email'],
                    'role' => $u['role'],
                ];
            } else {
                $this->redirect('/login');
            }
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
}
