<?php
require_once __DIR__ . '/koneksi.php';
$page_title = $page_title ?? 'Gradiezh';
$body_class = $body_class ?? '';
$flashes = pull_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title); ?> | Gradiezh</title>
    <link rel="icon" href="assets/img/gradiezh-logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css" crossorigin="anonymous">
    <script>
        MathJax = {
            tex: {
                inlineMath: [['$', '$']],
                displayMath: [['$$', '$$']]
            },
            options: {
                skipHtmlTags: ['script', 'noscript', 'style', 'textarea', 'pre']
            }
        };
    </script>
    <script src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-chtml.min.js" crossorigin="anonymous"></script>
</head>
<body class="<?= e($body_class); ?>">
    <div class="page-loader" id="pageLoader" aria-hidden="true">
        <div class="loader-orbit">
            <span></span>
        </div>
    </div>

    <div class="toast-stack" id="toastStack">
        <?php foreach ($flashes as $flash): ?>
            <div class="toast <?= e($flash['type']); ?>">
                <span><?= e($flash['message']); ?></span>
                <button type="button" class="toast-close" aria-label="Tutup notifikasi">x</button>
            </div>
        <?php endforeach; ?>
    </div>
