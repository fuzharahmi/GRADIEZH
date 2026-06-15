<?php
require_once __DIR__ . '/koneksi.php';
require_login('siswa');

$userId = (int) $_SESSION['user_id'];
$latihanCode = get_app_setting('latihan_code', 'GRADIEN');
$latihanUnlocked = isset($_SESSION['latihan_code_ok']) && hash_equals($latihanCode, (string) $_SESSION['latihan_code_ok']);

$latihanDurationMinutes = (int) get_app_setting('latihan_duration', '30');
$durationSeconds = max(1, $latihanDurationMinutes) * 60;

// Get all attempts for this user
$attemptCount = get_attempt_count($koneksi, $userId);
$bestScore = best_score($koneksi, $userId);

// Check if viewing a specific attempt result
$viewAttempt = isset($_GET['attempt']) ? (int) $_GET['attempt'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? 'submit_answers';

    if ($formType === 'verify_latihan_code') {
        $inputCode = preg_replace('/\s+/', '', trim($_POST['latihan_code'] ?? ''));
        if (hash_equals($latihanCode, $inputCode)) {
            $_SESSION['latihan_code_ok'] = $latihanCode;
            flash('success', 'Kode benar. Latihan sudah terbuka.');
        } else {
            unset($_SESSION['latihan_code_ok']);
            flash('error', 'Kode latihan salah. Minta kode terbaru dari guru.');
        }
        redirect_to('latihan.php');
    }

    if (!$latihanUnlocked) {
        flash('error', 'Masukkan kode dari guru sebelum mengerjakan latihan.');
        redirect_to('latihan.php');
    }

    $isAutoSubmit = ($_POST['auto_submit'] ?? '') === '1';
    $answerQuery = mysqli_query($koneksi, "SELECT id, jawaban FROM soal ORDER BY id ASC LIMIT 10");
    $total = mysqli_num_rows($answerQuery);
    $correct = 0;
    $missing = false;

    $jawaban_detail = [];

    while ($question = mysqli_fetch_assoc($answerQuery)) {
        $key = 'q' . (int) $question['id'];
        $answer = strtolower(trim($_POST[$key] ?? ''));
        if ($answer === '') {
            $missing = true;
            if (!$isAutoSubmit) {
                break;
            }
        }
        $is_correct = ($answer === strtolower($question['jawaban']));
        if ($is_correct) {
            $correct++;
        }
        $jawaban_detail[$question['id']] = [
            'jawaban_siswa' => $answer === '' ? null : $answer,
            'kunci_jawaban' => strtolower($question['jawaban']),
            'is_correct' => $is_correct
        ];
    }

    if ($total === 0) {
        flash('error', 'Soal latihan belum tersedia.');
        redirect_to('latihan.php');
    }

    if ($missing && !$isAutoSubmit) {
        flash('error', 'Semua soal wajib dijawab sebelum submit.');
        redirect_to('latihan.php');
    }

    $score = (int) round(($correct / $total) * 100);
    $jawaban_json = mysqli_real_escape_string($koneksi, json_encode($jawaban_detail));
    $nextAttempt = get_next_attempt_number($koneksi, $userId);
    
    mysqli_query($koneksi, "INSERT INTO nilai (user_id, skor, jawaban_detail, attempt_number) VALUES ($userId, $score, '$jawaban_json', $nextAttempt)");
    
    // Mark latihan as done in progress
    mark_progress($koneksi, $userId, 'latihan', 0);
    
    flash('success', "Latihan selesai! Percobaan ke-$nextAttempt — Skor kamu: $score");
    redirect_to('latihan.php?attempt=' . $nextAttempt);
}

// Load specific attempt for review, or latest
$nilaiData = null;
$review_data = [];
if ($viewAttempt > 0) {
    $nilaiQuery = mysqli_query($koneksi, "SELECT * FROM nilai WHERE user_id = $userId AND attempt_number = $viewAttempt LIMIT 1");
    $nilaiData = mysqli_fetch_assoc($nilaiQuery);
} elseif ($attemptCount > 0) {
    // Show latest attempt
    $nilaiQuery = mysqli_query($koneksi, "SELECT * FROM nilai WHERE user_id = $userId ORDER BY tanggal DESC LIMIT 1");
    $nilaiData = mysqli_fetch_assoc($nilaiQuery);
}

