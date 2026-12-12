<?php
require __DIR__ . '/header.php';
$user = $_SESSION['user'];
$reqUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($reqUri, PHP_URL_PATH) ?: '/';
$roleLabel = $user['role'] === 'masyarakat' ? 'Masyarakat / Publik' : ($user['role'] === 'admin' ? 'Admin DLH Kota' : 'Petugas Lapangan');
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
            <a class="nav-item <?= str_starts_with($path, '/petugas') ? 'active' : '' ?>" href="<?= BASE_URL ?>/petugas">
                <span class="nav-ico">👥</span><span>Kelola Petugas / Armada</span>
            </a>
            <a class="nav-item <?= $path === '/cek-status' ? 'active' : '' ?>" href="<?= BASE_URL ?>/cek-status">
                <span class="nav-ico">⌕</span><span>Lacak Progres Laporan</span>
            </a>
        <?php else: ?>
            <a class="nav-item <?= str_starts_with($path, '/laporan') ? 'active' : '' ?>" href="<?= BASE_URL ?>/laporan">
                <span class="nav-ico">▤</span><span>Tugas Lapangan</span>
            </a>
            <a class="nav-item <?= $path === '/cek-status' ? 'active' : '' ?>" href="<?= BASE_URL ?>/cek-status">
                <span class="nav-ico">⌕</span><span>Lacak Progres Laporan</span>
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
        <a class="logout" href="<?= BASE_URL ?>/logout" title="Keluar / Logout" aria-label="Keluar / Logout">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
        </a>
    </div>
</aside>

<main class="main">
    <header class="topbar">
        <div class="topbar-left">
            <h2><?= htmlspecialchars($title ?? 'Dashboard') ?></h2>
        </div>
        <div class="role-switcher-wrap">
            <span class="pill" style="display:inline-flex;align-items:center;gap:8px;padding:8px 14px;font-size:13.5px;">
                <span style="width:8px;height:8px;border-radius:50%;background:#197a46;display:inline-block;"></span>
                <?= htmlspecialchars($roleLabel) ?> · <?= htmlspecialchars($user['name']) ?>
            </span>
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
