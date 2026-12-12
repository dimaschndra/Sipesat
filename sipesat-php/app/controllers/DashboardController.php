<?php
class DashboardController extends Controller {
    public function index(): void {
        $m = new Report();
        $mapPoints = $m->allForMap();
        $wg = new WasteGeneration();
        $wasteRecords = $wg->all();
        $wasteSummary = $wg->summaryByDistrict();
        $wasteTotals = $wg->totals();

        // Unauthenticated visitors see the Landing Page
        if (empty($_SESSION['user'])) {
            $publicStats = $m->stats(null);
            $this->view('landing/index', [
                'title' => 'Beranda · Sistem Informasi Pengelolaan Sampah Terpadu',
                'stats' => $publicStats,
                'mapPoints' => $mapPoints,
                'wasteRecords' => $wasteRecords,
                'wasteSummary' => $wasteSummary,
                'wasteTotals' => $wasteTotals,
            ]);
            return;
        }

        $user = $_SESSION['user'];
        $reports = $m->all($user);
        $stats = $m->stats($user);

        $pendingReports = [];
        if ($user['role'] === 'admin') {
            $pendingReports = $m->all($user, 'Menunggu Verifikasi');
        }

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
