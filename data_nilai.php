<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') { header('Location: index.php'); exit; }
include 'koneksi.php';

$nilaiList = mysqli_query($conn, "SELECT n.*, u.nama FROM nilai n JOIN users u ON n.user_id = u.id ORDER BY n.tanggal DESC");
?>
<?php include 'includes/header.php'; ?>

<div class="app-layout">
    <?php include 'includes/sidebar_guru.php'; ?>
    <main class="main-content">
        <div class="page-header fade-in">
            <h1>📊 Data Nilai Siswa</h1>
            <p>Pantau hasil latihan siswa</p>
        </div>

        <div class="card fade-in">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Siswa</th>
                            <th>Skor</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $no=1; while($n = mysqli_fetch_assoc($nilaiList)): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($n['nama']) ?></td>
                            <td>
                                <span style="color:<?= $n['skor']>=80?'var(--success)':($n['skor']>=60?'var(--warning)':'var(--danger)') ?>;font-weight:600">
                                    <?= $n['skor'] ?>
                                </span>
                            </td>
                            <td><?= date('d M Y, H:i', strtotime($n['tanggal'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>
