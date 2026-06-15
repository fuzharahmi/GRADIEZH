<?php
/**
 * SETUP AKUN GURU - HAPUS FILE INI SETELAH SELESAI!
 * Akses sekali saja: https://gradiezh.my.id/setup-guru.php
 */
require_once __DIR__ . '/koneksi.php';

$nama  = 'Guru Utama';
$pass  = 'guru123';
$hash  = password_hash($pass, PASSWORD_DEFAULT);
$role  = 'guru';

$safeNama = mysqli_real_escape_string($koneksi, $nama);
$safeHash = mysqli_real_escape_string($koneksi, $hash);

// Cek apakah akun guru sudah ada
$cek = mysqli_query($koneksi, "SELECT id FROM users WHERE nama = '$safeNama' AND role = 'guru' LIMIT 1");

if (mysqli_num_rows($cek) > 0) {
    // Update password jika sudah ada
    mysqli_query($koneksi, "UPDATE users SET password_hash = '$safeHash' WHERE nama = '$safeNama' AND role = 'guru'");
    $status = "✅ Akun guru '<b>$nama</b>' sudah ada. Password berhasil di-reset ke: <b>$pass</b>";
} else {
    // Insert baru
    mysqli_query($koneksi, "INSERT INTO users (nama, role, password_hash) VALUES ('$safeNama', 'guru', '$safeHash')");
    $status = "✅ Akun guru '<b>$nama</b>' berhasil dibuat dengan password: <b>$pass</b>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Setup Guru - Gradiezh</title>
    <style>
        body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; background: #f0f4f8; }
        .card { background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,.1); max-width: 480px; width: 90%; text-align: center; }
        h2 { color: #1a73e8; }
        .info { background: #e8f5e9; border: 1px solid #a5d6a7; border-radius: 8px; padding: 1rem; margin: 1rem 0; text-align: left; }
        .warning { background: #fff3e0; border: 1px solid #ffcc02; border-radius: 8px; padding: 1rem; margin: 1rem 0; font-size: .9rem; }
        a.btn { display: inline-block; margin-top: 1rem; padding: .75rem 2rem; background: #1a73e8; color: white; border-radius: 8px; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
<div class="card">
    <h2>🔑 Setup Akun Guru</h2>
    <div class="info"><?= $status ?></div>
    <div class="info">
        <b>Detail login:</b><br>
        Nama akun guru: <b><?= htmlspecialchars($nama) ?></b><br>
        Password: <b><?= htmlspecialchars($pass) ?></b>
    </div>
    <div class="warning">
        ⚠️ <b>PENTING!</b> Setelah berhasil login, segera <b>hapus file <code>setup-guru.php</code></b> dari cPanel supaya tidak bisa diakses orang lain!
    </div>
    <a class="btn" href="login-guru">Pergi ke Login Guru →</a>
</div>
</body>
</html>
