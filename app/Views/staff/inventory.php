<?php
declare(strict_types=1);

$title = $title ?? 'Staff Inventory';
$inventory = is_array($inventory ?? null) ? $inventory : [];
$lowStockThreshold = 100.0;

$totalIngredients = count($inventory);
$activeIngredients = 0;
$lowStockIngredients = 0;
$outOfStockIngredients = 0;

foreach ($inventory as $item) {
    $stock = (float) ($item['stock'] ?? 0);

    if ((int) ($item['is_active'] ?? 0) === 1) {
        $activeIngredients++;
    }

    if ($stock <= 0) {
        $outOfStockIngredients++;
    } elseif ($stock <= $lowStockThreshold) {
        $lowStockIngredients++;
    }
}
?>

<section class="row g-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                    <div>
                        <h1 class="h4 fw-bold mb-1">Inventory Overview</h1>
                        <p class="text-muted mb-0">View-only stock levels for ingredients in your assigned branch.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge rounded-pill text-bg-secondary px-3 py-2">Total: <?= e((string) $totalIngredients); ?></span>
                        <span class="badge rounded-pill text-bg-success px-3 py-2">Active: <?= e((string) $activeIngredients); ?></span>
                        <span class="badge rounded-pill text-bg-warning text-dark px-3 py-2">Low Stock: <?= e((string) $lowStockIngredients); ?></span>
                        <span class="badge rounded-pill text-bg-danger px-3 py-2">Out of Stock: <?= e((string) $outOfStockIngredients); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-3">Stock by Ingredient</h2>

                <div class="table-responsive">
                    <table class="table align-middle inventory-ingredients-table">
                        <colgroup>
                            <col class="inventory-col-ingredient">
                            <col class="inventory-col-unit">
                            <col class="inventory-col-stock">
                            <col class="inventory-col-status">
                            <col class="inventory-col-updated">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>Ingredient</th>
                                <th>Unit</th>
                                <th class="inventory-stock-head">Stock</th>
                                <th>Status</th>
                                <th>Updated</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($inventory === []): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No ingredient inventory records found for this branch.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($inventory as $item): ?>
                                    <?php
                                    $stock = (float) ($item['stock'] ?? 0);
                                    $isActive = (int) ($item['is_active'] ?? 0) === 1;
                                    $statusLabel = 'In Stock';
                                    $statusClass = 'text-bg-success';

                                    if (!$isActive) {
                                        $statusLabel = 'Inactive';
                                        $statusClass = 'text-bg-secondary';
                                    } elseif ($stock <= 0) {
                                        $statusLabel = 'Out of Stock';
                                        $statusClass = 'text-bg-danger';
                                    } elseif ($stock <= $lowStockThreshold) {
                                        $statusLabel = 'Low Stock';
                                        $statusClass = 'text-bg-warning text-dark';
                                    }

                                    $updatedAtRaw = (string) ($item['updated_at'] ?? '');
                                    $updatedAt = $updatedAtRaw !== '' ? date('M d, Y H:i', strtotime($updatedAtRaw)) : '-';
                                    ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e((string) ($item['ingredient_name'] ?? '')); ?></td>
                                        <td><?= e(strtoupper((string) ($item['unit'] ?? ''))); ?></td>
                                        <td class="inventory-stock-value"><?= e(number_format($stock, 3)); ?></td>
                                        <td><span class="badge <?= e($statusClass); ?>"><?= e($statusLabel); ?></span></td>
                                        <td><?= e($updatedAt); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <p class="small text-muted mb-0 mt-2">This page is view-only for staff users.</p>
            </div>
        </div>
    </div>
</section>
