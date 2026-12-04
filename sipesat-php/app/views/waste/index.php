<?php require __DIR__ . '/../layouts/app.php'; ?>
<div class="welcome">
    <div>
        <h1>Input Data Timbulan Harian (Admin DLH Kota)</h1>
        <p>Standarisasi pencatatan timbulan dan penanganan sampah harian dalam satuan konsisten <b>ton/hari</b>.</p>
    </div>
</div>

<div class="form-center-wrap">
    <div class="panel form-panel">
        <div class="panel-head">
            <div>
                <h3>Form Input Data Timbulan Harian</h3>
                <p>Data yang disimpan langsung memperbarui grafik dan tabel pada Dashboard Data Terstandar di halaman Publik.</p>
            </div>
            <span class="pill">Satuan: ton/hari</span>
        </div>

        <form method="post" action="<?= BASE_URL ?>/timbulan/simpan" class="form-grid" id="waste-form">
            <div class="field">
                <label>Tanggal Pencatatan *</label>
                <input type="date" name="report_date" required value="<?= htmlspecialchars($old['report_date'] ?? date('Y-m-d')) ?>">
            </div>
            <div class="field">
                <label>Kecamatan (Bandar Lampung) *</label>
                <select name="district" required>
                    <option value="">-- Pilih kecamatan --</option>
                    <?php foreach ($districts as $d): ?>
                        <option value="<?= htmlspecialchars($d) ?>" <?= ($old['district'] ?? '') === $d ? 'selected' : '' ?>>
                            <?= htmlspecialchars($d) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Sumber Sampah *</label>
                <select name="source" required>
                    <option value="">-- Pilih sumber sampah --</option>
                    <?php foreach ($sources as $src): ?>
                        <option value="<?= htmlspecialchars($src) ?>" <?= ($old['source'] ?? '') === $src ? 'selected' : '' ?>>
                            <?= htmlspecialchars($src) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Volume Timbulan (ton/hari) *</label>
                <input type="number" step="0.01" min="0" name="generation_ton" id="gen-ton" required value="<?= htmlspecialchars($old['generation_ton'] ?? '') ?>" placeholder="Contoh: 35.50">
            </div>
            <div class="field">
                <label>Volume Tertangani (ton/hari) *</label>
                <input type="number" step="0.01" min="0" name="handled_ton" id="han-ton" required value="<?= htmlspecialchars($old['handled_ton'] ?? '') ?>" placeholder="Contoh: 32.00">
            </div>
            <div class="field">
                <label>Catatan Indikator</label>
                <input name="indicator_note" id="ind-note" value="<?= htmlspecialchars($old['indicator_note'] ?? '') ?>" placeholder="Wajib diisi jika Volume Tertangani > Volume Timbulan">
            </div>

            <?php if (!empty($needConfirm)): ?>
                <div class="field full">
                    <label class="confirm-box">
                        <input type="checkbox" name="confirm_exceed" value="1" required>
                        <span><b>Konfirmasi Konsistensi:</b> Saya memverifikasi bahwa Volume Tertangani lebih besar dari Volume Timbulan (misalnya karena pengangkutan residu/tumpukan hari sebelumnya) dan tetap ingin menyimpan data ini.</span>
                    </label>
                </div>
            <?php endif; ?>

            <div class="field full form-actions">
                <button type="submit" class="btn primary">Simpan &amp; Publikasikan Data →</button>
            </div>
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <div>
            <h3>Riwayat Data Timbulan Terstandar</h3>
            <p>Total <?= (int)$totals['count_records'] ?> pencatatan · Timbulan: <?= $totals['total_generation'] ?> ton · Tertangani: <?= $totals['total_handled'] ?> ton (<?= $totals['handled_pct'] ?>%)</p>
        </div>
        <div style="display:flex;gap:12px;align-items:center">
            <a href="<?= BASE_URL ?>/#data-terstandar">Lihat di Dashboard Publik ↗</a>
            <a class="btn btn-export" href="<?= BASE_URL ?>/timbulan/export-csv">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Export CSV</span>
            </a>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kecamatan</th>
                    <th>Sumber Sampah</th>
                    <th>Timbulan (ton/hari)</th>
                    <th>Tertangani (ton/hari)</th>
                    <th>Catatan Indikator</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $rec): ?>
                    <tr>
                        <td><?= htmlspecialchars($rec['report_date']) ?></td>
                        <td><b><?= htmlspecialchars($rec['district']) ?></b></td>
                        <td><?= htmlspecialchars($rec['source']) ?></td>
                        <td><?= number_format((float)$rec['generation_ton'], 2) ?> ton</td>
                        <td><?= number_format((float)$rec['handled_ton'], 2) ?> ton</td>
                        <td><?= htmlspecialchars($rec['indicator_note'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$records): ?>
                    <tr><td colspan="6" class="empty">Belum ada data timbulan harian.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.getElementById('waste-form')?.addEventListener('submit', function(e) {
    const gen = parseFloat(document.getElementById('gen-ton').value || '0');
    const han = parseFloat(document.getElementById('han-ton').value || '0');
    const note = (document.getElementById('ind-note').value || '').trim();
    const confirmBox = this.querySelector('input[name="confirm_exceed"]');
    if (han > gen && note === '' && (!confirmBox || !confirmBox.checked)) {
        const ok = confirm(
            'Peringatan Konsistensi (ton/hari):\n' +
            'Volume Tertangani (' + han + ' ton) melebihi Volume Timbulan (' + gen + ' ton) tanpa Catatan Indikator.\n\n' +
            'Klik OK untuk tetap melanjutkan ke konfirmasi server, atau Cancel untuk mengisi catatan.'
        );
        if (!ok) {
            e.preventDefault();
        }
    }
});
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
