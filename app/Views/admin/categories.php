<?php<?php<?php<?php











































































































<?php __halt_compiler();</section>    </div>        </div>            </div>                </div>                    </table>                        </tbody>                            <?php endif; ?>                                <?php endforeach; ?>                                    </tr>                                        </td>                                                </div>                                            </form>                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>                                                <input type="hidden" name="category_id" value="<?= e((string) $categoryId); ?>">                                                <input type="hidden" name="action" value="delete">                                                <?= csrf_field(); ?>                                            <form method="post" action="<?= e(url('admin/categories')); ?>" onsubmit="return confirm('Delete this category?');">                                            </form>                                                    <button type="submit" class="btn btn-sm btn-outline-light">Save</button>                                                <div class="d-inline-flex gap-2">                                        <td class="text-end">                                        </td>                                                </select>                                                    <option value="0" <?= (int) ($category['is_active'] ?? 0) === 0 ? 'selected' : ''; ?>>Inactive</option>                                                    <option value="1" <?= (int) ($category['is_active'] ?? 0) === 1 ? 'selected' : ''; ?>>Active</option>                                                <select name="is_active" class="form-select form-select-sm">                                        <td>                                        </td>                                                <input type="text" name="description" class="form-control form-control-sm" value="<?= e((string) ($category['description'] ?? '')); ?>">                                        <td>                                        </td>                                                <input type="text" name="category_name" class="form-control form-control-sm" value="<?= e((string) ($category['category_name'] ?? '')); ?>" required>                                                <input type="hidden" name="category_id" value="<?= e((string) $categoryId); ?>">                                                <input type="hidden" name="action" value="update">                                                <?= csrf_field(); ?>                                            <form method="post" action="<?= e(url('admin/categories')); ?>" class="d-grid gap-2">                                        <td>                                    <tr>                                    <?php $categoryId = (int) ($category['category_id'] ?? 0); ?>                                <?php foreach ($categories as $category): ?>                            <?php else: ?>                                </tr>                                    <td colspan="4" class="text-center text-muted">No categories yet.</td>                                <tr>                            <?php if ($categories === []): ?>                        <tbody>                        </thead>                            </tr>                                <th class="text-end">Actions</th>                                <th>Status</th>                                <th>Description</th>                                <th>Name</th>                            <tr>                        <thead>                    <table class="table align-middle">                <div class="table-responsive">                </div>                    <a class="btn btn-outline-light btn-sm" href="<?= e(url('admin/products/create')); ?>">Create Product</a>                    <h2 class="h5 fw-bold mb-0">Category List</h2>                <div class="d-flex align-items-center justify-content-between mb-3">            <div class="card-body">        <div class="card border-0 shadow-sm">    <div class="col-12 col-lg-7">    </div>        </div>            </div>                </form>                    <button type="submit" class="btn btn-primary">Create Category</button>                    </div>                        </select>                            <option value="0">Inactive</option>                            <option value="1">Active</option>                        <select class="form-select" id="is_active" name="is_active">                        <label for="is_active" class="form-label">Status</label>                    <div class="mb-3">                    </div>                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>                        <label for="description" class="form-label">Description</label>                    <div class="mb-3">                    </div>                        <input type="text" class="form-control" id="category_name" name="category_name" required>                        <label for="category_name" class="form-label">Category Name</label>                    <div class="mb-3">                    <input type="hidden" name="action" value="create">                    <?= csrf_field(); ?>                <form method="post" action="<?= e(url('admin/categories')); ?>">                <h1 class="h4 fw-bold mb-3">Create Category</h1>            <div class="card-body">        <div class="card border-0 shadow-sm">    <div class="col-12 col-lg-5"><section class="row g-4">?>$categories = is_array($categories ?? null) ? $categories : [];$title = $title ?? 'Product Categories';declare(strict_types=1);









































































