$showReview = $nilaiData !== null && ($viewAttempt > 0);

if ($showReview && !empty($nilaiData['jawaban_detail'])) {
    $review_data = json_decode($nilaiData['jawaban_detail'], true) ?: [];
}

$questions = mysqli_query($koneksi, "SELECT * FROM soal ORDER BY id ASC LIMIT 10");
$page_title = 'Latihan Soal';
require_once __DIR__ . '/header.php';
?>

<div class="app-shell">
    <?php require_once __DIR__ . '/sidebar_siswa.php'; ?>

    <main class="app-main">
        <section class="topbar">
            <div>
                <p class="eyebrow">Latihan Soal</p>
                <h1>Quiz Gradien Pilihan Ganda</h1>
            </div>
            <?php if (!$showReview && $latihanUnlocked): ?>
                <div class="topbar-actions">
                    <div class="timer-pill">Timer <span id="quizTimer" data-seconds="<?= $durationSeconds; ?>"><?= sprintf('%d:%02d', floor($durationSeconds/60), $durationSeconds%60); ?></span></div>
                    <a class="btn ghost" id="openKalkulatorBtn" href="kalkulator.php" style="display: none;">Buka Kalkulator</a>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($attemptCount > 0): ?>
            <section class="attempt-summary-banner">
                <div class="attempt-summary-content">
                    <div class="attempt-stats-row">
                        <div class="attempt-stat">
                            <span class="attempt-stat-icon">🏆</span>
                            <div>
                                <strong><?= $bestScore; ?></strong>
                                <small>Skor Tertinggi</small>
                            </div>
                        </div>
                        <div class="attempt-stat">
                            <span class="attempt-stat-icon">🔄</span>
                            <div>
                                <strong><?= $attemptCount; ?>x</strong>
                                <small>Percobaan</small>
                            </div>
                        </div>
                        <div class="attempt-stat">
                            <span class="attempt-stat-icon">📊</span>
                            <div>
                                <strong><?= $nilaiData ? (int) $nilaiData['skor'] : '-'; ?></strong>
                                <small>Skor Terakhir</small>
                            </div>
                        </div>
                    </div>
                    <a class="btn ghost" href="riwayat_latihan.php">Lihat Riwayat Lengkap →</a>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($showReview): ?>
            <?php
                $correctCount = 0;
                $totalCount = count($review_data) ?: 10;
                if (!empty($review_data)) {
                    foreach ($review_data as $ans) {
                        if ($ans['is_correct']) $correctCount++;
                    }
                } else {
                    $correctCount = (int) round(($nilaiData['skor'] / 100) * $totalCount);
                }
            ?>
            <section class="score-banner">
                <p class="eyebrow">Hasil Percobaan ke-<?= (int) ($nilaiData['attempt_number'] ?? 1); ?></p>
                <h2>Skor kamu <?= (int) $nilaiData['skor']; ?></h2>
                <p>Benar <?= $correctCount; ?> dari <?= $totalCount; ?> soal.</p>
                <div style="margin-top: 14px; display: flex; gap: 10px; flex-wrap: wrap;">
                    <a class="btn primary" href="latihan.php">Kerjakan Lagi</a>
                    <a class="btn ghost" href="riwayat_latihan.php">Lihat Semua Riwayat</a>
                </div>
            </section>

            <div class="quiz-list">
                <?php 
                $number = 1; 
                mysqli_data_seek($questions, 0);
                while ($question = mysqli_fetch_assoc($questions)): 
                    $qId = $question['id'];
                    $qReview = $review_data[$qId] ?? null;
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
                <?php endwhile; ?>
                
                <div class="flow-nav">
                    <a class="btn ghost" href="latihan.php">Kerjakan Lagi</a>
                    <a class="btn primary" href="riwayat_latihan.php">Lihat Riwayat</a>
                </div>
            </div>
        <?php else: ?>
            <?php if (!$latihanUnlocked): ?>
                <section class="start-quiz-section">
                    <form class="auth-form quiz-code-form" method="POST" data-validate>
                        <p class="eyebrow">Kode Latihan</p>
                        <h2>Masukkan Kode dari Guru</h2>
                        <input type="hidden" name="form_type" value="verify_latihan_code">

                        <label>Kode latihan</label>
                        <input type="text" name="latihan_code" placeholder="Ketik kode..." autocomplete="off" required>

                        <button class="btn primary full" type="submit">Buka Latihan</button>
                    </form>
                </section>
            <?php else: ?>
            <div id="startButton" class="start-quiz-section">
                <div class="start-quiz-container">
                    <div class="start-quiz-content">
                        <div class="start-quiz-icon">🚀</div>
                        <h2 class="start-quiz-title"><?= $attemptCount > 0 ? 'Coba Lagi?' : 'Siap untuk Latihan?'; ?></h2>
                        <p class="start-quiz-subtitle">
                            <?= $attemptCount > 0 
                                ? 'Kamu sudah mengerjakan ' . $attemptCount . 'x percobaan. Skor tertinggi: ' . $bestScore . '. Yuk tingkatkan skormu!' 
                                : 'Kerjakanlah soal latihan berikut dengan benar dan teliti, lalu raihlah nilai terbaikmu.'; ?>
                        </p>
                        <div class="start-quiz-info">
                            <div class="info-item">
                                <span class="info-icon">⏱️</span>
                                <span class="info-text">Waktu: <?= e($latihanDurationMinutes); ?> Menit</span>
                            </div>
                            <div class="info-item">
                                <span class="info-icon">📝</span>
                                <span class="info-text">10 Soal</span>
                            </div>
                            <div class="info-item">
                                <span class="info-icon">✅</span>
                                <span class="info-text">Pilihan Ganda</span>
                            </div>
                        </div>
                        <button type="button" class="btn primary start-quiz-btn" id="mulaiBtn">
                            <?= $attemptCount > 0 ? 'Mulai Percobaan ke-' . ($attemptCount + 1) : 'Mulai Latihan Sekarang'; ?>
                        </button>
                        <p class="start-quiz-note">Setelah mulai, hanya <strong>Kalkulator</strong> yang dapat diakses sementara. Halaman lain akan terkunci sampai latihan berakhir.</p>
                    </div>
                </div>
            </div>

            <form class="quiz-list" id="quizFormContainer" method="POST" data-quiz-form data-validate style="display: none;">
                <input type="hidden" name="form_type" value="submit_answers">
                <input type="hidden" name="auto_submit" id="autoSubmitInput" value="0">
                <?php $number = 1; ?>
                <?php while ($question = mysqli_fetch_assoc($questions)): ?>
                    <article class="quiz-card">
                        <p class="eyebrow">Soal <?= $number++; ?></p>
                        <h2><?= e($question['pertanyaan']); ?></h2>
                        <div class="options-grid">
                            <?php foreach (['a', 'b', 'c', 'd'] as $option): ?>
                                <label>
                                    <input type="radio" name="q<?= (int) $question['id']; ?>" value="<?= $option; ?>" required>
                                    <span><?= strtoupper($option); ?>. <?= e($question['opsi_' . $option]); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </article>
                <?php endwhile; ?>

                <div class="flow-nav">
                    <a class="btn ghost" href="kalkulator.php">Kalkulator</a>
                    <button class="btn primary" type="submit">Submit Jawaban</button>
                </div>

            </form>

            <script>
                (function () {
                    const startButton = document.getElementById('startButton');
                    const quizFormContainer = document.getElementById('quizFormContainer');
                    const mulaiBtn = document.getElementById('mulaiBtn');
                    const timer = document.getElementById('quizTimer');
                    const stateKey = 'latihan_state_<?= $userId; ?>';
                    const answerKey = 'latihan_answers_<?= $userId; ?>';
                    let interval;

                    function formatTime(seconds) {
                        const minutes = Math.floor(seconds / 60);
                        const rest = seconds % 60;
                        return `${minutes}:${String(rest).padStart(2, '0')}`;
                    }

                    function saveJSON(key, value) {
                        try {
                            localStorage.setItem(key, JSON.stringify(value));
                        } catch (e) {
                            // ignore storage errors
                        }
                    }

                    function loadJSON(key) {
                        try {
                            return JSON.parse(localStorage.getItem(key));
                        } catch (e) {
                            return null;
                        }
                    }

                    function clearStorage() {
                        try {
                            localStorage.removeItem(stateKey);
                            localStorage.removeItem(answerKey);
                        } catch (e) {
                            // ignore storage errors
                        }
                    }

                    function saveState(state) {
                        saveJSON(stateKey, state);
                    }

                    function loadState() {
                        return loadJSON(stateKey);
                    }

                    function saveAnswers() {
                        const answers = {};
                        const inputs = quizFormContainer.querySelectorAll('input[type=radio]');
                        inputs.forEach(function (input) {
                            if (input.checked) {
                                answers[input.name] = input.value;
                            }
                        });
                        saveJSON(answerKey, answers);
                    }

                    function restoreAnswers() {
                        const answers = loadJSON(answerKey);
                        if (!answers) {
                            return;
                        }
                        const inputs = quizFormContainer.querySelectorAll('input[type=radio]');
                        inputs.forEach(function (input) {
                            if (answers[input.name] === input.value) {
                                input.checked = true;
                            }
                        });
                    }

                    function showQuiz() {
                        if (startButton) {
                            startButton.style.display = 'none';
                        }
                        if (quizFormContainer) {
                            quizFormContainer.style.display = 'block';
                        }
                    }

                    function submitQuiz() {
                        clearStorage();
                        if (interval) {
                            clearInterval(interval);
                        }
                        const quizForm = document.getElementById('quizFormContainer');
                        if (quizForm) {
                            const autoSubmitInput = document.getElementById('autoSubmitInput');
                            if (autoSubmitInput) {
                                autoSubmitInput.value = '1';
                            }
                            quizForm.noValidate = true;
                            quizForm.querySelectorAll('[required]').forEach(function (input) {
                                input.required = false;
                            });
                            window.alert('Waktu habis. Jawaban akan dikirim.');
                            quizForm.requestSubmit();
                        }
                    }

                    function startTimer(seconds) {
                        if (!timer) {
                            return;
                        }
                        timer.textContent = formatTime(seconds);
                        interval = setInterval(function () {
                            seconds -= 1;
                            if (seconds < 0) {
                                clearInterval(interval);
                                timer.textContent = '00:00';
                                submitQuiz();
                                return;
                            }
                            timer.textContent = formatTime(seconds);
                        }, 1000);
                        timer.textContent = formatTime(seconds);
                        saveState({ started: true, expiresAt: Date.now() + seconds * 1000 });
                    }

                    function initializeFromState() {
                        const state = loadState();
                        if (!state || !state.started || !state.expiresAt) {
                            return false;
                        }
                        const remaining = Math.round((state.expiresAt - Date.now()) / 1000);
                        if (remaining <= 0) {
                            showQuiz();
                            timer.textContent = '00:00';
                            submitQuiz();
                            return true;
                        }
                        showQuiz();
                        restoreAnswers();
                        startTimer(remaining);
                        return true;
                    }

                    if (!startButton || !quizFormContainer || !mulaiBtn || !timer) {
                        return;
                    }

                    const quizForm = document.getElementById('quizFormContainer');
                    const inputSelector = quizFormContainer.querySelectorAll('input[type=radio]');
                    inputSelector.forEach(function (input) {
                        input.addEventListener('change', saveAnswers);
                    });

                    if (!initializeFromState()) {
                        timer.textContent = formatTime(Number(timer.dataset.seconds || 1800));
                    }


                    mulaiBtn.addEventListener('click', function () {
                        showQuiz();
                        const duration = Number(timer.dataset.seconds || 1800);
                        saveState({ started: true, expiresAt: Date.now() + duration * 1000 });
                        restoreAnswers();
                        startTimer(duration);
                    });

                    if (quizForm) {
                        quizForm.addEventListener('submit', function () {
                            clearStorage();
                            if (interval) {
                                clearInterval(interval);
                            }
                        });
                    }
                })();
            </script>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
