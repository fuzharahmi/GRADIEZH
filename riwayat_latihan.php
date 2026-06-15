<?php
require_once __DIR__ . '/koneksi.php';
require_login('siswa');

$userId = (int) $_SESSION['user_id'];
$attempts = get_all_attempts($koneksi, $userId);
$attemptCount = count($attempts);
$bestScore = best_score($koneksi, $userId);

// Calculate average
$avgScore = 0;
if ($attemptCount > 0) {
    $totalScore = 0;
    foreach ($attempts as $a) {
        $totalScore += (int) $a['skor'];
    }
    $avgScore = round($totalScore / $attemptCount, 1);
}

// Viewing specific attempt detail?
$viewDetail = isset($_GET['detail']) ? (int) $_GET['detail'] : 0;
$detailData = null;
$detailReview = [];
if ($viewDetail > 0) {
    foreach ($attempts as $a) {
        if ((int) $a['attempt_number'] === $viewDetail) {
            $detailData = $a;
            if (!empty($a['jawaban_detail'])) {
                $detailReview = json_decode($a['jawaban_detail'], true) ?: [];
            }
            break;
        }
    }
}

$questions = [];
if ($detailData) {
    $qQuery = mysqli_query($koneksi, "SELECT * FROM soal ORDER BY id ASC LIMIT 10");
    while ($q = mysqli_fetch_assoc($qQuery)) {
        $questions[] = $q;
    }
}

$page_title = 'Riwayat Latihan';
require_once __DIR__ . '/header.php';
?>

<style>
/* ━━ Riwayat Page Scoped Styles ━━ */

.rw-hero {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    margin-bottom: 24px;
}
.rw-stat {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 22px;
    border-radius: 14px;
    border: 1px solid var(--line);
    background: linear-gradient(145deg, rgba(255,255,255,0.08), rgba(255,255,255,0.02));
    box-shadow: 0 4px 24px rgba(0,0,0,0.18);
    backdrop-filter: blur(14px);
    transition: transform 0.25s ease, border-color 0.25s ease;
    animation: fadeUp 0.4s ease both;
}
.rw-stat:nth-child(1) { animation-delay: 0.1s; }
.rw-stat:nth-child(2) { animation-delay: 0.15s; }
.rw-stat:nth-child(3) { animation-delay: 0.2s; }
.rw-stat:hover {
    transform: translateY(-4px);
    border-color: rgba(58,141,255,0.45);
}
.rw-stat-icon {
    width: 52px;
    height: 52px;
    display: grid;
    place-items: center;
    border-radius: 14px;
    font-size: 1.5rem;
    flex-shrink: 0;
}
.rw-stat-icon.best { background: rgba(85,217,141,0.15); border: 1px solid rgba(85,217,141,0.25); }
.rw-stat-icon.avg { background: rgba(58,141,255,0.15); border: 1px solid rgba(58,141,255,0.25); }
.rw-stat-icon.total { background: rgba(255,209,102,0.15); border: 1px solid rgba(255,209,102,0.25); }
.rw-stat strong {
    display: block;
    color: #fff;
    font-size: 1.25rem;
    margin-bottom: 2px;
}
.rw-stat small {
    color: var(--soft);
    font-size: 0.82rem;
    font-weight: 600;
}

/* ━━ Attempt Timeline ━━ */
.rw-timeline {
    position: relative;
    padding-left: 36px;
}
.rw-timeline::before {
    content: "";
    position: absolute;
    left: 15px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: linear-gradient(180deg, rgba(58,141,255,0.4), rgba(103,232,249,0.2), rgba(255,255,255,0.06));
    border-radius: 2px;
}

.rw-attempt {
    position: relative;
    display: block;
    text-decoration: none;
    color: inherit;
    margin-bottom: 8px;
}
.rw-attempt:last-child { margin-bottom: 0; }

.rw-dot {
    position: absolute;
    left: -36px;
    top: 18px;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    z-index: 2;
    font-size: 0.8rem;
    font-weight: 900;
    transition: all 0.3s ease;
}
.rw-dot.high {
    background: rgba(85,217,141,0.2);
    border: 2px solid rgba(85,217,141,0.7);
    color: #55d98d;
    box-shadow: 0 0 14px rgba(85,217,141,0.3);
}
.rw-dot.mid {
    background: rgba(255,209,102,0.2);
    border: 2px solid rgba(255,209,102,0.6);
    color: #ffd166;
}
.rw-dot.low {
    background: rgba(255,107,107,0.2);
    border: 2px solid rgba(255,107,107,0.6);
    color: #ff6b6b;
}

