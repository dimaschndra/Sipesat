<?php
class WasteGeneration {
    private PDO $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    public function all(): array {
        return $this->db->query(
            "SELECT w.*, u.name AS creator_name
             FROM waste_generations w
             JOIN users u ON u.id = w.created_by
             ORDER BY w.report_date DESC, w.id DESC"
        )->fetchAll();
    }

    public function create(array $d): int {
        $s = $this->db->prepare(
            "INSERT INTO waste_generations(report_date, district, source, generation_ton, handled_ton, indicator_note, created_by)
             VALUES(?, ?, ?, ?, ?, ?, ?)"
        );
        $s->execute([
            $d['report_date'],
            $d['district'],
            $d['source'],
            $d['generation_ton'],
            $d['handled_ton'],
            $d['indicator_note'],
            $d['created_by'],
        ]);
        return Database::lastInsertId('waste_generations');
    }

    public function summaryByDistrict(): array {
        $rows = $this->db->query(
            "SELECT district,
                    SUM(generation_ton) AS total_generation,
                    SUM(handled_ton) AS total_handled
             FROM waste_generations
             GROUP BY district
             ORDER BY total_generation DESC"
        )->fetchAll();
        foreach ($rows as &$r) {
            $r['total_generation'] = round((float)$r['total_generation'], 2);
            $r['total_handled'] = round((float)$r['total_handled'], 2);
        }
        return $rows;
    }

    public function totals(): array {
        $row = $this->db->query(
            "SELECT COUNT(*) AS count_records,
                    COALESCE(SUM(generation_ton), 0) AS total_generation,
                    COALESCE(SUM(handled_ton), 0) AS total_handled
             FROM waste_generations"
        )->fetch();
        $gen = round((float)$row['total_generation'], 2);
        $han = round((float)$row['total_handled'], 2);
        return [
            'count_records' => (int)$row['count_records'],
            'total_generation' => $gen,
            'total_handled' => $han,
            'handled_pct' => $gen > 0 ? round(($han / $gen) * 100, 1) : 0.0,
        ];
    }
}
