<?php
declare(strict_types=1);

namespace App\Repositories;

use RuntimeException;
use Throwable;

final class TransactionRepository extends BaseRepository
{
    private bool $voidTableEnsured = false;
    private bool $ingredientUsageTableEnsured = false;
    private bool $refundTableEnsured = false;
    private bool $salesTableLabelEnsured = false;
    private bool $salesCustomerNameEnsured = false;

    public function branchName(int $branchId): ?string
    {
        return 'Main Branch';
    }

    public function todaySummary(int $branchId): array
    {
        $this->ensureVoidTable();

        $grossStmt = $this->db->prepare(
            'SELECT COUNT(*) AS total_transactions,
                    COALESCE(SUM(total_amount), 0) AS gross_sales
             FROM sales
             WHERE branch_id = :branch_id
               AND DATE(created_at) = CURDATE()'
        );
        $grossStmt->execute(['branch_id' => $branchId]);
        $gross = $grossStmt->fetch();

        $activeStmt = $this->db->prepare(
            'SELECT COUNT(*) AS active_transactions,
                    COALESCE(SUM(s.total_amount), 0) AS net_sales
             FROM sales s
             LEFT JOIN sale_voids sv ON sv.sale_id = s.sale_id
             WHERE s.branch_id = :branch_id
               AND DATE(s.created_at) = CURDATE()
               AND sv.sale_id IS NULL'
        );
        $activeStmt->execute(['branch_id' => $branchId]);
        $active = $activeStmt->fetch();

        return [
            'total_transactions' => (int) ($gross['total_transactions'] ?? 0),
            'active_transactions' => (int) ($active['active_transactions'] ?? 0),
            'voided_transactions' => max(
                0,
                (int) ($gross['total_transactions'] ?? 0) - (int) ($active['active_transactions'] ?? 0)
            ),
            'gross_sales' => (float) ($gross['gross_sales'] ?? 0),
            'net_sales' => (float) ($active['net_sales'] ?? 0),
        ];
    }

    public function todayTransactions(int $branchId, string $search = ''): array
    {
        $this->ensureVoidTable();

        $sql = 'SELECT
                    s.sale_id,
                    s.total_amount,
                    s.cash_received,
                    s.change_amount,
                    s.created_at,
                    COALESCE(u.name, "Deleted User") AS cashier_name,
                    COALESCE(items.total_items, 0) AS total_items,
                    sv.void_id,
                    sv.void_reason,
                    sv.voided_at,
                    vu.name AS voided_by_name
                FROM sales s
                LEFT JOIN users u ON u.user_id = s.user_id
                LEFT JOIN (
                    SELECT sale_id, COALESCE(SUM(quantity), 0) AS total_items
                    FROM sale_items
                    GROUP BY sale_id
                ) items ON items.sale_id = s.sale_id
                LEFT JOIN sale_voids sv ON sv.sale_id = s.sale_id
                LEFT JOIN users vu ON vu.user_id = sv.voided_by
                WHERE s.branch_id = :branch_id
                  AND DATE(s.created_at) = CURDATE()';

        $params = ['branch_id' => $branchId];
        $term = trim($search);

        if ($term !== '') {
            $sql .= ' AND (
                        CAST(s.sale_id AS CHAR) LIKE :search
                        OR u.name LIKE :search
                        OR EXISTS (
                            SELECT 1
                            FROM sale_items sx
                            INNER JOIN products px ON px.product_id = sx.product_id
                            WHERE sx.sale_id = s.sale_id
                              AND px.product_name LIKE :search
                        )
                    )';
            $params['search'] = '%' . $term . '%';
        }

