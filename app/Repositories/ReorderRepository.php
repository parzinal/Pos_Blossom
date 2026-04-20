<?php
declare(strict_types=1);

namespace App\Repositories;

use RuntimeException;
use Throwable;

final class ReorderRepository extends BaseRepository
{
    private bool $schemaEnsured = false;

    public function createRequest(
        int $branchId,
        int $productId,
        int $requestedBy,
        float $quantity,
        ?string $note = null
    ): int {
        $this->ensureSchema();

        if ($branchId <= 0 || $productId <= 0) {
            throw new RuntimeException('Invalid branch or product for reorder request.');
        }

        $normalizedQuantity = round($quantity, 2);
        if ($normalizedQuantity <= 0) {
            throw new RuntimeException('Reorder quantity must be greater than zero.');
        }

        $productStmt = $this->db->prepare(
            'SELECT 1
             FROM products
             WHERE branch_id = :branch_id
               AND product_id = :product_id
             LIMIT 1'
        );
        $productStmt->execute([
            'branch_id' => $branchId,
            'product_id' => $productId,
        ]);

        if (!(bool) $productStmt->fetchColumn()) {
            throw new RuntimeException('Selected product does not exist in this branch.');
        }

        if ($this->hasPendingRequest($branchId, $productId)) {
            throw new RuntimeException('There is already a pending reorder request for this product.');
        }

        $insertStmt = $this->db->prepare(
            'INSERT INTO reorder_requests
                (branch_id, product_id, requested_by, quantity, status, note, processed_by, processed_at, created_at, updated_at)
             VALUES
                (:branch_id, :product_id, :requested_by, :quantity, "pending", :note, NULL, NULL, NOW(), NOW())'
        );
        $insertStmt->execute([
            'branch_id' => $branchId,
            'product_id' => $productId,
            'requested_by' => $requestedBy > 0 ? $requestedBy : null,
            'quantity' => $normalizedQuantity,
            'note' => $this->sanitizeNote($note),
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function hasPendingRequest(int $branchId, int $productId): bool
    {
        $this->ensureSchema();

        $stmt = $this->db->prepare(
            'SELECT 1
             FROM reorder_requests
             WHERE branch_id = :branch_id
               AND product_id = :product_id
               AND status = "pending"
             LIMIT 1'
        );
        $stmt->execute([
            'branch_id' => $branchId,
            'product_id' => $productId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function listByBranch(
        int $branchId,
        string $status = 'all',
        string $search = '',
        int $page = 1,
        int $perPage = 10
    ): array {
        $this->ensureSchema();

        $normalizedStatus = $this->normalizeStatus($status);
        $term = trim($search);
        $safePage = max(1, $page);
        $safePerPage = max(1, min(50, $perPage));
        $offset = ($safePage - 1) * $safePerPage;

        $where = ['rr.branch_id = :branch_id'];
        $params = ['branch_id' => $branchId];

        if ($normalizedStatus !== 'all') {
            $where[] = 'rr.status = :status';
            $params['status'] = $normalizedStatus;
        }

        if ($term !== '') {
            $where[] = '(p.product_name LIKE :search OR p.barcode LIKE :search OR COALESCE(rr.note, "") LIKE :search)';
            $params['search'] = '%' . $term . '%';
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM reorder_requests rr
             INNER JOIN products p
                ON p.product_id = rr.product_id
               AND p.branch_id = rr.branch_id
             WHERE ' . $whereSql
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $listStmt = $this->db->prepare(
            'SELECT
                rr.request_id,
                rr.branch_id,
                rr.product_id,
                rr.requested_by,
                rr.quantity,
                rr.status,
                rr.note,
                rr.processed_by,
                rr.processed_at,
                rr.created_at,
                p.product_name,
                p.barcode,
                COALESCE(ru.name, "Unknown") AS requested_by_name,
                COALESCE(pu.name, "-") AS processed_by_name
             FROM reorder_requests rr
             INNER JOIN products p
                ON p.product_id = rr.product_id
               AND p.branch_id = rr.branch_id
             LEFT JOIN users ru ON ru.user_id = rr.requested_by
             LEFT JOIN users pu ON pu.user_id = rr.processed_by
             WHERE ' . $whereSql . '
             ORDER BY rr.created_at DESC, rr.request_id DESC
             LIMIT ' . $safePerPage . ' OFFSET ' . $offset
        );
        $listStmt->execute($params);

        return [
            'rows' => $listStmt->fetchAll(),
            'total' => $total,
            'page' => $safePage,
            'per_page' => $safePerPage,
            'total_pages' => max(1, (int) ceil($total / $safePerPage)),
        ];
    }

    public function updateStatus(
        int $requestId,
        string $status,
        int $processedBy,
        ?string $decisionNote = null
    ): bool {
        $this->ensureSchema();

        $normalizedStatus = $this->normalizeStatus($status);
        if (!in_array($normalizedStatus, ['approved', 'rejected'], true)) {
            throw new RuntimeException('Invalid reorder status update.');
        }

        $this->db->beginTransaction();

        try {
            $currentStmt = $this->db->prepare(
                'SELECT request_id, status, note
                 FROM reorder_requests
                 WHERE request_id = :request_id
                 LIMIT 1
                 FOR UPDATE'
            );
            $currentStmt->execute(['request_id' => $requestId]);

            $current = $currentStmt->fetch();
            if (!is_array($current)) {
                throw new RuntimeException('Reorder request not found.');
            }

            if ((string) ($current['status'] ?? '') !== 'pending') {
                throw new RuntimeException('Only pending requests can be processed.');
            }

            $note = $this->appendDecisionNote((string) ($current['note'] ?? ''), $normalizedStatus, $decisionNote);

            $updateStmt = $this->db->prepare(
                'UPDATE reorder_requests
                 SET status = :status,
                     note = :note,
                     processed_by = :processed_by,
                     processed_at = NOW(),
                     updated_at = NOW()
                 WHERE request_id = :request_id'
            );
            $updateStmt->execute([
                'status' => $normalizedStatus,
                'note' => $note,
                'processed_by' => $processedBy > 0 ? $processedBy : null,
                'request_id' => $requestId,
            ]);

            $this->db->commit();
            return $updateStmt->rowCount() > 0;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    private function normalizeStatus(string $status): string
    {
        $status = strtolower(trim($status));

        return match ($status) {
            'pending', 'approved', 'rejected', 'all' => $status,
            default => 'all',
        };
    }

    private function sanitizeNote(?string $note): ?string
    {
        $value = trim((string) $note);
        if ($value === '') {
            return null;
        }

        if (strlen($value) > 255) {
            return substr($value, 0, 255);
        }

        return $value;
    }

    private function appendDecisionNote(string $existing, string $status, ?string $decisionNote): ?string
    {
        $existing = trim($existing);
        $decisionNote = trim((string) $decisionNote);

        if ($decisionNote === '') {
            return $existing === '' ? null : $this->sanitizeNote($existing);
        }

        $prefix = $status === 'approved' ? 'Approved note' : 'Rejection reason';
        $suffix = $prefix . ': ' . $decisionNote;

        $combined = $existing === '' ? $suffix : ($existing . ' | ' . $suffix);
        return $this->sanitizeNote($combined);
    }

    private function ensureSchema(): void
    {
        if ($this->schemaEnsured) {
            return;
        }

        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS reorder_requests (
                request_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                branch_id INT UNSIGNED NOT NULL,
                product_id BIGINT UNSIGNED NOT NULL,
                requested_by INT UNSIGNED NULL,
                quantity DECIMAL(12,2) NOT NULL,
                status ENUM("pending", "approved", "rejected") NOT NULL DEFAULT "pending",
                note VARCHAR(255) NULL,
                processed_by INT UNSIGNED NULL,
                processed_at DATETIME NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY idx_reorders_branch_status (branch_id, status),
                KEY idx_reorders_product (product_id),
                KEY idx_reorders_requested_by (requested_by),
                KEY idx_reorders_status_created (status, created_at),
                KEY idx_reorders_branch_status_created (branch_id, status, created_at),
                CONSTRAINT fk_reorders_product
                    FOREIGN KEY (product_id) REFERENCES products(product_id)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_reorders_requested_by
                    FOREIGN KEY (requested_by) REFERENCES users(user_id)
                    ON UPDATE CASCADE ON DELETE SET NULL,
                CONSTRAINT fk_reorders_processed_by
                    FOREIGN KEY (processed_by) REFERENCES users(user_id)
                    ON UPDATE CASCADE ON DELETE SET NULL,
                CONSTRAINT chk_reorders_qty CHECK (quantity > 0)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        $this->schemaEnsured = true;
    }
}
