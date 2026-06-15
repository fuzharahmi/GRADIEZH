// =============================================
// GRADIEZH - Quiz Module (Latihan)
// =============================================

let currentQuestion = 0;
let answers = {};
let quizData = [];
let quizSubmitted = false;

function initQuiz(data) {
    quizData = data;
    currentQuestion = 0;
    answers = {};
    quizSubmitted = false;
    renderQuestion();
}

function renderQuestion() {
    if (quizData.length === 0) return;
    const q = quizData[currentQuestion];
    const total = quizData.length;

    document.getElementById('quizProgress').textContent = `Soal ${currentQuestion + 1} dari ${total}`;
    document.getElementById('quizProgressBar').style.width = ((currentQuestion + 1) / total * 100) + '%';

    const selected = answers[currentQuestion] || '';
    const options = ['A', 'B', 'C', 'D'];
    const optKeys = ['opsi_a', 'opsi_b', 'opsi_c', 'opsi_d'];

    let html = `<div class="quiz-question">
        <h3>${currentQuestion + 1}. ${q.pertanyaan}</h3>
        <div class="quiz-options">`;

    options.forEach((opt, i) => {
        const sel = selected === opt ? ' selected' : '';
        html += `<div class="quiz-option${sel}" onclick="selectAnswer('${opt}')">
            <span class="option-letter">${opt}</span>
            <span>${q[optKeys[i]]}</span>
        </div>`;
    });

    html += `</div></div>`;

    document.getElementById('quizContent').innerHTML = html;

    // Navigation buttons
    let navHtml = '<div class="nav-buttons">';
    if (currentQuestion > 0) {
        navHtml += `<button class="btn btn-secondary" onclick="prevQuestion()">⬅ Sebelumnya</button>`;
    } else {
        navHtml += '<div></div>';
    }
    if (currentQuestion < total - 1) {
        navHtml += `<button class="btn btn-primary" onclick="nextQuestion()" style="width:auto">Selanjutnya ➡</button>`;
    } else {
        navHtml += `<button class="btn btn-success" onclick="submitQuiz()" style="width:auto">📝 Submit Jawaban</button>`;
    }
    navHtml += '</div>';
    document.getElementById('quizNav').innerHTML = navHtml;
}

function selectAnswer(opt) {
    if (quizSubmitted) return;
    answers[currentQuestion] = opt;
    renderQuestion();
}

function nextQuestion() {
    if (currentQuestion < quizData.length - 1) {
        currentQuestion++;
        renderQuestion();
    }
}

function prevQuestion() {
    if (currentQuestion > 0) {
        currentQuestion--;
        renderQuestion();
    }
}

function submitQuiz() {
    const total = quizData.length;
    const unanswered = [];
    for (let i = 0; i < total; i++) {
        if (!answers[i]) unanswered.push(i + 1);
    }

    if (unanswered.length > 0) {
        showToast(`Soal nomor ${unanswered.join(', ')} belum dijawab!`, 'error');
        return;
    }

    quizSubmitted = true;
    let correct = 0;
    quizData.forEach((q, i) => {
        if (answers[i] === q.jawaban) correct++;
    });

    const score = Math.round((correct / total) * 100);

    // Show result
    let emoji = score >= 80 ? '🎉' : score >= 60 ? '👍' : '💪';
    let msg = score >= 80 ? 'Luar Biasa!' : score >= 60 ? 'Bagus!' : 'Terus Berlatih!';

    document.getElementById('quizContent').innerHTML = `
        <div class="quiz-result">
            <div style="font-size:4rem;margin-bottom:16px">${emoji}</div>
            <div class="score">${score}</div>
            <p style="font-size:1.2rem;margin-bottom:8px">${msg}</p>
            <p style="color:var(--dark-gray)">Kamu menjawab ${correct} dari ${total} soal dengan benar</p>
        </div>`;
    document.getElementById('quizNav').innerHTML = `
        <div class="nav-buttons">
            <button class="btn btn-secondary" onclick="reviewQuiz()">📋 Lihat Pembahasan</button>
            <button class="btn btn-primary" style="width:auto" onclick="location.reload()">🔄 Ulangi</button>
        </div>`;

    // Save score via AJAX
    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'latihan.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onload = function() {
        if (xhr.status === 200) showToast('Nilai berhasil disimpan!', 'success');
    };
    xhr.send('action=save_score&skor=' + score);
}

function reviewQuiz() {
    let html = '<h3 style="margin-bottom:20px">📋 Pembahasan</h3>';
    quizData.forEach((q, i) => {
        const userAns = answers[i] || '-';
        const isCorrect = userAns === q.jawaban;
        const optKeys = { A: 'opsi_a', B: 'opsi_b', C: 'opsi_c', D: 'opsi_d' };
        html += `<div class="card" style="margin-bottom:16px;border-color:${isCorrect ? 'rgba(46,213,115,0.3)' : 'rgba(255,71,87,0.3)'}">
            <p style="font-weight:500;margin-bottom:8px">${i + 1}. ${q.pertanyaan}</p>
            <p style="font-size:0.85rem;color:${isCorrect ? 'var(--success)' : 'var(--danger)'}">
                Jawabanmu: ${userAns} (${q[optKeys[userAns]] || '-'}) ${isCorrect ? '✅' : '❌'}
            </p>
            ${!isCorrect ? `<p style="font-size:0.85rem;color:var(--success)">Jawaban benar: ${q.jawaban} (${q[optKeys[q.jawaban]]})</p>` : ''}
        </div>`;
    });
    document.getElementById('quizContent').innerHTML = html;
    document.getElementById('quizNav').innerHTML = `
        <div class="nav-buttons">
            <button class="btn btn-primary" style="width:auto" onclick="location.reload()">🔄 Ulangi Latihan</button>
        </div>`;
}
