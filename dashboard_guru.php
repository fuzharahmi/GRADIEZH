<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/data_materi.php';
require_login('guru');

$allowedViews = ['home', 'siswa', 'soal', 'nilai', 'statistik'];
$view = $_GET['view'] ?? 'home';
$view = in_array($view, $allowedViews, true) ? $view : 'home';

if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    if ($id > 0) {
        mysqli_query($koneksi, "DELETE FROM soal WHERE id = $id");
        flash('success', 'Soal berhasil dihapus.');
    }
    redirect_to('dashboard_guru.php?view=soal');
}

if (isset($_GET['hapus_siswa'])) {
    $id = (int) $_GET['hapus_siswa'];
    if ($id > 0) {
        // Hapus data dependen secara manual untuk mencegah error foreign key 
        // jika tabel lama tidak memiliki constraint ON DELETE CASCADE.
        mysqli_query($koneksi, "DELETE FROM progress WHERE user_id = $id");
        mysqli_query($koneksi, "DELETE FROM progress_detail WHERE user_id = $id");
        mysqli_query($koneksi, "DELETE FROM nilai WHERE user_id = $id");

        $deleted = mysqli_query($koneksi, "DELETE FROM users WHERE id = $id AND role = 'siswa'");
        if ($deleted) {
            flash('success', 'Akun siswa beserta semua datanya berhasil dihapus.');
        } else {
            flash('error', 'Gagal menghapus siswa: ' . mysqli_error($koneksi));
        }
    }
    redirect_to('dashboard_guru.php?view=siswa');
}

