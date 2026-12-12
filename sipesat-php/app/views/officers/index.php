<?php require __DIR__ . '/../layouts/app.php'; ?>
<div class="welcome">
    <div>
        <h1>Kelola Petugas &amp; Armada Lapangan</h1>
        <p>Tambah petugas atau armada baru, perbarui data, dan aktifkan/nonaktifkan petugas untuk penugasan laporan.</p>
    </div>
</div>

<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);">
    <div class="stat-card">
        <div class="stat-top"><span>Total Petugas / Armada</span><i>▤</i></div>
        <strong><?= $officerStats['total'] ?></strong>
        <small>Terdaftar di sistem DLH</small>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Petugas Aktif</span><i class="green">✓</i></div>
        <strong><?= $officerStats['active'] ?></strong>
        <small>Siap menerima penugasan</small>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Petugas Nonaktif</span><i class="orange">◷</i></div>
        <strong><?= $officerStats['inactive'] ?></strong>
        <small>Tidak muncul di daftar penugasan</small>
    </div>
</div>

<div class="form-center-wrap">
    <div class="panel form-panel">
        <div class="panel-head">
            <div>
                <h3><?= $editOfficer ? 'Edit Petugas / Armada: ' . htmlspecialchars($editOfficer['name']) : 'Tambah Petugas / Armada Baru' ?></h3>
                <p><?= $editOfficer ? 'Perbarui informasi petugas atau kosongkan kata sandi jika tidak ingin mengubahnya.' : 'Petugas baru otomatis berstatus Aktif dan dapat langsung ditugaskan pada laporan.' ?></p>
            </div>
            <span class="pill"><?= $editOfficer ? 'Mode Edit' : 'Tambah Baru' ?></span>
        </div>

        <form method="post" action="<?= BASE_URL ?><?= $editOfficer ? '/petugas/update' : '/petugas/simpan' ?>" class="form-grid">
            <?php if ($editOfficer): ?>
                <input type="hidden" name="id" value="<?= $editOfficer['id'] ?>">
            <?php endif; ?>
            <div class="field">
                <label>Nama Petugas / Armada *</label>
                <input name="name" required value="<?= htmlspecialchars($editOfficer['name'] ?? $old['name'] ?? '') ?>" placeholder="Contoh: Armada 03 - Dedi Kurniawan">
            </div>
            <div class="field">
                <label>Email Akun Petugas *</label>
                <input type="email" name="email" required value="<?= htmlspecialchars($editOfficer['email'] ?? $old['email'] ?? '') ?>" placeholder="armada03@sipesat.test">
            </div>
            <div class="field">
                <label>No. Telepon / WhatsApp</label>
                <input name="phone" value="<?= htmlspecialchars($editOfficer['phone'] ?? $old['phone'] ?? '') ?>" placeholder="0812xxxxxxxx">
            </div>
            <div class="field">
                <label>Info Armada / Plat Kendaraan</label>
                <input name="vehicle_info" value="<?= htmlspecialchars($editOfficer['vehicle_info'] ?? $old['vehicle_info'] ?? '') ?>" placeholder="Contoh: Truk Compactor BE 8099 AB">
            </div>
            <div class="field full">
                <label>Kata Sandi <?= $editOfficer ? '(opsional — isi jika ingin mengganti)' : '* (minimal 6 karakter)' ?></label>
                <input type="password" name="password" <?= $editOfficer ? '' : 'required minlength="6"' ?> placeholder="<?= $editOfficer ? 'Biarkan kosong jika tidak diubah' : 'Minimal 6 karakter' ?>">
            </div>
            <div class="field full form-actions">
                <?php if ($editOfficer): ?>
                    <a class="btn light" href="<?= BASE_URL ?>/petugas">Batal Edit</a>
                    <button type="submit" class="btn primary">Simpan Perubahan →</button>
                <?php else: ?>
                    <button type="submit" class="btn primary">＋ Tambah Petugas / Armada</button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="filter-tabs">
    <a class="filter-tab <?= $statusFilter === null ? 'active' : '' ?>" href="<?= BASE_URL ?>/petugas">Semua (<?= $officerStats['total'] ?>)</a>
    <a class="filter-tab <?= $statusFilter === 'active' ? 'active' : '' ?>" href="<?= BASE_URL ?>/petugas?status=active">Petugas Aktif (<?= $officerStats['active'] ?>)</a>
    <a class="filter-tab <?= $statusFilter === 'inactive' ? 'active' : '' ?>" href="<?= BASE_URL ?>/petugas?status=inactive">Petugas Nonaktif (<?= $officerStats['inactive'] ?>)</a>
</div>

<div class="panel">
    <div class="panel-head">
        <div>
            <h3>Daftar Petugas &amp; Armada</h3>
            <p>Petugas yang dinonaktifkan tidak dapat menerima tugas baru dan tidak dapat login.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nama Petugas / Armada</th>
                    <th>Email &amp; Kontak</th>
                    <th>Armada / Kendaraan</th>
                    <th>Tugas Aktif / Selesai</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($officers as $o):
                    $isActive = ((int)$o['is_active']) === 1;
                ?>
                    <tr>
                        <td><b><?= htmlspecialchars($o['name']) ?></b></td>
                        <td>
                            <?= htmlspecialchars($o['email']) ?>
                            <?php if (!empty($o['phone'])): ?>
                                <small class="subline"><?= htmlspecialchars($o['phone']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($o['vehicle_info'] ?: '-') ?></td>
                        <td>
                            <span class="status diproses"><?= (int)$o['active_tasks'] ?> Diproses</span>
                            <span class="status selesai"><?= (int)$o['completed_tasks'] ?> Selesai</span>
                        </td>
                        <td>
                            <span class="status <?= $isActive ? 'selesai' : 'ditolak' ?>">
                                <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td>
                            <div style="display:flex;gap:8px;align-items:center;">
                                <a class="btn light" style="min-height:34px;padding:6px 12px;font-size:12.5px;" href="<?= BASE_URL ?>/petugas?edit=<?= $o['id'] ?>">Edit</a>
                                <form method="post" action="<?= BASE_URL ?>/petugas/toggle" style="margin:0;">
                                    <input type="hidden" name="id" value="<?= $o['id'] ?>">
                                    <button type="submit" class="btn <?= $isActive ? 'danger' : 'primary' ?>" style="min-height:34px;padding:6px 12px;font-size:12.5px;">
                                        <?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$officers): ?>
                    <tr><td colspan="6" class="empty">Tidak ada data petugas / armada pada filter ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