        $sql .= ' ORDER BY s.created_at DESC, s.sale_id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function receiptById(int $branchId, int $saleId): ?array
    {
        $this->ensureVoidTable();
        $this->ensureRefundTable();
        $this->ensureSalesTableLabelColumn();
        $this->ensureSalesCustomerNameColumn();

        $saleStmt = $this->db->prepare(
            'SELECT
                s.sale_id,
                s.branch_id,
                s.user_id,
                s.total_amount,
                s.cash_received,
                s.change_amount,
                 s.table_label,
                 s.customer_name,
                s.created_at,
                 COALESCE(u.name, "Deleted User") AS cashier_name,
                sv.void_id,
                sv.void_reason,
                sv.voided_at,
                vu.name AS voided_by_name
             FROM sales s
                 LEFT JOIN users u ON u.user_id = s.user_id
             LEFT JOIN sale_voids sv ON sv.sale_id = s.sale_id
             LEFT JOIN users vu ON vu.user_id = sv.voided_by
             WHERE s.branch_id = :branch_id AND s.sale_id = :sale_id
             LIMIT 1'
        );
        $saleStmt->execute([
            'branch_id' => $branchId,
            'sale_id' => $saleId,
        ]);

        $receipt = $saleStmt->fetch();
        if (!is_array($receipt)) {
            return null;
        }

        $itemsStmt = $this->db->prepare(
            'SELECT
                si.sale_item_id,
                si.product_id,
                GREATEST(0, si.quantity - COALESCE(refunds.refunded_quantity, 0)) AS quantity,
                si.price,
                GREATEST(0, (si.quantity - COALESCE(refunds.refunded_quantity, 0)) * si.price) AS line_total,
                p.product_name
             FROM sale_items si
             INNER JOIN products p ON p.product_id = si.product_id
             LEFT JOIN (
                SELECT
                    sale_item_id,
                    COALESCE(SUM(refunded_quantity), 0) AS refunded_quantity
                FROM sale_item_refunds
                WHERE sale_id = :sale_id_ref
                  AND branch_id = :branch_id_ref
                GROUP BY sale_item_id
             ) refunds ON refunds.sale_item_id = si.sale_item_id
             WHERE si.sale_id = :sale_id_main
               AND si.branch_id = :branch_id_main
               AND (si.quantity - COALESCE(refunds.refunded_quantity, 0)) > 0.00001
             ORDER BY si.sale_item_id ASC'
        );
        $itemsStmt->execute([
            'sale_id_ref' => $saleId,
            'branch_id_ref' => $branchId,
            'sale_id_main' => $saleId,
            'branch_id_main' => $branchId,
        ]);

        $receipt['items'] = $itemsStmt->fetchAll();
        return $receipt;
    }