if (isset($_GET['reset_nilai'])) {
    $id = (int) $_GET['reset_nilai'];
    if ($id > 0) {
        mysqli_query($koneksi, "DELETE FROM nilai WHERE user_id = $id");
        flash('success', 'Semua riwayat latihan siswa berhasil dihapus. Siswa kini dapat mengulang latihan dari awal.');
    }
    redirect_to('dashboard_guru.php?view=nilai');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'edit_siswa') {
        $id = (int) ($_POST['id'] ?? 0);
        $namaSiswa = trim($_POST['nama_siswa'] ?? '');
        if ($namaSiswa !== '' && $id > 0) {
            $safeNama = mysqli_real_escape_string($koneksi, $namaSiswa);
            mysqli_query($koneksi, "UPDATE users SET nama = '$safeNama' WHERE id = $id AND role = 'siswa'");
            flash('success', 'Nama siswa berhasil diperbarui.');
        } else {
            flash('error', 'Nama siswa tidak boleh kosong.');
        }
        redirect_to('dashboard_guru.php?view=siswa');
    }

    if ($formType === 'bulk_add_siswa') {
        $rawNames = trim($_POST['daftar_siswa'] ?? '');
        if ($rawNames === '') {
            flash('error', 'Daftar nama siswa tidak boleh kosong.');
            redirect_to('dashboard_guru.php?view=siswa');
        }

        $names = preg_split('/\r\n|\r|\n/', $rawNames);
        $seen = [];
        $added = 0;
        $skipped = 0;

        foreach ($names as $name) {
            $name = preg_replace('/\s+/', ' ', trim($name));
            if ($name === '') {
                continue;
            }

            $key = strtolower($name);
            if (isset($seen[$key])) {
                $skipped++;
                continue;
            }
            $seen[$key] = true;

            $safeName = mysqli_real_escape_string($koneksi, $name);
            mysqli_query($koneksi, "INSERT IGNORE INTO users (nama, role) VALUES ('$safeName', 'siswa')");
            if (mysqli_affected_rows($koneksi) > 0) {
                $added++;
                $studentId = mysqli_insert_id($koneksi);
            } else {
                $skipped++;
                $studentQuery = mysqli_query($koneksi, "SELECT id FROM users WHERE LOWER(nama) = LOWER('$safeName') AND role = 'siswa' LIMIT 1");
                $student = $studentQuery ? mysqli_fetch_assoc($studentQuery) : null;
                $studentId = $student ? (int) $student['id'] : 0;
            }

            if ($studentId > 0) {
                mysqli_query($koneksi, "INSERT IGNORE INTO progress (user_id, materi_selesai) VALUES ($studentId, 0)");
            }
        }

        flash('success', "Daftar siswa diproses. Baru: $added, dilewati: $skipped.");
        redirect_to('dashboard_guru.php?view=siswa');
    }

    if ($formType === 'update_latihan_code') {
        $latihanCode = preg_replace('/\s+/', '', trim($_POST['latihan_code'] ?? ''));
        if ($latihanCode === '') {
            flash('error', 'Kode latihan tidak boleh kosong.');
            redirect_to('dashboard_guru.php?view=soal');
        }

        save_app_setting('latihan_code', $latihanCode);
        unset($_SESSION['latihan_code_ok']);
        flash('success', 'Kode latihan berhasil diperbarui.');
        redirect_to('dashboard_guru.php?view=soal');
    }

    if ($formType === 'update_latihan_duration') {
        $minutes = (int) ($_POST['latihan_duration'] ?? 0);
        if ($minutes <= 0) {
            flash('error', 'Durasi latihan harus berupa angka menit lebih dari 0.');
            redirect_to('dashboard_guru.php?view=soal');
        }
        save_app_setting('latihan_duration', (string) $minutes);
        flash('success', 'Durasi latihan berhasil diperbarui.');
        redirect_to('dashboard_guru.php?view=soal');
    }

    $pertanyaan = trim($_POST['pertanyaan'] ?? '');
    $opsiA = trim($_POST['opsi_a'] ?? '');
    $opsiB = trim($_POST['opsi_b'] ?? '');
    $opsiC = trim($_POST['opsi_c'] ?? '');
    $opsiD = trim($_POST['opsi_d'] ?? '');
    $jawaban = strtolower(trim($_POST['jawaban'] ?? ''));

    if ($pertanyaan === '' || $opsiA === '' || $opsiB === '' || $opsiC === '' || $opsiD === '' || !in_array($jawaban, ['a', 'b', 'c', 'd'], true)) {
        flash('error', 'Semua input soal wajib diisi dengan benar.');
        redirect_to('dashboard_guru.php?view=soal');
    }

    $safePertanyaan = mysqli_real_escape_string($koneksi, $pertanyaan);
    $safeA = mysqli_real_escape_string($koneksi, $opsiA);
    $safeB = mysqli_real_escape_string($koneksi, $opsiB);
    $safeC = mysqli_real_escape_string($koneksi, $opsiC);
    $safeD = mysqli_real_escape_string($koneksi, $opsiD);
    $safeJawaban = mysqli_real_escape_string($koneksi, $jawaban);

    if ($formType === 'edit') {
        $id = (int) ($_POST['id'] ?? 0);
        mysqli_query($koneksi, "UPDATE soal SET pertanyaan = '$safePertanyaan', opsi_a = '$safeA', opsi_b = '$safeB', opsi_c = '$safeC', opsi_d = '$safeD', jawaban = '$safeJawaban' WHERE id = $id");
        flash('success', 'Soal berhasil diperbarui.');
    } else {
        mysqli_query($koneksi, "INSERT INTO soal (pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban) VALUES ('$safePertanyaan', '$safeA', '$safeB', '$safeC', '$safeD', '$safeJawaban')");
        flash('success', 'Soal berhasil ditambah.');
    }

    redirect_to('dashboard_guru.php?view=soal');
}

$jumlahSiswa = (int) mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM users WHERE role = 'siswa'"))['total'];
$summaryNilai = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT AVG(skor) AS rata, MAX(skor) AS tertinggi, MIN(skor) AS terendah FROM nilai"));
$rataNilai = $summaryNilai['rata'] === null ? 0 : round((float) $summaryNilai['rata'], 1);
$nilaiTertinggi = $summaryNilai['tertinggi'] ?? 0;
$nilaiTerendah = $summaryNilai['terendah'] ?? 0;
$currentLatihanCode = get_app_setting('latihan_code', 'GRADIEN');
$currentLatihanDuration = (int) get_app_setting('latihan_duration', '30');

$editData = null;
if ($view === 'soal' && isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $editQuery = mysqli_query($koneksi, "SELECT * FROM soal WHERE id = $editId LIMIT 1");
    $editData = mysqli_fetch_assoc($editQuery);
}

