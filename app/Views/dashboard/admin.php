<?php
declare(strict_types=1);

$title = $title ?? 'Branch Admin Dashboard';
$stats = $stats ?? [];
$pageScripts = [
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js',
    url('assets/js/dashboard-live.js'),
];
?>
<div class="live-dashboard" data-live-dashboard data-endpoint="<?= e(url('api/dashboard/admin')); ?>" data-refresh-ms="25000">
    <section class="mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h1 class="h3 fw-bold mb-1">Branch Admin Dashboard</h1>
            <p class="text-muted mb-0">Manage staff and monitor branch performance.</p>
        </div>
        <div class="live-status">
            <span class="live-dot" aria-hidden="true"></span>
            <span>Live updates</span>
            <span class="live-time" data-live-time>--:--:--</span>
        </div>
    </section>

    <section class="row g-3 mb-4">
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card stat-card h-100 reveal-card">
                <div class="card-body">
                    <p class="text-muted small text-uppercase mb-2">Today Sales</p>
                    <p class="display-6 fw-bold mb-0 kpi-value" data-stat="today_sales" data-format="currency"><?= e(number_format((float) ($stats['today_sales'] ?? 0), 2)); ?></p>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card stat-card h-100 reveal-card">
                <div class="card-body">
                    <p class="text-muted small text-uppercase mb-2">Transactions</p>
                    <p class="display-6 fw-bold mb-0 kpi-value" data-stat="today_transactions" data-format="number"><?= e((string) ($stats['today_transactions'] ?? 0)); ?></p>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card stat-card h-100 reveal-card">
                <div class="card-body">
                    <p class="text-muted small text-uppercase mb-2">Low Stock Items</p>
                    <p class="display-6 fw-bold mb-0 kpi-value" data-stat="low_stock_items" data-format="number"><?= e((string) ($stats['low_stock_items'] ?? 0)); ?></p>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card stat-card h-100 reveal-card">
                <div class="card-body">
                    <p class="text-muted small text-uppercase mb-2">Pending Reorders</p>
                    <p class="display-6 fw-bold mb-0 kpi-value" data-stat="pending_reorders" data-format="number"><?= e((string) ($stats['pending_reorders'] ?? 0)); ?></p>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3 mb-4">
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm reveal-card">
                <div class="card-body">
                    <h2 class="h5 fw-bold">Branch Sales Trend (Last 7 Days)</h2>
                    <p class="text-muted mb-3">Track branch momentum with live updates.</p>
                    <div class="trend-chart-wrap">
                        <canvas data-trend-chart height="120"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm reveal-card">
                <div class="card-body">
                    <h2 class="h5 fw-bold">Quick Action</h2>
                    <p class="text-muted">Run branch operations from one place.</p>
                    <div class="d-grid gap-2">
                        <a href="<?= e(url('admin/inventory')); ?>" class="btn btn-outline-primary">Open Inventory Workbench</a>
                        <a href="<?= e(url('admin/staff')); ?>" class="btn btn-outline-primary">Open Staff Management</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
