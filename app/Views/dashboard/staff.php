<?php
declare(strict_types=1);

$title = $title ?? 'Staff Dashboard';
$stats = $stats ?? [];
$pageScripts = [
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js',
    url('assets/js/dashboard-live.js'),
];
?>
<div class="live-dashboard" data-live-dashboard data-endpoint="<?= e(url('api/dashboard/staff')); ?>" data-refresh-ms="25000">
    <section class="mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h1 class="h3 fw-bold mb-1">Staff Dashboard</h1>
            <p class="text-muted mb-0">Use POS, Inventory, and Transactions tabs for daily cashier operations.</p>
        </div>
        <div class="live-status">
            <span class="live-dot" aria-hidden="true"></span>
            <span>Live updates</span>
            <span class="live-time" data-live-time>--:--:--</span>
        </div>
    </section>

    <section class="row g-3 mb-4">
        <div class="col-12 col-md-6">
            <div class="card stat-card h-100 reveal-card">
                <div class="card-body">
                    <p class="text-muted small text-uppercase mb-2">Today Sales</p>
                    <p class="display-6 fw-bold mb-0 kpi-value" data-stat="today_sales" data-format="currency"><?= e(number_format((float) ($stats['today_sales'] ?? 0), 2)); ?></p>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6">
            <div class="card stat-card h-100 reveal-card">
                <div class="card-body">
                    <p class="text-muted small text-uppercase mb-2">Today Transactions</p>
                    <p class="display-6 fw-bold mb-0 kpi-value" data-stat="today_transactions" data-format="number"><?= e((string) ($stats['today_transactions'] ?? 0)); ?></p>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3">
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm reveal-card">
                <div class="card-body">
                    <h2 class="h5 fw-bold">Sales Pulse (Last 7 Days)</h2>
                    <p class="text-muted mb-3">Realtime branch pulse for cashier operations.</p>
                    <div class="trend-chart-wrap">
                        <canvas data-trend-chart height="120"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <section class="card border-0 shadow-sm reveal-card">
                <div class="card-body">
                    <h2 class="h5 fw-bold">Current Scope</h2>
                    <p class="mb-0 text-muted">Staff can track live sales, browse inventory levels, and review or void transactions with receipt detail.</p>
                </div>
            </section>
        </div>
    </section>
</div>
