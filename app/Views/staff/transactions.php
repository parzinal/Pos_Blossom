<?php
declare(strict_types=1);

$title = $title ?? 'Staff Transactions';
$summary = is_array($summary ?? null) ? $summary : [];
$transactions = is_array($transactions ?? null) ? $transactions : [];
$selectedReceipt = is_array($selectedReceipt ?? null) ? $selectedReceipt : null;
$selectedSaleId = (int) ($selectedSaleId ?? 0);
$search = trim((string) ($search ?? ''));
$profile = is_array($profile ?? null) ? $profile : [];

$shiftRaw = (string) ($profile['shift_started_at'] ?? '');
$shiftStartedAt = '-';
if ($shiftRaw !== '' && strtotime($shiftRaw) !== false) {
    $shiftStartedAt = date('M d, Y h:i A', strtotime($shiftRaw));
}
?>

<section class="row g-4">
    <div class="col-12">
        <div class="row g-3">
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card stat-card h-100 reveal-card">
                    <div class="card-body">
                        <p class="text-muted small text-uppercase mb-2">Today's Transactions</p>
                        <p class="display-6 fw-bold mb-0"><?= e((string) ($summary['total_transactions'] ?? 0)); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card stat-card h-100 reveal-card">
                    <div class="card-body">
                        <p class="text-muted small text-uppercase mb-2">Active Sales</p>
                        <p class="display-6 fw-bold mb-0"><?= e((string) ($summary['active_transactions'] ?? 0)); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card stat-card h-100 reveal-card">
                    <div class="card-body">
                        <p class="text-muted small text-uppercase mb-2">Gross Sales</p>
                        <p class="display-6 fw-bold mb-0">PHP <?= e(number_format((float) ($summary['gross_sales'] ?? 0), 2)); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card stat-card h-100 reveal-card">
                    <div class="card-body">
                        <p class="text-muted small text-uppercase mb-2">Voided Today</p>
                        <p class="display-6 fw-bold mb-0"><?= e((string) ($summary['voided_transactions'] ?? 0)); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xxl-7">
        <div class="card border-0 shadow-sm h-100 reveal-card">
            <div class="card-body d-flex flex-column gap-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h1 class="h4 fw-bold mb-1">Transactions</h1>
                        <p class="text-muted mb-0">Today only, with quick receipt lookup and search.</p>
                    </div>
                    <form method="get" action="<?= e(url('staff/transactions')); ?>" class="d-flex gap-2">
                        <input
                            type="text"
                            name="q"
                            class="form-control"
                            placeholder="Search receipt, cashier, product..."
                            value="<?= e($search); ?>"
                        >
                        <button type="submit" class="btn btn-primary">Search</button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Receipt #</th>
                                <th>Time</th>
                                <th>Cashier</th>
                                <th class="text-end">Items</th>
                                <th class="text-end">Total</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($transactions === []): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">No transactions found for today.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($transactions as $transaction): ?>
                                    <?php
                                    $saleId = (int) ($transaction['sale_id'] ?? 0);
                                    $isSelected = $saleId === $selectedSaleId;
                                    $isVoided = ($transaction['void_id'] ?? null) !== null;
                                    $statusClass = $isVoided ? 'text-bg-danger' : 'text-bg-success';
                                    $statusLabel = $isVoided ? 'Voided' : 'Completed';
                                    $timeRaw = (string) ($transaction['created_at'] ?? '');
                                    $timeText = $timeRaw !== '' && strtotime($timeRaw) !== false ? date('h:i A', strtotime($timeRaw)) : '-';
                                    $query = ['sale' => $saleId];
                                    if ($search !== '') {
                                        $query['q'] = $search;
                                    }
                                    $receiptUrl = url('staff/transactions?' . http_build_query($query));
                                    ?>
                                    <tr class="<?= $isSelected ? 'table-active' : ''; ?>">
                                        <td class="fw-semibold">#<?= e((string) $saleId); ?></td>
                                        <td><?= e($timeText); ?></td>
                                        <td><?= e((string) ($transaction['cashier_name'] ?? '-')); ?></td>
                                        <td class="text-end"><?= e(number_format((float) ($transaction['total_items'] ?? 0), 2)); ?></td>
                                        <td class="text-end">PHP <?= e(number_format((float) ($transaction['total_amount'] ?? 0), 2)); ?></td>
                                        <td><span class="badge <?= e($statusClass); ?>"><?= e($statusLabel); ?></span></td>
                                        <td class="text-end">
                                            <a href="<?= e($receiptUrl); ?>" class="btn btn-sm btn-outline-primary">Receipt</a>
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

    <div class="col-12 col-xxl-5">
        <div class="card border-0 shadow-sm reveal-card mb-3">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-3">Receipt Details</h2>

                <?php if ($selectedReceipt === null): ?>
                    <p class="text-muted mb-0">Select a transaction to view the receipt details.</p>
                <?php else: ?>
                    <?php
                    $isReceiptVoided = ($selectedReceipt['void_id'] ?? null) !== null;
                    $receiptTimeRaw = (string) ($selectedReceipt['created_at'] ?? '');
                    $receiptTime = $receiptTimeRaw !== '' && strtotime($receiptTimeRaw) !== false
                        ? date('M d, Y h:i A', strtotime($receiptTimeRaw))
                        : '-';
                    $receiptItems = is_array($selectedReceipt['items'] ?? null) ? $selectedReceipt['items'] : [];
                    $refundableItems = array_values(array_filter(
                        $receiptItems,
                        static fn (array $item): bool => (float) ($item['quantity'] ?? 0) > 0
                    ));
                    ?>

                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                        <div>
                            <p class="small text-muted mb-1">Receipt #</p>
                            <p class="fw-semibold mb-0">#<?= e((string) ($selectedReceipt['sale_id'] ?? 0)); ?></p>
                        </div>
                        <div class="text-end">
                            <p class="small text-muted mb-1">Date & Time</p>
                            <p class="fw-semibold mb-0"><?= e($receiptTime); ?></p>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                        <div>
                            <p class="small text-muted mb-1">Cashier</p>
                            <p class="fw-semibold mb-0"><?= e((string) ($selectedReceipt['cashier_name'] ?? '-')); ?></p>
                        </div>
                        <div class="text-end">
                            <p class="small text-muted mb-1">Status</p>
                            <p class="mb-0">
                                <span class="badge <?= $isReceiptVoided ? 'text-bg-danger' : 'text-bg-success'; ?>">
                                    <?= $isReceiptVoided ? 'Voided' : 'Completed'; ?>
                                </span>
                            </p>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                        <div>
                            <p class="small text-muted mb-1">Customer</p>
                            <p class="fw-semibold mb-0"><?= e(trim((string) ($selectedReceipt['customer_name'] ?? '')) !== '' ? (string) ($selectedReceipt['customer_name'] ?? '') : 'Walk-in Customer'); ?></p>
                        </div>
                        <div class="text-end">
                            <p class="small text-muted mb-1">Table</p>
                            <p class="fw-semibold mb-0"><?= e(trim((string) ($selectedReceipt['table_label'] ?? '')) !== '' ? (string) ($selectedReceipt['table_label'] ?? '') : 'Walk-in'); ?></p>
                        </div>
                    </div>

                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th class="text-end">Qty</th>
                                    <th class="text-end">Price</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($receiptItems === []): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No receipt lines found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($receiptItems as $item): ?>
                                        <tr>
                                            <td><?= e((string) ($item['product_name'] ?? '-')); ?></td>
                                            <td class="text-end"><?= e(number_format((float) ($item['quantity'] ?? 0), 2)); ?></td>
                                            <td class="text-end">PHP <?= e(number_format((float) ($item['price'] ?? 0), 2)); ?></td>
                                            <td class="text-end">PHP <?= e(number_format((float) ($item['line_total'] ?? 0), 2)); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="border-top pt-3 mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Total Amount</span>
                            <strong>PHP <?= e(number_format((float) ($selectedReceipt['total_amount'] ?? 0), 2)); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Cash Received</span>
                            <strong>PHP <?= e(number_format((float) ($selectedReceipt['cash_received'] ?? 0), 2)); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Change</span>
                            <strong>PHP <?= e(number_format((float) ($selectedReceipt['change_amount'] ?? 0), 2)); ?></strong>
                        </div>
                    </div>

                    <?php if ($isReceiptVoided): ?>
                        <div class="alert alert-warning mb-0">
                            <div class="fw-semibold mb-1">This transaction is already voided.</div>
                            <div class="small mb-1">Reason: <?= e((string) ($selectedReceipt['void_reason'] ?? '-')); ?></div>
                            <div class="small mb-0">Voided by <?= e((string) ($selectedReceipt['voided_by_name'] ?? '-')); ?> on <?= e((string) ($selectedReceipt['voided_at'] ?? '-')); ?>.</div>
                        </div>
                    <?php else: ?>
                        <form method="post" action="<?= e(url('staff/transactions')); ?>" class="d-flex flex-column gap-2 mb-3">
                            <?= csrf_field(); ?>
                            <input type="hidden" name="action" value="void">
                            <input type="hidden" name="sale_id" value="<?= e((string) ($selectedReceipt['sale_id'] ?? 0)); ?>">
                            <input type="hidden" name="q" value="<?= e($search); ?>">

                            <label for="void_reason" class="form-label mb-0">Void Reason</label>
                            <textarea
                                id="void_reason"
                                name="void_reason"
                                class="form-control"
                                rows="2"
                                placeholder="Explain why this transaction should be voided"
                                required
                            ></textarea>

                            <label for="void_admin_password" class="form-label mb-0">Admin Password</label>
                            <input
                                id="void_admin_password"
                                name="admin_password"
                                type="password"
                                class="form-control"
                                placeholder="Enter branch admin password"
                                autocomplete="current-password"
                                required
                            >

                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-outline-danger">Void Transaction</button>
                            </div>
                        </form>

                        <form method="post" action="<?= e(url('staff/transactions')); ?>" class="d-flex flex-column gap-2">
                            <?= csrf_field(); ?>
                            <input type="hidden" name="action" value="refund">
                            <input type="hidden" name="sale_id" value="<?= e((string) ($selectedReceipt['sale_id'] ?? 0)); ?>">
                            <input type="hidden" name="q" value="<?= e($search); ?>">

                            <label for="refund_sale_item_id" class="form-label mb-0">Refund Item</label>
                            <select id="refund_sale_item_id" name="sale_item_id" class="form-select" required <?= $refundableItems === [] ? 'disabled' : ''; ?>>
                                <?php if ($refundableItems === []): ?>
                                    <option value="">No refundable items available</option>
                                <?php else: ?>
                                    <?php foreach ($refundableItems as $refundItem): ?>
                                        <?php
                                        $refundSaleItemId = (int) ($refundItem['sale_item_id'] ?? 0);
                                        $refundQty = (float) ($refundItem['quantity'] ?? 0);
                                        $refundName = (string) ($refundItem['product_name'] ?? 'Item');
                                        ?>
                                        <option value="<?= e((string) $refundSaleItemId); ?>">
                                            <?= e($refundName); ?> (Available: <?= e(number_format($refundQty, 2)); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>

                            <label for="refund_quantity" class="form-label mb-0">Refund Quantity</label>
                            <input
                                id="refund_quantity"
                                name="refund_quantity"
                                type="number"
                                class="form-control"
                                min="0.01"
                                step="0.01"
                                placeholder="Enter quantity to refund"
                                required
                                <?= $refundableItems === [] ? 'disabled' : ''; ?>
                            >

                            <label for="refund_reason" class="form-label mb-0">Refund Reason</label>
                            <textarea
                                id="refund_reason"
                                name="refund_reason"
                                class="form-control"
                                rows="2"
                                placeholder="Explain why this item is being refunded"
                                required
                                <?= $refundableItems === [] ? 'disabled' : ''; ?>
                            ></textarea>

                            <label for="refund_admin_password" class="form-label mb-0">Admin Password</label>
                            <input
                                id="refund_admin_password"
                                name="admin_password"
                                type="password"
                                class="form-control"
                                placeholder="Enter branch admin password"
                                autocomplete="current-password"
                                required
                                <?= $refundableItems === [] ? 'disabled' : ''; ?>
                            >

                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-outline-warning" <?= $refundableItems === [] ? 'disabled' : ''; ?>>Refund Selected Item</button>
                            </div>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm reveal-card">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Staff Profile / Shift</h2>
                <div class="d-flex flex-column gap-2">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="text-muted">Staff Name</span>
                        <strong><?= e((string) ($profile['staff_name'] ?? '-')); ?></strong>
                    </div>
                    <div class="d-flex justify-content-between gap-2">
                        <span class="text-muted">Branch</span>
                        <strong><?= e((string) ($profile['branch_name'] ?? '-')); ?></strong>
                    </div>
                    <div class="d-flex justify-content-between gap-2">
                        <span class="text-muted">Shift Started</span>
                        <strong><?= e($shiftStartedAt); ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
