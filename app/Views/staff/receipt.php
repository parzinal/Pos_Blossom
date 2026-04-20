<?php
declare(strict_types=1);

$receipt = is_array($receipt ?? null) ? $receipt : [];
$items = is_array($receipt['items'] ?? null) ? $receipt['items'] : [];
$branchName = (string) ($branchName ?? 'Branch');
$autoPrint = (bool) ($autoPrint ?? false);

$saleId = (int) ($receipt['sale_id'] ?? 0);
$cashier = (string) ($receipt['cashier_name'] ?? '-');
$customerName = trim((string) ($receipt['customer_name'] ?? ''));
$customerName = $customerName !== '' ? $customerName : 'Walk-in Customer';
$tableLabel = trim((string) ($receipt['table_label'] ?? ''));
$tableLabel = $tableLabel !== '' ? $tableLabel : 'Walk-in';
$createdAtRaw = (string) ($receipt['created_at'] ?? '');
$createdAt = $createdAtRaw !== '' && strtotime($createdAtRaw) !== false
    ? date('M d, Y h:i A', strtotime($createdAtRaw))
    : '-';
$isVoided = ($receipt['void_id'] ?? null) !== null;
$receiptBrand = 'Big Blossom Pos';
$receiptSubtitle = 'Big Blossom Restaurant';
?>

<main style="max-width: 58mm; margin: 0 auto;">
    <article style="background: #ffffff; border: 1px dashed #aab3c7; border-radius: 10px; padding: 16px;">
        <header style="text-align: center; border-bottom: 1px dashed #aab3c7; padding-bottom: 10px; margin-bottom: 10px;">
            <h1 style="margin: 0; font-size: 17px;"><?= e($receiptBrand); ?></h1>
            <div style="margin-top: 4px; font-size: 11px;"><?= e($receiptSubtitle); ?></div>
        </header>

        <section style="font-size: 11px; margin-bottom: 10px;">
            <div style="display: flex; justify-content: space-between;"><span>Receipt #</span><strong>#<?= e((string) $saleId); ?></strong></div>
            <div style="display: flex; justify-content: space-between;"><span>Date</span><strong><?= e($createdAt); ?></strong></div>
            <div style="display: flex; justify-content: space-between;"><span>Cashier</span><strong><?= e($cashier); ?></strong></div>
            <div style="display: flex; justify-content: space-between;"><span>Table</span><strong><?= e($tableLabel); ?></strong></div>
            <div style="display: flex; justify-content: space-between;"><span>Customer</span><strong><?= e($customerName); ?></strong></div>
            <div style="display: flex; justify-content: space-between;"><span>Status</span><strong><?= $isVoided ? 'Voided' : 'Paid'; ?></strong></div>
        </section>

        <section style="border-top: 1px dashed #aab3c7; border-bottom: 1px dashed #aab3c7; padding: 10px 0; margin-bottom: 10px;">
            <table style="width: 100%; border-collapse: collapse; font-size: 10px;">
                <thead>
                    <tr>
                        <th style="text-align: left; padding-bottom: 6px;">Item</th>
                        <th style="text-align: right; padding-bottom: 6px;">Qty</th>
                        <th style="text-align: right; padding-bottom: 6px;">Price</th>
                        <th style="text-align: right; padding-bottom: 6px;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($items === []): ?>
                        <tr>
                            <td colspan="4" style="padding: 8px 0; text-align: center;">No items found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td style="padding: 3px 0;"><?= e((string) ($item['product_name'] ?? '-')); ?></td>
                                <td style="padding: 4px 0; text-align: right;"><?= e(number_format((float) ($item['quantity'] ?? 0), 2)); ?></td>
                                <td style="padding: 4px 0; text-align: right;">PHP <?= e(number_format((float) ($item['price'] ?? 0), 2)); ?></td>
                                <td style="padding: 4px 0; text-align: right;">PHP <?= e(number_format((float) ($item['line_total'] ?? 0), 2)); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <section style="font-size: 11px; margin-bottom: 10px;">
            <div style="display: flex; justify-content: space-between;"><span>Total Amount</span><strong>PHP <?= e(number_format((float) ($receipt['total_amount'] ?? 0), 2)); ?></strong></div>
            <div style="display: flex; justify-content: space-between;"><span>Cash Received</span><strong>PHP <?= e(number_format((float) ($receipt['cash_received'] ?? 0), 2)); ?></strong></div>
            <div style="display: flex; justify-content: space-between;"><span>Change</span><strong>PHP <?= e(number_format((float) ($receipt['change_amount'] ?? 0), 2)); ?></strong></div>
        </section>

        <?php if ($isVoided): ?>
            <section style="font-size: 11px; border-top: 1px dashed #aab3c7; padding-top: 8px; margin-bottom: 10px;">
                <div><strong>Void Reason:</strong> <?= e((string) ($receipt['void_reason'] ?? '-')); ?></div>
                <div><strong>Voided By:</strong> <?= e((string) ($receipt['voided_by_name'] ?? '-')); ?></div>
                <div><strong>Voided At:</strong> <?= e((string) ($receipt['voided_at'] ?? '-')); ?></div>
            </section>
        <?php endif; ?>

        <footer style="text-align: center; border-top: 1px dashed #aab3c7; padding-top: 8px; font-size: 11px;">
            Thank you for your purchase.
        </footer>
    </article>
</main>

<?php if ($autoPrint): ?>
    <script>
        window.addEventListener('load', function () {
            window.print();

            window.setTimeout(function () {
                window.close(); 
            }, 2000);
        });

        window.addEventListener('afterprint', function () {
            window.close();
        });
    </script>
<?php endif; ?>
