<?php
class DashboardController extends Controller {
    public function index(): void {
        $this->requireLogin();
        $user = $_SESSION['user'];
        $m = new Report();
        $reports = $m->all($user);
        $mapPoints = $m->allForMap();
        $stats = $m->stats($user);

        $pendingReports = [];
        if ($user['role'] === 'admin') {
            $pendingReports = $m->all($user, 'Menunggu Verifikasi');
        }

        $wg = new WasteGeneration();
        $wasteRecords = $wg->all();
        $wasteSummary = $wg->summaryByDistrict();
        $wasteTotals = $wg->totals();

        $this->view('dashboard/index', [
            'title' => 'Dashboard',
            'stats' => $stats,
            'reports' => array_slice($reports, 0, 8),
            'pendingReports' => $pendingReports,
            'mapPoints' => $mapPoints,
            'wasteRecords' => $wasteRecords,
            'wasteSummary' => $wasteSummary,
            'wasteTotals' => $wasteTotals,
        ]);
    }
}