.rw-card {
    padding: 20px 24px;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: linear-gradient(145deg, rgba(255,255,255,0.065), rgba(255,255,255,0.02));
    backdrop-filter: blur(12px);
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}
.rw-attempt:hover .rw-card {
    transform: translateX(6px);
    border-color: rgba(58,141,255,0.5);
    box-shadow: 0 4px 28px rgba(58,141,255,0.15);
}
.rw-attempt.active .rw-card {
    border-color: rgba(58,141,255,0.6);
    background: linear-gradient(145deg, rgba(58,141,255,0.1), rgba(103,232,249,0.04));
}

.rw-card-left h3 {
    margin: 0 0 4px;
    font-size: 1rem;
    font-weight: 800;
    color: #fff;
}
.rw-card-left p {
    margin: 0;
    font-size: 0.84rem;
    color: var(--soft);
}
.rw-card-right {
    display: flex;
    align-items: center;
    gap: 16px;
}
.rw-score {
    font-size: 1.6rem;
    font-weight: 900;
    line-height: 1;
}
.rw-score.high { color: #55d98d; }
.rw-score.mid { color: #ffd166; }
.rw-score.low { color: #ff6b6b; }

.rw-badge {
    display: inline-flex;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.68rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.rw-badge.best-badge {
    background: rgba(85,217,141,0.12);
    color: #55d98d;
    border: 1px solid rgba(85,217,141,0.25);
}

/* ━━ Detail Review ━━ */
.rw-detail-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 20px;
    padding-bottom: 16px;
    border-bottom: 1px solid var(--line);
}
.rw-detail-head h2 {
    margin: 0;
    color: #fff;
}
.rw-detail-metrics {
    display: flex;
    gap: 24px;
}
.rw-detail-metrics div {
    text-align: center;
}
.rw-detail-metrics strong {
    display: block;
    color: #fff;
    font-size: 1.2rem;
}
.rw-detail-metrics small {
    color: var(--soft);
    font-size: 0.78rem;
    font-weight: 600;
}

/* Empty State */
.rw-empty {
    text-align: center;
    padding: 60px 20px;
    animation: fadeUp 0.5s ease;
}
.rw-empty-icon {
    font-size: 4rem;
    margin-bottom: 16px;
}
.rw-empty h2 {
    color: #fff;
    margin: 0 0 8px;
}
.rw-empty p {
    color: var(--soft);
    margin: 0 0 24px;
    max-width: 420px;
    margin-left: auto;
    margin-right: auto;
}

/* ━━ Responsive ━━ */
@media (max-width: 768px) {
    .rw-hero { grid-template-columns: 1fr; }
    .rw-card { flex-direction: column; align-items: flex-start; }
    .rw-card-right { width: 100%; justify-content: space-between; }
    .rw-detail-head { flex-direction: column; align-items: flex-start; }
}
</style>

<div class="app-shell">
    <?php require_once __DIR__ . '/sidebar_siswa.php'; ?>

    <main class="app-main">
        <section class="topbar">
            <div>
                <p class="eyebrow">Riwayat Latihan</p>
                <h1>Histori Pengerjaan</h1>
            </div>
            <a class="btn ghost" href="latihan.php">Kerjakan Latihan</a>
        </section>

        <?php if ($attemptCount === 0): ?>
            <div class="rw-empty">
                <div class="rw-empty-icon">📝</div>
                <h2>Belum Ada Riwayat</h2>
                <p>Kamu belum pernah mengerjakan latihan. Mulai sekarang dan lihat perkembangan skormu!</p>
                <a class="btn primary" href="latihan.php">Mulai Latihan Pertama</a>
            </div>
        <?php else: ?>

            <!-- ━━ Stats ━━ -->
            <section class="rw-hero">
                <article class="rw-stat">
                    <div class="rw-stat-icon best">🏆</div>
                    <div>
                        <strong><?= $bestScore; ?></strong>
                        <small>Skor Tertinggi</small>
                    </div>
                </article>
                <article class="rw-stat">
                    <div class="rw-stat-icon avg">📊</div>
                    <div>
                        <strong><?= $avgScore; ?></strong>
                        <small>Rata-Rata Skor</small>
                    </div>
                </article>
                <article class="rw-stat">
                    <div class="rw-stat-icon total">🔄</div>
                    <div>
                        <strong><?= $attemptCount; ?>x</strong>
                        <small>Total Percobaan</small>
                    </div>
                </article>
            </section>

            <?php if ($detailData): ?>
                <!-- ━━ Detail Review ━━ -->
                <?php
                    $dCorrect = 0;
                    $dTotal = count($detailReview) ?: 10;
                    foreach ($detailReview as $dr) {
                        if ($dr['is_correct']) $dCorrect++;
                    }
                ?>
                <section>
                    <div class="rw-detail-head">
                        <div>
                            <p class="eyebrow">Detail Percobaan ke-<?= (int) $detailData['attempt_number']; ?></p>
                            <h2>Review Jawaban</h2>
                        </div>
                        <div class="rw-detail-metrics">
                            <div>
                                <strong><?= (int) $detailData['skor']; ?></strong>
                                <small>Skor</small>
                            </div>
                            <div>
                                <strong class="good"><?= $dCorrect; ?></strong>
                                <small>Benar</small>
                            </div>
                            <div>
                                <strong class="bad"><?= $dTotal - $dCorrect; ?></strong>
                                <small>Salah</small>
                            </div>
                        </div>
                    </div>

                    <div class="quiz-list">
                        <?php $number = 1; foreach ($questions as $question):
                            $qId = $question['id'];
                            $qReview = $detailReview[$qId] ?? null;
                            $ansSiswa = $qReview ? $qReview['jawaban_siswa'] : null;
                            $kunci = $qReview ? $qReview['kunci_jawaban'] : null;
                        ?>
                            <article class="quiz-card">
                                <p class="eyebrow" style="display: flex; justify-content: space-between;">
                                    <span>Soal <?= $number++; ?></span>
                                    <?php if ($qReview): ?>
                                        <?php if ($qReview['is_correct']): ?>
                                            <span style="color: #10b981; font-weight: bold;">✔ Benar</span>
                                        <?php else: ?>
                                            <span style="color: #ef4444; font-weight: bold;">✘ Salah</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </p>
                                <h2><?= e($question['pertanyaan']); ?></h2>
                                <div class="options-grid">
                                    <?php foreach (['a', 'b', 'c', 'd'] as $option):
                                        $isChosen = ($ansSiswa === $option);
                                        $isKey = ($kunci === $option) || (!$qReview && $question['jawaban'] === $option);
                                        $style = '';
                                        if ($isKey) {
                                            $style = 'style="border-color: #10b981; background-color: #d1fae5; color: #047857;"';
                                        } elseif ($isChosen && !$isKey) {
                                            $style = 'style="border-color: #ef4444; background-color: #fee2e2; color: #b91c1c;"';
                                        }
                                    ?>
                                        <label <?= $style; ?>>
                                            <input type="radio" disabled <?= $isChosen ? 'checked' : ''; ?>>
                                            <span <?= $isKey ? 'style="font-weight:bold;"' : ''; ?>><?= strtoupper($option); ?>. <?= e($question['opsi_' . $option]); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <div class="flow-nav">
                        <a class="btn ghost" href="riwayat_latihan.php">← Kembali ke Riwayat</a>
                        <a class="btn primary" href="latihan.php">Kerjakan Lagi</a>
                    </div>
                </section>
            <?php else: ?>
                <!-- ━━ Timeline ━━ -->
                <section>
                    <div class="pg-timeline-head" style="margin-bottom: 16px;">
                        <p class="eyebrow">Semua Percobaan</p>
                        <h2>Riwayat Pengerjaan</h2>
                    </div>

                    <div class="rw-timeline">
                        <?php foreach ($attempts as $attempt):
                            $skor = (int) $attempt['skor'];
                            $scoreClass = $skor >= 70 ? 'high' : ($skor >= 40 ? 'mid' : 'low');
                            $isBest = $skor === $bestScore;
                            $attemptNum = (int) ($attempt['attempt_number'] ?? 1);
                            
                            // Count correct from jawaban_detail
                            $aCorrect = 0;
                            $aTotal = 10;
                            if (!empty($attempt['jawaban_detail'])) {
                                $aReview = json_decode($attempt['jawaban_detail'], true) ?: [];
                                $aTotal = count($aReview) ?: 10;
                                foreach ($aReview as $ar) {
                                    if ($ar['is_correct']) $aCorrect++;
                                }
                            } else {
                                $aCorrect = (int) round(($skor / 100) * $aTotal);
                            }
                        ?>
                            <a class="rw-attempt" href="riwayat_latihan.php?detail=<?= $attemptNum; ?>">
                                <span class="rw-dot <?= $scoreClass; ?>"><?= $attemptNum; ?></span>
                                <div class="rw-card">
                                    <div class="rw-card-left">
                                        <h3>Percobaan ke-<?= $attemptNum; ?> <?= $isBest ? '⭐' : ''; ?></h3>
                                        <p>📅 <?= date('d M Y, H:i', strtotime($attempt['tanggal'])); ?> · Benar <?= $aCorrect; ?>/<?= $aTotal; ?></p>
                                    </div>
                                    <div class="rw-card-right">
                                        <span class="rw-score <?= $scoreClass; ?>"><?= $skor; ?></span>
                                        <?php if ($isBest): ?>
                                            <span class="rw-badge best-badge">Terbaik</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

        <?php endif; ?>

        <div class="flow-nav" style="margin-top: 24px;">
            <a class="btn ghost" href="dashboard_siswa.php">Back: Home</a>
            <a class="btn primary" href="latihan.php">Kerjakan Latihan</a>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
