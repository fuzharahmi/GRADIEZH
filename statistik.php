<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') { header('Location: index.php'); exit; }
include 'koneksi.php';

// Class average
$avg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT ROUND(AVG(skor),1) as avg_skor FROM nilai"))['avg_skor'] ?? 0;

// Top 3 highest - get best score per student
$topQ = mysqli_query($conn, "SELECT u.nama, MAX(n.skor) as best_skor FROM nilai n JOIN users u ON n.user_id=u.id GROUP BY n.user_id ORDER BY best_skor DESC LIMIT 3");
$top = [];
while ($r = mysqli_fetch_assoc($topQ)) $top[] = $r;

// Bottom 3 lowest
$bottomQ = mysqli_query($conn, "SELECT u.nama, MAX(n.skor) as best_skor FROM nilai n JOIN users u ON n.user_id=u.id GROUP BY n.user_id ORDER BY best_skor ASC LIMIT 3");
$bottom = [];
while ($r = mysqli_fetch_assoc($bottomQ)) $bottom[] = $r;

$totalSiswa = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM users WHERE role='siswa'"))['c'];
?>
<?php include 'includes/header.php'; ?>

<div class="app-layout">
    <?php include 'includes/sidebar_guru.php'; ?>
    <main class="main-content">
        <div class="page-header fade-in">
            <h1>🏆 Statistik Kelas</h1>
            <p>Analisis performa siswa</p>
        </div>

        <div class="grid-3 fade-in" style="margin-bottom:24px">
            <div class="card stat-card">
                <div class="stat-value"><?= $totalSiswa ?></div>
                <div class="stat-label">Total Siswa</div>
            </div>
            <div class="card stat-card">
                <div class="stat-value"><?= $avg ?></div>
                <div class="stat-label">Rata-rata Kelas</div>
            </div>
            <div class="card stat-card">
                <div class="stat-value"><?= count($top) ?></div>
                <div class="stat-label">Sudah Ujian</div>
            </div>
        </div>

        <div class="grid-2 fade-in">
            <!-- Top 3 -->
            <div class="card">
                <div class="card-title"><span class="icon">🏅</span> Top 3 Nilai Tertinggi</div>
                <?php if (empty($top)): ?>
                    <p class="card-text">Belum ada data nilai</p>
                <?php else: ?>
                    <?php foreach ($top as $i => $t): ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 0;<?= $i<2?'border-bottom:1px solid rgba(255,255,255,0.06)':'' ?>">
                        <div style="display:flex;align-items:center;gap:12px">
                            <span class="rank-badge rank-<?= $i+1 ?>"><?= ['🥇','🥈','🥉'][$i] ?> #<?= $i+1 ?></span>
                            <span><?= htmlspecialchars($t['nama']) ?></span>
                        </div>
                        <strong style="color:var(--success)"><?= $t['best_skor'] ?></strong>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Bottom 3 -->
            <div class="card">
                <div class="card-title"><span class="icon">📉</span> 3 Nilai Terendah</div>
                <?php if (empty($bottom)): ?>
                    <p class="card-text">Belum ada data nilai</p>
                <?php else: ?>
                    <?php foreach ($bottom as $i => $b): ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 0;<?= $i<2?'border-bottom:1px solid rgba(255,255,255,0.06)':'' ?>">
                        <div style="display:flex;align-items:center;gap:12px">
                            <span style="color:var(--dark-gray)">#<?= $i+1 ?></span>
                            <span><?= htmlspecialchars($b['nama']) ?></span>
                        </div>
                        <strong style="color:var(--danger)"><?= $b['best_skor'] ?></strong>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>
