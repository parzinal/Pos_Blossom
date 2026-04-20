<?php
declare(strict_types=1);

namespace App\Repositories;

use DateInterval;
use DateTimeImmutable;

final class DashboardRepository extends BaseRepository
{
    public function branchStats(int $branchId): array
    {
        $hasRecipeStock = $this->tableExists('product_ingredient_requirements')
            && $this->tableExists('ingredient_items');

        $lowStockSql = 'SELECT COUNT(*)
            FROM products p
            LEFT JOIN branch_inventory bi
                ON bi.product_id = p.product_id
               AND bi.branch_id = p.branch_id
            WHERE p.branch_id = :branch_id
                            AND COALESCE(bi.stock, 0) <= COALESCE(bi.min_stock, 0)';

        if ($hasRecipeStock) {
            $lowStockSql = 'SELECT COUNT(*)
                FROM products p
                LEFT JOIN branch_inventory bi
                    ON bi.product_id = p.product_id
                   AND bi.branch_id = p.branch_id
                LEFT JOIN (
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
                ) recipe_stock
                    ON recipe_stock.branch_id = p.branch_id
                   AND recipe_stock.product_id = p.product_id
                WHERE p.branch_id = :branch_id
                  AND COALESCE(bi.min_stock, 0) > 0
                  AND COALESCE(recipe_stock.computed_stock, 0) > 0
                  AND COALESCE(recipe_stock.computed_stock, 0) <= COALESCE(bi.min_stock, 0)';
        }

        return [
            'today_sales' => $this->decimal(
                                'SELECT COALESCE(SUM(s.total_amount), 0)
                                 FROM sales s
                                 LEFT JOIN sale_voids sv ON sv.sale_id = s.sale_id
                                 WHERE s.branch_id = :branch_id
                                     AND DATE(s.created_at) = CURDATE()
                                     AND sv.sale_id IS NULL',
                ['branch_id' => $branchId]
            ),
            'today_transactions' => $this->scalar(
                'SELECT COUNT(*)
                                 FROM sales s
                                 LEFT JOIN sale_voids sv ON sv.sale_id = s.sale_id
                                 WHERE s.branch_id = :branch_id
                                     AND DATE(s.created_at) = CURDATE()
                                     AND sv.sale_id IS NULL',
                ['branch_id' => $branchId]
            ),
            'low_stock_items' => $this->scalar(
                $lowStockSql,
                ['branch_id' => $branchId]
            ),
            'pending_reorders' => $this->scalar(
                'SELECT COUNT(*)
                 FROM reorder_requests
                 WHERE branch_id = :branch_id AND status = "pending"',
                ['branch_id' => $branchId]
            ),
        ];
    }

    public function salesTrendAll(int $days = 7): array
    {
        return $this->salesTrend(
                        'SELECT DATE(s.created_at) AS trend_date, COALESCE(SUM(s.total_amount), 0) AS total
                         FROM sales s
                         LEFT JOIN sale_voids sv ON sv.sale_id = s.sale_id
                         WHERE s.created_at >= DATE_SUB(CURDATE(), INTERVAL %d DAY)
                             AND sv.sale_id IS NULL
                         GROUP BY DATE(s.created_at)
                         ORDER BY DATE(s.created_at) ASC',
            [],
            $days
        );
    }

    public function salesTrendByBranch(int $branchId, int $days = 7): array
    {
        return $this->salesTrend(
                        'SELECT DATE(s.created_at) AS trend_date, COALESCE(SUM(s.total_amount), 0) AS total
                         FROM sales s
                         LEFT JOIN sale_voids sv ON sv.sale_id = s.sale_id
                         WHERE s.branch_id = :branch_id
                             AND s.created_at >= DATE_SUB(CURDATE(), INTERVAL %d DAY)
                             AND sv.sale_id IS NULL
                         GROUP BY DATE(s.created_at)
                         ORDER BY DATE(s.created_at) ASC',
            ['branch_id' => $branchId],
            $days
        );
    }

    private function salesTrend(string $sqlTemplate, array $params, int $days): array
    {
        $days = max(1, $days);
        $window = $days - 1;
        $sql = sprintf($sqlTemplate, $window);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $totalsByDate = [];
        foreach ($rows as $row) {
            $date = (string) ($row['trend_date'] ?? '');
            if ($date === '') {
                continue;
            }

            $totalsByDate[$date] = (float) ($row['total'] ?? 0);
        }

        $startDate = (new DateTimeImmutable('today'))->sub(new DateInterval('P' . $window . 'D'));
        $trend = [];

        for ($i = 0; $i < $days; $i++) {
            $day = $startDate->add(new DateInterval('P' . $i . 'D'));
            $key = $day->format('Y-m-d');

            $trend[] = [
                'date' => $key,
                'label' => $day->format('M d'),
                'value' => (float) ($totalsByDate[$key] ?? 0),
            ];
        }

        return $trend;
    }


    private function scalar(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function decimal(string $sql, array $params = []): float
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (float) $stmt->fetchColumn();
    }
}
