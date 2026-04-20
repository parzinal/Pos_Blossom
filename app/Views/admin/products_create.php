<?php
declare(strict_types=1);

$title = $title ?? 'Create Product';
$categories = is_array($categories ?? null) ? $categories : [];
$form = is_array($form ?? null) ? $form : [];

$pageScripts = isset($pageScripts) && is_array($pageScripts) ? $pageScripts : [];
$pageScripts[] = url('assets/js/admin-product-upload.js');
?>
<section class="row g-4">
    <div class="col-12 col-xl-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h1 class="h4 fw-bold mb-0">Create Product</h1>
                    <a class="btn btn-outline-light btn-sm" href="<?= e(url('admin/products/manage')); ?>">Manage Products</a>
                </div>

                <form method="post" action="<?= e(url('admin/products/create')); ?>" enctype="multipart/form-data" data-product-create-form>
                    <?= csrf_field(); ?>

                    <div class="row g-3 product-form-grid-3">
                        <div class="col-12 col-md-4">
                            <label for="product_name" class="form-label">Product Name</label>
                            <input type="text" class="form-control" id="product_name" name="product_name" value="<?= e((string) ($form['product_name'] ?? '')); ?>" required>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="barcode" class="form-label">Barcode / SKU</label>
                            <input type="text" class="form-control" id="barcode" name="barcode" value="<?= e((string) ($form['barcode'] ?? '')); ?>" required>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="description" class="form-label">Description</label>
                            <input type="text" class="form-control" id="description" name="description" value="<?= e((string) ($form['description'] ?? '')); ?>" placeholder="Short product description">
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="category_id" class="form-label">Category</label>
                            <select class="form-select" id="category_id" name="category_id">
                                <option value="">Uncategorized</option>
                                <?php foreach ($categories as $category): ?>
                                    <?php
                                    $categoryId = (int) ($category['category_id'] ?? 0);
                                    $selected = (string) $categoryId === (string) ($form['category_id'] ?? '') ? 'selected' : '';
                                    ?>
                                    <option value="<?= e((string) $categoryId); ?>" <?= $selected; ?>>
                                        <?= e((string) ($category['category_name'] ?? '')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="price" class="form-label">Selling Price (PHP)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="price" name="price" value="<?= e((string) ($form['price'] ?? '0.00')); ?>" required>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="is_active" class="form-label">Status</label>
                            <select class="form-select" id="is_active" name="is_active">
                                <option value="1" <?= (string) ($form['is_active'] ?? '1') === '1' ? 'selected' : ''; ?>>Active</option>
                                <option value="0" <?= (string) ($form['is_active'] ?? '1') === '0' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="image" class="form-label">Product Image</label>
                            <div class="product-upload-box">
                                <div class="product-upload-field" data-upload-field>
                                    <input type="file" class="visually-hidden" id="image" name="image" accept="image/png,image/jpeg,image/webp" data-upload-input>
                                    <label for="image" class="product-upload-square">
                                        <span class="product-upload-icon" aria-hidden="true">
                                            <i class="bi bi-cloud-arrow-up"></i>
                                        </span>
                                        <span class="product-upload-square-text">Upload</span>
                                    </label>
                                    <div class="product-upload-meta">
                                        <p class="product-upload-title">Upload Product Image</p>
                                        <p class="product-upload-help mb-1">Allowed formats: JPG, PNG, WEBP. Max size: 4MB.</p>
                                        <p class="product-upload-file mb-0" data-upload-filename data-upload-placeholder="No file selected">No file selected</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Create Product</button>
                        <a class="btn btn-outline-light" href="<?= e(url('admin/categories')); ?>">Manage Categories</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm h-100 product-preview-card" data-product-preview-panel>
            <div class="card-body d-flex flex-column gap-3">
                <h2 class="h6 fw-bold text-uppercase text-muted mb-0">Product Preview</h2>

                <div class="product-preview-media">
                    <img class="product-preview-image d-none" alt="Product preview" data-preview-image>
                    <div class="product-preview-image-placeholder" data-preview-image-placeholder>
                        <i class="bi bi-image" aria-hidden="true"></i>
                        <span>No image selected</span>
                    </div>
                </div>

                <div>
                    <p class="product-preview-name mb-1" data-preview-name>New Product</p>
                    <p class="product-preview-price mb-0" data-preview-price>PHP 0.00</p>
                </div>

                <dl class="row g-2 product-preview-meta mb-0">
                    <dt class="col-5">Barcode</dt>
                    <dd class="col-7 text-end" data-preview-barcode>-</dd>

                    <dt class="col-5">Category</dt>
                    <dd class="col-7 text-end" data-preview-category>Uncategorized</dd>

                    <dt class="col-5">Description</dt>
                    <dd class="col-7 text-end" data-preview-description>-</dd>

                    <dt class="col-5">Status</dt>
                    <dd class="col-7 text-end" data-preview-status>Active</dd>
                </dl>
            </div>
        </div>
    </div>
</section>