</section>    </div>        </div>            </div>                </div>                    </table>                        </tbody>                            <?php endif; ?>                                <?php endforeach; ?>                                    </tr>                                        </td>                                                </div>                                            </form>                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>                                                <input type="hidden" name="category_id" value="<?= e((string) $categoryId); ?>">                                                <input type="hidden" name="action" value="delete">                                                <?= csrf_field(); ?>                                            <form method="post" action="<?= e(url('admin/categories')); ?>" onsubmit="return confirm('Delete this category?');">                                            </form>                                                    <button type="submit" class="btn btn-sm btn-outline-light">Save</button>                                                <div class="d-inline-flex gap-2">                                        <td class="text-end">                                        </td>                                                </select>                                                    <option value="0" <?= (int) ($category['is_active'] ?? 0) === 0 ? 'selected' : ''; ?>>Inactive</option>                                                    <option value="1" <?= (int) ($category['is_active'] ?? 0) === 1 ? 'selected' : ''; ?>>Active</option>                                                <select name="is_active" class="form-select form-select-sm">                                        <td>                                        </td>                                                <input type="text" name="description" class="form-control form-control-sm" value="<?= e((string) ($category['description'] ?? '')); ?>">                                        <td>                                        </td>                                                <input type="text" name="category_name" class="form-control form-control-sm" value="<?= e((string) ($category['category_name'] ?? '')); ?>" required>                                                <input type="hidden" name="category_id" value="<?= e((string) $categoryId); ?>">                                                <input type="hidden" name="action" value="update">                                                <?= csrf_field(); ?>                                            <form method="post" action="<?= e(url('admin/categories')); ?>" class="d-grid gap-2">                                        <td>                                    <tr>                                    <?php $categoryId = (int) ($category['category_id'] ?? 0); ?>                                <?php foreach ($categories as $category): ?>                            <?php else: ?>                                </tr>                                    <td colspan="4" class="text-center text-muted">No categories yet.</td>                                <tr>                            <?php if ($categories === []): ?>                        <tbody>                        </thead>                            </tr>                                <th class="text-end">Actions</th>                                <th>Status</th>                                <th>Description</th>                                <th>Name</th>                            <tr>                        <thead>                    <table class="table align-middle">                <div class="table-responsive">                </div>                    <a class="btn btn-outline-light btn-sm" href="<?= e(url('admin/products/create')); ?>">Create Product</a>                    <h2 class="h5 fw-bold mb-0">Category List</h2>                <div class="d-flex align-items-center justify-content-between mb-3">            <div class="card-body">        <div class="card border-0 shadow-sm">    <div class="col-12 col-lg-7">    </div>        </div>            </div>                </form>                    <button type="submit" class="btn btn-primary">Create Category</button>                    </div>                        </select>                            <option value="0">Inactive</option>                            <option value="1">Active</option>                        <select class="form-select" id="is_active" name="is_active">                        <label for="is_active" class="form-label">Status</label>                    <div class="mb-3">                    </div>                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>                        <label for="description" class="form-label">Description</label>                    <div class="mb-3">                    </div>                        <input type="text" class="form-control" id="category_name" name="category_name" required>                        <label for="category_name" class="form-label">Category Name</label>                    <div class="mb-3">                    <input type="hidden" name="action" value="create">                    <?= csrf_field(); ?>                <form method="post" action="<?= e(url('admin/categories')); ?>">                <h1 class="h4 fw-bold mb-3">Create Category</h1>            <div class="card-body">        <div class="card border-0 shadow-sm">    <div class="col-12 col-lg-5"><section class="row g-4">?>$categories = is_array($categories ?? null) ? $categories : [];$title = $title ?? 'Product Categories';declare(strict_types=1);declare(strict_types=1);








































































































