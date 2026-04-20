<?php
declare(strict_types=1);

$title = $title ?? 'Product Categories';
$categories = is_array($categories ?? null) ? $categories : [];
$products = is_array($products ?? null) ? $products : [];
?>
<section class="row g-4">
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h1 class="h4 fw-bold mb-3">Create Category</h1>

                <form method="post" action="<?= e(url('admin/categories')); ?>">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="action" value="create">

                    <div class="mb-3">
                        <label for="category_name" class="form-label">Category Name</label>
                        <input type="text" class="form-control" id="category_name" name="category_name" required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="is_active" class="form-label">Status</label>
                        <select class="form-select" id="is_active" name="is_active">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Create Category</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h2 class="h5 fw-bold mb-0">Assign Product</h2>
                    <a class="btn btn-outline-light btn-sm" href="<?= e(url('admin/products/create')); ?>">Create Product</a>
                </div>

                <?php if ($products === []): ?>
                    <p class="text-muted mb-0">No products available yet. Create a product first to assign a category.</p>
                <?php elseif ($categories === []): ?>
                    <p class="text-muted mb-0">No categories available yet. Create a category first.</p>
                <?php else: ?>
                    <form method="post" action="<?= e(url('admin/categories')); ?>">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="action" value="assign_product">

                        <div class="mb-3">
                            <label for="product_id" class="form-label">Product</label>
                            <select class="form-select" id="product_id" name="product_id" required>
                                <option value="" selected disabled>Select Product</option>
                                <?php foreach ($products as $product): ?>
                                    <?php
                                    $productId = (int) ($product['product_id'] ?? 0);
                                    $productName = (string) ($product['product_name'] ?? '');
                                    $currentCategoryName = trim((string) ($product['category_name'] ?? ''));
                                    $productLabel = $productName;
                                    if ($currentCategoryName !== '') {
                                        $productLabel .= ' (' . $currentCategoryName . ')';
                                    }
                                    ?>
                                    <option value="<?= e((string) $productId); ?>"><?= e($productLabel); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="assign_category_id" class="form-label">Category</label>
                            <select class="form-select" id="assign_category_id" name="assign_category_id" required>
                                <option value="" selected disabled>Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <?php $categoryId = (int) ($category['category_id'] ?? 0); ?>
                                    <option value="<?= e((string) $categoryId); ?>"><?= e((string) ($category['category_name'] ?? '')); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary">Assign Product</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h2 class="h5 fw-bold mb-0">Category List</h2>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($categories === []): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">No categories yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($categories as $category): ?>
                                    <?php $categoryId = (int) ($category['category_id'] ?? 0); ?>
                                    <tr>
                                        <td>
                                            <form method="post" action="<?= e(url('admin/categories')); ?>" class="d-grid gap-2">
                                                <?= csrf_field(); ?>
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="category_id" value="<?= e((string) $categoryId); ?>">
                                                <input type="text" name="category_name" class="form-control form-control-sm" value="<?= e((string) ($category['category_name'] ?? '')); ?>" required>
                                        </td>
                                        <td>
                                                <input type="text" name="description" class="form-control form-control-sm" value="<?= e((string) ($category['description'] ?? '')); ?>">
                                        </td>
                                        <td>
                                                <select name="is_active" class="form-select form-select-sm">
                                                    <option value="1" <?= (int) ($category['is_active'] ?? 0) === 1 ? 'selected' : ''; ?>>Active</option>
                                                    <option value="0" <?= (int) ($category['is_active'] ?? 0) === 0 ? 'selected' : ''; ?>>Inactive</option>
                                                </select>
                                        </td>
                                        <td class="text-end">
                                                <div class="d-inline-flex gap-2">
                                                    <button type="submit" class="btn btn-sm btn-outline-light">Save</button>
                                            </form>

                                            <form method="post" action="<?= e(url('admin/categories')); ?>" onsubmit="return confirm('Delete this category?');">
                                                <?= csrf_field(); ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="category_id" value="<?= e((string) $categoryId); ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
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