    public function refundSaleItem(
        int $branchId,
        int $saleId,
        int $saleItemId,
        float $refundQuantity,
        int $approvedBy,
        int $refundedBy,
        string $reason
    ): array {
        $this->ensureVoidTable();
        $this->ensureIngredientUsageTable();
        $this->ensureRefundTable();

        $reason = trim($reason);
        if ($reason === '') {
            throw new RuntimeException('Refund reason is required.');
        }

        $normalizedRefundQty = round($refundQuantity, 2);
        if ($normalizedRefundQty <= 0) {
            throw new RuntimeException('Refund quantity must be greater than zero.');
        }

        $this->db->beginTransaction();

        try {
            $lineStmt = $this->db->prepare(
                'SELECT
                    s.sale_id,
                    s.total_amount,
                    s.cash_received,
                    sv.void_id,
                    si.sale_item_id,
                    si.product_id,
                    si.quantity,
                                        si.price,
                                        COALESCE((
                                                SELECT SUM(sir.refunded_quantity)
                                                FROM sale_item_refunds sir
                                                WHERE sir.sale_id = s.sale_id
                                                    AND sir.sale_item_id = si.sale_item_id
                                                    AND sir.branch_id = s.branch_id
                                        ), 0) AS refunded_quantity
                 FROM sales s
                 INNER JOIN sale_items si
                    ON si.sale_id = s.sale_id
                   AND si.branch_id = s.branch_id
                 LEFT JOIN sale_voids sv ON sv.sale_id = s.sale_id
                                 WHERE s.branch_id = :branch_id_main
                                     AND s.sale_id = :sale_id_main
                                     AND si.sale_item_id = :sale_item_id_main
                 LIMIT 1
                 FOR UPDATE'
            );
            $lineStmt->execute([
                                'branch_id_main' => $branchId,
                                'sale_id_main' => $saleId,
                                'sale_item_id_main' => $saleItemId,
            ]);

            $saleLine = $lineStmt->fetch();
            if (!is_array($saleLine)) {
                throw new RuntimeException('Refund item was not found for this transaction.');
            }

            if (($saleLine['void_id'] ?? null) !== null) {
                throw new RuntimeException('Cannot refund an already voided transaction.');
            }

            $soldQty = (float) ($saleLine['quantity'] ?? 0);
            $alreadyRefundedQty = (float) ($saleLine['refunded_quantity'] ?? 0);
            $availableQty = round(max(0, $soldQty - $alreadyRefundedQty), 2);
            if ($availableQty <= 0) {
                throw new RuntimeException('This item has no refundable quantity left.');
            }

            if (($normalizedRefundQty - $availableQty) > 0.00001) {
                throw new RuntimeException('Refund quantity exceeds sold quantity for this item.');
            }

            $productId = (int) ($saleLine['product_id'] ?? 0);
            $unitPrice = (float) ($saleLine['price'] ?? 0);
            $refundAmount = round($unitPrice * $normalizedRefundQty, 2);

            if ($this->tableExists('product_ingredient_requirements') && $this->tableExists('ingredient_items')) {
                $restoreIngredientStmt = $this->db->prepare(
                    'UPDATE ingredient_items ii
                     INNER JOIN product_ingredient_requirements pir
                        ON pir.ingredient_id = ii.ingredient_id
                       AND pir.branch_id = ii.branch_id
                     SET ii.stock = ii.stock + (pir.quantity_per_unit * :restored_quantity_factor),
                         ii.updated_at = NOW()
                     WHERE pir.branch_id = :branch_id
                       AND pir.product_id = :product_id'
                );
                $restoreIngredientStmt->execute([
                    'restored_quantity_factor' => $normalizedRefundQty,
                    'branch_id' => $branchId,
                    'product_id' => $productId,
                ]);
            }

            $currentSaleTotal = (float) ($saleLine['total_amount'] ?? 0);
            $cashReceived = (float) ($saleLine['cash_received'] ?? 0);

            $updatedSaleTotal = round(max(0, $currentSaleTotal - $refundAmount), 2);
            $updatedChangeAmount = round(max(0, $cashReceived - $updatedSaleTotal), 2);

            $updateSaleStmt = $this->db->prepare(
                'UPDATE sales
                 SET total_amount = :updated_total_amount,
                     change_amount = :updated_change_amount
                 WHERE sale_id = :sale_id
                   AND branch_id = :branch_id'
            );
            $updateSaleStmt->execute([
                'updated_total_amount' => $updatedSaleTotal,
                'updated_change_amount' => $updatedChangeAmount,
                'sale_id' => $saleId,
                'branch_id' => $branchId,
            ]);

            $insertRefundStmt = $this->db->prepare(
                'INSERT INTO sale_item_refunds
                    (sale_id, sale_item_id, branch_id, product_id, refunded_quantity, refunded_amount, reason, approved_by, refunded_by, created_at)
                 VALUES
                    (:sale_id, :sale_item_id, :branch_id, :product_id, :refunded_quantity, :refunded_amount, :reason, :approved_by, :refunded_by, NOW())'
            );
            $insertRefundStmt->execute([
                'sale_id' => $saleId,
                'sale_item_id' => $saleItemId,
                'branch_id' => $branchId,
                'product_id' => $productId,
                'refunded_quantity' => $normalizedRefundQty,
                'refunded_amount' => $refundAmount,
                'reason' => $reason,
                'approved_by' => $approvedBy > 0 ? $approvedBy : null,
                'refunded_by' => $refundedBy > 0 ? $refundedBy : null,
            ]);

            $this->db->commit();

            return [
                'sale_id' => $saleId,
                'sale_item_id' => $saleItemId,
                'refunded_quantity' => $normalizedRefundQty,
                'refunded_amount' => $refundAmount,
                'updated_total_amount' => $updatedSaleTotal,
                'updated_change_amount' => $updatedChangeAmount,
            ];
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function voidSale(int $branchId, int $saleId, int $voidedBy, string $reason): void
    {
        $this->ensureVoidTable();
        $this->ensureIngredientUsageTable();
        $this->ensureRefundTable();

        $reason = trim($reason);
        if ($reason === '') {
            throw new RuntimeException('Void reason is required.');
        }

        $this->db->beginTransaction();

        try {
            $checkStmt = $this->db->prepare(
                'SELECT s.sale_id, sv.void_id
                 FROM sales s
                 LEFT JOIN sale_voids sv ON sv.sale_id = s.sale_id
                 WHERE s.branch_id = :branch_id AND s.sale_id = :sale_id
                 LIMIT 1
                 FOR UPDATE'
            );
            $checkStmt->execute([
                'branch_id' => $branchId,
                'sale_id' => $saleId,
            ]);

            $sale = $checkStmt->fetch();
            if (!is_array($sale)) {
                throw new RuntimeException('Transaction not found for this branch.');
            }

            if (($sale['void_id'] ?? null) !== null) {
                throw new RuntimeException('Transaction is already voided.');
            }

            $refundCountStmt = $this->db->prepare(
                'SELECT COUNT(*)
                 FROM sale_item_refunds
                 WHERE sale_id = :sale_id
                   AND branch_id = :branch_id
                 LIMIT 1'
            );
            $refundCountStmt->execute([
                'sale_id' => $saleId,
                'branch_id' => $branchId,
            ]);

            if ((int) $refundCountStmt->fetchColumn() > 0) {
                throw new RuntimeException('This transaction already has item refunds and can no longer be voided.');
            }

            $insertStmt = $this->db->prepare(
                'INSERT INTO sale_voids (sale_id, branch_id, void_reason, voided_by, voided_at, created_at)
                 VALUES (:sale_id, :branch_id, :void_reason, :voided_by, NOW(), NOW())'
            );
            $insertStmt->execute([
                'sale_id' => $saleId,
                'branch_id' => $branchId,
                'void_reason' => $reason,
                'voided_by' => $voidedBy,
            ]);

            if ($this->tableExists('sale_ingredient_items') && $this->tableExists('ingredient_items')) {
                $restoreIngredientsStmt = $this->db->prepare(
                    'UPDATE ingredient_items ii
                     INNER JOIN sale_ingredient_items sii
                        ON sii.ingredient_id = ii.ingredient_id
                       AND sii.branch_id = ii.branch_id
                     SET ii.stock = ii.stock + sii.quantity_used,
                         ii.updated_at = NOW()
                     WHERE sii.sale_id = :sale_id
                       AND ii.branch_id = :branch_id'
                );
                $restoreIngredientsStmt->execute([
                    'sale_id' => $saleId,
                    'branch_id' => $branchId,
                ]);
            }

            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function createSale(
        int $branchId,
        int $userId,
        array $items,
        float $cashReceived,
        float $discountPercent = 0,
        float $taxRate = 0,
        ?string $tableLabel = null,
        ?string $customerName = null
    ): array {
        $this->ensureVoidTable();
        $this->ensureIngredientUsageTable();
        $this->ensureSalesTableLabelColumn();
        $this->ensureSalesCustomerNameColumn();

        $safeTableLabel = trim((string) ($tableLabel ?? ''));
        if ($safeTableLabel !== '') {
            $safeTableLabel = substr($safeTableLabel, 0, 80);
        }

        $safeCustomerName = trim((string) ($customerName ?? ''));
        if ($safeCustomerName !== '') {
            $safeCustomerName = substr($safeCustomerName, 0, 120);
        }

        $normalizedItems = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $productId = (int) ($item['product_id'] ?? 0);
            $qty = (float) ($item['quantity'] ?? 0);
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }

            if (array_key_exists($productId, $normalizedItems)) {
                $normalizedItems[$productId]['quantity'] += $qty;
            } else {
                $normalizedItems[$productId] = [
                    'product_id' => $productId,
                    'quantity' => $qty,
                ];
            }
        }

        if ($normalizedItems === []) {
            throw new RuntimeException('Cart is empty.');
        }

        $productIds = array_keys($normalizedItems);
        $placeholders = implode(', ', array_fill(0, count($productIds), '?'));

        $safeDiscountPercent = max(0.0, min(100.0, $discountPercent));
        $safeTaxRate = max(0.0, $taxRate);

        $this->db->beginTransaction();

        try {
            $params = array_merge([$branchId], $productIds);
            $productStmt = $this->db->prepare(
                'SELECT
                    p.product_id,
                    p.product_name,
                    COALESCE(bi.selling_price, 0) AS selling_price
                 FROM products p
                 INNER JOIN branch_inventory bi
                    ON bi.product_id = p.product_id
                   AND bi.branch_id = p.branch_id
                 WHERE p.branch_id = ?
                   AND p.product_id IN (' . $placeholders . ')
                 FOR UPDATE'
            );
            $productStmt->execute($params);
            $productRows = $productStmt->fetchAll();

            $productMap = [];
            foreach ($productRows as $row) {
                $productMap[(int) ($row['product_id'] ?? 0)] = $row;
            }

            $subtotal = 0.0;
            $lineItems = [];

            foreach ($normalizedItems as $productId => $line) {
                if (!array_key_exists($productId, $productMap)) {
                    throw new RuntimeException('One of the products was not found for this branch.');
                }

                $productRow = $productMap[$productId];
                $qty = (float) ($line['quantity'] ?? 0);

                $price = (float) ($productRow['selling_price'] ?? 0);
                $lineTotal = $price * $qty;
                $subtotal += $lineTotal;

                $lineItems[] = [
                    'product_id' => $productId,
                    'quantity' => $qty,
                    'price' => $price,
                    'line_total' => $lineTotal,
                ];
            }

            $ingredientUsage = [];

            if (!$this->tableExists('product_ingredient_requirements') || !$this->tableExists('ingredient_items')) {
                throw new RuntimeException('Ingredient recipes are unavailable. Please contact an admin.');
            }

            $recipeStmt = $this->db->prepare(
                'SELECT
                    pir.product_id,
                    pir.ingredient_id,
                    pir.quantity_per_unit,
                    ii.ingredient_name,
                    ii.stock AS ingredient_stock
                 FROM product_ingredient_requirements pir
                 INNER JOIN ingredient_items ii
                    ON ii.ingredient_id = pir.ingredient_id
                   AND ii.branch_id = pir.branch_id
                 WHERE pir.branch_id = ?
                   AND pir.product_id IN (' . $placeholders . ')
                   AND pir.quantity_per_unit > 0
                 FOR UPDATE'
            );
            $recipeStmt->execute($params);
            $recipeRows = $recipeStmt->fetchAll();

            $ingredientStockMap = [];
            $hasRecipeByProduct = [];

            foreach ($normalizedItems as $productId => $_line) {
                $hasRecipeByProduct[$productId] = false;
            }

            foreach ($recipeRows as $recipeRow) {
                $productId = (int) ($recipeRow['product_id'] ?? 0);
                $ingredientId = (int) ($recipeRow['ingredient_id'] ?? 0);
                $quantityPerUnit = (float) ($recipeRow['quantity_per_unit'] ?? 0);
                $ingredientStock = (float) ($recipeRow['ingredient_stock'] ?? 0);
                $soldQty = (float) ($normalizedItems[$productId]['quantity'] ?? 0);

                if ($productId <= 0 || $ingredientId <= 0 || $quantityPerUnit <= 0 || $soldQty <= 0) {
                    continue;
                }

                if (!array_key_exists($productId, $hasRecipeByProduct)) {
                    continue;
                }

                $hasRecipeByProduct[$productId] = true;

                $ingredientStockMap[$ingredientId] = [
                    'stock' => $ingredientStock,
                    'name' => (string) ($recipeRow['ingredient_name'] ?? ('Ingredient #' . $ingredientId)),
                ];

                if (!array_key_exists($ingredientId, $ingredientUsage)) {
                    $ingredientUsage[$ingredientId] = 0.0;
                }

                $ingredientUsage[$ingredientId] += ($quantityPerUnit * $soldQty);
            }

            foreach ($hasRecipeByProduct as $productId => $hasRecipe) {
                if ($hasRecipe) {
                    continue;
                }

                $productName = (string) ($productMap[$productId]['product_name'] ?? ('Product #' . $productId));
                throw new RuntimeException($productName . ' has no ingredient recipe assigned yet.');
            }

            foreach ($ingredientUsage as $ingredientId => $requiredQty) {
                $stockInfo = $ingredientStockMap[$ingredientId] ?? null;
                $availableQty = is_array($stockInfo) ? (float) ($stockInfo['stock'] ?? 0) : 0;

                if ($requiredQty > $availableQty) {
                    $ingredientName = is_array($stockInfo)
                        ? (string) ($stockInfo['name'] ?? ('Ingredient #' . $ingredientId))
                        : ('Ingredient #' . $ingredientId);
                    throw new RuntimeException('Not enough ingredient stock for ' . $ingredientName . '.');
                }
            }

            $deductIngredientStmt = $this->db->prepare(
                'UPDATE ingredient_items
                 SET stock = stock - :deduct_quantity,
                     updated_at = NOW()
                 WHERE branch_id = :branch_id
                   AND ingredient_id = :ingredient_id
                   AND stock >= :min_required_stock'
            );

            foreach ($ingredientUsage as $ingredientId => $requiredQty) {
                $deductIngredientStmt->execute([
                    'deduct_quantity' => $requiredQty,
                    'min_required_stock' => $requiredQty,
                    'branch_id' => $branchId,
                    'ingredient_id' => $ingredientId,
                ]);

                if ($deductIngredientStmt->rowCount() === 0) {
                    throw new RuntimeException('Unable to deduct ingredient stock. Please retry.');
                }
            }

            $discountAmount = $subtotal * ($safeDiscountPercent / 100);
            $discountedSubtotal = max(0.0, $subtotal - $discountAmount);
            $taxAmount = $discountedSubtotal * $safeTaxRate;
            $totalAmount = $discountedSubtotal + $taxAmount;

            if ($cashReceived < $totalAmount) {
                throw new RuntimeException('Cash received is less than total amount.');
            }

            $changeAmount = $cashReceived - $totalAmount;

            $saleStmt = $this->db->prepare(
                'INSERT INTO sales
                    (branch_id, user_id, total_amount, cash_received, change_amount, table_label, customer_name, created_at)
                 VALUES
                    (:branch_id, :user_id, :total_amount, :cash_received, :change_amount, :table_label, :customer_name, NOW())'
            );
            $saleStmt->execute([
                'branch_id' => $branchId,
                'user_id' => $userId,
                'total_amount' => $totalAmount,
                'cash_received' => $cashReceived,
                'change_amount' => $changeAmount,
                'table_label' => $safeTableLabel !== '' ? $safeTableLabel : null,
                'customer_name' => $safeCustomerName !== '' ? $safeCustomerName : null,
            ]);

            $saleId = (int) $this->db->lastInsertId();

            $saleItemStmt = $this->db->prepare(
                'INSERT INTO sale_items
                    (sale_id, branch_id, product_id, quantity, price, line_total, created_at)
                 VALUES
                    (:sale_id, :branch_id, :product_id, :quantity, :price, :line_total, NOW())'
            );

            foreach ($lineItems as $lineItem) {
                $saleItemStmt->execute([
                    'sale_id' => $saleId,
                    'branch_id' => $branchId,
                    'product_id' => (int) $lineItem['product_id'],
                    'quantity' => (float) $lineItem['quantity'],
                    'price' => (float) $lineItem['price'],
                    'line_total' => (float) $lineItem['line_total'],
                ]);
            }

            if ($ingredientUsage !== [] && $this->tableExists('sale_ingredient_items')) {
                $ingredientUsageStmt = $this->db->prepare(
                    'INSERT INTO sale_ingredient_items
                        (sale_id, branch_id, ingredient_id, quantity_used, created_at)
                     VALUES
                        (:sale_id, :branch_id, :ingredient_id, :quantity_used, NOW())'
                );

                foreach ($ingredientUsage as $ingredientId => $requiredQty) {
                    $ingredientUsageStmt->execute([
                        'sale_id' => $saleId,
                        'branch_id' => $branchId,
                        'ingredient_id' => $ingredientId,
                        'quantity_used' => $requiredQty,
                    ]);
                }
            }

            $this->db->commit();

            return [
                'sale_id' => $saleId,
                'table_label' => $safeTableLabel,
                'customer_name' => $safeCustomerName,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'cash_received' => $cashReceived,
                'change_amount' => $changeAmount,
            ];
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    private function ensureSalesTableLabelColumn(): void
    {
        if ($this->salesTableLabelEnsured) {
            return;
        }

        if (!$this->columnExists('sales', 'table_label')) {
            $this->db->exec(
                'ALTER TABLE sales
                 ADD COLUMN table_label VARCHAR(80) NULL AFTER change_amount'
            );
        }

        $this->salesTableLabelEnsured = true;
    }

    private function ensureSalesCustomerNameColumn(): void
    {
        if ($this->salesCustomerNameEnsured) {
            return;
        }

        if (!$this->columnExists('sales', 'customer_name')) {
            $this->db->exec(
                'ALTER TABLE sales
                 ADD COLUMN customer_name VARCHAR(120) NULL AFTER table_label'
            );
        }

        $this->salesCustomerNameEnsured = true;
    }

    private function ensureVoidTable(): void
    {
        if ($this->voidTableEnsured) {
            return;
        }

        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS sale_voids (
                void_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                sale_id BIGINT UNSIGNED NOT NULL,
                branch_id INT UNSIGNED NOT NULL,
                void_reason VARCHAR(255) NOT NULL,
                voided_by INT UNSIGNED NULL,
                voided_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uk_sale_voids_sale (sale_id),
                KEY idx_sale_voids_branch_date (branch_id, voided_at),
                KEY idx_sale_voids_voided_by (voided_by),
                CONSTRAINT fk_sale_voids_sale
                    FOREIGN KEY (sale_id) REFERENCES sales(sale_id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_sale_voids_voided_by
                    FOREIGN KEY (voided_by) REFERENCES users(user_id)
                    ON UPDATE CASCADE ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        $this->voidTableEnsured = true;
    }

    private function ensureIngredientUsageTable(): void
    {
        if ($this->ingredientUsageTableEnsured) {
            return;
        }

        if (!$this->tableExists('ingredient_items')) {
            $this->db->exec(
                'CREATE TABLE ingredient_items (
                    ingredient_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    branch_id INT UNSIGNED NOT NULL,
                    ingredient_name VARCHAR(120) NOT NULL,
                    unit VARCHAR(30) NOT NULL DEFAULT "pc",
                    stock DECIMAL(12,3) NOT NULL DEFAULT 0.000,
                    is_active TINYINT(1) NOT NULL DEFAULT 1,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY uk_ingredients_branch_name (branch_id, ingredient_name),
                    KEY idx_ingredients_branch_active (branch_id, is_active),
                    CONSTRAINT chk_ingredients_stock CHECK (stock >= 0)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );
        }

        if (!$this->tableExists('product_ingredient_requirements')) {
            $this->db->exec(
                'CREATE TABLE product_ingredient_requirements (
                    requirement_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    branch_id INT UNSIGNED NOT NULL,
                    product_id BIGINT UNSIGNED NOT NULL,
                    ingredient_id INT UNSIGNED NOT NULL,
                    quantity_per_unit DECIMAL(12,3) NOT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY uk_recipe_branch_product_ingredient (branch_id, product_id, ingredient_id),
                    KEY idx_recipe_branch_product (branch_id, product_id),
                    KEY idx_recipe_branch_ingredient (branch_id, ingredient_id),
                    CONSTRAINT fk_recipe_product
                        FOREIGN KEY (product_id) REFERENCES products(product_id)
                        ON UPDATE CASCADE ON DELETE CASCADE,
                    CONSTRAINT fk_recipe_ingredient
                        FOREIGN KEY (ingredient_id) REFERENCES ingredient_items(ingredient_id)
                        ON UPDATE CASCADE ON DELETE CASCADE,
                    CONSTRAINT chk_recipe_qty CHECK (quantity_per_unit > 0)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );
        }

        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS sale_ingredient_items (
                sale_ingredient_item_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                sale_id BIGINT UNSIGNED NOT NULL,
                branch_id INT UNSIGNED NOT NULL,
                ingredient_id INT UNSIGNED NOT NULL,
                quantity_used DECIMAL(12,3) NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_sale_ingredient_sale (sale_id),
                KEY idx_sale_ingredient_branch (branch_id),
                KEY idx_sale_ingredient_ingredient (ingredient_id),
                CONSTRAINT fk_sale_ingredient_sale
                    FOREIGN KEY (sale_id) REFERENCES sales(sale_id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_sale_ingredient_ingredient
                    FOREIGN KEY (ingredient_id) REFERENCES ingredient_items(ingredient_id)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT chk_sale_ingredient_qty CHECK (quantity_used > 0)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        $this->ingredientUsageTableEnsured = true;
    }

    private function ensureRefundTable(): void
    {
        if ($this->refundTableEnsured) {
            return;
        }

        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS sale_item_refunds (
                refund_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                sale_id BIGINT UNSIGNED NOT NULL,
                sale_item_id BIGINT UNSIGNED NOT NULL,
                branch_id INT UNSIGNED NOT NULL,
                product_id BIGINT UNSIGNED NOT NULL,
                refunded_quantity DECIMAL(12,2) NOT NULL,
                refunded_amount DECIMAL(12,2) NOT NULL,
                reason VARCHAR(255) NOT NULL,
                approved_by INT UNSIGNED NULL,
                refunded_by INT UNSIGNED NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_sale_item_refunds_sale_item (sale_id, sale_item_id),
                KEY idx_sale_item_refunds_branch_date (branch_id, created_at),
                KEY idx_sale_item_refunds_product (product_id),
                CONSTRAINT fk_sale_item_refunds_sale
                    FOREIGN KEY (sale_id) REFERENCES sales(sale_id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_sale_item_refunds_sale_item
                    FOREIGN KEY (sale_item_id) REFERENCES sale_items(sale_item_id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_sale_item_refunds_product
                    FOREIGN KEY (product_id) REFERENCES products(product_id)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_sale_item_refunds_approved_by
                    FOREIGN KEY (approved_by) REFERENCES users(user_id)
                    ON UPDATE CASCADE ON DELETE SET NULL,
                CONSTRAINT fk_sale_item_refunds_refunded_by
                    FOREIGN KEY (refunded_by) REFERENCES users(user_id)
                    ON UPDATE CASCADE ON DELETE SET NULL,
                CONSTRAINT chk_sale_item_refunds_values CHECK (
                    refunded_quantity > 0 AND refunded_amount >= 0
                )
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        $this->refundTableEnsured = true;
    }
}
