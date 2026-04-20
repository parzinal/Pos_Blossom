<?php
declare(strict_types=1);

$title = $title ?? 'Ingredients';
$ingredients = is_array($ingredients ?? null) ? $ingredients : [];
$lowStockThreshold = 100.0;
?>

<section class="row g-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm ingredient-create-card ingredient-create-card--minimal">
            <div class="card-body">
                <h1 class="h4 fw-bold mb-3">Create Ingredient</h1>

                <form method="post" action="<?= e(url('admin/ingredients')); ?>" class="row g-3 align-items-end">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="action" value="create_ingredient">
                    <input type="hidden" name="unit" value="g">
                    <input type="hidden" name="is_active" value="1">

                    <div class="col-12 col-md-8">
                        <label class="form-label" for="ingredient_name">Ingredient Name</label>
                        <input type="text" class="form-control" id="ingredient_name" name="ingredient_name" required>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label" for="ingredient_stock">Stock</label>
                        <input type="number" step="0.001" min="0" class="form-control" id="ingredient_stock" name="stock" value="0.000" required>
                    </div>

                    <div class="col-12 d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">Create Ingredient</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h2 class="h5 fw-bold mb-0">Ingredient List</h2>
                    <a class="btn btn-outline-light btn-sm" href="<?= e(url('admin/ingredients/assign')); ?>">Assign Ingredients</a>
                </div>

                <?php foreach ($ingredients as $ingredient): ?>
                    <?php
                    $ingredientId = (int) ($ingredient['ingredient_id'] ?? 0);
                    $formId = 'ingredient_form_' . $ingredientId;
                    $ingredientUnit = (string) ($ingredient['unit'] ?? 'g');
                    $ingredientIsActive = (int) ($ingredient['is_active'] ?? 1) === 1 ? '1' : '0';
                    ?>
                    <form id="<?= e($formId); ?>" method="post" action="<?= e(url('admin/ingredients')); ?>" class="d-none">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="ingredient_id" value="<?= e((string) $ingredientId); ?>">
                        <input type="hidden" name="unit" value="<?= e($ingredientUnit); ?>">
                        <input type="hidden" name="is_active" value="<?= e($ingredientIsActive); ?>">
                    </form>
                <?php endforeach; ?>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Ingredient</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($ingredients === []): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">No ingredients yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($ingredients as $ingredient): ?>
                                    <?php
                                    $ingredientId = (int) ($ingredient['ingredient_id'] ?? 0);
                                    $formId = 'ingredient_form_' . $ingredientId;
                                    $stockValue = (float) ($ingredient['stock'] ?? 0);
                                    $statusText = 'In stock';
                                    $statusClass = 'ingredient-stock-badge--in';

                                    if ($stockValue <= 0) {
                                        $statusText = 'Out of stock';
                                        $statusClass = 'ingredient-stock-badge--out';
                                    } elseif ($stockValue <= $lowStockThreshold) {
                                        $statusText = 'Low stock';
                                        $statusClass = 'ingredient-stock-badge--low';
                                    }
                                    ?>
                                    <tr>
                                        <td>
                                            <input
                                                type="text"
                                                class="form-control form-control-sm"
                                                name="ingredient_name"
                                                value="<?= e((string) ($ingredient['ingredient_name'] ?? '')); ?>"
                                                form="<?= e($formId); ?>"
                                                required
                                            >
                                        </td>
                                        <td>
                                            <input
                                                type="number"
                                                step="0.001"
                                                min="0"
                                                class="form-control form-control-sm"
                                                name="stock"
                                                value="<?= e(number_format((float) ($ingredient['stock'] ?? 0), 3, '.', '')); ?>"
                                                form="<?= e($formId); ?>"
                                                required
                                            >
                                        </td>
                                        <td>
                                            <span class="ingredient-stock-badge <?= e($statusClass); ?>"><?= e($statusText); ?></span>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-2">
                                                <button type="submit" class="btn btn-sm btn-outline-light" name="action" value="update_ingredient" form="<?= e($formId); ?>">Save</button>
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-outline-danger"
                                                    name="action"
                                                    value="delete_ingredient"
                                                    form="<?= e($formId); ?>"
                                                    onclick="return confirm('Delete this ingredient? This also removes recipe links.');"
                                                >
                                                    Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
