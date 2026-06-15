<?php require_once __DIR__ . '/koneksi.php'; ?>
<aside class="sidebar">
    <a class="sidebar-brand" href="dashboard_siswa.php" aria-label="Gradiezh Home">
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
        <a class="<?= nav_active('dashboard_siswa.php'); ?>" href="dashboard_siswa.php">Home</a>
        <a class="<?= nav_active('materi.php'); ?>" href="materi.php">Materi</a>
        <a class="<?= nav_active('contoh.php'); ?>" href="contoh.php">Contoh Soal</a>
        <a class="<?= nav_active('kalkulator.php'); ?>" href="kalkulator.php">Kalkulator</a>
        <a class="<?= nav_active('latihan.php'); ?>" href="latihan.php">Latihan</a>
        <a class="<?= nav_active('riwayat_latihan.php'); ?>" href="riwayat_latihan.php">Riwayat Latihan</a>
        <a class="<?= nav_active('progres_siswa.php'); ?>" href="progress_siswa.php">Progres Belajar</a>
    </nav>

    <div class="sidebar-user">
        <span><?= e($_SESSION['nama'] ?? 'Siswa'); ?></span>
        <small>Siswa</small>
    </div>

    <a class="logout-link" href="Gradiezh.php?logout=1">Keluar</a>
</aside>
