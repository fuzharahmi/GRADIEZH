<?php
require_once __DIR__ . '/koneksi.php';
require_login('guru');

function deleteGuruById($koneksi, $guruId)
{
    if ($guruId <= 0) {
        flash('error', 'Pilih akun guru yang valid untuk dihapus.');
        redirect_to('akun_guru.php');
    }

    if ($guruId === (int) $_SESSION['user_id']) {
        flash('error', 'Kamu tidak bisa menghapus akun yang sedang digunakan.');
        redirect_to('akun_guru.php');
    }

    $check = mysqli_query($koneksi, "SELECT id FROM users WHERE id = $guruId AND role = 'guru' LIMIT 1");
    if (!$check) {
        flash('error', 'Gagal memeriksa akun guru: ' . mysqli_error($koneksi));
        redirect_to('akun_guru.php');
    }

    if (!mysqli_fetch_assoc($check)) {
        flash('error', 'Akun guru tidak ditemukan.');
        redirect_to('akun_guru.php');
    }

    $deleted = mysqli_query($koneksi, "DELETE FROM users WHERE id = $guruId AND role = 'guru' LIMIT 1");
    if (!$deleted) {
        flash('error', 'Gagal menghapus akun guru: ' . mysqli_error($koneksi));
        redirect_to('akun_guru.php');
    }

    if (mysqli_affected_rows($koneksi) === 0) {
        flash('error', 'Akun guru tidak ditemukan atau sudah dihapus.');
    } else {
        flash('success', 'Akun guru berhasil dihapus dari database.');
    }
    redirect_to('akun_guru.php');
}

if (isset($_GET['delete_guru'])) {
    deleteGuruById($koneksi, (int) $_GET['delete_guru']);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_guru') {
        $nama = preg_replace('/\s+/', ' ', trim($_POST['nama'] ?? ''));
        $password = trim($_POST['password'] ?? '');
        $confirm = trim($_POST['confirm_password'] ?? '');

        if ($nama === '' || $password === '' || $confirm === '') {
            flash('error', 'Nama guru dan password wajib diisi.');
            redirect_to('akun_guru.php');
        }

        if (strlen($password) < 6) {
            flash('error', 'Password minimal 6 karakter.');
            redirect_to('akun_guru.php');
        }

        if ($password !== $confirm) {
            flash('error', 'Konfirmasi password tidak sama.');
            redirect_to('akun_guru.php');
        }

        $safeNama = mysqli_real_escape_string($koneksi, $nama);
        $check = mysqli_query($koneksi, "SELECT id FROM users WHERE LOWER(nama) = LOWER('$safeNama') AND role = 'guru' LIMIT 1");
        if (mysqli_fetch_assoc($check)) {
            flash('error', 'Nama guru sudah terdaftar.');
            redirect_to('akun_guru.php');
        }

        $hash = mysqli_real_escape_string($koneksi, password_hash($password, PASSWORD_DEFAULT));
        mysqli_query($koneksi, "INSERT INTO users (nama, role, password_hash) VALUES ('$safeNama', 'guru', '$hash')");
        flash('success', 'Akun guru berhasil ditambahkan.');
        redirect_to('akun_guru.php');
    }

    if ($action === 'reset_password') {
        $guruId = (int) ($_POST['guru_id'] ?? 0);
        $password = trim($_POST['password'] ?? '');
        $confirm = trim($_POST['confirm_password'] ?? '');

        if ($guruId <= 0 || $password === '' || $confirm === '') {
            flash('error', 'Pilih guru dan isi password baru.');
            redirect_to('akun_guru.php');
        }

        if (strlen($password) < 6) {
            flash('error', 'Password minimal 6 karakter.');
            redirect_to('akun_guru.php');
        }

        if ($password !== $confirm) {
            flash('error', 'Konfirmasi password tidak sama.');
            redirect_to('akun_guru.php');
        }

        $check = mysqli_query($koneksi, "SELECT id FROM users WHERE id = $guruId AND role = 'guru' LIMIT 1");
        if (!mysqli_fetch_assoc($check)) {
            flash('error', 'Akun guru tidak ditemukan.');
            redirect_to('akun_guru.php');
        }

        $hash = mysqli_real_escape_string($koneksi, password_hash($password, PASSWORD_DEFAULT));
        mysqli_query($koneksi, "UPDATE users SET password_hash = '$hash' WHERE id = $guruId AND role = 'guru'");
        flash('success', 'Password guru berhasil diganti.');
        redirect_to('akun_guru.php');
    }

    if ($action === 'delete_guru') {
        $guruId = (int) ($_POST['guru_id'] ?? 0);

        if ($guruId <= 0) {
            flash('error', 'Pilih akun guru yang valid untuk dihapus.');
            redirect_to('akun_guru.php');
        }

        if ($guruId === (int) $_SESSION['user_id']) {
            flash('error', 'Kamu tidak bisa menghapus akun yang sedang digunakan.');
            redirect_to('akun_guru.php');
        }

        $check = mysqli_query($koneksi, "SELECT id FROM users WHERE id = $guruId AND role = 'guru' LIMIT 1");
        if (!$check) {
            flash('error', 'Gagal memeriksa akun guru: ' . mysqli_error($koneksi));
            redirect_to('akun_guru.php');
        }

        if (!mysqli_fetch_assoc($check)) {
            flash('error', 'Akun guru tidak ditemukan.');
            redirect_to('akun_guru.php');
        }

        // Hapus record guru dan biarkan ON DELETE CASCADE membersihkan data terkait.
        $deleted = mysqli_query($koneksi, "DELETE FROM users WHERE id = $guruId AND role = 'guru' LIMIT 1");
        if (!$deleted) {
            flash('error', 'Gagal menghapus akun guru: ' . mysqli_error($koneksi));
            redirect_to('akun_guru.php');
        }

        if (mysqli_affected_rows($koneksi) === 0) {
            flash('error', 'Akun guru tidak ditemukan atau sudah dihapus.');
        } else {
            flash('success', 'Akun guru berhasil dihapus dari database.');
        }
        redirect_to('akun_guru.php');
    }
}

