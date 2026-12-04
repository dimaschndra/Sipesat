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
        return (int)$this->db->lastInsertId();
    }

    public function summaryByDistrict(): array {
        return $this->db->query(
            "SELECT district,
                    ROUND(SUM(generation_ton), 2) AS total_generation,
                    ROUND(SUM(handled_ton), 2) AS total_handled
             FROM waste_generations
             GROUP BY district
             ORDER BY total_generation DESC"
        )->fetchAll();
    }

    public function totals(): array {
        $row = $this->db->query(
            "SELECT COUNT(*) AS count_records,
                    ROUND(COALESCE(SUM(generation_ton), 0), 2) AS total_generation,
                    ROUND(COALESCE(SUM(handled_ton), 0), 2) AS total_handled
             FROM waste_generations"
        )->fetch();
        $gen = (float)$row['total_generation'];
        $han = (float)$row['total_handled'];
        $row['handled_pct'] = $gen > 0 ? round(($han / $gen) * 100, 1) : 0.0;
        return $row;
    }
}
