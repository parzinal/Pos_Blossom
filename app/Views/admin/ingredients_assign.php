<?php
declare(strict_types=1);

$title = $title ?? 'Assign Ingredients';
$ingredients = is_array($ingredients ?? null) ? $ingredients : [];
$products = is_array($products ?? null) ? $products : [];
$snapshotProducts = is_array($snapshotProducts ?? null) ? $snapshotProducts : [];
$selectedProductId = (int) ($selectedProductId ?? 0);
$recipeMap = is_array($recipeMap ?? null) ? $recipeMap : [];
$recipeRows = is_array($recipeRows ?? null) ? $recipeRows : [];

$ingredientCatalog = [];
foreach ($ingredients as $ingredient) {
    $ingredientCatalog[] = [
        'id' => (int) ($ingredient['ingredient_id'] ?? 0),
        'name' => (string) ($ingredient['ingredient_name'] ?? ''),
        'unit' => (string) ($ingredient['unit'] ?? 'g'),
        'stock' => (float) ($ingredient['stock'] ?? 0),
    ];
}

$pageScripts = isset($pageScripts) && is_array($pageScripts) ? $pageScripts : [];
$pageScripts[] = url('assets/js/admin-ingredients-assign.js');
?>

<section class="row g-4">
    <div class="col-12">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-2">
            <div>
                <h1 class="h4 fw-bold mb-1">Assign Ingredients</h1>
                <p class="text-muted mb-0">Set quantity needed per product sold. This drives automatic ingredient deduction on checkout.</p>
            </div>
            <div class="d-flex gap-2">
                <button
                    type="button"
                    class="btn btn-primary"
                    data-open-assign-modal
                    data-bs-toggle="modal"
                    data-bs-target="#assignIngredientsModal"
                >
                    Assign
                </button>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-2">Current Recipe Snapshot</h2>

                <?php if ($products === []): ?>
                    <p class="text-muted mb-0">Create products first before assigning ingredient recipes.</p>
                <?php elseif ($snapshotProducts === []): ?>
                    <p class="text-muted mb-0">No products with assigned ingredients yet. Use Assign to create recipe assignments first.</p>
                <?php else: ?>
                    <p class="text-muted mb-3">Click a product card to view all ingredients assigned to that product.</p>

                    <div class="recipe-cards-grid">
                        <?php foreach ($snapshotProducts as $product): ?>
                            <?php
                            $productId = (int) ($product['product_id'] ?? 0);
                            $productName = (string) ($product['product_name'] ?? 'Unnamed Product');
                            $productImagePath = (string) ($product['image_path'] ?? '');
                            $ingredientCount = (int) ($product['ingredient_count'] ?? 0);
                            $productImageUrl = $productImagePath !== ''
                                ? url($productImagePath)
                                : 'https://picsum.photos/seed/' . rawurlencode(strtolower($productName)) . '/320/220';
                            $isActiveCard = $productId === $selectedProductId;
                            ?>
                            <button
                                type="button"
                                class="recipe-product-card <?= $isActiveCard ? 'is-active' : ''; ?>"
                                data-bs-toggle="modal"
                                data-bs-target="#recipePreviewModal"
                                data-recipe-card
                                data-product-id="<?= e((string) $productId); ?>"
                                data-product-name="<?= e($productName); ?>"
                            >
                                <span class="recipe-product-card-media" aria-hidden="true">
                                    <img src="<?= e($productImageUrl); ?>" alt="<?= e($productName); ?>" class="recipe-product-card-image" loading="lazy" decoding="async">
                                </span>
                                <span class="recipe-product-card-title"><?= e($productName); ?></span>
                                <span class="recipe-product-card-meta"><?= e((string) $ingredientCount); ?> ingredients assigned</span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php if ($products !== []): ?>
    <div
        class="modal fade"
        id="recipePreviewModal"
        tabindex="-1"
        aria-hidden="true"
        data-recipe-preview-modal
        data-recipe-endpoint="<?= e(url('admin/ingredients/assign/recipe')); ?>"
    >
        <div class="modal-dialog modal-md modal-dialog-scrollable recipe-preview-modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold mb-0" data-recipe-preview-title>Product Ingredients</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-danger d-none py-2" role="alert" data-recipe-preview-error></div>

                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Ingredient</th>
                                    <th>Quantity</th>
                                </tr>
                            </thead>
                            <tbody data-recipe-preview-body>
                                <tr>
                                    <td colspan="2" class="text-muted">Select a product card to load ingredients.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div
    class="modal fade"
    id="assignIngredientsModal"
    tabindex="-1"
    aria-hidden="true"
    data-assign-modal
    data-recipe-endpoint="<?= e(url('admin/ingredients/assign/recipe')); ?>"