$guruQuery = mysqli_query($koneksi, "SELECT id, nama, created_at FROM users WHERE role = 'guru' ORDER BY nama ASC");
$guruList = [];
while ($row = mysqli_fetch_assoc($guruQuery)) {
    $guruList[] = $row;
}

$page_title = 'Akun Guru';
require_once __DIR__ . '/header.php';
?>

<div class="app-shell">
    <?php require_once __DIR__ . '/sidebar_guru.php'; ?>

    <main class="app-main">
        <section class="topbar">
            <div>
                <p class="eyebrow">Akun Guru</p>
                <h1>Kelola Login Guru</h1>
            </div>
            <a class="btn ghost" href="dashboard_guru.php">Dashboard</a>
        </section>

        <section class="management-layout">
            <form class="manage-form" method="POST" data-validate>
                <input type="hidden" name="action" value="add_guru">
                <p class="eyebrow">Tambah Guru</p>
                <h2>Akun Guru Baru</h2>

                <label for="nama">Nama guru</label>
                <input type="text" id="nama" name="nama" placeholder="Contoh: Bu Rani" autocomplete="name" required>

                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Minimal 6 karakter" autocomplete="new-password" required>

                <label for="confirm_password">Konfirmasi password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi password" autocomplete="new-password" required>

                <button class="btn primary full" type="submit">Tambah Akun Guru</button>
            </form>

            <div class="table-panel">
                <div class="table-head">
                    <div>
                        <p class="eyebrow">Reset Password</p>
                        <h2>Ganti Password Guru</h2>
                    </div>
                </div>

                <form class="manage-form inline-manage-form" method="POST" data-validate>
                    <input type="hidden" name="action" value="reset_password">

                    <label for="guru_id">Pilih guru</label>
                    <select id="guru_id" name="guru_id" required>
                        <option value="">Pilih akun guru</option>
                        <?php foreach ($guruList as $guru): ?>
                            <option value="<?= (int) $guru['id']; ?>"><?= e($guru['nama']); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="reset_password">Password baru</label>
                    <input type="password" id="reset_password" name="password" placeholder="Minimal 6 karakter" autocomplete="new-password" required>

                    <label for="reset_confirm_password">Konfirmasi password baru</label>
                    <input type="password" id="reset_confirm_password" name="confirm_password" placeholder="Ulangi password baru" autocomplete="new-password" required>

                    <button class="btn primary full" type="submit">Simpan Password Baru</button>
                </form>

                <div class="table-wrap teacher-table">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Guru</th>
                                <th>Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($guruList as $index => $guru): ?>
                                <tr>
                                    <td data-label="No"><?= $index + 1; ?></td>
                                    <td data-label="Nama Guru"><?= e($guru['nama']); ?></td>
                                    <td data-label="Dibuat"><?= e(date('d M Y', strtotime($guru['created_at']))); ?></td>
                                    <td data-label="Aksi">
                                        <?php if ((int) $guru['id'] !== (int) $_SESSION['user_id']): ?>
                                            <a class="btn tiny danger" href="akun_guru.php?delete_guru=<?= (int) $guru['id']; ?>" data-confirm="Hapus akun guru ini?">Hapus</a>
                                        <?php else: ?>
                                            <span style="color: rgba(255,255,255,0.65);">Sedang login</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
