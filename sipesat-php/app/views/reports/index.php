<?php require __DIR__ . '/../layouts/app.php'; ?>
<div class="welcome">
    <div>
        <h1>
            <?php if ($user['role'] === 'masyarakat'): ?>
                Laporan Saya
            <?php elseif ($user['role'] === 'petugas'): ?>
                Tugas Lapangan Saya (Diproses / Petugas Ditugaskan)
            <?php else: ?>
                Daftar &amp; Verifikasi Laporan
            <?php endif; ?>
        </h1>
        <p>
            <?php if ($user['role'] === 'petugas'): ?>
                Hanya menampilkan laporan berstatus <b>Diproses / Petugas Ditugaskan</b> yang ditugaskan kepada Anda.
            <?php else: ?>
                Kelola dan pantau perkembangan laporan sampah secara real-time.
            <?php endif; ?>
        </p>
    </div>
    <?php if ($user['role'] === 'masyarakat'): ?>
        <a class="btn primary" href="<?= BASE_URL ?>/laporan/tambah">＋ Buat Laporan</a>
    <?php endif; ?>
</div>

<?php if ($user['role'] === 'admin'): ?>
    <div class="filter-tabs">
        <?php
        $tabs = [
            '' => 'Semua Laporan',
            'Menunggu Verifikasi' => 'Menunggu Verifikasi',
            'Diproses / Petugas Ditugaskan' => 'Diproses / Petugas Ditugaskan',
            'Selesai' => 'Selesai',
            'Ditolak' => 'Ditolak',
        ];
        foreach ($tabs as $val => $label):
            $isActive = ($statusFilter ?? '') === $val;
            $href = $val === '' ? BASE_URL . '/laporan' : BASE_URL . '/laporan?status=' . urlencode($val);
        ?>
            <a class="filter-tab <?= $isActive ? 'active' : '' ?>" href="<?= $href ?>"><?= htmlspecialchars($label) ?></a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode Laporan</th>
                    <th>Pelapor</th>
                    <th>Judul &amp; Kecamatan</th>
                    <th>Kategori</th>
                    <th>Petugas</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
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
                        <td><?= htmlspecialchars(Controller::maskName($r['reporter'])) ?></td>
                        <td>
                            <b><?= htmlspecialchars($r['title']) ?></b>
                            <small class="subline">Kec. <?= htmlspecialchars($r['district'] ?? '-') ?></small>
                        </td>
                        <td><?= htmlspecialchars($r['category']) ?></td>
                        <td><?= htmlspecialchars($r['officer'] ?? '-') ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
                        <td><span class="status <?= $stClass ?>"><?= htmlspecialchars($r['status']) ?></span></td>
                        <td><a class="text-link" href="<?= BASE_URL ?>/laporan/detail?id=<?= $r['id'] ?>">Detail →</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$reports): ?>
                    <tr>
                        <td colspan="8" class="empty">
                            <?= $user['role'] === 'petugas' ? 'Tidak ada tugas berstatus Diproses / Petugas Ditugaskan saat ini.' : 'Belum ada data laporan.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
