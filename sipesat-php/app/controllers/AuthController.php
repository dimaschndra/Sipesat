<?php
class AuthController extends Controller {
    public function login(): void {
        if (!empty($_SESSION['user'])) {
            $this->redirect('/');
        }
        $this->view('auth/login', ['title' => 'Masuk']);
    }

    public function authenticate(): void {
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $pass = $_POST['password'] ?? '';
        $user = $email ? (new User())->findByEmail($email) : null;
        if (!$user || !password_verify($pass, $user['password'])) {
            $this->flash('Email atau kata sandi tidak sesuai.', 'error');
            $this->redirect('/login');
        }
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        $this->redirect('/');
    }

    public function switchRole(): void {
        $role = $_POST['role'] ?? $_GET['role'] ?? 'masyarakat';
        $userId = (int)($_POST['user_id'] ?? $_GET['user_id'] ?? 0);
        $userModel = new User();

        $user = null;
        if ($userId > 0) {
            $candidate = $userModel->findById($userId);
            if ($candidate && $candidate['role'] === $role) {
                $user = $candidate;
            }
        }
        if (!$user && in_array($role, ['masyarakat', 'admin', 'petugas'], true)) {
            $user = $userModel->findFirstByRole($role);
        }

        if ($user) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];
            $labels = [
                'masyarakat' => 'Masyarakat / Publik',
                'admin' => 'Admin DLH Kota',
                'petugas' => 'Petugas Lapangan (' . $user['name'] . ')',
            ];
            $this->flash('Peran aktif diubah ke: ' . ($labels[$user['role']] ?? $user['role']), 'success');
        }

        $this->redirect('/');
    }

    public function logout(): void {
        session_destroy();
        header('Location: ' . BASE_URL . '/login');
        exit;
    }
}
