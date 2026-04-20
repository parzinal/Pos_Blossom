<?php
declare(strict_types=1);

namespace App\Repositories;

use Throwable;

final class ProductRepository extends BaseRepository
{
    private bool $schemaEnsured = false;

    public function inventoryByBranch(int $branchId): array
    {
        $this->ensureSchema();

        $hasRecipeStock = $this->hasRecipeStockTables();
        $recipeStockJoinSql = $this->recipeStockJoinSql('p', 'recipe_stock', $hasRecipeStock);
        $recipeStockExpr = $this->recipeStockExpr($hasRecipeStock, 'recipe_stock');

        $stmt = $this->db->prepare(
            'SELECT
                p.product_id,
                p.branch_id,
                p.category_id,
                p.product_name,
                p.barcode,
                p.unit,
                p.image_path,
                p.is_active,
                p.updated_at AS product_updated_at,
                c.category_name,
                     ' . $recipeStockExpr . ' AS stock,
                COALESCE(bi.min_stock, 0) AS min_stock,
                COALESCE(bi.selling_price, 0) AS selling_price,
                bi.updated_at AS inventory_updated_at
             FROM products p
             LEFT JOIN product_categories c
                ON c.category_id = p.category_id
               AND c.branch_id = p.branch_id
             LEFT JOIN branch_inventory bi
                ON bi.product_id = p.product_id
               AND bi.branch_id = p.branch_id
                         ' . $recipeStockJoinSql . '
             WHERE p.branch_id = :branch_id
             ORDER BY p.product_name ASC'
        );
        $stmt->execute(['branch_id' => $branchId]);

        return $stmt->fetchAll();
    }

    public function allByBranch(int $branchId): array
    {
        return $this->inventoryByBranch($branchId);
    }

    public function adminInventorySummary(int $branchId): array
    {
        $this->ensureSchema();

        $hasRecipeStock = $this->hasRecipeStockTables();
        $recipeStockJoinSql = $this->recipeStockJoinSql('p', 'recipe_stock', $hasRecipeStock);
        $recipeStockExpr = $this->recipeStockExpr($hasRecipeStock, 'recipe_stock');

        $summaryStmt = $this->db->prepare(
            'SELECT
                COUNT(*) AS total_skus,
                SUM(
                    CASE
                        WHEN COALESCE(bi.min_stock, 0) > 0
                             AND (' . $recipeStockExpr . ') > 0
                             AND (' . $recipeStockExpr . ') <= COALESCE(bi.min_stock, 0)
                        THEN 1 ELSE 0
                    END
                ) AS low_stock_items,
                SUM(
                    CASE
                        WHEN (' . $recipeStockExpr . ') > COALESCE(bi.min_stock, 0)
                        THEN 1 ELSE 0
                    END
                ) AS in_stock_items,
                SUM(
                    CASE
                        WHEN (' . $recipeStockExpr . ') <= 0
                        THEN 1 ELSE 0
                    END
                ) AS out_of_stock_items
             FROM products p
             LEFT JOIN branch_inventory bi
                ON bi.product_id = p.product_id
               AND bi.branch_id = p.branch_id
             ' . $recipeStockJoinSql . '
             WHERE p.branch_id = :branch_id'
        );
        $summaryStmt->execute(['branch_id' => $branchId]);
        $summaryRow = $summaryStmt->fetch();

        $pendingRequests = 0;
        if ($this->tableExists('reorder_requests')) {
            $pendingStmt = $this->db->prepare(
                'SELECT COUNT(*)
                 FROM reorder_requests
                 WHERE branch_id = :pending_branch_id
                   AND status = "pending"'
            );
            $pendingStmt->execute(['pending_branch_id' => $branchId]);
            $pendingRequests = (int) $pendingStmt->fetchColumn();
        }

        return [
            'total_skus' => (int) ($summaryRow['total_skus'] ?? 0),
            'low_stock_items' => (int) ($summaryRow['low_stock_items'] ?? 0),
            'in_stock_items' => (int) ($summaryRow['in_stock_items'] ?? 0),
            'out_of_stock_items' => (int) ($summaryRow['out_of_stock_items'] ?? 0),
            'pending_requests' => $pendingRequests,
        ];
    }

