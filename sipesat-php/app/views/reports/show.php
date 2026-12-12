<?php
require __DIR__ . '/../layouts/app.php';
$stClass = match($report['status']) {
    'Selesai' => 'selesai',
    'Diproses / Petugas Ditugaskan' => 'diproses',
    'Ditolak' => 'ditolak',
    default => 'menunggu',
};
?>
<div class="welcome">
    <div>
        <h1><?= htmlspecialchars($report['title']) ?></h1>
        <p><b class="code"><?= htmlspecialchars($report['code']) ?></b> · Kec. <?= htmlspecialchars($report['district'] ?? '-') ?> · Dibuat <?= date('d M Y H:i', strtotime($report['created_at'])) ?></p>
    </div>
    <span class="status large <?= $stClass ?>"><?= htmlspecialchars($report['status']) ?></span>
</div>

<div class="two-col detail-grid">
    <div class="panel">
        <h3>Informasi Laporan</h3>
        <dl>
            <dt>Kode Laporan</dt>
            <dd><b class="code"><?= htmlspecialchars($report['code']) ?></b></dd>
            <dt>Pelapor</dt>
            <dd><?= htmlspecialchars(Controller::maskName($report['reporter'])) ?></dd>
            <dt>Kategori</dt>
            <dd><?= htmlspecialchars($report['category']) ?></dd>
            <dt>Kecamatan</dt>
            <dd><?= htmlspecialchars($report['district'] ?? '-') ?></dd>
            <dt>Alamat</dt>
            <dd><?= htmlspecialchars($report['address']) ?></dd>
            <dt>Koordinat GIS</dt>
            <dd><?= $report['latitude'] !== null ? htmlspecialchars($report['latitude'] . ', ' . $report['longitude']) : '-' ?></dd>
            <dt>Deskripsi</dt>
            <dd><?= nl2br(htmlspecialchars($report['description'])) ?></dd>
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
                <small class="muted">Foto Awal Kondisi Sampah:</small><br>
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
        <h3>Riwayat &amp; Timeline Status</h3>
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

<?php if ($user['role'] === 'admin' && $report['status'] === 'Menunggu Verifikasi'): ?>
    <div class="panel">
        <div class="panel-head">
            <div>
                <h3>Verifikasi &amp; Penugasan (Admin DLH Kota)</h3>
                <p>Pilih Setujui untuk menugaskan Petugas Lapangan / Armada, atau Tolak dengan alasan yang jelas.</p>
            </div>
            <span class="pill">Menunggu Verifikasi</span>
        </div>
        <div class="action-split">
            <form method="post" action="<?= BASE_URL ?>/laporan/verifikasi" class="action-box">
                <input type="hidden" name="id" value="<?= $report['id'] ?>">
                <input type="hidden" name="decision" value="approve">
                <h4>✓ Setujui &amp; Tugaskan Petugas</h4>
                <div class="field" style="margin-bottom:10px">
                    <label>Pilih Petugas Lapangan / Armada *</label>
                    <select name="officer_id" required>
                        <option value="">-- Pilih Petugas / Armada --</option>
                        <?php foreach ($officers as $o): ?>
                            <option value="<?= $o['id'] ?>"><?= htmlspecialchars($o['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="margin-bottom:12px">
                    <label>Catatan Penugasan (opsional)</label>
                    <input name="note" placeholder="Arahan untuk petugas lapangan">
                </div>
                <button type="submit" class="btn primary">Setujui &amp; Tugaskan →</button>
            </form>

            <form method="post" action="<?= BASE_URL ?>/laporan/verifikasi" class="action-box">
                <input type="hidden" name="id" value="<?= $report['id'] ?>">
                <input type="hidden" name="decision" value="reject">
                <h4>✕ Tolak Laporan</h4>
                <div class="field" style="margin-bottom:12px">
                    <label>Alasan Penolakan * (wajib diisi)</label>
                    <textarea name="note" rows="3" required placeholder="Contoh: Lokasi di luar kewenangan / foto tidak jelas / laporan duplikat"></textarea>
                </div>
                <button type="submit" class="btn danger">Tolak Laporan</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php if ($user['role'] === 'petugas' && $report['status'] === 'Diproses / Petugas Ditugaskan' && (int)$report['assigned_to'] === (int)$user['id']): ?>
    <div class="panel">
        <div class="panel-head">
            <div>
                <h3>Tindak Lanjut &amp; Penyelesaian Tugas (Petugas Lapangan)</h3>
                <p>Unggah foto bukti setelah lokasi dibersihkan dan isi perkiraan volume sampah yang diangkut.</p>
            </div>
            <span class="pill">Diproses / Petugas Ditugaskan</span>
        </div>
        <form method="post" action="<?= BASE_URL ?>/laporan/progres" enctype="multipart/form-data" class="form-grid">
            <input type="hidden" name="id" value="<?= $report['id'] ?>">
            <div class="field">
                <label>Perkiraan Volume Sampah Diangkut *</label>
                <input type="number" step="0.01" min="0.01" name="handled_volume" required placeholder="Contoh: 250 atau 1.5">
            </div>
            <div class="field">
                <label>Satuan Volume *</label>
                <select name="handled_unit" required>
                    <option value="kg">Kilogram (kg)</option>
                    <option value="ton">Ton (ton)</option>
                </select>
            </div>
            <div class="field full">
                <label>Foto Bukti Setelah Dibersihkan * (JPG/PNG/WEBP, maks. 3 MB)</label>
                <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" required data-preview-target="officer-photo-preview">
                <div class="photo-preview-wrap" id="officer-photo-preview">
                    <img src="" alt="Preview foto bukti">
                </div>
            </div>
            <div class="field full">
                <label>Catatan Lapangan (opsional)</label>
                <textarea name="note" rows="3" placeholder="Contoh: Lokasi sudah dibersihkan tuntas dan diangkut ke TPA Bakung."></textarea>
            </div>
            <div class="field full form-actions">
                <button type="submit" class="btn primary">✓ Tandai Selesai</button>
            </div>
        </form>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
