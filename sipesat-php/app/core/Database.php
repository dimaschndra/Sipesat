<?php
class Database {
    private static ?PDO $pdo = null;

    public static function connect(): PDO {
        if (!self::$pdo) {
            $dir = dirname(DB_PATH);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            self::$pdo = new PDO('sqlite:' . DB_PATH, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
            self::migrate(self::$pdo);
        }
        return self::$pdo;
    }

    private static function migrate(PDO $db): void {
        $db->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                role TEXT NOT NULL CHECK(role IN ('admin','petugas','masyarakat')),
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE
            );
            CREATE TABLE IF NOT EXISTS reports (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                code TEXT NOT NULL UNIQUE,
                user_id INTEGER NOT NULL,
                category_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                description TEXT NOT NULL,
                district TEXT,
                address TEXT NOT NULL,
                latitude REAL,
                longitude REAL,
                photo TEXT,
                status TEXT NOT NULL DEFAULT 'Menunggu Verifikasi',
                assigned_to INTEGER,
                admin_note TEXT,
                handled_volume REAL,
                handled_unit TEXT,
                completion_photo TEXT,
                completed_at TEXT,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(user_id) REFERENCES users(id),
                FOREIGN KEY(category_id) REFERENCES categories(id),
                FOREIGN KEY(assigned_to) REFERENCES users(id)
            );
            CREATE TABLE IF NOT EXISTS progress_updates (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                report_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                status TEXT NOT NULL,
                note TEXT,
                photo TEXT,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(report_id) REFERENCES reports(id) ON DELETE CASCADE,
                FOREIGN KEY(user_id) REFERENCES users(id)
            );
            CREATE TABLE IF NOT EXISTS waste_generations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                report_date TEXT NOT NULL,
                district TEXT NOT NULL,
                source TEXT NOT NULL,
                generation_ton REAL NOT NULL,
                handled_ton REAL NOT NULL,
                indicator_note TEXT,
                created_by INTEGER NOT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(created_by) REFERENCES users(id)
            );
        ");

        // Ensure new columns exist on older SQLite databases
        $cols = array_column($db->query('PRAGMA table_info(reports)')->fetchAll(), 'name');
        $alterCols = [
            'district' => 'TEXT',
            'handled_volume' => 'REAL',
            'handled_unit' => 'TEXT',
            'completion_photo' => 'TEXT',
            'completed_at' => 'TEXT',
        ];
        foreach ($alterCols as $col => $type) {
            if (!in_array($col, $cols, true)) {
                $db->exec("ALTER TABLE reports ADD COLUMN {$col} {$type}");
            }
        }

        if ((int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
            $s = $db->prepare('INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)');
            $seedUsers = [
                ['Admin DLH Kota', 'admin@sipesat.test', 'password', 'admin'],
                ['Armada 01 - Budi Santoso', 'petugas@sipesat.test', 'password', 'petugas'],
                ['Armada 02 - Andi Wijaya', 'petugas2@sipesat.test', 'password', 'petugas'],
                ['Nadia Masyarakat', 'warga@sipesat.test', 'password', 'masyarakat'],
            ];
            foreach ($seedUsers as $u) {
                $s->execute([$u[0], $u[1], password_hash($u[2], PASSWORD_DEFAULT), $u[3]]);
            }
        } else {
            // Ensure second petugas exists for realistic assignment
            $exists = $db->prepare('SELECT id FROM users WHERE email=?');
            $exists->execute(['petugas2@sipesat.test']);
            if (!$exists->fetch()) {
                $s = $db->prepare('INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)');
                $s->execute(['Armada 02 - Andi Wijaya', 'petugas2@sipesat.test', password_hash('password', PASSWORD_DEFAULT), 'petugas']);
            }
        }

        if ((int)$db->query('SELECT COUNT(*) FROM categories')->fetchColumn() === 0) {
            $s = $db->prepare('INSERT INTO categories(name) VALUES(?)');
            foreach (['Sampah Rumah Tangga', 'Sampah Plastik', 'Sampah Organik', 'Sampah Menumpuk', 'Limbah Lainnya'] as $c) {
                $s->execute([$c]);
            }
        }

        if ((int)$db->query('SELECT COUNT(*) FROM waste_generations')->fetchColumn() === 0) {
            $adminId = (int)($db->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetchColumn() ?: 1);
            $s = $db->prepare('INSERT INTO waste_generations(report_date,district,source,generation_ton,handled_ton,indicator_note,created_by) VALUES(?,?,?,?,?,?,?)');
            $today = date('Y-m-d');
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            $seedWaste = [
                [$today, 'Kedaton', 'Rumah Tangga', 42.5, 38.0, 'Pengangkutan rutin pagi & sore', $adminId],
                [$today, 'Sukarame', 'Pasar Tradisional', 28.0, 25.5, 'Armada 01 & 02 dikerahkan', $adminId],
                [$today, 'Tanjung Karang Pusat', 'Komersial / Pertokoan', 35.2, 33.8, 'Normal sesuai jadwal', $adminId],
                [$yesterday, 'Panjang', 'Kawasan Industri', 31.0, 29.0, 'Pengangkutan kontainer harian', $adminId],
                [$yesterday, 'Way Halim', 'Rumah Tangga', 26.4, 24.1, 'Normal sesuai jadwal', $adminId],
            ];
            foreach ($seedWaste as $w) {
                $s->execute($w);
            }
        }
    }
}
