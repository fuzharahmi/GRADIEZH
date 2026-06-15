<?php
require_once __DIR__ . '/koneksi.php';

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    session_start();
    flash('success', 'Kamu berhasil keluar.');
    redirect_to('Gradiezh.php');
}

if (logged_in()) {
    redirect_to(role_dashboard($_SESSION['role']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = preg_replace('/\s+/', ' ', trim($_POST['nama'] ?? ''));

    if ($nama === '') {
        flash('error', 'Nama akun siswa wajib diisi.');
        redirect_to('Gradiezh.php');
    }

    $safeNama = mysqli_real_escape_string($koneksi, $nama);
    $userQuery = mysqli_query($koneksi, "SELECT * FROM users WHERE LOWER(nama) = LOWER('$safeNama') AND role = 'siswa' LIMIT 1");
    $user = mysqli_fetch_assoc($userQuery);

    setcookie('device_user_id', '', time() - 3600, '/');

    if (!$user) {
        flash('error', 'Nama belum terdaftar. Pastikan nama sesuai daftar dari guru.');
        redirect_to('Gradiezh.php');
    }

    mysqli_query($koneksi, "INSERT IGNORE INTO progress (user_id, materi_selesai) VALUES (" . (int) $user['id'] . ", 0)");
    flash('success', 'Selamat datang di Gradiezh.');

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['nama'] = $user['nama'];
    $_SESSION['role'] = $user['role'];

    redirect_to('dashboard_siswa.php');
}

$studentOptions = [];
$studentOptionQuery = mysqli_query($koneksi, "SELECT nama FROM users WHERE role = 'siswa' ORDER BY nama ASC");
while ($studentOption = mysqli_fetch_assoc($studentOptionQuery)) {
    $studentOptions[] = $studentOption['nama'];
}

$page_title = 'Login Siswa';
$body_class = 'auth-page';
require_once __DIR__ . '/header.php';
?>

<main class="auth-layout">
    <section class="auth-panel">
        <div class="auth-brand">
            <span class="logo-mark hero">
                <span class="logo-letter">G</span>
                <i class="axis-x"></i>
                <i class="axis-y"></i>
                <i class="slope-line"></i>
                <i class="orbit-line"></i>
                <i class="planet-dot"></i>
            </span>
            <h1>GRADIEZH</h1>
            <p>Masukkan nama yang sudah didaftarkan guru untuk masuk.</p>
        </div>

        <form class="auth-form glass-card" method="POST" data-validate>
            <label for="nama">Nama akun siswa</label>
            <input type="text" id="nama" name="nama" list="daftar-siswa" placeholder="Ketik nama lengkapmu..." autocomplete="name" required>
            <datalist id="daftar-siswa">
                <?php foreach ($studentOptions as $studentName): ?>
                    <option value="<?= e($studentName); ?>"></option>
                <?php endforeach; ?>
            </datalist>

            <button type="submit" class="btn primary full">Masuk</button>
            <a class="btn ghost full" href="guru_login.php">Masuk sebagai Guru</a>
        </form>
    </section>

    <section class="features-showcase">
        <div class="features-header">
            <p class="eyebrow">Fitur Unggulan</p>
            <h2>Belajar Gradien Jadi Lebih Seru!</h2>
            <p>Media pembelajaran interaktif yang dirancang khusus untuk memahami konsep gradien dengan cara yang
                menyenangkan.</p>
        </div>

        <div class="features-grid">
            <article class="feature-card">
                <div class="feature-icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
                    </svg>
                </div>
                <h3>Materi Interaktif</h3>
                <p>5 modul pembelajaran lengkap dari pengertian gradien hingga macam - macam gradien, dengan ilustrasi
                    visual yang menarik.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon cyan">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="2" width="16" height="20" rx="2" ry="2" />
                        <line x1="8" y1="6" x2="16" y2="6" />
                        <line x1="8" y1="10" x2="16" y2="10" />
                        <line x1="8" y1="14" x2="12" y2="14" />
                    </svg>
                </div>
                <h3>Kalkulator Gradien</h3>
                <p>Hitung gradien secara otomatis dengan 4 mode berbeda dan visualisasi grafik real-time langsung di
                    browser.</p>
            </article>

            <article class="feature-card">
                <div class="feature-icon green">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                        <polyline points="14 2 14 8 20 8" />
                        <line x1="16" y1="13" x2="8" y2="13" />
                        <line x1="16" y1="17" x2="8" y2="17" />
                        <polyline points="10 9 9 9 8 9" />
                    </svg>
                </div>
                <h3>Latihan & Riwayat</h3>
                <p>Kerjakan latihan soal berkali-kali tanpa batas. Pantau perkembangan skormu melalui riwayat percobaan.
                </p>
            </article>

            <article class="feature-card">
                <div class="feature-icon gold">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="20" x2="18" y2="10" />
                        <line x1="12" y1="20" x2="12" y2="4" />
                        <line x1="6" y1="20" x2="6" y2="14" />
                    </svg>
                </div>
                <h3>Progres Belajar</h3>
                <p>Lihat progres belajarmu secara real-time. Lihat materi yang sudah dibuka, contoh soal yang sudah
                    dipelajari, dan skor latihan.</p>
            </article>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