</section>    </div>        </div>            </div>                </div>                    </table>                        </tbody>                            <?php endif; ?>                                <?php endforeach; ?>                                    </tr>                                        </td>                                                </div>                                            </form>                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>                                                <input type="hidden" name="category_id" value="<?= e((string) ($category['category_id'] ?? 0)); ?>">                                                <input type="hidden" name="action" value="delete">                                                <?= csrf_field(); ?>                                            <form method="post" action="<?= e(url('admin/categories')); ?>" onsubmit="return confirm('Delete this category?');">                                            </form>                                                    <button type="submit" class="btn btn-sm btn-outline-light">Save</button>                                                <div class="d-inline-flex gap-2">                                        <td class="text-end">                                        </td>                                                </select>                                                    <option value="0" <?= (int) ($category['is_active'] ?? 0) === 0 ? 'selected' : ''; ?>>Inactive</option>                                                    <option value="1" <?= (int) ($category['is_active'] ?? 0) === 1 ? 'selected' : ''; ?>>Active</option>                                                <select name="is_active" class="form-select form-select-sm">                                        <td>                                        </td>                                                <input type="text" name="description" class="form-control form-control-sm" value="<?= e((string) ($category['description'] ?? '')); ?>">                                        <td>                                        </td>                                                <input type="text" name="category_name" class="form-control form-control-sm" value="<?= e((string) ($category['category_name'] ?? '')); ?>" required>                                                <input type="hidden" name="category_id" value="<?= e((string) ($category['category_id'] ?? 0)); ?>">                                                <input type="hidden" name="action" value="update">                                                <?= csrf_field(); ?>                                            <form method="post" action="<?= e(url('admin/categories')); ?>" class="d-grid gap-2">                                        <td>                                    <tr>                                <?php foreach ($categories as $category): ?>                            <?php else: ?>                                </tr>                                    <td colspan="4" class="text-center text-muted">No categories yet.</td>                                <tr>                            <?php if ($categories === []): ?>                        <tbody>                        </thead>                            </tr>                                <th class="text-end">Actions</th>                                <th>Status</th>                                <th>Description</th>                                <th>Name</th>                            <tr>                        <thead>                    <table class="table align-middle">                <div class="table-responsive">                </div>                    <a class="btn btn-outline-light btn-sm" href="<?= e(url('admin/products/create')); ?>">Create Product</a>                    <h2 class="h5 fw-bold mb-0">Category List</h2>                <div class="d-flex align-items-center justify-content-between mb-3">            <div class="card-body">        <div class="card border-0 shadow-sm">    <div class="col-12 col-lg-7">    </div>        </div>            </div>                </form>                    <button type="submit" class="btn btn-primary">Create Category</button>                    </div>                        </select>                            <option value="0">Inactive</option>                            <option value="1">Active</option>                        <select class="form-select" id="is_active" name="is_active">                        <label for="is_active" class="form-label">Status</label>                    <div class="mb-3">                    </div>                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>                        <label for="description" class="form-label">Description</label>                    <div class="mb-3">                    </div>                        <input type="text" class="form-control" id="category_name" name="category_name" required>                        <label for="category_name" class="form-label">Category Name</label>                    <div class="mb-3">                    <input type="hidden" name="action" value="create">                    <?= csrf_field(); ?>                <form method="post" action="<?= e(url('admin/categories')); ?>">                <h1 class="h4 fw-bold mb-3">Create Category</h1>            <div class="card-body">        <div class="card border-0 shadow-sm">    <div class="col-12 col-lg-5"><section class="row g-4">?>$categories = is_array($categories ?? null) ? $categories : [];$title = $title ?? 'Product Categories';declare(strict_types=1);

$title = $title ?? 'Category Management';
$categories = is_array($categories ?? null) ? $categories : [];
$editCategory = is_array($editCategory ?? null) ? $editCategory : null;
$isEditing = $editCategory !== null;
?>
<section class="row g-4">
    <div class="col-12 col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h1 class="h4 fw-bold mb-2"><?= $isEditing ? 'Edit Category' : 'Create Category'; ?></h1>
                <p class="text-muted mb-4">Organize products under clear category groups.</p>

                <form method="post" action="<?= e(url('admin/categories')); ?>">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="action" value="<?= $isEditing ? 'update' : 'create'; ?>">

                    <?php if ($isEditing): ?>
                        <input type="hidden" name="category_id" value="<?= e((string) $editCategory['category_id']); ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="category_name" class="form-label">Category Name</label>
                        <input
                            type="text"
                            class="form-control"
                            id="category_name"
                            name="category_name"
                            value="<?= e((string) ($editCategory['category_name'] ?? '')); ?>"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea
                            class="form-control"
                            id="description"
                            name="description"
                            rows="3"
                        ><?= e((string) ($editCategory['description'] ?? '')); ?></textarea>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?= $isEditing ? 'Update Category' : 'Create Category'; ?>
                        </button>
                        <?php if ($isEditing): ?>
                            <a href="<?= e(url('admin/categories')); ?>" class="btn btn-outline-secondary">Cancel Edit</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-3">Category List</h2>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Products</th>
                                <th>Description</th>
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
                                    <tr>
                                        <td class="fw-semibold"><?= e((string) $category['category_name']); ?></td>
                                        <td><?= e((string) $category['product_count']); ?></td>
                                        <td><?= e((string) ($category['description'] ?? '')); ?></td>
                                        <td>
                                            <div class="d-flex justify-content-end gap-2">
                                                <a
                                                    href="<?= e(url('admin/categories?edit=' . (int) $category['category_id'])); ?>"
                                                    class="btn btn-sm btn-outline-primary"
                                                >
                                                    Edit
                                                </a>
                                                <form method="post" action="<?= e(url('admin/categories')); ?>" onsubmit="return confirm('Delete this category?');">
                                                    <?= csrf_field(); ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="category_id" value="<?= e((string) $category['category_id']); ?>">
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
