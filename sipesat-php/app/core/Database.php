<?php
class Database {
    private static ?PDO $pdo = null;
    private static string $driver = 'sqlite';

    public static function isPgsql(): bool {
        return self::$driver === 'pgsql';
    }

    public static function lastInsertId(string $table): int {
        $db = self::connect();
        if (self::isPgsql()) {
            return (int)$db->lastInsertId($table . '_id_seq');
        }
        return (int)$db->lastInsertId();
    }

    public static function connect(): PDO {
        if (!self::$pdo) {
            $pgUrl = getenv('DATABASE_URL') ?: getenv('POSTGRES_URL') ?: ($_ENV['DATABASE_URL'] ?? $_ENV['POSTGRES_URL'] ?? '');
            if ($pgUrl !== '') {
                self::$driver = 'pgsql';
                $parts = parse_url($pgUrl);
                $host = $parts['host'] ?? 'localhost';
                $port = $parts['port'] ?? 5432;
                $dbname = ltrim($parts['path'] ?? '/neondb', '/');
                $user = urldecode($parts['user'] ?? '');
                $pass = urldecode($parts['pass'] ?? '');
                parse_str($parts['query'] ?? '', $query);
                $sslmode = $query['sslmode'] ?? 'require';
                $dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode={$sslmode}";
                self::$pdo = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                self::migratePgsql(self::$pdo);
            } else {
                self::$driver = 'sqlite';
                $dir = dirname(DB_PATH);
                if (!is_dir($dir)) {
                    mkdir($dir, 0775, true);
                }
                self::$pdo = new PDO('sqlite:' . DB_PATH, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                self::$pdo->exec('PRAGMA foreign_keys = ON');
                self::migrateSqlite(self::$pdo);
            }
        }
        return self::$pdo;
    }

    private static function migratePgsql(PDO $db): void {
        $db->exec("
            CREATE TABLE IF NOT EXISTS users (
                id SERIAL PRIMARY KEY,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                role TEXT NOT NULL CHECK(role IN ('admin','petugas','masyarakat')),
                is_active INTEGER NOT NULL DEFAULT 1,
                phone TEXT,
                vehicle_info TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS categories (
                id SERIAL PRIMARY KEY,
                name TEXT NOT NULL UNIQUE
            );
            CREATE TABLE IF NOT EXISTS reports (
                id SERIAL PRIMARY KEY,
                code TEXT NOT NULL UNIQUE,
                user_id INTEGER NOT NULL REFERENCES users(id),
                category_id INTEGER NOT NULL REFERENCES categories(id),
                title TEXT NOT NULL,
                description TEXT NOT NULL,
                district TEXT,
                address TEXT NOT NULL,
                latitude DOUBLE PRECISION,
                longitude DOUBLE PRECISION,
                photo TEXT,
                status TEXT NOT NULL DEFAULT 'Menunggu Verifikasi',
                assigned_to INTEGER REFERENCES users(id),
                admin_note TEXT,
                handled_volume DOUBLE PRECISION,
                handled_unit TEXT,
                completion_photo TEXT,
                completed_at TIMESTAMP,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS progress_updates (
                id SERIAL PRIMARY KEY,
                report_id INTEGER NOT NULL REFERENCES reports(id) ON DELETE CASCADE,
                user_id INTEGER NOT NULL REFERENCES users(id),
                status TEXT NOT NULL,
                note TEXT,
                photo TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS waste_generations (
                id SERIAL PRIMARY KEY,
                report_date TEXT NOT NULL,
                district TEXT NOT NULL,
                source TEXT NOT NULL,
                generation_ton DOUBLE PRECISION NOT NULL,
                handled_ton DOUBLE PRECISION NOT NULL,
                indicator_note TEXT,
                created_by INTEGER NOT NULL REFERENCES users(id),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS app_sessions (
                id TEXT PRIMARY KEY,
                data TEXT NOT NULL,
                updated_at BIGINT NOT NULL
            );
            CREATE TABLE IF NOT EXISTS media_files (
                filename TEXT PRIMARY KEY,
                mime TEXT NOT NULL,
                data TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );
        ");

        self::seedUsers($db);
        self::seedCategories($db);
        self::seedReports($db);
        self::seedWasteGenerations($db);
    }

    private static function migrateSqlite(PDO $db): void {
        $db->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                role TEXT NOT NULL CHECK(role IN ('admin','petugas','masyarakat')),
                is_active INTEGER NOT NULL DEFAULT 1,
                phone TEXT,
                vehicle_info TEXT,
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
            CREATE TABLE IF NOT EXISTS app_sessions (
                id TEXT PRIMARY KEY,
                data TEXT NOT NULL,
                updated_at INTEGER NOT NULL
            );
            CREATE TABLE IF NOT EXISTS media_files (
                filename TEXT PRIMARY KEY,
                mime TEXT NOT NULL,
                data TEXT NOT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            );
        ");

        $userCols = array_column($db->query('PRAGMA table_info(users)')->fetchAll(), 'name');
        foreach (['is_active' => 'INTEGER NOT NULL DEFAULT 1', 'phone' => 'TEXT', 'vehicle_info' => 'TEXT'] as $col => $type) {
            if (!in_array($col, $userCols, true)) {
                $db->exec("ALTER TABLE users ADD COLUMN {$col} {$type}");
            }
        }

        $cols = array_column($db->query('PRAGMA table_info(reports)')->fetchAll(), 'name');
        foreach ([
            'district' => 'TEXT',
            'handled_volume' => 'REAL',
            'handled_unit' => 'TEXT',
            'completion_photo' => 'TEXT',
            'completed_at' => 'TEXT',
        ] as $col => $type) {
            if (!in_array($col, $cols, true)) {
                $db->exec("ALTER TABLE reports ADD COLUMN {$col} {$type}");
            }
        }

        self::seedUsers($db);
        self::seedCategories($db);
        self::seedReports($db);
        self::seedWasteGenerations($db);
    }

    private static function seedUsers(PDO $db): void {
        $users = [
            ['Admin DLH Kota', 'admin@sipesat.test', 'admin', 1, '0721-482190', null],
            ['Armada 01 - Budi Santoso', 'petugas@sipesat.test', 'petugas', 1, '0812-7241-0101', 'Truk Dump BE 8012 AA'],
            ['Armada 02 - Andi Wijaya', 'petugas2@sipesat.test', 'petugas', 1, '0813-6988-0202', 'Truk Compactor BE 8045 AB'],
            ['Armada 03 - Dedi Kurniawan', 'petugas3@sipesat.test', 'petugas', 1, '0821-8105-0303', 'Truk Arm Roll BE 8119 AC'],
            ['Nadia Putri', 'warga@sipesat.test', 'masyarakat', 1, '0852-6900-1122', null],
            ['Rizky Pratama', 'rizky.pratama@gmail.com', 'masyarakat', 1, '0812-7911-3344', null],
            ['Siti Rahmawati', 'siti.rahma@gmail.com', 'masyarakat', 1, '0853-7744-5566', null],
            ['Hendra Wijaya', 'hendra.w@gmail.com', 'masyarakat', 1, '0819-2938-4756', null],
        ];
        $chk = $db->prepare('SELECT id FROM users WHERE email = ?');
        $ins = $db->prepare('INSERT INTO users(name, email, password, role, is_active, phone, vehicle_info) VALUES(?, ?, ?, ?, ?, ?, ?)');
        foreach ($users as $u) {
            $chk->execute([$u[1]]);
            if (!$chk->fetch()) {
                $ins->execute([$u[0], $u[1], password_hash('password', PASSWORD_DEFAULT), $u[2], $u[3], $u[4], $u[5]]);
            }
        }
    }

    private static function seedCategories(PDO $db): void {
        if ((int)$db->query('SELECT COUNT(*) FROM categories')->fetchColumn() === 0) {
            $s = $db->prepare('INSERT INTO categories(name) VALUES(?)');
            foreach (['Sampah Rumah Tangga', 'Sampah Plastik', 'Sampah Organik', 'Sampah Menumpuk', 'Limbah Lainnya'] as $c) {
                $s->execute([$c]);
            }
        }
    }

    private static function seedReports(PDO $db): void {
        if ((int)$db->query('SELECT COUNT(*) FROM reports')->fetchColumn() > 0) {
            return;
        }

        $getUserId = function (string $email) use ($db): int {
            $s = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $s->execute([$email]);
            return (int)($s->fetchColumn() ?: 1);
        };
        $getCatId = function (string $name) use ($db): int {
            $s = $db->prepare('SELECT id FROM categories WHERE name = ? LIMIT 1');
            $s->execute([$name]);
            return (int)($s->fetchColumn() ?: 1);
        };

        $adminId = $getUserId('admin@sipesat.test');
        $p1 = $getUserId('petugas@sipesat.test');
        $p2 = $getUserId('petugas2@sipesat.test');
        $p3 = $getUserId('petugas3@sipesat.test');
        $w1 = $getUserId('warga@sipesat.test');
        $w2 = $getUserId('rizky.pratama@gmail.com');
        $w3 = $getUserId('siti.rahma@gmail.com');
        $w4 = $getUserId('hendra.w@gmail.com');

        $samples = [
            [
                'code' => 'TKT-2026-001',
                'user_id' => $w1,
                'category_id' => $getCatId('Sampah Rumah Tangga'),
                'title' => 'Tumpukan sampah rumah tangga di pinggir Jl. ZA Pagar Alam',
                'description' => 'Kantong sampah rumah tangga menumpuk di dekat mulut Gang PU sejak kemarin malam dan mulai menimbulkan bau menyengat.',
                'district' => 'Kedaton',
                'address' => 'Jl. ZA Pagar Alam (dekat Gg. PU), Kel. Labuhan Ratu',
                'lat' => -5.381820,
                'lng' => 105.257910,
                'status' => 'Selesai',
                'assigned_to' => $p1,
                'admin_note' => 'Segera tindak lanjuti dengan armada pagi.',
                'handled_volume' => 320,
                'handled_unit' => 'kg',
                'created_at' => date('Y-m-d H:i:s', strtotime('-3 days 08:15')),
                'completed_at' => date('Y-m-d H:i:s', strtotime('-2 days 10:40')),
                'history' => [
                    [$w1, 'Menunggu Verifikasi', 'Laporan dikirim oleh masyarakat (Kec. Kedaton)', '-3 days 08:15'],
                    [$adminId, 'Diproses / Petugas Ditugaskan', 'Disetujui Admin DLH & ditugaskan ke Armada 01 - Budi Santoso', '-3 days 09:05'],
                    [$p1, 'Selesai', 'Penanganan selesai. Perkiraan volume diangkut: 320 kg — Lokasi bersih dan disapu tuntas.', '-2 days 10:40'],
                ],
            ],
            [
                'code' => 'TKT-2026-002',
                'user_id' => $w2,
                'category_id' => $getCatId('Sampah Plastik'),
                'title' => 'Sampah plastik & kardus menumpuk di belakang Pasar Bambu Kuning',
                'description' => 'Sisa kemasan pedagang pasar dan botol plastik menumpuk di sisi jalan belakang pasar sehingga mengganggu akses pejalan kaki.',
                'district' => 'Tanjung Karang Pusat',
                'address' => 'Jl. Bukit Tinggi, Belakang Pasar Bambu Kuning',
                'lat' => -5.419240,
                'lng' => 105.258430,
                'status' => 'Selesai',
                'assigned_to' => $p2,
                'admin_note' => 'Kerahkan truk compactor untuk pengangkutan.',
                'handled_volume' => 1.4,
                'handled_unit' => 'ton',
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 days 07:30')),
                'completed_at' => date('Y-m-d H:i:s', strtotime('-1 day 11:20')),
                'history' => [
                    [$w2, 'Menunggu Verifikasi', 'Laporan dikirim oleh masyarakat (Kec. Tanjung Karang Pusat)', '-2 days 07:30'],
                    [$adminId, 'Diproses / Petugas Ditugaskan', 'Disetujui Admin DLH & ditugaskan ke Armada 02 - Andi Wijaya', '-2 days 08:10'],
                    [$p2, 'Selesai', 'Penanganan selesai. Perkiraan volume diangkut: 1.4 ton — Seluruh sampah pasar diangkut ke TPA Bakung.', '-1 day 11:20'],
                ],
            ],
            [
                'code' => 'TKT-2026-003',
                'user_id' => $w3,
                'category_id' => $getCatId('Sampah Menumpuk'),
                'title' => 'Kontainer TPS Jl. Ryacudu penuh meluber ke bahu jalan',
                'description' => 'Kapasitas bak kontainer sudah penuh sejak sore, sampah meluber sekitar 2 meter ke badan jalan arah Korpri.',
                'district' => 'Sukarame',
                'address' => 'Jl. Ryacudu (sebelum simpang Korpri), Kel. Harapan Jaya',
                'lat' => -5.373510,
                'lng' => 105.294220,
                'status' => 'Diproses / Petugas Ditugaskan',
                'assigned_to' => $p1,
                'admin_note' => 'Prioritas pengangkutan pagi ini.',
                'handled_volume' => null,
                'handled_unit' => null,
                'created_at' => date('Y-m-d H:i:s', strtotime('-1 day 16:45')),
                'completed_at' => null,
                'history' => [
                    [$w3, 'Menunggu Verifikasi', 'Laporan dikirim oleh masyarakat (Kec. Sukarame)', '-1 day 16:45'],
                    [$adminId, 'Diproses / Petugas Ditugaskan', 'Disetujui Admin DLH & ditugaskan ke Armada 01 - Budi Santoso — Prioritas pengangkutan pagi ini.', '-1 day 17:20'],
                ],
            ],
            [
                'code' => 'TKT-2026-004',
                'user_id' => $w4,
                'category_id' => $getCatId('Sampah Organik'),
                'title' => 'Potongan ranting dan sampah organik menyumbat drainase Jl. Kimaja',
                'description' => 'Tumpukan ranting pohon dan daun kering menutup mulut saluran air di depan pertokoan Jl. Kimaja.',
                'district' => 'Way Halim',
                'address' => 'Jl. Kimaja No. 48, Kel. Sepang Jaya',
                'lat' => -5.388640,
                'lng' => 105.276410,
                'status' => 'Diproses / Petugas Ditugaskan',
                'assigned_to' => $p3,
                'admin_note' => 'Bersihkan sebelum hujan turun.',
                'handled_volume' => null,
                'handled_unit' => null,
                'created_at' => date('Y-m-d H:i:s', strtotime('-14 hours')),
                'completed_at' => null,
                'history' => [
                    [$w4, 'Menunggu Verifikasi', 'Laporan dikirim oleh masyarakat (Kec. Way Halim)', '-14 hours'],
                    [$adminId, 'Diproses / Petugas Ditugaskan', 'Disetujui Admin DLH & ditugaskan ke Armada 03 - Dedi Kurniawan', '-12 hours'],
                ],
            ],
            [
                'code' => 'TKT-2026-005',
                'user_id' => $w1,
                'category_id' => $getCatId('Sampah Menumpuk'),
                'title' => 'Tumpukan sampah pasar dan kemasan di sekitar Jl. Yos Sudarso',
                'description' => 'Terlihat tumpukan sampah campuran di sisi jalan dekat dermaga Panjang yang berpotensi mencemari selokan.',
                'district' => 'Panjang',
                'address' => 'Jl. Yos Sudarso KM 7, Kel. Panjang Utara',
                'lat' => -5.468210,
                'lng' => 105.318940,
                'status' => 'Menunggu Verifikasi',
                'assigned_to' => null,
                'admin_note' => null,
                'handled_volume' => null,
                'handled_unit' => null,
                'created_at' => date('Y-m-d H:i:s', strtotime('-4 hours')),
                'completed_at' => null,
                'history' => [
                    [$w1, 'Menunggu Verifikasi', 'Laporan dikirim oleh masyarakat (Kec. Panjang)', '-4 hours'],
                ],
            ],
            [
                'code' => 'TKT-2026-006',
                'user_id' => $w2,
                'category_id' => $getCatId('Limbah Lainnya'),
                'title' => 'Pembuangan sampah liar di lahan kosong Jl. Imam Bonjol',
                'description' => 'Ada pihak tidak dikenal membuang puing ringan dan kantong sampah di tepi lahan kosong dekat tikungan.',
                'district' => 'Kemiling',
                'address' => 'Jl. Imam Bonjol, Kel. Sumber Rejo',
                'lat' => -5.394520,
                'lng' => 105.214830,
                'status' => 'Menunggu Verifikasi',
                'assigned_to' => null,
                'admin_note' => null,
                'handled_volume' => null,
                'handled_unit' => null,
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 hours')),
                'completed_at' => null,
                'history' => [
                    [$w2, 'Menunggu Verifikasi', 'Laporan dikirim oleh masyarakat (Kec. Kemiling)', '-2 hours'],
                ],
            ],
            [
                'code' => 'TKT-2026-007',
                'user_id' => $w3,
                'category_id' => $getCatId('Sampah Rumah Tangga'),
                'title' => 'Sampah rumah tangga menumpuk di pertigaan Jl. Ikan Kakap',
                'description' => 'Sampah warga menumpuk di pojok pertigaan karena jadwal angkut kemarin terlewat.',
                'district' => 'Teluk Betung Selatan',
                'address' => 'Jl. Ikan Kakap, Kel. Pesawahan',
                'lat' => -5.447130,
                'lng' => 105.264310,
                'status' => 'Selesai',
                'assigned_to' => $p2,
                'admin_note' => 'Tindak lanjut segera.',
                'handled_volume' => 450,
                'handled_unit' => 'kg',
                'created_at' => date('Y-m-d H:i:s', strtotime('-4 days 09:10')),
                'completed_at' => date('Y-m-d H:i:s', strtotime('-3 days 13:15')),
                'history' => [
                    [$w3, 'Menunggu Verifikasi', 'Laporan dikirim oleh masyarakat (Kec. Teluk Betung Selatan)', '-4 days 09:10'],
                    [$adminId, 'Diproses / Petugas Ditugaskan', 'Disetujui Admin DLH & ditugaskan ke Armada 02 - Andi Wijaya', '-4 days 10:00'],
                    [$p2, 'Selesai', 'Penanganan selesai. Perkiraan volume diangkut: 450 kg', '-3 days 13:15'],
                ],
            ],
            [
                'code' => 'TKT-2026-008',
                'user_id' => $w4,
                'category_id' => $getCatId('Sampah Rumah Tangga'),
                'title' => 'Tumpukan barang bekas di dalam pekarangan rumah warga',
                'description' => 'Tumpukan barang bekas terlihat di dalam pagar rumah pribadi.',
                'district' => 'Rajabasa',
                'address' => 'Jl. Pramuka Gg. Melati No. 5',
                'lat' => -5.362410,
                'lng' => 105.242920,
                'status' => 'Ditolak',
                'assigned_to' => null,
                'admin_note' => 'Lokasi berada di dalam pekarangan pribadi dan bukan area fasilitas umum.',
                'handled_volume' => null,
                'handled_unit' => null,
                'created_at' => date('Y-m-d H:i:s', strtotime('-5 days 11:00')),
                'completed_at' => null,
                'history' => [
                    [$w4, 'Menunggu Verifikasi', 'Laporan dikirim oleh masyarakat (Kec. Rajabasa)', '-5 days 11:00'],
                    [$adminId, 'Ditolak', 'Ditolak: Lokasi berada di dalam pekarangan pribadi dan bukan area fasilitas umum.', '-5 days 14:20'],
                ],
            ],
        ];

        $insReport = $db->prepare(
            "INSERT INTO reports(code, user_id, category_id, title, description, district, address, latitude, longitude, status, assigned_to, admin_note, handled_volume, handled_unit, created_at, updated_at, completed_at)
             VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $insHist = $db->prepare('INSERT INTO progress_updates(report_id, user_id, status, note, created_at) VALUES(?, ?, ?, ?, ?)');

        foreach ($samples as $r) {
            $insReport->execute([
                $r['code'],
                $r['user_id'],
                $r['category_id'],
                $r['title'],
                $r['description'],
                $r['district'],
                $r['address'],
                $r['lat'],
                $r['lng'],
                $r['status'],
                $r['assigned_to'],
                $r['admin_note'],
                $r['handled_volume'],
                $r['handled_unit'],
                $r['created_at'],
                $r['completed_at'] ?? $r['created_at'],
                $r['completed_at'],
            ]);
            $repId = self::lastInsertIdFrom($db, 'reports');
            foreach ($r['history'] as $h) {
                $insHist->execute([$repId, $h[0], $h[1], $h[2], date('Y-m-d H:i:s', strtotime($h[3]))]);
            }
        }
    }

    private static function lastInsertIdFrom(PDO $db, string $table): int {
        if (self::$driver === 'pgsql') {
            return (int)$db->lastInsertId($table . '_id_seq');
        }
        return (int)$db->lastInsertId();
    }

    private static function seedWasteGenerations(PDO $db): void {
        if ((int)$db->query('SELECT COUNT(*) FROM waste_generations')->fetchColumn() === 0) {
            $adminId = (int)($db->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetchColumn() ?: 1);
            $s = $db->prepare('INSERT INTO waste_generations(report_date,district,source,generation_ton,handled_ton,indicator_note,created_by) VALUES(?,?,?,?,?,?,?)');
            $today = date('Y-m-d');
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            $twoDaysAgo = date('Y-m-d', strtotime('-2 days'));
            $seedWaste = [
                [$today, 'Kedaton', 'Rumah Tangga', 42.5, 39.2, 'Pengangkutan rutin pagi & sore', $adminId],
                [$today, 'Sukarame', 'Pasar Tradisional', 28.0, 25.5, 'Armada 01 & 02 dikerahkan', $adminId],
                [$today, 'Tanjung Karang Pusat', 'Komersial / Pertokoan', 35.2, 33.8, 'Normal sesuai jadwal', $adminId],
                [$yesterday, 'Panjang', 'Kawasan Industri', 31.0, 29.0, 'Pengangkutan kontainer harian', $adminId],
                [$yesterday, 'Way Halim', 'Rumah Tangga', 26.4, 24.1, 'Normal sesuai jadwal', $adminId],
                [$twoDaysAgo, 'Kemiling', 'Rumah Tangga', 24.8, 22.5, 'Pengangkutan wilayah barat', $adminId],
                [$twoDaysAgo, 'Teluk Betung Selatan', 'Pasar Tradisional', 29.5, 27.9, 'Pembersihan area pasar ikan', $adminId],
            ];
            foreach ($seedWaste as $w) {
                $s->execute($w);
            }
        }
    }
}
