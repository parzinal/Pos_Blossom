<?php
declare(strict_types=1);

namespace App\Repositories;

use RuntimeException;
use Throwable;

final class IngredientRepository extends BaseRepository
{
    private bool $schemaEnsured = false;

    public function inventorySummaryByBranch(int $branchId, float $lowStockThreshold = 100.0): array
    {
        $this->ensureSchema();

        $threshold = max(0, $lowStockThreshold);

        $stmt = $this->db->prepare(
            'SELECT
                COUNT(*) AS total_ingredients,
                SUM(
                    CASE
                        WHEN stock > 0 AND stock <= :low_threshold_low THEN 1
                        ELSE 0
                    END
                ) AS low_stock_items,
                SUM(
                    CASE
                        WHEN stock > :low_threshold_in THEN 1
                        ELSE 0
                    END
                ) AS in_stock_items,
                SUM(
                    CASE
                        WHEN stock <= 0 THEN 1
                        ELSE 0
                    END
                ) AS out_of_stock_items
             FROM ingredient_items
             WHERE branch_id = :branch_id'
        );
        $stmt->execute([
            'branch_id' => $branchId,
            'low_threshold_low' => $threshold,
            'low_threshold_in' => $threshold,
        ]);

        $row = $stmt->fetch();

        return [
            'total_ingredients' => (int) ($row['total_ingredients'] ?? 0),
            'low_stock_items' => (int) ($row['low_stock_items'] ?? 0),
            'in_stock_items' => (int) ($row['in_stock_items'] ?? 0),
            'out_of_stock_items' => (int) ($row['out_of_stock_items'] ?? 0),
        ];
    }

    public function inventoryPageByBranch(
        int $branchId,
        string $search = '',
        string $status = 'all',
        int $page = 1,
        int $perPage = 20,
        float $lowStockThreshold = 100.0
    ): array {
        $this->ensureSchema();

        $normalizedStatus = $this->normalizeInventoryStatus($status);
        $term = trim($search);
        $safePage = max(1, $page);
        $safePerPage = max(1, min(100, $perPage));
        $offset = ($safePage - 1) * $safePerPage;
        $threshold = max(0, $lowStockThreshold);
        $thresholdSql = number_format($threshold, 3, '.', '');

        $statusExpr = 'CASE
            WHEN ii.stock <= 0 THEN "out"
            WHEN ii.stock <= ' . $thresholdSql . ' THEN "low"
            ELSE "in"
        END';

        $where = ['ii.branch_id = :branch_id'];
        $params = ['branch_id' => $branchId];

        if ($term !== '') {
            $where[] = '(
                ii.ingredient_name LIKE :search_name
                OR ii.unit LIKE :search_unit
            )';
            $searchValue = '%' . $term . '%';
            $params['search_name'] = $searchValue;
            $params['search_unit'] = $searchValue;
        }

