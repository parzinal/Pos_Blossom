<?php
declare(strict_types=1);

$title = $title ?? 'Staff Orders';
$summary = is_array($summary ?? null) ? $summary : [];
$orders = is_array($orders ?? null) ? $orders : [];
$selectedOrder = is_array($selectedOrder ?? null) ? $selectedOrder : null;
$selectedQrOrderId = (int) ($selectedQrOrderId ?? 0);
$statusFilter = strtolower(trim((string) ($statusFilter ?? 'open')));

$statusTabs = [
    'open' => 'Open',
    'pending' => 'Pending',
    'submitted' => 'Accepted',
    'fulfilled' => 'Completed',
    'cancelled' => 'Rejected',
    'all' => 'All',
];

$statusClass = static function (string $status): string {
    return match (strtolower($status)) {
        'pending' => 'text-bg-warning',
        'submitted' => 'text-bg-primary',
        'fulfilled' => 'text-bg-success',
        'cancelled' => 'text-bg-danger',
        default => 'text-bg-secondary',
    };
};

$statusLabel = static function (string $status): string {
    return match (strtolower($status)) {
        'pending' => 'Pending',
        'submitted' => 'Accepted',
        'fulfilled' => 'Completed',
        'cancelled' => 'Rejected',
        default => ucfirst($status),
    };
};
?>

