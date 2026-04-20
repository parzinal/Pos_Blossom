<?php
declare(strict_types=1);

namespace App\Repositories;

use Throwable;

final class CategoryRepository extends BaseRepository
{
    private bool $schemaEnsured = false;

    public function allByBranch(int $branchId): array
    {
        $this->ensureSchema();

        $stmt = $this->db->prepare(
            'SELECT category_id, branch_id, category_name, description, is_active, created_at, updated_at
             FROM product_categories
             WHERE branch_id = :branch_id
             ORDER BY category_name ASC'
        );
        $stmt->execute(['branch_id' => $branchId]);

        return $stmt->fetchAll();
    }

    public function activeByBranch(int $branchId): array
    {
        $this->ensureSchema();

        $stmt = $this->db->prepare(
            'SELECT category_id, category_name
             FROM product_categories
             WHERE branch_id = :branch_id AND is_active = 1
             ORDER BY category_name ASC'
        );
        $stmt->execute(['branch_id' => $branchId]);

        return $stmt->fetchAll();
    }

    public function create(int $branchId, string $name, ?string $description, bool $isActive): int
    {
        $this->ensureSchema();

        $stmt = $this->db->prepare(
            'INSERT INTO product_categories (branch_id, category_name, description, is_active, created_at, updated_at)
             VALUES (:branch_id, :category_name, :description, :is_active, NOW(), NOW())'
        );
        $stmt->execute([
            'branch_id' => $branchId,
            'category_name' => $name,
            'description' => $description,
            'is_active' => $isActive ? 1 : 0,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function findByIdForBranch(int $branchId, int $categoryId): ?array
    {
        $this->ensureSchema();

        $stmt = $this->db->prepare(
            'SELECT category_id, branch_id, category_name, description, is_active, created_at, updated_at
             FROM product_categories
             WHERE branch_id = :branch_id AND category_id = :category_id
             LIMIT 1'
        );
        $stmt->execute([
            'branch_id' => $branchId,
            'category_id' => $categoryId,
        ]);

        $category = $stmt->fetch();
        return is_array($category) ? $category : null;
    }

    public function update(int $branchId, int $categoryId, string $name, ?string $description, bool $isActive): bool
    {
        $this->ensureSchema();

        $stmt = $this->db->prepare(
            'UPDATE product_categories
             SET category_name = :category_name,
                 description = :description,
                 is_active = :is_active,
                 updated_at = NOW()
             WHERE branch_id = :branch_id AND category_id = :category_id'
        );
        $stmt->execute([
            'branch_id' => $branchId,
            'category_id' => $categoryId,
            'category_name' => $name,
            'description' => $description,
            'is_active' => $isActive ? 1 : 0,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $branchId, int $categoryId): bool
    {
        $this->ensureSchema();

        $this->db->beginTransaction();

        try {
            $this->db->prepare(
                'UPDATE products
                 SET category_id = NULL, updated_at = NOW()
                 WHERE branch_id = :branch_id AND category_id = :category_id'
            )->execute([
                'branch_id' => $branchId,
                'category_id' => $categoryId,
            ]);

            $deleteStmt = $this->db->prepare(
                'DELETE FROM product_categories
                 WHERE branch_id = :branch_id AND category_id = :category_id'
            );
            $deleteStmt->execute([
                'branch_id' => $branchId,
                'category_id' => $categoryId,
            ]);

            $this->db->commit();
            return $deleteStmt->rowCount() > 0;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function existsInBranch(int $branchId, int $categoryId): bool
    {
        $this->ensureSchema();

        $stmt = $this->db->prepare(
            'SELECT 1
             FROM product_categories
             WHERE branch_id = :branch_id AND category_id = :category_id
             LIMIT 1'
        );
        $stmt->execute([
            'branch_id' => $branchId,
            'category_id' => $categoryId,
        ]);

        return (bool) $stmt->fetchColumn();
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
