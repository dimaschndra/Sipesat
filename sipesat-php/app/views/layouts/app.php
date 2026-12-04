<?php
require __DIR__ . '/header.php';
$user = $_SESSION['user'];
$reqUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($reqUri, PHP_URL_PATH) ?: '/';
$petugasList = (new User())->fieldUsers('petugas');
?>
<aside class="sidebar">
    <a class="brand" href="<?= BASE_URL ?>/">
        <span class="brand-icon">♻</span>
        <span>SIPESAT<small>Kota Bandar Lampung</small></span>
    </a>

    <nav class="sidebar-nav">
        <a class="nav-item <?= $path === '/' ? 'active' : '' ?>" href="<?= BASE_URL ?>/">
            <span class="nav-ico">⊞</span><span>Dashboard</span>
        </a>

        <?php if ($user['role'] === 'masyarakat'): ?>
            <a class="nav-item <?= $path === '/laporan/tambah' ? 'active' : '' ?>" href="<?= BASE_URL ?>/laporan/tambah">
                <span class="nav-ico">＋</span><span>Buat Laporan</span>
            </a>
            <a class="nav-item <?= $path === '/cek-status' ? 'active' : '' ?>" href="<?= BASE_URL ?>/cek-status">
                <span class="nav-ico">⌕</span><span>Cek Status</span>
            </a>
            <a class="nav-item <?= $path === '/laporan' ? 'active' : '' ?>" href="<?= BASE_URL ?>/laporan">
                <span class="nav-ico">▤</span><span>Laporan Saya</span>
            </a>
        <?php elseif ($user['role'] === 'admin'): ?>
            <a class="nav-item <?= str_starts_with($path, '/laporan') ? 'active' : '' ?>" href="<?= BASE_URL ?>/laporan">
                <span class="nav-ico">☑</span><span>Verifikasi &amp; Laporan</span>
            </a>
            <a class="nav-item <?= $path === '/timbulan' ? 'active' : '' ?>" href="<?= BASE_URL ?>/timbulan">
                <span class="nav-ico">▥</span><span>Input Data Timbulan</span>
            </a>
            <a class="nav-item <?= $path === '/cek-status' ? 'active' : '' ?>" href="<?= BASE_URL ?>/cek-status">
                <span class="nav-ico">⌕</span><span>Cek Status Tiket</span>
            </a>
        <?php else: ?>
            <a class="nav-item <?= str_starts_with($path, '/laporan') ? 'active' : '' ?>" href="<?= BASE_URL ?>/laporan">
                <span class="nav-ico">▤</span><span>Tugas Lapangan</span>
            </a>
            <a class="nav-item <?= $path === '/cek-status' ? 'active' : '' ?>" href="<?= BASE_URL ?>/cek-status">
                <span class="nav-ico">⌕</span><span>Cek Status Tiket</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-bottom">
        <div class="avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
        <div class="user-mini">
            <b><?= htmlspecialchars($user['name']) ?></b>
            <small>
                <?= $user['role'] === 'masyarakat' ? 'Masyarakat / Publik' : ($user['role'] === 'admin' ? 'Admin DLH Kota' : 'Petugas Lapangan') ?>
            </small>
        </div>
        <a class="logout" href="<?= BASE_URL ?>/logout" title="Keluar">›</a>
    </div>
</aside>

<main class="main">
    <header class="topbar">
        <div class="topbar-left">
            <h2><?= htmlspecialchars($title ?? 'Dashboard') ?></h2>
        </div>
        <div class="role-switcher-wrap">
            <span class="role-label">Role Switcher</span>
            <div class="role-switcher">
                <a class="role-btn <?= $user['role'] === 'masyarakat' ? 'active' : '' ?>" href="<?= BASE_URL ?>/switch-role?role=masyarakat">Masyarakat / Publik</a>
                <a class="role-btn <?= $user['role'] === 'admin' ? 'active' : '' ?>" href="<?= BASE_URL ?>/switch-role?role=admin">Admin DLH Kota</a>
                <a class="role-btn <?= $user['role'] === 'petugas' ? 'active' : '' ?>" href="<?= BASE_URL ?>/switch-role?role=petugas">Petugas Lapangan</a>
            </div>
            <?php if ($user['role'] === 'petugas' && count($petugasList) > 1): ?>
                <form method="get" action="<?= BASE_URL ?>/switch-role" class="petugas-select-form">
                    <input type="hidden" name="role" value="petugas">
                    <select name="user_id" onchange="this.form.submit()" title="Pilih Akun Petugas Lapangan">
                        <?php foreach ($petugasList as $po): ?>
                            <option value="<?= $po['id'] ?>" <?= (int)$user['id'] === (int)$po['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($po['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>
        </div>
    </header>
    <section class="content">
        <?php if (!empty($_SESSION['flash'])):
            $fl = $_SESSION['flash'];
            unset($_SESSION['flash']);
            $msg = is_array($fl) ? $fl['message'] : $fl;
            $type = is_array($fl) ? ($fl['type'] ?? 'success') : 'success';
        ?>
            <div class="flash <?= htmlspecialchars($type) ?>"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
