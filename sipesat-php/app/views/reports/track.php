<?php
$isLoggedIn = !empty($_SESSION['user']);
if ($isLoggedIn) {
    require __DIR__ . '/../layouts/app.php';
} else {
    require __DIR__ . '/../layouts/header.php';
?>
<div class="landing-page">
    <header class="landing-nav">
        <div class="landing-nav-inner">
            <a class="landing-brand" href="<?= BASE_URL ?>/">
                <span class="brand-icon">♻</span>
                <span>SIPESAT <small>DLH Kota Bandar Lampung</small></span>
            </a>
            <nav class="landing-links">
                <a href="<?= BASE_URL ?>/">Beranda</a>
                <a href="<?= BASE_URL ?>/cek-status" style="color:var(--green);font-weight:700;">Lacak Progres Laporan</a>
                <a class="btn light" href="<?= BASE_URL ?>/login" style="min-height:40px;padding:8px 16px;">Masuk</a>
                <a class="btn primary" href="<?= BASE_URL ?>/register" style="min-height:40px;padding:8px 16px;">Daftar &amp; Lapor</a>
            </nav>
        </div>
    </header>
    <div class="landing-container" style="padding:32px 24px 54px;">
<?php } ?>

<div class="form-center-wrap">
    <div class="panel form-panel" style="text-align:center;">
        <div class="panel-head" style="justify-content:center;text-align:center;flex-direction:column;">
            <h3>Lacak Progres Penanganan Laporan</h3>
            <p>Masukkan Kode Laporan Anda (contoh: <code>TKT-2026-001</code>) untuk memantau status dan riwayat penanganan sampah secara real-time.</p>
        </div>
        <form method="get" action="<?= BASE_URL ?>/cek-status" class="inline-form">
            <input name="code" value="<?= htmlspecialchars($code) ?>" placeholder="Masukkan Kode Laporan (contoh: TKT-2026-001)" required>
            <button type="submit" class="btn primary" style="min-width:170px;">Lacak Progres →</button>
        </form>
    </div>
</div>

<?php if ($code !== '' && !$report): ?>
    <div class="panel">
        <p class="empty">Kode laporan <b><?= htmlspecialchars($code) ?></b> tidak ditemukan. Pastikan format kode laporan benar (contoh: <code>TKT-2026-001</code>).</p>
    </div>
<?php elseif ($report):
    $stClass = match($report['status']) {
        'Selesai' => 'selesai',
        'Diproses / Petugas Ditugaskan' => 'diproses',
        'Ditolak' => 'ditolak',
        default => 'menunggu',
    };
?>
    <div class="welcome">
        <div>
            <h1><?= htmlspecialchars($report['code']) ?> · <?= htmlspecialchars($report['title']) ?></h1>
            <p>Kecamatan <?= htmlspecialchars($report['district'] ?? '-') ?> · Dibuat <?= date('d M Y H:i', strtotime($report['created_at'])) ?></p>
        </div>
        <span class="status large <?= $stClass ?>"><?= htmlspecialchars($report['status']) ?></span>
    </div>

    <div class="two-col detail-grid">
        <div class="panel">
            <h3>Informasi Detail Laporan</h3>
            <dl>
                <dt>Kode Laporan</dt>
                <dd><b class="code"><?= htmlspecialchars($report['code']) ?></b></dd>
                <dt>Pelapor</dt>
                <dd><?= htmlspecialchars(Controller::maskName($report['reporter'])) ?></dd>
                <dt>Status Saat Ini</dt>
                <dd><span class="status <?= $stClass ?>"><?= htmlspecialchars($report['status']) ?></span></dd>
                <dt>Kategori</dt>
                <dd><?= htmlspecialchars($report['category']) ?></dd>
                <dt>Kecamatan</dt>
                <dd><?= htmlspecialchars($report['district'] ?? '-') ?></dd>
                <dt>Alamat</dt>
                <dd><?= htmlspecialchars($report['address']) ?></dd>
                <dt>Petugas / Armada</dt>
                <dd><?= htmlspecialchars($report['officer'] ?? 'Belum ditugaskan') ?></dd>
                <?php if ($report['status'] === 'Ditolak' && $report['admin_note']): ?>
                    <dt>Alasan Penolakan</dt>
                    <dd style="color:#a5332a;font-weight:600;"><?= htmlspecialchars($report['admin_note']) ?></dd>
                <?php endif; ?>
                <?php if ($report['status'] === 'Selesai'): ?>
                    <dt>Volume Diangkut</dt>
                    <dd><b><?= htmlspecialchars((string)$report['handled_volume']) ?> <?= htmlspecialchars($report['handled_unit'] ?? 'kg') ?></b></dd>
                    <dt>Waktu Selesai</dt>
                    <dd><?= $report['completed_at'] ? date('d M Y H:i', strtotime($report['completed_at'])) : '-' ?></dd>
                <?php endif; ?>
            </dl>
            <?php if ($report['photo']): ?>
                <div style="margin-top:16px">
                    <small class="muted">Foto Awal Laporan:</small><br>
                    <img class="report-photo" src="<?= BASE_URL ?>/uploads?file=<?= rawurlencode($report['photo']) ?>" alt="Foto laporan">
                </div>
            <?php endif; ?>
            <?php if (!empty($report['completion_photo'])): ?>
                <div style="margin-top:16px">
                    <small class="muted">Foto Bukti Setelah Dibersihkan:</small><br>
                    <img class="report-photo" src="<?= BASE_URL ?>/uploads?file=<?= rawurlencode($report['completion_photo']) ?>" alt="Foto bukti selesai">
                </div>
            <?php endif; ?>
        </div>

        <div class="panel">
            <h3>Timeline Progres Real-Time</h3>
            <div class="timeline">
                <?php foreach ($history as $h): ?>
                    <div class="timeline-item">
                        <b><?= htmlspecialchars($h['status']) ?></b>
                        <p><?= htmlspecialchars($h['note'] ?? '') ?></p>
                        <small><?= htmlspecialchars(($h['role'] ?? '') === 'masyarakat' ? Controller::maskName($h['name']) : $h['name']) ?> · <?= date('d M Y H:i', strtotime($h['created_at'])) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if (!$isLoggedIn): ?>
    </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
