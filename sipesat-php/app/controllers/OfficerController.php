<?php
class OfficerController extends Controller {
    public function index(): void {
        $this->requireRole(['admin']);
        $userModel = new User();
        $statusFilter = $_GET['status'] ?? null;
        if (!in_array($statusFilter, ['active', 'inactive'], true)) {
            $statusFilter = null;
        }
        $editId = (int)($_GET['edit'] ?? 0);
        $editOfficer = null;
        if ($editId > 0) {
            $candidate = $userModel->findById($editId);
            if ($candidate && $candidate['role'] === 'petugas') {
                $editOfficer = $candidate;
            }
        }

        $old = $_SESSION['old_officer'] ?? [];
        unset($_SESSION['old_officer']);

        $this->view('officers/index', [
            'title' => 'Kelola Petugas & Armada',
            'officers' => $userModel->allOfficers($statusFilter),
            'officerStats' => $userModel->officerStats(),
            'statusFilter' => $statusFilter,
            'editOfficer' => $editOfficer,
            'old' => $old,
        ]);
    }

    public function store(): void {
        $this->requireRole(['admin']);
        $name = trim($_POST['name'] ?? '');
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';
        $phone = trim($_POST['phone'] ?? '');
        $vehicle = trim($_POST['vehicle_info'] ?? '');

        $errors = [];
        if ($name === '') $errors[] = 'Nama Petugas / Armada';
        if (!$email) $errors[] = 'Email valid';
        if (strlen($password) < 6) $errors[] = 'Kata sandi minimal 6 karakter';

        $userModel = new User();
        if ($email && $userModel->findByEmail($email)) {
            $errors[] = 'Email sudah terdaftar';
        }

        if ($errors) {
            $_SESSION['old_officer'] = $_POST;
            $this->flash('Gagal menambah petugas/armada: ' . implode(', ', $errors) . '.', 'error');
            $this->redirect('/petugas');
        }

        $userModel->createOfficer([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'phone' => $phone,
            'vehicle_info' => $vehicle,
        ]);

        $this->flash("Petugas / Armada '{$name}' berhasil ditambahkan dan berstatus Aktif.", 'success');
        $this->redirect('/petugas');
    }

    public function update(): void {
        $this->requireRole(['admin']);
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $phone = trim($_POST['phone'] ?? '');
        $vehicle = trim($_POST['vehicle_info'] ?? '');
        $password = $_POST['password'] ?? '';

        $userModel = new User();
        $officer = $userModel->findById($id);
        if (!$officer || $officer['role'] !== 'petugas') {
            $this->flash('Data petugas tidak ditemukan.', 'error');
            $this->redirect('/petugas');
        }

        $existing = $email ? $userModel->findByEmail($email) : null;
        if ($name === '' || !$email || ($existing && (int)$existing['id'] !== $id)) {
            $this->flash('Nama dan email unik yang valid wajib diisi.', 'error');
            $this->redirect('/petugas?edit=' . $id);
        }

        if ($password !== '' && strlen($password) < 6) {
            $this->flash('Kata sandi baru minimal 6 karakter.', 'error');
            $this->redirect('/petugas?edit=' . $id);
        }

        $userModel->updateOfficer($id, [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'vehicle_info' => $vehicle,
            'password' => $password,
        ]);

        $this->flash("Data petugas/armada '{$name}' berhasil diperbarui.", 'success');
        $this->redirect('/petugas');
    }

    public function toggle(): void {
        $this->requireRole(['admin']);
        $id = (int)($_POST['id'] ?? 0);
        $userModel = new User();
        $officer = $userModel->findById($id);
        if (!$officer || $officer['role'] !== 'petugas') {
            $this->flash('Data petugas tidak ditemukan.', 'error');
            $this->redirect('/petugas');
        }

        $newState = ((int)($officer['is_active'] ?? 1)) === 1 ? 0 : 1;
        $userModel->toggleActive($id, $newState);

        $statusText = $newState === 1 ? 'diaktifkan kembali (Aktif)' : 'dinonaktifkan (Nonaktif)';
        $this->flash("Petugas / Armada '{$officer['name']}' berhasil {$statusText}.", 'success');
        $this->redirect('/petugas');
    }
}
