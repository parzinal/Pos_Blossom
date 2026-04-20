<?php
declare(strict_types=1);

$title = $title ?? 'Branch Inventory';
$summary = is_array($summary ?? null) ? $summary : [];
$inventoryRows = is_array($inventoryRows ?? null) ? $inventoryRows : [];
$inventoryMeta = is_array($inventoryMeta ?? null) ? $inventoryMeta : [];

$search = trim((string) ($search ?? ''));
$status = strtolower(trim((string) ($status ?? 'all')));

$currentPage = max(1, (int) ($inventoryMeta['page'] ?? 1));
$totalPages = max(1, (int) ($inventoryMeta['total_pages'] ?? 1));
$totalRows = max(0, (int) ($inventoryMeta['total'] ?? 0));

if ($status === 'ok') {
    $status = 'in';
} elseif ($status === 'critical') {
    $status = 'low';
}

if (!in_array($status, ['all', 'in', 'low', 'out'], true)) {
    $status = 'all';
}

$statusOptions = [
    'all' => 'All Statuses',
    'in' => 'In Stock',
    'low' => 'Low Stock',
    'out' => 'Out of Stock',
];

$buildInventoryUrl = static function (array $overrides = []) use (
    $search,
    $status,
    $currentPage
): string {
    $query = [
        'status' => $status,
        'page' => (string) $currentPage,
    ];

    if ($search !== '') {
        $query['q'] = $search;
    }

    foreach ($overrides as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
            continue;
        }

        $query[$key] = is_bool($value) ? ($value ? '1' : '0') : (string) $value;
    }

    $queryString = http_build_query($query);
    return $queryString === '' ? url('admin/inventory') : url('admin/inventory?' . $queryString);
};
?>

<section class="row g-4 mb-4">
    <div class="col-12 col-md-6 col-xl-3">
        <div class="card stat-card h-100 reveal-card">
            <div class="card-body">
                <p class="text-muted small text-uppercase mb-2">Total Ingredients</p>
                <p class="display-6 fw-bold mb-0"><?= e((string) ($summary['total_ingredients'] ?? 0)); ?></p>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="card stat-card h-100 reveal-card">
            <div class="card-body">
                <p class="text-muted small text-uppercase mb-2">Low Stock</p>
                <p class="display-6 fw-bold mb-0"><?= e((string) ($summary['low_stock_items'] ?? 0)); ?></p>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="card stat-card h-100 reveal-card">
            <div class="card-body">
                <p class="text-muted small text-uppercase mb-2">In Stock</p>
                <p class="display-6 fw-bold mb-0"><?= e((string) ($summary['in_stock_items'] ?? 0)); ?></p>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="card stat-card h-100 reveal-card">
            <div class="card-body">
                <p class="text-muted small text-uppercase mb-2">Out Of Stock</p>
                <p class="display-6 fw-bold mb-0"><?= e((string) ($summary['out_of_stock_items'] ?? 0)); ?></p>
            </div>
        </div>
    </div>
</section>

<section class="row g-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm reveal-card">
            <div class="card-body">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                    <div>
                        <h1 class="h4 fw-bold mb-1">Inventory Workbench</h1>
                        <p class="text-muted mb-0">Monitor ingredient stock status across your branch.</p>
                    </div>
                    <a href="<?= e(url('admin/ingredients')); ?>" class="btn btn-outline-primary">Manage Ingredients</a>
                </div>

                <form method="get" action="<?= e(url('admin/inventory')); ?>" class="row g-2 align-items-end mb-3">
                    <div class="col-12 col-md-7">
                        <label for="inventory_q" class="form-label">Search</label>
                        <input
                            id="inventory_q"
                            type="text"
                            name="q"
                            class="form-control"
                            placeholder="Ingredient name or unit"
                            value="<?= e($search); ?>"
                        >
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="inventory_status" class="form-label">Status</label>
                        <select id="inventory_status" name="status" class="form-select">
                            <?php foreach ($statusOptions as $optionValue => $optionLabel): ?>
                                <option value="<?= e($optionValue); ?>" <?= $status === $optionValue ? 'selected' : ''; ?>>
                                    <?= e($optionLabel); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-2 d-grid gap-2">
                        <button type="submit" class="btn btn-primary">Apply</button>
                        <a href="<?= e(url('admin/inventory')); ?>" class="btn btn-outline-light">Reset</a>
                    </div>
                </form>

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
                            <?php if ($inventoryRows === []): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No ingredients matched your filters.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($inventoryRows as $row): ?>
                                    <?php
                                    $stock = (float) ($row['stock'] ?? 0);
                                    $statusValue = (string) ($row['stock_status'] ?? 'in');
                                    $isActive = (int) ($row['is_active'] ?? 1) === 1;

                                    $statusLabel = 'In Stock';
                                    $statusClass = 'text-bg-success';
                                    if (!$isActive) {
                                        $statusLabel = 'Inactive';
                                        $statusClass = 'text-bg-secondary';
                                    } elseif ($statusValue === 'low') {
                                        $statusLabel = 'Low Stock';
                                        $statusClass = 'text-bg-warning';
                                    } elseif ($statusValue === 'out') {
                                        $statusLabel = 'Out Of Stock';
                                        $statusClass = 'text-bg-dark';
                                    }

                                    $updatedAtRaw = (string) ($row['updated_at'] ?? '');
                                    $updatedAt = $updatedAtRaw !== '' ? date('M d, Y H:i', strtotime($updatedAtRaw)) : '-';
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= e((string) ($row['ingredient_name'] ?? '')); ?></div>
                                        </td>
                                        <td><?= e(strtoupper((string) ($row['unit'] ?? 'g'))); ?></td>
                                        <td class="inventory-stock-value"><?= e(number_format($stock, 3)); ?></td>
                                        <td><span class="badge <?= e($statusClass); ?>"><?= e($statusLabel); ?></span></td>
                                        <td><?= e($updatedAt); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                    <p class="small text-muted mb-0">
                        Showing <?= e((string) count($inventoryRows)); ?> of <?= e((string) $totalRows); ?> items.
                    </p>

                    <div class="btn-group" role="group" aria-label="Inventory pagination">
                        <?php if ($currentPage > 1): ?>
                            <a class="btn btn-sm btn-outline-light" href="<?= e($buildInventoryUrl(['page' => $currentPage - 1])); ?>">Previous</a>
                        <?php else: ?>
                            <button class="btn btn-sm btn-outline-light" type="button" disabled>Previous</button>
                        <?php endif; ?>

                        <button class="btn btn-sm btn-outline-light" type="button" disabled>
                            Page <?= e((string) $currentPage); ?> / <?= e((string) $totalPages); ?>
                        </button>

                        <?php if ($currentPage < $totalPages): ?>
                            <a class="btn btn-sm btn-outline-light" href="<?= e($buildInventoryUrl(['page' => $currentPage + 1])); ?>">Next</a>
                        <?php else: ?>
                            <button class="btn btn-sm btn-outline-light" type="button" disabled>Next</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
