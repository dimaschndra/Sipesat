<?php
class User {
    private PDO $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    public function findByEmail(string $email): ?array {
        $s = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $s->execute([$email]);
        return $s->fetch() ?: null;
    }

    public function findById(int $id): ?array {
        $s = $this->db->prepare('SELECT * FROM users WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findFirstByRole(string $role): ?array {
        $sql = 'SELECT * FROM users WHERE role = ?';
        if ($role === 'petugas') {
            $sql .= ' AND COALESCE(is_active, 1) = 1';
        }
        $sql .= ' ORDER BY id ASC LIMIT 1';
        $s = $this->db->prepare($sql);
        $s->execute([$role]);
        return $s->fetch() ?: null;
    }

    public function fieldUsers(string $role): array {
        $sql = 'SELECT id, name, email, phone, vehicle_info, COALESCE(is_active, 1) AS is_active FROM users WHERE role = ?';
        if ($role === 'petugas') {
            $sql .= ' AND COALESCE(is_active, 1) = 1';
        }
        $sql .= ' ORDER BY name';
        $s = $this->db->prepare($sql);
        $s->execute([$role]);
        return $s->fetchAll();
    }

    public function allOfficers(?string $statusFilter = null): array {
        $sql = "SELECT u.id, u.name, u.email, u.phone, u.vehicle_info, COALESCE(u.is_active, 1) AS is_active, u.created_at,
                       (SELECT COUNT(*) FROM reports r WHERE r.assigned_to = u.id AND r.status = 'Diproses / Petugas Ditugaskan') AS active_tasks,
                       (SELECT COUNT(*) FROM reports r WHERE r.assigned_to = u.id AND r.status = 'Selesai') AS completed_tasks
                FROM users u
                WHERE u.role = 'petugas'";
        if ($statusFilter === 'active') {
            $sql .= ' AND COALESCE(u.is_active, 1) = 1';
        } elseif ($statusFilter === 'inactive') {
            $sql .= ' AND COALESCE(u.is_active, 1) = 0';
        }
        $sql .= ' ORDER BY COALESCE(u.is_active, 1) DESC, u.name ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function officerStats(): array {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN COALESCE(is_active, 1) = 1 THEN 1 ELSE 0 END) AS active,
                    SUM(CASE WHEN COALESCE(is_active, 1) = 0 THEN 1 ELSE 0 END) AS inactive
             FROM users WHERE role = 'petugas'"
        )->fetch();
        return [
            'total' => (int)($row['total'] ?? 0),
            'active' => (int)($row['active'] ?? 0),
            'inactive' => (int)($row['inactive'] ?? 0),
        ];
    }

    public function createOfficer(array $d): int {
        $s = $this->db->prepare(
            "INSERT INTO users(name, email, password, role, is_active, phone, vehicle_info)
             VALUES(?, ?, ?, 'petugas', 1, ?, ?)"
        );
        $s->execute([
            $d['name'],
            $d['email'],
            password_hash($d['password'], PASSWORD_DEFAULT),
            $d['phone'] ?? '',
            $d['vehicle_info'] ?? '',
        ]);
        return Database::lastInsertId('users');
    }

    public function updateOfficer(int $id, array $d): void {
        if (!empty($d['password'])) {
            $s = $this->db->prepare(
                "UPDATE users SET name = ?, email = ?, phone = ?, vehicle_info = ?, password = ? WHERE id = ? AND role = 'petugas'"
            );
            $s->execute([
                $d['name'],
                $d['email'],
                $d['phone'] ?? '',
                $d['vehicle_info'] ?? '',
                password_hash($d['password'], PASSWORD_DEFAULT),
                $id,
            ]);
        } else {
            $s = $this->db->prepare(
                "UPDATE users SET name = ?, email = ?, phone = ?, vehicle_info = ? WHERE id = ? AND role = 'petugas'"
            );
            $s->execute([
                $d['name'],
                $d['email'],
                $d['phone'] ?? '',
                $d['vehicle_info'] ?? '',
                $id,
            ]);
        }
    }

    public function toggleActive(int $id, int $isActive): void {
        $s = $this->db->prepare("UPDATE users SET is_active = ? WHERE id = ? AND role = 'petugas'");
        $s->execute([$isActive ? 1 : 0, $id]);
    }

    public function createCitizen(string $name, string $email, string $password): int {
        $s = $this->db->prepare(
            "INSERT INTO users(name, email, password, role, is_active) VALUES(?, ?, ?, 'masyarakat', 1)"
        );
        $s->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        return Database::lastInsertId('users');
    }
}
