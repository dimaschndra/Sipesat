<?php require __DIR__ . '/../layouts/header.php'; ?>
<div class="landing-page">
    <header class="landing-nav">
        <div class="landing-nav-inner">
            <a class="landing-brand" href="<?= BASE_URL ?>/">
                <span class="brand-icon">♻</span>
                <span>SIPESAT <small>DLH Kota Bandar Lampung</small></span>
            </a>
            <nav class="landing-links">
                <a href="#pengertian">Tentang SIPESAT</a>
                <a href="#alur-sistem">Alur Sistem</a>
                <a href="#peta-gis">Peta GIS</a>
                <a href="<?= BASE_URL ?>/cek-status">Lacak Progres Laporan</a>
                <a class="btn light" href="<?= BASE_URL ?>/login" style="min-height:40px;padding:8px 16px;">Masuk</a>
                <a class="btn primary" href="<?= BASE_URL ?>/register" style="min-height:40px;padding:8px 16px;">Daftar &amp; Lapor</a>
            </nav>
        </div>
    </header>

    <section class="landing-hero" id="pengertian">
        <div class="landing-container hero-grid">
            <div>
                <span class="pill" style="margin-bottom:14px;display:inline-block;">Portal Resmi Pengelolaan Sampah Terpadu</span>
                <h1>Sistem Informasi Pengelolaan Sampah Terpadu (SIPESAT)</h1>
                <p class="hero-desc">
                    <b>SIPESAT</b> adalah platform digital Dinas Lingkungan Hidup (DLH) Kota Bandar Lampung untuk menjembatani partisipasi masyarakat dalam pelaporan timbunan sampah berbasis lokasi GIS, mempercepat verifikasi &amp; penugasan armada lapangan, serta mempublikasikan data timbulan sampah terstandar secara transparan.
                </p>
                <div class="hero-actions">
                    <a class="btn primary" href="<?= BASE_URL ?>/laporan/tambah">＋ Buat Laporan (Wajib Login)</a>
                    <a class="btn light" href="<?= BASE_URL ?>/cek-status">⌕ Lacak Progres Laporan</a>
                </div>
            </div>
            <div class="hero-stats-card">
                <h3>Ringkasan Kinerja Kota</h3>
                <div class="hero-kpi-grid">
                    <div class="hero-kpi">
                        <span>Total Laporan</span>
                        <strong><?= (int)$stats['total'] ?></strong>
                    </div>
                    <div class="hero-kpi">
                        <span>Menunggu Verifikasi</span>
                        <strong style="color:#d98218;"><?= (int)$stats['Menunggu Verifikasi'] ?></strong>
                    </div>
                    <div class="hero-kpi">
                        <span>Dalam Penanganan</span>
                        <strong style="color:#2b73b8;"><?= (int)$stats['Diproses / Petugas Ditugaskan'] ?></strong>
                    </div>
                    <div class="hero-kpi">
                        <span>Laporan Selesai</span>
                        <strong style="color:#197a46;"><?= (int)$stats['Selesai'] ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-section" id="alur-sistem">
        <div class="landing-container">
            <div class="section-heading">
                <h2>Alur Kerja Sistem SIPESAT</h2>
                <p>Tiga alur terintegrasi dari pelaporan warga hingga publikasi data terstandar kota.</p>
            </div>
            <div class="flow-grid">
                <div class="flow-card">
                    <div class="flow-num">01</div>
                    <h3>Pelaporan oleh Masyarakat</h3>
                    <p>Masyarakat <b>login terlebih dahulu</b>, lalu mengisi kategori sampah, kecamatan di Bandar Lampung, menandai titik koordinat di peta GIS, mengunggah foto, dan deskripsi.</p>
                    <ul>
                        <li>Validasi otomatis kolom wajib sebelum terkirim</li>
                        <li>Mendapat Kode Laporan unik (<code>TKT-2026-XXX</code>)</li>
                        <li>Nama pelapor disamarkan sebagian demi privasi</li>
                        <li>Lacak progres real-time di menu <b>Cek Status</b></li>
                    </ul>
                </div>
                <div class="flow-card">
                    <div class="flow-num">02</div>
                    <h3>Verifikasi Admin &amp; Eksekusi Petugas</h3>
                    <p>Admin DLH memverifikasi laporan masuk: menolak dengan alasan wajib atau menyetujui sekaligus menugaskan <b>Petugas Lapangan / Armada</b> aktif.</p>
                    <ul>
                        <li>Status berubah ke <b>Diproses / Petugas Ditugaskan</b></li>
                        <li>Petugas mengunggah foto bukti setelah dibersihkan</li>
                        <li>Mencatat perkiraan volume diangkut (kg/ton)</li>
                        <li>Status <b>Selesai</b> mengubah marker GIS menjadi hijau</li>
                    </ul>
                </div>
                <div class="flow-card">
                    <div class="flow-num">03</div>
                    <h3>Standarisasi &amp; Publikasi Data</h3>
                    <p>Admin DLH mencatat data timbulan harian per kecamatan &amp; sumber sampah dalam satuan konsisten <b>ton/hari</b> dengan validasi konsistensi.</p>
                    <ul>
                        <li>Peringatan otomatis jika tertangani &gt; timbulan</li>
                        <li>Publikasi otomatis ke grafik &amp; tabel terbuka</li>
                        <li>Dilengkapi kotak Metadata indikator &amp; cakupan</li>
                        <li>Tersedia tombol <b>Export CSV</b> untuk publik</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-section alt-bg" id="peta-gis">
        <div class="landing-container">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h3>Peta GIS Publik Sebaran Laporan</h3>
                        <p>Pemantauan titik laporan sampah di Kota Bandar Lampung secara real-time</p>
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

            <div class="panel" id="data-terstandar">
                <div class="panel-head">
                    <div>
                        <h3>Dashboard Data Terstandar · Timbulan &amp; Penanganan Sampah</h3>
                        <p>Transparansi data pengelolaan sampah Kota Bandar Lampung (satuan: ton/hari)</p>
                    </div>
                    <a class="btn btn-export" href="<?= BASE_URL ?>/timbulan/export-csv">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span>Export CSV</span>
                    </a>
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
                <div class="metadata-box">
                    <h4>Metadata Data Terstandar (SIPESAT DLH Kota Bandar Lampung)</h4>
                    <div class="metadata-grid">
                        <div>
                            <b>Definisi Indikator:</b><br>
                            • <i>Volume Timbulan (ton/hari)</i>: Berat total sampah yang dihasilkan per hari.<br>
                            • <i>Volume Tertangani (ton/hari)</i>: Berat sampah yang diangkut &amp; ditangani ke TPA resmi.
                        </div>
                        <div>
                            <b>Cakupan Wilayah &amp; Standar:</b><br>
                            • <i>Cakupan Wilayah</i>: 20 Kecamatan di Kota Bandar Lampung.<br>
                            • <i>Satuan Baku</i>: Metrik ton per hari (ton/hari).
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="landing-footer">
        <div class="landing-container" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <span>&copy; <?= date('Y') ?> SIPESAT · Dinas Lingkungan Hidup Kota Bandar Lampung</span>
            <a href="<?= BASE_URL ?>/login" style="color:#fff;font-weight:600;text-decoration:none;">Masuk ke Portal →</a>
        </div>
    </footer>
</div>
<script>
window.reportPoints = <?= json_encode($mapPoints) ?>;
window.wasteChartData = {
    labels: <?= json_encode(array_column($wasteSummary, 'district')) ?>,
    generation: <?= json_encode(array_map('floatval', array_column($wasteSummary, 'total_generation'))) ?>,
    handled: <?= json_encode(array_map('floatval', array_column($wasteSummary, 'total_handled'))) ?>
};
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
