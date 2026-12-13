<?php
class Report {
    private PDO $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    public function categories(): array {
        return $this->db->query('SELECT * FROM categories ORDER BY name')->fetchAll();
    }

    public function generateTicketCode(): string {
        $year = date('Y');
        $prefix = "TKT-{$year}-";
        $s = $this->db->prepare("SELECT code FROM reports WHERE code LIKE ? ORDER BY id DESC LIMIT 1");
        $s->execute([$prefix . '%']);
        $last = $s->fetchColumn();
        $nextNum = 1;
        if ($last && preg_match('/^TKT-\d{4}-(\d+)$/', $last, $m)) {
            $nextNum = ((int)$m[1]) + 1;
        } else {
            $nextNum = ((int)$this->db->query('SELECT COALESCE(MAX(id), 0) FROM reports')->fetchColumn()) + 1;
        }
        do {
            $code = $prefix . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
            $chk = $this->db->prepare('SELECT COUNT(*) FROM reports WHERE code = ?');
            $chk->execute([$code]);
            $exists = (int)$chk->fetchColumn() > 0;
            $nextNum++;
        } while ($exists);
        return $code;
    }

    public function all(array $user, ?string $statusFilter = null): array {
        $sql = "SELECT r.*, c.name AS category, u.name AS reporter, p.name AS officer
                FROM reports r
                JOIN categories c ON c.id = r.category_id
                JOIN users u ON u.id = r.user_id
                LEFT JOIN users p ON p.id = r.assigned_to";
        $where = [];
        $params = [];

        if ($user['role'] === 'masyarakat') {
            $where[] = 'r.user_id = ?';
            $params[] = (int)$user['id'];
        } elseif ($user['role'] === 'petugas') {
            $where[] = 'r.assigned_to = ?';
            $params[] = (int)$user['id'];
            $where[] = "r.status = 'Diproses / Petugas Ditugaskan'";
        }

        if ($statusFilter !== null && $statusFilter !== '' && $user['role'] !== 'petugas') {
            $where[] = 'r.status = ?';
            $params[] = $statusFilter;
        }

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY r.created_at DESC, r.id DESC';

        $s = $this->db->prepare($sql);
        $s->execute($params);
        return $s->fetchAll();
    }

    public function allForMap(): array {
        $sql = "SELECT r.id, r.code, r.title, r.district, r.address, r.latitude, r.longitude, r.status, r.completed_at, r.created_at, c.name AS category, p.name AS officer
                FROM reports r
                JOIN categories c ON c.id = r.category_id
                LEFT JOIN users p ON p.id = r.assigned_to
                ORDER BY r.created_at DESC";
        $rows = $this->db->query($sql)->fetchAll();
        foreach ($rows as &$row) {
            if ($row['latitude'] === null || $row['longitude'] === null || $row['latitude'] === '' || $row['longitude'] === '') {
                $row['latitude'] = -5.3971;
                $row['longitude'] = 105.2668;
                $row['is_approx_coord'] = true;
            }
        }
        return $rows;
    }

