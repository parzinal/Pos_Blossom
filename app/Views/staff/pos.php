<?php
declare(strict_types=1);

$title = $title ?? 'Staff POS';

$products = is_array($products ?? null) ? $products : [];
$categories = is_array($categories ?? null) ? $categories : [];
$defaultThermalPrinter = trim((string) ($defaultThermalPrinter ?? config('app.thermal_printer_name', 'XP-58 (copy 2)')));
if ($defaultThermalPrinter === '') {
    $defaultThermalPrinter = 'XP-58 (copy 2)';
}
$qzEnabled = (bool) ($qzEnabled ?? config('app.qz_tray_enabled', true));
$prefillOrder = is_array($prefillOrder ?? null) ? $prefillOrder : null;
$prefillOrderJson = '';
if ($prefillOrder !== null) {
    $encodedPrefillOrder = json_encode($prefillOrder, JSON_UNESCAPED_SLASHES);
    if (is_string($encodedPrefillOrder)) {
        $prefillOrderJson = $encodedPrefillOrder;
    }
}
?>

<section
    class="pos-ui-wrap"
    data-staff-pos
    data-checkout-url="<?= e(url('staff/pos/checkout')); ?>"
    data-receipt-url="<?= e(url('staff/pos/receipt')); ?>"
    data-default-printer-name="<?= e($defaultThermalPrinter); ?>"
    data-qz-enabled="<?= $qzEnabled ? '1' : '0'; ?>"
    data-qz-sign-url="<?= e((string) ($qzSignUrl ?? '')); ?>"
    data-qz-cert-b64="<?= e((string) ($qzCertificateBase64 ?? '')); ?>"
    data-qz-sign-algorithm="<?= e((string) ($qzSignatureAlgorithm ?? 'SHA512')); ?>"
    data-prefill-order="<?= e($prefillOrderJson); ?>"