>
    <div class="modal-dialog modal-lg modal-dialog-scrollable ingredients-assign-modal-dialog">
        <div class="modal-content">
            <form method="post" action="<?= e(url('admin/ingredients/assign')); ?>" data-assign-form>
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold mb-0">Assign Ingredients</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="action" value="save_recipe">

                    <?php if ($products === []): ?>
                        <p class="text-muted mb-0">No products found in this branch. Create products first before assigning ingredients.</p>
                    <?php else: ?>
                        <div class="mb-3 assign-product-select-wrap">
                            <label class="form-label" for="assign_product_id">Pick Product</label>
                            <select class="form-select" id="assign_product_id" name="product_id" data-assign-product-select required>
                                <?php foreach ($products as $product): ?>
                                    <?php $productId = (int) ($product['product_id'] ?? 0); ?>
                                    <option value="<?= e((string) $productId); ?>" <?= $productId === $selectedProductId ? 'selected' : ''; ?>>
                                        <?= e((string) ($product['product_name'] ?? 'Unnamed Product')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="alert alert-danger d-none py-2" role="alert" data-assign-error></div>

                        <?php if ($ingredients === []): ?>
                            <p class="text-muted mb-0">No ingredients available yet. Create ingredients first, then assign them to products.</p>
                        <?php else: ?>
                            <div class="assign-builder-shell">
                                <p class="assign-builder-note mb-3">
                                    <i class="bi bi-info-circle-fill me-1" aria-hidden="true"></i>
                                    Enter quantity consumed per one product sold. Use Add Another Item to assign only the ingredients needed.
                                </p>

                                <script type="application/json" data-assign-ingredient-catalog>
                                    <?= json_encode($ingredientCatalog, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>
                                </script>

                                <div class="table-responsive assign-builder-table-wrap">
                                    <table class="table align-middle mb-0 assign-builder-table">
                                        <thead>
                                            <tr>
                                                <th>Ingredient Item</th>
                                                <th>Qty Per Product</th>
                                                <th>Unit</th>
                                                <th class="text-center">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody data-assign-items-body></tbody>
                                    </table>
                                </div>

                                <template data-assign-row-template>
                                    <tr data-assign-row>
                                        <td>
                                            <select class="form-select form-select-sm" data-assign-ingredient></select>
                                            <p class="assign-builder-available mb-0 mt-1" data-assign-available>Available: -</p>
                                        </td>
                                        <td>
                                            <input
                                                type="number"
                                                step="0.001"
                                                min="0.001"
                                                class="form-control form-control-sm"
                                                placeholder="0.000"
                                                data-assign-qty-input
                                            >
                                        </td>
                                        <td class="align-middle">
                                            <span class="assign-builder-unit" data-assign-unit>-</span>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger assign-builder-remove" data-assign-remove-row aria-label="Remove ingredient">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </template>

                                <div class="mt-3">
                                    <button type="button" class="btn btn-outline-light btn-sm assign-builder-add" data-assign-add-row>
                                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                                        Add Another Item
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" <?= ($products === [] || $ingredients === []) ? 'disabled' : ''; ?>>Save Assignment</button>
                </div>
            </form>
        </div>
    </div>
</div>
