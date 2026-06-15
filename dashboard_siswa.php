<?php
require_once __DIR__ . '/koneksi.php';
require_login('siswa');

$progress = progress_percent($koneksi, $_SESSION['user_id']);
$bestScoreVal = best_score($koneksi, $_SESSION['user_id']);
$attemptCount = get_attempt_count($koneksi, $_SESSION['user_id']);
$page_title = 'Dashboard Siswa';
require_once __DIR__ . '/header.php';
?>

<div class="app-shell">
    <?php require_once __DIR__ . '/sidebar_siswa.php'; ?>

    <main class="app-main">
        <section class="topbar">
            <div>
                <p class="eyebrow">Home Siswa</p>
                <h1>Selamat Datang, <?= e($_SESSION['nama']); ?></h1>
                <h2>🚀 Siap mulai petualangan belajarmu hari ini?</h2>
            </div>
            <a class="btn ghost" href="materi.php">Mulai Belajar</a>
        </section>

        <section class="dashboard-grid">
            <article class="info-card wide">
                <p class="eyebrow">Misi belajar</p>
                <h2>Yuk kita pahami gradien dari dasar sampai kamu benar-benar jago! 🎮</h2>
                <p>⚡Kamu akan belajar langkah demi langkah, selesaikan semua level untuk jadi master gradien</p>
                <p>🟢 Level 1: Pelajari konsep dasar dan macam-macam gradien</p>
                <p>🟡 Level 2: Pahami contoh soal</p>
                <p>🔵 Level 3: Gunakan kalkulator untuk membantu belajar</p>
                <p>🔴 Final Level: Taklukkan latihan dan dapatkan nilai terbaik</p>
                <p>Ikuti alur berurutan dari materi, contoh soal, kalkulator, lalu latihan. Setiap level yang kamu selesaikan akan menambah progres belajar kamu</p>
                <p>🎮 Mulai petualangan belajarmu sekarang! 🎮</p>
            </article>

            <article class="info-card">
                <p class="eyebrow">Tujuan</p>
                <h3>Tujuan pembelajaran</h3>
                <ul class="clean-list">
                    <li>Menentukan makna gradien.</li>
                    <li>Mengklasifikasikan macam-macam gradien.</li>
                    <li>Menentukan gradien garis yang melalui titik pusat.</li>
                    <li>Menentukan gradien garis yang melalui dua titik.</li>
                    <li>Menentukan gradien dari persamaan garis.</li>
                    <li>Menganalisis hubungan antara nilai gradien dengan arah garis.</li>
                    <li>Menganalisis hubungan antara besar nilai gradien dengan tingkat kemiringan garis.</li>
                </ul>
            </article>

            <article class="info-card">
                <p class="eyebrow">Petunjuk</p>
                <h3>Ikuti langkah-langkah berikut supaya belajarmu makin mudah dan seru!</h3>
                <ul class="clean-list">
                    <li>Buka dan pelajari materi.</li>
                    <li>Lanjutkan ke contoh soal sesuai materi secara berurutan.</li>
                    <li>Buka contoh soal satu persatu dan coba gunakan kalkulator.</li>
                    <li>Pelajari lagi materi dan contoh soal sebelum memulai latihan.</li>
                    <li>Setelah siap, kerjakan latihan untuk menguji pemahaman dan mendapatkan nilai terbaik.</li>
                </ul>
            </article>

            <article class="info-card" id="progress">
                <p class="eyebrow">Progres belajar</p>
                <h3><?= $progress['percent']; ?>% selesai</h3>
                <div class="progress-bar" aria-label="Progress belajar">
                    <span style="width: <?= $progress['percent']; ?>%"></span>
                </div>
                <p><?= $progress['done']; ?> dari 5 materi telah dibuka.</p>
            </article>

            <article class="info-card">
                <p class="eyebrow">Skor Terbaik</p>
                <h3><?= $bestScoreVal === null ? 'Belum ada' : $bestScoreVal; ?></h3>
                <p>
                    <?php if ($bestScoreVal === null): ?>
                        Kerjakan latihan untuk menyimpan nilai.
                    <?php else: ?>
                        <?= $attemptCount; ?>x percobaan telah dikerjakan.
                    <?php endif; ?>
                </p>
                <?php if ($attemptCount > 0): ?>
                    <a href="riwayat_latihan.php" style="color: var(--cyan); font-size: 0.85rem; font-weight: 700; text-decoration: none;">Lihat Riwayat →</a>
                <?php endif; ?>
            </article>
        </section>

        <section class="quick-actions">
            <a class="action-tile" href="materi.php">
                <strong>MATERI</strong>
                <span>Mulai dari pengertian gradien.</span>
            </a>
            <a class="action-tile" href="contoh.php?id=1">
                <strong>CONTOH SOAL</strong>
                <span>Lihat langkah penyelesaian.</span>
            </a>
            <a class="action-tile" href="kalkulator.php">
                <strong>KALKULATOR</strong>
                <span>Hitung, gambar dan pahami kemiringan garis.</span>
            </a>
            <a class="action-tile" href="latihan.php">
                <strong>LATIHAN</strong>
                <span>Kerjakan 10 soal pilihan ganda.</span>
            </a>
        </section>

        <div class="flow-nav single">
            <a class="btn primary" href="materi.php">Next: Materi</a>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