    public function adminInventoryPageByBranch(
        int $branchId,
        string $search = '',
        string $status = 'all',
        bool $pendingOnly = false,
        int $page = 1,
        int $perPage = 20
    ): array {
        $this->ensureSchema();

        $normalizedStatus = $this->normalizeInventoryStatus($status);
        $term = trim($search);
        $safePage = max(1, $page);
        $safePerPage = max(1, min(100, $perPage));
        $offset = ($safePage - 1) * $safePerPage;

        $hasRecipeStock = $this->hasRecipeStockTables();
        $recipeStockJoinSql = $this->recipeStockJoinSql('p', 'recipe_stock', $hasRecipeStock);
        $recipeStockExpr = $this->recipeStockExpr($hasRecipeStock, 'recipe_stock');

        $statusExpr = 'CASE
            WHEN (' . $recipeStockExpr . ') <= 0 THEN "out"
            WHEN COALESCE(bi.min_stock, 0) > 0
                 AND (' . $recipeStockExpr . ') > 0
                 AND (' . $recipeStockExpr . ') <= COALESCE(bi.min_stock, 0)
            THEN "low"
              ELSE "in"
        END';

        $hasReordersTable = $this->tableExists('reorder_requests');

        $pendingJoinSql = 'LEFT JOIN (
            SELECT
                branch_id,
                product_id,
                COUNT(*) AS pending_count,
                COALESCE(SUM(quantity), 0) AS pending_quantity
            FROM reorder_requests
            WHERE status = "pending"
            GROUP BY branch_id, product_id
        ) pending
            ON pending.branch_id = p.branch_id
           AND pending.product_id = p.product_id';

        $pendingCountExpr = 'COALESCE(pending.pending_count, 0)';
        $pendingQtyExpr = 'COALESCE(pending.pending_quantity, 0)';

        if (!$hasReordersTable) {
            $pendingJoinSql = '';
            $pendingCountExpr = '0';
            $pendingQtyExpr = '0';
        }

        $where = ['p.branch_id = :branch_id'];
        $params = ['branch_id' => $branchId];