$studentDetail = null;
$studentCompleted = [];
$studentNilai = null;
$studentReview = [];
$studentQuestions = [];
if ($view === 'siswa' && isset($_GET['detail_siswa'])) {
    $detailSiswaId = (int) $_GET['detail_siswa'];
    if ($detailSiswaId > 0) {
        $studentQuery = mysqli_query($koneksi, "
            SELECT u.id, u.nama, u.created_at, COALESCE(p.materi_selesai, 0) AS materi_selesai
            FROM users u
            LEFT JOIN progress p ON p.user_id = u.id
            WHERE u.id = $detailSiswaId AND u.role = 'siswa'
            LIMIT 1
        ");
        $studentDetail = mysqli_fetch_assoc($studentQuery);

        if ($studentDetail) {
            $completedQuery = mysqli_query($koneksi, "
                SELECT item_type, item_id, completed_at
                FROM progress_detail
                WHERE user_id = $detailSiswaId
                ORDER BY completed_at DESC
            ");
            while ($item = mysqli_fetch_assoc($completedQuery)) {
                $studentCompleted[$item['item_type'] . '_' . $item['item_id']] = $item['completed_at'];
            }

            $nilaiQuery = mysqli_query($koneksi, "
                SELECT skor, jawaban_detail, tanggal, attempt_number
                FROM nilai
                WHERE user_id = $detailSiswaId
                ORDER BY tanggal DESC
            ");
            $studentNilaiAll = [];
            $studentNilai = null;
            while ($nilaiRow = mysqli_fetch_assoc($nilaiQuery)) {
                $studentNilaiAll[] = $nilaiRow;
            }
            if (!empty($studentNilaiAll)) {
                // Best score attempt
                usort($studentNilaiAll, function($a, $b) { return (int)$b['skor'] - (int)$a['skor']; });
                $studentNilai = $studentNilaiAll[0];
            }
            if ($studentNilai && !empty($studentNilai['jawaban_detail'])) {
                $studentReview = json_decode($studentNilai['jawaban_detail'], true) ?: [];
            }

            $questionQuery = mysqli_query($koneksi, "SELECT * FROM soal ORDER BY id ASC LIMIT 10");
            while ($question = mysqli_fetch_assoc($questionQuery)) {
                $studentQuestions[] = $question;
            }
        }
    }
}

$page_title = 'Dashboard Guru';
require_once __DIR__ . '/header.php';
?>

<div class="app-shell">
    <?php require_once __DIR__ . '/sidebar_guru.php'; ?>

    <main class="app-main">
        <section class="topbar">
            <div>
                <p class="eyebrow">Home Guru</p>
                <h1>Selamat Datang, <?= e($_SESSION['nama']); ?></h1>
            </div>
            <?php if ($view === 'siswa'): ?>
                <!-- No specific button for siswa right now -->
            <?php else: ?>
                <a class="btn ghost" href="dashboard_guru.php?view=soal">Tambah Soal</a>
            <?php endif; ?>
        </section>

        <?php if ($view === 'home'): ?>
            <section class="stats-grid">
                <article class="stat-card">
                    <span>Jumlah Siswa</span>
                    <strong><?= $jumlahSiswa; ?></strong>
                </article>
                <article class="stat-card">
                    <span>Rata-Rata Nilai</span>
                    <strong><?= $rataNilai; ?></strong>
                </article>
                <article class="stat-card">
                    <span>Nilai Tertinggi</span>
                    <strong><?= (int) $nilaiTertinggi; ?></strong>
                </article>
                <article class="stat-card">
                    <span>Nilai Terendah</span>
                    <strong><?= (int) $nilaiTerendah; ?></strong>
                </article>
            </section>

            <section class="quick-actions">
                <a class="action-tile" href="dashboard_guru.php?view=siswa">
                    <strong>Manajemen Siswa</strong>
                    <span>Kelola akun dan nama siswa</span>
                </a>
                <a class="action-tile" href="dashboard_guru.php?view=soal">
                    <strong>Tambah Soal</strong>
                    <span>Kelola bank soal latihan siswa</span>
                </a>
                <a class="action-tile" href="dashboard_guru.php?view=nilai">
                    <strong>Lihat Nilai</strong>
                    <span>Pantau hasil latihan terbaru</span>
                </a>
                <a class="action-tile" href="dashboard_guru.php?view=statistik">
                    <strong>Lihat Statistik</strong>
                    <span>Analisis performa siswa dan kelas</span>
                </a>
            </section>
            
        <?php elseif ($view === 'siswa'): ?>
            <section class="management-layout">
                <?php if (isset($_GET['edit_siswa'])): 
                    $editSiswaId = (int) $_GET['edit_siswa'];
                    $editSiswaQuery = mysqli_query($koneksi, "SELECT * FROM users WHERE id = $editSiswaId AND role = 'siswa' LIMIT 1");
                    $editSiswaData = mysqli_fetch_assoc($editSiswaQuery);
                    if ($editSiswaData):
                ?>
                    <form class="manage-form" method="POST" data-validate>
                        <p class="eyebrow">Edit Siswa</p>
                        <h2>Perbarui Nama Siswa</h2>
                        <input type="hidden" name="form_type" value="edit_siswa">
                        <input type="hidden" name="id" value="<?= (int) $editSiswaData['id']; ?>">

                        <label>Nama Lengkap</label>
                        <input type="text" name="nama_siswa" value="<?= e($editSiswaData['nama']); ?>" required>

                        <button class="btn primary full" type="submit">Simpan Perubahan</button>
                        <a class="btn ghost full" href="dashboard_guru.php?view=siswa">Batal Edit</a>
                    </form>
                <?php endif; endif; ?>

                <?php if (!isset($_GET['edit_siswa'])): ?>
                    <aside class="student-detail-panel">
                        <?php if ($studentDetail): ?>
                            <?php
                            $materiList = gradiezh_materi();
                            $materiDone = (int) $studentDetail['materi_selesai'];
                            $trackedDone = count($studentCompleted);
                            $latihanDone = $studentNilai !== null;
                            $correctCount = 0;
                            $reviewTotal = count($studentReview);
                            foreach ($studentReview as $answerItem) {
                                if (!empty($answerItem['is_correct'])) {
                                    $correctCount++;
                                }
                            }
                            ?>
                            <div class="detail-head">
                                <div>
                                    <p class="eyebrow">Detail Siswa</p>
                                    <h2><?= e($studentDetail['nama']); ?></h2>
                                </div>
                                <a class="btn tiny ghost" href="dashboard_guru.php?view=siswa">Tutup</a>
                            </div>

                            <div class="detail-metrics">
                                <div>
                                    <span>Materi</span>
                                    <strong><?= $materiDone; ?>/5</strong>
                                </div>
                                <div>
                                    <span>Aktivitas</span>
                                    <strong><?= $trackedDone; ?></strong>
                                </div>
                                <div>
                                    <span>Latihan</span>
                                    <strong><?= $latihanDone ? (int) $studentNilai['skor'] : '-'; ?></strong>
                                </div>
                            </div>

                            <div class="detail-section">
                                <h3>Progress Belajar</h3>
                                <div class="learning-checklist">
                                    <?php foreach ($materiList as $materiId => $materi): ?>
                                        <?php
                                        $materiKey = 'materi_' . $materiId;
                                        $contohKey = 'contoh_' . $materiId;
                                        ?>
                                        <div class="learning-row">
                                            <div>
                                                <strong>Materi <?= (int) $materiId; ?></strong>
                                                <span><?= e($materi['title']); ?></span>
                                            </div>
                                            <div class="status-pair">
                                                <span class="status-badge <?= isset($studentCompleted[$materiKey]) ? 'done' : ''; ?>">Materi</span>
                                                <span class="status-badge <?= isset($studentCompleted[$contohKey]) ? 'done' : ''; ?>">Contoh</span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="learning-row">
                                        <div>
                                            <strong>Kalkulator</strong>
                                            <span>Alat bantu gradien interaktif</span>
                                        </div>
                                        <div class="status-pair">
                                            <span class="status-badge <?= isset($studentCompleted['kalkulator_0']) ? 'done' : ''; ?>">Dibuka</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="detail-section">
                                <h3>Latihan Soal</h3>
                                <?php if ($studentNilai): ?>
                                    <p class="detail-note">
                                        Skor terbaik <?= (int) $studentNilai['skor']; ?>,
                                        benar <?= $reviewTotal ? $correctCount . ' dari ' . $reviewTotal : 'belum ada detail'; ?>.
                                        Total <?= count($studentNilaiAll); ?> percobaan.
                                    </p>
                                    <div class="answer-review-list">
                                        <?php foreach ($studentQuestions as $index => $question): ?>
                                            <?php
                                            $questionId = (int) $question['id'];
                                            $review = $studentReview[$questionId] ?? null;
                                            $studentAnswer = $review['jawaban_siswa'] ?? null;
                                            $answerKey = $review['kunci_jawaban'] ?? strtolower($question['jawaban']);
                                            $isCorrect = !empty($review['is_correct']);
                                            ?>
                                            <div class="answer-review-row">
                                                <div>
                                                    <strong>Soal <?= $index + 1; ?></strong>
                                                    <span><?= e($question['pertanyaan']); ?></span>
                                                </div>
                                                <div class="answer-result">
                                                    <span class="<?= $isCorrect ? 'answer-correct' : 'answer-wrong'; ?>">
                                                        <?= $isCorrect ? 'Benar' : 'Salah'; ?>
                                                    </span>
                                                    <small>
                                                        Jawab: <?= $studentAnswer ? strtoupper(e($studentAnswer)) : 'Kosong'; ?>,
                                                        Kunci: <?= strtoupper(e($answerKey)); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="detail-note">Siswa belum submit latihan soal.</p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <p class="eyebrow">Pantau Siswa</p>
                            <h2>Daftarkan Siswa</h2>
                            <form class="manage-form compact-form" method="POST" data-validate>
                                <input type="hidden" name="form_type" value="bulk_add_siswa">
                                <label>Daftar Nama Siswa</label>
                                <textarea name="daftar_siswa" rows="9" placeholder="Satu nama per baris" required></textarea>
                                <button class="btn primary full" type="submit">Simpan Daftar Siswa</button>
                            </form>
                            <p class="detail-note">Klik Detail pada tabel untuk melihat aktivitas siswa. Nama yang sudah ada akan dilewati otomatis.</p>
                        <?php endif; ?>
                    </aside>
                <?php endif; ?>

                <div class="table-panel">
                    <div class="table-head">
                        <div>
                            <p class="eyebrow">Daftar Siswa</p>
                            <h2>Manajemen Akun Siswa</h2>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Siswa</th>
                                    <th>Materi Selesai</th>
                                    <th>Nilai Latihan</th>
                                    <th>Aktivitas Terakhir</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $siswaQuery = mysqli_query($koneksi, "
                                    SELECT
                                        u.id,
                                        u.nama,
                                        COALESCE(p.materi_selesai, 0) AS materi_selesai,
                                        n.skor,
                                        n.tanggal AS tanggal_nilai,
                                        MAX(pd.completed_at) AS last_activity
                                    FROM users u 
                                    LEFT JOIN progress p ON u.id = p.user_id 
                                    LEFT JOIN nilai n ON n.user_id = u.id
                                    LEFT JOIN progress_detail pd ON pd.user_id = u.id
                                    WHERE u.role = 'siswa' 
                                    GROUP BY u.id, u.nama, p.materi_selesai, n.skor, n.tanggal
                                    ORDER BY u.nama ASC
                                ");
                                $no = 1;
                                $hasSiswaList = false;
                                while ($row = mysqli_fetch_assoc($siswaQuery)):
                                    $hasSiswaList = true;
                                ?>
                                    <tr>
                                        <td data-label="No"><?= $no++; ?></td>
                                        <td data-label="Nama Siswa"><?= e($row['nama']); ?></td>
                                        <td data-label="Materi Selesai"><?= (int) $row['materi_selesai']; ?> / 5</td>
                                        <td data-label="Nilai Latihan"><?php
                                            $bestSkor = $row['skor'];
                                            $siswaAttempts = get_attempt_count($koneksi, (int)$row['id']);
                                            if ($bestSkor === null) {
                                                echo 'Belum';
                                            } else {
                                                echo (int) $bestSkor . ' (' . $siswaAttempts . 'x)';
                                            }
                                        ?></td>
                                        <td data-label="Aktivitas Terakhir">
                                            <?php
                                            $lastActivity = $row['last_activity'] ?: $row['tanggal_nilai'];
                                            echo $lastActivity ? e(date('d M Y H:i', strtotime($lastActivity))) : 'Belum ada';
                                            ?>
                                        </td>
                                        <td class="table-actions" data-label="Aksi">
                                            <a class="btn tiny" href="dashboard_guru.php?view=siswa&detail_siswa=<?= (int) $row['id']; ?>">Detail</a>
                                            <a class="btn tiny" href="dashboard_guru.php?view=siswa&edit_siswa=<?= (int) $row['id']; ?>">Edit</a>
                                            <a class="btn tiny danger" data-confirm="Hapus siswa ini? Semua data nilai dan progressnya akan ikut terhapus permanen." href="dashboard_guru.php?view=siswa&hapus_siswa=<?= (int) $row['id']; ?>">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                <?php if (!$hasSiswaList): ?>
                                    <tr>
                                        <td colspan="6" class="empty-cell">Belum ada siswa terdaftar.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

        <?php elseif ($view === 'soal'): ?>
            <section class="management-layout">
                <div class="form-stack">
                    <form class="manage-form" method="POST" data-validate>
                        <p class="eyebrow">Kode Latihan</p>
                        <h2>Atur Kode Masuk</h2>
                        <input type="hidden" name="form_type" value="update_latihan_code">

                        <label>Kode untuk siswa</label>
                        <input type="text" name="latihan_code" value="<?= e($currentLatihanCode); ?>" autocomplete="off" required>

                        <button class="btn primary full" type="submit">Simpan Kode</button>
                    </form>

                    <form class="manage-form" method="POST" data-validate>
                        <p class="eyebrow">Durasi Latihan</p>
                        <h2>Atur Waktu (Menit)</h2>
                        <input type="hidden" name="form_type" value="update_latihan_duration">

                        <label>Durasi (menit)</label>
                        <input type="number" name="latihan_duration" value="<?= e($currentLatihanDuration); ?>" min="1" step="1" required>

                        <button class="btn primary full" type="submit">Simpan Durasi</button>
                    </form>

                    <form class="manage-form" method="POST" data-validate>
                        <p class="eyebrow"><?= $editData ? 'Edit soal' : 'Tambah soal'; ?></p>
                        <h2><?= $editData ? 'Perbarui Soal' : 'Soal Baru'; ?></h2>
                        <input type="hidden" name="form_type" value="<?= $editData ? 'edit' : 'add'; ?>">
                        <?php if ($editData): ?>
                            <input type="hidden" name="id" value="<?= (int) $editData['id']; ?>">
                        <?php endif; ?>

                        <label>Pertanyaan</label>
                        <textarea name="pertanyaan" rows="4" required><?= e($editData['pertanyaan'] ?? ''); ?></textarea>

                        <div class="two-col">
                            <label>Opsi A<input type="text" name="opsi_a" value="<?= e($editData['opsi_a'] ?? ''); ?>" required></label>
                            <label>Opsi B<input type="text" name="opsi_b" value="<?= e($editData['opsi_b'] ?? ''); ?>" required></label>
                            <label>Opsi C<input type="text" name="opsi_c" value="<?= e($editData['opsi_c'] ?? ''); ?>" required></label>
                            <label>Opsi D<input type="text" name="opsi_d" value="<?= e($editData['opsi_d'] ?? ''); ?>" required></label>
                        </div>

                        <label>Jawaban benar</label>
                        <select name="jawaban" required>
                            <?php foreach (['a', 'b', 'c', 'd'] as $option): ?>
                                <option value="<?= $option; ?>" <?= ($editData['jawaban'] ?? '') === $option ? 'selected' : ''; ?>><?= strtoupper($option); ?></option>
                            <?php endforeach; ?>
                        </select>

                        <button class="btn primary full" type="submit"><?= $editData ? 'Simpan Perubahan' : 'Tambah Soal'; ?></button>
                        <?php if ($editData): ?>
                            <a class="btn ghost full" href="dashboard_guru.php?view=soal">Batal Edit</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="table-panel">
                    <div class="table-head">
                        <div>
                            <p class="eyebrow">Bank Soal</p>
                            <h2>Manajemen Soal</h2>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Pertanyaan</th>
                                    <th>Jawaban</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $soalQuery = mysqli_query($koneksi, "SELECT * FROM soal ORDER BY id DESC");
                                $no = 1;
                                $hasSoal = false;
                                while ($row = mysqli_fetch_assoc($soalQuery)):
                                    $hasSoal = true;
                                ?>
                                    <tr>
                                        <td data-label="No"><?= $no++; ?></td>
                                        <td data-label="Pertanyaan"><?= e($row['pertanyaan']); ?></td>
                                        <td data-label="Jawaban"><?= strtoupper(e($row['jawaban'])); ?></td>
                                        <td class="table-actions" data-label="Aksi">
                                            <a class="btn tiny" href="dashboard_guru.php?view=soal&edit=<?= (int) $row['id']; ?>">Edit</a>
                                            <a class="btn tiny danger" data-confirm="Hapus soal ini?" href="dashboard_guru.php?view=soal&hapus=<?= (int) $row['id']; ?>">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                <?php if (!$hasSoal): ?>
                                    <tr>
                                        <td colspan="4" class="empty-cell">Belum ada soal tersimpan.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        <?php elseif ($view === 'nilai'): ?>
            <section class="table-panel full-panel">
                <div class="table-head">
                    <div>
                        <p class="eyebrow">Hasil Siswa</p>
                        <h2>Data Nilai Latihan</h2>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Percobaan</th>
                                <th>Nilai</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $nilaiQuery = mysqli_query($koneksi, "SELECT n.id, n.user_id, n.skor, n.tanggal, n.attempt_number, u.nama FROM nilai n JOIN users u ON u.id = n.user_id ORDER BY n.tanggal DESC");
                            $hasNilai = false;
                            while ($row = mysqli_fetch_assoc($nilaiQuery)):
                                $hasNilai = true;
                            ?>
                                <tr>
                                    <td data-label="Nama"><?= e($row['nama']); ?></td>
                                    <td data-label="Percobaan">#<?= (int) ($row['attempt_number'] ?? 1); ?></td>
                                    <td data-label="Nilai"><?= (int) $row['skor']; ?></td>
                                    <td data-label="Tanggal"><?= e(date('d M Y H:i', strtotime($row['tanggal']))); ?></td>
                                    <td class="table-actions" data-label="Aksi">
                                        <a class="btn tiny danger" data-confirm="Hapus semua riwayat latihan untuk <?= e($row['nama']); ?>?" href="dashboard_guru.php?view=nilai&reset_nilai=<?= (int) $row['user_id']; ?>">Hapus Semua Riwayat</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            <?php if (!$hasNilai): ?>
                                <tr>
                                    <td colspan="5" class="empty-cell">Belum ada nilai tersimpan.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php else: ?>
            <section class="stats-grid">
                <article class="stat-card">
                    <span>Rata-Rata Kelas</span>
                    <strong><?= $rataNilai; ?></strong>
                </article>
                <article class="stat-card">
                    <span>Nilai Tertinggi</span>
                    <strong><?= (int) $nilaiTertinggi; ?></strong>
                </article>
                <article class="stat-card">
                    <span>Nilai Terendah</span>
                    <strong><?= (int) $nilaiTerendah; ?></strong>
                </article>
            </section>

            <section class="rank-layout">
                <article class="rank-panel" style="grid-column: 1 / -1;">
                    <p class="eyebrow">Leaderboard</p>
                    <h2>Peringkat Seluruh Siswa</h2>
                    <?php
                    $rankQuery = mysqli_query($koneksi, "SELECT u.nama, MAX(n.skor) AS skor FROM nilai n JOIN users u ON u.id = n.user_id GROUP BY u.id, u.nama ORDER BY skor DESC, n.tanggal ASC");
                    $hasRank = false;
                    $rank = 1;
                    while ($row = mysqli_fetch_assoc($rankQuery)):
                        $hasRank = true;
                        $medal = '';
                        $rowStyle = '';
                        if ($rank === 1) {
                            $medal = '🥇';
                            $rowStyle = 'style="background: rgba(255, 215, 0, 0.1); border-left: 4px solid gold;"';
                        } elseif ($rank === 2) {
                            $medal = '🥈';
                            $rowStyle = 'style="background: rgba(192, 192, 192, 0.1); border-left: 4px solid silver;"';
                        } elseif ($rank === 3) {
                            $medal = '🥉';
                            $rowStyle = 'style="background: rgba(205, 127, 50, 0.1); border-left: 4px solid #cd7f32;"';
                        } else {
                            $medal = "<span style='display:inline-block; width:1.5rem; text-align:center; color:gray; font-size: 0.9em;'>$rank.</span>";
                        }
                    ?>
                        <div class="rank-row" <?= $rowStyle; ?>>
                            <span style="display:flex; align-items:center; gap:8px;">
                                <?= $medal; ?> <?= e($row['nama']); ?>
                            </span>
                            <strong><?= (int) $row['skor']; ?></strong>
                        </div>
                    <?php 
                        $rank++;
                    endwhile; 
                    ?>
                    <?php if (!$hasRank): ?>
                        <p class="empty-state">Belum ada nilai tersimpan.</p>
                    <?php endif; ?>
                </article>
            </section>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
