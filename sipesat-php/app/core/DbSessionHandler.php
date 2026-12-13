<?php
class DbSessionHandler implements SessionHandlerInterface {
    private PDO $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    public function open(string $path, string $name): bool {
        return true;
    }

    public function close(): bool {
        return true;
    }

    public function read(string $id): string|false {
        $s = $this->db->prepare('SELECT data FROM app_sessions WHERE id = ?');
        $s->execute([$id]);
        $row = $s->fetchColumn();
        return $row !== false ? (string)$row : '';
    }

    public function write(string $id, string $data): bool {
        $now = time();
        if (Database::isPgsql()) {
            $s = $this->db->prepare(
                'INSERT INTO app_sessions(id, data, updated_at) VALUES(?, ?, ?)
                 ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, updated_at = EXCLUDED.updated_at'
            );
        } else {
            $s = $this->db->prepare(
                'INSERT OR REPLACE INTO app_sessions(id, data, updated_at) VALUES(?, ?, ?)'
            );
        }
        return $s->execute([$id, $data, $now]);
    }

    public function destroy(string $id): bool {
        $s = $this->db->prepare('DELETE FROM app_sessions WHERE id = ?');
        return $s->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false {
        $cutoff = time() - $max_lifetime;
        $s = $this->db->prepare('DELETE FROM app_sessions WHERE updated_at < ?');
        $s->execute([$cutoff]);
        return $s->rowCount();
    }
}
