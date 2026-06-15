(function () {
    const loader = document.getElementById('pageLoader');

    function hideLoader() {
        if (loader) {
            loader.classList.add('hide');
        }
    }

    function showLoader() {
        if (loader) {
            loader.classList.remove('hide');
        }
    }

    window.addEventListener('load', hideLoader);
    setTimeout(hideLoader, 650);

    // ── Quiz Navigation Lock ────────────────────────────────────────────────
    function getActiveLatihanState() {
        try {
            for (let i = 0; i < localStorage.length; i++) {
                const key = localStorage.key(i);
                if (!key || !key.startsWith('latihan_state_')) continue;
                const value = JSON.parse(localStorage.getItem(key));
                if (value && value.started && value.expiresAt && Date.now() < value.expiresAt) {
                    return value;
                }
            }
        } catch (e) { /* ignore */ }
        return null;
    }

    function showQuizLockToast() {
        // Reuse existing toast stack if available, else create one
        let stack = document.getElementById('toastStack');
        if (!stack) {
            stack = document.createElement('div');
            stack.className = 'toast-stack';
            stack.id = 'toastStack';
            document.body.appendChild(stack);
        }
        // Remove any existing lock toast to avoid stacking
        const existing = stack.querySelector('.toast-lock');
        if (existing) existing.remove();

        const toast = document.createElement('div');
        toast.className = 'toast error toast-lock';
        toast.innerHTML = '<span>⏱ Latihan sedang berjalan! Selesaikan latihan terlebih dahulu.</span>';
        stack.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }



    document.addEventListener('click', function (event) {
        const confirmLink = event.target.closest('[data-confirm]');
        if (confirmLink && !window.confirm(confirmLink.dataset.confirm || 'Lanjutkan aksi ini?')) {
            event.preventDefault();
            return;
        }

        const closeToast = event.target.closest('.toast-close');
        if (closeToast) {
            closeToast.closest('.toast')?.remove();
            return;
        }

        // ── Block navigation when quiz is active ─────────────────────────────
        const navLink = event.target.closest('.sidebar-nav a[href]');
        if (navLink && getActiveLatihanState()) {
            const href = navLink.getAttribute('href') || '';
            const isAllowed = href.includes('kalkulator') || href.includes('latihan');
            if (!isAllowed) {
                event.preventDefault();
                showQuizLockToast();
                return;
            }
        }

        const reveal = event.target.closest('.reveal-btn');
        if (reveal) {
            const target = document.getElementById(reveal.dataset.target);
            if (target) {
                const willOpen = target.hasAttribute('hidden');
                target.toggleAttribute('hidden', !willOpen);
                reveal.textContent = willOpen ? 'Tutup Pembahasan' : 'Lihat Pembahasan';
            }
            return;
        }

        const link = event.target.closest('a[href]');
        if (!link) {
            return;
        }

        const href = link.getAttribute('href');
        const target = link.getAttribute('target');
        const isHash = href && href.startsWith('#');
        const isDownload = link.hasAttribute('download');
        const isExternal = href && /^https?:\/\//i.test(href);

        const isSamePageAnchor = link.origin === window.location.origin &&
                                 link.pathname === window.location.pathname &&
                                 link.search === window.location.search &&
                                 link.hash !== '';

        if (!isHash && !isSamePageAnchor && !isDownload && target !== '_blank' && !isExternal) {
            showLoader();
        }
    });

    document.querySelectorAll('.toast').forEach(function (toast) {
        setTimeout(function () {
            toast.remove();
        }, 5200);
    });

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        if (form.id === 'gradientForm') {
            return;
        }

        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                form.reportValidity();
                window.alert('Input tidak boleh kosong.');
                return;
            }
            showLoader();
        });
    });

    const timer = document.getElementById('quizTimer');
    if (timer && !document.getElementById('mulaiBtn')) {
        let seconds = Number(timer.dataset.seconds || 1800);
        const quizForm = document.querySelector('[data-quiz-form]');

        const tick = function () {
            const minutes = Math.floor(seconds / 60);
            const rest = seconds % 60;
            timer.textContent = `${minutes}:${String(rest).padStart(2, '0')}`;

            if (seconds <= 0) {
                clearInterval(interval);
                if (quizForm) {
                    window.alert('Waktu habis. Jawaban akan dikirim.');
                    quizForm.requestSubmit();
                }
                return;
            }

            seconds -= 1;
        };

        tick();
        var interval = setInterval(tick, 1000);
    }

    const calcForm = document.getElementById('gradientForm');
    const dynamicFields = document.getElementById('dynamicFields');
    const calcResult = document.getElementById('calcResult');
    const canvas = document.getElementById('gradientCanvas');

    const modeFields = {
        origin: [
            { name: 'x', label: 'Nilai x' },
            { name: 'y', label: 'Nilai y' },
        ],
        ymx: [
            { name: 'm', label: 'Nilai m' },
        ],
        standard: [
            { name: 'a', label: 'Koefisien a' },
            { name: 'b', label: 'Koefisien b' },
            { name: 'c', label: 'Konstanta c' },
        ],
        two: [
            { name: 'x1', label: 'Nilai x1' },
            { name: 'y1', label: 'Nilai y1' },
            { name: 'x2', label: 'Nilai x2' },
            { name: 'y2', label: 'Nilai y2' },
        ],
    };

    function renderFields(mode) {
        if (!dynamicFields) {
            return;
        }

        dynamicFields.innerHTML = modeFields[mode].map(function (field) {
            return `
                <label>
                    ${field.label}
                    <input type="number" step="any" name="${field.name}" required>
                </label>
            `;
        }).join('');
    }

    function valueOf(form, name) {
        const value = Number(form.elements[name]?.value);
        return Number.isFinite(value) ? value : NaN;
    }

    function cleanNumber(value) {
        const normalized = Math.abs(value) < 0.000001 ? 0 : value;
        const rounded = Math.round(normalized * 10000) / 10000;
        return Number.isInteger(rounded) ? String(rounded) : String(rounded);
    }

    function termMx(m) {
        if (m === 1) {
            return 'x';
        }
        if (m === -1) {
            return '-x';
        }
        return `${cleanNumber(m)}x`;
    }

    function equation(m, b) {
        if (Math.abs(m) < 0.000001) {
            return `y = ${cleanNumber(b)}`;
        }
        if (Math.abs(b) < 0.000001) {
            return `y = ${termMx(m)}`;
        }
        return `y = ${termMx(m)} ${b > 0 ? '+' : '-'} ${cleanNumber(Math.abs(b))}`;
    }

    function resultHtml(title, equationText, steps) {
        return `
            <p class="eyebrow">Output</p>
            <h2>${title}</h2>
            <p>Persamaan garis: <strong>${equationText}</strong></p>
            <ul>
                ${steps.map(function (step) { return `<li>${step}</li>`; }).join('')}
            </ul>
        `;
    }

    function errorHtml(message) {
        return `
            <p class="eyebrow">Output</p>
            <h2>${message}</h2>
            <p>Periksa nilai input, terutama pembagian dengan nol.</p>
        `;
    }

    function drawEmptyGraph() {
        drawGraph({
            m: 1,
            b: 0,
            points: [],
            faded: true,
        });
    }

    function drawGraph(data) {
        if (!canvas) {
            return;
        }

        const ctx = canvas.getContext('2d');
        const width = canvas.width;
        const height = canvas.height;
        const pad = 48;
        ctx.clearRect(0, 0, width, height);

        const points = data?.points || [];
        const values = [];
        points.forEach(function (point) {
            values.push(Math.abs(point.x), Math.abs(point.y));
        });
        if (data && Number.isFinite(data.b)) {
            values.push(Math.abs(data.b));
        }
        const maxAbs = Math.max(5, ...values);
        const range = Math.ceil(maxAbs + 2);
        const xMin = -range;
        const xMax = range;
        const yMin = -range;
        const yMax = range;

        const toX = function (x) {
            return pad + ((x - xMin) / (xMax - xMin)) * (width - pad * 2);
        };
        const toY = function (y) {
            return height - pad - ((y - yMin) / (yMax - yMin)) * (height - pad * 2);
        };

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, height);

        const gridStep = range <= 8 ? 1 : range <= 16 ? 2 : 5;
        ctx.lineWidth = 1;
        ctx.strokeStyle = '#d9e4f2';
        ctx.fillStyle = '#5e7087';
        ctx.font = '12px Segoe UI, sans-serif';

        for (let x = Math.ceil(xMin / gridStep) * gridStep; x <= xMax; x += gridStep) {
            const px = toX(x);
            ctx.beginPath();
            ctx.moveTo(px, pad);
            ctx.lineTo(px, height - pad);
            ctx.stroke();
            if (x !== 0) {
                ctx.fillText(cleanNumber(x), px - 6, toY(0) + 18);
            }
        }

        for (let y = Math.ceil(yMin / gridStep) * gridStep; y <= yMax; y += gridStep) {
            const py = toY(y);
            ctx.beginPath();
            ctx.moveTo(pad, py);
            ctx.lineTo(width - pad, py);
            ctx.stroke();
            if (y !== 0) {
                ctx.fillText(cleanNumber(y), toX(0) + 8, py + 4);
            }
        }

        ctx.strokeStyle = '#0b1f3a';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(pad, toY(0));
        ctx.lineTo(width - pad, toY(0));
        ctx.moveTo(toX(0), pad);
        ctx.lineTo(toX(0), height - pad);
        ctx.stroke();

        ctx.fillStyle = '#0b1f3a';
        ctx.font = 'bold 14px Segoe UI, sans-serif';
        ctx.fillText('X', width - pad + 12, toY(0) + 4);
        ctx.fillText('Y', toX(0) - 4, pad - 14);

        if (!data) {
            return;
        }

        const segment = lineSegment(data.m, data.b, xMin, xMax, yMin, yMax);
        if (!segment) {
            return;
        }

        const lineStart = segment[0];
        const lineEnd = segment[1];
        const alpha = data.faded ? 0.28 : 1;

        ctx.save();
        ctx.globalAlpha = alpha;
        ctx.strokeStyle = '#3a8dff';
        ctx.lineWidth = 4;
        ctx.lineCap = 'round';
        ctx.beginPath();
        ctx.moveTo(toX(lineStart.x), toY(lineStart.y));
        ctx.lineTo(toX(lineEnd.x), toY(lineEnd.y));
        ctx.stroke();

        drawArrow(ctx, toX(lineStart.x), toY(lineStart.y), toX(lineEnd.x), toY(lineEnd.y), '#3a8dff');
        ctx.restore();

        points.forEach(function (point) {
            const px = toX(point.x);
            const py = toY(point.y);

            ctx.fillStyle = '#ffd166';
            ctx.strokeStyle = '#0b1f3a';
            ctx.lineWidth = 3;
            ctx.beginPath();
            ctx.arc(px, py, 7, 0, Math.PI * 2);
            ctx.fill();
            ctx.stroke();

            ctx.fillStyle = '#0b1f3a';
            ctx.font = 'bold 13px Segoe UI, sans-serif';
            ctx.fillText(point.label, px + 10, py - 10);
        });
    }

    function drawArrow(ctx, fromX, fromY, toX, toY, color) {
        const head = 14;
        const angle = Math.atan2(toY - fromY, toX - fromX);
        ctx.fillStyle = color;
        ctx.beginPath();
        ctx.moveTo(toX, toY);
        ctx.lineTo(toX - head * Math.cos(angle - Math.PI / 6), toY - head * Math.sin(angle - Math.PI / 6));
        ctx.lineTo(toX - head * Math.cos(angle + Math.PI / 6), toY - head * Math.sin(angle + Math.PI / 6));
        ctx.closePath();
        ctx.fill();
    }

    function lineSegment(m, b, xMin, xMax, yMin, yMax) {
        const candidates = [];
        const pushPoint = function (x, y) {
            if (x >= xMin - 0.000001 && x <= xMax + 0.000001 && y >= yMin - 0.000001 && y <= yMax + 0.000001) {
                const exists = candidates.some(function (point) {
                    return Math.abs(point.x - x) < 0.000001 && Math.abs(point.y - y) < 0.000001;
                });
                if (!exists) {
                    candidates.push({ x, y });
                }
            }
        };

        pushPoint(xMin, m * xMin + b);
        pushPoint(xMax, m * xMax + b);

        if (Math.abs(m) > 0.000001) {
            pushPoint((yMin - b) / m, yMin);
            pushPoint((yMax - b) / m, yMax);
        }

        if (candidates.length < 2 && Math.abs(m) < 0.000001 && b >= yMin && b <= yMax) {
            return [{ x: xMin, y: b }, { x: xMax, y: b }];
        }

        candidates.sort(function (a, c) {
            return a.x - c.x;
        });

        return candidates.length >= 2 ? [candidates[0], candidates[candidates.length - 1]] : null;
    }

    function handleCalculation(event) {
        event.preventDefault();
        const form = event.currentTarget;
        if (!form.checkValidity()) {
            form.reportValidity();
            window.alert('Input tidak boleh kosong.');
            return;
        }

        const mode = form.dataset.mode;
        let m;
        let b = 0;
        let points = [];
        let steps = [];

        if (mode === 'origin') {
            const x = valueOf(form, 'x');
            const y = valueOf(form, 'y');
            if (x === 0) {
                calcResult.innerHTML = errorHtml('Gradien tidak terdefinisi');
                drawEmptyGraph();
                return;
            }
            m = y / x;
            points = [
                { x: 0, y: 0, label: '(0,0)' },
                { x, y, label: `(${cleanNumber(x)},${cleanNumber(y)})` },
            ];
            steps = [`m = y / x`, `m = ${cleanNumber(y)} / ${cleanNumber(x)}`, `m = ${cleanNumber(m)}`];
        }

        if (mode === 'ymx') {
            m = valueOf(form, 'm');
            points = [
                { x: 0, y: 0, label: '(0,0)' },
                { x: 1, y: m, label: `(1,${cleanNumber(m)})` },
            ];
            steps = [`Bentuk y = mx memiliki gradien m.`, `m = ${cleanNumber(m)}`];
        }

        if (mode === 'standard') {
            const a = valueOf(form, 'a');
            const bb = valueOf(form, 'b');
            const c = valueOf(form, 'c');
            if (bb === 0) {
                calcResult.innerHTML = errorHtml('Gradien tidak terdefinisi');
                drawEmptyGraph();
                return;
            }
            m = -a / bb;
            b = -c / bb;
            points = [
                { x: 0, y: b, label: `(0,${cleanNumber(b)})` },
                { x: 1, y: m + b, label: `(1,${cleanNumber(m + b)})` },
            ];
            steps = [`m = -a / b`, `m = -(${cleanNumber(a)}) / ${cleanNumber(bb)}`, `m = ${cleanNumber(m)}`, `Titik potong Y = -c / b = ${cleanNumber(b)}`];
        }

        if (mode === 'two') {
            const x1 = valueOf(form, 'x1');
            const y1 = valueOf(form, 'y1');
            const x2 = valueOf(form, 'x2');
            const y2 = valueOf(form, 'y2');
            if (x2 - x1 === 0) {
                calcResult.innerHTML = errorHtml('Gradien tidak terdefinisi');
                drawEmptyGraph();
                return;
            }
            m = (y2 - y1) / (x2 - x1);
            b = y1 - m * x1;
            points = [
                { x: x1, y: y1, label: `(${cleanNumber(x1)},${cleanNumber(y1)})` },
                { x: x2, y: y2, label: `(${cleanNumber(x2)},${cleanNumber(y2)})` },
            ];
            steps = [`m = (y2 - y1) / (x2 - x1)`, `m = (${cleanNumber(y2)} - ${cleanNumber(y1)}) / (${cleanNumber(x2)} - ${cleanNumber(x1)})`, `m = ${cleanNumber(m)}`, `Titik potong Y = ${cleanNumber(b)}`];
        }

        const equationText = equation(m, b);
        calcResult.innerHTML = resultHtml(`Gradien = ${cleanNumber(m)}`, equationText, steps);
        drawGraph({ m, b, points });
    }

    if (calcForm && dynamicFields) {
        renderFields('origin');
        drawEmptyGraph();

        document.querySelectorAll('.mode-card').forEach(function (button) {
            button.addEventListener('click', function () {
                document.querySelectorAll('.mode-card').forEach(function (item) {
                    item.classList.remove('active');
                });
                button.classList.add('active');
                calcForm.dataset.mode = button.dataset.mode;
                renderFields(button.dataset.mode);
                calcResult.innerHTML = `
                    <p class="eyebrow">Output</p>
                    <h2>Masukkan angka untuk melihat hasil.</h2>
                    <p>Hasil akan menampilkan nilai gradien, persamaan garis, langkah penyelesaian, dan grafik.</p>
                `;
                drawEmptyGraph();
            });
        });

        calcForm.addEventListener('submit', handleCalculation);
    }
})();
