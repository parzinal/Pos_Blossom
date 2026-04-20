<?php
declare(strict_types=1);

$title = $title ?? 'Manage Products';
$products = is_array($products ?? null) ? $products : [];
$categories = is_array($categories ?? null) ? $categories : [];

$pageScripts = isset($pageScripts) && is_array($pageScripts) ? $pageScripts : [];
$pageScripts[] = url('assets/js/admin-product-upload.js');
$pageScripts[] = url('assets/js/admin-products-manage.js');
?>
<section class="row g-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-3">
                    <div>
                        <h1 class="h4 fw-bold mb-1">Manage Products</h1>
                        <p class="text-muted mb-0">View all products and perform edit or delete actions.</p>
                    </div>
                    <a class="btn btn-primary" href="<?= e(url('admin/products/create')); ?>">Create New Product</a>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Price (PHP)</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($products === []): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">No products found for this branch.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($products as $product): ?>
                                    <?php
                                    $productId = (int) ($product['product_id'] ?? 0);
                                    $imagePath = (string) ($product['image_path'] ?? '');
                                    ?>
                                    <tr>
                                        <td>
                                            <?php if ($imagePath !== ''): ?>
                                                <img src="<?= e(url($imagePath)); ?>" alt="<?= e((string) ($product['product_name'] ?? 'Product')); ?>" style="width:48px;height:48px;object-fit:cover;border-radius:8px;">
                                            <?php else: ?>
                                                <span class="badge text-bg-secondary">No image</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?= e((string) ($product['product_name'] ?? '')); ?></div>
                                            <div class="small text-muted">SKU: <?= e((string) ($product['barcode'] ?? '')); ?></div>
                                        </td>
                                        <td><?= e((string) ($product['category_name'] ?? 'Uncategorized')); ?></td>
                                        <td>PHP <?= e(number_format((float) ($product['selling_price'] ?? 0), 2)); ?></td>
                                        <td><?= e(number_format((float) ($product['stock'] ?? 0), 2)); ?></td>
                                        <td>
                                            <?php if ((int) ($product['is_active'] ?? 0) === 1): ?>
                                                <span class="badge text-bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge text-bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-2">
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-light"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editProductModal"
                                                    data-edit-product
                                                    data-product-id="<?= e((string) $productId); ?>"
                                                    data-product-name="<?= e((string) ($product['product_name'] ?? '')); ?>"
                                                    data-product-barcode="<?= e((string) ($product['barcode'] ?? '')); ?>"
                                                    data-product-description="<?= e((string) ($product['unit'] ?? '')); ?>"
                                                    data-product-category-id="<?= e((string) ((int) ($product['category_id'] ?? 0))); ?>"
                                                    data-product-price="<?= e(number_format((float) ($product['selling_price'] ?? 0), 2, '.', '')); ?>"
                                                    data-product-stock="<?= e(number_format((float) ($product['stock'] ?? 0), 2, '.', '')); ?>"
                                                    data-product-is-active="<?= e((string) ((int) ($product['is_active'] ?? 0))); ?>"
                                                    data-product-image-path="<?= e($imagePath); ?>"
                                                >
                                                    Edit
                                                </button>

                                                <form method="post" action="<?= e(url('admin/products/manage')); ?>" onsubmit="return confirm('Delete this product?');">
                                                    <?= csrf_field(); ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="product_id" value="<?= e((string) $productId); ?>">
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

<?php if ($products !== []): ?>
    <div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable product-edit-modal-dialog">
            <div class="modal-content">
                <form method="post" action="<?= e(url('admin/products/manage')); ?>" enctype="multipart/form-data" data-edit-product-form>
                    <div class="modal-header">
                        <h2 class="modal-title h5 fw-bold mb-0" data-edit-modal-title>Edit Product</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="product_id" value="" data-edit-field="product_id">

                        <div class="row g-3 product-form-grid-3">
                            <div class="col-12 col-md-4">
                                <label for="modal_product_name" class="form-label">Product Name</label>
                                <input type="text" class="form-control" id="modal_product_name" name="product_name" value="" required data-edit-field="product_name">
                            </div>

                            <div class="col-12 col-md-3">
                                <label for="modal_barcode" class="form-label">Barcode / SKU</label>
                                <input type="text" class="form-control" id="modal_barcode" name="barcode" value="" required data-edit-field="barcode">
                            </div>

                            <div class="col-12 col-md-3">
                                <label for="modal_description" class="form-label">Description</label>
                                <input type="text" class="form-control" id="modal_description" name="description" value="" data-edit-field="description">
                            </div>

                            <div class="col-12 col-md-4">
                                <label for="modal_category_id" class="form-label">Category</label>
                                <select class="form-select" id="modal_category_id" name="category_id" data-edit-field="category_id">
                                    <option value="">Uncategorized</option>
                                    <?php foreach ($categories as $category): ?>
                                        <?php $categoryId = (int) ($category['category_id'] ?? 0); ?>
                                        <option value="<?= e((string) $categoryId); ?>">
                                            <?= e((string) ($category['category_name'] ?? '')); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12 col-md-4">
                                <label for="modal_price" class="form-label">Selling Price (PHP)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="modal_price" name="price" value="0.00" required data-edit-field="price">
                            </div>

                            <div class="col-12 col-md-4">
                                <label for="modal_is_active" class="form-label">Status</label>
                                <select class="form-select" id="modal_is_active" name="is_active" data-edit-field="is_active">
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>

                            <div class="col-12 col-md-4">
                                <label for="modal_stock" class="form-label">Stock</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="modal_stock" name="stock" value="0.00" required data-edit-field="stock">
                            </div>

                            <div class="col-12 col-md-4">
                                <label for="modal_remove_image" class="form-label">Image Action</label>
                                <select class="form-select" id="modal_remove_image" name="remove_image" data-edit-field="remove_image">
                                    <option value="0">Keep image</option>
                                    <option value="1">Remove image</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="modal_image" class="form-label">Replace Image</label>
                                <div class="product-upload-box">
                                    <div class="product-upload-field" data-upload-field>
                                        <input type="file" class="visually-hidden" id="modal_image" name="image" accept="image/png,image/jpeg,image/webp" data-upload-input>
                                        <label for="modal_image" class="product-upload-square">
                                            <span class="product-upload-icon" aria-hidden="true">
                                                <i class="bi bi-cloud-arrow-up"></i>
                                            </span>
                                            <span class="product-upload-square-text">Upload</span>
                                        </label>
                                        <div class="product-upload-meta">
                                            <p class="product-upload-title">Upload New Product Image</p>
                                            <p class="product-upload-help mb-1">Leave empty to keep the current image. Accepted: JPG, PNG, WEBP.</p>
                                            <p class="product-upload-file mb-0" data-upload-filename data-upload-placeholder="No file selected">No file selected</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>
