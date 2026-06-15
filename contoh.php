<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/data_materi.php';
require_login('siswa');

$materi = gradiezh_materi();
$contoh = gradiezh_contoh();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 1;
$id = isset($materi[$id]) ? $id : 1;
mark_progress($koneksi, $_SESSION['user_id'], 'contoh', $id);
$page_title = 'Contoh Soal';
require_once __DIR__ . '/header.php';
?>

<div class="app-shell">
    <?php require_once __DIR__ . '/sidebar_siswa.php'; ?>

    <main class="app-main">
        <section class="topbar">
            <div>
                <p class="eyebrow">Contoh Soal</p>
                <h1><?= e($materi[$id]['title']); ?></h1>
            </div>
            <a class="btn ghost" href="materi.php?id=<?= $id; ?>">Lihat Materi</a>
        </section>

        <section class="tab-row" aria-label="Pilih contoh berdasarkan materi">
            <?php foreach ($materi as $itemId => $item): ?>
                <a class="<?= $itemId === $id ? 'active' : ''; ?>" href="contoh.php?id=<?= $itemId; ?>"><?= $itemId; ?></a>
            <?php endforeach; ?>
        </section>

        <section class="example-list">
            <?php foreach ($contoh[$id] as $index => $item): ?>
                <article class="example-card">
                    <div>
                        <p class="eyebrow">Soal <?= $index + 1; ?></p>
                        <h2><?= $item['soal']; ?></h2>
                    </div>
                    <button class="btn ghost reveal-btn" type="button" data-target="step-<?= $id; ?>-<?= $index; ?>">Lihat Pembahasan</button>
                    <ol class="solution-steps" id="step-<?= $id; ?>-<?= $index; ?>" hidden>
                        <?php foreach ($item['steps'] as $step): ?>
                            <li><?= $step; ?></li>
                        <?php endforeach; ?>
                    </ol>
                </article>
            <?php endforeach; ?>
        </section>

        <div class="flow-nav">
            <a class="btn ghost" href="materi.php?id=<?= $id; ?>">Back: Materi</a>
            <?php if ($id < 5): ?>
                <a class="btn primary" href="materi.php?id=<?= $id + 1; ?>">Next: Materi <?= $id + 1; ?></a>
            <?php else: ?>
                <a class="btn primary" href="kalkulator.php">Next: Kalkulator</a>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