        if ($normalizedStatus !== 'all') {
            $where[] = '(' . $statusExpr . ') = :status_filter';
            $params['status_filter'] = $normalizedStatus;
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM ingredient_items ii
             WHERE ' . $whereSql
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $listStmt = $this->db->prepare(
            'SELECT
                ii.ingredient_id,
                ii.ingredient_name,
                ii.unit,
                ii.stock,
                ii.is_active,
                ii.updated_at,
                ' . $statusExpr . ' AS stock_status
             FROM ingredient_items ii
             WHERE ' . $whereSql . '
             ORDER BY
                CASE
                    WHEN ' . $statusExpr . ' = "out" THEN 1
                    WHEN ' . $statusExpr . ' = "low" THEN 2
                    ELSE 3
                END ASC,
                ii.ingredient_name ASC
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

    public function allByBranch(int $branchId): array
    {
        $this->ensureSchema();

        $stmt = $this->db->prepare(
            'SELECT ingredient_id, branch_id, ingredient_name, unit, stock, is_active, created_at, updated_at
             FROM ingredient_items
             WHERE branch_id = :branch_id
             ORDER BY ingredient_name ASC'
        );
        $stmt->execute(['branch_id' => $branchId]);

        return $stmt->fetchAll();
    }

    public function productsWithRecipeByBranch(int $branchId): array
    {
        $this->ensureSchema();

        $stmt = $this->db->prepare(
            'SELECT
                p.product_id,
                p.product_name,
                p.image_path,
                COUNT(pir.ingredient_id) AS ingredient_count
             FROM product_ingredient_requirements pir
             INNER JOIN products p
                ON p.product_id = pir.product_id
               AND p.branch_id = pir.branch_id
             WHERE pir.branch_id = :branch_id
             GROUP BY p.product_id, p.product_name, p.image_path
             ORDER BY p.product_name ASC'
        );
        $stmt->execute(['branch_id' => $branchId]);

        return $stmt->fetchAll();
    }

    public function create(int $branchId, string $name, string $unit, float $stock, bool $isActive): int
    {
        $this->ensureSchema();

        $name = trim($name);
        if ($name === '') {
            throw new RuntimeException('Ingredient name is required.');
        }

        $safeUnit = trim($unit) !== '' ? trim($unit) : 'pc';

        $stmt = $this->db->prepare(
            'INSERT INTO ingredient_items
                (branch_id, ingredient_name, unit, stock, is_active, created_at, updated_at)
             VALUES
                (:branch_id, :ingredient_name, :unit, :stock, :is_active, NOW(), NOW())'
        );
        $stmt->execute([
            'branch_id' => $branchId,
            'ingredient_name' => $name,
            'unit' => $safeUnit,
            'stock' => max(0, $stock),
            'is_active' => $isActive ? 1 : 0,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $branchId, int $ingredientId, string $name, string $unit, float $stock, bool $isActive): bool
    {
        $this->ensureSchema();

        $name = trim($name);
        if ($name === '') {
            throw new RuntimeException('Ingredient name is required.');
        }

        $safeUnit = trim($unit) !== '' ? trim($unit) : 'pc';

        $stmt = $this->db->prepare(
            'UPDATE ingredient_items
             SET ingredient_name = :ingredient_name,
                 unit = :unit,
                 stock = :stock,
                 is_active = :is_active,
                 updated_at = NOW()
             WHERE branch_id = :branch_id AND ingredient_id = :ingredient_id'
        );
        $stmt->execute([
            'ingredient_name' => $name,
            'unit' => $safeUnit,
            'stock' => max(0, $stock),
            'is_active' => $isActive ? 1 : 0,
            'branch_id' => $branchId,
            'ingredient_id' => $ingredientId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $branchId, int $ingredientId): bool
    {
        $this->ensureSchema();

        $stmt = $this->db->prepare(
            'DELETE FROM ingredient_items
             WHERE branch_id = :branch_id AND ingredient_id = :ingredient_id'
        );
        $stmt->execute([
            'branch_id' => $branchId,
            'ingredient_id' => $ingredientId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function recipeByProduct(int $branchId, int $productId): array
    {
        $this->ensureSchema();

        $stmt = $this->db->prepare(
            'SELECT
                pir.ingredient_id,
                pir.quantity_per_unit,
                ii.ingredient_name,
                ii.unit,
                ii.stock,
                ii.is_active
             FROM product_ingredient_requirements pir
             INNER JOIN ingredient_items ii
                ON ii.ingredient_id = pir.ingredient_id
               AND ii.branch_id = pir.branch_id
             WHERE pir.branch_id = :branch_id
               AND pir.product_id = :product_id
             ORDER BY ii.ingredient_name ASC'
        );
        $stmt->execute([
            'branch_id' => $branchId,
            'product_id' => $productId,
        ]);

        return $stmt->fetchAll();
    }

    public function recipeMapByProduct(int $branchId, int $productId): array
    {
        $rows = $this->recipeByProduct($branchId, $productId);
        $map = [];

        foreach ($rows as $row) {
            $ingredientId = (int) ($row['ingredient_id'] ?? 0);
            $quantity = (float) ($row['quantity_per_unit'] ?? 0);

            if ($ingredientId <= 0 || $quantity <= 0) {
                continue;
            }

            $map[$ingredientId] = $quantity;
        }

        return $map;
    }

    public function saveRecipe(int $branchId, int $productId, array $requirements): void
    {
        $this->ensureSchema();

        if ($productId <= 0) {
            throw new RuntimeException('Invalid product selected for recipe assignment.');
        }

        $this->db->beginTransaction();

        try {
            $productExistsStmt = $this->db->prepare(
                'SELECT 1
                 FROM products
                 WHERE branch_id = :branch_id AND product_id = :product_id
                 LIMIT 1'
            );
            $productExistsStmt->execute([
                'branch_id' => $branchId,
                'product_id' => $productId,
            ]);

            if (!$productExistsStmt->fetchColumn()) {
                throw new RuntimeException('Product not found for this branch.');
            }

            $this->db->prepare(
                'DELETE FROM product_ingredient_requirements
                 WHERE branch_id = :branch_id AND product_id = :product_id'
            )->execute([
                'branch_id' => $branchId,
                'product_id' => $productId,
            ]);

            if ($requirements !== []) {
                $insertStmt = $this->db->prepare(
                    'INSERT INTO product_ingredient_requirements
                        (branch_id, product_id, ingredient_id, quantity_per_unit, created_at, updated_at)
                     VALUES
                        (:branch_id, :product_id, :ingredient_id, :quantity_per_unit, NOW(), NOW())'
                );

                $ingredientExistsStmt = $this->db->prepare(
                    'SELECT 1
                     FROM ingredient_items
                     WHERE branch_id = :branch_id AND ingredient_id = :ingredient_id
                     LIMIT 1'
                );

                foreach ($requirements as $ingredientIdRaw => $quantityRaw) {
                    $ingredientId = (int) $ingredientIdRaw;
                    $quantity = (float) $quantityRaw;

                    if ($ingredientId <= 0 || $quantity <= 0) {
                        continue;
                    }

                    $ingredientExistsStmt->execute([
                        'branch_id' => $branchId,
                        'ingredient_id' => $ingredientId,
                    ]);

                    if (!$ingredientExistsStmt->fetchColumn()) {
                        throw new RuntimeException('One of the selected ingredients does not exist in this branch.');
                    }

                    $insertStmt->execute([
                        'branch_id' => $branchId,
                        'product_id' => $productId,
                        'ingredient_id' => $ingredientId,
                        'quantity_per_unit' => $quantity,
                    ]);
                }
            }

            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    private function ensureSchema(): void
    {
        if ($this->schemaEnsured) {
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

        $this->schemaEnsured = true;
    }

    private function normalizeInventoryStatus(string $status): string
    {
        $normalized = strtolower(trim($status));

        if ($normalized === 'ok') {
            return 'in';
        }

        if ($normalized === 'critical') {
            return 'low';
        }

        return in_array($normalized, ['all', 'in', 'low', 'out'], true) ? $normalized : 'all';
    }
}
