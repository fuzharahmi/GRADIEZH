<?php
require_once __DIR__ . '/koneksi.php';

if (logged_in()) {
    redirect_to(role_dashboard($_SESSION['role']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = preg_replace('/\s+/', ' ', trim($_POST['nama'] ?? ''));
    $password = trim($_POST['password'] ?? '');

    if ($nama === '' || $password === '') {
        flash('error', 'Nama akun guru dan password wajib diisi.');
        redirect_to('guru_login.php');
    }

    $safeNama = mysqli_real_escape_string($koneksi, $nama);
    $userQuery = mysqli_query($koneksi, "SELECT * FROM users WHERE LOWER(nama) = LOWER('$safeNama') AND role = 'guru' LIMIT 1");
    $user = mysqli_fetch_assoc($userQuery);

    if (!$user || empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
        flash('error', 'Nama guru atau password salah.');
        redirect_to('guru_login.php');
    }

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['nama'] = $user['nama'];
    $_SESSION['role'] = $user['role'];

    flash('success', 'Selamat datang di dashboard guru.');
    redirect_to('dashboard_guru.php');
}

$page_title = 'Login Guru';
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
            <p>Portal guru untuk mengelola soal, nilai, dan statistik siswa.</p>
        </div>

        <form class="auth-form glass-card" method="POST" data-validate>
            <label for="nama">Nama akun guru</label>
            <input type="text" id="nama" name="nama" placeholder="Nama Guru" autocomplete="name" required>

            <label for="password">Password guru</label>
            <input type="password" id="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>

            <button type="submit" class="btn primary full">Masuk Guru</button>
            <a class="btn ghost full" href="Gradiezh.php">Kembali ke Login Siswa</a>
        </form>
    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