        if ($term !== '') {
            $where[] = '(
                p.product_name LIKE :search_name
                OR p.barcode LIKE :search_barcode
                OR COALESCE(c.category_name, "") LIKE :search_category
            )';
            $searchValue = '%' . $term . '%';
            $params['search_name'] = $searchValue;
            $params['search_barcode'] = $searchValue;
            $params['search_category'] = $searchValue;
        }

        if ($normalizedStatus !== 'all') {
            $where[] = '(' . $statusExpr . ') = :status_filter';
            $params['status_filter'] = $normalizedStatus;
        }

        if ($pendingOnly && $hasReordersTable) {
            $where[] = 'COALESCE(pending.pending_count, 0) > 0';
        }

        if ($pendingOnly && !$hasReordersTable) {
            $where[] = '1 = 0';
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM products p
             LEFT JOIN product_categories c
                ON c.category_id = p.category_id
               AND c.branch_id = p.branch_id
             LEFT JOIN branch_inventory bi
                ON bi.product_id = p.product_id
               AND bi.branch_id = p.branch_id
                         ' . $recipeStockJoinSql . '
             ' . $pendingJoinSql . '
             WHERE ' . $whereSql
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $listStmt = $this->db->prepare(
            'SELECT
                p.product_id,
                p.category_id,
                p.product_name,
                p.barcode,
                p.unit,
                p.image_path,
                p.is_active,
                COALESCE(c.category_name, "Uncategorized") AS category_name,
                 ' . $recipeStockExpr . ' AS stock,
                COALESCE(bi.min_stock, 0) AS min_stock,
                COALESCE(bi.selling_price, 0) AS selling_price,
                ' . $statusExpr . ' AS stock_status,
                     ' . $pendingCountExpr . ' AS pending_count,
                     ' . $pendingQtyExpr . ' AS pending_quantity
             FROM products p
             LEFT JOIN product_categories c
                ON c.category_id = p.category_id
               AND c.branch_id = p.branch_id
             LEFT JOIN branch_inventory bi
                ON bi.product_id = p.product_id
               AND bi.branch_id = p.branch_id
                 ' . $recipeStockJoinSql . '
             ' . $pendingJoinSql . '
             WHERE ' . $whereSql . '
             ORDER BY
                CASE
                    WHEN ' . $statusExpr . ' = "out" THEN 1
                    WHEN ' . $statusExpr . ' = "low" THEN 2
                    ELSE 3
                END ASC,
                p.product_name ASC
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

    public function activeForPosByBranch(int $branchId): array
    {
        $this->ensureSchema();

        $hasRecipeStock = $this->hasRecipeStockTables();
        $recipeStockJoinSql = $this->recipeStockJoinSql('p', 'recipe_stock', $hasRecipeStock);
        $recipeStockExpr = $this->recipeStockExpr($hasRecipeStock, 'recipe_stock');

        $stmt = $this->db->prepare(
            'SELECT
                p.product_id,
                p.branch_id,
                p.category_id,
                p.product_name,
                p.barcode,
                p.unit,
                p.image_path,
                p.is_active,
                c.category_name,
                     ' . $recipeStockExpr . ' AS stock,
                COALESCE(bi.min_stock, 0) AS min_stock,
                COALESCE(bi.selling_price, 0) AS selling_price
             FROM products p
             LEFT JOIN product_categories c
                ON c.category_id = p.category_id
               AND c.branch_id = p.branch_id
             LEFT JOIN branch_inventory bi
                ON bi.product_id = p.product_id
               AND bi.branch_id = p.branch_id
                         ' . $recipeStockJoinSql . '
             WHERE p.branch_id = :branch_id
               AND p.is_active = 1
             ORDER BY p.product_name ASC'
        );
        $stmt->execute(['branch_id' => $branchId]);

        return $stmt->fetchAll();
    }

    public function findByIdForBranch(int $branchId, int $productId): ?array
    {
        $this->ensureSchema();

        $hasRecipeStock = $this->hasRecipeStockTables();
        $recipeStockJoinSql = $this->recipeStockJoinSql('p', 'recipe_stock', $hasRecipeStock);
        $recipeStockExpr = $this->recipeStockExpr($hasRecipeStock, 'recipe_stock');

        $stmt = $this->db->prepare(
            'SELECT
                p.product_id,
                p.branch_id,
                p.category_id,
                p.product_name,
                p.barcode,
                p.unit,
                p.image_path,
                p.is_active,
                c.category_name,
                     ' . $recipeStockExpr . ' AS stock,
                COALESCE(bi.min_stock, 0) AS min_stock,
                COALESCE(bi.selling_price, 0) AS selling_price
             FROM products p
             LEFT JOIN product_categories c
                ON c.category_id = p.category_id
               AND c.branch_id = p.branch_id
             LEFT JOIN branch_inventory bi
                ON bi.product_id = p.product_id
               AND bi.branch_id = p.branch_id
                         ' . $recipeStockJoinSql . '
             WHERE p.branch_id = :branch_id AND p.product_id = :product_id
             LIMIT 1'
        );
        $stmt->execute([
            'branch_id' => $branchId,
            'product_id' => $productId,
        ]);

        $product = $stmt->fetch();
        return is_array($product) ? $product : null;
    }

    public function create(
        int $branchId,
        ?int $categoryId,
        string $productName,
        string $barcode,
        string $unit,
        float $price,
        float $stock,
        float $minStock,
        ?string $imagePath,
        bool $isActive
    ): int {
        $this->ensureSchema();

        $this->db->beginTransaction();

        try {
            $productStmt = $this->db->prepare(
                'INSERT INTO products
                    (branch_id, category_id, product_name, barcode, unit, image_path, is_active, created_at, updated_at)
                 VALUES
                    (:branch_id, :category_id, :product_name, :barcode, :unit, :image_path, :is_active, NOW(), NOW())'
            );
            $productStmt->execute([
                'branch_id' => $branchId,
                'category_id' => $categoryId,
                'product_name' => $productName,
                'barcode' => $barcode,
                'unit' => $unit,
                'image_path' => $imagePath,
                'is_active' => $isActive ? 1 : 0,
            ]);

            $productId = (int) $this->db->lastInsertId();

            $inventoryStmt = $this->db->prepare(
                'INSERT INTO branch_inventory
                    (branch_id, product_id, stock, min_stock, selling_price, updated_at)
                 VALUES
                    (:branch_id, :product_id, :stock, :min_stock, :selling_price, NOW())'
            );
            $inventoryStmt->execute([
                'branch_id' => $branchId,
                'product_id' => $productId,
                'stock' => $stock,
                'min_stock' => $minStock,
                'selling_price' => $price,
            ]);

            $this->db->commit();
            return $productId;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function update(
        int $branchId,
        int $productId,
        ?int $categoryId,
        string $productName,
        string $barcode,
        string $unit,
        float $price,
        float $stock,
        float $minStock,
        ?string $imagePath,
        bool $isActive
    ): bool {
        $this->ensureSchema();

        $this->db->beginTransaction();

        try {
            $productStmt = $this->db->prepare(
                'UPDATE products
                 SET category_id = :category_id,
                     product_name = :product_name,
                     barcode = :barcode,
                     unit = :unit,
                     image_path = :image_path,
                     is_active = :is_active,
                     updated_at = NOW()
                 WHERE branch_id = :branch_id AND product_id = :product_id'
            );
            $productStmt->execute([
                'category_id' => $categoryId,
                'product_name' => $productName,
                'barcode' => $barcode,
                'unit' => $unit,
                'image_path' => $imagePath,
                'is_active' => $isActive ? 1 : 0,
                'branch_id' => $branchId,
                'product_id' => $productId,
            ]);

            $inventoryStmt = $this->db->prepare(
                'UPDATE branch_inventory
                 SET stock = :stock,
                     min_stock = :min_stock,
                     selling_price = :selling_price,
                     updated_at = NOW()
                 WHERE branch_id = :branch_id AND product_id = :product_id'
            );
            $inventoryStmt->execute([
                'stock' => $stock,
                'min_stock' => $minStock,
                'selling_price' => $price,
                'branch_id' => $branchId,
                'product_id' => $productId,
            ]);

            if ($inventoryStmt->rowCount() === 0) {
                $insertInventoryStmt = $this->db->prepare(
                    'INSERT INTO branch_inventory
                        (branch_id, product_id, stock, min_stock, selling_price, updated_at)
                     VALUES
                        (:branch_id, :product_id, :stock, :min_stock, :selling_price, NOW())'
                );
                $insertInventoryStmt->execute([
                    'branch_id' => $branchId,
                    'product_id' => $productId,
                    'stock' => $stock,
                    'min_stock' => $minStock,
                    'selling_price' => $price,
                ]);
            }

            $this->db->commit();
            return $productStmt->rowCount() > 0 || $inventoryStmt->rowCount() > 0;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function delete(int $branchId, int $productId): bool
    {
        $this->ensureSchema();

        $this->db->beginTransaction();

        try {
            $this->db->prepare(
                'DELETE FROM branch_inventory
                 WHERE branch_id = :branch_id AND product_id = :product_id'
            )->execute([
                'branch_id' => $branchId,
                'product_id' => $productId,
            ]);

            $stmt = $this->db->prepare(
                'DELETE FROM products
                 WHERE branch_id = :branch_id AND product_id = :product_id'
            );
            $stmt->execute([
                'branch_id' => $branchId,
                'product_id' => $productId,
            ]);

            $this->db->commit();
            return $stmt->rowCount() > 0;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function assignCategory(int $branchId, int $productId, ?int $categoryId): bool
    {
        $this->ensureSchema();

        $stmt = $this->db->prepare(
            'UPDATE products
             SET category_id = :category_id,
                 updated_at = NOW()
             WHERE branch_id = :branch_id AND product_id = :product_id'
        );
        $stmt->execute([
            'category_id' => $categoryId,
            'branch_id' => $branchId,
            'product_id' => $productId,
        ]);

        return $stmt->rowCount() > 0;
    }

    private function normalizeInventoryStatus(string $status): string
    {
        $normalized = strtolower(trim($status));

        return match ($normalized) {
            'ok' => 'in',
            'critical' => 'low',
            'all', 'in', 'low', 'out' => $normalized,
            default => 'all',
        };
    }

    private function hasRecipeStockTables(): bool
    {
        return $this->tableExists('product_ingredient_requirements')
            && $this->tableExists('ingredient_items');
    }

    private function recipeStockExpr(bool $hasRecipeStock, string $alias = 'recipe_stock'): string
    {
        if (!$hasRecipeStock) {
            return '0';
        }

        return 'COALESCE(' . $alias . '.computed_stock, 0)';
    }

    private function recipeStockJoinSql(string $productAlias, string $alias, bool $hasRecipeStock): string
    {
        if (!$hasRecipeStock) {
            return '';
        }

        return 'LEFT JOIN (
            SELECT
                pir.branch_id,
                pir.product_id,
                FLOOR(MIN(ii.stock / pir.quantity_per_unit)) AS computed_stock
            FROM product_ingredient_requirements pir
            INNER JOIN ingredient_items ii
                ON ii.ingredient_id = pir.ingredient_id
               AND ii.branch_id = pir.branch_id
            WHERE pir.quantity_per_unit > 0
            GROUP BY pir.branch_id, pir.product_id
        ) ' . $alias . '
            ON ' . $alias . '.branch_id = ' . $productAlias . '.branch_id
           AND ' . $alias . '.product_id = ' . $productAlias . '.product_id';
    }

    private function ensureSchema(): void
    {
        if ($this->schemaEnsured) {
            return;
        }

        $this->migrateLegacyCategoriesTable();

        if (!$this->tableExists('product_categories')) {
            $this->db->exec(
                'CREATE TABLE product_categories (
                    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    branch_id INT UNSIGNED NOT NULL,
                    category_name VARCHAR(120) NOT NULL,
                    description VARCHAR(255) NULL,
                    is_active TINYINT(1) NOT NULL DEFAULT 1,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY uk_categories_branch_name (branch_id, category_name),
                    KEY idx_categories_branch_active (branch_id, is_active)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );
        }

        $categoryAlterClauses = [];
        if (!$this->columnExists('product_categories', 'description')) {
            $categoryAlterClauses[] = 'ADD COLUMN description VARCHAR(255) NULL AFTER category_name';
        }
        if (!$this->columnExists('product_categories', 'is_active')) {
            $categoryAlterClauses[] = 'ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER description';
        }

        if ($categoryAlterClauses !== []) {
            $this->db->exec('ALTER TABLE product_categories ' . implode(', ', $categoryAlterClauses));
        }

        $alterClauses = [];
        if (!$this->columnExists('products', 'category_id')) {
            $alterClauses[] = 'ADD COLUMN category_id INT UNSIGNED NULL AFTER branch_id';
        }
        if (!$this->columnExists('products', 'image_path')) {
            $alterClauses[] = 'ADD COLUMN image_path VARCHAR(255) NULL AFTER unit';
        }

        if ($alterClauses !== []) {
            $this->db->exec('ALTER TABLE products ' . implode(', ', $alterClauses));
        }

        $this->schemaEnsured = true;
    }

    private function migrateLegacyCategoriesTable(): void
    {
        if ($this->tableExists('product_categories') || !$this->tableExists('categories')) {
            return;
        }

        $this->db->exec('RENAME TABLE categories TO product_categories');
    }
}
