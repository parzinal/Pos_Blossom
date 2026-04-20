<?php
declare(strict_types=1);
?>
<aside class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="appSidebar" aria-labelledby="appSidebarLabel">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold" id="appSidebarLabel">Navigation</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Close"></button>
    </div>

    <div class="offcanvas-body d-flex flex-column p-3 p-lg-4">
        <nav class="app-nav d-grid gap-3">
            <?php foreach ($navGroups as $group): ?>
                <?php $groupTitle = (string) ($group['title'] ?? 'General'); ?>
                <?php $groupLinks = is_array($group['links'] ?? null) ? $group['links'] : []; ?>

                <section class="app-nav-group">
                    <p class="app-nav-group-title"><?= e($groupTitle); ?></p>
                    <div class="d-grid gap-1">
                        <?php foreach ($groupLinks as $link): ?>
                            <?php
                                $href = (string) ($link['href'] ?? '/');
                                $label = (string) ($link['label'] ?? 'Link');
                                $icon = (string) ($link['icon'] ?? 'bi bi-circle');
                                $active = is_nav_active($currentPath, $href);
                            ?>
                            <a
                                class="app-nav-link <?= $active ? 'is-active' : ''; ?>"
                                href="<?= e(url(ltrim($href, '/'))); ?>"
                            >
                                <span class="app-nav-link-icon" aria-hidden="true">
                                    <i class="<?= e($icon); ?>"></i>
                                </span>
                                <span><?= e($label); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </nav>
    </div>
</aside>
