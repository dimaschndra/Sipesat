<?php
class WasteController extends Controller {
    public function index(): void {
        $this->requireRole(['admin']);
        $wg = new WasteGeneration();
        $old = $_SESSION['old_waste'] ?? [];
        $needConfirm = $_SESSION['waste_need_confirm'] ?? false;
        unset($_SESSION['old_waste'], $_SESSION['waste_need_confirm']);

        $this->view('waste/index', [
            'title' => 'Input Data Timbulan Harian',
            'districts' => BANDAR_LAMPUNG_DISTRICTS,
            'sources' => WASTE_SOURCES,
            'records' => $wg->all(),
            'summary' => $wg->summaryByDistrict(),
            'totals' => $wg->totals(),
            'old' => $old,
            'needConfirm' => $needConfirm,
        ]);
    }

    public function store(): void {
        $this->requireRole(['admin']);
        $date = trim($_POST['report_date'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $source = trim($_POST['source'] ?? '');
        $genRaw = trim($_POST['generation_ton'] ?? '');
        $hanRaw = trim($_POST['handled_ton'] ?? '');
        $note = trim($_POST['indicator_note'] ?? '');
        $confirmExceed = !empty($_POST['confirm_exceed']);

        $errors = [];
        if ($date === '') $errors[] = 'Tanggal';
        if ($district === '' || !in_array($district, BANDAR_LAMPUNG_DISTRICTS, true)) $errors[] = 'Kecamatan';
        if ($source === '' || !in_array($source, WASTE_SOURCES, true)) $errors[] = 'Sumber Sampah';
        if ($genRaw === '' || !is_numeric($genRaw) || (float)$genRaw < 0) $errors[] = 'Volume Timbulan (ton/hari)';
        if ($hanRaw === '' || !is_numeric($hanRaw) || (float)$hanRaw < 0) $errors[] = 'Volume Tertangani (ton/hari)';

        if ($errors) {
            $_SESSION['old_waste'] = $_POST;
            $this->flash('Data timbulan belum lengkap atau tidak valid: ' . implode(', ', $errors) . '.', 'error');
            $this->redirect('/timbulan');
        }

        $genTon = round((float)$genRaw, 2);
        $hanTon = round((float)$hanRaw, 2);

        if ($hanTon > $genTon && $note === '' && !$confirmExceed) {
            $_SESSION['old_waste'] = $_POST;
            $_SESSION['waste_need_confirm'] = true;
            $this->flash(
                "Peringatan Konsistensi (ton/hari): Volume Tertangani ({$hanTon} ton) melebihi Volume Timbulan ({$genTon} ton) tanpa catatan khusus. Silakan isi Catatan Indikator atau centang konfirmasi penyimpanan.",
                'warning'
            );
            $this->redirect('/timbulan');
        }

        (new WasteGeneration())->create([
            'report_date' => $date,
            'district' => $district,
            'source' => $source,
            'generation_ton' => $genTon,
            'handled_ton' => $hanTon,
            'indicator_note' => $note !== '' ? $note : ($hanTon > $genTon ? 'Dikonfirmasi Admin DLH (termasuk pengangkutan residu/tumpukan hari sebelumnya)' : 'Normal'),
            'created_by' => (int)$_SESSION['user']['id'],
        ]);

        $this->flash('Data timbulan harian (ton/hari) berhasil disimpan & langsung dipublikasikan ke Dashboard Data Terstandar.', 'success');
        $this->redirect('/timbulan');
    }

    public function exportCsv(): void {
        $this->requireLogin();
        $records = (new WasteGeneration())->all();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="data-timbulan-sampah-bandar-lampung-' . date('Ymd') . '.csv"');

        $out = fopen('php://output', 'w');
        // UTF-8 BOM for Excel compatibility
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'Tanggal',
            'Kecamatan',
            'Sumber Sampah',
            'Volume Timbulan (ton/hari)',
            'Volume Tertangani (ton/hari)',
            'Persentase Tertangani (%)',
            'Catatan Indikator',
        ]);

        foreach ($records as $r) {
            $gen = (float)$r['generation_ton'];
            $han = (float)$r['handled_ton'];
            $pct = $gen > 0 ? round(($han / $gen) * 100, 1) : 0;
            fputcsv($out, [
                $r['report_date'],
                $r['district'],
                $r['source'],
                $gen,
                $han,
                $pct,
                $r['indicator_note'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }
}
