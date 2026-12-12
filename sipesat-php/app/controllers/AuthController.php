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
        if ((int)($user['is_active'] ?? 1) !== 1) {
            $this->flash('Akun Anda sedang dinonaktifkan oleh Admin DLH Kota.', 'error');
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

    public function register(): void {
        if (!empty($_SESSION['user'])) {
            $this->redirect('/');
        }
        $old = $_SESSION['old_reg'] ?? [];
        unset($_SESSION['old_reg']);
        $this->view('auth/register', ['title' => 'Daftar Akun Masyarakat', 'old' => $old]);
    }

    public function storeRegister(): void {
        $name = trim($_POST['name'] ?? '');
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $pass = $_POST['password'] ?? '';
        $pass2 = $_POST['password_confirm'] ?? '';

        $errors = [];
        if ($name === '') $errors[] = 'Nama lengkap';
        if (!$email) $errors[] = 'Email valid';
        if (strlen($pass) < 6) $errors[] = 'Kata sandi minimal 6 karakter';
        if ($pass !== $pass2) $errors[] = 'Konfirmasi kata sandi harus sama';

        $userModel = new User();
        if ($email && $userModel->findByEmail($email)) {
            $errors[] = 'Email sudah terdaftar';
        }

        if ($errors) {
            $_SESSION['old_reg'] = ['name' => $name, 'email' => $_POST['email'] ?? ''];
            $this->flash('Pendaftaran gagal: ' . implode(', ', $errors) . '.', 'error');
            $this->redirect('/register');
        }

        $id = $userModel->createCitizen($name, $email, $pass);
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'role' => 'masyarakat',
        ];
        $this->flash('Akun berhasil dibuat! Anda sekarang dapat membuat laporan sampah.', 'success');
        $this->redirect('/laporan/tambah');
    }

    public function logout(): void {
        session_destroy();
        header('Location: ' . BASE_URL . '/');
        exit;
    }
}
