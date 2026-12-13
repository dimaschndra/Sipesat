<?php
class ReportController extends Controller {
    public function index(): void {
        $this->requireLogin();
        $user = $_SESSION['user'];
        $statusFilter = $_GET['status'] ?? null;
        $reports = (new Report())->all($user, $statusFilter);
        $this->view('reports/index', [
            'title' => $user['role'] === 'petugas' ? 'Tugas Lapangan Saya' : 'Data Laporan',
            'reports' => $reports,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(): void {
        $this->requireRole(['masyarakat']);
        $old = $_SESSION['old_report'] ?? [];
        unset($_SESSION['old_report']);
        $this->view('reports/create', [
            'title' => 'Buat Laporan',
            'categories' => (new Report())->categories(),
            'districts' => BANDAR_LAMPUNG_DISTRICTS,
            'old' => $old,
        ]);
    }

    public function store(): void {
        $this->requireRole(['masyarakat']);
        $title = trim($_POST['title'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $district = trim($_POST['district'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $latRaw = trim($_POST['latitude'] ?? '');
        $lngRaw = trim($_POST['longitude'] ?? '');

        $errors = [];
        if ($title === '') $errors[] = 'Judul laporan';
        if ($categoryId <= 0) $errors[] = 'Kategori sampah';
        if ($district === '' || !in_array($district, BANDAR_LAMPUNG_DISTRICTS, true)) $errors[] = 'Kecamatan di Bandar Lampung';
        if ($address === '') $errors[] = 'Alamat / lokasi';
        if ($desc === '') $errors[] = 'Deskripsi laporan';
        if ($latRaw === '' || $lngRaw === '' || !is_numeric($latRaw) || !is_numeric($lngRaw)) {
            $errors[] = 'Titik koordinat pada peta GIS';
        }
        if (empty($_FILES['photo']['name'])) {
            $errors[] = 'Foto kondisi sampah';
        }

        if ($errors) {
            $_SESSION['old_report'] = $_POST;
            $this->flash('Pengiriman ditahan. Kolom wajib belum lengkap: ' . implode(', ', $errors) . '.', 'error');
            $this->redirect('/laporan/tambah');
        }

        try {
            $photo = $this->upload('photo', true);
        } catch (RuntimeException $e) {
            $_SESSION['old_report'] = $_POST;
            $this->flash($e->getMessage(), 'error');
            $this->redirect('/laporan/tambah');
        }

        $m = new Report();
        $code = $m->generateTicketCode();
        $m->create([
            'code' => $code,
            'user_id' => $_SESSION['user']['id'],
            'category_id' => $categoryId,
            'title' => $title,
            'description' => $desc,
            'district' => $district,
            'address' => $address,
            'latitude' => (float)$latRaw,
            'longitude' => (float)$lngRaw,
            'photo' => $photo,
        ]);

        $this->flash("Laporan berhasil dibuat! Kode Laporan Anda: {$code} (Status: Menunggu Verifikasi).", 'success');
        $this->redirect('/');
    }

    public function track(): void {
        $code = trim($_GET['code'] ?? '');
        $report = null;
        $history = [];
        if ($code !== '') {
            $m = new Report();
            $report = $m->findByCode($code);
            if ($report) {
                $history = $m->updates((int)$report['id']);
            }
        }
        $this->view('reports/track', [
            'title' => 'Cek Status Laporan',
            'code' => $code,
            'report' => $report,
            'history' => $history,
        ]);
    }

    public function show(): void {
        $this->requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        $m = new Report();
        $r = $m->find($id);
        $user = $_SESSION['user'];

        if (
            !$r ||
            ($user['role'] === 'masyarakat' && (int)$r['user_id'] !== (int)$user['id']) ||
            ($user['role'] === 'petugas' && (int)$r['assigned_to'] !== (int)$user['id'])
        ) {
            http_response_code(404);
            require __DIR__ . '/../views/errors/404.php';
            return;
        }

        $this->view('reports/show', [
            'title' => 'Detail Laporan',
            'report' => $r,
            'history' => $m->updates($id),
            'officers' => (new User())->fieldUsers('petugas'),
        ]);
    }

    public function verify(): void {
        $this->requireRole(['admin']);
        $m = new Report();
        $id = (int)($_POST['id'] ?? 0);
        $report = $m->find($id);
        if (!$report || $report['status'] !== 'Menunggu Verifikasi') {
            $this->flash('Laporan tidak ditemukan atau sudah diverifikasi.', 'error');
            $this->redirect('/laporan');
        }

        $decision = $_POST['decision'] ?? '';
        $note = trim($_POST['note'] ?? '');

        if ($decision === 'reject') {
            if ($note === '') {
                $this->flash('Alasan penolakan wajib diisi saat menolak laporan.', 'error');
                $this->redirect('/laporan/detail?id=' . $id);
            }
            $m->reject($id, (int)$_SESSION['user']['id'], $note);
            $this->flash('Laporan ditolak. Status berubah menjadi Ditolak.', 'success');
            $this->redirect('/laporan/detail?id=' . $id);
        }

        if ($decision === 'approve') {
            $officerId = (int)($_POST['officer_id'] ?? 0);
            if ($officerId <= 0) {
                $this->flash('Pilih Petugas Lapangan / Armada yang ditugaskan sebelum menyetujui laporan.', 'error');
                $this->redirect('/laporan/detail?id=' . $id);
            }
            $m->approveAndAssign($id, $officerId, (int)$_SESSION['user']['id'], $note);
            $this->flash('Laporan disetujui & petugas ditugaskan. Status: Diproses / Petugas Ditugaskan.', 'success');
            $this->redirect('/laporan/detail?id=' . $id);
        }

        $this->flash('Aksi verifikasi tidak valid.', 'error');
        $this->redirect('/laporan/detail?id=' . $id);
    }

    public function progress(): void {
        $this->requireRole(['petugas']);
        $id = (int)($_POST['id'] ?? 0);
        $m = new Report();
        $report = $m->find($id);

        if (!$report || (int)$report['assigned_to'] !== (int)$_SESSION['user']['id'] || $report['status'] !== 'Diproses / Petugas Ditugaskan') {
            $this->flash('Tugas tidak ditemukan atau tidak sedang dalam status Diproses / Petugas Ditugaskan.', 'error');
            $this->redirect('/laporan');
        }

        $volumeRaw = trim($_POST['handled_volume'] ?? '');
        $unit = $_POST['handled_unit'] ?? 'kg';
        $note = trim($_POST['note'] ?? '');

        if ($volumeRaw === '' || !is_numeric($volumeRaw) || (float)$volumeRaw <= 0) {
            $this->flash('Perkiraan volume sampah yang diangkut wajib diisi (> 0).', 'error');
            $this->redirect('/laporan/detail?id=' . $id);
        }
        if (!in_array($unit, ['kg', 'ton'], true)) {
            $unit = 'kg';
        }
        if (empty($_FILES['photo']['name'])) {
            $this->flash('Foto bukti setelah dibersihkan wajib diunggah.', 'error');
            $this->redirect('/laporan/detail?id=' . $id);
        }

        try {
            $photo = $this->upload('photo', true);
        } catch (RuntimeException $e) {
            $this->flash($e->getMessage(), 'error');
            $this->redirect('/laporan/detail?id=' . $id);
        }

        $m->completeByOfficer($id, (int)$_SESSION['user']['id'], (float)$volumeRaw, $unit, $photo, $note);
        $this->flash('Laporan ditandai Selesai! Waktu penyelesaian dicatat dan marker GIS publik diperbarui menjadi hijau.', 'success');
        $this->redirect('/laporan/detail?id=' . $id);
    }

    public function serveUpload(): void {
        $file = basename($_GET['file'] ?? '');
        if ($file === '') {
            http_response_code(404);
            exit('File not found');
        }
        $path = UPLOAD_PATH . $file;
        if (is_file($path)) {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . filesize($path));
            readfile($path);
            exit;
        }
        $db = Database::connect();
        $s = $db->prepare('SELECT mime, data FROM media_files WHERE filename = ?');
        $s->execute([$file]);
        $row = $s->fetch();
        if (!$row) {
            http_response_code(404);
            exit('File not found');
        }
        $bin = base64_decode($row['data'], true);
        if ($bin === false) {
            http_response_code(404);
            exit('File not found');
        }
        header('Content-Type: ' . $row['mime']);
        header('Content-Length: ' . strlen($bin));
        echo $bin;
        exit;
    }

    private function upload(string $field, bool $required = false): ?string {
        if (empty($_FILES[$field]['name'])) {
            if ($required) {
                throw new RuntimeException('Foto wajib diunggah.');
            }
            return null;
        }
        $f = $_FILES[$field];
        if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > MAX_UPLOAD_SIZE) {
            throw new RuntimeException('File gagal diunggah atau melebihi batas 3 MB.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
        if (!$ext) {
            throw new RuntimeException('Format foto harus JPG, PNG, atau WEBP.');
        }
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        $raw = file_get_contents($f['tmp_name']);
        if ($raw === false) {
            throw new RuntimeException('Gagal membaca file yang diunggah.');
        }
        $db = Database::connect();
        $ins = $db->prepare('INSERT INTO media_files(filename, mime, data) VALUES(?, ?, ?)');
        $ins->execute([$name, $mime, base64_encode($raw)]);
        if (!is_dir(UPLOAD_PATH)) {
            @mkdir(UPLOAD_PATH, 0775, true);
        }
        if (is_dir(UPLOAD_PATH) && is_writable(UPLOAD_PATH)) {
            @file_put_contents(UPLOAD_PATH . $name, $raw);
        }
        return $name;
    }
}
