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
        $s = $this->db->prepare('SELECT * FROM users WHERE role = ? ORDER BY id ASC LIMIT 1');
        $s->execute([$role]);
        return $s->fetch() ?: null;
    }

    public function fieldUsers(string $role): array {
        $s = $this->db->prepare('SELECT id, name, email FROM users WHERE role = ? ORDER BY name');
        $s->execute([$role]);
        return $s->fetchAll();
    }
}
