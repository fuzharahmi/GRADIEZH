<?php require_once __DIR__ . '/koneksi.php'; ?>
<aside class="sidebar">
    <a class="sidebar-brand" href="dashboard_guru.php" aria-label="Gradiezh Home">
        <span class="logo-mark small">
            <span class="logo-letter">G</span>
            <i class="axis-x"></i>
            <i class="axis-y"></i>
            <i class="slope-line"></i>
            <i class="orbit-line"></i>
            <i class="planet-dot"></i>
        </span>
        <span>Gradiezh</span>
    </a>

    <nav class="sidebar-nav">
        <a class="<?= nav_active('dashboard_guru.php'); ?>" href="dashboard_guru.php">Home</a>
        <a class="<?= nav_active('dashboard_guru.php', 'siswa'); ?>" href="dashboard_guru.php?view=siswa">Data Siswa</a>
        <a class="<?= nav_active('dashboard_guru.php', 'soal'); ?>" href="dashboard_guru.php?view=soal">Manajemen Soal</a>
        <a class="<?= nav_active('dashboard_guru.php', 'nilai'); ?>" href="dashboard_guru.php?view=nilai">Data Nilai</a>
        <a class="<?= nav_active('dashboard_guru.php', 'statistik'); ?>" href="dashboard_guru.php?view=statistik">Statistik</a>
        <a class="<?= nav_active('kalkulator.php'); ?>" href="kalkulator.php">Kalkulator</a>
        <a class="<?= nav_active('akun_guru.php'); ?>" href="akun_guru.php">Akun Guru</a>
    </nav>

    <div class="sidebar-user">
        <span><?= e($_SESSION['nama'] ?? 'Guru'); ?></span>
        <small>Guru</small>
    </div>

    <a class="logout-link" href="Gradiezh.php?logout=1">Keluar</a>
</aside>
