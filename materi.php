<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/data_materi.php';
require_login('siswa');

$materi = gradiezh_materi();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$current = $materi[$id] ?? null;

if ($current) {
    update_student_progress($koneksi, $_SESSION['user_id'], $id);
    mark_progress($koneksi, $_SESSION['user_id'], 'materi', $id);
}

$progress = progress_percent($koneksi, $_SESSION['user_id']);
$page_title = $current ? $current['title'] : 'Materi';
require_once __DIR__ . '/header.php';
?>

<div class="app-shell">
    <?php require_once __DIR__ . '/sidebar_siswa.php'; ?>

    <main class="app-main">
        <section class="topbar">
            <div>
                <p class="eyebrow">Materi Gradien</p>
                <h1><?= $current ? e($current['title']) : 'Ayo Mulai Petualangan Belajarmu! 🚀'; ?></h1>
            </div>
            <div class="mini-progress">
                <span><?= $progress['percent']; ?>%</span>
                <div class="progress-bar"><span style="width: <?= $progress['percent']; ?>%"></span></div>
            </div>
        </section>

        <?php if (!$current): ?>
            <section class="materi-grid">
                <?php foreach ($materi as $itemId => $item): ?>
                    <a class="materi-card <?= $itemId === 1 ? 'featured' : ''; ?>" href="materi.php?id=<?= $itemId; ?>">
                        <span class="planet-badge"><?= $itemId; ?></span>
                        <p class="eyebrow"><?= e($item['tag']); ?></p>
                        <h2><?= e($item['title']); ?></h2>
                        <p><?= e($item['summary']); ?></p>
                        <strong><?= $item['formula']; ?></strong>
                    </a>
                <?php endforeach; ?>
            </section>

            <div class="flow-nav single">
                <a class="btn primary" href="materi.php?id=1">Next: Materi 1</a>
            </div>
        <?php else: ?>
            <?php
            $manualImage = "assets/img/materi-$id.png";
            $manualImagePath = __DIR__ . "/$manualImage";
            ?>
            <section class="lesson-layout">
                <article class="lesson-panel">
                    <p class="eyebrow"><?= e($current['tag']); ?></p>
                    <h2><?= $current['summary']; ?></h2>
                    <div class="formula-box"><?= $current['formula']; ?></div>
                    <ul class="lesson-list">
                        <?php foreach ($current['detail'] as $detail): ?>
                            <li><?= $detail; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </article>

                <aside class="graph-illustration" aria-label="Ilustrasi gradien">
                    <?php if (file_exists($manualImagePath)): ?>
                        <figure class="lesson-image-frame">
                            <img src="<?= e($manualImage); ?>?v=<?= filemtime($manualImagePath); ?>" alt="Ilustrasi <?= e($current['title']); ?>">
                        </figure>
                    <?php else: ?>
                        <div class="mini-graph">
                            <span class="axis horizontal"></span>
                            <span class="axis vertical"></span>
                            <span class="line"></span>
                            <span class="point start"></span>
                            <span class="point end"></span>
                        </div>
                    <?php endif; ?>
                    <p>Perubahan posisi pada sumbu X dan Y menentukan kemiringan garis.</p>
                </aside>
            </section>

            <div class="flow-nav">
                <a class="btn ghost" href="materi.php">Back: Daftar Materi</a>
                <a class="btn primary" href="contoh.php?id=<?= $id; ?>">Next: Contoh Soal</a>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