<section class="row g-4">
    <div class="col-12">
        <div class="row g-3">
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card stat-card h-100 reveal-card">
                    <div class="card-body">
                        <p class="text-muted small text-uppercase mb-2">Open Orders</p>
                        <p class="display-6 fw-bold mb-0">
                            <?= e((string) (((int) ($summary['pending_orders'] ?? 0)) + ((int) ($summary['submitted_orders'] ?? 0)))); ?>
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card stat-card h-100 reveal-card">
                    <div class="card-body">
                        <p class="text-muted small text-uppercase mb-2">Pending</p>
                        <p class="display-6 fw-bold mb-0"><?= e((string) ((int) ($summary['pending_orders'] ?? 0))); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card stat-card h-100 reveal-card">
                    <div class="card-body">
                        <p class="text-muted small text-uppercase mb-2">Completed</p>
                        <p class="display-6 fw-bold mb-0"><?= e((string) ((int) ($summary['fulfilled_orders'] ?? 0))); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card stat-card h-100 reveal-card">
                    <div class="card-body">
                        <p class="text-muted small text-uppercase mb-2">Rejected</p>
                        <p class="display-6 fw-bold mb-0"><?= e((string) ((int) ($summary['cancelled_orders'] ?? 0))); ?></p>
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
                        <h1 class="h4 fw-bold mb-1">Orders</h1>
                        <p class="text-muted mb-0">Accept to load in checkout, or reject if invalid.</p>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($statusTabs as $tabValue => $tabLabel): ?>
                        <?php
                        $isActiveTab = $statusFilter === $tabValue;
                        $tabQuery = ['status' => $tabValue];
                        if ($selectedQrOrderId > 0) {
                            $tabQuery['order'] = $selectedQrOrderId;
                        }
                        $tabUrl = url('staff/orders?' . http_build_query($tabQuery));
                        ?>
                        <a href="<?= e($tabUrl); ?>" class="btn btn-sm <?= $isActiveTab ? 'btn-primary' : 'btn-outline-light'; ?>">
                            <?= e($tabLabel); ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Table</th>
                                <th class="text-end">Items</th>
                                <th class="text-end">Total</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($orders === []): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No orders found for this filter.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($orders as $order): ?>
                                    <?php
                                    $qrOrderId = (int) ($order['qr_order_id'] ?? 0);
                                    $isSelected = $qrOrderId === $selectedQrOrderId;
                                    $status = strtolower((string) ($order['status'] ?? 'pending'));
                                    ?>
                                    <tr class="<?= $isSelected ? 'table-active' : ''; ?>">
                                        <td>
                                            <div class="fw-semibold"><?= e((string) ($order['order_code'] ?? ('Order #' . $qrOrderId))); ?></div>
                                            <div class="small text-muted"><?= e((string) ($order['customer_name'] ?? 'Walk-in Customer')); ?></div>
                                        </td>
                                        <td><?= e((string) ($order['table_label'] ?? 'Walk-in')); ?></td>
                                        <td class="text-end"><?= e((string) ((int) ($order['items_count'] ?? 0))); ?></td>
                                        <td class="text-end">PHP <?= e(number_format((float) ($order['total_amount'] ?? 0), 2)); ?></td>
                                        <td>
                                            <span class="badge <?= e($statusClass($status)); ?>"><?= e($statusLabel($status)); ?></span>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                                <?php if ($status === 'pending'): ?>
                                                    <form method="post" action="<?= e(url('staff/orders')); ?>" class="d-inline-flex">
                                                        <?= csrf_field(); ?>
                                                        <input type="hidden" name="action" value="accept">
                                                        <input type="hidden" name="qr_order_id" value="<?= e((string) $qrOrderId); ?>">
                                                        <button type="submit" class="btn btn-sm btn-primary">Accept</button>
                                                    </form>
                                                <?php elseif ($status === 'submitted'): ?>
                                                    <a href="<?= e(url('staff/pos?qr_order_id=' . $qrOrderId)); ?>" class="btn btn-sm btn-primary">Open Checkout</a>
                                                <?php endif; ?>

                                                <?php if ($status === 'pending' || $status === 'submitted'): ?>
                                                    <form method="post" action="<?= e(url('staff/orders')); ?>" class="d-inline-flex" onsubmit="return confirm('Reject this order?');">
                                                        <?= csrf_field(); ?>
                                                        <input type="hidden" name="action" value="reject">
                                                        <input type="hidden" name="qr_order_id" value="<?= e((string) $qrOrderId); ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>
                                                    </form>
                                                <?php endif; ?>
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

    <div class="col-12 col-xxl-5">
        <div class="card border-0 shadow-sm reveal-card">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-3">Order Details</h2>

                <?php if ($selectedOrder === null): ?>
                    <p class="text-muted mb-0">Select an order to view details.</p>
                <?php else: ?>
                    <?php
                    $detailsStatus = strtolower((string) ($selectedOrder['status'] ?? 'pending'));
                    $items = is_array($selectedOrder['items'] ?? null) ? $selectedOrder['items'] : [];
                    $orderCreatedRaw = (string) ($selectedOrder['created_at'] ?? '');
                    $orderCreatedAt = $orderCreatedRaw !== '' && strtotime($orderCreatedRaw) !== false
                        ? date('M d, Y h:i A', strtotime($orderCreatedRaw))
                        : '-';
                    $detailsQrOrderId = (int) ($selectedOrder['qr_order_id'] ?? 0);
                    $detailsCustomerName = trim((string) ($selectedOrder['customer_name'] ?? ''));
                    $detailsCustomerName = $detailsCustomerName !== '' ? $detailsCustomerName : 'Walk-in Customer';
                    ?>

                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                        <div>
                            <p class="small text-muted mb-1">Order Code</p>
                            <p class="fw-semibold mb-0"><?= e((string) ($selectedOrder['order_code'] ?? ('Order #' . $detailsQrOrderId))); ?></p>
                        </div>
                        <div class="text-end">
                            <p class="small text-muted mb-1">Status</p>
                            <p class="mb-0"><span class="badge <?= e($statusClass($detailsStatus)); ?>"><?= e($statusLabel($detailsStatus)); ?></span></p>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                        <div>
                            <p class="small text-muted mb-1">Customer</p>
                            <p class="fw-semibold mb-0"><?= e($detailsCustomerName); ?></p>
                        </div>
                        <div class="text-end">
                            <p class="small text-muted mb-1">Table</p>
                            <p class="fw-semibold mb-0"><?= e((string) ($selectedOrder['table_label'] ?? 'Walk-in')); ?></p>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                        <div>
                            <p class="small text-muted mb-1">Date & Time</p>
                            <p class="fw-semibold mb-0"><?= e($orderCreatedAt); ?></p>
                        </div>
                        <div class="text-end">
                            <p class="small text-muted mb-1">Items / Total</p>
                            <p class="fw-semibold mb-0">
                                <?= e((string) ((int) ($selectedOrder['items_count'] ?? 0))); ?> item(s) / PHP <?= e(number_format((float) ($selectedOrder['total_amount'] ?? 0), 2)); ?>
                            </p>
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
                                <?php if ($items === []): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No order items found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($items as $item): ?>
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
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Total Amount</span>
                            <strong>PHP <?= e(number_format((float) ($selectedOrder['total_amount'] ?? 0), 2)); ?></strong>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <?php if ($detailsStatus === 'pending'): ?>
                            <form method="post" action="<?= e(url('staff/orders')); ?>">
                                <?= csrf_field(); ?>
                                <input type="hidden" name="action" value="accept">
                                <input type="hidden" name="qr_order_id" value="<?= e((string) $detailsQrOrderId); ?>">
                                <button type="submit" class="btn btn-primary">Accept And Open Checkout</button>
                            </form>
                        <?php elseif ($detailsStatus === 'submitted'): ?>
                            <a href="<?= e(url('staff/pos?qr_order_id=' . $detailsQrOrderId)); ?>" class="btn btn-primary">Open Checkout</a>
                        <?php endif; ?>

                        <?php if ($detailsStatus === 'pending' || $detailsStatus === 'submitted'): ?>
                            <form method="post" action="<?= e(url('staff/orders')); ?>" onsubmit="return confirm('Reject this order?');">
                                <?= csrf_field(); ?>
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="qr_order_id" value="<?= e((string) $detailsQrOrderId); ?>">
                                <button type="submit" class="btn btn-outline-danger">Reject Order</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
