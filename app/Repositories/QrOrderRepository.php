<?php
declare(strict_types=1);

namespace App\Repositories;

use RuntimeException;
use Throwable;

final class QrOrderRepository extends BaseRepository
{
    private bool $schemaEnsured = false;

    public function branchName(int $branchId): ?string
    {
        return 'Main Branch';
    }

    public function createOrder(
        int $branchId,
        array $items,
        ?string $customerName = null,
        ?string $tableLabel = null
    ): array {
        $this->ensureSchema();

        $normalizedItems = $this->normalizeItems($items);
        if ($normalizedItems === []) {
            throw new RuntimeException('Cart is empty. Please add at least one product.');
        }

        $productIds = array_keys($normalizedItems);
        $placeholders = implode(', ', array_fill(0, count($productIds), '?'));

        $this->db->beginTransaction();

        try {
            $productStmt = $this->db->prepare(
                'SELECT
                    p.product_id,
                    p.product_name,
                    p.is_active,
                    COALESCE(bi.selling_price, 0) AS selling_price
                 FROM products p
                 LEFT JOIN branch_inventory bi
                    ON bi.product_id = p.product_id
                   AND bi.branch_id = p.branch_id
                 WHERE p.branch_id = ?
                   AND p.product_id IN (' . $placeholders . ')
                 FOR UPDATE'
            );
            $productStmt->execute(array_merge([$branchId], $productIds));
            $productRows = $productStmt->fetchAll();

            $productMap = [];
            foreach ($productRows as $row) {
                $productId = (int) ($row['product_id'] ?? 0);
                if ($productId <= 0) {
                    continue;
                }

                $productMap[$productId] = $row;
            }

            $lineItems = [];
            $totalAmount = 0.0;
            $itemsCount = 0;

            foreach ($normalizedItems as $productId => $item) {
                $product = $productMap[$productId] ?? null;
                if (!is_array($product)) {
                    throw new RuntimeException('One of the selected products is unavailable in this branch.');
                }

                if ((int) ($product['is_active'] ?? 0) !== 1) {
                    $productName = (string) ($product['product_name'] ?? ('Product #' . $productId));
                    throw new RuntimeException($productName . ' is currently inactive.');
                }

                $quantity = (float) ($item['quantity'] ?? 0);
                $price = round((float) ($product['selling_price'] ?? 0), 2);
                $lineTotal = round($quantity * $price, 2);
                $totalAmount += $lineTotal;
                $itemsCount++;

                $lineItems[] = [
                    'product_id' => $productId,
                    'product_name' => (string) ($product['product_name'] ?? ('Product #' . $productId)),
                    'quantity' => $quantity,
                    'price' => $price,
                    'line_total' => $lineTotal,
                ];
            }

            $safeCustomerName = trim((string) ($customerName ?? ''));
            if ($safeCustomerName !== '') {
                $safeCustomerName = substr($safeCustomerName, 0, 120);
            }

            $safeTableLabel = trim((string) ($tableLabel ?? ''));
            if ($safeTableLabel !== '') {
                $safeTableLabel = substr($safeTableLabel, 0, 80);
            }

            $orderCode = $this->generateOrderCode();
            $createdAt = date(DATE_ATOM);

            $payload = [
                'type' => 'qr_order',
                'order_code' => $orderCode,
                'branch_id' => $branchId,
                'customer_name' => $safeCustomerName,
                'table_label' => $safeTableLabel,
                'items_count' => $itemsCount,
                'total_amount' => round($totalAmount, 2),
                'created_at' => $createdAt,
                'items' => array_map(
                    static fn (array $line): array => [
                        'product_id' => (int) ($line['product_id'] ?? 0),
                        'name' => (string) ($line['product_name'] ?? ''),
                        'qty' => round((float) ($line['quantity'] ?? 0), 2),
                        'price' => round((float) ($line['price'] ?? 0), 2),
                        'line_total' => round((float) ($line['line_total'] ?? 0), 2),
                    ],
                    $lineItems
                ),
            ];

            $payloadJson = (string) json_encode($payload, JSON_THROW_ON_ERROR);

            $orderStmt = $this->db->prepare(
                'INSERT INTO qr_orders
                    (branch_id, order_code, customer_name, table_label, items_count, total_amount, order_payload, status, created_at)
                 VALUES
                    (:branch_id, :order_code, :customer_name, :table_label, :items_count, :total_amount, :order_payload, :status, NOW())'
            );
            $orderStmt->execute([
                'branch_id' => $branchId,
                'order_code' => $orderCode,
                'customer_name' => $safeCustomerName !== '' ? $safeCustomerName : null,
                'table_label' => $safeTableLabel !== '' ? $safeTableLabel : null,
                'items_count' => $itemsCount,
                'total_amount' => round($totalAmount, 2),
                'order_payload' => $payloadJson,
                'status' => 'pending',
            ]);

            $qrOrderId = (int) $this->db->lastInsertId();

            $itemStmt = $this->db->prepare(
                'INSERT INTO qr_order_items
                    (qr_order_id, branch_id, product_id, product_name_snapshot, quantity, price, line_total, created_at)
                 VALUES
                    (:qr_order_id, :branch_id, :product_id, :product_name_snapshot, :quantity, :price, :line_total, NOW())'
            );

            foreach ($lineItems as $lineItem) {
                $itemStmt->execute([
                    'qr_order_id' => $qrOrderId,
                    'branch_id' => $branchId,
                    'product_id' => (int) ($lineItem['product_id'] ?? 0),
                    'product_name_snapshot' => (string) ($lineItem['product_name'] ?? ''),
                    'quantity' => round((float) ($lineItem['quantity'] ?? 0), 2),
                    'price' => round((float) ($lineItem['price'] ?? 0), 2),
                    'line_total' => round((float) ($lineItem['line_total'] ?? 0), 2),
                ]);
            }

            $this->db->commit();

            return [
                'qr_order_id' => $qrOrderId,
                'order_code' => $orderCode,
                'branch_id' => $branchId,
                'customer_name' => $safeCustomerName,
                'table_label' => $safeTableLabel,
                'items_count' => $itemsCount,
                'total_amount' => round($totalAmount, 2),
                'created_at' => $createdAt,
                'items' => $lineItems,
                'qr_payload' => $payloadJson,
            ];
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    private function normalizeItems(array $items): array
    {
        $normalized = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $productId = (int) ($item['product_id'] ?? 0);
            $quantity = round((float) ($item['quantity'] ?? 0), 2);

            if ($productId <= 0 || $quantity <= 0) {
                continue;
            }

            if (!array_key_exists($productId, $normalized)) {
                $normalized[$productId] = [
                    'product_id' => $productId,
                    'quantity' => 0.0,
                ];
            }

            $normalized[$productId]['quantity'] += $quantity;
            $normalized[$productId]['quantity'] = round((float) $normalized[$productId]['quantity'], 2);
        }

        return $normalized;
    }

    private function generateOrderCode(): string
    {
        return 'QRO-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    public function findByCodeForBranch(int $branchId, string $orderCode): ?array
    {
        $this->ensureSchema();

        $stmt = $this->db->prepare(
            'SELECT
                qr_order_id,
                branch_id,
                order_code,
                customer_name,
                table_label,
                items_count,
                total_amount,
                status,
                created_at
             FROM qr_orders
             WHERE branch_id = :branch_id
               AND order_code = :order_code
             LIMIT 1'
        );
        $stmt->execute([
            'branch_id' => $branchId,
            'order_code' => $orderCode,
        ]);

        $order = $stmt->fetch();
        if (!is_array($order)) {
            return null;
        }

        return $this->buildOrderDetails($branchId, $order);
    }

    public function findByIdForBranch(int $branchId, int $qrOrderId): ?array
    {
        $this->ensureSchema();

        if ($qrOrderId <= 0) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT
                qr_order_id,
                branch_id,
                order_code,
                customer_name,
                table_label,
                items_count,
                total_amount,
                status,
                created_at
             FROM qr_orders
             WHERE branch_id = :branch_id
               AND qr_order_id = :qr_order_id
             LIMIT 1'
        );
        $stmt->execute([
            'branch_id' => $branchId,
            'qr_order_id' => $qrOrderId,
        ]);

        $order = $stmt->fetch();
        if (!is_array($order)) {
            return null;
        }

        return $this->buildOrderDetails($branchId, $order);
    }

    public function listByBranch(int $branchId, array $statuses = [], int $limit = 100): array
    {
        $this->ensureSchema();

        $normalizedStatuses = array_values(array_filter(array_map(
            fn (mixed $status): string => $this->normalizeStatus((string) $status),
            $statuses
        )));

        $normalizedStatuses = array_values(array_unique($normalizedStatuses));
        $safeLimit = max(1, min(500, $limit));

        $sql = 'SELECT
                    qr_order_id,
                    branch_id,
                    order_code,
                    customer_name,
                    table_label,
                    items_count,
                    total_amount,
                    status,
                    created_at
                FROM qr_orders
                WHERE branch_id = ?';
        $params = [$branchId];

        if ($normalizedStatuses !== []) {
            $statusPlaceholders = implode(', ', array_fill(0, count($normalizedStatuses), '?'));
            $sql .= ' AND status IN (' . $statusPlaceholders . ')';
            foreach ($normalizedStatuses as $status) {
                $params[] = $status;
            }
        }

        $sql .= ' ORDER BY created_at DESC LIMIT ' . $safeLimit;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function statusSummaryByBranch(int $branchId): array
    {
        $this->ensureSchema();

        $stmt = $this->db->prepare(
            'SELECT
                COUNT(*) AS total_orders,
                SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) AS pending_orders,
                SUM(CASE WHEN status = "submitted" THEN 1 ELSE 0 END) AS submitted_orders,
                SUM(CASE WHEN status = "fulfilled" THEN 1 ELSE 0 END) AS fulfilled_orders,
                SUM(CASE WHEN status = "cancelled" THEN 1 ELSE 0 END) AS cancelled_orders
             FROM qr_orders
             WHERE branch_id = :branch_id'
        );
        $stmt->execute(['branch_id' => $branchId]);

        $row = $stmt->fetch();

        return [
            'total_orders' => (int) ($row['total_orders'] ?? 0),
            'pending_orders' => (int) ($row['pending_orders'] ?? 0),
            'submitted_orders' => (int) ($row['submitted_orders'] ?? 0),
            'fulfilled_orders' => (int) ($row['fulfilled_orders'] ?? 0),
            'cancelled_orders' => (int) ($row['cancelled_orders'] ?? 0),
        ];
    }

    public function updateStatus(int $branchId, int $qrOrderId, string $nextStatus, array $allowedCurrentStatuses = []): bool
    {
        $this->ensureSchema();

        if ($qrOrderId <= 0) {
            return false;
        }

        $normalizedNextStatus = $this->normalizeStatus($nextStatus);
        if ($normalizedNextStatus === '') {
            throw new RuntimeException('Invalid QR order status provided.');
        }

        $normalizedAllowedStatuses = array_values(array_filter(array_map(
            fn (mixed $status): string => $this->normalizeStatus((string) $status),
            $allowedCurrentStatuses
        )));
        $normalizedAllowedStatuses = array_values(array_unique($normalizedAllowedStatuses));

        $params = [
            'next_status' => $normalizedNextStatus,
            'branch_id' => $branchId,
            'qr_order_id' => $qrOrderId,
        ];

        $sql = 'UPDATE qr_orders
                SET status = :next_status
                WHERE branch_id = :branch_id
                  AND qr_order_id = :qr_order_id';

        if ($normalizedAllowedStatuses !== []) {
            $allowedStatusPlaceholders = [];

            foreach ($normalizedAllowedStatuses as $index => $status) {
                $placeholder = 'allowed_status_' . $index;
                $allowedStatusPlaceholders[] = ':' . $placeholder;
                $params[$placeholder] = $status;
            }

            $sql .= ' AND status IN (' . implode(', ', $allowedStatusPlaceholders) . ')';
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount() > 0;
    }

    private function buildOrderDetails(int $branchId, array $order): array
    {
        $itemsStmt = $this->db->prepare(
            'SELECT
                product_id,
                product_name_snapshot AS product_name,
                quantity,
                price,
                line_total
             FROM qr_order_items
             WHERE branch_id = :branch_id
               AND qr_order_id = :qr_order_id
             ORDER BY qr_order_item_id ASC'
        );
        $itemsStmt->execute([
            'branch_id' => $branchId,
            'qr_order_id' => (int) ($order['qr_order_id'] ?? 0),
        ]);

        $items = $itemsStmt->fetchAll();

        return [
            'qr_order_id' => (int) ($order['qr_order_id'] ?? 0),
            'order_code' => (string) ($order['order_code'] ?? ''),
            'branch_id' => (int) ($order['branch_id'] ?? 0),
            'customer_name' => (string) ($order['customer_name'] ?? ''),
            'table_label' => (string) ($order['table_label'] ?? ''),
            'items_count' => (int) ($order['items_count'] ?? 0),
            'total_amount' => (float) ($order['total_amount'] ?? 0),
            'status' => (string) ($order['status'] ?? 'pending'),
            'created_at' => (string) ($order['created_at'] ?? ''),
            'items' => is_array($items) ? $items : [],
        ];
    }

    public function markSubmitted(int $branchId, int $qrOrderId): void
    {
        $this->updateStatus($branchId, $qrOrderId, 'submitted', ['pending']);
    }

    private function normalizeStatus(string $status): string
    {
        $normalized = strtolower(trim($status));

        return match ($normalized) {
            'pending', 'submitted', 'fulfilled', 'cancelled' => $normalized,
            default => '',
        };
    }

    private function ensureSchema(): void
    {
        if ($this->schemaEnsured) {
            return;
        }

        if (!$this->tableExists('qr_orders')) {
            $this->db->exec(
                'CREATE TABLE qr_orders (
                    qr_order_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    branch_id INT UNSIGNED NOT NULL,
                    order_code VARCHAR(48) NOT NULL,
                    customer_name VARCHAR(120) NULL,
                    table_label VARCHAR(80) NULL,
                    items_count INT UNSIGNED NOT NULL DEFAULT 0,
                    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                    order_payload LONGTEXT NOT NULL,
                    status ENUM("pending", "submitted", "fulfilled", "cancelled") NOT NULL DEFAULT "pending",
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY uk_qr_orders_code (order_code),
                    KEY idx_qr_orders_branch_date (branch_id, created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );
        }

        if (!$this->columnExists('qr_orders', 'table_label')) {
            $this->db->exec(
                'ALTER TABLE qr_orders
                 ADD COLUMN table_label VARCHAR(80) NULL AFTER customer_name'
            );
        }

        if (!$this->tableExists('qr_order_items')) {
            $this->db->exec(
                'CREATE TABLE qr_order_items (
                    qr_order_item_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    qr_order_id BIGINT UNSIGNED NOT NULL,
                    branch_id INT UNSIGNED NOT NULL,
                    product_id BIGINT UNSIGNED NOT NULL,
                    product_name_snapshot VARCHAR(160) NOT NULL,
                    quantity DECIMAL(12,2) NOT NULL,
                    price DECIMAL(12,2) NOT NULL,
                    line_total DECIMAL(12,2) NOT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    KEY idx_qr_order_items_order (qr_order_id),
                    KEY idx_qr_order_items_branch (branch_id),
                    KEY idx_qr_order_items_product (product_id),
                    CONSTRAINT fk_qr_order_items_order
                        FOREIGN KEY (qr_order_id) REFERENCES qr_orders(qr_order_id)
                        ON UPDATE CASCADE ON DELETE CASCADE,
                    CONSTRAINT fk_qr_order_items_product
                        FOREIGN KEY (product_id) REFERENCES products(product_id)
                        ON UPDATE CASCADE ON DELETE RESTRICT,
                    CONSTRAINT chk_qr_order_items_values CHECK (
                        quantity > 0 AND price >= 0 AND line_total >= 0
                    )
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );
        }

        $this->schemaEnsured = true;
    }
}
