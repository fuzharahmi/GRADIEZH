<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$userName = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Guru';
$initial = strtoupper(substr($userName, 0, 1));
?>
<nav class="sidebar">
    <div class="sidebar-brand">
        <svg class="brand-logo" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg">
            <circle cx="30" cy="30" r="28" fill="none" stroke="#3A8DFF" stroke-width="1" stroke-dasharray="4 4" opacity="0.4"/>
            <ellipse cx="30" cy="30" rx="26" ry="10" fill="none" stroke="#3A8DFF" stroke-width="0.8" opacity="0.3" transform="rotate(-20 30 30)"/>
            <text x="30" y="38" text-anchor="middle" fill="#3A8DFF" font-family="Poppins" font-weight="800" font-size="28">G</text>
            <line x1="18" y1="40" x2="42" y2="20" stroke="#60a5fa" stroke-width="1.5" stroke-linecap="round" opacity="0.6"/>
            <circle cx="42" cy="20" r="2.5" fill="#ffa502"/>
        </svg>
        <h2>GRADIEZH</h2>
    </div>
    <div class="sidebar-nav">
        <a href="dashboard_guru.php" class="<?= $currentPage=='dashboard_guru.php'?'active':'' ?>">
            <span class="nav-icon">🏠</span> Home
        </a>
        <a href="manajemen_soal.php" class="<?= $currentPage=='manajemen_soal.php'?'active':'' ?>">
            <span class="nav-icon">📋</span> Manajemen Soal
        </a>
        <a href="data_nilai.php" class="<?= $currentPage=='data_nilai.php'?'active':'' ?>">
            <span class="nav-icon">📊</span> Data Nilai
        </a>
        <a href="statistik.php" class="<?= $currentPage=='statistik.php'?'active':'' ?>">
            <span class="nav-icon">🏆</span> Statistik
        </a>
        <a href="kalkulator.php" class="<?= $currentPage=='kalkulator.php'?'active':'' ?>">
            <span class="nav-icon">🧮</span> Kalkulator
        </a>
    </div>
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><?= $initial ?></div>
            <div>
                <div class="user-name"><?= htmlspecialchars($userName) ?></div>
                <div class="user-role">Guru</div>
            </div>
        </div>
        <a href="logout.php" class="btn-logout">🚪 Keluar</a>
    </div>
</nav>
