<?php
require_once __DIR__ . '/koneksi.php';
require_login();

if ($_SESSION['role'] === 'siswa') {
    mark_progress($koneksi, $_SESSION['user_id'], 'kalkulator', 0);
}

$page_title = 'Kalkulator Gradien';
require_once __DIR__ . '/header.php';
?>

<div class="app-shell">
    <?php
    if ($_SESSION['role'] === 'guru') {
        require_once __DIR__ . '/sidebar_guru.php';
    } else {
        require_once __DIR__ . '/sidebar_siswa.php';
    }
    ?>

    <main class="app-main">
        <section class="topbar">
            <div>
                <p class="eyebrow">Kalkulator Interaktif</p>
                <h1>HITUNG GRADIEN DAN LIHAT GRAFIKNYA ⚡</h1>
            </div>
            <?php if ($_SESSION['role'] === 'siswa'): ?>
                <a class="btn ghost" href="latihan.php">Ke Latihan</a>
            <?php endif; ?>
        </section>

        <section class="calculator-layout">
            <div class="calc-panel">
                <div class="mode-grid" id="calcModes">
                    <button class="mode-card active" type="button" data-mode="origin">
                        <strong>GRADIEN GARIS YANG MELALUI TITIK (0,0) KE (X,Y)</strong>
                        <span>$m = \frac{y}{x}$</span>
                    </button>
                    <button class="mode-card" type="button" data-mode="ymx">
                        <strong>GRADIEN GARIS DENGAN PERSAMAAN Y = MX ATAU Y = MX + C (BENTUK EKSPLISIT)</strong>
                        <span>$\text{gradien} = m$</span>
                    </button>
                    <button class="mode-card" type="button" data-mode="standard">
                        <strong>GRADIEN GARIS DENGAN PERSAMAAN AX + BY + C = 0 (BENTUK IMPLISIT)</strong>
                        <span>$m = \frac{-a}{b}$</span>
                    </button>
                    <button class="mode-card" type="button" data-mode="two">
                        <strong>GRADIEN GARIS YANG MELALUI DUA TITIK</strong>
                        <span>$m = \frac{y_2 - y_1}{x_2 - x_1}$</span>
                    </button>
                </div>

                <form class="calc-form" id="gradientForm" data-mode="origin" data-validate>
                    <div class="dynamic-fields" id="dynamicFields"></div>
                    <button class="btn primary full" type="submit">Hitung</button>
                </form>
            </div>

            <div class="result-panel">
                <div class="result-card" id="calcResult">
                    <p class="eyebrow">Output</p>
                    <h2>Masukkan angka untuk melihat hasil</h2>
                    <p>Hasil akan menampilkan nilai gradien, persamaan garis, langkah penyelesaian, dan grafik.</p>
                </div>
                <canvas id="gradientCanvas" width="760" height="460" aria-label="Grafik gradien"></canvas>
            </div>
        </section>

        <?php if ($_SESSION['role'] === 'siswa'): ?>
            <div class="flow-nav">
                <a class="btn ghost" href="contoh.php?id=5">Back: Contoh Soal</a>
                <a class="btn primary" href="latihan.php">Next: Latihan</a>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