    public function find(int $id): ?array {
        $s = $this->db->prepare(
            "SELECT r.*, c.name AS category, u.name AS reporter, p.name AS officer
             FROM reports r
             JOIN categories c ON c.id = r.category_id
             JOIN users u ON u.id = r.user_id
             LEFT JOIN users p ON p.id = r.assigned_to
             WHERE r.id = ?"
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findByCode(string $code): ?array {
        $s = $this->db->prepare(
            "SELECT r.*, c.name AS category, u.name AS reporter, p.name AS officer
             FROM reports r
             JOIN categories c ON c.id = r.category_id
             JOIN users u ON u.id = r.user_id
             LEFT JOIN users p ON p.id = r.assigned_to
             WHERE UPPER(TRIM(r.code)) = UPPER(TRIM(?))"
        );
        $s->execute([$code]);
        return $s->fetch() ?: null;
    }

    public function create(array $d): int {
        $s = $this->db->prepare(
            "INSERT INTO reports(code, user_id, category_id, title, description, district, address, latitude, longitude, photo, status)
             VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu Verifikasi')"
        );
        $s->execute([
            $d['code'],
            $d['user_id'],
            $d['category_id'],
            $d['title'],
            $d['description'],
            $d['district'],
            $d['address'],
            $d['latitude'],
            $d['longitude'],
            $d['photo'],
        ]);
        $id = Database::lastInsertId('reports');
        $this->history($id, $d['user_id'], 'Menunggu Verifikasi', 'Laporan dikirim oleh masyarakat (Kec. ' . $d['district'] . ')');
        return $id;
    }

    public function reject(int $id, int $adminId, string $reason): void {
        $s = $this->db->prepare("UPDATE reports SET status = 'Ditolak', admin_note = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $s->execute([$reason, $id]);
        $this->history($id, $adminId, 'Ditolak', 'Ditolak: ' . $reason);
    }

    public function approveAndAssign(int $id, int $officerId, int $adminId, ?string $note = null): void {
        $uStmt = $this->db->prepare('SELECT name FROM users WHERE id = ? AND role = ?');
        $uStmt->execute([$officerId, 'petugas']);
        $officerName = $uStmt->fetchColumn() ?: 'Petugas Lapangan';

        $s = $this->db->prepare(
            "UPDATE reports
             SET assigned_to = ?, status = 'Diproses / Petugas Ditugaskan', admin_note = COALESCE(NULLIF(?, ''), admin_note), updated_at = CURRENT_TIMESTAMP
             WHERE id = ?"
        );
        $s->execute([$officerId, $note ?? '', $id]);

        $msg = 'Disetujui Admin DLH & ditugaskan ke ' . $officerName;
        if ($note) {
            $msg .= ' — ' . $note;
        }
        $this->history($id, $adminId, 'Diproses / Petugas Ditugaskan', $msg);
    }

    public function completeByOfficer(int $id, int $officerId, float $volume, string $unit, string $photo, ?string $note = null): void {
        $s = $this->db->prepare(
            "UPDATE reports
             SET status = 'Selesai',
                 handled_volume = ?,
                 handled_unit = ?,
                 completion_photo = ?,
                 completed_at = CURRENT_TIMESTAMP,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ?"
        );
        $s->execute([$volume, $unit, $photo, $id]);

        $msg = "Penanganan selesai. Perkiraan volume diangkut: {$volume} {$unit}";
        if ($note) {
            $msg .= ' — ' . $note;
        }
        $this->history($id, $officerId, 'Selesai', $msg, $photo);
    }

    public function history(int $id, int $userId, string $status, ?string $note, ?string $photo = null): void {
        $s = $this->db->prepare('INSERT INTO progress_updates(report_id, user_id, status, note, photo) VALUES(?,?,?,?,?)');
        $s->execute([$id, $userId, $status, $note, $photo]);
    }

    public function updates(int $id): array {
        $s = $this->db->prepare(
            'SELECT h.*, u.name, u.role
             FROM progress_updates h
             JOIN users u ON u.id = h.user_id
             WHERE h.report_id = ?
             ORDER BY h.created_at DESC, h.id DESC'
        );
        $s->execute([$id]);
        return $s->fetchAll();
    }

    public function stats(?array $user = null): array {
        $statuses = ['Menunggu Verifikasi', 'Diproses / Petugas Ditugaskan', 'Selesai', 'Ditolak'];
        $where = '';
        $params = [];
        if ($user && $user['role'] === 'masyarakat') {
            $where = ' WHERE user_id = ?';
            $params = [(int)$user['id']];
        } elseif ($user && $user['role'] === 'petugas') {
            $where = ' WHERE assigned_to = ?';
            $params = [(int)$user['id']];
        }

        $s = $this->db->prepare("SELECT COUNT(*) FROM reports{$where}");
        $s->execute($params);
        $out = ['total' => (int)$s->fetchColumn()];

        foreach ($statuses as $st) {
            $stWhere = $where ? "{$where} AND status = ?" : " WHERE status = ?";
            $stStmt = $this->db->prepare("SELECT COUNT(*) FROM reports{$stWhere}");
            $stStmt->execute(array_merge($params, [$st]));
            $out[$st] = (int)$stStmt->fetchColumn();
        }
        return $out;
    }
}
