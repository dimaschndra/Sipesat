<?php require __DIR__ . '/../layouts/app.php'; ?>
<div class="welcome">
    <div>
        <h1>
            <?php if ($user['role'] === 'admin'): ?>
                Panel Admin DLH Kota Bandar Lampung
            <?php elseif ($user['role'] === 'petugas'): ?>
                Panel Petugas Lapangan · <?= htmlspecialchars($user['name']) ?>
            <?php else: ?>
                Portal Publik &amp; Pelaporan Sampah SIPESAT
            <?php endif; ?>
        </h1>
        <p>
            <?php if ($user['role'] === 'admin'): ?>
                Verifikasi laporan masuk, tugaskan armada lapangan, dan kelola data timbulan harian terstandar.
            <?php elseif ($user['role'] === 'petugas'): ?>
                Daftar tugas penanganan sampah berstatus <b>Diproses / Petugas Ditugaskan</b> yang ditugaskan kepada Anda.
            <?php else: ?>
                Laporkan timbunan sampah, lacak progres penanganan secara real-time, dan pantau data timbulan terstandar kota.
            <?php endif; ?>
        </p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <?php if ($user['role'] === 'masyarakat'): ?>
            <a class="btn light" href="<?= BASE_URL ?>/cek-status">⌕ Lacak Progres Laporan</a>
            <a class="btn primary" href="<?= BASE_URL ?>/laporan/tambah">＋ Buat Laporan</a>
        <?php elseif ($user['role'] === 'admin'): ?>
            <a class="btn primary" href="<?= BASE_URL ?>/timbulan">＋ Input Data Timbulan</a>
        <?php else: ?>
            <a class="btn primary" href="<?= BASE_URL ?>/laporan">▤ Buka Daftar Tugas</a>
        <?php endif; ?>
    </div>
</div>

<!-- Row 1: 4 KPI Stat Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top"><span>Total Laporan</span><i>▤</i></div>
        <strong><?= $stats['total'] ?></strong>
        <small><?= $user['role'] === 'petugas' ? 'Total riwayat penugasan' : 'Seluruh laporan tercatat' ?></small>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Menunggu Verifikasi</span><i class="orange">◷</i></div>
        <strong><?= $stats['Menunggu Verifikasi'] ?></strong>
        <small>Perlu pemeriksaan Admin DLH</small>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Diproses / Ditugaskan</span><i class="blue">⌁</i></div>
        <strong><?= $stats['Diproses / Petugas Ditugaskan'] ?></strong>
        <small>Dalam penanganan petugas</small>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Laporan Selesai</span><i class="green">✓</i></div>
        <strong><?= $stats['Selesai'] ?></strong>
        <small>Ditandai selesai &amp; marker hijau</small>
    </div>
</div>

<!-- Row 2: Full-width Peta GIS Publik Sebaran Laporan -->
<div class="panel">
    <div class="panel-head">
        <div>
            <h3>Peta GIS Publik Sebaran Laporan</h3>
            <p>Sinkronisasi real-time seluruh titik laporan Kota Bandar Lampung</p>
        </div>
        <div class="map-legend" style="margin-top:0">
            <span class="legend-item"><span class="legend-dot" style="background:#e09a26"></span>Menunggu Verifikasi</span>
            <span class="legend-item"><span class="legend-dot" style="background:#2874a6"></span>Diproses / Ditugaskan</span>
            <span class="legend-item"><span class="legend-dot" style="background:#239b56"></span>Selesai (Hijau)</span>
            <span class="legend-item"><span class="legend-dot" style="background:#c0392b"></span>Ditolak</span>
        </div>
    </div>
    <div class="filter-tabs" style="margin-bottom:14px">
        <button type="button" class="filter-tab map-filter-btn active" data-status="ALL">Semua Titik (<?= count($mapPoints) ?>)</button>
        <button type="button" class="filter-tab map-filter-btn" data-status="Menunggu Verifikasi">Menunggu Verifikasi</button>
        <button type="button" class="filter-tab map-filter-btn" data-status="DIPROSES">Diproses / Ditugaskan</button>
        <button type="button" class="filter-tab map-filter-btn" data-status="Selesai">Selesai</button>
        <button type="button" class="filter-tab map-filter-btn" data-status="Ditolak">Ditolak</button>
    </div>
    <div id="map" class="map"></div>
</div>

