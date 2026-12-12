<?php require __DIR__ . '/../layouts/header.php'; ?>
<div class="login-wrap">
    <div class="login-card">
        <div class="login-brand">
            <span class="brand-icon">♻</span>
            <h1>SIPESAT</h1>
            <p>Sistem Informasi Pengelolaan Sampah Terpadu</p>
        </div>
        <h2>Masuk ke SIPESAT</h2>
        <p class="muted">Masuk untuk membuat laporan sampah atau mengelola tindak lanjut laporan.</p>
        <?php if (!empty($_SESSION['flash'])):
            $fl = $_SESSION['flash'];
            unset($_SESSION['flash']);
            $msg = is_array($fl) ? $fl['message'] : $fl;
            $type = is_array($fl) ? ($fl['type'] ?? 'success') : 'success';
        ?>
            <div class="flash <?= htmlspecialchars($type) ?>" style="margin-top:14px;"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        <form method="post" action="<?= BASE_URL ?>/login">
            <label>Email</label>
            <input type="email" name="email" placeholder="nama@email.com" required>
            <label>Kata sandi</label>
            <input type="password" name="password" placeholder="Masukkan kata sandi" required>
            <button type="submit" class="btn primary full">Masuk ke SIPESAT →</button>
        </form>
        <div style="margin-top:16px;display:flex;justify-content:space-between;font-size:13.5px;">
            <a href="<?= BASE_URL ?>/" class="text-link">← Beranda</a>
            <a href="<?= BASE_URL ?>/register" class="text-link">Daftar Akun Masyarakat →</a>
        </div>
        <div class="demo">
            <b>Akun Demo (Password: <code>password</code>)</b><br>
            Admin DLH: <code>admin@sipesat.test</code><br>
            Petugas 1: <code>petugas@sipesat.test</code><br>
            Petugas 2: <code>petugas2@sipesat.test</code><br>
            Masyarakat: <code>warga@sipesat.test</code>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
