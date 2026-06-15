<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/data_materi.php';
require_login('siswa');

$userId = (int) $_SESSION['user_id'];

// Handle reset progress
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_progress') {
    if (reset_student_progress($koneksi, $userId)) {
        flash('success', 'Progres belajarmu telah direset! Selamat datang kembali, siap memulai petualangan baru? 🚀');
        redirect_to('progress_siswa.php');
    } else {
        flash('error', 'Terjadi kesalahan saat mereset progress.');
    }
}

$progress = progress_percent($koneksi, $userId);
$materiDone = $progress['done'];

// Check latihan status
$nilaiQuery = mysqli_query($koneksi, "SELECT skor, jawaban_detail, tanggal FROM nilai WHERE user_id = $userId ORDER BY tanggal DESC LIMIT 1");
$nilaiData = mysqli_fetch_assoc($nilaiQuery);
$latihanDone = $nilaiData !== null;

// Get per-item completion data
$completed = get_completed_items($koneksi, $userId);

// Build the learning path steps (non-sequential)
$materi = gradiezh_materi();
$steps = [];

foreach ($materi as $id => $item) {
    $steps[] = [
        'type' => 'materi',
        'id' => $id,
        'title' => $item['title'],
        'desc' => $item['summary'],
        'done' => is_item_done($completed, 'materi', $id),
        'link' => 'materi.php?id=' . $id,
        'tag' => $item['tag'],
        'icon' => '📘',
        'label' => 'Materi ' . $id,
    ];
    $steps[] = [
        'type' => 'contoh',
        'id' => $id,
        'title' => $item['title'],
        'desc' => 'Latih pemahaman dengan contoh soal untuk ' . strtolower($item['tag']) . '.',
        'done' => is_item_done($completed, 'contoh', $id),
        'link' => 'contoh.php?id=' . $id,
        'tag' => 'Contoh soal',
        'icon' => '✏️',
        'label' => 'Contoh ' . $id,
    ];
}

$steps[] = [
    'type' => 'kalkulator',
    'id' => 0,
    'title' => 'Kalkulator Gradien Interaktif',
    'desc' => 'Gunakan kalkulator interaktif untuk menghitung gradien dan melihat grafik.',
    'done' => is_item_done($completed, 'kalkulator', 0),
    'link' => 'kalkulator.php',
    'tag' => 'Alat bantu',
    'icon' => '🧮',
    'label' => 'Kalkulator',
];

$steps[] = [
    'type' => 'latihan',
    'id' => 0,
    'title' => 'Latihan Soal Pilihan Ganda',
    'desc' => 'Kerjakan 10 soal pilihan ganda untuk menguji pemahaman.',
    'done' => $latihanDone,
    'link' => 'latihan.php',
    'tag' => 'Evaluasi akhir',
    'icon' => '🏆',
    'label' => 'Latihan',
];

$totalSteps = count($steps);
$doneSteps = 0;
foreach ($steps as $step) {
    if ($step['done']) {
        $doneSteps++;
    }
}
$overallPercent = $totalSteps > 0 ? (int) round(($doneSteps / $totalSteps) * 100) : 0;

// Latihan review data
$correctCount = 0;
$totalSoal = 10;
if ($latihanDone && !empty($nilaiData['jawaban_detail'])) {
    $reviewData = json_decode($nilaiData['jawaban_detail'], true) ?: [];
    $totalSoal = count($reviewData) ?: 10;
    foreach ($reviewData as $ans) {
        if ($ans['is_correct']) {
            $correctCount++;
        }
    }
} elseif ($latihanDone) {
    $correctCount = (int) round(((int) $nilaiData['skor'] / 100) * $totalSoal);
}

// SVG ring calculations
$radius = 54;
$circumference = round(2 * 3.14159 * $radius);
$offset = round($circumference * (1 - $overallPercent / 100));

$page_title = 'Progress Belajar';
require_once __DIR__ . '/header.php';
?>

