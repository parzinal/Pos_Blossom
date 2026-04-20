<?php
declare(strict_types=1);

$pageTitle = $title ?? 'Customer Ordering';
$pageScripts = isset($pageScripts) && is_array($pageScripts) ? $pageScripts : [];
$appCssUrl = url('assets/css/app.css');
$appCssMtime = @filemtime(base_path('assets/css/app.css'));
if (is_int($appCssMtime) && $appCssMtime > 0) {
    $appCssUrl .= '?v=' . $appCssMtime;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e($appCssUrl); ?>" rel="stylesheet">
</head>
<body class="qr-customer-body">
    <main class="container-fluid py-4">
        <?= $content; ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php foreach ($pageScripts as $scriptSrc): ?>
        <script src="<?= e((string) $scriptSrc); ?>"></script>
    <?php endforeach; ?>
</body>
</html>
