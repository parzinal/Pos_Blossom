<?php
declare(strict_types=1);

$title = $title ?? 'QR Menu';
$branchId = (int) ($branchId ?? 0);
$branchName = (string) ($branchName ?? 'Branch');
$products = is_array($products ?? null) ? $products : [];
$categories = is_array($categories ?? null) ? $categories : [];
$error = isset($error) && is_string($error) ? $error : null;
$qrImageBaseUrl = (string) ($qrImageBaseUrl ?? 'https://api.qrserver.com/v1/create-qr-code/');
$requestOrderUrl = (string) ($requestOrderUrl ?? url('qr/request-order'));
$staffOrdersUrl = (string) ($staffOrdersUrl ?? url('staff/orders?status=open'));
?>

<section
    class="qr-menu-shell"
    data-qr-menu
    data-branch-id="<?= e((string) $branchId); ?>"
    data-qr-image-base="<?= e($qrImageBaseUrl); ?>"
    data-request-order-url="<?= e($requestOrderUrl); ?>"
    data-staff-orders-url="<?= e($staffOrdersUrl); ?>"
    data-csrf-token="<?= e(App\Core\Csrf::token()); ?>"
>
    <header class="qr-menu-header card border-0 shadow-sm mb-4">
        <div class="card-body qr-menu-header-body">
            <div class="qr-menu-header-copy">
                <h1 class="qr-menu-brand-title mb-0"><?= e('BIG BLOSSOM'); ?></h1>
                <p class="qr-menu-brand-subtitle mb-0">THE ART OF DINING</p>
            </div>

            <button type="button" class="btn qr-cart-button qr-cart-icon-only" data-open-cart aria-label="Open cart" title="Open cart">
                <i class="bi bi-cart3"></i>
                <span class="visually-hidden">Cart</span>
                <span class="badge text-bg-light d-none" data-cart-count>0</span>
            </button>
        </div>
    </header>

    <?php if (is_string($error) && $error !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= e($error); ?></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-12 col-lg-8">
                    <input
                        type="text"
                        class="form-control"
                        placeholder="Search product name"
                        data-product-search
                    >
                </div>
                <div class="col-12 col-lg-4 text-lg-end">
                    <button type="button" class="btn btn-outline-light" data-reset-filters>Reset Filters</button>
                </div>
            </div>

            <div class="qr-category-row mt-3" data-category-row>
                <button type="button" class="btn btn-sm btn-primary" data-category-btn data-category-id="all">All</button>
                <?php foreach ($categories as $category): ?>
                    <?php
                        $categoryId = (int) ($category['category_id'] ?? 0);
                        if ($categoryId <= 0) {
                            continue;
                        }
                    ?>
                    <button type="button" class="btn btn-sm btn-outline-light" data-category-btn data-category-id="<?= e((string) $categoryId); ?>">
                        <?= e((string) ($category['category_name'] ?? 'Category')); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="row g-3" data-product-grid>
        <?php if ($products === []): ?>
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="mb-0 text-muted">No products are currently available for this branch.</p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($products as $product): ?>
                <?php
                    $productId = (int) ($product['product_id'] ?? 0);
                    $productName = (string) ($product['product_name'] ?? 'Unnamed Product');
                    $price = (float) ($product['selling_price'] ?? 0);
                    $imagePath = (string) ($product['image_path'] ?? '');
                    $imageUrl = $imagePath !== ''
                        ? url($imagePath)
                        : 'https://picsum.photos/seed/' . rawurlencode(strtolower($productName)) . '/420/280';
                    $categoryId = (int) ($product['category_id'] ?? 0);
                    $productDescription = trim((string) ($product['description'] ?? $product['unit'] ?? ''));
                ?>
                <div class="col-12 col-sm-6 col-lg-4 col-xxl-3" data-product-card data-category-id="<?= e((string) $categoryId); ?>">
                    <article
                        class="card border-0 shadow-sm h-100 qr-product-card"
                        data-product-id="<?= e((string) $productId); ?>"
                        data-product-name="<?= e($productName); ?>"
                        data-product-price="<?= e(number_format($price, 2, '.', '')); ?>"
                    >
                        <img src="<?= e($imageUrl); ?>" class="card-img-top qr-product-image" alt="<?= e($productName); ?>" loading="lazy" decoding="async">
                        <div class="card-body d-flex flex-column gap-2">
                            <h2 class="h6 fw-bold mb-0"><?= e($productName); ?></h2>
                            <?php if ($productDescription !== ''): ?>
                                <p class="small text-muted mb-0"><?= e($productDescription); ?></p>
                            <?php endif; ?>
                            <p class="qr-product-price mb-1">PHP <?= e(number_format($price, 2)); ?></p>
                            <button type="button" class="btn btn-primary mt-auto" data-add-to-cart>
                                <i class="bi bi-plus-circle"></i>
                                <span class="ms-1">Add To Cart</span>
                            </button>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
                                
    <div class="modal fade" id="qrCartModal" tabindex="-1" aria-labelledby="qrCartModalLabel" aria-hidden="true" data-cart-modal>
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down qr-cart-modal-dialog">
            <div class="modal-content qr-cart-modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5 mb-0" id="qrCartModalLabel">Your Order</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" role="alert" data-cart-error></div>

                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Line Total</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody data-cart-items>
                                <tr data-empty-row>
                                    <td colspan="4" class="text-muted">Your cart is empty.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="row g-2 mt-2">
                        <div class="col-12 col-md-6">
                            <label for="qr_customer_name" class="form-label small mb-1">Customer Name</label>
                            <input
                                id="qr_customer_name"
                                type="text"
                                class="form-control"
                                placeholder="Enter customer name"
                                maxlength="120"
                                autocomplete="name"
                                data-customer-name-input
                            >
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="qr_table_number" class="form-label small mb-1">Table Number</label>
                            <input
                                id="qr_table_number"
                                type="text"
                                class="form-control"
                                placeholder="Enter table number"
                                maxlength="80"
                                inputmode="numeric"
                                data-table-number-input
                            >
                        </div>
                    </div>

                    <div class="d-flex align-items-end justify-content-md-end mt-3">
                        <div class="text-md-end">
                            <p class="text-muted mb-1">Total</p>
                            <p class="h5 fw-bold mb-0" data-cart-total>PHP 0.00</p>
                        </div>
                    </div>

                    <p class="small text-warning-emphasis mb-0 mt-3">
                        Once you click <strong>Request Order</strong>, this will be treated as your final order and changes are no longer allowed.
                    </p>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-primary" data-clear-cart>Clear Order</button>
                    <button type="button" class="btn btn-primary" data-request-order>Request Order</button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="qrRequestConfirmModal" tabindex="-1" aria-hidden="true" data-request-confirm-modal>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Final Order</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0" data-request-confirm-message>This will be your FINAL order. You cannot change it after submitting. Continue?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" data-request-confirm-cancel>Cancel</button>
                    <button type="button" class="btn btn-primary" data-request-confirm-yes>Confirm Order</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="qrRequestSuccessModal" tabindex="-1" aria-hidden="true" data-request-success-modal>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order Requested</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0" data-request-success-message>Successfully requested order.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>
</section>
