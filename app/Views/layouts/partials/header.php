<?php
declare(strict_types=1);

use App\Support\Auth;

$systemName = (string) config('app.name', 'Big Blossom Pos');
$brandLogoUrl = url('assets/uploads/pos_bigblossom.png');
$roleBadge = is_array($user) && isset($user['role']) ? strtoupper((string) $user['role']) : 'GUEST';
$branchLabel = '-';
if (is_array($user)) {
    if (($user['branch_id'] ?? null) === null) {
        $branchLabel = 'Global Access';
    } elseif (isset($user['branch_name']) && is_string($user['branch_name']) && $user['branch_name'] !== '') {
        $branchLabel = (string) $user['branch_name'];
    } else {
        $branchLabel = 'Branch ' . (string) $user['branch_id'];
    }
}
?>
<header class="app-header navbar navbar-dark shadow-sm border-bottom border-secondary-subtle">
    <div class="container-fluid px-3 px-lg-4 d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <?php if ($user !== null): ?>
                <button
                    class="btn btn-outline-light btn-sm d-lg-none app-menu-toggle"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#appSidebar"
                    aria-controls="appSidebar"
                >
                    Menu
                </button>
            <?php endif; ?>

            <a class="navbar-brand fw-bold mb-0 app-brand" href="<?= e(url(ltrim(Auth::dashboardPath(), '/'))); ?>">
                <span class="app-brand-mark" aria-hidden="true">
                    <img src="<?= e($brandLogoUrl); ?>" alt="" class="app-brand-logo">
                </span>
                <span><?= e($systemName); ?></span>
            </a>
            <?php if ($user !== null): ?>
                <span class="badge rounded-pill role-badge"><?= e($roleBadge); ?></span>
            <?php endif; ?>
        </div>

        <?php if ($user !== null): ?>
            <div class="d-flex align-items-center gap-3">
                <div class="small text-light text-end d-none d-md-block app-user-meta">
                    <div class="fw-semibold"><?= e($user['name'] ?? ''); ?></div>
                    <div class="opacity-75"><?= e($branchLabel); ?></div>
                </div>
                <form method="post" action="<?= e(url('logout')); ?>" class="m-0">
                    <?= csrf_field(); ?>
                    <button type="submit" class="btn btn-sm btn-outline-light app-logout-btn">Logout</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>
