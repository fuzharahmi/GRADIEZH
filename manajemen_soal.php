<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') { header('Location: index.php'); exit; }
include 'koneksi.php';

$msg = '';
$msgType = '';

// Handle Add
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $p = mysqli_real_escape_string($conn, trim($_POST['pertanyaan']));
    $a = mysqli_real_escape_string($conn, trim($_POST['opsi_a']));
    $b = mysqli_real_escape_string($conn, trim($_POST['opsi_b']));
    $c = mysqli_real_escape_string($conn, trim($_POST['opsi_c']));
    $d = mysqli_real_escape_string($conn, trim($_POST['opsi_d']));
    $j = mysqli_real_escape_string($conn, trim($_POST['jawaban']));
    if (empty($p)||empty($a)||empty($b)||empty($c)||empty($d)||empty($j)) {
        $msg = 'Semua field harus diisi!'; $msgType = 'error';
    } else {
        mysqli_query($conn, "INSERT INTO soal (pertanyaan,opsi_a,opsi_b,opsi_c,opsi_d,jawaban) VALUES ('$p','$a','$b','$c','$d','$j')");
        $msg = 'Soal berhasil ditambahkan!'; $msgType = 'success';
    }
}

// Handle Edit
if (isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = intval($_POST['id']);
    $p = mysqli_real_escape_string($conn, trim($_POST['pertanyaan']));
    $a = mysqli_real_escape_string($conn, trim($_POST['opsi_a']));
    $b = mysqli_real_escape_string($conn, trim($_POST['opsi_b']));
    $c = mysqli_real_escape_string($conn, trim($_POST['opsi_c']));
    $d = mysqli_real_escape_string($conn, trim($_POST['opsi_d']));
    $j = mysqli_real_escape_string($conn, trim($_POST['jawaban']));
    if (empty($p)||empty($a)||empty($b)||empty($c)||empty($d)||empty($j)) {
        $msg = 'Semua field harus diisi!'; $msgType = 'error';
    } else {
        mysqli_query($conn, "UPDATE soal SET pertanyaan='$p',opsi_a='$a',opsi_b='$b',opsi_c='$c',opsi_d='$d',jawaban='$j' WHERE id=$id");
        $msg = 'Soal berhasil diperbarui!'; $msgType = 'success';
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM soal WHERE id=$id");
    $msg = 'Soal berhasil dihapus!'; $msgType = 'success';
}

$soalList = mysqli_query($conn, "SELECT * FROM soal ORDER BY id");
?>
<?php include 'includes/header.php'; ?>

<div class="app-layout">
    <?php include 'includes/sidebar_guru.php'; ?>
    <main class="main-content">
        <div class="page-header fade-in">
            <h1>📋 Manajemen Soal</h1>
            <p>Kelola bank soal latihan gradien</p>
        </div>

        <?php if ($msg): ?>
        <div class="card fade-in" style="margin-bottom:20px;border-color:<?= $msgType==='success'?'rgba(46,213,115,0.3)':'rgba(255,71,87,0.3)' ?>;padding:16px">
            <p style="color:<?= $msgType==='success'?'var(--success)':'var(--danger)' ?>"><?= $msgType==='success'?'✅':'⚠️' ?> <?= htmlspecialchars($msg) ?></p>
        </div>
        <?php endif; ?>

        <button class="btn btn-success fade-in" style="width:auto;margin-bottom:24px" onclick="document.getElementById('addModal').classList.add('show')">
            ➕ Tambah Soal
        </button>

        <div class="card fade-in">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Pertanyaan</th>
                            <th>A</th><th>B</th><th>C</th><th>D</th>
                            <th>Jawaban</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $no=1; while($s = mysqli_fetch_assoc($soalList)): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td style="max-width:250px"><?= htmlspecialchars($s['pertanyaan']) ?></td>
                            <td><?= htmlspecialchars($s['opsi_a']) ?></td>
                            <td><?= htmlspecialchars($s['opsi_b']) ?></td>
                            <td><?= htmlspecialchars($s['opsi_c']) ?></td>
                            <td><?= htmlspecialchars($s['opsi_d']) ?></td>
                            <td><strong><?= $s['jawaban'] ?></strong></td>
                            <td>
                                <button class="btn btn-primary btn-sm" onclick='editSoal(<?= json_encode($s) ?>)'>✏️</button>
                                <a href="?delete=<?= $s['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus soal ini?')">🗑️</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Add Modal -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <h2>➕ Tambah Soal Baru</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-group"><label>Pertanyaan</label><textarea name="pertanyaan" rows="3" style="width:100%;padding:12px;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;resize:vertical" required></textarea></div>
            <div class="form-group"><label>Opsi A</label><input type="text" name="opsi_a" required></div>
            <div class="form-group"><label>Opsi B</label><input type="text" name="opsi_b" required></div>
            <div class="form-group"><label>Opsi C</label><input type="text" name="opsi_c" required></div>
            <div class="form-group"><label>Opsi D</label><input type="text" name="opsi_d" required></div>
            <div class="form-group"><label>Jawaban Benar</label>
                <select name="jawaban" required><option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option></select>
            </div>
            <div style="display:flex;gap:12px;margin-top:16px">
                <button type="submit" class="btn btn-success" style="flex:1">💾 Simpan</button>
                <button type="button" class="btn btn-secondary" style="flex:1" onclick="document.getElementById('addModal').classList.remove('show')">Batal</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <h2>✏️ Edit Soal</h2>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <div class="form-group"><label>Pertanyaan</label><textarea name="pertanyaan" id="editPertanyaan" rows="3" style="width:100%;padding:12px;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;resize:vertical" required></textarea></div>
            <div class="form-group"><label>Opsi A</label><input type="text" name="opsi_a" id="editA" required></div>
            <div class="form-group"><label>Opsi B</label><input type="text" name="opsi_b" id="editB" required></div>
            <div class="form-group"><label>Opsi C</label><input type="text" name="opsi_c" id="editC" required></div>
            <div class="form-group"><label>Opsi D</label><input type="text" name="opsi_d" id="editD" required></div>
            <div class="form-group"><label>Jawaban Benar</label>
                <select name="jawaban" id="editJawaban" required><option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option></select>
            </div>
            <div style="display:flex;gap:12px;margin-top:16px">
                <button type="submit" class="btn btn-success" style="flex:1">💾 Update</button>
                <button type="button" class="btn btn-secondary" style="flex:1" onclick="document.getElementById('editModal').classList.remove('show')">Batal</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
<script>
function editSoal(s) {
    document.getElementById('editId').value = s.id;
    document.getElementById('editPertanyaan').value = s.pertanyaan;
    document.getElementById('editA').value = s.opsi_a;
    document.getElementById('editB').value = s.opsi_b;
    document.getElementById('editC').value = s.opsi_c;
    document.getElementById('editD').value = s.opsi_d;
    document.getElementById('editJawaban').value = s.jawaban;
    document.getElementById('editModal').classList.add('show');
}
</script>
