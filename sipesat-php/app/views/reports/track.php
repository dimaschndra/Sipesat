<?php require __DIR__ . '/../layouts/app.php'; ?>
<div class="form-center-wrap">
    <div class="panel form-panel" style="text-align:center;">
        <div class="panel-head" style="justify-content:center;text-align:center;flex-direction:column;">
            <h3>Cek Status Laporan (Pelacakan Tiket)</h3>
            <p>Masukkan Nomor Tiket unik (contoh: <code>TKT-2026-001</code>) untuk memantau timeline progres secara real-time.</p>
        </div>
        <form method="get" action="<?= BASE_URL ?>/cek-status" class="inline-form">
            <input name="code" value="<?= htmlspecialchars($code) ?>" placeholder="Masukkan Nomor Tiket (contoh: TKT-2026-001)" required>
            <button type="submit" class="btn primary" style="min-width:170px;">Lacak Status →</button>
        </form>
    </div>
</div>

<?php if ($code !== '' && !$report): ?>
    <div class="panel">
        <p class="empty">Nomor tiket <b><?= htmlspecialchars($code) ?></b> tidak ditemukan. Pastikan format nomor tiket benar (contoh: <code>TKT-2026-001</code>).</p>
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
            <h3>Informasi Tiket Laporan</h3>
            <dl>
                <dt>Nomor Tiket</dt>
                <dd><b class="code"><?= htmlspecialchars($report['code']) ?></b></dd>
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
                        <small><?= htmlspecialchars($h['name']) ?> · <?= date('d M Y H:i', strtotime($h['created_at'])) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
