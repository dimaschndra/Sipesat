<?php require __DIR__ . '/../layouts/header.php'; ?>
<div class="login-wrap">
    <div class="login-card">
        <div class="login-brand">
            <span class="brand-icon">♻</span>
            <h1>SIPESAT</h1>
            <p>Sistem Informasi Pengelolaan Sampah Terpadu</p>
        </div>
        <h2>Daftar Akun Masyarakat</h2>
        <p class="muted">Buat akun untuk melaporkan timbunan sampah secara valid dan terverifikasi.</p>
        <?php if (!empty($_SESSION['flash'])):
            $fl = $_SESSION['flash'];
            unset($_SESSION['flash']);
            $msg = is_array($fl) ? $fl['message'] : $fl;
            $type = is_array($fl) ? ($fl['type'] ?? 'success') : 'success';
        ?>
            <div class="flash <?= htmlspecialchars($type) ?>" style="margin-top:14px;"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        <form method="post" action="<?= BASE_URL ?>/register">
            <label>Nama Lengkap *</label>
            <input name="name" required value="<?= htmlspecialchars($old['name'] ?? '') ?>" placeholder="Contoh: Budi Santoso">
            <label>Email *</label>
            <input type="email" name="email" required value="<?= htmlspecialchars($old['email'] ?? '') ?>" placeholder="nama@email.com">
            <label>Kata Sandi * (minimal 6 karakter)</label>
            <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter">
            <label>Konfirmasi Kata Sandi *</label>
            <input type="password" name="password_confirm" required minlength="6" placeholder="Ulangi kata sandi">
            <button type="submit" class="btn primary full">Daftar &amp; Mulai Melapor →</button>
        </form>
        <div style="margin-top:18px;display:flex;justify-content:space-between;font-size:13.5px;">
            <a href="<?= BASE_URL ?>/" class="text-link">← Beranda</a>
            <a href="<?= BASE_URL ?>/login" class="text-link">Sudah punya akun? Masuk</a>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
