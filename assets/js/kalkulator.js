// =============================================
// GRADIEZH - Calculator Module
// =============================================

let currentMode = 0;
let calcChart = null;

function selectMode(mode) {
    currentMode = mode;
    document.querySelectorAll('.calc-mode-card').forEach((c, i) => {
        c.classList.toggle('active', i === mode);
    });
    document.querySelectorAll('.calc-form-mode').forEach((f, i) => {
        f.style.display = i === mode ? 'block' : 'none';
    });
    const result = document.querySelector('.calc-result');
    if (result) result.classList.remove('show');
}

function hitungGradien() {
    let m, steps = [], points = [], equation = '';

    try {
        switch (currentMode) {
            case 0: { // (0,0) ke (x,y)
                const x = parseFloat(document.getElementById('m0_x').value);
                const y = parseFloat(document.getElementById('m0_y').value);
                if (isNaN(x) || isNaN(y)) { showToast('Masukkan angka yang valid!', 'error'); return; }
                if (x === 0) { showToast('Nilai x tidak boleh 0 (pembagian nol)!', 'error'); return; }
                m = y / x;
                steps = [
                    `Diketahui titik (0, 0) dan (${x}, ${y})`,
                    `Rumus: m = y / x`,
                    `m = ${y} / ${x}`,
                    `m = ${formatNum(m)}`
                ];
                equation = `y = ${formatNum(m)}x`;
                points = [{ x: 0, y: 0 }, { x: x, y: y }];
                break;
            }
            case 1: { // y = mx
                const mVal = parseFloat(document.getElementById('m1_m').value);
                if (isNaN(mVal)) { showToast('Masukkan angka yang valid!', 'error'); return; }
                m = mVal;
                steps = [
                    `Persamaan: y = ${formatNum(m)}x`,
                    `Bentuk y = mx, maka gradien = m`,
                    `m = ${formatNum(m)}`
                ];
                equation = `y = ${formatNum(m)}x`;
                points = [{ x: 0, y: 0 }, { x: 4, y: m * 4 }];
                break;
            }
            case 2: { // ax + by + c = 0
                const a = parseFloat(document.getElementById('m2_a').value);
                const b = parseFloat(document.getElementById('m2_b').value);
                const c = parseFloat(document.getElementById('m2_c').value);
                if (isNaN(a) || isNaN(b) || isNaN(c)) { showToast('Masukkan angka yang valid!', 'error'); return; }
                if (b === 0) { showToast('Nilai b tidak boleh 0 (pembagian nol)!', 'error'); return; }
                m = -a / b;
                const cPerB = -c / b;
                steps = [
                    `Persamaan: ${a}x + ${b}y + ${c} = 0`,
                    `Ubah ke bentuk y = mx + c:`,
                    `${b}y = ${-a}x + ${-c}`,
                    `y = (${-a}/${b})x + (${-c}/${b})`,
                    `y = ${formatNum(m)}x + ${formatNum(cPerB)}`,
                    `Gradien m = -a/b = -(${a})/(${b})`,
                    `m = ${formatNum(m)}`
                ];
                equation = `y = ${formatNum(m)}x + ${formatNum(cPerB)}`;
                points = [{ x: 0, y: cPerB }, { x: 4, y: m * 4 + cPerB }];
                break;
            }
            case 3: { // Dua titik
                const x1 = parseFloat(document.getElementById('m3_x1').value);
                const y1 = parseFloat(document.getElementById('m3_y1').value);
                const x2 = parseFloat(document.getElementById('m3_x2').value);
                const y2 = parseFloat(document.getElementById('m3_y2').value);
                if (isNaN(x1) || isNaN(y1) || isNaN(x2) || isNaN(y2)) { showToast('Masukkan angka yang valid!', 'error'); return; }
                if (x2 - x1 === 0) { showToast('x₁ dan x₂ tidak boleh sama (pembagian nol)!', 'error'); return; }
                m = (y2 - y1) / (x2 - x1);
                const bVal = y1 - m * x1;
                steps = [
                    `Diketahui titik (${x1}, ${y1}) dan (${x2}, ${y2})`,
                    `Rumus: m = (y₂ - y₁) / (x₂ - x₁)`,
                    `m = (${y2} - ${y1}) / (${x2} - ${x1})`,
                    `m = ${y2 - y1} / ${x2 - x1}`,
                    `m = ${formatNum(m)}`
                ];
                equation = `y = ${formatNum(m)}x + ${formatNum(bVal)}`;
                points = [{ x: x1, y: y1 }, { x: x2, y: y2 }];
                break;
            }
        }
    } catch (e) {
        showToast('Terjadi kesalahan perhitungan!', 'error');
        return;
    }

    displayResult(m, equation, steps, points);
}

function displayResult(m, equation, steps, points) {
    document.getElementById('resultValue').textContent = formatNum(m);
    document.getElementById('resultEquation').textContent = equation;

    const stepsHtml = steps.map(s => `<div class="step">${s}</div>`).join('');
    document.getElementById('resultSteps').innerHTML = stepsHtml;

    const result = document.querySelector('.calc-result');
    result.classList.add('show');

    renderChart(points, m);
}

function renderChart(points, m) {
    const ctx = document.getElementById('gradientChart');
    if (!ctx) return;

    // Extend line beyond points
    const xMin = Math.min(points[0].x, points[1].x) - 3;
    const xMax = Math.max(points[0].x, points[1].x) + 3;
    const b = points[0].y - m * points[0].x;
    const lineData = [];
    for (let x = xMin; x <= xMax; x += 0.5) {
        lineData.push({ x: x, y: m * x + b });
    }

    if (calcChart) calcChart.destroy();

    calcChart = new Chart(ctx, {
        type: 'scatter',
        data: {
            datasets: [
                {
                    label: 'Garis Gradien',
                    data: lineData,
                    showLine: true,
                    borderColor: '#3A8DFF',
                    backgroundColor: 'rgba(58,141,255,0.1)',
                    borderWidth: 2.5,
                    pointRadius: 0,
                    fill: false,
                    tension: 0
                },
                {
                    label: 'Titik Koordinat',
                    data: points,
                    pointRadius: 7,
                    pointBackgroundColor: '#ffa502',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    showLine: false
                }
            ]
        },
        options: {
            responsive: true,
            animation: { duration: 800, easing: 'easeOutQuart' },
            plugins: {
                legend: { display: true, labels: { color: '#8892a4', font: { family: 'Poppins' } } },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            return `(${ctx.raw.x}, ${ctx.raw.y})`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    type: 'linear',
                    title: { display: true, text: 'Sumbu X', color: '#8892a4', font: { family: 'Poppins' } },
                    grid: { color: 'rgba(255,255,255,0.06)' },
                    ticks: { color: '#8892a4' }
                },
                y: {
                    type: 'linear',
                    title: { display: true, text: 'Sumbu Y', color: '#8892a4', font: { family: 'Poppins' } },
                    grid: { color: 'rgba(255,255,255,0.06)' },
                    ticks: { color: '#8892a4' }
                }
            }
        }
    });
}

function formatNum(n) {
    if (Number.isInteger(n)) return n.toString();
    return parseFloat(n.toFixed(4)).toString();
}