>
    <input type="hidden" data-pos-csrf-token value="<?= e(App\Core\Csrf::token()); ?>">
    <div class="pos-grid">
        <div class="card pos-catalog reveal-card">
            <div class="card-body d-flex flex-column gap-3">
                <div class="pos-toolbar">
                    <div class="pos-search-wrap">
                        <input type="text" class="form-control" placeholder="Search items here..." aria-label="Search items" data-product-search-input autocomplete="off">
                        <button class="btn btn-primary" type="button" aria-label="Search" data-product-search-button>
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </div>

                <div class="alert alert-danger d-none py-2 mb-0" role="alert" data-pos-message></div>

                <div class="pos-products-grid" data-products-grid>
                    <?php if ($products === []): ?>
                        <p class="text-muted small mb-0">No active products found for this branch. Ask your admin to create products first.</p>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                            <?php
                            $productId = (int) ($product['product_id'] ?? 0);
                            $productCategoryId = (int) ($product['category_id'] ?? 0);
                            $productName = (string) ($product['product_name'] ?? $product['name'] ?? 'Unnamed Product');
                            $productPrice = (float) ($product['selling_price'] ?? $product['price'] ?? 0);
                            $imagePath = (string) ($product['image_path'] ?? $product['image'] ?? '');
                            $stock = (float) ($product['stock'] ?? 0);
                            $imageUrl = $imagePath !== ''
                                ? url($imagePath)
                                : 'https://picsum.photos/seed/' . rawurlencode(strtolower($productName)) . '/420/280';
                            ?>
                            <article
                                class="pos-product-card"
                                data-product-card
                                data-product-id="<?= e((string) $productId); ?>"
                                data-product-name="<?= e($productName); ?>"
                                data-product-price="<?= e(number_format($productPrice, 2, '.', '')); ?>"
                                data-product-stock="<?= e(number_format($stock, 2, '.', '')); ?>"
                                data-category-id="<?= e((string) $productCategoryId); ?>"
                                role="button"
                                tabindex="0"
                            >
                                <div class="pos-product-photo" aria-hidden="true">
                                    <img
                                        src="<?= e($imageUrl); ?>"
                                        alt="<?= e($productName); ?>"
                                        class="pos-product-image"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                </div>
                                <h3 class="pos-product-title"><?= e($productName); ?></h3>
                                <p class="pos-product-price">PHP <?= e(number_format($productPrice, 2)); ?></p>
                                <p class="pos-product-stock" data-product-stock-label>Stock: <?= e(number_format($stock, 2)); ?></p>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="pos-categories-grid">
                    <button type="button" class="pos-category-btn is-active" data-category-button data-category-id="all">
                        <span class="pos-category-icon" aria-hidden="true">
                            <i class="bi bi-tags-fill"></i>
                        </span>
                        <span>All Products</span>
                    </button>

                    <?php foreach ($categories as $category): ?>
                        <?php $categoryId = (int) ($category['category_id'] ?? 0); ?>
                        <button
                            type="button"
                            class="pos-category-btn"
                            data-category-button
                            data-category-id="<?= e((string) $categoryId); ?>"
                        >
                            <span class="pos-category-icon" aria-hidden="true">
                                <i class="bi bi-tags-fill"></i>
                            </span>
                            <span><?= e((string) ($category['category_name'] ?? $category['name'] ?? 'Category')); ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <aside class="card pos-checkout reveal-card">
            <div class="card-body d-flex flex-column">
                <h2 class="h5 fw-bold text-center mb-3">Checkout</h2>

                <p class="pos-order-label mb-2">Order Details</p>
                <p class="pos-order-table mb-2">Table: <strong data-pos-table-label>Walk-in</strong></p>
                <p class="pos-order-table mb-2">Customer: <strong data-pos-customer-label>Walk-in Customer</strong></p>

                <div class="pos-checkout-list" data-checkout-list>
                    <div class="pos-checkout-head">
                        <span>Name</span>
                        <span>Qty</span>
                        <span>Price</span>
                    </div>

                    <div data-checkout-items>
                        <p class="text-muted small mb-0 px-2 py-2" data-empty-checkout>No items in order yet.</p>
                    </div>
                </div>

                <div class="pos-summary mt-auto">
                    <div class="pos-summary-row">
                        <span>Sub Total</span>
                        <strong data-subtotal>PHP 0.00</strong>
                    </div>
                    <div class="pos-summary-row">
                        <span>Cash Received</span>
                        <input
                            type="number"
                            min="0"
                            step="0.01"
                            class="form-control form-control-sm"
                            value=""
                            placeholder="0.00"
                            data-cash-received
                        >
                    </div>
                    <div class="pos-summary-row">
                        <span>Change</span>
                        <strong data-change-preview>PHP 0.00</strong>
                    </div>
                    <div class="pos-summary-total">
                        <span>Total</span>
                        <strong data-total>PHP 0.00</strong>
                    </div>
                </div>

                <div class="pos-actions">
                    <button type="button" class="btn btn-outline-danger" data-cancel-order>Cancel Order</button>
                    <button type="button" class="btn btn-outline-primary" data-hold-order disabled title="Temporarily save the current cart and serve the next customer.">Hold Order</button>
                    <button type="button" class="btn btn-primary pos-pay" data-pay-button disabled>Pay (PHP 0.00)</button>
                </div>
            </div>
        </aside>
    </div>

    <div class="pos-confirm-overlay d-none" data-pay-confirm-overlay aria-hidden="true">
        <div class="pos-confirm-box" role="dialog" aria-modal="true" aria-labelledby="payConfirmTitle">
            <h3 id="payConfirmTitle" class="h6 fw-bold mb-2">Confirm Payment</h3>
            <p class="text-muted mb-3" data-pay-confirm-message>Proceed to pay PHP 0.00?</p>
            <div class="d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-outline-secondary" data-pay-confirm-no>No</button>
                <button type="button" class="btn btn-primary" data-pay-confirm-yes>Yes, Proceed</button>
            </div>
        </div>
    </div>

    <div class="pos-confirm-overlay d-none" data-receipt-overlay aria-hidden="true">
        <div class="pos-confirm-box pos-receipt-box" role="dialog" aria-modal="true" aria-labelledby="posReceiptTitle">
            <div class="pos-receipt-paper" data-receipt-paper>
                <header class="pos-receipt-header">
                    <p class="pos-receipt-brand">Big Blossom Pos</p>
                    <p class="pos-receipt-branch" data-receipt-branch>Big Blossom Restaurant</p>
                    <h3 id="posReceiptTitle">OFFICIAL RECEIPT</h3>
                </header>

                <div class="pos-receipt-rule"></div>

                <div class="pos-receipt-meta mb-2">
                    <div><span>Receipt #</span><strong data-receipt-id>-</strong></div>
                    <div><span>Date</span><strong data-receipt-date>-</strong></div>
                    <div><span>Cashier</span><strong data-receipt-cashier>-</strong></div>
                    <div><span>Table</span><strong data-receipt-table>-</strong></div>
                    <div><span>Customer</span><strong data-receipt-customer>-</strong></div>
                </div>

                <div class="pos-receipt-items mb-2" data-receipt-items></div>

                <div class="pos-receipt-rule"></div>

                <div class="pos-receipt-totals">
                    <div><span>Subtotal</span><strong data-receipt-subtotal>PHP 0.00</strong></div>
                    <div class="is-grand"><span>Total</span><strong data-receipt-total>PHP 0.00</strong></div>
                    <div><span>Cash</span><strong data-receipt-cash>PHP 0.00</strong></div>
                    <div><span>Change</span><strong data-receipt-change>PHP 0.00</strong></div>
                </div>

                <p class="pos-receipt-thankyou">Thank you for your purchase.</p>
            </div>

            <div class="pos-receipt-actions">
                <button type="button" class="btn btn-outline-secondary" data-receipt-close>Close</button>
            </div>
        </div>
    </div>
</section>