<style>
    /* ━━ Progress Page Scoped Styles ━━ */

    .pg-hero {
        display: grid;
        grid-template-columns: auto 1fr;
        align-items: center;
        gap: 32px;
        padding: 32px;
        margin-bottom: 22px;
        border-radius: 16px;
        border: 1px solid rgba(58, 141, 255, 0.25);
        background: linear-gradient(135deg, rgba(58, 141, 255, 0.12) 0%, rgba(103, 232, 249, 0.06) 50%, rgba(255, 209, 102, 0.04) 100%);
        box-shadow: 0 8px 40px rgba(0, 0, 0, 0.28), inset 0 1px 0 rgba(255, 255, 255, 0.06);
        backdrop-filter: blur(20px);
        animation: fadeUp 0.4s ease;
        position: relative;
        overflow: hidden;
    }

    .pg-hero::before {
        content: "";
        position: absolute;
        top: -60%;
        right: -20%;
        width: 320px;
        height: 320px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(58, 141, 255, 0.12), transparent 70%);
        pointer-events: none;
    }

    .pg-ring-wrap {
        position: relative;
        width: 150px;
        height: 150px;
        flex-shrink: 0;
    }

    .pg-ring-svg {
        width: 100%;
        height: 100%;
        transform: rotate(-90deg);
        filter: drop-shadow(0 0 12px rgba(103, 232, 249, 0.35));
    }

    .pg-ring-bg {
        fill: none;
        stroke: rgba(255, 255, 255, 0.07);
        stroke-width: 10;
    }

    .pg-ring-fill {
        fill: none;
        stroke: url(#pgGrad);
        stroke-width: 10;
        stroke-linecap: round;
        stroke-dasharray:
            <?= $circumference ?>
        ;
        stroke-dashoffset:
            <?= $circumference ?>
        ;
        animation: pgRingAnim 1.4s ease-out 0.3s forwards;
    }

    @keyframes pgRingAnim {
        to {
            stroke-dashoffset:
                <?= $offset ?>
            ;
        }
    }

    .pg-ring-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .pg-ring-num {
        font-size: 2.4rem;
        font-weight: 900;
        color: #fff;
        line-height: 1;
        text-shadow: 0 0 20px rgba(103, 232, 249, 0.5);
    }

    .pg-ring-sub {
        font-size: 0.78rem;
        color: var(--soft);
        font-weight: 700;
        margin-top: 2px;
    }

    .pg-hero-body h2 {
        margin: 0 0 6px;
        font-size: 1.5rem;
        color: #fff;
    }

    .pg-hero-body>p {
        margin: 0 0 18px;
        color: var(--soft);
        line-height: 1.65;
        font-size: 0.95rem;
    }

    .pg-bar-track {
        height: 12px;
        background: rgba(255, 255, 255, 0.08);
        border-radius: 99px;
        overflow: hidden;
    }

    .pg-bar-fill {
        height: 100%;
        border-radius: 99px;
        background: linear-gradient(90deg, var(--blue), var(--cyan));
        box-shadow: 0 0 16px rgba(58, 141, 255, 0.5);
        width: 0%;
        animation: pgBarGrow 1.2s ease-out 0.5s forwards;
    }

    @keyframes pgBarGrow {
        to {
            width:
                <?= $overallPercent ?>
                %;
        }
    }

    /* ━━ Summary Cards ━━ */
    .pg-stats {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 28px;
    }

    .pg-stat {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 20px;
        border-radius: 14px;
        border: 1px solid var(--line);
        background: linear-gradient(145deg, rgba(255, 255, 255, 0.08), rgba(255, 255, 255, 0.02));
        box-shadow: 0 4px 24px rgba(0, 0, 0, 0.18);
        backdrop-filter: blur(14px);
        transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
        animation: fadeUp 0.4s ease both;
    }

    .pg-stat:nth-child(1) {
        animation-delay: 0.1s;
    }

    .pg-stat:nth-child(2) {
        animation-delay: 0.15s;
    }

    .pg-stat:nth-child(3) {
        animation-delay: 0.2s;
    }

    .pg-stat:nth-child(4) {
        animation-delay: 0.25s;
    }

    .pg-stat:hover {
        transform: translateY(-4px);
        border-color: rgba(58, 141, 255, 0.45);
        box-shadow: 0 8px 32px rgba(58, 141, 255, 0.18);
    }

    .pg-stat-icon {
        width: 52px;
        height: 52px;
        display: grid;
        place-items: center;
        border-radius: 14px;
        font-size: 1.5rem;
        flex-shrink: 0;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    .pg-stat-icon.mat {
        background: rgba(58, 141, 255, 0.15);
        border-color: rgba(58, 141, 255, 0.25);
    }

    .pg-stat-icon.cth {
        background: rgba(103, 232, 249, 0.12);
        border-color: rgba(103, 232, 249, 0.22);
    }

    .pg-stat-icon.kal {
        background: rgba(255, 209, 102, 0.12);
        border-color: rgba(255, 209, 102, 0.22);
    }

    .pg-stat-icon.lat {
        background: rgba(85, 217, 141, 0.12);
        border-color: rgba(85, 217, 141, 0.22);
    }

    .pg-stat strong {
        display: block;
        color: #fff;
        font-size: 1.15rem;
        margin-bottom: 2px;
    }

    .pg-stat small {
        color: var(--soft);
        font-size: 0.82rem;
        font-weight: 600;
    }

    /* ━━ Timeline ━━ */
    .pg-timeline-head {
        margin-bottom: 20px;
    }

    .pg-timeline-head h2 {
        margin: 0;
        color: #fff;
        font-size: 1.35rem;
    }

    .pg-timeline {
        position: relative;
        padding-left: 36px;
    }

    .pg-timeline::before {
        content: "";
        position: absolute;
        left: 15px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: linear-gradient(180deg, rgba(58, 141, 255, 0.4), rgba(103, 232, 249, 0.2), rgba(255, 255, 255, 0.06));
        border-radius: 2px;
    }

    .pg-step {
        position: relative;
        display: grid;
        grid-template-columns: 1fr;
        margin-bottom: 6px;
        text-decoration: none;
        color: inherit;
    }

    .pg-step:last-child {
        margin-bottom: 0;
    }

    .pg-dot {
        position: absolute;
        left: -36px;
        top: 18px;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        z-index: 2;
        transition: all 0.3s ease;
    }

    .pg-step.done .pg-dot {
        background: rgba(85, 217, 141, 0.2);
        border: 2px solid rgba(85, 217, 141, 0.7);
        box-shadow: 0 0 14px rgba(85, 217, 141, 0.3);
        color: #55d98d;
    }

    .pg-step.pending .pg-dot {
        background: rgba(255, 255, 255, 0.04);
        border: 2px solid rgba(255, 255, 255, 0.12);
        color: rgba(185, 199, 216, 0.4);
    }

    .pg-card {
        padding: 18px 22px;
        border-radius: 12px;
        border: 1px solid var(--line);
        background: linear-gradient(145deg, rgba(255, 255, 255, 0.065), rgba(255, 255, 255, 0.02));
        backdrop-filter: blur(12px);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .pg-step.done .pg-card {
        border-color: rgba(85, 217, 141, 0.18);
    }

    .pg-step:hover .pg-card {
        transform: translateX(6px);
        border-color: rgba(58, 141, 255, 0.5);
        box-shadow: 0 4px 28px rgba(58, 141, 255, 0.15);
    }

    .pg-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 6px;
    }

    .pg-card-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .pg-step.done .pg-card-badge {
        background: rgba(85, 217, 141, 0.12);
        color: #55d98d;
        border: 1px solid rgba(85, 217, 141, 0.25);
    }

    .pg-step.pending .pg-card-badge {
        background: rgba(255, 255, 255, 0.04);
        color: var(--soft);
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    .pg-card-tag {
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        color: var(--cyan);
        letter-spacing: 0.03em;
    }

    .pg-card h3 {
        margin: 0 0 4px;
        font-size: 1rem;
        font-weight: 800;
        line-height: 1.4;
    }

    .pg-step.done .pg-card h3 {
        color: #fff;
    }

    .pg-step.pending .pg-card h3 {
        color: var(--soft);
    }

    .pg-card p {
        margin: 0;
        font-size: 0.84rem;
        color: var(--soft);
        line-height: 1.55;
        opacity: 0.85;
    }

    /* ━━ Result Section ━━ */
    .pg-result-section {
        margin-top: 8px;
        margin-bottom: 24px;
    }

    .pg-result-section h2 {
        margin: 0 0 16px;
        color: #fff;
    }

    .pg-result-box {
        display: grid;
        grid-template-columns: auto 1fr;
        align-items: center;
        gap: 32px;
        padding: 32px;
        border-radius: 16px;
        border: 1px solid rgba(85, 217, 141, 0.2);
        background: linear-gradient(145deg, rgba(85, 217, 141, 0.06), rgba(58, 141, 255, 0.04));
        box-shadow: 0 8px 40px rgba(0, 0, 0, 0.22);
        backdrop-filter: blur(18px);
    }

    .pg-score-donut {
        position: relative;
        width: 110px;
        height: 110px;
        flex-shrink: 0;
    }

    .pg-score-donut svg {
        width: 100%;
        height: 100%;
        transform: rotate(-90deg);
    }

    .pg-score-donut .bg {
        fill: none;
        stroke: rgba(255, 255, 255, 0.06);
        stroke-width: 8;
    }

    .pg-score-donut .fill {
        fill: none;
        stroke-width: 8;
        stroke-linecap: round;
    }

    .pg-score-donut .fill.good {
        stroke: #55d98d;
    }

    .pg-score-donut .fill.low {
        stroke: #ff6b6b;
    }

    .pg-score-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .pg-score-center strong {
        font-size: 2rem;
        color: #fff;
        line-height: 1;
    }

    .pg-score-center span {
        font-size: 0.72rem;
        color: var(--soft);
        font-weight: 700;
    }

    .pg-result-rows {
        display: grid;
        gap: 10px;
    }

    .pg-result-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 16px;
        border-radius: 10px;
        border: 1px solid var(--line);
        background: rgba(255, 255, 255, 0.03);
    }

    .pg-result-row span {
        color: var(--soft);
        font-size: 0.9rem;
    }

    .pg-result-row strong {
        font-size: 0.95rem;
    }

    .pg-result-row .good {
        color: #55d98d;
    }

    .pg-result-row .bad {
        color: #ff6b6b;
    }

    /* ━━ Responsive ━━ */
    @media (max-width: 1100px) {
        .pg-stats {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 680px) {
        .pg-hero {
            grid-template-columns: 1fr;
            justify-items: center;
            text-align: center;
            padding: 24px 20px;
            gap: 20px;
        }

        .pg-ring-wrap {
            width: 120px;
            height: 120px;
        }

        .pg-ring-num {
            font-size: 1.9rem;
        }

        .pg-stats {
            grid-template-columns: 1fr;
        }

        .pg-stat {
            padding: 16px;
        }

        .pg-result-box {
            grid-template-columns: 1fr;
            justify-items: center;
            text-align: center;
            padding: 24px 20px;
            gap: 20px;
        }
    }
</style>

<div class="app-shell">
    <?php require_once __DIR__ . '/sidebar_siswa.php'; ?>

    <main class="app-main">
        <section class="topbar">
            <div>
                <p class="eyebrow">Progres Belajar</p>
                <h1>Perjalanan Belajarmu</h1>
            </div>
            <a class="btn ghost" href="dashboard_siswa.php">Kembali ke Home</a>
        </section>

        <!-- ━━ Hero ━━ -->
        <section class="pg-hero">
            <div class="pg-ring-wrap">
                <svg viewBox="0 0 120 120" class="pg-ring-svg">
                    <defs>
                        <linearGradient id="pgGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#3a8dff" />
                            <stop offset="100%" stop-color="#67e8f9" />
                        </linearGradient>
                    </defs>
                    <circle cx="60" cy="60" r="<?= $radius ?>" class="pg-ring-bg" />
                    <circle cx="60" cy="60" r="<?= $radius ?>" class="pg-ring-fill" />
                </svg>
                <div class="pg-ring-center">
                    <span class="pg-ring-num"><?= $overallPercent ?>%</span>
                    <span class="pg-ring-sub">selesai</span>
                </div>
            </div>
            <div class="pg-hero-body">
                <h2><?= $doneSteps ?> dari <?= $totalSteps ?> langkah selesai</h2>
                <p>
                    <?php if ($overallPercent === 100): ?>
                        🎉 Selamat! Kamu telah menyelesaikan seluruh alur belajar gradien.
                    <?php elseif ($overallPercent >= 50): ?>
                        🚀 Bagus! Kamu sudah melewati setengah perjalanan. Terus semangat!
                    <?php elseif ($overallPercent > 0): ?>
                        💡 Kamu sudah mulai belajar. Ayo lanjutkan perjalananmu!
                    <?php else: ?>
                        👋 Belum ada langkah yang diselesaikan. Mulai dari Materi 1!
                    <?php endif; ?>
                </p>
                <div class="pg-bar-track">
                    <div class="pg-bar-fill"></div>
                </div>
            </div>
        </section>

        <?php if ($overallPercent === 100): ?>
            <!-- ━━ Completion Guide ━━ -->
            <style>
                .pg-completion-guide {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 20px;
                    margin-bottom: 28px;
                }

                .pg-guide-card {
                    padding: 28px;
                    border-radius: 16px;
                    border: 1px solid rgba(85, 217, 141, 0.25);
                    background: linear-gradient(145deg, rgba(85, 217, 141, 0.08), rgba(58, 141, 255, 0.04));
                    backdrop-filter: blur(16px);
                    box-shadow: 0 8px 40px rgba(0, 0, 0, 0.22);
                }

                .pg-guide-card h3 {
                    margin: 0 0 12px;
                    font-size: 1.1rem;
                    color: #fff;
                }

                .pg-guide-card p {
                    margin: 0 0 10px;
                    color: var(--soft);
                    font-size: 0.9rem;
                    line-height: 1.6;
                }

                .pg-guide-card p:last-child {
                    margin-bottom: 0;
                }

                .pg-guide-list {
                    list-style: none;
                    padding: 0;
                    margin: 0;
                }

                .pg-guide-list li {
                    padding: 8px 0 8px 24px;
                    position: relative;
                    color: var(--soft);
                    font-size: 0.9rem;
                    line-height: 1.6;
                }

                .pg-guide-list li::before {
                    content: "✓";
                    position: absolute;
                    left: 0;
                    color: #55d98d;
                    font-weight: 700;
                }

                .pg-action-buttons {
                    display: flex;
                    gap: 12px;
                    margin-top: 20px;
                }

                .pg-btn-reset {
                    flex: 1;
                    padding: 12px 20px;
                    border-radius: 10px;
                    border: 1px solid rgba(255, 107, 107, 0.3);
                    background: rgba(255, 107, 107, 0.1);
                    color: #ff6b6b;
                    font-weight: 600;
                    font-size: 0.9rem;
                    cursor: pointer;
                    transition: all 0.2s ease;
                    text-align: center;
                    text-decoration: none;
                }

                .pg-btn-reset:hover {
                    background: rgba(255, 107, 107, 0.15);
                    border-color: rgba(255, 107, 107, 0.5);
                    box-shadow: 0 0 16px rgba(255, 107, 107, 0.2);
                }

                .pg-btn-review {
                    flex: 1;
                    padding: 12px 20px;
                    border-radius: 10px;
                    border: 1px solid rgba(85, 217, 141, 0.3);
                    background: rgba(85, 217, 141, 0.1);
                    color: #55d98d;
                    font-weight: 600;
                    font-size: 0.9rem;
                    cursor: pointer;
                    transition: all 0.2s ease;
                    text-align: center;
                    text-decoration: none;
                }

                .pg-btn-review:hover {
                    background: rgba(85, 217, 141, 0.15);
                    border-color: rgba(85, 217, 141, 0.5);
                    box-shadow: 0 0 16px rgba(85, 217, 141, 0.2);
                }

                @media (max-width: 680px) {
                    .pg-completion-guide {
                        grid-template-columns: 1fr;
                    }

                    .pg-action-buttons {
                        flex-direction: column;
                    }
                }
            </style>
            <section class="pg-completion-guide">
                <div class="pg-guide-card">
                    <h3>🎯 Apa Selanjutnya?</h3>
                    <p>Selamat! Kamu telah menguasai konsep gradien secara menyeluruh. Berikut pilihan yang bisa kamu
                        lakukan:</p>
                    <ul class="pg-guide-list">
                        <li>Pelajari kembali materi untuk memperdalam pemahaman</li>
                        <li>Lihat detail jawaban latihan terakhirmu</li>
                        <li>Reset progres dan mulai dari awal untuk latihan lebih lanjut</li>
                        <li>Tunjukkan hasil belajarmu kepada guru</li>
                    </ul>
                </div>
                <div class="pg-guide-card">
                    <h3>💡 Tips Penggunaan Ulang</h3>
                    <p>Jika ingin memulai lagi dari awal:</p>
                    <ul class="pg-guide-list">
                        <li>Klik tombol "Reset Progres" di bawah</li>
                        <li>Semua progress dan nilai akan dihapus</li>
                        <li>Kamu bisa belajar ulang dari materi 1</li>
                    </ul>
                    <div class="pg-action-buttons">
                        <a class="pg-btn-review" href="latihan.php">Lihat Detail Jawaban →</a>
                        <button class="pg-btn-reset" onclick="openResetModal()">Reset Progres</button>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <!-- ━━ Stats ━━ -->
        <?php
        // Count per-item stats
        $materiCount = 0;
        $contohCount = 0;
        for ($i = 1; $i <= 5; $i++) {
            if (is_item_done($completed, 'materi', $i))
                $materiCount++;
            if (is_item_done($completed, 'contoh', $i))
                $contohCount++;
        }
        $kalkulatorDone = is_item_done($completed, 'kalkulator', 0);
        ?>
        <section class="pg-stats">
            <article class="pg-stat">
                <div class="pg-stat-icon mat">📘</div>
                <div>
                    <strong><?= $materiCount ?> / 5</strong>
                    <small>Materi Dibuka</small>
                </div>
            </article>
            <article class="pg-stat">
                <div class="pg-stat-icon cth">✏️</div>
                <div>
                    <strong><?= $contohCount ?> / 5</strong>
                    <small>Contoh Soal</small>
                </div>
            </article>
            <article class="pg-stat">
                <div class="pg-stat-icon kal">🧮</div>
                <div>
                    <strong><?= $kalkulatorDone ? 'Selesai' : 'Belum' ?></strong>
                    <small>Kalkulator</small>
                </div>
            </article>
            <article class="pg-stat">
                <div class="pg-stat-icon lat">🏆</div>
                <div>
                    <strong><?= $latihanDone ? $nilaiData['skor'] . ' poin' : 'Belum' ?></strong>
                    <small>Latihan Soal</small>
                </div>
            </article>
        </section>

        <!-- ━━ Timeline ━━ -->
        <section>
            <div class="pg-timeline-head">
                <p class="eyebrow">Alur Belajar</p>
                <h2>Langkah demi Langkah</h2>
            </div>

            <div class="pg-timeline">
                <?php foreach ($steps as $i => $step): ?>
                    <a class="pg-step <?= $step['done'] ? 'done' : 'pending' ?>" href="<?= $step['link'] ?>"
                        id="step-<?= $step['type'] ?>-<?= $step['id'] ?>">
                        <span class="pg-dot">
                            <?php if ($step['done']): ?>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                            <?php else: ?>
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                </svg>
                            <?php endif; ?>
                        </span>
                        <div class="pg-card">
                            <div class="pg-card-top">
                                <span class="pg-card-tag"><?= e($step['tag']) ?></span>
                                <span class="pg-card-badge">
                                    <?= $step['done'] ? '✔ Selesai' : '○ Belum' ?>
                                </span>
                            </div>
                            <h3><?= $step['icon'] ?>     <?= e($step['label']) ?>: <?= e($step['title']) ?></h3>
                            <p><?= e($step['desc']) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <?php if ($latihanDone): ?>
            <!-- ━━ Result ━━ -->
            <?php
            $scoreRadius = 46;
            $scoreCirc = round(2 * 3.14159 * $scoreRadius);
            $scoreOffset = round($scoreCirc * (1 - (int) $nilaiData['skor'] / 100));
            $scoreClass = (int) $nilaiData['skor'] >= 70 ? 'good' : 'low';
            ?>
            <section class="pg-result-section">
                <p class="eyebrow">Hasil Latihan</p>
                <h2>Ringkasan Evaluasi</h2>

                <div class="pg-result-box">
                    <div class="pg-score-donut">
                        <svg viewBox="0 0 120 120">
                            <circle cx="60" cy="60" r="<?= $scoreRadius ?>" class="bg" />
                            <circle cx="60" cy="60" r="<?= $scoreRadius ?>" class="fill <?= $scoreClass ?>"
                                stroke-dasharray="<?= $scoreCirc ?>" stroke-dashoffset="<?= $scoreOffset ?>" />
                        </svg>
                        <div class="pg-score-center">
                            <strong><?= (int) $nilaiData['skor'] ?></strong>
                            <span>Skor</span>
                        </div>
                    </div>
                    <div class="pg-result-rows">
                        <div class="pg-result-row">
                            <span>Jawaban Benar</span>
                            <strong class="good"><?= $correctCount ?> soal</strong>
                        </div>
                        <div class="pg-result-row">
                            <span>Jawaban Salah</span>
                            <strong class="bad"><?= $totalSoal - $correctCount ?> soal</strong>
                        </div>
                        <div class="pg-result-row">
                            <span>Tanggal Pengerjaan</span>
                            <strong><?= e(date('d M Y, H:i', strtotime($nilaiData['tanggal']))) ?></strong>
                        </div>
                        <a class="btn ghost" href="latihan.php" style="margin-top: 4px; text-align: center;">Lihat Detail
                            Jawaban →</a>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <div class="flow-nav">
            <a class="btn ghost" href="dashboard_siswa.php">Back: Home</a>
            <?php if ($overallPercent < 100): ?>
                <?php
                $nextLink = 'materi.php';
                foreach ($steps as $step) {
                    if (!$step['done']) {
                        $nextLink = $step['link'];
                        break;
                    }
                }
                ?>
                <a class="btn primary" href="<?= $nextLink ?>">Lanjutkan Belajar →</a>
            <?php else: ?>
                <a class="btn primary" href="latihan.php">Lihat Detail Jawaban →</a>
            <?php endif; ?>
            <?php if ($overallPercent > 0): ?>
                <button class="btn ghost" onclick="openResetModal()" style="margin-left: auto;">🔄 Reset Progres</button>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Modal Reset Confirm -->
<style>
    .modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(4px);
        z-index: 9999;
        animation: fadeIn 0.2s ease;
    }

    .modal-overlay.active {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-content {
        background: linear-gradient(145deg, rgba(30, 41, 59, 0.95), rgba(15, 23, 42, 0.95));
        border: 1px solid rgba(255, 107, 107, 0.2);
        border-radius: 16px;
        padding: 32px;
        max-width: 450px;
        width: 90%;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
        backdrop-filter: blur(16px);
        animation: slideUp 0.3s ease;
    }

    .modal-header {
        margin-bottom: 16px;
    }

    .modal-header h2 {
        margin: 0 0 8px;
        font-size: 1.4rem;
        color: #ff6b6b;
    }

    .modal-body {
        margin-bottom: 24px;
        color: var(--soft);
        line-height: 1.6;
    }

    .modal-body p {
        margin: 0 0 12px;
    }

    .modal-body p:last-child {
        margin-bottom: 0;
    }

    .modal-body strong {
        color: #fff;
    }

    .modal-footer {
        display: flex;
        gap: 12px;
    }

    .modal-btn {
        flex: 1;
        padding: 12px 20px;
        border-radius: 10px;
        border: 1px solid transparent;
        font-weight: 600;
        font-size: 0.9rem;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .modal-btn-cancel {
        background: rgba(255, 255, 255, 0.05);
        color: var(--soft);
        border-color: rgba(255, 255, 255, 0.1);
    }

    .modal-btn-cancel:hover {
        background: rgba(255, 255, 255, 0.08);
        border-color: rgba(255, 255, 255, 0.15);
    }

    .modal-btn-confirm {
        background: linear-gradient(135deg, rgba(255, 107, 107, 0.3), rgba(255, 107, 107, 0.1));
        color: #ff6b6b;
        border-color: rgba(255, 107, 107, 0.3);
    }

    .modal-btn-confirm:hover {
        background: linear-gradient(135deg, rgba(255, 107, 107, 0.4), rgba(255, 107, 107, 0.15));
        border-color: rgba(255, 107, 107, 0.5);
        box-shadow: 0 0 20px rgba(255, 107, 107, 0.2);
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    @keyframes slideUp {
        from {
            transform: translateY(20px);
            opacity: 0;
        }

        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
</style>

<div class="modal-overlay" id="resetModal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>🔄 Reset Progres Belajar?</h2>
        </div>
        <div class="modal-body">
            <p>Kamu akan menghapus semua progres belajar kamu, termasuk:</p>
            <ul style="margin: 12px 0; padding-left: 20px; color: var(--soft);">
                <li>Materi yang sudah dibuka</li>
                <li>Contoh soal yang sudah dipelajari</li>
                <li>Nilai latihan terakhir</li>
                <li>Semua data progres belajar</li>
            </ul>
            <p><strong>Aksi ini tidak bisa dibatalkan!</strong></p>
            <p>Kamu bisa mulai belajar lagi dari awal jika ingin mengulangi materi atau bersiap untuk ujian.</p>
        </div>
        <div class="modal-footer">
            <button class="modal-btn modal-btn-cancel" onclick="closeResetModal()">Batal</button>
            <form method="POST" style="display:contents;">
                <input type="hidden" name="action" value="reset_progress">
                <button type="submit" class="modal-btn modal-btn-confirm">Ya, Reset Sekarang</button>
            </form>
        </div>
    </div>
</div>

<script>
    function openResetModal() {
        const modal = document.getElementById('resetModal');
        modal.classList.add('active');
    }

    function closeResetModal() {
        const modal = document.getElementById('resetModal');
        modal.classList.remove('active');
    }

    // Close modal when clicking outside
    document.getElementById('resetModal').addEventListener('click', function (e) {
        if (e.target === this) {
            closeResetModal();
        }
    });

    // Close with Escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeResetModal();
        }
    });
</script>

<?php require_once __DIR__ . '/footer.php'; ?>