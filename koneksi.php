<?php

// Jika pengguna terbuka di localhost:8080, arahkan ke localhost port 80.
if (isset($_SERVER['HTTP_HOST']) && preg_match('/^(localhost|127\.0\.0\.1):8080$/i', $_SERVER['HTTP_HOST'])) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = preg_replace('/:(8080)$/', '', $_SERVER['HTTP_HOST']);
    $url = $scheme . '://' . $host . $_SERVER['REQUEST_URI'];
    header('Location: ' . $url, true, 301);
    exit;
}

// Session path lokal (hanya aktif jika folder tmp/sessions tersedia)
$local_session_path = __DIR__ . '/tmp/sessions';
if (is_dir($local_session_path) && is_writable($local_session_path)) {
    session_save_path($local_session_path);
}

$session_lifetime = 60 * 60 * 24 * 30;
ini_set('session.gc_maxlifetime', (string) $session_lifetime);
session_set_cookie_params([
    'lifetime' => $session_lifetime,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
    'httponly' => true,
    'samesite' => 'Lax',
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================
// KONFIGURASI DATABASE
// ============================================================
// Untuk LOCALHOST (XAMPP) — uncomment baris ini:
// AKTIF: hosting DomaiNesia
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'gradiezhh';
//
// Untuk HOSTING DomaiNesia — aktif sekarang:
//$db_host = 'localhost';
//$db_user = 'gradiezh_gradiezh';
//$db_pass = 'NRF6Z2JcNy!8zZoX';
//$db_name = 'gradiezh_gradiezh';
// ============================================================

$server = @mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (!$server) {
    die('Koneksi database gagal. Periksa kembali konfigurasi $db_host, $db_user, $db_pass, dan $db_name.');
}

mysqli_set_charset($server, 'utf8mb4');
$koneksi = $server;
$conn = $server;

function db_exec($sql)
{
    global $koneksi;
    if (!mysqli_query($koneksi, $sql)) {
        die('Terjadi kesalahan database: ' . mysqli_error($koneksi));
    }
}

db_exec("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    role ENUM('siswa','guru') NOT NULL,
    password_hash VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_nama_role (nama, role)
)");

$passwordColumn = mysqli_query($koneksi, "SHOW COLUMNS FROM users LIKE 'password_hash'");
if ($passwordColumn && mysqli_num_rows($passwordColumn) === 0) {
    db_exec("ALTER TABLE users ADD password_hash VARCHAR(255) NULL AFTER role");
}

db_exec("CREATE TABLE IF NOT EXISTS soal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pertanyaan TEXT NOT NULL,
    opsi_a VARCHAR(255) NOT NULL,
    opsi_b VARCHAR(255) NOT NULL,
    opsi_c VARCHAR(255) NOT NULL,
    opsi_d VARCHAR(255) NOT NULL,
    jawaban CHAR(1) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

db_exec("CREATE TABLE IF NOT EXISTS nilai (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    skor INT NOT NULL,
    jawaban_detail TEXT NULL,
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");

$jawabanDetailColumn = mysqli_query($koneksi, "SHOW COLUMNS FROM nilai LIKE 'jawaban_detail'");
if ($jawabanDetailColumn && mysqli_num_rows($jawabanDetailColumn) === 0) {
    db_exec("ALTER TABLE nilai ADD jawaban_detail TEXT NULL AFTER skor");
}

// Migration: add attempt_number column for multi-attempt support
$attemptColumn = mysqli_query($koneksi, "SHOW COLUMNS FROM nilai LIKE 'attempt_number'");
if ($attemptColumn && mysqli_num_rows($attemptColumn) === 0) {
    db_exec("ALTER TABLE nilai ADD attempt_number INT NOT NULL DEFAULT 1 AFTER jawaban_detail");
}

db_exec("CREATE TABLE IF NOT EXISTS progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    materi_selesai INT NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_progress (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");

db_exec("CREATE TABLE IF NOT EXISTS progress_detail (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_type VARCHAR(20) NOT NULL,
    item_id INT NOT NULL DEFAULT 0,
    completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_item (user_id, item_type, item_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");

db_exec("CREATE TABLE IF NOT EXISTS app_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

mysqli_query($koneksi, "INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES ('latihan_code', 'GRADIEN')");

function seed_database()
{
    global $koneksi;

    $resultSoal = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM soal");
    $soalCount = (int) mysqli_fetch_assoc($resultSoal)['total'];
    if ($soalCount === 0) {
        $soal = [
            ['Gradien garis dari titik (0,0) ke (4,8) adalah ...', '2', '4', '8', '1/2', 'a'],
            ['Pada persamaan y = 5x, nilai gradiennya adalah ...', '0', '1', '5', '-5', 'c'],
            ['Gradien garis 2x + 4y - 8 = 0 adalah ...', '-1/2', '1/2', '-2', '2', 'a'],
            ['Gradien garis melalui titik (1,3) dan (3,7) adalah ...', '1', '2', '3', '4', 'b'],
            ['Jika garis naik dari kiri ke kanan, jenis gradiennya adalah ...', 'positif', 'negatif', 'nol', 'tidak terdefinisi', 'a'],
            ['Gradien garis horizontal adalah ...', '0', '1', '-1', 'tidak terdefinisi', 'a'],
            ['Gradien garis vertikal adalah ...', '0', '1', '-1', 'tidak terdefinisi', 'd'],
            ['Gradien dari titik (0,0) ke (-2,6) adalah ...', '3', '-3', '1/3', '-1/3', 'b'],
            ['Persamaan 3x - 6y + 12 = 0 memiliki gradien ...', '1/2', '-1/2', '2', '-2', 'a'],
            ['Jika m = (y2 - y1) / (x2 - x1), rumus tersebut digunakan untuk ...', 'satu titik ke pusat', 'dua titik', 'persamaan y = mx', 'garis vertikal', 'b'],
        ];

        foreach ($soal as $item) {
            $pertanyaan = mysqli_real_escape_string($koneksi, $item[0]);
            $a = mysqli_real_escape_string($koneksi, $item[1]);
            $b = mysqli_real_escape_string($koneksi, $item[2]);
            $c = mysqli_real_escape_string($koneksi, $item[3]);
            $d = mysqli_real_escape_string($koneksi, $item[4]);
            $jawaban = mysqli_real_escape_string($koneksi, $item[5]);
            mysqli_query($koneksi, "INSERT INTO soal (pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban) VALUES ('$pertanyaan', '$a', '$b', '$c', '$d', '$jawaban')");
        }
    }

    $students = mysqli_query($koneksi, "SELECT id FROM users WHERE role = 'siswa'");
    while ($student = mysqli_fetch_assoc($students)) {
        $id = (int) $student['id'];
        mysqli_query($koneksi, "INSERT IGNORE INTO progress (user_id, materi_selesai) VALUES ($id, 0)");
    }
}

seed_database();

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function get_app_setting($key, $default = '')
{
    global $koneksi;
    $safeKey = mysqli_real_escape_string($koneksi, $key);
    $query = mysqli_query($koneksi, "SELECT setting_value FROM app_settings WHERE setting_key = '$safeKey' LIMIT 1");
    $row = $query ? mysqli_fetch_assoc($query) : null;
    return $row ? $row['setting_value'] : $default;
}

function save_app_setting($key, $value)
{
    global $koneksi;
    $safeKey = mysqli_real_escape_string($koneksi, $key);
    $safeValue = mysqli_real_escape_string($koneksi, $value);
    return mysqli_query($koneksi, "
        INSERT INTO app_settings (setting_key, setting_value)
        VALUES ('$safeKey', '$safeValue')
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
    ");
}

function flash($type, $message)
{
    $_SESSION['flash'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function pull_flashes()
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function logged_in()
{
    return isset($_SESSION['user_id'], $_SESSION['nama'], $_SESSION['role']);
}

function role_dashboard($role = null)
{
    $role = $role ?? ($_SESSION['role'] ?? '');
    return $role === 'guru' ? 'dashboard_guru.php' : 'dashboard_siswa.php';
}

function redirect_to($url)
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    header('Location: ' . $url);
    exit;
}

function require_login($role = null)
{
    if (!logged_in()) {
        redirect_to('Gradiezh.php');
    }

    global $koneksi;
    $userId = (int) $_SESSION['user_id'];
    $sessionRole = mysqli_real_escape_string($koneksi, $_SESSION['role']);
    $userCheck = mysqli_query($koneksi, "SELECT id FROM users WHERE id = $userId AND role = '$sessionRole' LIMIT 1");
    if (!$userCheck || mysqli_num_rows($userCheck) === 0) {
        session_unset();
        session_destroy();
        session_start();
        flash('error', 'Sesi lama sudah direset. Silakan login ulang.');
        redirect_to('Gradiezh.php');
    }

    if ($role !== null && $_SESSION['role'] !== $role) {
        redirect_to(role_dashboard($_SESSION['role']));
    }
}

function nav_active($file, $view = null)
{
    $page = basename($_SERVER['PHP_SELF']);
    $currentView = $_GET['view'] ?? 'home';

    if ($page !== $file) {
        return '';
    }

    if ($file === 'dashboard_guru.php') {
        if ($view === null) {
            return $currentView === 'home' ? 'active' : '';
        }
        return $currentView === $view ? 'active' : '';
    }

    return $view === null ? 'active' : '';
}

function progress_percent($koneksi, $userId)
{
    $userId = (int) $userId;
    $query = mysqli_query($koneksi, "SELECT materi_selesai FROM progress WHERE user_id = $userId LIMIT 1");
    $row = mysqli_fetch_assoc($query);
    $done = $row ? (int) $row['materi_selesai'] : 0;
    $done = max(0, min(5, $done));
    return [
        'done' => $done,
        'percent' => (int) round(($done / 5) * 100),
    ];
}

function update_student_progress($koneksi, $userId, $materiId)
{
    $userId = (int) $userId;
    $materiId = max(0, min(5, (int) $materiId));

    $query = mysqli_query($koneksi, "SELECT materi_selesai FROM progress WHERE user_id = $userId LIMIT 1");
    $row = mysqli_fetch_assoc($query);

    if ($row) {
        $current = (int) $row['materi_selesai'];
        $next = max($current, $materiId);
        mysqli_query($koneksi, "UPDATE progress SET materi_selesai = $next WHERE user_id = $userId");
        return;
    }

    mysqli_query($koneksi, "INSERT INTO progress (user_id, materi_selesai) VALUES ($userId, $materiId)");
}

function best_score($koneksi, $userId)
{
    $userId = (int) $userId;
    $query = mysqli_query($koneksi, "SELECT MAX(skor) AS best FROM nilai WHERE user_id = $userId");
    $row = mysqli_fetch_assoc($query);
    return $row ? ($row['best'] !== null ? (int) $row['best'] : null) : null;
}

function latest_score($koneksi, $userId)
{
    $userId = (int) $userId;
    $query = mysqli_query($koneksi, "SELECT skor FROM nilai WHERE user_id = $userId ORDER BY tanggal DESC LIMIT 1");
    $row = mysqli_fetch_assoc($query);
    return $row ? (int) $row['skor'] : null;
}

function get_attempt_count($koneksi, $userId)
{
    $userId = (int) $userId;
    $query = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM nilai WHERE user_id = $userId");
    $row = mysqli_fetch_assoc($query);
    return $row ? (int) $row['total'] : 0;
}

function get_all_attempts($koneksi, $userId)
{
    $userId = (int) $userId;
    $query = mysqli_query($koneksi, "SELECT * FROM nilai WHERE user_id = $userId ORDER BY tanggal DESC");
    $attempts = [];
    while ($row = mysqli_fetch_assoc($query)) {
        $attempts[] = $row;
    }
    return $attempts;
}

function get_next_attempt_number($koneksi, $userId)
{
    $userId = (int) $userId;
    $query = mysqli_query($koneksi, "SELECT MAX(attempt_number) AS max_attempt FROM nilai WHERE user_id = $userId");
    $row = mysqli_fetch_assoc($query);
    return $row && $row['max_attempt'] !== null ? (int) $row['max_attempt'] + 1 : 1;
}

function mark_progress($koneksi, $userId, $itemType, $itemId = 0)
{
    $userId = (int) $userId;
    $itemType = mysqli_real_escape_string($koneksi, $itemType);
    $itemId = (int) $itemId;
    mysqli_query($koneksi, "INSERT IGNORE INTO progress_detail (user_id, item_type, item_id) VALUES ($userId, '$itemType', $itemId)");
}

function get_completed_items($koneksi, $userId)
{
    $userId = (int) $userId;
    $query = mysqli_query($koneksi, "SELECT item_type, item_id FROM progress_detail WHERE user_id = $userId");
    $items = [];
    while ($row = mysqli_fetch_assoc($query)) {
        $items[$row['item_type'] . '_' . $row['item_id']] = true;
    }
    return $items;
}

function is_item_done($completed, $itemType, $itemId = 0)
{
    return isset($completed[$itemType . '_' . $itemId]);
}

function reset_student_progress($koneksi, $userId)
{
    $userId = (int) $userId;

    // Reset progress table
    mysqli_query($koneksi, "UPDATE progress SET materi_selesai = 0 WHERE user_id = $userId");

    // Delete all progress_detail entries
    mysqli_query($koneksi, "DELETE FROM progress_detail WHERE user_id = $userId");

    // Delete all nilai (score) entries
    mysqli_query($koneksi, "DELETE FROM nilai WHERE user_id = $userId");

    return true;
}
