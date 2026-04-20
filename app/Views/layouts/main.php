<?php
declare(strict_types=1);

use App\Support\Auth;

$pageTitle = $title ?? config('app.name', 'Big Blossom Pos');
$brandFavicon = url('assets/uploads/pos_bigblossom.png');
$user = Auth::user();
$currentPath = current_route_path();
$flashSuccess = isset($success) && is_string($success) ? $success : flash('success');
$flashError = isset($error) && is_string($error) ? $error : flash('error');

$role = $user['role'] ?? null;
$navGroups = navigation_groups_for_role($role);
$pageScripts = isset($pageScripts) && is_array($pageScripts) ? $pageScripts : [];
$headerTemplate = base_path('app/Views/layouts/partials/header.php');
$sidebarTemplate = base_path('app/Views/layouts/partials/sidebar.php');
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
    <link rel="icon" type="image/png" href="<?= e($brandFavicon); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="<?= e($appCssUrl); ?>" rel="stylesheet">
</head>
<body>
    <div class="shell d-flex flex-column min-vh-100">
        <?php require $headerTemplate; ?>

        <?php if ($user !== null): ?>
            <div class="app-workspace d-flex flex-grow-1">
                <?php require $sidebarTemplate; ?>

                <main class="app-main flex-grow-1 py-4">
                    <div class="container-fluid px-3 px-lg-4">
                        <?php if (is_string($flashSuccess) && $flashSuccess !== ''): ?>
                            <div class="alert alert-success" role="alert"><?= e($flashSuccess); ?></div>
                        <?php endif; ?>

                        <?php if (is_string($flashError) && $flashError !== ''): ?>
                            <div class="alert alert-danger" role="alert"><?= e($flashError); ?></div>
                        <?php endif; ?>

                        <?= $content; ?>
                    </div>
                </main>
            </div>
        <?php else: ?>
            <?php if ((is_string($flashSuccess) && $flashSuccess !== '') || (is_string($flashError) && $flashError !== '')): ?>
                <div class="flash-overlay-stack flash-overlay-guest" aria-live="polite" aria-atomic="true">
                    <?php if (is_string($flashSuccess) && $flashSuccess !== ''): ?>
                        <div class="alert alert-success" role="alert"><?= e($flashSuccess); ?></div>
                    <?php endif; ?>

                    <?php if (is_string($flashError) && $flashError !== ''): ?>
                        <div class="alert alert-danger" role="alert"><?= e($flashError); ?></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <main class="container py-4 flex-grow-1">
                <?= $content; ?>
            </main>
        <?php endif; ?>

    </div>

    <?php foreach ($pageScripts as $scriptSrc): ?>
        <script src="<?= e((string) $scriptSrc); ?>"></script>
    <?php endforeach; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