<!-- Row 3: Full-width Aktivitas Status Laporan (Chart.js) -->
<div class="panel">
    <div class="panel-head">
        <div>
            <h3>Aktivitas Status Laporan</h3>
            <p>Distribusi status penanganan laporan</p>
        </div>
        <a href="<?= BASE_URL ?>/laporan">Lihat semua ↗</a>
    </div>
    <div class="chart-box">
        <canvas id="status-chart"></canvas>
    </div>
</div>

<!-- Row 4: Antrean Verifikasi Admin / Tugas Petugas / Laporan Terbaru -->
<?php if ($user['role'] === 'admin'): ?>
    <div class="panel">
        <div class="panel-head">
            <div>
                <h3>Antrean Verifikasi Admin DLH - Menunggu Verifikasi</h3>
                <p>Setujui &amp; tugaskan petugas lapangan, atau tolak dengan alasan wajib</p>
            </div>
            <a href="<?= BASE_URL ?>/laporan?status=Menunggu+Verifikasi">Kelola semua →</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode Laporan</th>
                        <th>Pelapor</th>
                        <th>Judul &amp; Kecamatan</th>
                        <th>Kategori</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$pendingReports): ?>
                        <tr><td colspan="7" class="empty">Tidak ada laporan berstatus Menunggu Verifikasi.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($pendingReports as $r): ?>
                        <tr>
                            <td class="code"><?= htmlspecialchars($r['code']) ?></td>
                            <td><?= htmlspecialchars(Controller::maskName($r['reporter'])) ?></td>
                            <td>
                                <b><?= htmlspecialchars($r['title']) ?></b>
                                <small class="subline">Kec. <?= htmlspecialchars($r['district'] ?? '-') ?></small>
                            </td>
                            <td><?= htmlspecialchars($r['category']) ?></td>
                            <td><?= date('d-m-Y H:i', strtotime($r['created_at'])) ?></td>
                            <td><span class="status menunggu"><?= htmlspecialchars($r['status']) ?></span></td>
                            <td><a class="btn primary" style="min-height:32px;padding:5px 12px;font-size:11.5px;" href="<?= BASE_URL ?>/laporan/detail?id=<?= $r['id'] ?>">Verifikasi →</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">
        <div>
            <h3><?= $user['role'] === 'petugas' ? 'Tugas Aktif Saya (Diproses / Petugas Ditugaskan)' : 'Laporan Terbaru' ?></h3>
            <p><?= $user['role'] === 'petugas' ? 'Klik Detail untuk mengunggah foto bukti pembersihan & menandai selesai' : 'Aktivitas laporan terkini' ?></p>
        </div>
        <a href="<?= BASE_URL ?>/laporan">Lihat semua →</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nomor Tiket</th>
                    <th>Judul &amp; Kecamatan</th>
                    <th>Kategori</th>
                    <th>Petugas</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$reports): ?>
                    <tr><td colspan="7" class="empty"><?= $user['role'] === 'petugas' ? 'Tidak ada tugas aktif yang ditugaskan kepada Anda.' : 'Belum ada laporan.' ?></td></tr>
                <?php endif; ?>
                <?php foreach ($reports as $r):
                    $stClass = match($r['status']) {
                        'Selesai' => 'selesai',
                        'Diproses / Petugas Ditugaskan' => 'diproses',
                        'Ditolak' => 'ditolak',
                        default => 'menunggu',
                    };
                ?>
                    <tr>
                        <td class="code"><?= htmlspecialchars($r['code']) ?></td>
                        <td>
                            <b><?= htmlspecialchars($r['title']) ?></b>
                            <small class="subline">Kec. <?= htmlspecialchars($r['district'] ?? '-') ?> · <?= htmlspecialchars(Controller::maskName($r['reporter'])) ?></small>
                        </td>
                        <td><?= htmlspecialchars($r['category']) ?></td>
                        <td><?= htmlspecialchars($r['officer'] ?? '-') ?></td>
                        <td><?= date('d-m-Y', strtotime($r['created_at'])) ?></td>
                        <td><span class="status <?= $stClass ?>"><?= htmlspecialchars($r['status']) ?></span></td>
                        <td><a class="text-link" href="<?= BASE_URL ?>/laporan/detail?id=<?= $r['id'] ?>">Detail →</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Row 5: Dashboard Data Terstandar -->
<?php if ($user['role'] !== 'petugas'): ?>
    <div class="panel" id="data-terstandar">
        <div class="panel-head">
            <div>
                <h3>Dashboard Data Terstandar · Timbulan &amp; Penanganan Sampah</h3>
                <p>Publikasi otomatis dari input harian Admin DLH Kota Bandar Lampung (satuan konsisten: ton/hari)</p>
            </div>
            <div style="display:flex;gap:8px;align-items:center">
                <?php if ($user['role'] === 'admin'): ?>
                    <a class="btn light" style="min-height:36px;padding:7px 14px;font-size:12px;" href="<?= BASE_URL ?>/timbulan">＋ Input Data</a>
                <?php endif; ?>
                <a class="btn btn-export" href="<?= BASE_URL ?>/timbulan/export-csv">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Export CSV</span>
                </a>
            </div>
        </div>

        <div class="waste-summary-pills">
            <div class="waste-pill">
                <small>Total Timbulan Tercatat</small>
                <strong><?= number_format((float)$wasteTotals['total_generation'], 2) ?> ton</strong>
            </div>
            <div class="waste-pill">
                <small>Total Tertangani</small>
                <strong style="color:#197a46;"><?= number_format((float)$wasteTotals['total_handled'], 2) ?> ton</strong>
            </div>
            <div class="waste-pill">
                <small>Rasio Penanganan</small>
                <strong><?= $wasteTotals['handled_pct'] ?>%</strong>
            </div>
            <div class="waste-pill">
                <small>Jumlah Pencatatan</small>
                <strong><?= (int)$wasteTotals['count_records'] ?> entri</strong>
            </div>
        </div>

        <?php if ($wasteSummary): ?>
            <div class="chart-box" style="margin-bottom:20px">
                <canvas id="waste-chart"></canvas>
            </div>
        <?php endif; ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Kecamatan</th>
                        <th>Sumber Sampah</th>
                        <th>Volume Timbulan (ton/hari)</th>
                        <th>Volume Tertangani (ton/hari)</th>
                        <th>Catatan Indikator</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($wasteRecords, 0, 10) as $wr): ?>
                        <tr>
                            <td><?= htmlspecialchars($wr['report_date']) ?></td>
                            <td><b><?= htmlspecialchars($wr['district']) ?></b></td>
                            <td><?= htmlspecialchars($wr['source']) ?></td>
                            <td><?= number_format((float)$wr['generation_ton'], 2) ?> ton</td>
                            <td><?= number_format((float)$wr['handled_ton'], 2) ?> ton</td>
                            <td><?= htmlspecialchars($wr['indicator_note'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$wasteRecords): ?>
                        <tr><td colspan="6" class="empty">Belum ada data timbulan terstandar.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="metadata-box">
            <h4>Metadata Data Terstandar (SIPESAT DLH Kota Bandar Lampung)</h4>
            <div class="metadata-grid">
                <div>
                    <b>Definisi Indikator:</b><br>
                    • <i>Volume Timbulan (ton/hari)</i>: Berat total sampah yang dihasilkan per hari pada kecamatan &amp; sumber terkait.<br>
                    • <i>Volume Tertangani (ton/hari)</i>: Berat sampah yang berhasil diangkut, diolah, atau dibuang ke TPA resmi per hari.
                </div>
                <div>
                    <b>Cakupan Wilayah &amp; Standar:</b><br>
                    • <i>Cakupan Wilayah</i>: 20 Kecamatan di wilayah administratif Kota Bandar Lampung.<br>
                    • <i>Satuan Baku</i>: Metrik ton per hari (ton/hari). Data divalidasi oleh Admin DLH Kota sebelum dipublikasikan.
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
window.reportPoints = <?= json_encode($mapPoints) ?>;
window.statusChartData = {
    labels: ['Menunggu Verifikasi', 'Diproses / Ditugaskan', 'Selesai', 'Ditolak'],
    values: [
        <?= (int)($stats['Menunggu Verifikasi'] ?? 0) ?>,
        <?= (int)($stats['Diproses / Petugas Ditugaskan'] ?? 0) ?>,
        <?= (int)($stats['Selesai'] ?? 0) ?>,
        <?= (int)($stats['Ditolak'] ?? 0) ?>
    ]
};
window.wasteChartData = {
    labels: <?= json_encode(array_column($wasteSummary, 'district')) ?>,
    generation: <?= json_encode(array_map('floatval', array_column($wasteSummary, 'total_generation'))) ?>,
    handled: <?= json_encode(array_map('floatval', array_column($wasteSummary, 'total_handled'))) ?>
};
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
